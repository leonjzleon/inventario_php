<!-- reportes.php -->
<?php
session_start();
require_once 'config/database.php';

include 'includes/header.php';

// Obtener datos para reportes
$total_productos = obtenerRegistro("SELECT COUNT(*) as total FROM productos WHERE activo = 1")['total'];
$total_categorias = obtenerRegistro("SELECT COUNT(*) as total FROM categorias WHERE activo = 1")['total'];
$valor_inventario = obtenerValorTotalInventario();

// Productos por categoría
$productos_por_categoria = obtenerRegistros("
    SELECT c.nombre as categoria, COUNT(p.id) as cantidad, SUM(p.precio_venta * p.cantidad) as valor_total
    FROM categorias c
    LEFT JOIN productos p ON c.id = p.categoria_id AND p.activo = 1
    WHERE c.activo = 1
    GROUP BY c.id
    ORDER BY cantidad DESC
");

// Productos con más movimientos (más vendidos)
$productos_top = obtenerRegistros("
    SELECT p.nombre, COUNT(m.id) as total_movimientos, SUM(m.cantidad) as total_cantidad
    FROM productos p
    JOIN movimientos m ON p.id = m.producto_id
    WHERE m.tipo = 'salida'
    GROUP BY p.id
    ORDER BY total_cantidad DESC
    LIMIT 10
");

// Movimientos por mes
$movimientos_mensuales = obtenerRegistros("
    SELECT 
        DATE_FORMAT(fecha, '%Y-%m') as mes,
        SUM(CASE WHEN tipo = 'entrada' THEN cantidad ELSE 0 END) as entradas,
        SUM(CASE WHEN tipo = 'salida' THEN cantidad ELSE 0 END) as salidas
    FROM movimientos
    WHERE fecha >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(fecha, '%Y-%m')
    ORDER BY mes DESC
");

// Productos con stock bajo
$stock_bajo = obtenerProductosStockBajo();

// Productos agotados
$agotados = obtenerProductosAgotados();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="fas fa-chart-bar"></i> Reportes del Inventario</h2>
        <p class="text-muted">Análisis detallado de tu inventario</p>
    </div>
</div>

<!-- Tarjetas resumen -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6>Total Productos</h6>
                <h3><?php echo $total_productos; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6>Categorías</h6>
                <h3><?php echo $total_categorias; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6>Valor del Inventario</h6>
                <h3>$<?php echo number_format($valor_inventario, 0); ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Productos por categoría -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-chart-pie"></i> Productos por Categoría</h5>
            </div>
            <div class="card-body">
                <canvas id="categoriasChart" height="250"></canvas>
                <div class="table-responsive mt-3">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Categoría</th>
                                <th>Cantidad</th>
                                <th>Valor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos_por_categoria as $cat): ?>
                                <tr>
                                    <td><?php echo $cat['categoria']; ?></td>
                                    <td><?php echo $cat['cantidad']; ?></td>
                                    <td>$<?php echo number_format($cat['valor_total'], 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Productos más vendidos -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5><i class="fas fa-trophy"></i> Productos Más Vendidos</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($productos_top as $producto): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo $producto['nombre']; ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo $producto['total_movimientos']; ?> ventas</small>
                                </div>
                                <span class="badge bg-primary"><?php echo $producto['total_cantidad']; ?> unidades</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (count($productos_top) == 0): ?>
                        <p class="text-center text-muted">No hay datos de ventas aún</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Movimientos mensuales -->
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5><i class="fas fa-chart-line"></i> Movimientos Mensuales</h5>
            </div>
            <div class="card-body">
                <canvas id="movimientosChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Stock bajo -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="fas fa-exclamation-triangle"></i> Productos con Stock Bajo</h5>
            </div>
            <div class="card-body">
                <?php if (count($stock_bajo) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($stock_bajo as $producto): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $producto['nombre']; ?></strong>
                                        <br>
                                        <small>Stock actual: <?php echo $producto['cantidad']; ?> / Mínimo: <?php echo $producto['cantidad_minima']; ?></small>
                                    </div>
                                    <a href="productos.php?action=edit&id=<?php echo $producto['id']; ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Ajustar
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-success">
                        <i class="fas fa-check-circle"></i> No hay productos con stock bajo
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Productos agotados -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5><i class="fas fa-times-circle"></i> Productos Agotados</h5>
            </div>
            <div class="card-body">
                <?php if (count($agotados) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($agotados as $producto): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $producto['nombre']; ?></strong>
                                        <br>
                                        <small class="text-danger">Sin stock disponible</small>
                                    </div>
                                    <a href="movimientos.php?producto_id=<?php echo $producto['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus"></i> Ingresar Stock
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-success">
                        <i class="fas fa-check-circle"></i> No hay productos agotados
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Gráfico de categorías
const ctx1 = document.getElementById('categoriasChart').getContext('2d');
new Chart(ctx1, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($productos_por_categoria, 'categoria')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($productos_por_categoria, 'cantidad')); ?>,
            backgroundColor: ['#3498db', '#2ecc71', '#f39c12', '#e74c3c', '#9b59b6', '#1abc9c']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Gráfico de movimientos
const ctx2 = document.getElementById('movimientosChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($movimientos_mensuales, 'mes')); ?>,
        datasets: [
            {
                label: 'Entradas',
                data: <?php echo json_encode(array_column($movimientos_mensuales, 'entradas')); ?>,
                backgroundColor: 'rgba(46, 204, 113, 0.5)',
                borderColor: '#2ecc71',
                borderWidth: 1
            },
            {
                label: 'Salidas',
                data: <?php echo json_encode(array_column($movimientos_mensuales, 'salidas')); ?>,
                backgroundColor: 'rgba(231, 76, 60, 0.5)',
                borderColor: '#e74c3c',
                borderWidth: 1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Cantidad de productos'
                }
            },
            x: {
                title: {
                    display: true,
                    text: 'Mes'
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>