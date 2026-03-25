// js/scripts.js
$(document).ready(function() {
    // Auto-cerrar alertas después de 5 segundos
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Confirmar eliminación
    $('.btn-delete').click(function(e) {
        if (!confirm('¿Estás seguro de eliminar este registro?')) {
            e.preventDefault();
        }
    });
    
    // Formatear precios en inputs
    $('input[type="number"]').on('change', function() {
        if ($(this).attr('step') === '0.01') {
            let valor = parseFloat($(this).val());
            if (!isNaN(valor)) {
                $(this).val(valor.toFixed(2));
            }
        }
    });
    
    // Buscar en tabla en tiempo real
    $('#buscarProducto').on('keyup', function() {
        let valor = $(this).val().toLowerCase();
        $('#tablaProductos tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(valor) > -1);
        });
    });
    
    // Tooltips
    $('[data-toggle="tooltip"]').tooltip();
});