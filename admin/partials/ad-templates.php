<?php
// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

$templates = Affiliate_Ads_Templates::get_instance();
$available_templates = $templates->get_templates();
$current_template = isset($_GET['template']) ? sanitize_text_field($_GET['template']) : 'grid-3-colunas';
?>

<div class="wrap">
    <h1><?php _e('Templates de Anúncios', 'anuncios-afiliados'); ?></h1>
    
    <div class="card">
        <div class="card-header">
            <h2><?php _e('Selecionar Template', 'anuncios-afiliados'); ?></h2>
        </div>
        <div class="card-body">
            <div class="templates-grid">
                <?php foreach ($available_templates as $id => $template): ?>
                    <div class="template-card <?php echo $current_template === $id ? 'active' : ''; ?>">
                        <div class="template-preview">
                            <?php
                            $sample_ad = array(
                                'title' => __('Produto de Exemplo', 'anuncios-afiliados'),
                                'description' => __('Descrição curta do produto para demonstração do template.', 'anuncios-afiliados'),
                                'image_url' => AFFILIATE_ADS_PLUGIN_URL . 'assets/images/sample-product.jpg',
                                'affiliate_url' => '#',
                                'button_text' => __('Saiba mais', 'anuncios-afiliados'),
                                'sponsored_text' => __('Conteúdo Patrocinado', 'anuncios-afiliados')
                            );
                            
                            echo $templates->render_ad($sample_ad, $id);
                            ?>
                        </div>
                        
                        <div class="template-info">
                            <h3><?php echo esc_html($template['name']); ?></h3>
                            <p><?php echo esc_html($template['description']); ?></p>
                            
                            <div class="template-features">
                                <span class="feature-badge">
                                    <?php printf(__('%d colunas', 'anuncios-afiliados'), $template['columns']); ?>
                                </span>
                                
                                <?php if (in_array('image', $template['supports'])): ?>
                                    <span class="feature-badge"><?php _e('Imagem', 'anuncios-afiliados'); ?></span>
                                <?php endif; ?>
                                
                                <?php if (in_array('description', $template['supports'])): ?>
                                    <span class="feature-badge"><?php _e('Descrição', 'anuncios-afiliados'); ?></span>
                                <?php endif; ?>
                                
                                <?php if (in_array('video', $template['supports'])): ?>
                                    <span class="feature-badge"><?php _e('Vídeo', 'anuncios-afiliados'); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="template-actions">
                                <a href="<?php echo admin_url('admin.php?page=affiliate-ads-templates&template=' . $id); ?>" 
                                   class="button <?php echo $current_template === $id ? 'button-primary' : 'button-secondary'; ?>">
                                    <?php echo $current_template === $id ? __('Selecionado', 'anuncios-afiliados') : __('Selecionar', 'anuncios-afiliados'); ?>
                                </a>
                                
                                <button type="button" class="button preview-template" data-template-id="<?php echo esc_attr($id); ?>">
                                    <?php _e('Preview', 'anuncios-afiliados'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><?php _e('Template Personalizado', 'anuncios-afiliados'); ?></h2>
        </div>
        <div class="card-body">
            <p><?php _e('Para criar um template personalizado, adicione arquivos PHP na pasta do seu tema:', 'anuncios-afiliados'); ?></p>
            
            <code><?php echo get_stylesheet_directory() . '/anuncios-afiliados/'; ?></code>
            
            <h3><?php _e('Estrutura do Arquivo de Template', 'anuncios-afiliados'); ?></h3>
            <pre class="code-example">
&lt;?php
// Template: Meu Template Personalizado
// Arquivo: meutemplate.php

defined('ABSPATH') || exit;

$ad_data = $args['ad_data'];
$css_class = $args['css_class'] ?? '';
?&gt;

&lt;div class="affiliate-ad-card <?php echo esc_attr($css_class); ?>"&gt;
    &lt;div class="ad-image"&gt;
        &lt;a href="<?php echo esc_url($ad_data['affiliate_url']); ?>" target="_blank" rel="nofollow"&gt;
            &lt;img src="<?php echo esc_url($ad_data['image_url']); ?>" 
                 alt="<?php echo esc_attr($ad_data['title']); ?>"&gt;
        &lt;/a&gt;
    &lt;/div&gt;
    
    &lt;div class="ad-content"&gt;
        &lt;div class="sponsored-text"&gt;
            <?php echo esc_html($ad_data['sponsored_text']); ?>
        &lt;/div&gt;
        
        &lt;h3 class="ad-title"&gt;
            &lt;a href="<?php echo esc_url($ad_data['affiliate_url']); ?>" target="_blank" rel="nofollow"&gt;
                <?php echo esc_html($ad_data['title']); ?>
            &lt;/a&gt;
        &lt;/h3&gt;
        
        <?php if (!empty($ad_data['description'])): ?>
            &lt;p class="ad-description"&gt;
                <?php echo wp_kses_post($ad_data['description']); ?>
            &lt;/p&gt;
        <?php endif; ?>
        
        &lt;a href="<?php echo esc_url($ad_data['affiliate_url']); ?>" 
           class="ad-button" 
           target="_blank" 
           rel="nofollow"&gt;
            <?php echo esc_html($ad_data['button_text']); ?>
        &lt;/a&gt;
    &lt;/div&gt;
&lt;/div&gt;
            </pre>
        </div>
    </div>
</div>

<!-- Modal de Preview -->
<div id="template-preview-modal" class="affiliate-ads-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><?php _e('Preview do Template', 'anuncios-afiliados'); ?></h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div id="template-preview-content"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-primary modal-close">
                <?php _e('Fechar', 'anuncios-afiliados'); ?>
            </button>
        </div>
    </div>
</div>