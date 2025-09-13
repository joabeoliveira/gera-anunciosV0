jQuery(document).ready(function($) {
    'use strict';
    
    // Registrar cliques nos anúncios
    $('.affiliate-ad-card a[href*="//"]').on('click', function(e) {
        var link = $(this);
        var adId = link.closest('.affiliate-ad-card').data('ad-id');
        
        if (adId) {
            // Registrar clique via AJAX (não bloqueia o redirecionamento)
            navigator.sendBeacon(affiliate_ads_public.ajax_url, new URLSearchParams({
                action: 'affiliate_ads_record_click',
                nonce: affiliate_ads_public.nonce,
                ad_id: adId
            }));
        }
    });
    
    // Carousel navigation
    $('.carousel-nav button').on('click', function() {
        var carousel = $(this).closest('.affiliate-ads-carousel').find('.affiliate-ads-grid');
        var direction = $(this).data('direction');
        var scrollAmount = 300;
        
        if (direction === 'prev') {
            carousel.animate({ scrollLeft: '-=' + scrollAmount }, 300);
        } else {
            carousel.animate({ scrollLeft: '+=' + scrollAmount }, 300);
        }
    });
    
    // Lazy loading para imagens
    if ('IntersectionObserver' in window) {
        const lazyImages = document.querySelectorAll('.affiliate-ad-card img[loading="lazy"]');
        
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src || img.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(img => {
            if (img.complete) return;
            img.dataset.src = img.src;
            img.src = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';
            imageObserver.observe(img);
        });
    }
    
    // Tooltips para informações
    $('.affiliate-ad-card').hover(
        function() {
            $(this).css('z-index', '10');
        },
        function() {
            $(this).css('z-index', '1');
        }
    );
    
    // Keyboard navigation para carousel
    $('.affiliate-ads-carousel').on('keydown', function(e) {
        if (e.key === 'ArrowLeft') {
            $(this).find('[data-direction="prev"]').click();
        } else if (e.key === 'ArrowRight') {
            $(this).find('[data-direction="next"]').click();
        }
    });
});