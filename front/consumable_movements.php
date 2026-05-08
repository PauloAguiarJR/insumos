<?php
/**
 * Aba de saídas no insumo
 */

include_once(GLPI_ROOT . '/inc/includes.php');

Session::checkRight("plugin_insumos_movement", READ);

$items_id = $_GET['items_id'] ?? 0;

$item = new ConsumableItem();
if (!$item->getFromDB($items_id)) {
    echo "<div class='alert alert-danger'>Insumo não encontrado</div>";
    return;
}

// Filtros
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Processar estorno via GET (responde apenas com a tabela atualizada)
$showOnlyTable = false;
if (isset($_GET['estorno']) && isset($_GET['movement_id'])) {
    Session::checkRight("plugin_insumos_movement", UPDATE);
    
    $movement_id = $_GET['movement_id'] ?? 0;
    if ($movement_id) {
        PluginInsumosMovement::removeFromTicket($movement_id);
    }
    $showOnlyTable = true;
}

// Se for uma requisição AJAX de estorno, retorna só a tabela
if ($showOnlyTable) {
    echo "<div style='padding: 10px;'>";
    
    // Estoque atual
    $stock = PluginInsumosMovement::getAvailableStock($items_id);
    $stock_class = PluginInsumosMovement::getStockLevelClass($items_id);
    $stock_text = PluginInsumosMovement::getStockLevelText($items_id);
    
    echo "<div id='stock-info' style='margin-bottom: 15px; padding: 12px; background: #f8f9fa; border-radius: 5px;'>";
    echo "<strong>Estoque Atual:</strong> <span class='$stock_class'>$stock</span> ($stock_text)";
    echo "</div>";
    
    // Tabela de movimentações
    $movements = PluginInsumosMovement::getConsumableMovements($items_id, $start_date, $end_date);
    
    echo "<h4>Movimentações</h4>";
    echo "<table class='tab_cadre_fixehov' width='100%'>";
    echo "<tr class='tab_bg_2'><th>Código</th><th>Chamado</th><th>Qtd</th><th>Tipo</th><th>Status</th><th>Técnico</th><th>Requerente</th><th>Data</th><th>Ações</th></tr>";
    
    $total = 0;
    foreach ($movements as $mov) {
        $total++;
        $type_text = $mov['movement_type'] == PluginInsumosMovement::TYPE_OUTPUT ? 'Saída' : 'Estorno';
        $status_text = $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE ? 'Ativo' : 'Estornado';
        $type_color = $mov['movement_type'] == PluginInsumosMovement::TYPE_OUTPUT ? '#dc3545' : '#28a745';
        $status_bg = $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE ? '#28a745' : '#6c757d';
        
        echo "<tr class='tab_bg_1'>";
        echo "<td>" . $mov['movement_code'] . "</td>";
        echo "<td>";
        if ($mov['ticket_id']) {
            echo "<a href='" . Ticket::getFormURLWithID($mov['ticket_id']) . "' target='_blank'>";
            echo htmlspecialchars($mov['ticket_name']) . " (#" . $mov['ticket_id'] . ")";
            echo "</a>";
        } else {
            echo "-";
        }
        echo "</td>";
        echo "<td style='text-align:center;'>" . $mov['quantity'] . "</td>";
        echo "<td><span style='color:" . $type_color . ";font-weight:bold;'>" . $type_text . "</span></td>";
        echo "<td><span style='background:" . $status_bg . ";color:white;padding:2px 8px;border-radius:10px;font-size:11px;'>" . $status_text . "</span></td>";
        echo "<td>" . htmlspecialchars($mov['user_name']) . "</td>";
        echo "<td>" . htmlspecialchars($mov['requester_name'] ?? '-') . "</td>";
        echo "<td style='font-size:11px;'>" . Html::convDateTime($mov['date_creation']) . "</td>";
        echo "<td style='text-align:center;'>";
        
        if (Session::haveRight("plugin_insumos_movement", UPDATE) && 
            $mov['movement_type'] == PluginInsumosMovement::TYPE_OUTPUT && 
            $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE) {
            
            echo "<a href='#' onclick='estornarInsumo(" . $mov['id'] . ");return false;' style='background:#dc3545;color:white;padding:3px 8px;border-radius:3px;cursor:pointer;font-size:11px;text-decoration:none;'>Estornar</a>";
        }
        
        echo "</td></tr>";
    }
    
    if ($total == 0) {
        echo "<tr><td colspan='9' style='text-align:center; padding: 20px; color: #999;'>Nenhuma movimentação encontrada</td></tr>";
    }
    
    echo "</table>";
    
    // Script AJAX para estorno
    $baseUrl = Plugin::getWebDir('insumos') . '/front/consumable_movements.php';
    echo "<script>
    function estornarInsumo(movement_id) {
        if (!confirm('Confirmar estorno?')) return;
        var url = '" . $baseUrl . "?items_id=" . $items_id . "&movement_id=' + movement_id + '&estorno=1&start_date=" . $start_date . "&end_date=" . $end_date . "';
        
        fetch(url)
            .then(response => response.text())
            .then(html => {
                var parser = new DOMParser();
                var doc = parser.parseFromString(html, 'text/html');
                var stockInfo = doc.querySelector('#stock-info');
                var tabela = doc.querySelector('table');
                
                if (stockInfo) {
                    document.querySelector('#stock-info').innerHTML = stockInfo.innerHTML;
                }
                if (tabela) {
                    document.querySelector('table.tab_cadre_fixehov').innerHTML = tabela.innerHTML;
                    var script = doc.querySelector('script');
                    if (script) eval(script.textContent);
                }
            });
    }
    </script>";
    echo "</div>";
    exit;
}

