<?php
/**
 * Classe de configuração do plugin Insumos
 * Compatível com GLPI 11.0.6
 */

if (!defined('GLPI_ROOT')) {
    die("Desculpe. Você não pode acessar este arquivo diretamente");
}

class PluginInsumosConfig extends CommonDBTM {
    
    static $rightname = 'plugin_insumos_config';
    
    /**
     * Nome da tabela
     * 
     * @return string
     */
    static function getTable($classname = null) {
        return 'glpi_plugin_insumos_configs';
    }
    
    /**
     * Nome do tipo para tradução
     * 
     * @param int $nb
     * @return string
     */
    static function getTypeName($nb = 0) {
        return __('Configuração de Insumos', 'insumos');
    }
    
    /**
     * Retorna configuração atual
     * 
     * @return array
     */
    static function getConfig() {
        $config = new self();
        $config->getFromDB(1);
        return $config->fields;
    }
    
    /**
     * Exibe formulário de configuração
     * CORRIGIDO: Parâmetro $ID opcional com valor padrão
     * 
     * @param int $ID
     * @param array $options
     * @return bool
     */
    function showForm($ID = 1, array $options = []): bool {
        // Garantir que sempre use ID = 1
        $this->getFromDB(1);
        
        $this->initForm(1, $options);
        $this->showFormHeader($options);
        
        echo "<tr class='tab_bg_1'>";
        echo "<td>" . __('Limite de estoque baixo', 'insumos') . "</td>";
        echo "<td>";
        echo Html::input('low_stock_threshold', [
            'value' => $this->fields['low_stock_threshold'] ?? 10,
            'type'  => 'number',
            'min'   => 1,
            'size'  => 10
        ]);
        echo "<br><small>" . __('Quantidade mínima para alerta de estoque baixo', 'insumos') . "</small>";
        echo "</td>";
        echo "</tr>";
        
        echo "<tr class='tab_bg_1'>";
        echo "<td>" . __('Habilitar notificações', 'insumos') . "</td>";
        echo "<td>";
        Dropdown::showYesNo('enable_notifications', $this->fields['enable_notifications'] ?? 1);
        echo "</td>";
        echo "</tr>";
        
        echo "<tr class='tab_bg_1'>";
        echo "<td>" . __('Estorno automático ao excluir chamado', 'insumos') . "</td>";
        echo "<td>";
        Dropdown::showYesNo('auto_estorno_on_ticket_delete', $this->fields['auto_estorno_on_ticket_delete'] ?? 1);
        echo "<br><small>" . __('Ao excluir um chamado, todos os insumos serão estornados automaticamente', 'insumos') . "</small>";
        echo "</td>";
        echo "</tr>";
        
        echo "<tr class='tab_bg_1'>";
        echo "<td>" . __('Prefixo do código', 'insumos') . "</td>";
        echo "<td>";
        echo Html::input('movement_code_prefix', [
            'value' => $this->fields['movement_code_prefix'] ?? 'MOV-',
            'size'  => 10
        ]);
        echo "</td>";
        echo "</tr>";
        
        echo "<tr class='tab_bg_1'>";
        echo "<td>" . __('Próximo número', 'insumos') . "</td>";
        echo "<td>";
        echo Html::input('movement_code_start', [
            'value' => $this->fields['movement_code_start'] ?? 1,
            'type'  => 'number',
            'min'   => 1,
            'size'  => 10
        ]);
        echo "</td>";
        echo "</tr>";
        
        $this->showFormButtons($options);
        
        return true;
    }
    
    /**
     * Define as guias da página
     * 
     * @param array $options
     * @return array
     */
    function defineTabs($options = []): array {
        $ong = [];
        $this->addDefaultFormTab($ong);
        return $ong;
    }
    
    /**
     * Prepara dados antes de atualizar
     * 
     * @param array $input
     * @return array|false
     */
    function prepareInputForUpdate($input) {
        // Garantir que o ID seja sempre 1
        $input['id'] = 1;
        return $input;
    }
    
    /**
     * Prepara dados antes de adicionar
     * 
     * @param array $input
     * @return array|false
     */
    function prepareInputForAdd($input) {
        $input['id'] = 1;
        return $input;
    }
    
    /**
     * Verifica se o usuário pode visualizar
     * 
     * @return bool
     */
    function canViewItem(): bool {
        return Session::haveRight(self::$rightname, READ);
    }
    
    /**
     * Verifica se o usuário pode atualizar
     * 
     * @return bool
     */
    function canUpdateItem(): bool {
        return Session::haveRight(self::$rightname, UPDATE);
    }
    
    /**
     * Verifica se o usuário pode criar
     * 
     * @return bool
     */
    static function canCreate(): bool {
        return Session::haveRight(self::$rightname, CREATE);
    }
    
    /**
     * Verifica se o usuário pode deletar
     * 
     * @return bool
     */
    function canDeleteItem(): bool {
        return Session::haveRight(self::$rightname, DELETE);
    }
    
    /**
     * Verifica se o usuário pode purgar
     * 
     * @return bool
     */
    function canPurgeItem(): bool {
        return Session::haveRight(self::$rightname, PURGE);
    }
    
    /**
     * Retorna o link para a página de configuração
     * 
     * @return string
     */
    static function getConfigURL(): string {
        return Plugin::getWebDir('insumos') . '/front/config.form.php';
    }
    
    /**
     * Exibe link para configuração no menu
     * 
     * @return array
     */
    static function getMenuContent(): array {
        $menu = [];
        
        if (Session::haveRight(self::$rightname, READ)) {
            $menu['title'] = self::getTypeName();
            $menu['page']  = self::getConfigURL();
            $menu['icon']  = 'fas fa-cog';
        }
        
        return $menu;
    }
    
    /**
     * Retorna configurações padrão
     * 
     * @return array
     */
    static function getDefaultConfig(): array {
        return [
            'id' => 1,
            'low_stock_threshold' => 10,
            'enable_notifications' => 1,
            'auto_estorno_on_ticket_delete' => 1,
            'movement_code_prefix' => 'MOV-',
            'movement_code_start' => 1
        ];
    }
}