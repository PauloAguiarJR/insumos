<?php
/**
 * Relatório gerencial de insumos
 */

include_once(GLPI_ROOT . '/inc/includes.php');

Session::checkRight("plugin_insumos_report", READ);

// Filtros
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$items_id = $_GET['items_id'] ?? 0;
$users_id = $_GET['users_id'] ?? 0;
$requester_id = $_GET['requester_id'] ?? 0;

// ============================================
// EXPORTAÇÕES - ANTES de qualquer HTML
// ============================================

// Exportar CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=insumos_' . date('Y-m-d') . '.csv');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // BOM para UTF-8 no Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Cabeçalho com ID
    fputcsv($output, ['Código', 'Insumo', 'Referência', 'Chamado', 'ID', 'Qtd', 'Técnico', 'Requerente', 'Data', 'Status'], ';');
    
    $movements = PluginInsumosMovement::getReport($start_date, $end_date, $items_id, $users_id, $requester_id);
    
    foreach ($movements as $mov) {
        fputcsv($output, [
            $mov['movement_code'],
            $mov['consumable_name'],
            $mov['reference'] ?? '',
            $mov['ticket_name'],
            '#' . $mov['tickets_id'],
            $mov['quantity'],
            ($mov['user_name'] ?? '') . ' ' . ($mov['user_realname'] ?? ''),
            ($mov['requester_name'] ?? '') . ' ' . ($mov['requester_realname'] ?? ''),
            $mov['date_creation'],
            $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE ? 'Ativo' : 'Estornado'
        ], ';');
    }
    
    fclose($output);
    exit;
}

