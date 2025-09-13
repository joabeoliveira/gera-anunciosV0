<?php
/**
 * Template de exibição pública dos anúncios
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Exibir anúncios baseado nos parâmetros fornecidos
 * 
 * @param array $args Argumentos para exibição
 * @return string HTML dos anúncios
 */
function affiliate_ads_display($args = array()) {
    $defaults = array(
        'ids' => '',
        'group_id' => 0,
        'group_slug' => '',
        'template' => '',
        'limit' => 10,
        'orderby' => 'created_at',
        'order' => 'DESC',
        'class' => '',
        'css_id' => ''
    );
    
    $args = wp_parse_args($args, $defaults);
    
    // Obter instância do database
    $db = Affiliate_Ads_Database::get_instance();
    
    // Preparar arguments para query
    $query_args = array(
        'limit' => intval($args['limit']),
        'orderby' => sanitize_text_field($args['orderby']),
        'order' => sanitize_text_field($args['order']),
        'status' => 'active'
    );
    
    // Filtrar por IDs específicos
    if (!empty($args['ids'])) {
        $ids = array_map('intval', explode(',', $args['ids']));
        $query_args['include_ids'] = $ids;
    }
    
    // Filtrar por grupo (ID ou slug)
    if (!empty($args['group_slug'])) {
        $group_id = affiliate_ads_get_group_id_by_slug($args['group_slug']);
        if ($group_id) {
            $query_args['group_id'] = $group_id;
        }
    } elseif (!empty($args['group_id'])) {
        $query_args['group_id'] = intval($args['group_id']);
    }
    
    // Obter anúncios
    $ads = $db->get_ads($query_args);
    
    if (empty($ads)) {
        return '<p class="affiliate-ads-no-ads">' . __('Nenhum anúncio encontrado.', 'anuncios-afiliados') . '</p>';
    }
    
    // Registrar exibições
    foreach ($ads as $ad) {
        $db->record_display($ad->id);
    }
    
    // Obter template
    $template = !empty($args['template']) ? $args['template'] : get_option('affiliate_ads_default_template', 'grid-3-colunas');
    
    // Renderizar anúncios
    $templates = Affiliate_Ads_Templates::get_instance();
    return $templates->render_ads_group($ads, $template, array(
        'css_class' => $args['class'],
        'css_id' => $args['css_id']
    ));
}

/**
 * Obter ID do grupo pelo slug
 */
function affiliate_ads_get_group_id_by_slug($slug) {
    global $wpdb;
    $table = $wpdb->prefix . 'affiliate_ad_groups';
    
    return $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table WHERE slug = %s AND status = 'active'",
        sanitize_title($slug)
    ));
}

/**
 * Shortcode principal para exibir anúncios
 */
function affiliate_ads_shortcode($atts) {
    $atts = shortcode_atts(array(
        'ids' => '',
        'group' => '',
        'group_slug' => '',
        'template' => '',
        'columns' => '',
        'limit' => 10,
        'orderby' => 'created_at',
        'order' => 'DESC',
        'class' => '',
        'css_id' => ''
    ), $atts, 'affiliate_ads');
    
    $args = array(
        'ids' => $atts['ids'],
        'group_id' => $atts['group'],
        'group_slug' => $atts['group_slug'],
        'template' => $atts['template'],
        'limit' => intval($atts['limit']),
        'orderby' => $atts['orderby'],
        'order' => $atts['order'],
        'class' => $atts['class'],
        'css_id' => $atts['css_id']
    );
    
    return affiliate_ads_display($args);
}
add_shortcode('affiliate_ads', 'affiliate_ads_shortcode');

/**
 * Shortcode para anúncio individual
 */
