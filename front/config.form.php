<?php
/**
 * Página de configurações do plugin Insumos
 */

include_once(GLPI_ROOT . '/inc/includes.php');

Session::checkRight("plugin_insumos_config", READ);

Html::header(
    __('Configurações de Insumos', 'insumos'),
    $_SERVER['PHP_SELF'],
    "config",
    "PluginInsumosConfig"
);

$config = new PluginInsumosConfig();

if (isset($_POST["update"])) {
    Session::checkRight("plugin_insumos_config", UPDATE);
    $config->update($_POST);
    Html::back();
}

// CORRIGIDO: Passar o ID como parâmetro
$config->showForm(1);

Html::footer();