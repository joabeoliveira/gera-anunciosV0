<?php
#define('WP_DEBUG_DISPLAY', false);
/**
 * Classe para operações com o banco de dados
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_Database {
    
    private static $instance = null;
    private $table_ads;
    private $table_groups;
    private $table_stats;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        global $wpdb;
        $this->table_ads = $wpdb->prefix . 'affiliate_ads';
        $this->table_groups = $wpdb->prefix . 'affiliate_ad_groups';
        $this->table_stats = $wpdb->prefix . 'affiliate_ad_stats';
    }
    
    /**
     * Criar tabelas necessárias
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Tabela de anúncios
        $table_ads = $wpdb->prefix . 'affiliate_ads';
        $sql_ads = "CREATE TABLE $table_ads (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text,
            image_url varchar(500) NOT NULL,
            video_url varchar(500),
            affiliate_url varchar(500) NOT NULL,
            button_text varchar(100) DEFAULT 'Saiba mais',
            sponsored_text varchar(100) DEFAULT 'Conteúdo Patrocinado',
            group_id mediumint(9) DEFAULT 0,
            template varchar(100) DEFAULT 'grid-3-colunas',
            status varchar(20) DEFAULT 'active',
            click_count mediumint(9) DEFAULT 0,
            display_count mediumint(9) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY group_id (group_id),
            KEY status (status)
        ) $charset_collate;";
        
        // Tabela de grupos
        $table_groups = $wpdb->prefix . 'affiliate_ad_groups';
        $sql_groups = "CREATE TABLE $table_groups (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            slug varchar(100) NOT NULL,
            description text,
            template varchar(100) DEFAULT 'grid-3-colunas',
            max_columns tinyint(1) DEFAULT 3,
            custom_css text,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug)
        ) $charset_collate;";
        
        // Tabela de estatísticas
        $table_stats = $wpdb->prefix . 'affiliate_ad_stats';
        $sql_stats = "CREATE TABLE $table_stats (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            ad_id mediumint(9) NOT NULL,
            group_id mediumint(9) DEFAULT 0,
            click_date date NOT NULL,
            click_count mediumint(9) DEFAULT 0,
            display_count mediumint(9) DEFAULT 0,
            PRIMARY KEY  (id),
            UNIQUE KEY ad_date (ad_id, click_date),
            KEY click_date (click_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_ads);
        dbDelta($sql_groups);
        dbDelta($sql_stats);
        
        // Inserir grupo padrão apenas se ele não existir
        $group_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_groups WHERE slug = %s", 'principal'
        ));

        if (!$group_exists) {
            $default_group = array(
                'name' => 'Anúncios Principais',
                'slug' => 'principal',
                'description' => 'Grupo padrão de anúncios'
            );
            $wpdb->insert($table_groups, $default_group);
        }
    }
    
    /**
     * Remover tabelas
     */
    public static function drop_tables() {
        global $wpdb;
        
        $tables = array(
            $wpdb->prefix . 'affiliate_ads',
            $wpdb->prefix . 'affiliate_ad_groups',
            $wpdb->prefix . 'affiliate_ad_stats'
        );
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
    }
    
    /**
     * Inserir um novo anúncio
     */
    public function insert_ad($data) {
        global $wpdb;

        $defaults = array(
            'button_text' => 'Saiba mais',
            'sponsored_text' => 'Conteúdo Patrocinado',
            'status' => 'active',
            'group_id' => 0,
            'template' => 'grid-3-colunas',
            'click_count' => 0,
            'display_count' => 0
        );

        $data = wp_parse_args($data, $defaults);

        // Validação dos campos obrigatórios
        if (empty($data['title']) || empty($data['image_url']) || empty($data['affiliate_url'])) {
            error_log('Campos obrigatórios ausentes ao criar anúncio.');
            return false;
        }

        // Sanitização e limitação do campo affiliate_url
        $data['affiliate_url'] = esc_url_raw(substr($data['affiliate_url'], 0, 500));
        $data['image_url'] = esc_url_raw(substr($data['image_url'], 0, 500));
        $data['video_url'] = !empty($data['video_url']) ? esc_url_raw(substr($data['video_url'], 0, 500)) : '';

        $data['created_at'] = current_time('mysql');
        $data['updated_at'] = current_time('mysql');
        $result = $wpdb->insert($this->table_ads, $data);
        if (!$result) {
            error_log('Erro ao inserir anúncio: ' . $wpdb->last_error);
            error_log('Dados enviados: ' . print_r($data, true));
        }
        return $result;
    }
    
    /**
     * Atualizar um anúncio
     */
    public function update_ad($id, $data) {
        global $wpdb;

        // Validação dos campos obrigatórios
        if (empty($data['title']) || empty($data['image_url']) || empty($data['affiliate_url'])) {
            error_log('Campos obrigatórios ausentes ao editar anúncio.');
            return false;
        }

        // Sanitização e limitação dos campos
        $data['affiliate_url'] = esc_url_raw(substr($data['affiliate_url'], 0, 500));
        $data['image_url'] = esc_url_raw(substr($data['image_url'], 0, 500));
        $data['video_url'] = !empty($data['video_url']) ? esc_url_raw(substr($data['video_url'], 0, 500)) : '';

        $data['updated_at'] = current_time('mysql');
        $where = array('id' => $id);

        $result = $wpdb->update($this->table_ads, $data, $where);
        if ($result === false) {
            error_log('Erro ao editar anúncio: ' . $wpdb->last_error);
            error_log('Dados enviados: ' . print_r($data, true));
        }
        return $result;
    }
    
    /**
     * Obter anúncio por ID
     */
    public function get_ad($id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $this->table_ads WHERE id = %d", $id
        ));
    }
    
    /**
     * Obter todos os anúncios
     */
    public function get_ads($args = array()) {
        global $wpdb;

        $defaults = array(
            'status' => 'active',
            'group_id' => 0,
            'limit' => 100,
            'offset' => 0,
            'orderby' => 'created_at',
            'order' => 'DESC'
        );

        $args = wp_parse_args($args, $defaults);

        // Validação dos parâmetros orderby e order
        $allowed_orderby = array('id', 'title', 'created_at', 'click_count', 'display_count');
        $allowed_order = array('ASC', 'DESC');
        $orderby = in_array($args['orderby'], $allowed_orderby) ? $args['orderby'] : 'created_at';
        $order = in_array(strtoupper($args['order']), $allowed_order) ? strtoupper($args['order']) : 'DESC';

        $where = array();
        $prepare_args = array();

        if ($args['status']) {
            $where[] = 'status = %s';
            $prepare_args[] = $args['status'];
        }

        if ($args['group_id'] > 0) {
            $where[] = 'group_id = %d';
            $prepare_args[] = $args['group_id'];
        }

        $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $query = $wpdb->prepare(
            "SELECT * FROM $this->table_ads 
             $where_sql 
             ORDER BY $orderby $order 
             LIMIT %d OFFSET %d",
            array_merge($prepare_args, array($args['limit'], $args['offset']))
        );

        return $wpdb->get_results($query);
    }
    
    /**
     * Deletar anúncio
     */
    public function delete_ad($id) {
        global $wpdb;
        
        return $wpdb->delete($this->table_ads, array('id' => $id), array('%d'));
    }
    
    /**
     * Registrar clique em anúncio
     */
    public function record_click($ad_id) {
        global $wpdb;
        
        // Atualizar contador total
        $wpdb->query($wpdb->prepare(
            "UPDATE $this->table_ads SET click_count = click_count + 1 WHERE id = %d", $ad_id
        ));
        
        // Registrar no histórico diário
        $today = current_time('Y-m-d');
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $this->table_stats WHERE ad_id = %d AND click_date = %s", $ad_id, $today
        ));
        
        if ($existing) {
            $wpdb->query($wpdb->prepare(
                "UPDATE $this->table_stats SET click_count = click_count + 1 WHERE id = %d", $existing
            ));
        } else {
            $wpdb->insert($this->table_stats, array(
                'ad_id' => $ad_id,
                'click_date' => $today,
                'click_count' => 1,
                'display_count' => 0
            ));
        }
        
        return true;
    }
    
    /**
     * Registrar exibição de anúncio
     */
    public function record_display($ad_id) {
        global $wpdb;
        
        // Atualizar contador total
        $wpdb->query($wpdb->prepare(
            "UPDATE $this->table_ads SET display_count = display_count + 1 WHERE id = %d", $ad_id
        ));
        
        // Registrar no histórico diário
        $today = current_time('Y-m-d');
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $this->table_stats WHERE ad_id = %d AND click_date = %s", $ad_id, $today
        ));

        if ($existing) {
            $wpdb->query($wpdb->prepare(
                "UPDATE $this->table_stats SET display_count = display_count + 1 WHERE id = %d", $existing
            ));
        } else {
            $wpdb->insert($this->table_stats, array(
                'ad_id' => $ad_id,
                'click_date' => $today,
                'click_count' => 0,
                'display_count' => 1
            ));
        }
        
        return true;
    }
    
    /**
     * Obter estatísticas
     */
    public function get_stats($ad_id = 0, $start_date = '', $end_date = '') {
        global $wpdb;
        
        $where = array();
        $prepare_args = array();
        
        if ($ad_id > 0) {
            $where[] = 'ad_id = %d';
            $prepare_args[] = $ad_id;
        }
        
        if ($start_date) {
            $where[] = 'click_date >= %s';
            $prepare_args[] = $start_date;
        }
        
        if ($end_date) {
            $where[] = 'click_date <= %s';
            $prepare_args[] = $end_date;
        }
        
        $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $query = $wpdb->prepare(
            "SELECT click_date, SUM(click_count) as total_clicks, 
                    SUM(display_count) as total_displays,
                    COUNT(DISTINCT ad_id) as unique_ads
             FROM $this->table_stats 
             $where_sql 
             GROUP BY click_date 
             ORDER BY click_date DESC",
            $prepare_args
        );
        
        return $wpdb->get_results($query);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Affiliate_Ads_Database::get_instance();

    // Verifica se está editando (tem ad_id) ou criando novo
    if (!empty($_POST['ad_id'])) {
        // Edição
        $id = intval($_POST['ad_id']);
        $data = array(
            'title'         => sanitize_text_field($_POST['title']),
            'description'   => sanitize_textarea_field($_POST['description']),
            'image_url'     => esc_url_raw(substr($_POST['image_url'], 0, 500)),
            'video_url'     => esc_url_raw(substr($_POST['video_url'], 0, 500)),
            'affiliate_url' => esc_url_raw(substr($_POST['affiliate_url'], 0, 500)),
            'button_text'   => sanitize_text_field($_POST['button_text']),
            'sponsored_text'=> sanitize_text_field($_POST['sponsored_text']),
            'template'      => sanitize_text_field($_POST['template']),
            'group_id'      => intval($_POST['group_id']),
            'status'        => sanitize_text_field($_POST['status'])
        );
        $db->update_ad($id, $data);
    } else {
        // Criação
        $data = array(
            'title'         => sanitize_text_field($_POST['title']),
            'description'   => sanitize_textarea_field($_POST['description']),
            'image_url'     => esc_url_raw(substr($_POST['image_url'], 0, 500)),
            'video_url'     => esc_url_raw(substr($_POST['video_url'], 0, 500)),
            'affiliate_url' => esc_url_raw(substr($_POST['affiliate_url'], 0, 500)),
            'button_text'   => sanitize_text_field($_POST['button_text']),
            'sponsored_text'=> sanitize_text_field($_POST['sponsored_text']),
            'template'      => sanitize_text_field($_POST['template']),
            'group_id'      => intval($_POST['group_id']),
            'status'        => sanitize_text_field($_POST['status'])
        );
        $db->insert_ad($data);
    }
}
?>
<input type="hidden" name="ad_id" value="<?php echo esc_attr($ad->id); ?>">