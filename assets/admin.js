/* MyIAAccess — administration */
( function () {
	'use strict';
	if ( typeof MYIAACC === 'undefined' ) {
		return;
	}

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', 'myiaacc_' + action );
		body.append( 'nonce', MYIAACC.nonce );
		Object.keys( data || {} ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );
		return fetch( MYIAACC.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( j ) {
				if ( ! j || ! j.success ) {
					throw new Error( ( j && j.data && j.data.message ) || 'Erreur inattendue.' );
				}
				return j.data || {};
			} );
	}

	function msg( el, text, ok ) {
		if ( ! el ) {
			return;
		}
		el.textContent = text || '';
		el.classList.toggle( 'is-ok', ok === true );
		el.classList.toggle( 'is-bad', ok === false );
	}


	/* ------------------------------------------------------------------ */
	/* Audit page par page                                                 */
	/* ------------------------------------------------------------------ */
	var box = document.querySelector( '.myiaacc-progress' );
	var running = false;
	function audit() {
		if ( running || ! box ) {
			return;
		}
		running = true;
		var bar = box.querySelector( 'b' );
		var txt = box.querySelector( '.myiaacc-progress-text' );
		box.hidden = false;
		box.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		document.querySelectorAll( '[data-audit]' ).forEach( function ( b ) {
			b.disabled = true;
		} );
		msg( txt, 'Préparation de la liste des pages…' );
		post( 'audit_start', {} ).then( function ( d ) {
			var list = d.targets || [];
			var i = 0;
			var next = function () {
				if ( i >= list.length ) {
					msg( txt, 'Synthèse…' );
					return post( 'audit_finish', {} ).then( function ( f ) {
						bar.style.width = '100%';
						msg( txt, 'Audit terminé : indice ' + f.index + ' / 100 sur ' + f.pages + ' page(s).', true );
						window.setTimeout( function () { window.location.reload(); }, 900 );
					} );
				}
				var t = list[ i ];
				msg( txt, 'Page ' + ( i + 1 ) + ' sur ' + list.length + ' : ' + ( t.label || t.url ) );
				return post( 'audit_page', { url: t.url, type: t.type } ).catch( function () {} ).then( function () {
					i++;
					bar.style.width = Math.round( 100 * i / list.length ) + '%';
					return next();
				} );
			};
			return next();
		} ).catch( function ( err ) {
			msg( txt, err.message, false );
			running = false;
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-audit]' );
		if ( b ) {
			e.preventDefault();
			audit();
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Textes alternatifs                                                  */
	/* ------------------------------------------------------------------ */
	function card( el ) {
		return el.closest( '.myiaacc-alt-card' );
	}
	function suggest( c ) {
		var ta = c.querySelector( 'textarea' );
		var out = c.querySelector( '.myiaacc-alt-msg' );
		var btn = c.querySelector( '[data-alt-suggest]' );
		btn.disabled = true;
		ta.classList.add( 'is-loading' );
		msg( out, 'L’IA regarde l’image…' );
		return post( 'alt_suggest', { id: c.getAttribute( 'data-id' ) } ).then( function ( d ) {
			if ( d.decorative ) {
				c.querySelector( '.myiaacc-deco' ).checked = true;
				ta.value = '';
				ta.disabled = true;
				msg( out, 'Image jugée décorative : vérifiez, puis enregistrez.', true );
			} else {
				ta.value = d.alt;
				msg( out, ( d.source === 'contexte' ? 'Proposé d’après le contexte (sans voir l’image). ' : 'Proposé. ' ) + 'Relisez puis enregistrez.', true );
			}
			return d;
		} ).catch( function ( err ) {
			msg( out, err.message, false );
			throw err;
		} ).then( function ( d ) {
			btn.disabled = false;
			ta.classList.remove( 'is-loading' );
			return d;
		}, function ( err ) {
			btn.disabled = false;
			ta.classList.remove( 'is-loading' );
			throw err;
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var s = e.target.closest( '[data-alt-suggest]' );
		if ( s ) {
			suggest( card( s ) ).catch( function () {} );
			return;
		}
		var v = e.target.closest( '[data-alt-save]' );
		if ( v ) {
			var c = card( v );
			var out = c.querySelector( '.myiaacc-alt-msg' );
			v.disabled = true;
			post( 'alt_save', { id: c.getAttribute( 'data-id' ), alt: c.querySelector( 'textarea' ).value, deco: c.querySelector( '.myiaacc-deco' ).checked ? 1 : '' } ).then( function ( d ) {
				msg( out, d.message, true );
				c.classList.add( 'is-saved' );
			} ).catch( function ( err ) {
				msg( out, err.message, false );
			} ).then( function () {
				v.disabled = false;
			} );
		}
	} );
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'myiaacc-deco' ) ) {
			var ta = card( e.target ).querySelector( 'textarea' );
			ta.disabled = e.target.checked;
		}
	} );
	var bulk = document.querySelector( '[data-alt-bulk]' );
	if ( bulk ) {
		bulk.addEventListener( 'click', function () {
			var cards = Array.prototype.filter.call( document.querySelectorAll( '.myiaacc-alt-card' ), function ( c ) {
				return ! c.querySelector( 'textarea' ).value.trim() && ! c.querySelector( '.myiaacc-deco' ).checked;
			} );
			var out = document.querySelector( '.myiaacc-bulk-msg' );
			var i = 0;
			bulk.disabled = true;
			var step = function () {
				if ( i >= cards.length ) {
					msg( out, 'Propositions prêtes : relisez chaque texte, puis enregistrez.', true );
					bulk.disabled = false;
					return;
				}
				msg( out, 'Image ' + ( i + 1 ) + ' sur ' + cards.length + '…' );
				suggest( cards[ i ] ).then( function () {
					i++;
					step();
				}, function ( err ) {
					msg( out, err.message, false );
					bulk.disabled = false;
				} );
			};
			step();
		} );
	}
	/* ------------------------------------------------------------------ */
	/* Réglages : IA (une seule ou plusieurs, dans l'ordre), test IMAP      */
	/* ------------------------------------------------------------------ */
	var list = document.querySelector( '.myiaacc-ai-list' );
	if ( list ) {
		var help = document.querySelector( '.myiaacc-ai-help' );
		var mode = function () {
			var c = document.querySelector( 'input[name="ai_mode"]:checked' );
			return c ? c.value : 'chain';
		};
		var sync = function () {
			var m = mode();
			var n = 0;
			list.setAttribute( 'data-mode', m );
			document.querySelectorAll( '.myiaacc-choice' ).forEach( function ( x ) {
				x.classList.toggle( 'is-on', x.querySelector( 'input' ).checked );
			} );
			Array.prototype.forEach.call( list.children, function ( li, i ) {
				var cb = li.querySelector( '.myiaacc-ai-use' );
				li.classList.toggle( 'is-on', cb.checked );
				li.querySelector( '.myiaacc-ai-order' ).value = i + 1;
				li.querySelector( '.myiaacc-ai-rank' ).textContent = cb.checked ? ( m === 'chain' ? String( ++n ) : '✓' ) : '';
			} );
			if ( help ) {
				help.textContent = ( m === 'single' ? 'Choisissez l’IA à utiliser.' : 'Cochez les IA à utiliser et rangez-les avec les flèches : la n° 1 est utilisée en priorité.' ) + ' Google Gemini (offre gratuite) lit les images.';
			}
		};
		list.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-move]' );
			if ( ! b ) {
				return;
			}
			e.preventDefault();
			var li = b.closest( 'li' );
			var up = b.getAttribute( 'data-move' ) === '-1';
			if ( up && li.previousElementSibling ) {
				list.insertBefore( li, li.previousElementSibling );
			} else if ( ! up && li.nextElementSibling ) {
				list.insertBefore( li.nextElementSibling, li );
			}
			li.classList.add( 'is-moved' );
			setTimeout( function () {
				li.classList.remove( 'is-moved' );
			}, 400 );
			sync();
		} );
		list.addEventListener( 'change', function ( e ) {
			if ( e.target.classList.contains( 'myiaacc-ai-use' ) ) {
				var li = e.target.closest( 'li' );
				if ( e.target.checked && mode() === 'single' ) {
					list.querySelectorAll( '.myiaacc-ai-use' ).forEach( function ( x ) {
						if ( x !== e.target ) {
							x.checked = false;
						}
					} );
					list.insertBefore( li, list.firstChild );
				} else if ( e.target.checked ) {
					var used = list.querySelectorAll( '.myiaacc-ai-use:checked' );
					var last = used[ used.length - 1 ] === e.target ? used[ used.length - 2 ] : used[ used.length - 1 ];
					if ( last ) {
						list.insertBefore( li, last.closest( 'li' ).nextElementSibling );
					} else {
						list.insertBefore( li, list.firstChild );
					}
				}
			}
			sync();
		} );
		document.querySelectorAll( 'input[name="ai_mode"]' ).forEach( function ( r ) {
			r.addEventListener( 'change', function () {
				if ( mode() === 'single' ) {
					var on = list.querySelectorAll( '.myiaacc-ai-use:checked' );
					for ( var i = 1; i < on.length; i++ ) {
						on[ i ].checked = false;
					}
				}
				sync();
			} );
		} );
		sync();
	}

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-ai-test]' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		var li = b.closest( 'li' );
		var out = li.querySelector( '.myiaacc-ai-test-msg' );
		var typed = li.querySelector( 'input[type="password"]' );
		if ( typed && typed.value.trim() ) {
			msg( out, 'Enregistrez d’abord la nouvelle clé, puis testez.', false );
			return;
		}
		b.disabled = true;
		msg( out, 'Test en cours…' );
		post( 'ai_test', { id: b.getAttribute( 'data-ai-test' ) } )
			.then( function ( d ) {
				msg( out, d.message, true );
			} )
			.catch( function ( err ) {
				msg( out, err.message, false );
			} )
			.then( function () {
				b.disabled = false;
			} );
	} );

} )();
