 # Implementación Backend: Servicios (Datos Reales) y Frontend

 - **Fecha**: 2025-11-17
 - **Módulo**: Servicios (inventario y catálogo)
 - **Objetivo**: Eliminar datos de simulacro en frontend y consumir datos reales desde la base de datos mediante endpoints PHP. Agregar estado vacío con icono y mensaje.

 ## Cambios realizados

 - **[Backend]** Creado endpoint REST de servicios usando PHP + MySQL
   - Archivo: `backend/api/services/index.php`
   - Métodos soportados: `GET`, `POST`, `PUT`/`PATCH`, `DELETE`
   - Fuente de datos: tablas `products` y `stock_levels` (y `categories` para nombre de categoría).
 - **[Backend]** Ampliado CORS para soportar `PUT`, `PATCH`, `DELETE`
   - Archivo: `backend/api/config.php`
   - Ahora responde a preflight con `Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS`.
 - **[Frontend]** Reemplazados datos de simulacro por llamadas reales a backend
   - Archivo: `frontend/src/views/Servicios.vue`
   - Ahora usa `apiClient` (`/services`) para `GET/POST/PUT/DELETE`.
   - Se agregó estado vacío con icono de caja y texto “Sé el primero en empezar”.

 ## Contrato de API (Servicios)

 - **GET `/services`**
   - Respuesta `200`:
     ```json
     {
       "success": true,
       "data": [
         { "id": 1, "nombre": "...", "precio": 9.99, "stock_minimo": 5, "activo": true, "categoria": "General", "stock": 100 }
       ]
     }
     ```
 - **POST `/services`**
   - Body JSON:
     ```json
     { "nombre": "Plan X", "precio": 9.99, "stock": 100, "stock_minimo": 1, "activo": true }
     ```
   - Respuesta `200`:
     ```json
     { "success": true, "id": 123 }
     ```
 - **PUT `/services?id={id}`** o **PATCH**
   - Body JSON: cualquier campo editable `{ nombre, precio, stock_minimo, activo, stock }`
   - Respuesta `200`: `{ "success": true }`
 - **DELETE `/services?id={id}`**
   - Respuesta `200`: `{ "success": true }`

 Notas:
 - Los servicios se mapean sobre `products` y el stock sobre `stock_levels`.
 - El nombre de categoría se obtiene con LEFT JOIN a `categories`.

 ## Requisitos y variables

 - **Backend (PHP)**
   - Ejecutar: `backend/start-backend.bat` (lanza `php -S 127.0.0.1:8000 -t api`).
   - Configurar DB en `backend/api/config.php` si es necesario:
     - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   - La base de datos esperada está definida en `database/scheme.sql`.
 - **Frontend (Vite)**
   - `.env`: `VITE_API_BASE_URL=http://127.0.0.1:8000`
   - Cliente: `frontend/src/apiClient.js` leerá la URL desde `import.meta.env.VITE_API_BASE_URL`.

 ## UI/UX: Estado vacío

 - En `Servicios.vue`, cuando `filteredServicios.length === 0` se muestra:
   - Icono: `<i class="bi bi-box-seam"></i>`
   - Título: “Sé el primero en empezar”
   - Subtexto: “Aún no tienes servicios registrados”

 ## Pruebas rápidas

 1. Iniciar backend: ejecutar `backend/start-backend.bat`.
 2. Verificar salud: abrir `http://127.0.0.1:8000/` (debe responder index de API).
 3. Abrir frontend en `Servicios`.
 4. Debería listar datos reales si existen en `products/stock_levels`.
 5. Si no hay datos, verás el estado vacío con el icono y texto.
 6. Crear servicio con “Nuevo Servicio” y confirmar que aparece en tabla.
 7. Editar y eliminar servicio para validar `PUT` y `DELETE`.

 ## Pendientes / Siguientes pasos

 - **[PENDIENTE]** Quitar mocks también en `frontend/src/views/mobile/Servicios.vue` (usar el mismo patrón de `apiClient`).
 - **[OPCIONAL]** Exponer categoría editable en `POST/PUT` (enviar `category_id`).
 - **[OPCIONAL]** Autenticación JWT y protección de rutas del endpoint.
 - **[OPCIONAL]** Paginación y filtros en `GET /services`.

 ## Impacto en otras vistas

 - `Dashboard/DashboardV2/Inventario/Productos` podrán reutilizar este enfoque para dejar de usar datos simulados.

 ---

 Documentación actualizada con los cambios implementados hoy para el módulo de Servicios.

