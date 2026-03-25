<!-- productos.php -->
<?php
session_start();
require_once 'config/database.php';

// Procesar acciones
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Eliminar producto
if ($action == 'delete' && $id > 0) {
    $sql = "UPDATE productos SET activo = 0 WHERE id = $id";
    if (ejecutarConsulta($sql)) {
        mostrarMensaje("Producto eliminado exitosamente", "success");
    } else {
        mostrarMensaje("Error al eliminar el producto", "danger");
    }
    header("Location: productos.php");
    exit();
}

// Guardar producto (nuevo o edición)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $codigo = escapar($_POST['codigo']);
    $nombre = escapar($_POST['nombre']);
    $descripcion = escapar($_POST['descripcion']);
    $categoria_id = intval($_POST['categoria_id']);
    $precio_compra = floatval($_POST['precio_compra']);
    $precio_venta = floatval($_POST['precio_venta']);
    $cantidad = intval($_POST['cantidad']);
    $cantidad_minima = intval($_POST['cantidad_minima']);
    $producto_id = isset($_POST['producto_id']) ? intval($_POST['producto_id']) : 0;
    
    if ($producto_id > 0) {
        // Actualizar producto
        $sql = "UPDATE productos SET 
                codigo = '$codigo',
                nombre = '$nombre',
                descripcion = '$descripcion',
                categoria_id = $categoria_id,
                precio_compra = $precio_compra,
                precio_venta = $precio_venta,
                cantidad = $cantidad,
                cantidad_minima = $cantidad_minima
                WHERE id = $producto_id";
        
        if (ejecutarConsulta($sql)) {
            mostrarMensaje("Producto actualizado exitosamente", "success");
        } else {
            mostrarMensaje("Error al actualizar el producto", "danger");
        }
    } else {
        // Crear nuevo producto
        $sql = "INSERT INTO productos (codigo, nombre, descripcion, categoria_id, precio_compra, precio_venta, cantidad, cantidad_minima) 
                VALUES ('$codigo', '$nombre', '$descripcion', $categoria_id, $precio_compra, $precio_venta, $cantidad, $cantidad_minima)";
        
        if (ejecutarConsulta($sql)) {
            $nuevo_id = ultimoId();
            // Registrar movimiento inicial
            $movimiento_sql = "INSERT INTO movimientos (producto_id, tipo, cantidad, descripcion, usuario) 
                              VALUES ($nuevo_id, 'entrada', $cantidad, 'Creación de producto', 'sistema')";
            ejecutarConsulta($movimiento_sql);
            mostrarMensaje("Producto creado exitosamente", "success");
        } else {
            mostrarMensaje("Error al crear el producto", "danger");
        }
    }
    header("Location: productos.php");
    exit();
}

include 'includes/header.php';

// Obtener lista de categorías para el formulario
$categorias = obtenerRegistros("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");

// Variables para edición
$producto_edit = null;
if ($action == 'edit' && $id > 0) {
    $producto_edit = obtenerRegistro("SELECT * FROM productos WHERE id = $id");
}
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h2><i class="fas fa-box"></i> Gestión de Productos</h2>
    </div>
    <div class="col-md-6 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productoModal" 
                onclick="document.getElementById('productoForm').reset(); document.getElementById('producto_id').value = '';">
            <i class="fas fa-plus"></i> Nuevo Producto
        </button>
    </div>
</div>

