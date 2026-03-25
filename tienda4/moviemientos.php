<!-- movimientos.php -->
<?php
session_start();
require_once 'config/database.php';

// Procesar movimiento
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $producto_id = intval($_POST['producto_id']);
    $tipo = escapar($_POST['tipo']);
    $cantidad = intval($_POST['cantidad']);
    $descripcion = escapar($_POST['descripcion']);
    
    // Obtener producto actual
    $producto = obtenerRegistro("SELECT * FROM productos WHERE id = $producto_id");
    
    if ($producto) {
        if ($tipo == 'entrada') {
            $nueva_cantidad = $producto['cantidad'] + $cantidad;
        } else {
            if ($producto['cantidad'] >= $cantidad) {
                $nueva_cantidad = $producto['cantidad'] - $cantidad;
            } else {
                mostrarMensaje("No hay suficiente stock para realizar esta salida", "danger");
                header("Location: movimientos.php");
                exit();
            }
        }
        
        // Actualizar stock
        $update_sql = "UPDATE productos SET cantidad = $nueva_cantidad WHERE id = $producto_id";
        if (ejecutarConsulta($update_sql)) {
            // Registrar movimiento
            $mov_sql = "INSERT INTO movimientos (producto_id, tipo, cantidad, descripcion, usuario) 
                       VALUES ($producto_id, '$tipo', $cantidad, '$descripcion', 'usuario')";
            if (ejecutarConsulta($mov_sql)) {
                mostrarMensaje("Movimiento registrado exitosamente", "success");
            } else {
                mostrarMensaje("Error al registrar el movimiento", "danger");
            }
        } else {
            mostrarMensaje("Error al actualizar el stock", "danger");
        }
    }
    header("Location: movimientos.php");
    exit();
}

include 'includes/header.php';

$productos = obtenerRegistros("SELECT id, nombre, cantidad FROM productos WHERE activo = 1 ORDER BY nombre");
$movimientos = obtenerRegistros("
    SELECT m.*, p.nombre as producto_nombre 
    FROM movimientos m 
    JOIN productos p ON m.producto_id = p.id 
    ORDER BY m.fecha DESC 
    LIMIT 50
");

$producto_id = isset($_GET['producto_id']) ? intval($_GET['producto_id']) : 0;
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h2><i class="fas fa-exchange-alt"></i> Movimientos de Inventario</h2>
    </div>
</div>

<div class="row">
    <!-- Formulario de movimiento -->
    <div class="col-md-5 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-plus-circle"></i> Registrar Movimiento</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="producto_id" class="form-label">Producto *</label>
                        <select class="form-control" id="producto_id" name="producto_id" required>
                            <option value="">Seleccionar producto</option>
                            <?php foreach ($productos as $producto): ?>
                                <option value="<?php echo $producto['id']; ?>" 
                                    <?php echo ($producto_id == $producto['id']) ? 'selected' : ''; ?>>
                                    <?php echo $producto['nombre']; ?> (Stock: <?php echo $producto['cantidad']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tipo" class="form-label">Tipo de Movimiento *</label>
                        <select class="form-control" id="tipo" name="tipo" required>
                            <option value="entrada">Entrada (Compra)</option>
                            <option value="salida">Salida (Venta)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="cantidad" class="form-label">Cantidad *</label>
                        <input type="number" class="form-control" id="cantidad" name="cantidad" min="1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción / Motivo</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2" 
                                  placeholder="Ej: Compra a proveedor, Venta a cliente"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save"></i> Registrar Movimiento
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Lista de movimientos -->
    <div class="col-md-7 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5><i class="fas fa-history"></i> Últimos Movimientos</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Producto</th>
                                <th>Tipo</th>
                                <th>Cantidad</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimientos as $movimiento): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($movimiento['fecha'])); ?></td>
                                    <td><?php echo $movimiento['producto_nombre']; ?></td>
                                    <td>
                                        <?php if ($movimiento['tipo'] == 'entrada'): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-plus"></i> Entrada
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-minus"></i> Salida
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $movimiento['cantidad']; ?></td>
                                    <td><?php echo $movimiento['descripcion'] ?: '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (count($movimientos) == 0): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                                        <p>No hay movimientos registrados</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Cambiar texto según tipo de movimiento
document.getElementById('tipo').addEventListener('change', function() {
    const cantidadLabel = document.querySelector('label[for="cantidad"]');
    if (this.value == 'entrada') {
        cantidadLabel.innerHTML = 'Cantidad a Ingresar *';
    } else {
        cantidadLabel.innerHTML = 'Cantidad a Retirar *';
    }
});
</script>

<?php include 'includes/footer.php'; ?>