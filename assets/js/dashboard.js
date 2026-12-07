/* global sppDashboard */
( function () {
	'use strict';

	document.querySelectorAll( '.spp-dashboard-nav' ).forEach( ( nav ) => {
		const toggle = nav.querySelector( '.spp-dashboard-nav-arrow' );
		const list = nav.querySelector( '.spp-dashboard-nav-list' );
		if ( ! toggle || ! list ) {
			return;
		}

		const close = () => {
			toggle.setAttribute( 'aria-expanded', 'false' );
			toggle.setAttribute( 'aria-label', 'Open dashboard menu' );
			nav.classList.remove( 'is-open' );
		};

		toggle.addEventListener( 'click', () => {
			const open = toggle.getAttribute( 'aria-expanded' ) !== 'true';
			toggle.setAttribute( 'aria-expanded', String( open ) );
			toggle.setAttribute( 'aria-label', open ? 'Close dashboard menu' : 'Open dashboard menu' );
			nav.classList.toggle( 'is-open', open );
		} );

		nav.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' ) {
				close();
				toggle.focus();
			}
		} );

		list.querySelectorAll( 'a[href]' ).forEach( ( link ) => {
			link.addEventListener( 'click', close );
		} );
	} );

	const config = window.sppDashboard;
	if ( ! config ) {
		return;
	}

	function showFeedback( feedback, message, success ) {
		feedback.textContent = message;
		feedback.classList.toggle( 'spp-notice-success', success );
		feedback.classList.toggle( 'spp-notice-error', ! success );
		feedback.hidden = false;
		feedback.focus();
	}

	function setupTabs( form ) {
		const tabList = form.querySelector( '[data-spp-tabs]' );
		const tabs = Array.from( tabList.querySelectorAll( '[data-spp-tab]' ) );
		const panels = Array.from( form.querySelectorAll( '[data-spp-panel]' ) );
		const previous = form.querySelector( '[data-spp-step="-1"]' );
		const next = form.querySelector( '[data-spp-step="1"]' );
		let current = 0;

		function activate( index, focus = false ) {
			current = index;
			tabs.forEach( ( tab, position ) => {
				const selected = position === index;
				tab.classList.toggle( 'is-active', selected );
				tab.setAttribute( 'aria-selected', String( selected ) );
				tab.tabIndex = selected ? 0 : -1;
				panels[ position ].hidden = ! selected;
			} );
			previous.hidden = index === 0;
			next.hidden = index === tabs.length - 1;
			if ( focus ) {
				tabs[ index ].focus();
			}
		}

		tabList.setAttribute( 'role', 'tablist' );
		tabs.forEach( ( tab, index ) => {
			tab.setAttribute( 'role', 'tab' );
			panels[ index ].setAttribute( 'role', 'tabpanel' );
			panels[ index ].setAttribute( 'aria-labelledby', tab.id );
			panels[ index ].tabIndex = 0;
			tab.addEventListener( 'click', () => activate( index ) );
		} );
		tabList.addEventListener( 'keydown', ( event ) => {
			const targets = {
				ArrowLeft: ( current + tabs.length - 1 ) % tabs.length,
				ArrowRight: ( current + 1 ) % tabs.length,
				Home: 0,
				End: tabs.length - 1,
			};
			if ( Object.hasOwn( targets, event.key ) ) {
				event.preventDefault();
				activate( targets[ event.key ], true );
			}
		} );
		previous.addEventListener( 'click', () => activate( current - 1, true ) );
		next.addEventListener( 'click', () => activate( current + 1, true ) );
		form.addEventListener( 'invalid', ( event ) => {
			const panel = event.target.closest( '[data-spp-panel]' );
			if ( panel?.hidden ) {
				activate( panels.indexOf( panel ) );
			}
		}, true );
		activate( 0 );
		tabList.hidden = false;

		return ( names ) => {
			for ( const name of names ) {
				const field = form.elements.namedItem( name );
				const panel = field?.closest( '[data-spp-panel]' );
				if ( panel ) {
					activate( panels.indexOf( panel ) );
					field.setAttribute( 'aria-invalid', 'true' );
					field.focus();
					break;
				}
			}
		};
	}

	function updateProfile( form, data ) {
		const dashboard = form.closest( '.spp-dashboard-wrap' );
		dashboard.querySelector( 'progress' ).value = data.completion;
		dashboard.querySelector( '[data-spp-completion-label]' ).textContent = data.completion + '%';
		dashboard.querySelector( '[data-spp-profile-status]' ).textContent = data.status_label;
		form.elements.spp_revision.value = data.revision;
		form.elements.avatar_url.value = data.avatar_url;
		form.elements.spp_gallery_urls.value = '';
		form.elements.spp_remove_photo.checked = false;
		form.querySelectorAll( 'input[type="file"]' ).forEach( ( field ) => {
			field.value = '';
		} );

		const photo = form.querySelector( '[data-spp-photo]' );
		if ( data.photo_url ) {
			photo.src = data.photo_url;
		} else {
			photo.removeAttribute( 'src' );
		}
		form.querySelector( '[data-spp-current-photo]' ).hidden = ! data.photo_url;
		// Markup comes from the server's escaped profile-media template.
		form.querySelector( '[data-spp-profile-media]' ).innerHTML = data.media_html;
	}

	function registerForm( form ) {
		const isProfile = form.hasAttribute( 'data-spp-profile' );
		const revealField = isProfile ? setupTabs( form ) : null;
		const shortlist = form.closest( '[data-spp-shortlist]' );
		const feedback = ( shortlist || form ).querySelector( '[data-spp-feedback]' );

		form.addEventListener( 'input', ( event ) => event.target.removeAttribute( 'aria-invalid' ) );
		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			if ( form.getAttribute( 'aria-busy' ) === 'true' ) {
				return;
			}
			if ( form.dataset.sppConfirm && ! window.confirm( form.dataset.sppConfirm ) ) {
				return;
			}

			const button = event.submitter || form.querySelector( '[type="submit"]' );
			const label = button.textContent;
			const body = new FormData( form );
			if ( button.name ) {
				body.set( button.name, button.value );
			}
			form.setAttribute( 'aria-busy', 'true' );
			button.disabled = true;
			button.textContent = config.i18n.saving;

			try {
				const response = await fetch( form.getAttribute( 'action' ), { method: 'POST', credentials: 'same-origin', body } );
				const result = await response.json();
				const success = response.ok && result?.success === true;
				const data = result?.data;
				showFeedback( feedback, data?.message || config.i18n.error, success );
				if ( ! success ) {
					revealField?.( data?.fields || [] );
					return;
				}
				if ( isProfile ) {
					updateProfile( form, data );
				}
				if ( shortlist ) {
					form.closest( 'tr' ).remove();
					const table = shortlist.querySelector( '[data-spp-shortlist-table]' );
					if ( ! table.querySelector( 'tbody tr' ) ) {
						table.hidden = true;
						shortlist.querySelector( '[data-spp-empty]' ).hidden = false;
					}
				}
				if ( form.hasAttribute( 'data-spp-reload' ) ) {
					window.location.reload();
				}
			} catch {
				showFeedback( feedback, config.i18n.error, false );
			} finally {
				form.removeAttribute( 'aria-busy' );
				button.disabled = false;
				button.textContent = label;
			}
		} );
	}

	document.querySelectorAll( 'form[data-spp-action]' ).forEach( registerForm );
} )();
