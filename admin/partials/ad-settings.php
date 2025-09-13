<?php
// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

$default_template = get_option('affiliate_ads_default_template', 'grid-3-colunas');
$button_text = get_option('affiliate_ads_button_text', 'Saiba mais');
$sponsored_text = get_option('affiliate_ads_sponsored_text', 'Conteúdo Patrocinado');
$remove_data = get_option('affiliate_ads_remove_data_on_uninstall', false);

// Cores
$button_bg_color = get_option('affiliate_ads_button_bg_color', '');
$button_text_color = get_option('affiliate_ads_button_text_color', '');
$card_bg_color = get_option('affiliate_ads_card_bg_color', '');
$text_color = get_option('affiliate_ads_text_color', '');
$border_color = get_option('affiliate_ads_border_color', '');
?>

<div class="wrap">
    <h1><?php _e('Configurações dos Anúncios', 'anuncios-afiliados'); ?></h1>
    
    <form method="post" action="options.php">
        <?php settings_fields('affiliate_ads_settings'); ?>
        
        <div class="card">
            <div class="card-header">
                <h2><?php _e('Configurações Gerais', 'anuncios-afiliados'); ?></h2>
            </div>
            <div class="card-body">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="default_template"><?php _e('Template Padrão', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <select id="default_template" name="affiliate_ads_default_template" class="regular-text">
                                <?php foreach ($available_templates as $id => $template): ?>
                                    <option value="<?php echo esc_attr($id); ?>" <?php selected($default_template, $id); ?>>
                                        <?php echo esc_html($template['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php _e('Template padrão para exibição dos anúncios.', 'anuncios-afiliados'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="button_text"><?php _e('Texto do Botão Padrão', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="button_text" name="affiliate_ads_button_text" 
                                   value="<?php echo esc_attr($button_text); ?>" class="regular-text">
                            <p class="description"><?php _e('Texto padrão para os botões dos anúncios.', 'anuncios-afiliados'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="sponsored_text"><?php _e('Texto Patrocinado Padrão', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="sponsored_text" name="affiliate_ads_sponsored_text" 
                                   value="<?php echo esc_attr($sponsored_text); ?>" class="regular-text">
                            <p class="description"><?php _e('Texto padrão para a indicação de conteúdo patrocinado.', 'anuncios-afiliados'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="remove_data"><?php _e('Remover Dados', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" id="remove_data" name="affiliate_ads_remove_data_on_uninstall" 
                                       value="1" <?php checked($remove_data, true); ?>>
                                <?php _e('Remover todos os dados ao desinstalar o plugin', 'anuncios-afiliados'); ?>
                            </label>
                            <p class="description"><?php _e('Atenção: Esta ação não pode ser desfeita.', 'anuncios-afiliados'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2><?php _e('Personalização de Cores', 'anuncios-afiliados'); ?></h2>
            </div>
            <div class="card-body">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="button_bg_color"><?php _e('Cor de Fundo do Botão', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="button_bg_color" name="affiliate_ads_button_bg_color" 
                                   value="<?php echo esc_attr($button_bg_color); ?>" class="color-picker">
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="button_text_color"><?php _e('Cor do Texto do Botão', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="button_text_color" name="affiliate_ads_button_text_color" 
                                   value="<?php echo esc_attr($button_text_color); ?>" class="color-picker">
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="card_bg_color"><?php _e('Cor de Fundo do Card', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="card_bg_color" name="affiliate_ads_card_bg_color" 
                                   value="<?php echo esc_attr($card_bg_color); ?>" class="color-picker">
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="text_color"><?php _e('Cor do Texto', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="text_color" name="affiliate_ads_text_color" 
                                   value="<?php echo esc_attr($text_color); ?>" class="color-picker">
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="border_color"><?php _e('Cor da Borda', 'anuncios-afiliados'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="border_color" name="affiliate_ads_border_color" 
                                   value="<?php echo esc_attr($border_color); ?>" class="color-picker">
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <?php submit_button(__('Salvar Configurações', 'anuncios-afiliados')); ?>
    </form>
    
    <div class="card">
        <div class="card-header">
            <h2><?php _e('Preview', 'anuncios-afiliados'); ?></h2>
        </div>
        <div class="card-body">
            <div id="color-preview" class="ad-preview">
                <?php
                $sample_ad = array(
                    'title' => __('Produto de Exemplo', 'anuncios-afiliados'),
                    'description' => __('Esta é uma descrição de exemplo para o produto.', 'anuncios-afiliados'),
                    'image_url' => AFFILIATE_ADS_PLUGIN_URL . 'assets/images/sample-product.jpg',
                    'affiliate_url' => '#',
                    'button_text' => $button_text,
                    'sponsored_text' => $sponsored_text
                );
                
                $templates = Affiliate_Ads_Templates::get_instance();
                echo $templates->render_ad($sample_ad, $default_template);
                ?>
            </div>
        </div>
    </div>
</div>