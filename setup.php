<?php
/**
 * Plugin Insumos - Gerenciamento de insumos em chamados
 */

define('PLUGIN_INSUMOS_VERSION', '1.0.0');
define('PLUGIN_INSUMOS_DIR', __DIR__);
define('PLUGIN_INSUMOS_WEB', Plugin::getWebDir('insumos'));

function plugin_init_insumos() {
    global $PLUGIN_HOOKS;
    
    // CSRF
    $PLUGIN_HOOKS['csrf_compliant']['insumos'] = true;
    
    // Registrar perfil
    Plugin::registerClass('PluginInsumosProfile', ['addtabon' => 'Profile']);
    
    // Registrar Display - SEMPRE registrar (sem verificação de permissão)
    Plugin::registerClass('PluginInsumosDisplay', [
        'addtabon' => ['Ticket', 'ConsumableItem']
    ]);
    
    // Menu
    $PLUGIN_HOOKS['menu_toadd']['insumos'] = [
        'management' => 'PluginInsumosMenu'
    ];
    
    // Configurações
    $PLUGIN_HOOKS['config_page']['insumos'] = 'front/config.form.php';
    
    // Perfil
    $PLUGIN_HOOKS['change_profile']['insumos'] = ['PluginInsumosProfile', 'changeProfile'];
    
    // Assets
    $PLUGIN_HOOKS['add_css']['insumos'] = ['public/css/insumos.css'];
    $PLUGIN_HOOKS['add_javascript']['insumos'] = ['public/js/insumos.js'];
    
    // Hook de delete
    $PLUGIN_HOOKS['pre_item_delete']['insumos']['Ticket'] = ['PluginInsumosMovement', 'hookPreTicketDelete'];
}

function plugin_version_insumos() {
    return [
        'name'    => 'Insumos',
        'version' => PLUGIN_INSUMOS_VERSION,
        'author'  => 'Paulo Aguiar',
        'license' => 'GPLv3+',
        'requirements' => ['glpi' => ['min' => '11.0']]
    ];
}

function plugin_insumos_check_prerequisites() {
    return version_compare(GLPI_VERSION, '11.0', 'ge');
}

function plugin_insumos_check_config($verbose = false) {
    return true;
}