function affiliate_ad_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id' => 0,
        'template' => '',
        'class' => '',
        'css_id' => ''
    ), $atts, 'affiliate_ad');
    
    $ad_id = intval($atts['id']);
    if (!$ad_id) {
        return '<p class="affiliate-ads-error">' . __('ID do anúncio não especificado.', 'anuncios-afiliados') . '</p>';
    }
    
    $db = Affiliate_Ads_Database::get_instance();
    $ad = $db->get_ad($ad_id);
    
    if (!$ad) {
        return '<p class="affiliate-ads-error">' . __('Anúncio não encontrado.', 'anuncios-afiliados') . '</p>';
    }
    
    // Registrar exibição
    $db->record_display($ad_id);
    
    $templates = Affiliate_Ads_Templates::get_instance();
    return $templates->render_ad($ad, $atts['template'], array(
        'css_class' => $atts['class'],
        'css_id' => $atts['css_id']
    ));
}
add_shortcode('affiliate_ad', 'affiliate_ad_shortcode');

/**
 * Shortcode para grupo de anúncios
 */
function affiliate_ads_group_shortcode($atts) {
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
        'group_id' => intval($atts['group_id']),
        'group_slug' => $atts['group_slug'],
        'template' => $atts['template'],
        'limit' => intval($atts['limit']),
        'orderby' => $atts['orderby'],
        'order' => $atts['order'],
        'class' => $atts['class'],
        'css_id' => $atts['css_id']
    );
    
    return affiliate_ads_display($args);
}
add_shortcode('affiliate_ads_group', 'affiliate_ads_group_shortcode');

/**
 * Função template para uso em temas
 */
function the_affiliate_ads($args = array()) {
    echo affiliate_ads_display($args);
}

/**
 * Obter anúncios para uso programático
 */
function get_affiliate_ads($args = array()) {
    $defaults = array(
        'ids' => '',
        'group_id' => 0,
        'group_slug' => '',
        'limit' => 10,
        'orderby' => 'created_at',
        'order' => 'DESC',
        'status' => 'active'
    );
    
    $args = wp_parse_args($args, $defaults);
    
    $db = Affiliate_Ads_Database::get_instance();
    
    // Converter slugs para IDs se necessário
    if (!empty($args['group_slug'])) {
        $group_id = affiliate_ads_get_group_id_by_slug($args['group_slug']);
        if ($group_id) {
            $args['group_id'] = $group_id;
        }
    }
    
    $query_args = array(
        'limit' => intval($args['limit']),
        'orderby' => $args['orderby'],
        'order' => $args['order'],
        'status' => $args['status']
    );
    
    if (!empty($args['ids'])) {
        $ids = array_map('intval', explode(',', $args['ids']));
        $query_args['include_ids'] = $ids;
    }
    
    if (!empty($args['group_id'])) {
        $query_args['group_id'] = intval($args['group_id']);
    }
    
    return $db->get_ads($query_args);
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
        
        $shortcode_args = array();
        if (!empty($instance['group_id'])) $shortcode_args[] = 'group="' . $instance['group_id'] . '"';
        if (!empty($instance['template'])) $shortcode_args[] = 'template="' . $instance['template'] . '"';
        if (!empty($instance['limit'])) $shortcode_args[] = 'limit="' . $instance['limit'] . '"';
        
        $shortcode = '[affiliate_ads' . (!empty($shortcode_args) ? ' ' . implode(' ', $shortcode_args) : '') . ']';
        
        echo do_shortcode($shortcode);
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : '';
        $group_id = !empty($instance['group_id']) ? $instance['group_id'] : 0;
        $template = !empty($instance['template']) ? $instance['template'] : 'grid-3-colunas';
        $limit = !empty($instance['limit']) ? $instance['limit'] : 5;
        
        $templates = Affiliate_Ads_Templates::get_instance();
        $available_templates = $templates->get_templates();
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
                <?php foreach ($available_templates as $id => $template_info): ?>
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

/**
 * Registrar widget
 */
function affiliate_ads_register_widget() {
    register_widget('Affiliate_Ads_Widget');
}
add_action('widgets_init', 'affiliate_ads_register_widget');