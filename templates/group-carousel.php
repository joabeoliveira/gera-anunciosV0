<?php
/**
 * Template de Grupo: Carousel
 * 
 * @package AnunciosAfiliados
 */

defined('ABSPATH') || exit;

$ads = $args['ads'];
$css_class = $args['css_class'] ?? '';
$css_id = $args['css_id'] ?? '';
?>

<div class="affiliate-ads-container affiliate-ads-carousel" id="<?php echo esc_attr($css_id); ?>">
    <div class="affiliate-ads-grid <?php echo esc_attr($css_class); ?>">
        <?php foreach ($ads as $ad): ?>
            <?php
            $template = Affiliate_Ads_Templates::get_instance();
            echo $template->render_ad($ad, 'carousel');
            ?>
        <?php endforeach; ?>
    </div>
    
    <div class="carousel-nav">
        <button type="button" data-direction="prev"><?php _e('Anterior', 'anuncios-afiliados'); ?></button>
        <button type="button" data-direction="next"><?php _e('Próximo', 'anuncios-afiliados'); ?></button>
    </div>
</div>