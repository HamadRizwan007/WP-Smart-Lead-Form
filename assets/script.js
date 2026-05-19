/**
 * WP Smart Lead Form - Vanilla JS AJAX submission via fetch
 * No jQuery dependency.
 */
( function() {
    'use strict';

    document.addEventListener( 'DOMContentLoaded', function() {
        var forms = document.querySelectorAll( '.wpslf-lead-form' );
        if ( ! forms || forms.length === 0 ) {
            return;
        }

        Array.prototype.forEach.call( forms, function( form ) {
            form.addEventListener( 'submit', function( e ) {
                e.preventDefault();

                var responseEl = form.querySelector( '.wpslf-form-response' );
                if ( responseEl ) {
                    responseEl.innerHTML = '';
                    responseEl.className = 'wpslf-form-response';
                }

                var submitBtn = form.querySelector( 'button[type="submit"]' );
                var originalBtnText = submitBtn ? submitBtn.textContent : '';

                // Fill source_page with current location
                var sourceInput = form.querySelector( 'input[name="source_page"]' );
                if ( sourceInput ) {
                    sourceInput.value = window.location.href;
                }

                // Determine AJAX URL (localized by PHP as wpslfData.ajax_url)
                var ajaxUrl = ( typeof wpslfData !== 'undefined' && wpslfData.ajax_url ) ? wpslfData.ajax_url : '';
                if ( ! ajaxUrl ) {
                    if ( responseEl ) {
                        responseEl.classList.add( 'wpslf-error' );
                        responseEl.textContent = 'Configuration error: AJAX URL missing.';
                    }
                    return;
                }

                // Show loading state
                if ( submitBtn ) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Sending...';
                }

                var formData = new FormData( form );
                formData.append( 'action', 'wpslf_submit' );

                fetch( ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                } ).then( function( resp ) {
                    return resp.json();
                } ).then( function( data ) {
                    if ( data && data.success ) {
                        var msg = ( data.data && data.data.message ) ? data.data.message : 'Thank you — your submission was received.';
                        var successDiv = document.createElement( 'div' );
                        successDiv.className = 'wpslf-success';
                        successDiv.textContent = msg;

                        // Replace the form with success message
                        var wrapper = form.closest( '.wpslf-form' );
                        if ( wrapper ) {
                            wrapper.innerHTML = '';
                            wrapper.appendChild( successDiv );
                        } else {
                            form.parentNode.replaceChild( successDiv, form );
                        }
                    } else {
                        var msg = 'Submission failed.';
                        if ( data && data.data && data.data.message ) {
                            msg = data.data.message;
                        } else if ( data && data.message ) {
                            msg = data.message;
                        }

                        if ( responseEl ) {
                            responseEl.classList.add( 'wpslf-error' );
                            responseEl.textContent = msg;
                        }
                    }
                } ).catch( function( err ) {
                    if ( responseEl ) {
                        responseEl.classList.add( 'wpslf-error' );
                        responseEl.textContent = 'Network error. Please try again later.';
                    }
                    // eslint-disable-next-line no-console
                    console.error( 'WPSLF submit error:', err );
                } ).finally( function() {
                    if ( submitBtn ) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalBtnText;
                    }
                } );
            } );
        } );
    } );
} )();
