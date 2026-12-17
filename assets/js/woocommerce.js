(() => {
	'use strict';

	if (window.WPSwupWooCommerce) return;

	let initialPageReady = true;

	const dispatchReady = () => {
		document.dispatchEvent(new CustomEvent('wpswup:woocommerce-ready', {
			detail: { url: window.location.href },
		}));
	};

	const refresh = () => {
		const $ = window.jQuery;
		if ($) {
			if ($.fn && typeof $.fn.wc_variation_form === 'function') {
				$('.variations_form').each(function () {
					if (this.dataset.wpswupVariationInitialized === 'true') return;
					try {
						$(this).wc_variation_form();
						this.dataset.wpswupVariationInitialized = 'true';
					} catch (error) {
						console.warn('[WP Swup] Could not initialize a WooCommerce variation form:', error);
					}
				});
			}

			if ($.fn && typeof $.fn.wc_product_gallery === 'function') {
				$('.woocommerce-product-gallery').each(function () {
					if (this.dataset.wpswupGalleryInitialized === 'true') return;
					try {
						$(this).wc_product_gallery();
						this.dataset.wpswupGalleryInitialized = 'true';
					} catch (error) {
						console.warn('[WP Swup] Could not initialize a WooCommerce product gallery:', error);
					}
				});
			}

			if (window.wc_cart_fragments_params &&
				document.querySelector('.widget_shopping_cart_content, .woocommerce-mini-cart')) {
				$(document.body).trigger('wc_fragment_refresh');
			}
		}

		dispatchReady();
	};

	document.addEventListener('wpswup:page-ready', (event) => {
		if (initialPageReady && !(event.detail && event.detail.visit)) {
			initialPageReady = false;
			return;
		}
		initialPageReady = false;
		refresh();
	});

	window.WPSwupWooCommerce = Object.freeze({ refresh });
})();