echo "<div style='padding: 10px;'>";

// Estoque atual
$stock = PluginInsumosMovement::getAvailableStock($items_id);
$stock_class = PluginInsumosMovement::getStockLevelClass($items_id);
$stock_text = PluginInsumosMovement::getStockLevelText($items_id);

echo "<div id='stock-info' style='margin-bottom: 15px; padding: 12px; background: #f8f9fa; border-radius: 5px;'>";
echo "<strong>Estoque Atual:</strong> <span class='$stock_class'>$stock</span> ($stock_text)";
echo "</div>";

// Filtros de data via AJAX
echo "<div style='margin-bottom: 20px; padding: 12px; background: #f5f5f5; border-radius: 5px;'>";
echo "<div style='display: flex; align-items: center; gap: 10px;'>";
echo "<label style='white-space: nowrap;'><strong>Período:</strong></label>";
echo "<input type='date' id='filter_start_date' value='" . $start_date . "' style='padding:5px;border:1px solid #ccc;border-radius:3px;'>";
echo "<label style='white-space: nowrap;'>até</label>";
echo "<input type='date' id='filter_end_date' value='" . $end_date . "' style='padding:5px;border:1px solid #ccc;border-radius:3px;'>";
echo "<button type='button' onclick='filtrarMovimentacoes()' class='submit' style='margin-left:10px;padding:5px 15px;cursor:pointer;'>Filtrar</button>";
echo "</div>";
echo "</div>";

// Script para filtro AJAX
echo "<script>
function filtrarMovimentacoes() {
    var start = document.getElementById('filter_start_date').value;
    var end = document.getElementById('filter_end_date').value;
    var url = '" . Plugin::getWebDir('insumos') . "/front/consumable_movements.php?items_id=" . $items_id . "&start_date=' + start + '&end_date=' + end;
    
    fetch(url)
        .then(response => response.text())
        .then(html => {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var stockInfo = doc.querySelector('#stock-info');
            var tabela = doc.querySelector('table');
            
            if (stockInfo) {
                document.querySelector('#stock-info').innerHTML = stockInfo.innerHTML;
            }
            if (tabela) {
                document.querySelector('table.tab_cadre_fixehov').innerHTML = tabela.innerHTML;
                var scripts = doc.querySelectorAll('script');
                scripts.forEach(function(s) { eval(s.textContent); });
            }
        });
}
</script>";

