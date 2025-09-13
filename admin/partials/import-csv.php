<?php
// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

$csv_processor = Affiliate_Ads_CSV_Processor::get_instance();
?>

<div class="wrap">
    <h1><?php _e('Importar Anúncios via CSV', 'anuncios-afiliados'); ?></h1>
    
    <div class="card">
        <div class="card-header">
            <h2><?php _e('Passo 1: Baixar Template', 'anuncios-afiliados'); ?></h2>
        </div>
        <div class="card-body">
            <p><?php _e('Use nosso template pré-formatado para garantir que os dados sejam importados corretamente.', 'anuncios-afiliados'); ?></p>
            <a href="<?php echo admin_url('admin-ajax.php?action=affiliate_ads_download_template'); ?>" 
               class="button button-primary">
                <?php _e('Baixar Template CSV', 'anuncios-afiliados'); ?>
            </a>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><?php _e('Passo 2: Fazer Upload do CSV', 'anuncios-afiliados'); ?></h2>
        </div>
        <div class="card-body">
            <form id="csv-upload-form" enctype="multipart/form-data">
                <?php wp_nonce_field('affiliate_ads_admin_nonce', 'nonce'); ?>
                
                <div class="form-group">
                    <label for="csv_file"><?php _e('Selecionar arquivo CSV', 'anuncios-afiliados'); ?></label>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                    <small><?php _e('Tamanho máximo: 2MB. Apenas arquivos CSV.', 'anuncios-afiliados'); ?></small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <?php _e('Importar CSV', 'anuncios-afiliados'); ?>
                    </button>
                </div>
            </form>
            
            <div id="import-results" style="display: none; margin-top: 20px; padding: 15px; border-radius: 4px;"></div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><?php _e('Formato do CSV', 'anuncios-afiliados'); ?></h2>
        </div>
        <div class="card-body">
            <p><strong><?php _e('Campos obrigatórios:', 'anuncios-afiliados'); ?></strong> title, image_url, affiliate_url</p>
            <p><strong><?php _e('Campos opcionais:', 'anuncios-afiliados'); ?></strong> description, video_url, button_text, sponsored_text, group_id, template</p>
            
            <pre class="csv-format-example">
title,description,image_url,video_url,affiliate_url,button_text,sponsored_text,group_id,template
Produto Exemplo,Descrição do produto,https://exemplo.com/imagem.jpg,,https://afiliado.com/link,Saiba mais,Conteúdo Patrocinado,1,grid-3-colunas
            </pre>
        </div>
    </div>
</div>