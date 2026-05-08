<?php
/**
 * Classe principal de movimentações de insumos
 * Compatível com GLPI 11.0.6
 */

if (!defined('GLPI_ROOT')) {
    die("Desculpe. Você não pode acessar este arquivo diretamente");
}

class PluginInsumosMovement extends CommonDBTM {
    
    static $rightname = 'plugin_insumos_movement';
    
    public $dohistory = true;
    public $history_blacklist = ['date_mod'];
    
    const TYPE_OUTPUT   = 1;
    const TYPE_ESTORNO  = 2;
    const TYPE_INPUT    = 3;
    
    const STATUS_ACTIVE    = 1;
    const STATUS_ESTORNADO = 2;
    const STATUS_CANCELLED = 3;
    
    static function getTable($classname = null) {
        return 'glpi_plugin_insumos_movements';
    }
    
    static function getTypeName($nb = 0) {
        return _n('Movimentação', 'Movimentações', $nb, 'insumos');
    }
    
    function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item->getType() == 'Ticket') {
            return __('Insumos', 'insumos');
        }
        if ($item->getType() == 'ConsumableItem') {
            return __('Saídas por chamado', 'insumos');
        }
        return '';
    }
    
    static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if ($item->getType() == 'Ticket') {
            $tickets_id = $item->getID();
            $_GET['tickets_id'] = $tickets_id;
            include(PLUGIN_INSUMOS_DIR . '/front/ticket_consumables.php');
            return true;
        }
        if ($item->getType() == 'ConsumableItem') {
            $items_id = $item->getID();
            $_GET['items_id'] = $items_id;
            include(PLUGIN_INSUMOS_DIR . '/front/consumable_movements.php');
            return true;
        }
        return false;
    }
    
    static function getAvailableStock($items_id) {
        global $DB;
        
        $result = $DB->request([
            'SELECT' => ['COUNT' => 'id AS total'],
            'FROM'   => 'glpi_consumables',
            'WHERE'  => [
                'consumableitems_id' => $items_id,
                'date_out' => null
            ]
        ]);
        
        $row = $result->current();
        return (int)($row['total'] ?? 0);
    }
    
    static function getStockLevelClass($items_id) {
        $stock = self::getAvailableStock($items_id);
        $config = PluginInsumosConfig::getConfig();
        $threshold = $config['low_stock_threshold'] ?? 10;
        
        if ($stock <= 0) return 'stock-critical';
        if ($stock < $threshold) return 'stock-warning';
        return 'stock-ok';
    }
    
    static function getStockLevelText($items_id) {
        $stock = self::getAvailableStock($items_id);
        $config = PluginInsumosConfig::getConfig();
        $threshold = $config['low_stock_threshold'] ?? 10;
        
        if ($stock <= 0) return __('Estoque zerado', 'insumos');
        if ($stock < $threshold) return __('Estoque baixo', 'insumos');
        return __('Estoque adequado', 'insumos');
    }
    
    static function generateMovementCode() {
        global $DB;
        
        $config = $DB->request([
            'FROM'  => 'glpi_plugin_insumos_configs',
            'WHERE' => ['id' => 1]
        ])->current();
        
        $prefix = $config['movement_code_prefix'] ?? 'MOV-';
        $next = (int)($config['movement_code_start'] ?? 1);
        
        $code = $prefix . str_pad($next, 6, '0', STR_PAD_LEFT);
        
        $DB->update('glpi_plugin_insumos_configs', [
            'movement_code_start' => $next + 1
        ], ['id' => 1]);
        
        return $code;
    }
    
    static function addToTicket($tickets_id, $items_id, $quantity) {
        global $DB;
        
        $available = self::getAvailableStock($items_id);
        if ($quantity > $available) {
            Session::addMessageAfterRedirect(
                sprintf(__('Estoque insuficiente. Disponível: %d', 'insumos'), $available),
                false,
                ERROR
            );
            return false;
        }
        
        $consumables = $DB->request([
            'SELECT' => ['id'],
            'FROM'   => 'glpi_consumables',
            'WHERE'  => [
                'consumableitems_id' => $items_id,
                'date_out' => null
            ],
            'ORDER'  => 'date_in ASC',
            'LIMIT'  => (int)$quantity
        ]);
        
        $consumable_ids = [];
        foreach ($consumables as $c) {
            $consumable_ids[] = $c['id'];
        }
        
        if (count($consumable_ids) < $quantity) {
            return false;
        }
        
        $consumable = new Consumable();
        foreach ($consumable_ids as $id) {
            $consumable->update([
                'id' => $id,
                'date_out' => date('Y-m-d H:i:s'),
                'items_id' => $tickets_id,
                'itemtype' => 'Ticket'
            ]);
        }
        
        $movement_code = self::generateMovementCode();
        
        $movement = new self();
        $movement_id = $movement->add([
            'movement_code' => $movement_code,
            'itemtype'      => 'ConsumableItem',
            'items_id'      => $items_id,
            'tickets_id'    => $tickets_id,
            'quantity'      => $quantity,
            'movement_type' => self::TYPE_OUTPUT,
            'status'        => self::STATUS_ACTIVE,
            'users_id'      => Session::getLoginUserID(),
            'entities_id'   => $_SESSION['glpiactive_entity']
        ]);
        
        return $movement_id;
    }
    
    static function removeFromTicket($movement_id) {
        global $DB;
        
        $movement = new self();
        if (!$movement->getFromDB($movement_id)) {
            return false;
        }
        
        $fields = $movement->fields;
        
        if ($fields['status'] != self::STATUS_ACTIVE) {
            return false;
        }
        
        $consumables = $DB->request([
            'SELECT' => ['id'],
            'FROM'   => 'glpi_consumables',
            'WHERE'  => [
                'consumableitems_id' => $fields['items_id'],
                'items_id'           => $fields['tickets_id'],
                'itemtype'           => 'Ticket',
                'NOT'                => ['date_out' => null]
            ],
            'ORDER'  => 'date_out DESC',
            'LIMIT'  => (int)$fields['quantity']
        ]);
        
        $consumable = new Consumable();
        foreach ($consumables as $c) {
            $consumable->update([
                'id' => $c['id'],
                'date_out' => null,
                'items_id' => 0,
                'itemtype' => ''
            ]);
        }
        
        $movement->update([
            'id' => $movement_id,
            'status' => self::STATUS_ESTORNADO
        ]);
        
        $estorno = new self();
        $estorno->add([
            'movement_code' => self::generateMovementCode(),
            'itemtype'      => $fields['itemtype'],
            'items_id'      => $fields['items_id'],
            'tickets_id'    => $fields['tickets_id'],
            'quantity'      => $fields['quantity'],
            'movement_type' => self::TYPE_ESTORNO,
            'status'        => self::STATUS_ACTIVE,
            'users_id'      => Session::getLoginUserID(),
            'entities_id'   => $fields['entities_id']
        ]);
        
        return true;
    }
    
    static function hookPreTicketDelete(Ticket $ticket) {
        global $DB;
        
        $config = PluginInsumosConfig::getConfig();
        
        if (!empty($config['auto_estorno_on_ticket_delete'])) {
            $movements = $DB->request([
                'SELECT' => ['id'],
                'FROM'   => self::getTable(),
                'WHERE'  => [
                    'tickets_id'    => $ticket->getID(),
                    'movement_type' => self::TYPE_OUTPUT,
                    'status'        => self::STATUS_ACTIVE
                ]
            ]);
            
            foreach ($movements as $mov) {
                self::removeFromTicket($mov['id']);
            }
        }
    }
    
    static function getTicketConsumables($tickets_id) {
        global $DB;
        
        return $DB->request([
            'SELECT' => [
                'm.id AS movement_id',
                'm.movement_code',
                'm.items_id',
                'ci.name AS consumable_name',
                'm.quantity',
                'm.date_creation',
                'm.status',
                'u.name AS user_name',
                'requester.name AS requester_name'
            ],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => [
                'glpi_consumableitems AS ci' => ['ON' => ['ci' => 'id', 'm' => 'items_id']],
                'glpi_users AS u' => ['ON' => ['u' => 'id', 'm' => 'users_id']],
                'glpi_tickets_users AS tu' => ['ON' => [
                    'tu' => 'tickets_id',
                    'm'  => 'tickets_id',
                    ['AND' => ['tu.type' => 1]]
                ]],
                'glpi_users AS requester' => ['ON' => ['requester' => 'id', 'tu' => 'users_id']]
            ],
            'WHERE'  => [
                'm.tickets_id'    => $tickets_id,
                'm.movement_type' => self::TYPE_OUTPUT,
                'm.status'        => self::STATUS_ACTIVE
            ],
            'ORDER'  => 'm.date_creation DESC'
        ]);
    }

    static function getConsumableMovements($items_id, $start_date = null, $end_date = null) {
        global $DB;
        
        $where = [
            'm.items_id'      => $items_id,
            'm.movement_type' => ['IN', [self::TYPE_OUTPUT, self::TYPE_ESTORNO]]
        ];
        
        if ($start_date && $end_date && $start_date === $end_date) {
            // Mesmo dia: buscar entre 00:00:00 e 23:59:59
            $where['AND'] = [
                ['m.date_creation' => ['>=', $start_date . ' 00:00:00']],
                ['m.date_creation' => ['<=', $end_date . ' 23:59:59']]
            ];
        } else {
            if ($start_date) {
                $where['m.date_creation'] = ['>=', $start_date . ' 00:00:00'];
            }
            if ($end_date) {
                $where['m.date_creation'] = ['<=', $end_date . ' 23:59:59'];
            }
        }
        
        return $DB->request([
            'SELECT' => [
                'm.*',
                't.id AS ticket_id',
                't.name AS ticket_name',
                'u.name AS user_name',
                'requester.name AS requester_name'
            ],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => [
                'glpi_tickets AS t' => ['ON' => ['t' => 'id', 'm' => 'tickets_id']],
                'glpi_users AS u' => ['ON' => ['u' => 'id', 'm' => 'users_id']],
                'glpi_tickets_users AS tu' => ['ON' => [
                    'tu' => 'tickets_id',
                    'm'  => 'tickets_id',
                    ['AND' => ['tu.type' => 1]]
                ]],
                'glpi_users AS requester' => ['ON' => ['requester' => 'id', 'tu' => 'users_id']]
            ],
            'WHERE'  => $where,
            'ORDER'  => 'm.date_creation DESC'
        ]);
    }

    static function getReport($start_date, $end_date, $items_id = null, $users_id = null, $requester_id = null) {
        global $DB;
        
        $where = [
            'AND' => [
                ['m.date_creation' => ['>=', $start_date . ' 00:00:00']],
                ['m.date_creation' => ['<=', $end_date . ' 23:59:59']]
            ],
            'm.movement_type' => self::TYPE_OUTPUT,
            'm.status'        => self::STATUS_ACTIVE
        ];
        
        if ($items_id) $where['m.items_id'] = $items_id;
        if ($users_id) $where['m.users_id'] = $users_id;
        if ($requester_id) $where['requester.id'] = $requester_id;
        
        return $DB->request([
            'SELECT' => [
                'm.*',
                'ci.name AS consumable_name',
                'ci.ref AS reference',
                't.name AS ticket_name',
                't.id AS ticket_id',
                'u.name AS user_name',
                'u.realname AS user_realname',
                'requester.name AS requester_name',
                'requester.realname AS requester_realname'
            ],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => [
                'glpi_consumableitems AS ci' => ['ON' => ['ci' => 'id', 'm' => 'items_id']],
                'glpi_tickets AS t' => ['ON' => ['t' => 'id', 'm' => 'tickets_id']],
                'glpi_users AS u' => ['ON' => ['u' => 'id', 'm' => 'users_id']],
                'glpi_tickets_users AS tu' => ['ON' => [
                    'tu' => 'tickets_id',
                    't'  => 'id',
                    ['AND' => ['tu.type' => 1]]
                ]],
                'glpi_users AS requester' => ['ON' => ['requester' => 'id', 'tu' => 'users_id']]
            ],
            'WHERE'  => $where,
            'ORDER'  => 'm.date_creation DESC'
        ]);
    }
    
    static function getStatistics() {
        global $DB;
        
        $today = date('Y-m-d');
        $month_start = date('Y-m-01');
        
        $today_result = $DB->request([
            'SELECT' => ['SUM' => 'quantity AS total'],
            'FROM'   => self::getTable(),
            'WHERE'  => [
                'movement_type' => self::TYPE_OUTPUT,
                'status'        => self::STATUS_ACTIVE,
                'date_creation' => ['>=', $today . ' 00:00:00']
            ]
        ]);
        $today_row = $today_result->current();
        
        $month_result = $DB->request([
            'SELECT' => ['SUM' => 'quantity AS total'],
            'FROM'   => self::getTable(),
            'WHERE'  => [
                'movement_type' => self::TYPE_OUTPUT,
                'status'        => self::STATUS_ACTIVE,
                'date_creation' => ['>=', $month_start . ' 00:00:00']
            ]
        ]);
        $month_row = $month_result->current();
        
        $top_result = $DB->request([
            'SELECT' => ['ci.name', 'SUM' => 'm.quantity AS total'],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => ['glpi_consumableitems AS ci' => ['ON' => ['ci' => 'id', 'm' => 'items_id']]],
            'WHERE'  => ['m.movement_type' => self::TYPE_OUTPUT, 'm.status' => self::STATUS_ACTIVE],
            'GROUPBY' => 'm.items_id',
            'ORDER'   => 'total DESC',
            'LIMIT'   => 1
        ]);
        $top_row = $top_result->current();
        
        return [
            'today_total' => (float)($today_row['total'] ?? 0),
            'month_total' => (float)($month_row['total'] ?? 0),
            'top_item'    => $top_row['name'] ?? '-',
            'top_quantity' => (float)($top_row['total'] ?? 0)
        ];
    }
    
    static function getTopConsumables($start_date = null, $end_date = null, $limit = 10) {
        global $DB;
        
        $where = ['m.movement_type' => self::TYPE_OUTPUT, 'm.status' => self::STATUS_ACTIVE];
        if ($start_date) $where['m.date_creation'] = ['>=', $start_date . ' 00:00:00'];
        if ($end_date) $where['m.date_creation'] = ['<=', $end_date . ' 23:59:59'];
        
        return $DB->request([
            'SELECT' => ['ci.name', 'ci.ref', 'SUM' => 'm.quantity AS total_quantity', 'COUNT' => 'm.id AS total_movements'],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => ['glpi_consumableitems AS ci' => ['ON' => ['ci' => 'id', 'm' => 'items_id']]],
            'WHERE'  => $where,
            'GROUPBY' => 'm.items_id',
            'ORDER'   => 'total_quantity DESC',
            'LIMIT'   => $limit
        ]);
    }
    
    static function getConsumptionByTechnician($start_date = null, $end_date = null) {
        global $DB;
        
        $where = ['m.movement_type' => self::TYPE_OUTPUT, 'm.status' => self::STATUS_ACTIVE];
        if ($start_date) $where['m.date_creation'] = ['>=', $start_date . ' 00:00:00'];
        if ($end_date) $where['m.date_creation'] = ['<=', $end_date . ' 23:59:59'];
        
        return $DB->request([
            'SELECT' => ['u.name', 'u.realname', 'SUM' => 'm.quantity AS total_quantity', 'COUNT DISTINCT' => 'm.tickets_id AS total_tickets'],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => ['glpi_users AS u' => ['ON' => ['u' => 'id', 'm' => 'users_id']]],
            'WHERE'  => $where,
            'GROUPBY' => 'm.users_id',
            'ORDER'   => 'total_quantity DESC'
        ]);
    }
    
    static function getConsumptionByRequester($start_date = null, $end_date = null) {
        global $DB;
        
        $where = ['m.movement_type' => self::TYPE_OUTPUT, 'm.status' => self::STATUS_ACTIVE];
        if ($start_date) $where['m.date_creation'] = ['>=', $start_date . ' 00:00:00'];
        if ($end_date) $where['m.date_creation'] = ['<=', $end_date . ' 23:59:59'];
        
        return $DB->request([
            'SELECT' => [
                'requester.name',
                'requester.realname',
                'SUM' => 'm.quantity AS total_quantity',
                'COUNT DISTINCT' => 'm.tickets_id AS total_tickets'
            ],
            'FROM'   => self::getTable() . ' AS m',
            'LEFT JOIN' => [
                'glpi_tickets_users AS tu' => ['ON' => [
                    'tu' => 'tickets_id',
                    'm'  => 'tickets_id',
                    ['AND' => ['tu.type' => 1]]
                ]],
                'glpi_users AS requester' => ['ON' => ['requester' => 'id', 'tu' => 'users_id']]
            ],
            'WHERE'  => $where,
            'GROUPBY' => 'requester.id',
            'ORDER'   => 'total_quantity DESC'
        ]);
    }
    
    function canViewItem(): bool {
        return Session::haveRight(self::$rightname, READ);
    }
    
    static function canCreate(): bool {
        return Session::haveRight(self::$rightname, CREATE);
    }
    
    function canUpdateItem(): bool {
        return Session::haveRight(self::$rightname, UPDATE);
    }
    
    function canDeleteItem(): bool {
        return Session::haveRight(self::$rightname, DELETE);
    }
    
    function canPurgeItem(): bool {
        return Session::haveRight(self::$rightname, PURGE);
    }
}