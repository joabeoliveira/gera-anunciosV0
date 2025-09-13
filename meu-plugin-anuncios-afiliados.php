<?php
/**
 * Plugin Name: Gerador de Anúncios para Afiliados
 * Plugin URI: https://seusite.com/plugin-anuncios-afiliados
 * Description: Crie e gerencie anúncios em grid para programas de afiliados com importação CSV.
 * Version: 1.0.0
 * Author: Seu Nome
 * License: GPL v2 or later
 * Text Domain: anuncios-afiliados
 * Domain Path: /languages
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

// Definições do plugin
define('AFFILIATE_ADS_VERSION', '1.0.0');
define('AFFILIATE_ADS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AFFILIATE_ADS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('AFFILIATE_ADS_BASENAME', plugin_basename(__FILE__));

// Classe principal do plugin
class Affiliate_Ads_Plugin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }
    
    private function includes() {
        // Arquivos de includes
        require_once AFFILIATE_ADS_PLUGIN_PATH . 'includes/class-database.php';
        require_once AFFILIATE_ADS_PLUGIN_PATH . 'includes/class-csv-processor.php';
        require_once AFFILIATE_ADS_PLUGIN_PATH . 'includes/class-shortcode-generator.php';
        require_once AFFILIATE_ADS_PLUGIN_PATH . 'includes/class-ad-templates.php';
        require_once AFFILIATE_ADS_PLUGIN_PATH . 'includes/class-ajax-handler.php';
        
        // Arquivos admin
        if (is_admin()) {
            require_once AFFILIATE_ADS_PLUGIN_PATH . 'admin/class-admin.php';
        }
        
        // Arquivos public
        require_once AFFILIATE_ADS_PLUGIN_PATH . 'public/class-public.php';
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init'));
    }
    
    public function activate() {
        // Criar tabelas no banco de dados
        Affiliate_Ads_Database::create_tables();
        
        // Configurações padrão
        add_option('affiliate_ads_version', AFFILIATE_ADS_VERSION);
        add_option('affiliate_ads_default_template', 'grid-3-colunas');
        add_option('affiliate_ads_button_text', 'Saiba mais');
        add_option('affiliate_ads_sponsored_text', 'Conteúdo Patrocinado');
        
        // Flag para redirecionamento após ativação
        set_transient('affiliate_ads_activation_redirect', true, 30);
    }
    
    public function deactivate() {
        // Limpar agendamentos se houver
        wp_clear_scheduled_hook('affiliate_ads_daily_event');
    }
    
    public function load_textdomain() {
        load_plugin_textdomain(
            'anuncios-afiliados',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }
    
    public function init() {
        // Inicializar componentes
        if (is_admin()) {
            Affiliate_Ads_Admin::get_instance();
        }
        
        Affiliate_Ads_Public::get_instance();
        Affiliate_Ads_Ajax_Handler::get_instance();
        
        // Registrar custom post type para anúncios
        $this->register_custom_post_type();
    }
    
    private function register_custom_post_type() {
        $labels = array(
            'name' => __('Anúncios de Afiliados', 'anuncios-afiliados'),
            'singular_name' => __('Anúncio de Afiliado', 'anuncios-afiliados'),
            'menu_name' => __('Anúncios Afiliados', 'anuncios-afiliados'),
            'name_admin_bar' => __('Anúncio de Afiliado', 'anuncios-afiliados'),
            'add_new' => __('Adicionar Novo', 'anuncios-afiliados'),
            'add_new_item' => __('Adicionar Novo Anúncio', 'anuncios-afiliados'),
            'new_item' => __('Novo Anúncio', 'anuncios-afiliados'),
            'edit_item' => __('Editar Anúncio', 'anuncios-afiliados'),
            'view_item' => __('Ver Anúncio', 'anuncios-afiliados'),
            'all_items' => __('Todos os Anúncios', 'anuncios-afiliados'),
            'search_items' => __('Pesquisar Anúncios', 'anuncios-afiliados'),
            'not_found' => __('Nenhum anúncio encontrado.', 'anuncios-afiliados'),
            'not_found_in_trash' => __('Nenhum anúncio na lixeira.', 'anuncios-afiliados')
        );
        
        $args = array(
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => true,
            'capability_type' => 'post',
            'has_archive' => false,
            'hierarchical' => false,
            'menu_position' => 30,
            'menu_icon' => 'dashicons-megaphone',
            'supports' => array('title', 'custom-fields'),
            'show_in_rest' => false
        );
        
        register_post_type('affiliate_ad', $args);
    }
    
    public static function uninstall() {
        // Remover opções e tabelas se necessário
        if (get_option('affiliate_ads_remove_data_on_uninstall')) {
            Affiliate_Ads_Database::drop_tables();
            
            delete_option('affiliate_ads_version');
            delete_option('affiliate_ads_default_template');
            delete_option('affiliate_ads_button_text');
            delete_option('affiliate_ads_sponsored_text');
            delete_option('affiliate_ads_remove_data_on_uninstall');
        }
    }
}

// Inicializar o plugin
function affiliate_ads_init() {
    return Affiliate_Ads_Plugin::get_instance();
}

// Iniciar
add_action('plugins_loaded', 'affiliate_ads_init');

// Registrar função de desinstalação
register_uninstall_hook(__FILE__, array('Affiliate_Ads_Plugin', 'uninstall'));