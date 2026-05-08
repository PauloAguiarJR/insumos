$(document).ready(function() {
    
    function addIcon() {
        // Ícone para aba Insumos no chamado
        $('.glpi_tabs a, .nav-tabs a, .tab-content a, a[data-bs-toggle="tab"]').each(function() {
            var text = $(this).text().trim();
            
            // Aba Insumos
            if (text === 'Insumos' && !$(this).find('i.fas').length) {
                $(this).html('<i class="fas fa-boxes" style="margin-right:5px; vertical-align:middle;"></i>' + text);
                $(this).css({
                    'display': 'inline-flex',
                    'align-items': 'center',
                    'gap': '5px'
                });
            }
            
            // Aba Saídas por chamado
            if (text === 'Saídas por chamado' && !$(this).find('i.fas').length) {
                $(this).html('<i class="fas fa-list" style="margin-right:5px; vertical-align:middle;"></i>' + text);
                $(this).css({
                    'display': 'inline-flex',
                    'align-items': 'center',
                    'gap': '5px'
                });
            }
        });
    }
    
    addIcon();
    setInterval(addIcon, 1000);
    
    // Confirmar estorno
    $(document).on('click', '.btn-estorno', function(e) {
        if (!confirm('Tem certeza que deseja estornar esta movimentação?')) {
            e.preventDefault();
            return false;
        }
    });
});