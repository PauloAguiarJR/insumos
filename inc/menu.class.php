<?php
/**
 * Classe para o menu do plugin Insumos
 * Compatível com GLPI 11.0.6
 */

if (!defined('GLPI_ROOT')) {
    die("Desculpe. Você não pode acessar este arquivo diretamente");
}

class PluginInsumosMenu extends CommonGLPI {
    
    static $rightname = 'plugin_insumos_report';
    
    /**
     * Nome do tipo
     */
    static function getTypeName($nb = 0) {
        return __('Insumos', 'insumos');
    }
    
    /**
     * Retorna o nome do menu
     */
    static function getMenuName() {
        return __('Insumos', 'insumos');
    }
    
    /**
     * Retorna o conteúdo do menu
     */
    static function getMenuContent() {
        $menu = [];
        
        if (Session::haveRight('plugin_insumos_report', READ)) {
            $menu['title'] = self::getMenuName();
            $menu['page']  = Plugin::getWebDir('insumos') . '/front/report.php';
            $menu['icon']  = 'fas fa-boxes';
        }
        
        return $menu;
    }
    
    /**
     * Verifica se o usuário pode visualizar
     */
    static function canView(): bool {
        return Session::haveRight('plugin_insumos_report', READ);
    }
}