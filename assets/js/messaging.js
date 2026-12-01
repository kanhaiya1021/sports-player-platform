/* global sppMessaging */
( function () {
	'use strict';

	const config = window.sppMessaging;
	const inbox = document.querySelector( '[data-spp-inbox]' );
	const stream = inbox?.querySelector( '[data-spp-thread]' );
	const notices = Array.from( document.querySelectorAll( '[data-spp-notifications]' ) );
	const older = inbox?.querySelector( '[data-spp-older]' );
	const thread = inbox?.dataset.thread || '0';
	const inboxPage = inbox?.dataset.page || '1';
	let readThrough = 0;
	let marking = false;
	let refreshInFlight = null;
	let inboxVersion = '';
	let noticesVersion = '';
	let relay = null;
	let stopped = false;

	if ( ! config ) {
		return;
	}

	function node( tag, text, className = '' ) {
		const element = document.createElement( tag );
		element.textContent = text;
		element.className = className;
		return element;
	}

	function link( url ) {
		try {
			const resolved = new URL( url, window.location.href );
			return resolved.origin === window.location.origin && /^https?:$/.test( resolved.protocol ) ? resolved.href : '';
		} catch {
			return '';
		}
	}

	function show( element, message, error = false ) {
		element.textContent = message;
		element.classList.toggle( 'spp-message-error', error );
		element.hidden = ! message;
	}

	async function request( body, url = config.ajaxUrl ) {
		const response = await fetch( url, { method: 'POST', credentials: 'same-origin', body } );
		const result = await response.json();
		if ( ! response.ok || ! result.success ) {
			const error = new Error( result?.data?.message || config.strings.error );
			error.status = response.status;
			throw error;
		}
		return result.data;
	}

	function call( action, fields = {}, nonce = config.nonce ) {
		const body = new URLSearchParams( { action, nonce, ...fields } );
		return request( body );
	}

	function updateBadge( element, total ) {
		element.textContent = String( total );
		element.hidden = ! Number( total );
	}

	function updateUnread( total ) {
		if ( total !== undefined ) {
			document.querySelectorAll( '[data-spp-unread]' ).forEach( ( badge ) => updateBadge( badge, total ) );
		}
	}

	function renderNotices( data, force = false ) {
		if ( ! data ) {
			return;
		}
		const version = JSON.stringify( data );
		if ( version === noticesVersion && ! force ) {
			return;
		}
		noticesVersion = version;
		for ( const bell of notices ) {
			updateBadge( bell.querySelector( '[data-spp-notice-count]' ), data.total );
			const items = bell.querySelector( '[data-spp-notice-items]' );
			const button = bell.querySelector( '[data-spp-notice-read]' );
			button.dataset.through = data.through;
			button.hidden = ! data.through;

			const elements = data.items.map( ( item ) => {
				const href = item.link ? link( item.link ) : '';
				const element = node( href ? 'a' : 'p', item.title, 'spp-notif-item' );
				if ( href ) {
					element.href = href;
				}
				return element;
			} );
			items.replaceChildren( ...( elements.length ? elements : [ node( 'p', config.strings.noNotices ) ] ) );
		}
	}

	function renderInbox( data ) {
		if ( ! inbox || ! Array.isArray( data.conversations ) ) {
			return;
		}
		const list = inbox.querySelector( '[data-spp-conversations]' );
		const version = JSON.stringify( data.conversations );
		if ( version !== inboxVersion && ! list.contains( document.activeElement ) ) {
			inboxVersion = version;
			const items = data.conversations.flatMap( ( entry ) => {
				const href = link( entry.url );
				if ( ! href ) {
					return [];
				}
				const anchor = node( 'a', '', 'spp-conv-item' );
				const title = node( 'span', '', 'spp-conv-title' );
				anchor.href = href;
				if ( String( entry.id ) === thread ) {
					anchor.classList.add( 'is-active' );
					anchor.setAttribute( 'aria-current', 'page' );
				}
				title.append( node( 'span', entry.subject ) );
				if ( entry.unread_count ) {
					title.append( node( 'span', entry.unread_count, 'spp-unread-pill' ) );
				}
				anchor.append( title, node( 'span', entry.last_message, 'spp-conv-preview' ) );
				return [ anchor ];
			} );
			list.replaceChildren( ...( items.length ? items : [ node( 'p', config.strings.empty ) ] ) );
		}
		for ( const [ name, value ] of [ [ 'prev', data.previous_page ], [ 'next', data.next_page ] ] ) {
			const anchor = inbox.querySelector( '[data-spp-inbox-' + name + ']' );
			const href = value ? link( value ) : '';
			anchor.hidden = ! href;
			if ( href ) {
				anchor.href = href;
			}
		}
	}

	function bubble( message ) {
		const own = Number( message.sender_id ) === Number( config.userId );
		const article = node( 'article', '', 'spp-bubble ' + ( own ? 'is-mine' : 'is-theirs' ) );
		const heading = node( 'div', '', 'spp-bubble-meta' );
		article.dataset.messageId = message.id;
		heading.append( node( 'strong', message.sender_name ), node( 'span', message.sent_at ) );
		article.append( heading, node( 'div', message.message, 'spp-bubble-body' ) );
		return article;
	}

	function atBottom() {
		return stream && stream.scrollHeight - stream.clientHeight - stream.scrollTop < 30;
	}

	function latestId() {
		return Number( stream?.lastElementChild?.dataset.messageId || 0 );
	}

	async function acknowledge() {
		const through = latestId();
		if ( stopped || document.hidden || ! atBottom() || ! through || through <= readThrough || marking ) {
			return;
		}
		marking = true;
		try {
			const data = await call( 'spp_mark_thread_read', { conversation_id: thread, through } );
			readThrough = through;
			updateUnread( data.unread_total );
		} catch {
			// Retry the acknowledgement on the next refresh.
		} finally {
			marking = false;
		}
	}

	function refresh() {
		if ( stopped || document.hidden || ( ! inbox && ! notices.length ) ) {
			return Promise.resolve();
		}
		if ( refreshInFlight ) {
			return refreshInFlight;
		}
		const fields = inbox
			? { conversation_id: thread, after_id: latestId(), inbox_page: inboxPage }
			: { summary_only: '1' };
		refreshInFlight = call( 'spp_fetch_messages', fields )
			.then( ( data ) => {
				if ( stream && data.messages?.length ) {
					const stickToBottom = atBottom();
					const last = latestId();
					stream.append( ...data.messages.filter( ( item ) => Number( item.id ) > last ).map( bubble ) );
					if ( stickToBottom ) {
						stream.scrollTop = stream.scrollHeight;
					}
				}
				updateUnread( data.unread_total );
				renderInbox( data );
				renderNotices( data.notifications );
				void acknowledge();
			} )
			.catch( ( error ) => {
				if ( error.status === 403 ) {
					stopped = true;
					relay?.close();
					if ( inbox ) {
						stream?.replaceChildren();
						const reply = inbox.querySelector( '[data-spp-reply]' );
						if ( reply ) {
							reply.hidden = true;
						}
						show( inbox.querySelector( '[data-spp-thread-feedback]' ), error.message, true );
					}
				}
			} )
			.finally( () => {
				refreshInFlight = null;
			} );
		return refreshInFlight;
	}

	function newRequestKey() {
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace( /[xy]/g, ( character ) => {
			const value = window.crypto.getRandomValues( new Uint8Array( 1 ) )[ 0 ] & 15;
			return ( character === 'x' ? value : ( value & 3 ) | 8 ).toString( 16 );
		} );
	}

	async function connectRelay() {
		if ( stopped || document.hidden || ! config.wsUrl || relay || ! window.WebSocket ) {
			return;
		}
		try {
			const endpoint = new URL( config.wsUrl );
			if ( ! /^wss?:$/.test( endpoint.protocol ) ) {
				return;
			}
			const data = await call( 'spp_ws_token', {}, config.wsNonce );
			endpoint.searchParams.set( 'token', data.token );
			relay = new WebSocket( endpoint );
			relay.addEventListener( 'message', refresh );
			const socket = relay;
			const expiry = window.setTimeout( () => socket.close(), 55000 );
			socket.addEventListener( 'close', () => {
				window.clearTimeout( expiry );
				relay = null;
				if ( ! stopped ) {
					window.setTimeout( connectRelay, 15000 );
				}
			} );
		} catch {
			// The account continues to receive updates through polling.
		}
	}

	for ( const form of document.querySelectorAll( '[data-spp-message-form]' ) ) {
		const feedback = form.querySelector( '[data-spp-feedback]' );
		const submit = form.querySelector( '[type="submit"]' );
		const search = form.querySelector( '[data-spp-player-search]' );
		const find = form.querySelector( '[data-spp-player-find]' );
		const recipient = form.elements.namedItem( 'recipient_id' );
		if ( search && find ) {
			const findPlayers = async () => {
				if ( find.disabled ) {
					return;
				}
				find.disabled = true;
				try {
					const data = await call( 'spp_message_recipients', { search: search.value } );
					recipient.replaceChildren( new Option( config.strings.select, '' ), ...data.players.map( ( player ) => new Option( player.name, player.id ) ) );
					show( feedback, data.players.length ? '' : config.strings.noPlayers );
					recipient.focus();
				} catch ( error ) {
					show( feedback, error.message, true );
				} finally {
					find.disabled = false;
				}
			};
			find.addEventListener( 'click', findPlayers );
			search.addEventListener( 'keydown', ( event ) => {
				if ( event.key === 'Enter' ) {
					event.preventDefault();
					void findPlayers();
				}
			} );
		}

		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			if ( submit.disabled ) {
				return;
			}
			const body = new FormData( form );
			submit.disabled = true;
			show( feedback, '' );

			try {
				const data = await request( body, form.getAttribute( 'action' ) );
				form.elements.namedItem( 'message' ).value = '';
				form.elements.namedItem( 'request_key' ).value = newRequestKey();
				show( feedback, config.strings.sent );

				const url = link( data.url );
				if ( form.hasAttribute( 'data-spp-reply' ) ) {
					await refreshInFlight;
					await refresh();
					stream.scrollTop = stream.scrollHeight;
					void acknowledge();
				} else if ( url ) {
					if ( inbox ) {
						window.location.assign( url );
					} else {
						const anchor = node( 'a', config.strings.open );
						anchor.href = url;
						feedback.append( ' ', anchor );
					}
				}
			} catch ( error ) {
				show( feedback, error.message, true );
			} finally {
				submit.disabled = false;
			}
		} );
	}

	for ( const form of document.querySelectorAll( '[data-spp-email-preference]' ) ) {
		const feedback = form.querySelector( '[data-spp-feedback]' );
		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			const button = form.querySelector( '[type="submit"]' );
			if ( button.disabled ) {
				return;
			}
			button.disabled = true;
			try {
				const choice = form.elements.namedItem( 'email_opt_in' );
				await call( 'spp_message_preferences', { enabled: choice.checked ? '1' : '0' } );
				show( feedback, config.strings.preferences );
			} catch ( error ) {
				show( feedback, error.message, true );
			} finally {
				button.disabled = false;
			}
		} );
	}

	for ( const bell of notices ) {
		const button = bell.querySelector( '[data-spp-notice-read]' );
		const feedback = bell.querySelector( '[data-spp-notice-feedback]' );
		button.addEventListener( 'click', async () => {
			if ( button.disabled ) {
				return;
			}
			button.disabled = true;
			try {
				const data = await call( 'spp_mark_notifications_read', { through: button.dataset.through } );
				renderNotices( data.notifications, true );
				show( feedback, '' );
			} catch ( error ) {
				show( feedback, error.message, true );
			} finally {
				button.disabled = false;
			}
		} );
	}

	if ( stream ) {
		stream.scrollTop = stream.scrollHeight;
		stream.addEventListener( 'scroll', acknowledge, { passive: true } );
		older?.addEventListener( 'click', async () => {
			const before = stream.firstElementChild?.dataset.messageId;
			const feedback = inbox.querySelector( '[data-spp-thread-feedback]' );
			if ( ! before || older.disabled ) {
				return;
			}
			older.disabled = true;
			try {
				const data = await call( 'spp_fetch_messages', { conversation_id: thread, before_id: before } );
				const height = stream.scrollHeight;
				const top = stream.scrollTop;
				stream.prepend( ...data.messages.map( bubble ) );
				stream.scrollTop = top + stream.scrollHeight - height;
				older.hidden = ! data.older;
				show( feedback, '' );
			} catch ( error ) {
				show( feedback, error.message, true );
			} finally {
				older.disabled = false;
			}
		} );
		void acknowledge();
	}

	if ( inbox || notices.length ) {
		window.setInterval( refresh, 5000 );
		document.addEventListener( 'visibilitychange', refresh );
		void connectRelay();
	}
} )();
