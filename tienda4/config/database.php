<!-- config/database.php -->
<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'inventario_tienda');

// Crear conexión
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar conexión
if (!$conn) {
    die("Error de conexión: " . mysqli_connect_error());
}

// Configurar charset
mysqli_set_charset($conn, "utf8");

// Función para ejecutar consultas
function ejecutarConsulta($sql) {
    global $conn;
    $resultado = mysqli_query($conn, $sql);
    return $resultado;
}

// Función para obtener un solo registro
function obtenerRegistro($sql) {
    global $conn;
    $resultado = mysqli_query($conn, $sql);
    if ($resultado && mysqli_num_rows($resultado) > 0) {
        return mysqli_fetch_assoc($resultado);
    }
    return null;
}

// Función para obtener múltiples registros
function obtenerRegistros($sql) {
    global $conn;
    $resultado = mysqli_query($conn, $sql);
    $datos = [];
    if ($resultado && mysqli_num_rows($resultado) > 0) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = $fila;
        }
    }
    return $datos;
}

// Función para escapar datos
function escapar($dato) {
    global $conn;
    return mysqli_real_escape_string($conn, $dato);
}

// Función para obtener el último ID insertado
function ultimoId() {
    global $conn;
    return mysqli_insert_id($conn);
}

// Función para mostrar mensajes
function mostrarMensaje($mensaje, $tipo = 'success') {
    $_SESSION['mensaje'] = $mensaje;
    $_SESSION['tipo_mensaje'] = $tipo;
}

// Función para obtener el valor total del inventario
function obtenerValorTotalInventario() {
    $sql = "SELECT SUM(precio_venta * cantidad) as total FROM productos WHERE activo = 1";
    $resultado = obtenerRegistro($sql);
    return $resultado['total'] ?? 0;
}

// Función para obtener productos con stock bajo
function obtenerProductosStockBajo() {
    $sql = "SELECT * FROM productos WHERE cantidad <= cantidad_minima AND cantidad > 0 AND activo = 1";
    return obtenerRegistros($sql);
}

// Función para obtener productos agotados
function obtenerProductosAgotados() {
    $sql = "SELECT * FROM productos WHERE cantidad = 0 AND activo = 1";
    return obtenerRegistros($sql);
}
?>