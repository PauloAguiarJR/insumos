<?php
/**
 * Gerenciamento de perfis do plugin
 */

if (!defined('GLPI_ROOT')) {
    die("Desculpe. Você não pode acessar este arquivo diretamente");
}

class PluginInsumosProfile extends Profile {
    
    static $rightname = "plugin_insumos_config";
    
    /**
     * Nome do tipo
     */
    static function getTypeName($nb = 0) {
        return __('Perfil Insumos', 'insumos');
    }
    
    /**
     * Cria permissões para o perfil
     */
    static function createFirstAccess($ID) {
        self::addDefaultProfileInfos($ID, [
            'plugin_insumos_movement' => ALLSTANDARDRIGHT,
            'plugin_insumos_report'   => READ,
            'plugin_insumos_config'   => READ
        ]);
    }
    
    /**
     * Adiciona permissões padrão
     */
    static function addDefaultProfileInfos($profiles_id, $rights) {
        $profileRight = new ProfileRight();
        
        foreach ($rights as $right => $value) {
            if (!countElementsInTable(
                'glpi_profilerights',
                ['profiles_id' => $profiles_id, 'name' => $right]
            )) {
                $myright['profiles_id'] = $profiles_id;
                $myright['name']        = $right;
                $myright['rights']      = $value;
                $profileRight->add($myright);
                
                $_SESSION['glpiactiveprofile'][$right] = $value;
            }
        }
    }
    
    /**
     * Nome da aba no perfil
     */
    function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item->getType() == 'Profile') {
            return __('Insumos', 'insumos');
        }
        return '';
    }
    
    /**
     * Conteúdo da aba
     */
    static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if ($item->getType() == 'Profile') {
            $profile = new self();
            $profile->showForm($item->getID());
        }
        return true;
    }
    
    /**
     * Exibe formulário de permissões
     */
    function showForm($profiles_id = 0, $openform = true, $closeform = true) {
        if (!Session::haveRight("profile", READ)) {
            return false;
        }
        
        $profile = new Profile();
        $profile->getFromDB($profiles_id);
        
        echo "<div class='firstbloc'>";
        
        if (($canedit = Session::haveRight("profile", UPDATE)) && $openform) {
            echo "<form method='post' action='" . $profile->getFormURL() . "'>";
        }
        
        $matrix_options = [
            'canedit'       => $canedit,
            'default_class' => 'tab_bg_2'
        ];
        
        $rights = [
            [
                'itemtype'  => 'PluginInsumosMovement',
                'label'     => __('Movimentações', 'insumos'),
                'field'     => 'plugin_insumos_movement'
            ],
            [
                'itemtype'  => 'PluginInsumosReport',
                'label'     => __('Relatórios', 'insumos'),
                'field'     => 'plugin_insumos_report',
                'rights'    => [READ => __('Leitura')]
            ],
            [
                'itemtype'  => 'PluginInsumosConfig',
                'label'     => __('Configurações', 'insumos'),
                'field'     => 'plugin_insumos_config',
                'rights'    => [READ => __('Leitura'), UPDATE => __('Atualização')]
            ]
        ];
        
        $profile->displayRightsChoiceMatrix($rights, $matrix_options);
        
        if ($canedit && $closeform) {
            echo "<div class='center'>";
            echo Html::hidden('id', ['value' => $profiles_id]);
            echo Html::submit(_sx('button', 'Salvar'), ['name' => 'update']);
            echo "</div>\n";
            Html::closeForm();
        }
        
        echo "</div>";
        
        return true;
    }
    
    /**
     * Retorna permissões do perfil
     */
    static function getAllRights($all = false) {
        $rights = [
            ['itemtype' => 'PluginInsumosMovement',
             'label'    => __('Movimentações', 'insumos'),
             'field'    => 'plugin_insumos_movement'
            ],
            ['itemtype' => 'PluginInsumosReport',
             'label'    => __('Relatórios', 'insumos'),
             'field'    => 'plugin_insumos_report',
             'rights'   => [READ => __('Leitura')]
            ],
            ['itemtype' => 'PluginInsumosConfig',
             'label'    => __('Configurações', 'insumos'),
             'field'    => 'plugin_insumos_config',
             'rights'   => [READ => __('Leitura'), UPDATE => __('Atualização')]
            ]
        ];
        
        return $rights;
    }
    
    /**
     * Hook para mudança de perfil
     */
    static function changeProfile() {
        $rights = self::getAllRights();
        $profile_rights = [];
        
        foreach ($rights as $right) {
            if (isset($right['field'])) {
                $profile_rights[] = $right['field'];
            }
        }
        
        return $profile_rights;
    }
}