<?php
/**
 * Classe para exibição da aba Insumos
 */

if (!defined('GLPI_ROOT')) {
    die("Desculpe. Você não pode acessar este arquivo diretamente");
}

class PluginInsumosDisplay extends CommonGLPI {
    
    static $rightname = 'plugin_insumos_movement';
    
    static function getTypeName($nb = 0) {
        return __('Insumos', 'insumos');
    }
    
    function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item->getType() == 'Ticket') {
            // Usar fas fa-boxes sem tags HTML - o GLPI adiciona o ícone via CSS
            return self::createTabEntry(__('Insumos', 'insumos'));
        }
        if ($item->getType() == 'ConsumableItem') {
            return self::createTabEntry(__('Saídas por chamado', 'insumos'));
        }
        return '';
    }
    
    static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if ($item->getType() == 'Ticket') {
            $tickets_id = $item->getID();
            $_GET['tickets_id'] = $tickets_id;
            require(PLUGIN_INSUMOS_DIR . '/front/ticket_consumables.php');
            return true;
        }
        if ($item->getType() == 'ConsumableItem') {
            $items_id = $item->getID();
            $_GET['items_id'] = $items_id;
            require(PLUGIN_INSUMOS_DIR . '/front/consumable_movements.php');
            return true;
        }
        return false;
    }
}