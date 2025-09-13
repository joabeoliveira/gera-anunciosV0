<?php
// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'ads';
$tabs = array(
    'ads' => __('Todos os Anúncios', 'anuncios-afiliados'),
    'stats' => __('Estatísticas', 'anuncios-afiliados'),
    'help' => __('Ajuda', 'anuncios-afiliados')
);

$db = Affiliate_Ads_Database::get_instance();
$ads = $db->get_ads(array('limit' => 50));
$stats = $this->get_dashboard_stats();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_ad']) && !empty($_POST['ad_id'])) {
    $db = Affiliate_Ads_Database::get_instance();
    $db->delete_ad(intval($_POST['ad_id']));
    wp_redirect(admin_url('admin.php?page=affiliate-ads&msg=delete-success'));
    exit;
}
?>

<div class="wrap affiliate-ads-admin">
    <h1><?php _e('Anúncios Afiliados', 'anuncios-afiliados'); ?></h1>
    
    <nav class="nav-tab-wrapper">
        <?php foreach ($tabs as $tab => $name): ?>
            <a href="?page=affiliate-ads&tab=<?php echo $tab; ?>" 
               class="nav-tab <?php echo $current_tab === $tab ? 'nav-tab-active' : ''; ?>">
                <?php echo $name; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    
    <div class="tab-content">
        <?php if ($current_tab === 'ads'): ?>
            
            <div class="card">
                <div class="card-header">
                    <h2><?php _e('Todos os Anúncios', 'anuncios-afiliados'); ?></h2>
                    <a href="<?php echo admin_url('admin.php?page=affiliate-ads-new'); ?>" class="button button-primary">
                        <?php _e('Adicionar Novo', 'anuncios-afiliados'); ?>
                    </a>
                </div>
                
                <div class="card-body">
                    <?php if (!empty($ads)): ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Imagem', 'anuncios-afiliados'); ?></th>
                                    <th><?php _e('Título', 'anuncios-afiliados'); ?></th>
                                    <th><?php _e('Cliques', 'anuncios-afiliados'); ?></th>
                                    <th><?php _e('Exibições', 'anuncios-afiliados'); ?></th>
                                    <th><?php _e('CTR', 'anuncios-afiliados'); ?></th>
                                    <th><?php _e('Status', 'anuncios-afiliados'); ?></th>
                                    <th><?php _e('Ações', 'anuncios-afiliados'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ads as $ad): ?>
                                    <tr>
                                        <td>
                                            <?php if ($ad->image_url): ?>
                                                <img src="<?php echo esc_url($ad->image_url); ?>" 
                                                     alt="<?php echo esc_attr($ad->title); ?>"
                                                     style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo esc_html($ad->title); ?></strong>
                                            <br>
                                            <small><?php echo esc_html($ad->affiliate_url); ?></small>
                                        </td>
                                        <td><?php echo intval($ad->click_count); ?></td>
                                        <td><?php echo intval($ad->display_count); ?></td>
                                        <td>
                                            <?php
                                            $ctr = $ad->display_count > 0 
                                                ? round(($ad->click_count / $ad->display_count) * 100, 2) 
                                                : 0;
                                            echo $ctr . '%';
                                            ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo esc_attr($ad->status); ?>">
                                                <?php echo $ad->status === 'active' 
                                                    ? __('Ativo', 'anuncios-afiliados') 
                                                    : __('Inativo', 'anuncios-afiliados'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?php echo admin_url('admin.php?page=affiliate-ads-new&id=' . intval($ad->id)); ?>" class="button button-small">
                                                <?php _e('Editar', 'anuncios-afiliados'); ?>
                                            </a>
                                            <form method="post" style="display:inline;" onsubmit="return confirm('Tem certeza que deseja excluir este anúncio?');">
                                                <input type="hidden" name="ad_id" value="<?php echo intval($ad->id); ?>">
                                                <button type="submit" name="delete_ad" class="button button-small button-danger">
                                                    <?php _e('Excluir', 'anuncios-afiliados'); ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-ads">
                            <p><?php _e('Nenhum anúncio encontrado.', 'anuncios-afiliados'); ?></p>
                            <a href="<?php echo admin_url('admin.php?page=affiliate-ads-new'); ?>" class="button button-primary">
                                <?php _e('Criar Primeiro Anúncio', 'anuncios-afiliados'); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php elseif ($current_tab === 'stats'): ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-megaphone"></span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_ads']; ?></h3>
                        <p><?php _e('Total de Anúncios', 'anuncios-afiliados'); ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['active_ads']; ?></h3>
                        <p><?php _e('Anúncios Ativos', 'anuncios-afiliados'); ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_clicks']; ?></h3>
                        <p><?php _e('Total de Cliques', 'anuncios-afiliados'); ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-visibility"></span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_displays']; ?></h3>
                        <p><?php _e('Total de Exibições', 'anuncios-afiliados'); ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-admin-generic"></span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['ctr']; ?>%</h3>
                        <p><?php _e('Taxa de Cliques (CTR)', 'anuncios-afiliados'); ?></p>
                    </div>
                </div>
            </div>
            
        <?php elseif ($current_tab === 'help'): ?>
            
            <div class="card">
                <div class="card-header">
                    <h2><?php _e('Como Usar o Plugin', 'anuncios-afiliados'); ?></h2>
                </div>
                <div class="card-body">
                    <h3><?php _e('Shortcodes Disponíveis', 'anuncios-afiliados'); ?></h3>
                    <ul>
                        <li><code>[affiliate_ads]</code> - <?php _e('Exibe todos os anúncios', 'anuncios-afiliados'); ?></li>
                        <li><code>[affiliate_ad id="1"]</code> - <?php _e('Exibe um anúncio específico', 'anuncios-afiliados'); ?></li>
                        <li><code>[affiliate_ads_group group_id="1"]</code> - <?php _e('Exibe anúncios de um grupo', 'anuncios-afiliados'); ?></li>
                    </ul>
                    
                    <h3><?php _e('Parâmetros do Shortcode', 'anuncios-afiliados'); ?></h3>
                    <ul>
                        <li><strong>template</strong> - grid-2-colunas, grid-3-colunas, grid-4-colunas, carousel, lista</li>
                        <li><strong>limit</strong> - <?php _e('Número máximo de anúncios', 'anuncios-afiliados'); ?></li>
                        <li><strong>orderby</strong> - created_at, title, click_count</li>
                        <li><strong>order</strong> - ASC, DESC</li>
                    </ul>
                </div>
            </div>
            
        <?php endif; ?>
    </div>
</div>