<?php
// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

// Processar formulário se enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Affiliate_Ads_Database::get_instance();

    $data = array(
        'title'         => sanitize_text_field($_POST['title']),
        'description'   => sanitize_textarea_field($_POST['description']),
        'image_url'     => esc_url_raw(substr($_POST['image_url'], 0, 500)),
        'video_url'     => esc_url_raw(substr($_POST['video_url'], 0, 500)),
        'affiliate_url' => esc_url_raw(substr($_POST['affiliate_url'], 0, 500)),
        'button_text'   => sanitize_text_field($_POST['button_text']),
        'sponsored_text'=> sanitize_text_field($_POST['sponsored_text']),
        'template'      => sanitize_text_field($_POST['template']),
        'group_id'      => intval($_POST['group_id']),
        'status'        => sanitize_text_field($_POST['status']) // <-- Adicione esta linha!
    );

    if (!empty($_POST['ad_id'])) {
        // Editar anúncio existente
        $db->update_ad(intval($_POST['ad_id']), $data);
    } else {
        // Criar novo anúncio
        $db->insert_ad($data);
    }
}

$templates = Affiliate_Ads_Templates::get_instance();
$available_templates = $templates->get_templates();

// Processamento PHP aqui
$db = Affiliate_Ads_Database::get_instance();
$ad = null;
if (isset($_GET['id']) && intval($_GET['id']) > 0) {
    $ad_id = intval($_GET['id']);
    $ad = $db->get_ad($ad_id);
}
?>

<div class="wrap">
    <h1><?php _e('Adicionar Novo Anúncio', 'anuncios-afiliados'); ?></h1>
    
    <form method="post" class="affiliate-ad-form">
        <?php wp_nonce_field('affiliate_ads_new_ad'); ?>
        <input type="hidden" name="ad_id" value="<?php echo esc_attr($ad ? $ad->id : ''); ?>">
        
        <div class="card">
            <div class="card-header">
                <h2><?php _e('Informações do Produto', 'anuncios-afiliados'); ?></h2>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="title"><?php _e('Título do Produto *', 'anuncios-afiliados'); ?></label>
                    <input type="text" id="title" name="title" value="<?php echo esc_attr($ad ? $ad->title : ''); ?>" required class="widefat">
                </div>
                
                <div class="form-group">
                    <label for="description"><?php _e('Descrição', 'anuncios-afiliados'); ?></label>
                    <textarea id="description" name="description" rows="3" class="widefat"><?php echo esc_html($ad ? $ad->description : ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="image_url"><?php _e('URL da Imagem *', 'anuncios-afiliados'); ?></label>
                        <input type="url" id="image_url" name="image_url" value="<?php echo esc_attr($ad ? $ad->image_url : ''); ?>" required class="widefat">
                        <button type="button" class="button button-small media-library-btn">
                            <?php _e('Selecionar da Biblioteca', 'anuncios-afiliados'); ?>
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label for="video_url"><?php _e('URL do Vídeo (opcional)', 'anuncios-afiliados'); ?></label>
                        <input type="url" id="video_url" name="video_url" value="<?php echo esc_attr($ad ? $ad->video_url : ''); ?>" class="widefat">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="affiliate_url"><?php _e('Link de Afiliado *', 'anuncios-afiliados'); ?></label>
                    <input type="url" id="affiliate_url" name="affiliate_url" value="<?php echo esc_attr($ad ? $ad->affiliate_url : ''); ?>" required class="widefat">
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2><?php _e('Configurações de Exibição', 'anuncios-afiliados'); ?></h2>
            </div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="button_text"><?php _e('Texto do Botão', 'anuncios-afiliados'); ?></label>
                        <input type="text" id="button_text" name="button_text" value="<?php echo esc_attr($ad ? $ad->button_text : 'Saiba mais'); ?>" class="widefat">
                    </div>
                    
                    <div class="form-group">
                        <label for="sponsored_text"><?php _e('Texto Patrocinado', 'anuncios-afiliados'); ?></label>
                        <input type="text" id="sponsored_text" name="sponsored_text" value="<?php echo esc_attr($ad ? $ad->sponsored_text : 'Conteúdo Patrocinado'); ?>" class="widefat">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="template"><?php _e('Template de Exibição', 'anuncios-afiliados'); ?></label>
                    <select id="template" name="template" class="widefat">
                        <?php foreach ($available_templates as $id => $template): ?>
                            <option value="<?php echo esc_attr($id); ?>" <?php selected($ad ? $ad->template : '', $id); ?>><?php echo esc_html($template['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="group_id"><?php _e('Grupo (opcional)', 'anuncios-afiliados'); ?></label>
                    <input type="number" id="group_id" name="group_id" value="<?php echo esc_attr($ad ? $ad->group_id : 0); ?>" class="widefat">
                    <small><?php _e('ID do grupo para organizar anúncios', 'anuncios-afiliados'); ?></small>
                </div>
                
                <div class="form-group">
                    <label for="status"><?php _e('Status', 'anuncios-afiliados'); ?></label>
                    <select id="status" name="status" class="widefat" required>
                        <option value="active" <?php selected($ad && $ad->status === 'active'); ?>><?php _e('Ativo', 'anuncios-afiliados'); ?></option>
                        <option value="inactive" <?php selected($ad && $ad->status === 'inactive'); ?>><?php _e('Inativo', 'anuncios-afiliados'); ?></option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" name="submit_new_ad" class="button button-primary button-large">
                <?php echo $ad ? __('Salvar alterações', 'anuncios-afiliados') : __('Criar Anúncio', 'anuncios-afiliados'); ?>
            </button>
            <a href="<?php echo admin_url('admin.php?page=affiliate-ads'); ?>" class="button button-large">
                <?php _e('Cancelar', 'anuncios-afiliados'); ?>
            </a>
        </div>
    </form>
</div>