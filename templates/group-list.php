<?php
/**
 * Template de Grupo: Lista
 * 
 * @package AnunciosAfiliados
 */

defined('ABSPATH') || exit;

$ads = $args['ads'];
$css_class = $args['css_class'] ?? '';
$css_id = $args['css_id'] ?? '';
?>

<div class="affiliate-ads-container affiliate-ads-list" id="<?php echo esc_attr($css_id); ?>">
    <?php foreach ($ads as $ad): ?>
        <?php
        $template = Affiliate_Ads_Templates::get_instance();
        echo $template->render_ad($ad, 'list');
        ?>
    <?php endforeach; ?>
</div>