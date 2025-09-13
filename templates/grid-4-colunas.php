<?php
/**
 * Template: Grid 4 Colunas
 * 
 * @package AnunciosAfiliados
 */

defined('ABSPATH') || exit;

$ad_data = $args['ad_data'];
$css_class = $args['css_class'] ?? '';
?>

<div class="affiliate-ad-card <?php echo esc_attr($css_class); ?>" data-ad-id="<?php echo intval($ad_data['id']); ?>">
    <div class="ad-image">
        <a href="<?php echo esc_url($ad_data['affiliate_url']); ?>" target="_blank" rel="nofollow sponsored">
            <img src="<?php echo esc_url($ad_data['image_url']); ?>" 
                 alt="<?php echo esc_attr($ad_data['title']); ?>"
                 loading="lazy">
        </a>
    </div>
    
    <div class="ad-content">
        <div class="sponsored-text">
            <?php echo esc_html($ad_data['sponsored_text']); ?>
        </div>
        
        <h3 class="ad-title">
            <a href="<?php echo esc_url($ad_data['affiliate_url']); ?>" target="_blank" rel="nofollow sponsored">
                <?php echo esc_html($ad_data['title']); ?>
            </a>
        </h3>
        
        <?php if (!empty($ad_data['description'])): ?>
            <p class="ad-description">
                <?php echo wp_kses_post($ad_data['description']); ?>
            </p>
        <?php endif; ?>
        
        <a href="<?php echo esc_url($ad_data['affiliate_url']); ?>" 
           class="ad-button" 
           target="_blank" 
           rel="nofollow sponsored">
            <?php echo esc_html($ad_data['button_text']); ?>
        </a>
    </div>
</div>