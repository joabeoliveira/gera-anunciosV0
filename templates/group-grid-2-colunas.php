<?php
/**
 * Template de Grupo: Grid 2 Colunas
 * 
 * @package AnunciosAfiliados
 */

defined('ABSPATH') || exit;

$ads = $args['ads'];
$css_class = $args['css_class'] ?? '';
$css_id = $args['css_id'] ?? '';
?>

<div class="affiliate-ads-container" id="<?php echo esc_attr($css_id); ?>">
    <div class="affiliate-ads-grid cols-2 <?php echo esc_attr($css_class); ?>">
        <?php foreach ($ads as $ad): ?>
            <?php
            // Renderizar cada anúncio individual
            $template = Affiliate_Ads_Templates::get_instance();
            echo $template->render_ad($ad, 'grid-2-colunas');
            ?>
        <?php endforeach; ?>
    </div>
</div>