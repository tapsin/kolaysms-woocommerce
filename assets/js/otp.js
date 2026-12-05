/**
 * KolaySMS OTP front-end (send and verify a phone verification code).
 *
 * @package KolaySMS_For_WooCommerce
 */
( function () {
	'use strict';

	var cfg = window.kolaysmsOtp;
	if ( ! cfg ) {
		return;
	}

	function t( key ) {
		return ( cfg.i18n && cfg.i18n[ key ] ) || '';
	}

	function setMessage( box, text, isError ) {
		var el = box.querySelector( '.kolaysms-otp-message' );
		if ( el ) {
			el.textContent = text;
			el.classList.toggle( 'is-error', !! isError );
		}
	}

	function post( data ) {
		var params = new URLSearchParams();
		Object.keys( data ).forEach( function ( k ) {
			params.append( k, data[ k ] );
		} );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: params } )
			.then( function ( r ) {
				return r.json();
			} );
	}

	function messageOf( res ) {
		return res && res.data && res.data.message ? res.data.message : t( 'error' );
	}

	function countdown( button, seconds ) {
		var label = button.getAttribute( 'data-label' ) || button.textContent;
		var left = seconds;
		button.setAttribute( 'data-label', label );
		button.disabled = true;
		( function tick() {
			if ( left <= 0 ) {
				button.disabled = false;
				button.textContent = label;
				return;
			}
			button.textContent = t( 'resendIn' ).replace( /%[sd]/, left );
			left--;
			setTimeout( tick, 1000 );
		}() );
	}

	document.addEventListener( 'click', function ( e ) {
		var box = e.target.closest ? e.target.closest( '.kolaysms-otp' ) : null;
		if ( ! box ) {
			return;
		}
		var isSend = e.target.classList.contains( 'kolaysms-otp-send' );
		var isVerify = e.target.classList.contains( 'kolaysms-otp-verify' );
		if ( ! isSend && ! isVerify ) {
			return;
		}
		e.preventDefault();

		var phoneEl = document.querySelector( box.getAttribute( 'data-phone-field' ) );
		var codeEl = box.querySelector( '.kolaysms-otp-code' );
		var phone = phoneEl && phoneEl.value ? phoneEl.value.trim() : '';
		var code = codeEl && codeEl.value ? codeEl.value.trim() : '';
		var button = e.target;

		if ( ! phone ) {
			setMessage( box, t( 'enterPhone' ), true );
			return;
		}
		if ( isVerify && ! code ) {
			setMessage( box, t( 'enterCode' ), true );
			return;
		}

		setMessage( box, isSend ? t( 'sending' ) : t( 'verifying' ), false );
		button.disabled = true;

		post( {
			action: isSend ? 'kolaysms_send_otp' : 'kolaysms_verify_otp',
			nonce: cfg.nonce,
			purpose: box.getAttribute( 'data-purpose' ),
			phone: phone,
			code: code
		} ).then( function ( res ) {
			if ( res && res.success ) {
				if ( isSend ) {
					setMessage( box, t( 'sent' ), false );
					countdown( button, 60 );
				} else {
					setMessage( box, t( 'verified' ), false );
					box.classList.add( 'is-verified' );
					// readOnly (not disabled) so the phone is still submitted with the form.
					if ( phoneEl ) {
						phoneEl.readOnly = true;
					}
					if ( codeEl ) {
						codeEl.readOnly = true;
					}
					button.disabled = true;
				}
				return;
			}
			setMessage( box, messageOf( res ), true );
			if ( isSend && res && res.data && res.data.retry_after ) {
				countdown( button, parseInt( res.data.retry_after, 10 ) );
			} else {
				button.disabled = false;
			}
		} ).catch( function () {
			setMessage( box, t( 'error' ), true );
			button.disabled = false;
		} );
	} );
}() );
