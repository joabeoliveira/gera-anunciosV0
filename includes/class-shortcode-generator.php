<?php
/**
 * Gerador de shortcodes para os anúncios
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_Shortcode_Generator {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_shortcode('affiliate_ads', array($this, 'affiliate_ads_shortcode'));
        add_shortcode('affiliate_ad', array($this, 'single_ad_shortcode'));
        add_shortcode('affiliate_ads_group', array($this, 'ads_group_shortcode'));
    }
    
    /**
     * Shortcode principal para exibir anúncios
     */
    public function affiliate_ads_shortcode($atts) {
        $atts = shortcode_atts(array(
            'ids' => '',
            'group' => '',
            'template' => '',
            'columns' => '',
            'limit' => 10,
            'orderby' => 'created_at',
            'order' => 'DESC',
            'class' => '',
            'css_id' => ''
        ), $atts, 'affiliate_ads');
        
        // Validar e processar os parâmetros
        $args = $this->prepare_shortcode_args($atts);
        
        // Obter os anúncios
        $db = Affiliate_Ads_Database::get_instance();
        $ads = $db->get_ads($args);
        
        if (empty($ads)) {
            return '<p>' . __('Nenhum anúncio encontrado.', 'anuncios-afiliados') . '</p>';
        }
        
        // Renderizar os anúncios
        $templates = Affiliate_Ads_Templates::get_instance();
        return $templates->render_ads_group($ads, $atts['template'], array(
            'css_class' => $atts['class'],
            'css_id' => $atts['css_id']
        ));
    }
    
    /**
     * Shortcode para um anúncio individual
     */
    public function single_ad_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
            'template' => '',
            'class' => '',
            'css_id' => ''
        ), $atts, 'affiliate_ad');
        
        $ad_id = intval($atts['id']);
        if (!$ad_id) {
            return '<p>' . __('ID do anúncio não especificado.', 'anuncios-afiliados') . '</p>';
        }
        
        // Obter o anúncio
        $db = Affiliate_Ads_Database::get_instance();
        $ad = $db->get_ad($ad_id);
        
        if (!$ad) {
            return '<p>' . __('Anúncio não encontrado.', 'anuncios-afiliados') . '</p>';
        }
        
        // Registrar a exibição
        $db->record_display($ad_id);
        
        // Renderizar o anúncio
        $templates = Affiliate_Ads_Templates::get_instance();
        return $templates->render_ad($ad, $atts['template'], array(
            'css_class' => $atts['class'],
            'css_id' => $atts['css_id']
        ));
    }
    
    /**
     * Shortcode para um grupo de anúncios
     */
    public function ads_group_shortcode($atts) {
        $atts = shortcode_atts(array(
            'group_id' => 0,
            'group_slug' => '',
            'template' => '',
            'limit' => 10,
            'orderby' => 'created_at',
            'order' => 'DESC',
            'class' => '',
            'css_id' => ''
        ), $atts, 'affiliate_ads_group');
        
        $args = array(
            'limit' => intval($atts['limit']),
            'orderby' => sanitize_text_field($atts['orderby']),
            'order' => sanitize_text_field($atts['order'])
        );
        
        // Buscar por slug ou ID
        if (!empty($atts['group_slug'])) {
            // Implementar busca por slug se necessário
            $args['group_id'] = $this->get_group_id_by_slug($atts['group_slug']);
        } else {
            $args['group_id'] = intval($atts['group_id']);
        }
        
        // Obter os anúncios do grupo
        $db = Affiliate_Ads_Database::get_instance();
        $ads = $db->get_ads($args);
        
        if (empty($ads)) {
            return '<p>' . __('Nenhum anúncio encontrado neste grupo.', 'anuncios-afiliados') . '</p>';
        }
        
        // Renderizar os anúncios
        $templates = Affiliate_Ads_Templates::get_instance();
        return $templates->render_ads_group($ads, $atts['template'], array(
            'css_class' => $atts['class'],
            'css_id' => $atts['css_id']
        ));
    }
    
    /**
     * Preparar argumentos para a query
     */
    private function prepare_shortcode_args($atts) {
        $args = array(
            'limit' => intval($atts['limit']),
            'orderby' => sanitize_text_field($atts['orderby']),
            'order' => sanitize_text_field($atts['order']),
            'status' => 'active'
        );
        
        // Filtrar por IDs específicos
        if (!empty($atts['ids'])) {
            $ids = array_map('intval', explode(',', $atts['ids']));
            $args['include_ids'] = $ids;
        }
        
        // Filtrar por grupo
        if (!empty($atts['group'])) {
            $args['group_id'] = intval($atts['group']);
        }
        
        return $args;
    }
    
    /**
     * Obter ID do grupo pelo slug
     */
    private function get_group_id_by_slug($slug) {
        global $wpdb;
        $table = $wpdb->prefix . 'affiliate_ad_groups';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE slug = %s AND status = 'active'",
            sanitize_title($slug)
        ));
    }
    
    /**
     * Gerar shortcode baseado nas configurações
     */
    public function generate_shortcode($params) {
        $shortcode = '[affiliate_ads';
        
        foreach ($params as $key => $value) {
            if (!empty($value)) {
                $shortcode .= " {$key}=\"{$value}\"";
            }
        }
        
        $shortcode .= ']';
        
        return $shortcode;
    }
    
    /**
     * Registrar todos os shortcodes
     */
    public function register_shortcodes() {
        // Já registrado no construtor
    }
    
    /**
     * Obter lista de shortcodes disponíveis
     */
    public function get_available_shortcodes() {
        return array(
            'affiliate_ads' => array(
                'name' => __('Anúncios', 'anuncios-afiliados'),
                'description' => __('Exibe um conjunto de anúncios', 'anuncios-afiliados'),
                'parameters' => array(
                    'ids' => __('IDs específicos dos anúncios (separados por vírgula)', 'anuncios-afiliados'),
                    'group' => __('ID do grupo de anúncios', 'anuncios-afiliados'),
                    'template' => __('Template de exibição', 'anuncios-afiliados'),
                    'limit' => __('Número máximo de anúncios', 'anuncios-afiliados'),
                    'orderby' => __('Campo para ordenação', 'anuncios-afiliados'),
                    'order' => __('Direção da ordenação (ASC/DESC)', 'anuncios-afiliados')
                )
            ),
            'affiliate_ad' => array(
                'name' => __('Anúncio Individual', 'anuncios-afiliados'),
                'description' => __('Exibe um anúncio específico', 'anuncios-afiliados'),
                'parameters' => array(
                    'id' => __('ID do anúncio', 'anuncios-afiliados'),
                    'template' => __('Template de exibição', 'anuncios-afiliados')
                )
            )
        );
    }
}