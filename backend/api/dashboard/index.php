<?php
require_once __DIR__ . '/../config.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    // Totales
    $totalStmt = $pdo->query("SELECT COUNT(*) AS total FROM products");
    $total = (int)($totalStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Stock por producto (left join para nulos)
    $sqlBase = "SELECT p.id, p.min_stock, p.price, COALESCE(s.quantity_on_hand, 0) AS stock
                FROM products p
                LEFT JOIN stock_levels s ON s.product_id = p.id";
    $rows = $pdo->query($sqlBase)->fetchAll(PDO::FETCH_ASSOC);

    $bajo = 0; $cero = 0; $valor = 0.0;
    foreach ($rows as $r) {
        $stock = (int)$r['stock'];
        $min = (int)$r['min_stock'];
        $price = (float)$r['price'];
        if ($stock === 0) $cero++;
        if ($stock > 0 && $stock <= $min) $bajo++;
        $valor += $stock * $price;
    }

    // Top 5 valor
    $topSql = "SELECT p.id, p.name AS nombre, p.price,
                      COALESCE(s.quantity_on_hand, 0) AS stock,
                      (COALESCE(s.quantity_on_hand,0)*p.price) AS valor
               FROM products p
               LEFT JOIN stock_levels s ON s.product_id = p.id
               ORDER BY valor DESC
               LIMIT 5";
    $topVal = $pdo->query($topSql)->fetchAll(PDO::FETCH_ASSOC);

    json_response(['success' => true, 'data' => [
        'kpis' => [
            'total' => $total,
            'bajo' => $bajo,
            'cero' => $cero,
            'valor' => number_format($valor, 2, '.', ''),
        ],
        'top_value' => $topVal,
    ]]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
