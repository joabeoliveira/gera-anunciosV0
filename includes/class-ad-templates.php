<?php
/**
 * Sistema de templates para anúncios
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_Templates {
    
    private static $instance = null;
    private $templates = array();
    private $default_template = 'grid-3-colunas';
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->register_templates();
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
    }
    
    /**
     * Registrar todos os templates disponíveis
     */
    private function register_templates() {
        $this->templates = array(
            'grid-2-colunas' => array(
                'name' => __('Grid 2 Colunas', 'anuncios-afiliados'),
                'description' => __('Layout em grid com 2 colunas', 'anuncios-afiliados'),
                'columns' => 2,
                'supports' => array('image', 'title', 'description', 'button'),
                'styles' => array('grid')
            ),
            'grid-3-colunas' => array(
                'name' => __('Grid 3 Colunas', 'anuncios-afiliados'),
                'description' => __('Layout em grid com 3 colunas', 'anuncios-afiliados'),
                'columns' => 3,
                'supports' => array('image', 'title', 'description', 'button'),
                'styles' => array('grid')
            ),
            'grid-4-colunas' => array(
                'name' => __('Grid 4 Colunas', 'anuncios-afiliados'),
                'description' => __('Layout em grid com 4 colunas', 'anuncios-afiliados'),
                'columns' => 4,
                'supports' => array('image', 'title', 'button'),
                'styles' => array('grid')
            ),
            'carousel' => array(
                'name' => __('Carousel', 'anuncios-afiliados'),
                'description' => __('Layout em carousel deslizante', 'anuncios-afiliados'),
                'columns' => 1,
                'supports' => array('image', 'title', 'description', 'button'),
                'styles' => array('carousel', 'grid'),
                'scripts' => array('carousel')
            ),
            'lista' => array(
                'name' => __('Lista', 'anuncios-afiliados'),
                'description' => __('Layout em lista vertical', 'anuncios-afiliados'),
                'columns' => 1,
                'supports' => array('image', 'title', 'description', 'button'),
                'styles' => array('list')
            ),
            'card-horizontal' => array(
                'name' => __('Card Horizontal', 'anuncios-afiliados'),
                'description' => __('Cards com imagem e texto lado a lado', 'anuncios-afiliados'),
                'columns' => 1,
                'supports' => array('image', 'title', 'description', 'button'),
                'styles' => array('card-horizontal')
            )
        );
    }
    
    /**
     * Obter todos os templates registrados
     */
    public function get_templates() {
        return apply_filters('affiliate_ads_available_templates', $this->templates);
    }
    
    /**
     * Obter um template específico
     */
    public function get_template($template_id) {
        $templates = $this->get_templates();
        return isset($templates[$template_id]) ? $templates[$template_id] : false;
    }
    
    /**
     * Renderizar um anúncio usando o template especificado
     */
    public function render_ad($ad, $template_id = null, $args = array()) {
        if (!$template_id) {
            $template_id = $this->default_template;
        }
        
        $template = $this->get_template($template_id);
        if (!$template) {
            return '<p>Template não encontrado</p>';
        }
        
        // Preparar dados do anúncio
        $ad_data = $this->prepare_ad_data($ad);
        
        // Merge com argumentos adicionais
        $args = wp_parse_args($args, array(
            'css_class' => '',
            'before' => '',
            'after' => ''
        ));
        
        // Renderizar o template
        ob_start();
        $this->include_template($template_id, $ad_data, $args);
        $output = ob_get_clean();
        
        return $output;
    }
    
    /**
     * Renderizar um grupo de anúncios
     */
    public function render_ads_group($ads, $template_id = null, $args = array()) {
        if (empty($ads)) {
            return '<p>Nenhum anúncio encontrado</p>';
        }
        
        if (!$template_id) {
            $template_id = $this->default_template;
        }
        
        $template = $this->get_template($template_id);
        if (!$template) {
            return '<p>Template não encontrado</p>';
        }
        
        $args = wp_parse_args($args, array(
            'columns' => $template['columns'],
            'css_class' => '',
            'group_title' => '',
            'before' => '',
            'after' => ''
        ));
        
        // Preparar dados dos anúncios
        $prepared_ads = array();
        foreach ($ads as $ad) {
            $prepared_ads[] = $this->prepare_ad_data($ad);
        }
        
        ob_start();
        $this->include_group_template($template_id, $prepared_ads, $args);
        $output = ob_get_clean();
        
        return $output;
    }
    
    /**
     * Preparar dados do anúncio para exibição
     */
    private function prepare_ad_data($ad) {
        if (is_object($ad)) {
            $ad = (array) $ad;
        }
        
        return array(
            'id' => isset($ad['id']) ? intval($ad['id']) : 0,
            'title' => isset($ad['title']) ? esc_html($ad['title']) : '',
            'description' => isset($ad['description']) ? wp_kses_post($ad['description']) : '',
            'image_url' => isset($ad['image_url']) ? esc_url($ad['image_url']) : '',
            'video_url' => isset($ad['video_url']) ? esc_url($ad['video_url']) : '',
            'affiliate_url' => isset($ad['affiliate_url']) ? esc_url($ad['affiliate_url']) : '',
            'button_text' => isset($ad['button_text']) ? esc_html($ad['button_text']) : 'Saiba mais',
            'sponsored_text' => isset($ad['sponsored_text']) ? esc_html($ad['sponsored_text']) : 'Conteúdo Patrocinado',
            'click_count' => isset($ad['click_count']) ? intval($ad['click_count']) : 0,
            'display_count' => isset($ad['display_count']) ? intval($ad['display_count']) : 0
        );
    }
    
    /**
     * Incluir arquivo de template individual
     */
    private function include_template($template_id, $ad_data, $args) {
        $template_path = AFFILIATE_ADS_PLUGIN_PATH . "templates/{$template_id}.php";
        
        // Verificar se template personalizado existe no tema
        $theme_template = get_stylesheet_directory() . "/anuncios-afiliados/{$template_id}.php";
        
        if (file_exists($theme_template)) {
            $template_path = $theme_template;
        } elseif (!file_exists($template_path)) {
            // Fallback para template padrão
            $template_path = AFFILIATE_ADS_PLUGIN_PATH . "templates/grid-3-colunas.php";
        }
        
        // Extrair variáveis para o template
        extract($ad_data);
        extract($args);
        
        include $template_path;
    }
    
    /**
     * Incluir arquivo de template de grupo
     */
    private function include_group_template($template_id, $ads, $args) {
        $template_path = AFFILIATE_ADS_PLUGIN_PATH . "templates/group-{$template_id}.php";
        
        // Verificar se template personalizado existe no tema
        $theme_template = get_stylesheet_directory() . "/anuncios-afiliados/group-{$template_id}.php";
        
        if (file_exists($theme_template)) {
            $template_path = $theme_template;
        } elseif (!file_exists($template_path)) {
            // Fallback para template padrão de grupo
            $template_path = AFFILIATE_ADS_PLUGIN_PATH . "templates/group-grid-3-colunas.php";
        }
        
        // Extrair variáveis para o template
        extract($args);
        
        include $template_path;
    }
    
    /**
     * Enfileirar estilos e scripts necessários
     */
    public function enqueue_styles() {
        // Estilo principal
        wp_enqueue_style(
            'affiliate-ads-main',
            AFFILIATE_ADS_PLUGIN_URL . 'public/css/public-style.css',
            array(),
            AFFILIATE_ADS_VERSION
        );
        
        // Estilos específicos para templates serão carregados sob demanda
    }
    
    /**
     * Enfileirar recursos para um template específico
     */
    public function enqueue_template_assets($template_id) {
        $template = $this->get_template($template_id);
        if (!$template) return;
        
        // Carregar estilos
        if (!empty($template['styles'])) {
            foreach ($template['styles'] as $style) {
                $this->enqueue_style($style);
            }
        }
        
        // Carregar scripts
        if (!empty($template['scripts'])) {
            foreach ($template['scripts'] as $script) {
                $this->enqueue_script($script);
            }
        }
    }
    
    /**
     * Enfileirar estilo específico
     */
    private function enqueue_style($style_name) {
        $style_path = "public/css/{$style_name}.css";
        $style_url = AFFILIATE_ADS_PLUGIN_URL . $style_path;
        $style_path = AFFILIATE_ADS_PLUGIN_PATH . $style_path;
        
        if (file_exists($style_path)) {
            wp_enqueue_style(
                "affiliate-ads-{$style_name}",
                $style_url,
                array(),
                AFFILIATE_ADS_VERSION
            );
        }
    }
    
    /**
     * Enfileirar script específico
     */
    private function enqueue_script($script_name) {
        $script_path = "public/js/{$script_name}.js";
        $script_url = AFFILIATE_ADS_PLUGIN_URL . $script_path;
        $script_path = AFFILIATE_ADS_PLUGIN_PATH . $script_path;
        
        if (file_exists($script_path)) {
            wp_enqueue_script(
                "affiliate-ads-{$script_name}",
                $script_url,
                array('jquery'),
                AFFILIATE_ADS_VERSION,
                true
            );
        }
    }
    
    /**
     * Gerar CSS customizado baseado nas configurações
     */
    public function generate_custom_css($settings) {
        $css = '';
        
        if (!empty($settings['button_bg_color'])) {
            $css .= ".affiliate-ad-button { background-color: {$settings['button_bg_color']} !important; }";
        }
        
        if (!empty($settings['button_text_color'])) {
            $css .= ".affiliate-ad-button { color: {$settings['button_text_color']} !important; }";
        }
        
        if (!empty($settings['card_bg_color'])) {
            $css .= ".affiliate-ad-card { background-color: {$settings['card_bg_color']} !important; }";
        }
        
        if (!empty($settings['text_color'])) {
            $css .= ".affiliate-ad-card { color: {$settings['text_color']} !important; }";
        }
        
        if (!empty($settings['border_color'])) {
            $css .= ".affiliate-ad-card { border-color: {$settings['border_color']} !important; }";
        }
        
        return $css;
    }
    
    /**
     * Obter template padrão
     */
    public function get_default_template() {
        return $this->default_template;
    }
    
    /**
     * Verificar se template suporte determinado recurso
     */
    public function template_supports($template_id, $feature) {
        $template = $this->get_template($template_id);
        return $template && in_array($feature, $template['supports']);
    }
    
    /**
     * Obter número de colunas do template
     */
    public function get_template_columns($template_id) {
        $template = $this->get_template($template_id);
        return $template ? $template['columns'] : 3;
    }
}