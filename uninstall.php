<?php
/**
 * Ficheiro de desinstalação do plugin Gerador de Anúncios para Afiliados
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Verificar se é para remover todos os dados
$remove_data = get_option('affiliate_ads_remove_data_on_uninstall');

if ($remove_data !== '1') {
    return;
}

// Limpar opções do plugin
delete_option('affiliate_ads_version');
delete_option('affiliate_ads_default_template');
delete_option('affiliate_ads_button_text');
delete_option('affiliate_ads_sponsored_text');
delete_option('affiliate_ads_remove_data_on_uninstall');

// Limpar todas as opções de configuração
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'affiliate_ads_%'");

// Remover custom post types
$posts = get_posts(array(
    'post_type' => 'affiliate_ad',
    'numberposts' => -1,
    'post_status' => 'any'
));

foreach ($posts as $post) {
    wp_delete_post($post->ID, true);
}

// Remover tabelas customizadas do banco de dados
$tables = array(
    "{$wpdb->prefix}affiliate_ads",
    "{$wpdb->prefix}affiliate_ad_groups",
    "{$wpdb->prefix}affiliate_ad_stats"
);

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS $table");
}

// Limpar agendamentos de cron
wp_clear_scheduled_hook('affiliate_ads_daily_cleanup');
wp_clear_scheduled_hook('affiliate_ads_weekly_report');

// Limpar cache se necessário
if (function_exists('wp_cache_flush')) {
    wp_cache_flush();
}