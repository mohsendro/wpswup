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
					$(this).wc_variation_form();
				});
			}

			if ($.fn && typeof $.fn.wc_product_gallery === 'function') {
				$('.woocommerce-product-gallery').each(function () {
					$(this).wc_product_gallery();
				});
			}

			if (window.wc_cart_fragments_params &&
				document.querySelector('.widget_shopping_cart_content, .woocommerce-mini-cart')) {
				$(document.body).trigger('wc_fragment_refresh');
			}
		}

		dispatchReady();
	};

	document.addEventListener('wpswup:page-ready', () => {
		if (initialPageReady) {
			initialPageReady = false;
			return;
		}
		refresh();
	});

	window.WPSwupWooCommerce = Object.freeze({ refresh });
})();