// Exportar PDF
if (isset($_GET['export_pdf'])) {
    require_once(GLPI_ROOT . '/vendor/tecnickcom/tcpdf/tcpdf.php');
    
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('GLPI Insumos');
    $pdf->SetAuthor('GLPI');
    $pdf->SetTitle('Relatório de Insumos');
    $pdf->SetHeaderData('', 0, 'Relatório de Insumos', 'Período: ' . date('d/m/Y', strtotime($start_date)) . ' a ' . date('d/m/Y', strtotime($end_date)));
    $pdf->setHeaderFont(['helvetica', '', 10]);
    $pdf->setFooterFont(['helvetica', '', 8]);
    $pdf->SetDefaultMonospacedFont('helvetica');
    $pdf->SetMargins(10, 20, 10);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();
    
    // Título
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Relatório de Insumos', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, "Período: $start_date a $end_date", 0, 1, 'C');
    $pdf->Ln(5);
    
    // Cabeçalho da tabela
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(220, 220, 220);
    $w = [22, 33, 26, 12, 10, 26, 26, 26, 14]; // larguras das colunas
    $pdf->Cell($w[0], 6, 'Código', 1, 0, 'C', true);
    $pdf->Cell($w[1], 6, 'Insumo', 1, 0, 'C', true);
    $pdf->Cell($w[2], 6, 'Chamado', 1, 0, 'C', true);
    $pdf->Cell($w[3], 6, 'ID', 1, 0, 'C', true);
    $pdf->Cell($w[4], 6, 'Qtd', 1, 0, 'C', true);
    $pdf->Cell($w[5], 6, 'Técnico', 1, 0, 'C', true);
    $pdf->Cell($w[6], 6, 'Requerente', 1, 0, 'C', true);
    $pdf->Cell($w[7], 6, 'Data', 1, 0, 'C', true);
    $pdf->Cell($w[8], 6, 'Status', 1, 1, 'C', true);
    
    // Dados
    $pdf->SetFont('helvetica', '', 7);
    $movements = PluginInsumosMovement::getReport($start_date, $end_date, $items_id, $users_id, $requester_id);
    $total_geral = 0;
    
    foreach ($movements as $mov) {
        $total_geral += $mov['quantity'];
        $pdf->Cell($w[0], 5, $mov['movement_code'], 1, 0, 'C');
        $pdf->Cell($w[1], 5, mb_substr($mov['consumable_name'], 0, 20), 1, 0, 'L');
        $pdf->Cell($w[2], 5, mb_substr($mov['ticket_name'] ?? '', 0, 15), 1, 0, 'L');
        $pdf->Cell($w[3], 5, '#' . $mov['tickets_id'], 1, 0, 'C');
        $pdf->Cell($w[4], 5, $mov['quantity'], 1, 0, 'C');
        $pdf->Cell($w[5], 5, mb_substr(($mov['user_name'] ?? '') . ' ' . ($mov['user_realname'] ?? ''), 0, 15), 1, 0, 'L');
        $pdf->Cell($w[6], 5, mb_substr(($mov['requester_name'] ?? '') . ' ' . ($mov['requester_realname'] ?? ''), 0, 15), 1, 0, 'L');
        $pdf->Cell($w[7], 5, date('d/m/Y H:i', strtotime($mov['date_creation'])), 1, 0, 'C');
        $pdf->Cell($w[8], 5, $mov['status'] == PluginInsumosMovement::STATUS_ACTIVE ? 'Ativo' : 'Estornado', 1, 1, 'C');
    }
    
    // Total
    $pdf->SetFont('helvetica', 'B', 8);
    $totalWidth = array_sum($w);
    $pdf->Cell($totalWidth, 6, 'Total Geral: ' . number_format($total_geral, 2, ',', '.'), 1, 1, 'R', true);
    
    $pdf->Output('insumos_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// ============================================
// HTML - Só depois das exportações
// ============================================

Html::header(
    __('Relatório de Insumos', 'insumos'),
    $_SERVER['PHP_SELF'],
    'management',
    'PluginInsumosReport'
);

// Estatísticas
$stats = PluginInsumosMovement::getStatistics();

echo "<div class='center'>";

// Cards de estatísticas
echo "<div class='stats-container' style='display: flex; gap: 20px; margin-bottom: 20px;'>";
echo "<div class='stat-card' style='flex: 1; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 10px;'>";
echo "<div class='stat-value' style='font-size: 32px; font-weight: bold;'>" . ($stats['today_total'] ?? 0) . "</div>";
echo "<div class='stat-label'>" . __('Consumido Hoje', 'insumos') . "</div>";
echo "</div>";

echo "<div class='stat-card' style='flex: 1; padding: 20px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border-radius: 10px;'>";
echo "<div class='stat-value' style='font-size: 32px; font-weight: bold;'>" . ($stats['month_total'] ?? 0) . "</div>";
echo "<div class='stat-label'>" . __('Consumido no Mês', 'insumos') . "</div>";
echo "</div>";

echo "<div class='stat-card' style='flex: 1; padding: 20px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border-radius: 10px;'>";
echo "<div class='stat-value' style='font-size: 24px; font-weight: bold;'>" . ($stats['top_item'] ?? '-') . "</div>";
echo "<div class='stat-label'>" . sprintf(__('Mais Utilizado (%d un.)', 'insumos'), $stats['top_quantity'] ?? 0) . "</div>";
echo "</div>";
echo "</div>";

// Filtros
echo "<form method='get' style='margin-bottom: 20px; padding: 15px; background: #f0f0f0; border-radius: 5px;'>";
echo "<div style='display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;'>";

echo "<div>";
echo "<label>" . __('Data Início', 'insumos') . "</label><br>";
Html::showDateField('start_date', ['value' => $start_date]);
echo "</div>";

echo "<div>";
echo "<label>" . __('Data Fim', 'insumos') . "</label><br>";
Html::showDateField('end_date', ['value' => $end_date]);
echo "</div>";

echo "<div>";
echo "<label>" . __('Insumo', 'insumos') . "</label><br>";
ConsumableItem::dropdown([
    'name'     => 'items_id',
    'value'    => $items_id,
    'entity'   => $_SESSION['glpiactive_entity'],
    'emptylabel' => __('Todos', 'insumos')
]);
echo "</div>";

echo "<div>";
echo "<label>" . __('Técnico', 'insumos') . "</label><br>";
User::dropdown([
    'name'     => 'users_id',
    'value'    => $users_id,
    'right'    => 'all',
    'emptylabel' => __('Todos', 'insumos')
]);
echo "</div>";

echo "<div>";
echo "<label>" . __('Requerente', 'insumos') . "</label><br>";
User::dropdown([
    'name'     => 'requester_id',
    'value'    => $requester_id,
    'right'    => 'all',
    'emptylabel' => __('Todos', 'insumos')
]);
echo "</div>";

echo "<div>";
echo "<button type='submit' class='submit' style='padding: 8px 20px;'>" . __('Filtrar', 'insumos') . "</button>";
echo "<a href='?export=1&start_date=$start_date&end_date=$end_date&items_id=$items_id&users_id=$users_id&requester_id=$requester_id' class='vsubmit' style='margin-left: 10px;' title='Exportar CSV'>📄 CSV</a>";
echo "<a href='?export_pdf=1&start_date=$start_date&end_date=$end_date&items_id=$items_id&users_id=$users_id&requester_id=$requester_id' class='vsubmit' style='margin-left: 5px;' title='Exportar PDF'>📕 PDF</a>";
echo "</div>";

echo "</div>";
echo "</form>";

// Tabs - Movimentações primeiro
echo "<div class='tabs'>";
echo "<ul>";
echo "<li><a href='#tab-detalhado'>" . __('Movimentações', 'insumos') . "</a></li>";
echo "<li><a href='#tab-ranking'>" . __('Ranking de Insumos', 'insumos') . "</a></li>";
echo "<li><a href='#tab-tecnicos'>" . __('Consumo por Técnico', 'insumos') . "</a></li>";
echo "<li><a href='#tab-requerentes'>" . __('Consumo por Requerente', 'insumos') . "</a></li>";
echo "</ul>";

// Tab 1: Movimentações Detalhadas (ATIVA) - COM ID
echo "<div id='tab-detalhado' style='display: block;'>";
echo "<h3>" . __('Movimentações no Período', 'insumos') . "</h3>";

$movements = PluginInsumosMovement::getReport($start_date, $end_date, $items_id, $users_id, $requester_id);

echo "<table class='tab_cadre_fixehov'>";
echo "<tr class='tab_bg_2'>";
echo "<th>Código</th>";
echo "<th>Insumo</th>";
echo "<th>Chamado</th>";
echo "<th>ID</th>";
echo "<th>Qtd</th>";
echo "<th>Técnico</th>";
echo "<th>Requerente</th>";
echo "<th>Data</th>";
echo "</tr>";

$total_geral = 0;
foreach ($movements as $mov) {
    $total_geral += $mov['quantity'];
    echo "<tr class='tab_bg_1'>";
    echo "<td>" . $mov['movement_code'] . "</td>";
    echo "<td>" . htmlspecialchars($mov['consumable_name']) . "</td>";
    echo "<td>" . htmlspecialchars($mov['ticket_name']) . "</td>";
    echo "<td style='text-align:center;'>#" . $mov['tickets_id'] . "</td>";
    echo "<td style='text-align:center;'>" . $mov['quantity'] . "</td>";
    echo "<td>" . htmlspecialchars(($mov['user_name'] ?? '') . ' ' . ($mov['user_realname'] ?? '')) . "</td>";
    echo "<td>" . htmlspecialchars(($mov['requester_name'] ?? '-') . ' ' . ($mov['requester_realname'] ?? '')) . "</td>";
    echo "<td style='font-size:11px;'>" . Html::convDateTime($mov['date_creation']) . "</td>";
    echo "</tr>";
}

echo "<tr class='tab_bg_2'>";
echo "<td colspan='8' style='text-align:right;'><strong>Total Geral: " . number_format($total_geral, 2, ',', '.') . "</strong></td>";
echo "</tr>";

echo "</table></div>";

// Tab 2: Ranking de Insumos
echo "<div id='tab-ranking' style='display: none;'>";
echo "<h3>" . __('Ranking de Insumos Mais Utilizados', 'insumos') . "</h3>";

$ranking = PluginInsumosMovement::getTopConsumables($start_date, $end_date, 20);

echo "<table class='tab_cadre_fixehov'>";
echo "<tr class='tab_bg_2'>";
echo "<th>#</th>";
echo "<th>" . __('Insumo', 'insumos') . "</th>";
echo "<th>" . __('Referência', 'insumos') . "</th>";
echo "<th>" . __('Quantidade Total', 'insumos') . "</th>";
echo "<th>" . __('Nº de Movimentações', 'insumos') . "</th>";
echo "</tr>";

$pos = 1;
foreach ($ranking as $row) {
    echo "<tr class='tab_bg_1'>";
    echo "<td>" . $pos++ . "</td>";
    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['ref']) . "</td>";
    echo "<td><strong>" . $row['total_quantity'] . "</strong></td>";
    echo "<td>" . $row['total_movements'] . "</td>";
    echo "</tr>";
}
echo "</table></div>";

// Tab 3: Consumo por Técnico
echo "<div id='tab-tecnicos' style='display: none;'>";
echo "<h3>" . __('Consumo por Técnico', 'insumos') . "</h3>";

$tecnicos = PluginInsumosMovement::getConsumptionByTechnician($start_date, $end_date);

echo "<table class='tab_cadre_fixehov'>";
echo "<tr class='tab_bg_2'>";
echo "<th>" . __('Técnico', 'insumos') . "</th>";
echo "<th>" . __('Quantidade Total', 'insumos') . "</th>";
echo "<th>" . __('Chamados', 'insumos') . "</th>";
echo "</tr>";

foreach ($tecnicos as $row) {
    echo "<tr class='tab_bg_1'>";
    echo "<td>" . htmlspecialchars(($row['name'] ?? '') . ' ' . ($row['realname'] ?? '')) . "</td>";
    echo "<td><strong>" . $row['total_quantity'] . "</strong></td>";
    echo "<td>" . $row['total_tickets'] . "</td>";
    echo "</tr>";
}
echo "</table></div>";

// Tab 4: Consumo por Requerente
echo "<div id='tab-requerentes' style='display: none;'>";
echo "<h3>" . __('Consumo por Requerente', 'insumos') . "</h3>";

$requerentes = PluginInsumosMovement::getConsumptionByRequester($start_date, $end_date);

echo "<table class='tab_cadre_fixehov'>";
echo "<tr class='tab_bg_2'>";
echo "<th>" . __('Requerente', 'insumos') . "</th>";
echo "<th>" . __('Quantidade Total', 'insumos') . "</th>";
echo "<th>" . __('Chamados', 'insumos') . "</th>";
echo "</tr>";

foreach ($requerentes as $row) {
    echo "<tr class='tab_bg_1'>";
    echo "<td>" . htmlspecialchars(($row['name'] ?? '-') . ' ' . ($row['realname'] ?? '')) . "</td>";
    echo "<td><strong>" . $row['total_quantity'] . "</strong></td>";
    echo "<td>" . $row['total_tickets'] . "</td>";
    echo "</tr>";
}
echo "</table></div>";

echo "</div>"; // fim tabs
echo "</div>"; // fim center

// Script para tabs
echo "<script>
$(document).ready(function() {
    $('.tabs ul li a').click(function(e) {
        e.preventDefault();
        var tab = $(this).attr('href');
        $('.tabs > div').hide();
        $(tab).show();
        $('.tabs ul li').removeClass('active');
        $(this).parent().addClass('active');
    });
    $('.tabs ul li:first a').click();
});
</script>";

Html::footer();