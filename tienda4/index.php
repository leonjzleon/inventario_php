<!-- index.php -->
<?php
session_start();
require_once 'config/database.php';
include 'includes/header.php';

// Obtener estadísticas
$total_productos = obtenerRegistro("SELECT COUNT(*) as total FROM productos WHERE activo = 1")['total'];
$total_categorias = obtenerRegistro("SELECT COUNT(*) as total FROM categorias WHERE activo = 1")['total'];
$valor_inventario = obtenerValorTotalInventario();
$productos_bajo_stock = count(obtenerProductosStockBajo());
$productos_agotados = count(obtenerProductosAgotados());

// Últimos movimientos
$ultimos_movimientos = obtenerRegistros("
    SELECT m.*, p.nombre as producto_nombre 
    FROM movimientos m 
    JOIN productos p ON m.producto_id = p.id 
    ORDER BY m.fecha DESC 
    LIMIT 5
");

// Productos con más stock
$productos_top = obtenerRegistros("
    SELECT * FROM productos 
    WHERE activo = 1 
    ORDER BY cantidad DESC 
    LIMIT 5
");
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="fas fa-tachometer-alt"></i> Panel de Control</h2>
        <p class="text-muted">Bienvenido al sistema de inventario de tu tienda</p>
    </div>
</div>

<!-- Tarjetas de estadísticas -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Productos</h6>
                        <h3><?php echo $total_productos; ?></h3>
                    </div>
                    <i class="fas fa-box fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Categorías</h6>
                        <h3><?php echo $total_categorias; ?></h3>
                    </div>
                    <i class="fas fa-tags fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Valor Inventario</h6>
                        <h3>$<?php echo number_format($valor_inventario, 0); ?></h3>
                    </div>
                    <i class="fas fa-dollar-sign fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Stock Bajo</h6>
                        <h3><?php echo $productos_bajo_stock; ?></h3>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Productos con stock bajo -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="fas fa-exclamation-triangle"></i> Productos con Stock Bajo</h5>
            </div>
            <div class="card-body">
                <?php $productos_bajo = obtenerProductosStockBajo(); ?>
                <?php if (count($productos_bajo) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($productos_bajo as $producto): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $producto['nombre']; ?></strong>
                                        <br>
                                        <small class="text-muted">Stock actual: <?php echo $producto['cantidad']; ?> / Mínimo: <?php echo $producto['cantidad_minima']; ?></small>
                                    </div>
                                    <a href="productos.php?action=edit&id=<?php echo $producto['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Ajustar
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No hay productos con stock bajo</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Últimos movimientos -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5><i class="fas fa-history"></i> Últimos Movimientos</h5>
            </div>
            <div class="card-body">
                <?php if (count($ultimos_movimientos) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($ultimos_movimientos as $movimiento): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $movimiento['producto_nombre']; ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('d/m/Y H:i', strtotime($movimiento['fecha'])); ?>
                                        </small>
                                    </div>
                                    <div>
                                        <?php if ($movimiento['tipo'] == 'entrada'): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-plus"></i> +<?php echo $movimiento['cantidad']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-minus"></i> -<?php echo $movimiento['cantidad']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($movimiento['descripcion']): ?>
                                    <small class="text-muted"><?php echo $movimiento['descripcion']; ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No hay movimientos registrados</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Productos más vendidos -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5><i class="fas fa-chart-line"></i> Productos con Más Stock</h5>
            </div>
            <div class="card-body">
                <?php if (count($productos_top) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($productos_top as $producto): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $producto['nombre']; ?></strong>
                                        <br>
                                        <small class="text-muted">Código: <?php echo $producto['codigo']; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-primary">Stock: <?php echo $producto['cantidad']; ?></span>
                                        <br>
                                        <small>$<?php echo number_format($producto['precio_venta'], 0); ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No hay productos registrados</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Acciones rápidas -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-bolt"></i> Acciones Rápidas</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <a href="productos.php?action=create" class="btn btn-outline-primary w-100">
                            <i class="fas fa-plus"></i> Nuevo Producto
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="categorias.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-tags"></i> Gestionar Categorías
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="movimientos.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-exchange-alt"></i> Registrar Movimiento
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="reportes.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-chart-bar"></i> Ver Reportes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>