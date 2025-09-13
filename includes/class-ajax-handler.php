<?php
/**
 * Manipulador de requisições AJAX
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_Ajax_Handler {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Frontend AJAX
        add_action('wp_ajax_affiliate_ads_record_click', array($this, 'record_click'));
        add_action('wp_ajax_nopriv_affiliate_ads_record_click', array($this, 'record_click'));
        
        // Admin AJAX
        add_action('wp_ajax_affiliate_ads_import_csv', array($this, 'import_csv'));
        add_action('wp_ajax_affiliate_ads_get_stats', array($this, 'get_stats'));
        add_action('wp_ajax_affiliate_ads_save_settings', array($this, 'save_settings'));
        add_action('wp_ajax_affiliate_ads_delete_ad', array($this, 'delete_ad'));
        add_action('wp_ajax_affiliate_ads_preview_template', array($this, 'preview_template'));
    }
    
    /**
     * Registrar clique em anúncio
     */
    public function record_click() {
        check_ajax_referer('affiliate_ads_nonce', 'nonce');
        
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        
        if (!$ad_id) {
            wp_send_json_error(__('ID do anúncio inválido.', 'anuncios-afiliados'));
        }
        
        $db = Affiliate_Ads_Database::get_instance();
        $result = $db->record_click($ad_id);
        
        if ($result) {
            wp_send_json_success(__('Clique registrado.', 'anuncios-afiliados'));
        } else {
            wp_send_json_error(__('Erro ao registrar clique.', 'anuncios-afiliados'));
        }
    }
    
    /**
     * Importar CSV via AJAX
     */
    public function import_csv() {
        check_ajax_referer('affiliate_ads_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permissão negada.', 'anuncios-afiliados'));
        }
        
        if (empty($_FILES['csv_file'])) {
            wp_send_json_error(__('Nenhum arquivo enviado.', 'anuncios-afiliados'));
        }
        
        $csv_processor = Affiliate_Ads_CSV_Processor::get_instance();
        $result = $csv_processor->process_upload($_FILES['csv_file']);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success(array(
            'message' => sprintf(
                __('Importação concluída: %d anúncios importados, %d ignorados.', 'anuncios-afiliados'),
                $result['imported'],
                $result['skipped']
            ),
            'imported' => $result['imported'],
            'skipped' => $result['skipped']
        ));
    }
    
    /**
     * Obter estatísticas via AJAX
     */
    public function get_stats() {
        check_ajax_referer('affiliate_ads_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permissão negada.', 'anuncios-afiliados'));
        }
        
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
        
        $db = Affiliate_Ads_Database::get_instance();
        $stats = $db->get_stats($ad_id, $start_date, $end_date);
        
        wp_send_json_success(array(
            'stats' => $stats,
            'total_clicks' => array_sum(array_column($stats, 'total_clicks')),
            'total_displays' => array_sum(array_column($stats, 'total_displays'))
        ));
    }
    
    /**
     * Salvar configurações via AJAX
     */
    public function save_settings() {
        check_ajax_referer('affiliate_ads_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permissão negada.', 'anuncios-afiliados'));
        }
        
        $settings = isset($_POST['settings']) ? $_POST['settings'] : array();
        
        if (empty($settings)) {
            wp_send_json_error(__('Nenhuma configuração fornecida.', 'anuncios-afiliados'));
        }
        
        // Sanitizar configurações
        $sanitized_settings = array();
        foreach ($settings as $key => $value) {
            switch ($key) {
                case 'default_template':
                case 'button_text':
                case 'sponsored_text':
                    $sanitized_settings[$key] = sanitize_text_field($value);
                    break;
                    
                case 'remove_data_on_uninstall':
                    $sanitized_settings[$key] = boolval($value);
                    break;
                    
                case 'button_bg_color':
                case 'button_text_color':
                case 'card_bg_color':
                case 'text_color':
                case 'border_color':
                    $sanitized_settings[$key] = sanitize_hex_color($value);
                    break;
                    
                default:
                    $sanitized_settings[$key] = sanitize_text_field($value);
            }
        }
        
        // Salvar cada configuração
        foreach ($sanitized_settings as $key => $value) {
            update_option("affiliate_ads_{$key}", $value);
        }
        
        // Gerar CSS customizado se houver cores personalizadas
        if (!empty($sanitized_settings['button_bg_color']) || 
            !empty($sanitized_settings['button_text_color']) ||
            !empty($sanitized_settings['card_bg_color'])) {
            
            $templates = Affiliate_Ads_Templates::get_instance();
            $custom_css = $templates->generate_custom_css($sanitized_settings);
            
            // Salvar CSS em arquivo ou opção
            update_option('affiliate_ads_custom_css', $custom_css);
        }
        
        wp_send_json_success(__('Configurações salvas com sucesso.', 'anuncios-afiliados'));
    }
    
    /**
     * Deletar anúncio via AJAX
     */
    public function delete_ad() {
        check_ajax_referer('affiliate_ads_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permissão negada.', 'anuncios-afiliados'));
        }
        
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        
        if (!$ad_id) {
            wp_send_json_error(__('ID do anúncio inválido.', 'anuncios-afiliados'));
        }
        
        $db = Affiliate_Ads_Database::get_instance();
        $result = $db->delete_ad($ad_id);
        
        if ($result) {
            wp_send_json_success(__('Anúncio deletado com sucesso.', 'anuncios-afiliados'));
        } else {
            wp_send_json_error(__('Erro ao deletar anúncio.', 'anuncios-afiliados'));
        }
    }
    
    /**
     * Preview de template via AJAX
     */
    public function preview_template() {
        check_ajax_referer('affiliate_ads_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permissão negada.', 'anuncios-afiliados'));
        }
        
        $template_id = isset($_POST['template_id']) ? sanitize_text_field($_POST['template_id']) : '';
        $ad_data = isset($_POST['ad_data']) ? $_POST['ad_data'] : array();
        
        if (empty($template_id)) {
            wp_send_json_error(__('Template não especificado.', 'anuncios-afiliados'));
        }
        
        // Dados de exemplo para preview
        $sample_data = array(
            'id' => 1,
            'title' => __('Produto de Exemplo', 'anuncios-afiliados'),
            'description' => __('Esta é uma descrição de exemplo para o produto.', 'anuncios-afiliados'),
            'image_url' => AFFILIATE_ADS_PLUGIN_URL . 'assets/images/sample-product.jpg',
            'affiliate_url' => '#',
            'button_text' => __('Saiba mais', 'anuncios-afiliados'),
            'sponsored_text' => __('Conteúdo Patrocinado', 'anuncios-afiliados')
        );
        
        // Merge com dados fornecidos
        if (!empty($ad_data)) {
            $sample_data = array_merge($sample_data, $ad_data);
        }
        
        $templates = Affiliate_Ads_Templates::get_instance();
        $preview = $templates->render_ad($sample_data, $template_id);
        
        wp_send_json_success(array(
            'preview' => $preview,
            'template_info' => $templates->get_template($template_id)
        ));
    }
    
    /**
     * Registrar todos os handlers AJAX
     */
    public function register_ajax_handlers() {
        // Já registrado no construtor
    }
}