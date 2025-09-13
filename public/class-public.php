<?php
/**
 * Classe para o frontend do plugin
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_Public {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('init', array($this, 'register_widget'));
        add_filter('the_content', array($this, 'auto_insert_ads'), 20);
    }
    
    /**
     * Enfileirar scripts e styles do frontend
     */
    public function enqueue_scripts() {
        // CSS principal
        wp_enqueue_style(
            'affiliate-ads-public',
            AFFILIATE_ADS_PLUGIN_URL . 'public/css/public-style.css',
            array(),
            AFFILIATE_ADS_VERSION
        );
        
        // CSS customizado
        $custom_css = get_option('affiliate_ads_custom_css', '');
        if (!empty($custom_css)) {
            wp_add_inline_style('affiliate-ads-public', $custom_css);
        }
        
        // JS principal
        wp_enqueue_script(
            'affiliate-ads-public',
            AFFILIATE_ADS_PLUGIN_URL . 'public/js/public-script.js',
            array('jquery'),
            AFFILIATE_ADS_VERSION,
            true
        );
        
        // Localizar script
        wp_localize_script('affiliate-ads-public', 'affiliate_ads_public', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('affiliate_ads_nonce')
        ));
    }
    
    /**
     * Registrar widget
     */
    public function register_widget() {
        register_widget('Affiliate_Ads_Widget');
    }
    
    /**
     * Inserir anúncios automaticamente no conteúdo
     */
    public function auto_insert_ads($content) {
        if (!is_singular() || is_admin()) {
            return $content;
        }
        
        $auto_insert = get_option('affiliate_ads_auto_insert', false);
        $post_types = get_option('affiliate_ads_auto_insert_post_types', array('post'));
        $current_post_type = get_post_type();
        
        if (!$auto_insert || !in_array($current_post_type, $post_types)) {
            return $content;
        }
        
        $position = get_option('affiliate_ads_auto_insert_position', 'after');
        $group_id = get_option('affiliate_ads_auto_insert_group', 0);
        $template = get_option('affiliate_ads_auto_insert_template', 'grid-3-colunas');
        
        $shortcode = '[affiliate_ads_group';
        if ($group_id) $shortcode .= ' group_id="' . $group_id . '"';
        $shortcode .= ' template="' . $template . '"';
        $shortcode .= ']';
        
        $ads_content = do_shortcode($shortcode);
        
        if ($position === 'before') {
            return $ads_content . $content;
        } elseif ($position === 'after') {
            return $content . $ads_content;
        } else {
            // After paragraph
            $paragraphs = explode('</p>', $content);
            $insert_after = min(2, count($paragraphs) - 1);
            $paragraphs[$insert_after] .= $ads_content;
            return implode('</p>', $paragraphs);
        }
    }
    
    /**
     * Renderizar anúncios via template
     */
    public function render_ads($args = array()) {
        $defaults = array(
            'group_id' => 0,
            'template' => get_option('affiliate_ads_default_template', 'grid-3-colunas'),
            'limit' => 10,
            'orderby' => 'created_at',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $db = Affiliate_Ads_Database::get_instance();
        $ads = $db->get_ads($args);
        
        if (empty($ads)) {
            return '';
        }
        
        $templates = Affiliate_Ads_Templates::get_instance();
        return $templates->render_ads_group($ads, $args['template']);
    }
    
    /**
     * Registrar clique via AJAX
     */
    public function handle_click() {
        // Manipulado pela classe AJAX
    }
}

/**
 * Widget para exibir anúncios
 */
class Affiliate_Ads_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'affiliate_ads_widget',
            __('Anúncios Afiliados', 'anuncios-afiliados'),
            array('description' => __('Exibe anúncios de afiliados', 'anuncios-afiliados'))
        );
    }
    
    public function widget($args, $instance) {
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        $shortcode = '[affiliate_ads';
        if (!empty($instance['group_id'])) $shortcode .= ' group="' . $instance['group_id'] . '"';
        if (!empty($instance['template'])) $shortcode .= ' template="' . $instance['template'] . '"';
        if (!empty($instance['limit'])) $shortcode .= ' limit="' . $instance['limit'] . '"';
        $shortcode .= ']';
        
        echo do_shortcode($shortcode);
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : '';
        $group_id = !empty($instance['group_id']) ? $instance['group_id'] : 0;
        $template = !empty($instance['template']) ? $instance['template'] : 'grid-3-colunas';
        $limit = !empty($instance['limit']) ? $instance['limit'] : 5;
        
        $db = Affiliate_Ads_Database::get_instance();
        $templates = Affiliate_Ads_Templates::get_instance();
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('Título:', 'anuncios-afiliados'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>"
                   name="<?php echo $this->get_field_name('title'); ?>" type="text"
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('group_id'); ?>"><?php _e('ID do Grupo (opcional):', 'anuncios-afiliados'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('group_id'); ?>"
                   name="<?php echo $this->get_field_name('group_id'); ?>" type="number"
                   value="<?php echo esc_attr($group_id); ?>">
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('template'); ?>"><?php _e('Template:', 'anuncios-afiliados'); ?></label>
            <select class="widefat" id="<?php echo $this->get_field_id('template'); ?>"
                    name="<?php echo $this->get_field_name('template'); ?>">
                <?php foreach ($templates->get_templates() as $id => $template_info): ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($template, $id); ?>>
                        <?php echo esc_html($template_info['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('limit'); ?>"><?php _e('Número de anúncios:', 'anuncios-afiliados'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('limit'); ?>"
                   name="<?php echo $this->get_field_name('limit'); ?>" type="number" min="1" max="20"
                   value="<?php echo esc_attr($limit); ?>">
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = !empty($new_instance['title']) ? sanitize_text_field($new_instance['title']) : '';
        $instance['group_id'] = !empty($new_instance['group_id']) ? intval($new_instance['group_id']) : 0;
        $instance['template'] = !empty($new_instance['template']) ? sanitize_text_field($new_instance['template']) : 'grid-3-colunas';
        $instance['limit'] = !empty($new_instance['limit']) ? intval($new_instance['limit']) : 5;
        
        return $instance;
    }
}