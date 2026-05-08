<?php
/**
 * Plugin Insumos - Hooks de instalação
 * Compatível com GLPI 11.0.6
 */

/**
 * Instalação do plugin
 */
function plugin_insumos_install() {
    global $DB;
    
    // Criar tabela de movimentações
    if (!plugin_insumos_tableExists('glpi_plugin_insumos_movements')) {
        $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_insumos_movements` (
            `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `movement_code` varchar(50) NOT NULL,
            `itemtype` varchar(100) NOT NULL DEFAULT 'ConsumableItem',
            `items_id` int(11) UNSIGNED NOT NULL,
            `tickets_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
            `quantity` decimal(10,2) NOT NULL DEFAULT '0.00',
            `movement_type` tinyint(1) UNSIGNED NOT NULL COMMENT '1: Saída, 2: Estorno, 3: Entrada',
            `status` tinyint(1) UNSIGNED NOT NULL DEFAULT '1',
            `users_id` int(11) UNSIGNED NOT NULL,
            `entities_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
            `is_recursive` tinyint(1) UNSIGNED NOT NULL DEFAULT '0',
            `comment` text,
            `date_creation` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `date_mod` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `movement_code` (`movement_code`),
            KEY `itemtype_items_id` (`itemtype`, `items_id`),
            KEY `tickets_id` (`tickets_id`),
            KEY `movement_type` (`movement_type`),
            KEY `status` (`status`),
            KEY `users_id` (`users_id`),
            KEY `entities_id` (`entities_id`),
            KEY `date_creation` (`date_creation`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        $DB->doQuery($query);
    }
    
    // Criar tabela de configurações
    if (!plugin_insumos_tableExists('glpi_plugin_insumos_configs')) {
        $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_insumos_configs` (
            `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `low_stock_threshold` int(11) UNSIGNED NOT NULL DEFAULT '10',
            `enable_notifications` tinyint(1) UNSIGNED NOT NULL DEFAULT '1',
            `auto_estorno_on_ticket_delete` tinyint(1) UNSIGNED NOT NULL DEFAULT '1',
            `movement_code_prefix` varchar(10) NOT NULL DEFAULT 'MOV-',
            `movement_code_start` int(11) UNSIGNED NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        $DB->doQuery($query);
        
        $exists = $DB->request([
            'FROM'  => 'glpi_plugin_insumos_configs',
            'WHERE' => ['id' => 1]
        ]);
        
        if (count($exists) === 0) {
            $DB->insert('glpi_plugin_insumos_configs', [
                'id' => 1,
                'low_stock_threshold' => 10,
                'enable_notifications' => 1,
                'auto_estorno_on_ticket_delete' => 1,
                'movement_code_prefix' => 'MOV-',
                'movement_code_start' => 1
            ]);
        }
    }
    
    // Criar perfis
    plugin_insumos_createInitialProfiles();
    
    return true;
}

/**
 * Desinstalação do plugin
 */
function plugin_insumos_uninstall() {
    global $DB;
    
    $tables = [
        'glpi_plugin_insumos_movements',
        'glpi_plugin_insumos_configs'
    ];
    
    foreach ($tables as $table) {
        $DB->doQuery("DROP TABLE IF EXISTS `$table`");
    }
    
    $DB->delete('glpi_profilerights', [
        'name' => ['LIKE', 'plugin_insumos_%']
    ]);
    
    return true;
}

/**
 * Cria perfis iniciais
 */
function plugin_insumos_createInitialProfiles() {
    global $DB;
    
    $profiles = $DB->request([
        'SELECT' => ['id', 'name'],
        'FROM'   => 'glpi_profiles'
    ]);
    
    foreach ($profiles as $profile) {
        $rights = [];
        
        switch ($profile['name']) {
            case 'Super-Admin':
                $rights = [
                    'plugin_insumos_movement' => 255,
                    'plugin_insumos_report'   => 1,
                    'plugin_insumos_config'   => 3
                ];
                break;
                
            case 'Admin':
                $rights = [
                    'plugin_insumos_movement' => 31,
                    'plugin_insumos_report'   => 1,
                    'plugin_insumos_config'   => 3
                ];
                break;
                
            case 'Technician':
                $rights = [
                    'plugin_insumos_movement' => 5,
                    'plugin_insumos_report'   => 0,
                    'plugin_insumos_config'   => 0
                ];
                break;
        }
        
        foreach ($rights as $right => $value) {
            $exists = $DB->request([
                'SELECT' => ['id'],
                'FROM'   => 'glpi_profilerights',
                'WHERE'  => [
                    'profiles_id' => $profile['id'],
                    'name'        => $right
                ]
            ]);
            
            if (count($exists) == 0) {
                $DB->insert('glpi_profilerights', [
                    'profiles_id' => $profile['id'],
                    'name'        => $right,
                    'rights'      => $value
                ]);
            } else {
                $data = $exists->current();
                $DB->update('glpi_profilerights', [
                    'rights' => $value
                ], ['id' => $data['id']]);
            }
        }
    }
}

/**
 * Verifica se tabela existe
 */
function plugin_insumos_tableExists($tableName) {
    global $DB;
    
    try {
        $DB->request([
            'SELECT' => ['1'],
            'FROM'   => $tableName,
            'LIMIT'  => 1
        ]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Gera código de movimentação
 */
function plugin_insumos_generateMovementCode() {
    global $DB;
    
    $config = $DB->request([
        'FROM'  => 'glpi_plugin_insumos_configs',
        'WHERE' => ['id' => 1]
    ])->current();
    
    $prefix = $config['movement_code_prefix'] ?? 'MOV-';
    $next = $config['movement_code_start'] ?? 1;
    
    $code = $prefix . str_pad($next, 6, '0', STR_PAD_LEFT);
    
    $DB->update('glpi_plugin_insumos_configs', [
        'movement_code_start' => $next + 1
    ], ['id' => 1]);
    
    return $code;
}