// Tabela de movimentações
$movements = PluginInsumosMovement::getConsumableMovements($items_id, $start_date, $end_date);

echo "<h4>Movimentações</h4>";
echo "<table class='tab_cadre_fixehov' width='100%'>";
echo "<tr class='tab_bg_2'><th>Código</th><th>Chamado</th><th>Qtd</th><th>Tipo</th><th>Status</th><th>Técnico</th><th>Requerente</th><th>Data</th><th>Ações</th></tr>";

$total = 0;
foreach ($movements as $mov) {
    $total++;
    $type_text = $mov['movement_type'] == PluginInsumosMovement::TYPE_OUTPUT ? 'Saída' : 'Estorno';
    $status_text = $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE ? 'Ativo' : 'Estornado';
    $type_color = $mov['movement_type'] == PluginInsumosMovement::TYPE_OUTPUT ? '#dc3545' : '#28a745';
    $status_bg = $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE ? '#28a745' : '#6c757d';
    
    echo "<tr class='tab_bg_1'>";
    echo "<td>" . $mov['movement_code'] . "</td>";
    echo "<td>";
    if ($mov['ticket_id']) {
        echo "<a href='" . Ticket::getFormURLWithID($mov['ticket_id']) . "' target='_blank'>";
        echo htmlspecialchars($mov['ticket_name']) . " (#" . $mov['ticket_id'] . ")";
        echo "</a>";
    } else {
        echo "-";
    }
    echo "</td>";
    echo "<td style='text-align:center;'>" . $mov['quantity'] . "</td>";
    echo "<td><span style='color:" . $type_color . ";font-weight:bold;'>" . $type_text . "</span></td>";
    echo "<td><span style='background:" . $status_bg . ";color:white;padding:2px 8px;border-radius:10px;font-size:11px;'>" . $status_text . "</span></td>";
    echo "<td>" . htmlspecialchars($mov['user_name']) . "</td>";
    echo "<td>" . htmlspecialchars($mov['requester_name'] ?? '-') . "</td>";
    echo "<td style='font-size:11px;'>" . Html::convDateTime($mov['date_creation']) . "</td>";
    echo "<td style='text-align:center;'>";
    
    if (Session::haveRight("plugin_insumos_movement", UPDATE) && 
        $mov['movement_type'] == PluginInsumosMovement::TYPE_OUTPUT && 
        $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE) {
        
        echo "<a href='#' onclick='estornarInsumo(" . $mov['id'] . ");return false;' style='background:#dc3545;color:white;padding:3px 8px;border-radius:3px;cursor:pointer;font-size:11px;text-decoration:none;'>Estornar</a>";
    }
    
    echo "</td></tr>";
}

if ($total == 0) {
    echo "<tr><td colspan='9' style='text-align:center; padding: 20px; color: #999;'>Nenhuma movimentação encontrada</td></tr>";
}

echo "</table>";

// Script AJAX
$baseUrl = Plugin::getWebDir('insumos') . '/front/consumable_movements.php';
echo "<script>
function estornarInsumo(movement_id) {
    if (!confirm('Confirmar estorno?')) return;
    var url = '" . $baseUrl . "?items_id=" . $items_id . "&movement_id=' + movement_id + '&estorno=1&start_date=" . $start_date . "&end_date=" . $end_date . "';
    
    fetch(url)
        .then(response => response.text())
        .then(html => {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var stockInfo = doc.querySelector('#stock-info');
            var tabela = doc.querySelector('table');
            
            if (stockInfo) {
                document.querySelector('#stock-info').innerHTML = stockInfo.innerHTML;
            }
            if (tabela) {
                document.querySelector('table.tab_cadre_fixehov').innerHTML = tabela.innerHTML;
                var scripts = doc.querySelectorAll('script');
                scripts.forEach(function(s) { eval(s.textContent); });
            }
        });
}
</script>";

echo "</div>";