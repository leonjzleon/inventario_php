<!-- categorias.php -->
<?php
session_start();
require_once 'config/database.php';

// Procesar acciones
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Eliminar categoría
if ($action == 'delete' && $id > 0) {
    // Verificar si tiene productos asociados
    $productos = obtenerRegistros("SELECT id FROM productos WHERE categoria_id = $id AND activo = 1");
    if (count($productos) > 0) {
        mostrarMensaje("No se puede eliminar la categoría porque tiene productos asociados", "danger");
    } else {
        $sql = "DELETE FROM categorias WHERE id = $id";
        if (ejecutarConsulta($sql)) {
            mostrarMensaje("Categoría eliminada exitosamente", "success");
        } else {
            mostrarMensaje("Error al eliminar la categoría", "danger");
        }
    }
    header("Location: categorias.php");
    exit();
}

// Guardar categoría
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = escapar($_POST['nombre']);
    $descripcion = escapar($_POST['descripcion']);
    $icono = escapar($_POST['icono']);
    $color = escapar($_POST['color']);
    $categoria_id = isset($_POST['categoria_id']) ? intval($_POST['categoria_id']) : 0;
    
    if ($categoria_id > 0) {
        // Actualizar categoría
        $sql = "UPDATE categorias SET 
                nombre = '$nombre',
                descripcion = '$descripcion',
                icono = '$icono',
                color = '$color'
                WHERE id = $categoria_id";
        
        if (ejecutarConsulta($sql)) {
            mostrarMensaje("Categoría actualizada exitosamente", "success");
        } else {
            mostrarMensaje("Error al actualizar la categoría", "danger");
        }
    } else {
        // Crear nueva categoría
        $sql = "INSERT INTO categorias (nombre, descripcion, icono, color) 
                VALUES ('$nombre', '$descripcion', '$icono', '$color')";
        
        if (ejecutarConsulta($sql)) {
            mostrarMensaje("Categoría creada exitosamente", "success");
        } else {
            mostrarMensaje("Error al crear la categoría", "danger");
        }
    }
    header("Location: categorias.php");
    exit();
}

include 'includes/header.php';

$categorias = obtenerRegistros("SELECT * FROM categorias ORDER BY nombre");
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h2><i class="fas fa-tags"></i> Gestión de Categorías</h2>
    </div>
    <div class="col-md-6 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoriaModal">
            <i class="fas fa-plus"></i> Nueva Categoría
        </button>
    </div>
</div>

<!-- Estadísticas -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6>Total Categorías</h6>
                <h3><?php echo count($categorias); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6>Categorías con Productos</h6>
                <h3><?php 
                    $con_productos = 0;
                    foreach ($categorias as $cat) {
                        $productos = obtenerRegistros("SELECT id FROM productos WHERE categoria_id = {$cat['id']} AND activo = 1 LIMIT 1");
                        if (count($productos) > 0) $con_productos++;
                    }
                    echo $con_productos;
                ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Modal para categoría -->
<div class="modal fade" id="categoriaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre de la Categoría *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="icono" class="form-label">Icono (FontAwesome)</label>
                            <input type="text" class="form-control" id="icono" name="icono" value="fa-tag" placeholder="fa-tag">
                            <small class="text-muted">Ej: fa-box, fa-apple-alt</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="color" class="form-label">Color</label>
                            <select class="form-control" id="color" name="color">
                                <option value="primary">Azul</option>
                                <option value="success">Verde</option>
                                <option value="danger">Rojo</option>
                                <option value="warning">Amarillo</option>
                                <option value="info">Celeste</option>
                                <option value="secondary">Gris</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Categoría</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Lista de categorías -->
<div class="row">
    <?php foreach ($categorias as $categoria): ?>
        <?php 
        $total_productos = obtenerRegistro("SELECT COUNT(*) as total FROM productos WHERE categoria_id = {$categoria['id']} AND activo = 1")['total'];
        $valor_total = obtenerRegistro("SELECT SUM(precio_venta * cantidad) as total FROM productos WHERE categoria_id = {$categoria['id']} AND activo = 1")['total'] ?? 0;
        ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="card-title">
                                <i class="fas <?php echo $categoria['icono']; ?> text-<?php echo $categoria['color']; ?>"></i>
                                <?php echo $categoria['nombre']; ?>
                            </h5>
                            <p class="card-text text-muted small">
                                <?php echo $categoria['descripcion'] ?: 'Sin descripción'; ?>
                            </p>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-link" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#categoriaModal"
                                       onclick="cargarCategoria(<?php echo htmlspecialchars(json_encode($categoria)); ?>)">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item text-danger" href="categorias.php?action=delete&id=<?php echo $categoria['id']; ?>"
                                       onclick="return confirm('¿Estás seguro de eliminar esta categoría?')">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-primary">
                                <i class="fas fa-box"></i> <?php echo $total_productos; ?> productos
                            </span>
                            <span class="text-success">
                                <i class="fas fa-dollar-sign"></i> $<?php echo number_format($valor_total, 0); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="productos.php?categoria=<?php echo $categoria['id']; ?>" class="btn btn-sm btn-outline-primary w-100">
                        <i class="fas fa-eye"></i> Ver Productos
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function cargarCategoria(categoria) {
    document.querySelector('#categoriaModal .modal-title').textContent = 'Editar Categoría';
    document.getElementById('nombre').value = categoria.nombre;
    document.getElementById('descripcion').value = categoria.descripcion || '';
    document.getElementById('icono').value = categoria.icono;
    document.getElementById('color').value = categoria.color;
    
    // Agregar campo oculto para ID
    if (!document.getElementById('categoria_id')) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.id = 'categoria_id';
        input.name = 'categoria_id';
        document.querySelector('#categoriaModal form').appendChild(input);
    }
    document.getElementById('categoria_id').value = categoria.id;
}

document.getElementById('categoriaModal').addEventListener('hidden.bs.modal', function () {
    document.querySelector('#categoriaModal form').reset();
    document.querySelector('#categoriaModal .modal-title').textContent = 'Nueva Categoría';
    const hiddenInput = document.getElementById('categoria_id');
    if (hiddenInput) hiddenInput.remove();
});
</script>

<?php include 'includes/footer.php'; ?>