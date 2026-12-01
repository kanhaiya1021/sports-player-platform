( function () {
	'use strict';

	document.querySelectorAll( 'form[data-spp-checkout]' ).forEach( ( form ) => {
		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			const button = form.querySelector( 'button[type="submit"]' );
			if ( button.disabled ) {
				return;
			}

			const feedback = form.querySelector( '[data-spp-checkout-feedback]' );
			const label = button.textContent;
			button.disabled = true;
			button.textContent = form.dataset.busy;
			feedback.hidden = true;
			let navigating = false;

			try {
				const response = await fetch( form.getAttribute( 'action' ), {
					method: 'POST',
					credentials: 'same-origin',
					body: new FormData( form ),
				} );
				const result = await response.json();
				if ( response.ok && result.success && result.data?.checkout_url ) {
					window.location.assign( result.data.checkout_url );
					navigating = true;
					return;
				}
				feedback.textContent = result.data?.message || form.dataset.error;
			} catch {
				feedback.textContent = form.dataset.error;
			} finally {
				if ( ! navigating ) {
					button.disabled = false;
					button.textContent = label;
					feedback.hidden = false;
					feedback.focus();
				}
			}
		} );
	} );
} )();
