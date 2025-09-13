<?php
/**
 * Template de Grupo: Grid 3 Colunas
 * 
 * @package AnunciosAfiliados
 */

defined('ABSPATH') || exit;

$ads = $args['ads'];
$css_class = $args['css_class'] ?? '';
$css_id = $args['css_id'] ?? '';
?>

<div class="affiliate-ads-container" id="<?php echo esc_attr($css_id); ?>">
    <div class="affiliate-ads-grid cols-3 <?php echo esc_attr($css_class); ?>">
        <?php foreach ($ads as $ad): ?>
            <?php
            $template = Affiliate_Ads_Templates::get_instance();
            echo $template->render_ad($ad, 'grid-3-colunas');
            ?>
        <?php endforeach; ?>
    </div>
</div>