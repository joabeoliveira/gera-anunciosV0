<?php
/**
 * Classe principal da área administrativa
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_Admin {
    
    private static $instance = null;
    private $page_hook = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_notices', array($this, 'show_admin_notices'));
    }
    
    /**
     * Adicionar menu administrativo
     */
    public function add_admin_menu() {
        $this->page_hook = add_menu_page(
            __('Anúncios Afiliados', 'anuncios-afiliados'),
            __('Anúncios Afiliados', 'anuncios-afiliados'),
            'manage_options',
            'affiliate-ads',
            array($this, 'render_admin_page'),
            'dashicons-megaphone',
            30
        );

        // NÃO adicione este submenu duplicado:
        // add_submenu_page(
        //     'affiliate-ads',
        //     __('Anúncios Afiliados', 'anuncios-afiliados'),
        //     __('Anúncios Afiliados', 'anuncios-afiliados'),
        //     'manage_options',
        //     'affiliate-ads',
        //     array($this, 'render_admin_page')
        // );

        // Submenu para adicionar novo
        add_submenu_page(
            'affiliate-ads',
            __('Adicionar Novo', 'anuncios-afiliados'),
            __('Adicionar Novo', 'anuncios-afiliados'),
            'manage_options',
            'affiliate-ads-new',
            array($this, 'render_new_ad_page')
        );

        // Submenu para importar CSV
        add_submenu_page(
            'affiliate-ads',
            __('Importar CSV', 'anuncios-afiliados'),
            __('Importar CSV', 'anuncios-afiliados'),
            'manage_options',
            'affiliate-ads-import',
            array($this, 'render_import_page')
        );

        // Submenu para configurações
        add_submenu_page(
            'affiliate-ads',
            __('Configurações', 'anuncios-afiliados'),
            __('Configurações', 'anuncios-afiliados'),
            'manage_options',
            'affiliate-ads-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Inicialização da admin
     */
    public function admin_init() {
        register_setting('affiliate_ads_settings', 'affiliate_ads_default_template');
        register_setting('affiliate_ads_settings', 'affiliate_ads_button_text');
        register_setting('affiliate_ads_settings', 'affiliate_ads_sponsored_text');
        register_setting('affiliate_ads_settings', 'affiliate_ads_remove_data_on_uninstall');
        
        // Configurações de estilo
        register_setting('affiliate_ads_style_settings', 'affiliate_ads_button_bg_color');
        register_setting('affiliate_ads_style_settings', 'affiliate_ads_button_text_color');
        register_setting('affiliate_ads_style_settings', 'affiliate_ads_card_bg_color');
        register_setting('affiliate_ads_style_settings', 'affiliate_ads_text_color');
        register_setting('affiliate_ads_style_settings', 'affiliate_ads_border_color');
    }
    
    /**
     * Enfileirar scripts e styles da admin
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== $this->page_hook && strpos($hook, 'affiliate-ads') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'affiliate-ads-admin',
            AFFILIATE_ADS_PLUGIN_URL . 'admin/css/admin-style.css',
            array(),
            AFFILIATE_ADS_VERSION
        );
        
        // JS
        wp_enqueue_script(
            'affiliate-ads-admin',
            AFFILIATE_ADS_PLUGIN_URL . 'admin/js/admin-script.js',
            array('jquery', 'wp-color-picker'),
            AFFILIATE_ADS_VERSION,
            true
        );
        
        // Color picker
        wp_enqueue_style('wp-color-picker');
        
        // Localizar script
        wp_localize_script('affiliate-ads-admin', 'affiliate_ads_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('affiliate_ads_admin_nonce'),
            'i18n' => array(
                'delete_confirm' => __('Tem certeza que deseja deletar este anúncio?', 'anuncios-afiliados'),
                'importing' => __('Importando...', 'anuncios-afiliados'),
                'preview' => __('Preview', 'anuncios-afiliados')
            )
        ));
    }
    
    /**
     * Mostrar notificações administrativas
     */
    public function show_admin_notices() {
        if (get_transient('affiliate_ads_activation_redirect')) {
            delete_transient('affiliate_ads_activation_redirect');
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php printf(
                    __('Plugin Anúncios Afiliados ativado com sucesso! <a href="%s">Clique aqui</a> para começar a usar.', 'anuncios-afiliados'),
                    admin_url('admin.php?page=affiliate-ads')
                ); ?></p>
            </div>
            <?php
        }
    }
    
    /**
     * Renderizar página principal
     */
    public function render_admin_page() {
        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'ads';
        $db = Affiliate_Ads_Database::get_instance();
        $ads = $db->get_ads(array('limit' => 50));
        
        include AFFILIATE_ADS_PLUGIN_PATH . 'admin/partials/admin-display.php';
    }
    
    /**
     * Renderizar página de novo anúncio
     */
    public function render_new_ad_page() {
        include AFFILIATE_ADS_PLUGIN_PATH . 'admin/partials/new-ad-display.php';
    }
    
    /**
     * Renderizar página de importação
     */
    public function render_import_page() {
        $csv_processor = Affiliate_Ads_CSV_Processor::get_instance();
        include AFFILIATE_ADS_PLUGIN_PATH . 'admin/partials/import-csv.php';
    }
    
    /**
     * Renderizar página de configurações
     */
    public function render_settings_page() {
        $templates = Affiliate_Ads_Templates::get_instance();
        $available_templates = $templates->get_templates();
        
        include AFFILIATE_ADS_PLUGIN_PATH . 'admin/partials/ad-settings.php';
    }
    
    /**
     * Processar formulário de novo anúncio
     */
    public function process_new_ad() {
        if (!isset($_POST['submit_new_ad']) || !wp_verify_nonce($_POST['_wpnonce'], 'affiliate_ads_new_ad')) {
            return false;
        }
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissão negada.', 'anuncios-afiliados'));
        }
        
        $ad_data = array(
            'title' => sanitize_text_field($_POST['title']),
            'description' => sanitize_textarea_field($_POST['description']),
            'image_url' => esc_url_raw($_POST['image_url']),
            'video_url' => !empty($_POST['video_url']) ? esc_url_raw($_POST['video_url']) : '',
            'affiliate_url' => esc_url_raw($_POST['affiliate_url']),
            'button_text' => sanitize_text_field($_POST['button_text']),
            'sponsored_text' => sanitize_text_field($_POST['sponsored_text']),
            'group_id' => intval($_POST['group_id']),
            'template' => sanitize_text_field($_POST['template'])
        );
        
        $db = Affiliate_Ads_Database::get_instance();
        $result = $db->insert_ad($ad_data);
        
        if ($result) {
            add_settings_error(
                'affiliate_ads_messages',
                'affiliate_ads_message',
                __('Anúncio criado com sucesso!', 'anuncios-afiliados'),
                'success'
            );
            return true;
        } else {
            add_settings_error(
                'affiliate_ads_messages',
                'affiliate_ads_message',
                __('Erro ao criar anúncio.', 'anuncios-afiliados'),
                'error'
            );
            return false;
        }
    }
    
    /**
     * Obter estatísticas para dashboard
     */
    public function get_dashboard_stats() {
        $db = Affiliate_Ads_Database::get_instance();
        
        $total_ads = $db->get_ads(array('limit' => -1, 'status' => ''));
        $active_ads = $db->get_ads(array('limit' => -1, 'status' => 'active'));
        $inactive_ads = $db->get_ads(array('limit' => -1, 'status' => 'inactive'));
        
        $total_clicks = 0;
        $total_displays = 0;
        
        foreach ($total_ads as $ad) {
            $total_clicks += $ad->click_count;
            $total_displays += $ad->display_count;
        }
        
        return array(
            'total_ads' => count($total_ads),
            'active_ads' => count($active_ads),
            'inactive_ads' => count($inactive_ads),
            'total_clicks' => $total_clicks,
            'total_displays' => $total_displays,
            'ctr' => $total_displays > 0 ? round(($total_clicks / $total_displays) * 100, 2) : 0
        );
    }
}