<?php
require_once __DIR__ . '/../config.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$limit = isset($_GET['limit']) ? max(1, min(100, intval($_GET['limit']))) : 10;

try {
    // Low stock: quantity_on_hand > 0 and <= min_stock
    $sqlLow = "SELECT p.id, p.name AS nombre, p.min_stock AS stock_minimo, p.price AS precio,
                      COALESCE(s.quantity_on_hand, 0) AS stock
               FROM products p
               LEFT JOIN stock_levels s ON s.product_id = p.id
               WHERE COALESCE(s.quantity_on_hand, 0) > 0 AND COALESCE(s.quantity_on_hand, 0) <= p.min_stock
               ORDER BY s.quantity_on_hand ASC, p.id DESC
               LIMIT :lim";
    $stLow = $pdo->prepare($sqlLow);
    $stLow->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stLow->execute();
    $low = $stLow->fetchAll(PDO::FETCH_ASSOC);

    // Out of stock: quantity_on_hand = 0
    $sqlOut = "SELECT p.id, p.name AS nombre, p.min_stock AS stock_minimo, p.price AS precio,
                      COALESCE(s.quantity_on_hand, 0) AS stock
               FROM products p
               LEFT JOIN stock_levels s ON s.product_id = p.id
               WHERE COALESCE(s.quantity_on_hand, 0) = 0
               ORDER BY p.id DESC
               LIMIT :lim";
    $stOut = $pdo->prepare($sqlOut);
    $stOut->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stOut->execute();
    $out = $stOut->fetchAll(PDO::FETCH_ASSOC);

    // Top value: stock * price desc
    $sqlTopVal = "SELECT p.id, p.name AS nombre, p.price AS precio,
                         COALESCE(s.quantity_on_hand, 0) AS stock,
                         (COALESCE(s.quantity_on_hand, 0) * p.price) AS valor
                  FROM products p
                  LEFT JOIN stock_levels s ON s.product_id = p.id
                  ORDER BY valor DESC
                  LIMIT :lim";
    $stTop = $pdo->prepare($sqlTopVal);
    $stTop->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stTop->execute();
    $topVal = $stTop->fetchAll(PDO::FETCH_ASSOC);

    json_response(['success' => true, 'data' => [
        'low_stock' => $low,
        'out_of_stock' => $out,
        'top_value' => $topVal,
    ]]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