<!-- Formulario Modal -->
<div class="modal fade" id="productoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo $producto_edit ? 'Editar Producto' : 'Nuevo Producto'; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="productoForm">
                <div class="modal-body">
                    <input type="hidden" name="producto_id" id="producto_id" value="<?php echo $producto_edit['id'] ?? ''; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="codigo" class="form-label">Código de Barras *</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" 
                                   value="<?php echo $producto_edit['codigo'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="nombre" class="form-label">Nombre del Producto *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                   value="<?php echo $producto_edit['nombre'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2"><?php echo $producto_edit['descripcion'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="categoria_id" class="form-label">Categoría *</label>
                            <select class="form-control" id="categoria_id" name="categoria_id" required>
                                <option value="">Seleccionar categoría</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo $categoria['id']; ?>" 
                                        <?php echo (isset($producto_edit) && $producto_edit['categoria_id'] == $categoria['id']) ? 'selected' : ''; ?>>
                                        <?php echo $categoria['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="precio_compra" class="form-label">Precio de Compra *</label>
                            <input type="number" step="0.01" class="form-control" id="precio_compra" name="precio_compra" 
                                   value="<?php echo $producto_edit['precio_compra'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="precio_venta" class="form-label">Precio de Venta *</label>
                            <input type="number" step="0.01" class="form-control" id="precio_venta" name="precio_venta" 
                                   value="<?php echo $producto_edit['precio_venta'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="cantidad" class="form-label">Cantidad Inicial *</label>
                            <input type="number" class="form-control" id="cantidad" name="cantidad" 
                                   value="<?php echo $producto_edit['cantidad'] ?? '0'; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="cantidad_minima" class="form-label">Cantidad Mínima *</label>
                        <input type="number" class="form-control" id="cantidad_minima" name="cantidad_minima" 
                               value="<?php echo $producto_edit['cantidad_minima'] ?? '5'; ?>" required>
                        <small class="text-muted">Cuando el stock llegue a este número, se mostrará una alerta</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio Venta</th>
                        <th>Stock</th>
                        <th>Valor Total</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $productos = obtenerRegistros("
                        SELECT p.*, c.nombre as categoria_nombre, c.color 
                        FROM productos p 
                        LEFT JOIN categorias c ON p.categoria_id = c.id 
                        WHERE p.activo = 1 
                        ORDER BY p.nombre
                    ");
                    ?>
                    <?php foreach ($productos as $producto): ?>
                        <?php 
                        $estado = '';
                        $clase_estado = '';
                        if ($producto['cantidad'] == 0) {
                            $estado = 'Agotado';
                            $clase_estado = 'bg-danger';
                        } elseif ($producto['cantidad'] <= $producto['cantidad_minima']) {
                            $estado = 'Stock Bajo';
                            $clase_estado = 'bg-warning';
                        } else {
                            $estado = 'En Stock';
                            $clase_estado = 'bg-success';
                        }
                        ?>
                        <tr>
                            <td><code><?php echo $producto['codigo']; ?></code></td>
                            <td>
                                <strong><?php echo $producto['nombre']; ?></strong>
                                <?php if ($producto['descripcion']): ?>
                                    <br><small class="text-muted"><?php echo substr($producto['descripcion'], 0, 50); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($producto['categoria_nombre']): ?>
                                    <span class="badge bg-<?php echo $producto['color']; ?>">
                                        <?php echo $producto['categoria_nombre']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Sin categoría</span>
                                <?php endif; ?>
                            </td>
                            <td>$<?php echo number_format($producto['precio_venta'], 0); ?></td>
                            <td>
                                <span class="badge <?php echo $clase_estado; ?>">
                                    <?php echo $producto['cantidad']; ?> unidades
                                </span>
                            </td>
                            <td>$<?php echo number_format($producto['precio_venta'] * $producto['cantidad'], 0); ?></td>
                            <td>
                                <span class="badge <?php echo $clase_estado; ?>"><?php echo $estado; ?></span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="productos.php?action=edit&id=<?php echo $producto['id']; ?>" 
                                       class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#productoModal"
                                       onclick="cargarDatosProducto(<?php echo htmlspecialchars(json_encode($producto)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="movimientos.php?producto_id=<?php echo $producto['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-exchange-alt"></i>
                                    </a>
                                    <a href="productos.php?action=delete&id=<?php echo $producto['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('¿Estás seguro de eliminar este producto?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <?php if (count($productos) == 0): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                <p class="lead">No hay productos registrados</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productoModal">
                                    <i class="fas fa-plus"></i> Agregar el primer producto
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function cargarDatosProducto(producto) {
    document.getElementById('producto_id').value = producto.id;
    document.getElementById('codigo').value = producto.codigo;
    document.getElementById('nombre').value = producto.nombre;
    document.getElementById('descripcion').value = producto.descripcion || '';
    document.getElementById('categoria_id').value = producto.categoria_id;
    document.getElementById('precio_compra').value = producto.precio_compra;
    document.getElementById('precio_venta').value = producto.precio_venta;
    document.getElementById('cantidad').value = producto.cantidad;
    document.getElementById('cantidad_minima').value = producto.cantidad_minima;
    
    // Cambiar título del modal
    document.querySelector('#productoModal .modal-title').textContent = 'Editar Producto';
}

// Limpiar formulario al cerrar modal
document.getElementById('productoModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('productoForm').reset();
    document.getElementById('producto_id').value = '';
    document.querySelector('#productoModal .modal-title').textContent = 'Nuevo Producto';
});
</script>

<?php include 'includes/footer.php'; ?>