---

## Actualización adicional: Servicios (Mobile) y Esquema DB mínimo

- **[Frontend Mobile]** `frontend/src/views/mobile/Servicios.vue`
  - Eliminados mocks y conectado a backend real (`/services`).
  - Estado vacío actualizado con icono de caja y texto “Sé el primero en empezar”.

- **[Base de datos]** `database/new_scheme.sql`
  - Añadidas tablas mínimas necesarias para el backend de servicios:
    - `categories` (semilla: General)
    - `products`
    - `stock_levels`
  - Llaves foráneas: `products.category_id -> categories.id`, `stock_levels.product_id -> products.id`.

### Cómo aplicar el esquema mínimo (new_scheme.sql)

- Abrir MySQL/MariaDB y ejecutar el archivo `database/new_scheme.sql`.
- Esto crea la BD `onoxfri`, tablas de usuarios/roles base y las tablas de inventario mínimas.
- Si ya tienes datos, valida conflictos de claves únicas (por ejemplo `sku` y `categories.name`).

### Verificación rápida mobile

1. Backend corriendo en `http://127.0.0.1:8000`.
2. Abrir vista mobile de Servicios.
3. Ver estado vacío si no hay datos, o la lista si existen.
4. Crear/editar/eliminar para validar `POST/PUT/DELETE`.

---

## Productos e Inventario: eliminación de mocks e integración backend

- **Vistas actualizadas (desktop):**
  - `frontend/src/views/Productos.vue`
  - `frontend/src/views/Inventario.vue`
- **Vistas actualizadas (mobile):**
  - `frontend/src/views/mobile/Productos.vue`
  - `frontend/src/views/mobile/Inventario.vue`

### Cambios aplicados

- **Consumo de backend real** usando `/services` para listar/crear/editar/eliminar.
- **Estado vacío** con icono y mensaje “Sé el primero en empezar”.
- **Edición de categoría**: se usa `category_id` (select poblado dinámicamente).
- **Inventario** mapea campos del backend a la UI:
  - `stock` -> `stockActual`
  - `stock_minimo` -> `stockMinimo`

### Endpoint adicional

- **GET `/categories`**
  - Archivo: `backend/api/categories/index.php`
  - Respuesta:
    ```json
    { "success": true, "data": [{ "id": 1, "name": "General" }] }
    ```
  - Usado para llenar el select de categorías en formularios (desktop y mobile).

### Contrato extendido de `/services`

- `GET /services` ahora **devuelve** `category_id` además de `categoria` (nombre).
- `POST/PUT /services` ahora **acepta** `category_id` (opcional).

### Fix de compilación (Inventario.vue)

- Archivo: `frontend/src/views/Inventario.vue`
- Problema: bloque de `deleteItem` y regla CSS `.empty-state` sin cierre.
- Solución: cerrar el método con `await load()` y `finally { showDeleteModal = false }`, y cerrar la llave `}` de `.empty-state`.

### Pasos de prueba

1. Backend en `http://127.0.0.1:8000`.
2. Frontend `.env` con `VITE_API_BASE_URL` apuntando al backend.
3. Abrir Productos/Inventario (desktop y mobile):
   - Ver estado vacío si no hay datos.
   - Crear, editar, eliminar: deben reflejarse en la tabla/lista.
   - Seleccionar categoría desde el listado que llega de `/categories`.
