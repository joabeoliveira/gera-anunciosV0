jQuery(document).ready(function($) {
    'use strict';
    
    // Inicializar color picker
    $('.color-picker').wpColorPicker();
    
    // Upload de mídia
    $('.media-library-btn').on('click', function(e) {
        e.preventDefault();
        
        var button = $(this);
        var input = button.prev('input');
        
        var frame = wp.media({
            title: affiliate_ads_admin.i18n.select_image,
            multiple: false,
            library: {
                type: 'image'
            }
        });
        
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            input.val(attachment.url);
        });
        
        frame.open();
    });
    
    // Importação CSV
    $('#csv-upload-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var formData = new FormData(this);
        var results = $('#import-results');
        
        results.hide().removeClass('success error').html('');
        
        $.ajax({
            url: affiliate_ads_admin.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                form.find('button').prop('disabled', true).text(affiliate_ads_admin.i18n.importing);
            },
            success: function(response) {
                if (response.success) {
                    results.addClass('success').html(
                        '<p><strong>' + response.data.message + '</strong></p>' +
                        '<p>' + affiliate_ads_admin.i18n.imported + ': ' + response.data.imported + '</p>' +
                        '<p>' + affiliate_ads_admin.i18n.skipped + ': ' + response.data.skipped + '</p>'
                    );
                } else {
                    results.addClass('error').html('<p><strong>' + response.data + '</strong></p>');
                }
            },
            error: function() {
                results.addClass('error').html('<p><strong>' + affiliate_ads_admin.i18n.import_error + '</strong></p>');
            },
            complete: function() {
                form.find('button').prop('disabled', false).text(affiliate_ads_admin.i18n.import_csv);
                results.slideDown();
            }
        });
    });
    
    // Deletar anúncio
    $('.delete-ad').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(affiliate_ads_admin.i18n.delete_confirm)) {
            return;
        }
        
        var button = $(this);
        var adId = button.data('ad-id');
        
        $.ajax({
            url: affiliate_ads_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'affiliate_ads_delete_ad',
                nonce: affiliate_ads_admin.nonce,
                ad_id: adId
            },
            beforeSend: function() {
                button.prop('disabled', true).text(affiliate_ads_admin.i18n.deleting);
            },
            success: function(response) {
                if (response.success) {
                    button.closest('tr').fadeOut(function() {
                        $(this).remove();
                    });
                } else {
                    alert(response.data);
                    button.prop('disabled', false).text(affiliate_ads_admin.i18n.delete);
                }
            },
            error: function() {
                alert(affiliate_ads_admin.i18n.delete_error);
                button.prop('disabled', false).text(affiliate_ads_admin.i18n.delete);
            }
        });
    });
    
    // Preview de template
    $('.preview-template').on('click', function() {
        var templateId = $(this).data('template-id');
        
        $.ajax({
            url: affiliate_ads_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'affiliate_ads_preview_template',
                nonce: affiliate_ads_admin.nonce,
                template_id: templateId
            },
            beforeSend: function() {
                $('#template-preview-content').html('<div class="loading">' + affiliate_ads_admin.i18n.loading + '</div>');
                $('#template-preview-modal').show();
            },
            success: function(response) {
                if (response.success) {
                    $('#template-preview-content').html(response.data.preview);
                } else {
                    $('#template-preview-content').html('<p class="error">' + response.data + '</p>');
                }
            },
            error: function() {
                $('#template-preview-content').html('<p class="error">' + affiliate_ads_admin.i18n.preview_error + '</p>');
            }
        });
    });
    
    // Fechar modal
    $('.modal-close').on('click', function() {
        $('#template-preview-modal').hide();
    });
    
    // Atualizar preview ao mudar cores
    $('.color-picker').on('change', function() {
        updateColorPreview();
    });
    
    function updateColorPreview() {
        var data = {
            action: 'affiliate_ads_save_settings',
            nonce: affiliate_ads_admin.nonce,
            settings: {
                button_bg_color: $('#button_bg_color').val(),
                button_text_color: $('#button_text_color').val(),
                card_bg_color: $('#card_bg_color').val(),
                text_color: $('#text_color').val(),
                border_color: $('#border_color').val()
            }
        };
        
        $.post(affiliate_ads_admin.ajax_url, data, function(response) {
            if (response.success) {
                // Recarregar o preview
                $('#color-preview').load(location.href + ' #color-preview > *');
            }
        });
    }
    
    // Tooltips
    $('[title]').tooltip({
        position: {
            my: "center bottom-8",
            at: "center top",
            using: function(position, feedback) {
                $(this).css(position);
                $("<div>")
                    .addClass("arrow")
                    .addClass(feedback.vertical)
                    .addClass(feedback.horizontal)
                    .appendTo(this);
            }
        }
    });
});