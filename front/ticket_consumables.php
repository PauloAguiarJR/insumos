<?php
include_once(GLPI_ROOT . '/inc/includes.php');
Session::checkRight("plugin_insumos_movement", READ);

global $CFG_GLPI;

$tickets_id = $_GET['tickets_id'] ?? 0;
if (!$tickets_id) {
    echo "<div class='alert alert-danger'>Chamado não encontrado</div>";
    exit;
}

// Processar via GET
if (isset($_GET['add_consumable'])) {
    $items_id = $_GET['items_id'] ?? 0;
    $quantity = (int)($_GET['quantity'] ?? 0);
    
    if ($items_id && $quantity > 0) {
        PluginInsumosMovement::addToTicket($tickets_id, $items_id, $quantity);
    }
}

if (isset($_GET['estorno'])) {
    $movement_id = $_GET['movement_id'] ?? 0;
    if ($movement_id) {
        PluginInsumosMovement::removeFromTicket($movement_id);
    }
}

echo "<div style='padding:10px;'>";

// Stats
$stats = PluginInsumosMovement::getStatistics();
echo "<div style='display:flex;gap:15px;margin-bottom:20px;'>";
echo "<div style='flex:1;padding:12px;background:#e8f5e9;border-radius:5px;text-align:center;'><div style='font-size:22px;font-weight:bold;'>".($stats['today_total']??0)."</div><div style='color:#666;font-size:12px;'>Consumido hoje</div></div>";
echo "<div style='flex:1;padding:12px;background:#e3f2fd;border-radius:5px;text-align:center;'><div style='font-size:22px;font-weight:bold;'>".($stats['month_total']??0)."</div><div style='color:#666;font-size:12px;'>Consumido no mês</div></div>";
echo "</div>";

// Formulário
if (Session::haveRight("plugin_insumos_movement", CREATE)) {
    echo "<div style='margin-bottom:20px;padding:12px;background:#f5f5f5;border-radius:5px;'>";
    echo "<h4 style='margin-top:0;'>Adicionar Insumo</h4>";
    echo "<div style='display:flex;gap:10px;align-items:flex-end;'>";
    echo "<div style='flex:2;'><label style='font-size:12px;'>Insumo</label><br>";
    echo "<select id='items_select' style='width:100%;padding:5px;'>";
    echo "<option value=''>-- Selecione --</option>";
    
    global $DB;
    $items = $DB->request([
        'SELECT' => ['id', 'name'],
        'FROM'   => 'glpi_consumableitems',
        'WHERE'  => ['is_deleted' => 0],
        'ORDER'  => 'name ASC'
    ]);
    foreach ($items as $item) {
        $stock = PluginInsumosMovement::getAvailableStock($item['id']);
        echo "<option value='".$item['id']."'>".htmlspecialchars($item['name'])." (Estoque: ".$stock.")</option>";
    }
    echo "</select></div>";
    echo "<div style='flex:1;'><label style='font-size:12px;'>Quantidade</label><br><input type='number' id='quantity_input' min='1' value='1' style='width:100%;padding:5px;'></div>";
    echo "<div><button onclick='addInsumo()' style='padding:6px 15px;background:#4caf50;color:white;border:none;border-radius:3px;cursor:pointer;font-weight:bold;'>Adicionar</button></div>";
    echo "</div></div>";
}

// Tabela
$consumables = PluginInsumosMovement::getTicketConsumables($tickets_id);
echo "<h4>Insumos Utilizados</h4>";
echo "<div id='tabela_insumos'>";
echo "<table class='tab_cadre_fixehov' width='100%'>";
echo "<tr class='tab_bg_2'><th>Código</th><th>Insumo</th><th>Qtd</th><th>Data</th><th>Técnico</th><th>Requerente</th><th>Ações</th></tr>";

$total = 0;
foreach ($consumables as $c) {
    $total++;
    echo "<tr class='tab_bg_1'>";
    echo "<td>".$c['movement_code']."</td>";
    echo "<td>".htmlspecialchars($c['consumable_name'])."</td>";
    echo "<td style='text-align:center;'>".$c['quantity']."</td>";
    echo "<td style='font-size:11px;'>".Html::convDateTime($c['date_creation'])."</td>";
    echo "<td>".htmlspecialchars($c['user_name'])."</td>";
    echo "<td>".htmlspecialchars($c['requester_name'] ?? '-')."</td>";
    echo "<td style='text-align:center;'>";
    if (Session::haveRight("plugin_insumos_movement", UPDATE) && $c['status'] == 1) {
        echo "<a href='#' onclick='estornar(".$c['movement_id'].");return false;' style='background:#dc3545;color:white;padding:3px 8px;border-radius:3px;cursor:pointer;font-size:11px;text-decoration:none;'>Estornar</a>";
    }
    echo "</td></tr>";
}

if ($total == 0) {
    echo "<tr><td colspan='7' style='text-align:center;padding:20px;color:#999;'>Nenhum insumo adicionado</td></tr>";
}

echo "</table></div></div>";

// Script AJAX
$baseUrl = $CFG_GLPI['root_doc'] . '/plugins/insumos/front/ticket_consumables.php';
echo "<script>
function addInsumo() {
    var items_id = document.getElementById('items_select').value;
    var quantity = document.getElementById('quantity_input').value;
    if (!items_id || !quantity) {
        alert('Selecione um insumo e quantidade!');
        return;
    }
    var url = '" . $baseUrl . "?tickets_id=" . $tickets_id . "&add_consumable=1&items_id=' + items_id + '&quantity=' + quantity;
    
    fetch(url)
        .then(response => response.text())
        .then(html => {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var tabela = doc.querySelector('#tabela_insumos');
            if (tabela) {
                document.getElementById('tabela_insumos').innerHTML = tabela.innerHTML;
            }
            document.getElementById('items_select').value = '';
            document.getElementById('quantity_input').value = '1';
        });
}

function estornar(movement_id) {
    if (!confirm('Confirmar estorno?')) return;
    var url = '" . $baseUrl . "?tickets_id=" . $tickets_id . "&estorno=1&movement_id=' + movement_id;
    
    fetch(url)
        .then(response => response.text())
        .then(html => {
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var tabela = doc.querySelector('#tabela_insumos');
            if (tabela) {
                document.getElementById('tabela_insumos').innerHTML = tabela.innerHTML;
            }
        });
}
</script>";