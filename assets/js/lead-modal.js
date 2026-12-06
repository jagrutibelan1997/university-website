( function () {
	'use strict';

	const config = window.universityLeadConfig || {};
	const modal = document.getElementById( 'university-lead-modal' );
	if ( ! modal ) {
		return;
	}

	const openButtons = document.querySelectorAll( '[data-university-enquire-open]' );
	const closeTriggers = modal.querySelectorAll( '[data-university-enquire-close]' );
	const dialog = modal.querySelector( '.university-modal__dialog' );
	const modalTitle = document.getElementById( 'university-lead-modal-title' );
	const formView = modal.querySelector( '[data-university-form-view]' );
	const thankYouView = modal.querySelector( '[data-university-thank-you-view]' );
	const thankYouHeading = modal.querySelector( '[data-university-thank-you-heading]' );
	const thankYouMessage = modal.querySelector( '[data-university-thank-you-message]' );
	const form = modal.querySelector( '[data-university-lead-form]' );
	const formAlert = modal.querySelector( '[data-university-form-alert]' );
	const submitBtn = modal.querySelector( '[data-university-submit-btn]' );
	const programSelect = document.getElementById( 'university-enquiry-program' );

	const defaultProgramId = programSelect ? programSelect.value : '';
	const defaultTitle = config.modalTitleForm || 'Enquire About This Programme';
	const thankYouTitle = config.modalTitleSuccess || 'Thank You for Your Enquiry';
	const defaultSubmitLabel = submitBtn ? submitBtn.textContent.trim() : 'Submit Enquiry';

	let lastFocusedElement = null;
	let isSubmitting = false;

	function getFocusableElements() {
		const selectors = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]):not([tabindex="-1"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
		return Array.from( modal.querySelectorAll( selectors ) ).filter( ( el ) => {
			if ( el.closest( '[hidden]' ) ) {
				return false;
			}
			const style = window.getComputedStyle( el );
			return style.display !== 'none' && style.visibility !== 'hidden';
		} );
	}

	function clearErrors() {
		if ( formAlert ) {
			formAlert.hidden = true;
			formAlert.textContent = '';
		}
		if ( ! form ) {
			return;
		}
		const fields = form.querySelectorAll( 'input[name], select[name]' );
		fields.forEach( ( field ) => {
			field.classList.remove( 'is-invalid' );
			field.setAttribute( 'aria-invalid', 'false' );
		} );
		const errorNodes = form.querySelectorAll( '[data-field-error]' );
		errorNodes.forEach( ( node ) => {
			node.hidden = true;
			node.textContent = '';
		} );
	}

	function applyErrors( errors, bannerMessage ) {
		if ( formAlert && bannerMessage ) {
			formAlert.textContent = bannerMessage;
			formAlert.hidden = false;
		}

		if ( ! errors || typeof errors !== 'object' || ! form ) {
			return;
		}

		let firstInvalid = null;
		Object.keys( errors ).forEach( ( fieldName ) => {
			if ( fieldName === 'form' ) {
				if ( formAlert && ! bannerMessage ) {
					formAlert.textContent = errors[ fieldName ];
					formAlert.hidden = false;
				}
				return;
			}

			const input = form.querySelector( `[name="${ fieldName }"]` );
			const errNode = form.querySelector( `[data-field-error="${ fieldName }"]` );

			if ( input ) {
				input.classList.add( 'is-invalid' );
				input.setAttribute( 'aria-invalid', 'true' );
				if ( ! firstInvalid ) {
					firstInvalid = input;
				}
			}

			if ( errNode ) {
				errNode.textContent = errors[ fieldName ];
				errNode.hidden = false;
			}
		} );

		if ( firstInvalid ) {
			firstInvalid.focus();
		}
	}

	function showFormView() {
		if ( modalTitle ) {
			modalTitle.textContent = defaultTitle;
		}
		if ( thankYouView ) {
			thankYouView.hidden = true;
		}
		if ( formView ) {
			formView.hidden = false;
		}
	}

	function showThankYouView( message, programTitle ) {
		if ( modalTitle ) {
			modalTitle.textContent = thankYouTitle;
		}
		if ( formView ) {
			formView.hidden = true;
		}
		if ( thankYouMessage ) {
			if ( programTitle ) {
				thankYouMessage.textContent = `We have received your enquiry for ${ programTitle }. Our admissions team will contact you shortly.`;
			} else if ( message ) {
				thankYouMessage.textContent = message;
			}
		}
		if ( thankYouView ) {
			thankYouView.hidden = false;
		}
		if ( thankYouHeading ) {
			thankYouHeading.focus();
		}
	}

	function openModal( trigger ) {
		lastFocusedElement = trigger || document.activeElement;
		showFormView();
		clearErrors();

		if ( form ) {
			form.reset();
			if ( programSelect && defaultProgramId ) {
				programSelect.value = defaultProgramId;
			}
		}

		modal.hidden = false;
		modal.classList.add( 'is-open' );
		document.body.classList.add( 'university-modal-open' );

		openButtons.forEach( ( btn ) => btn.setAttribute( 'aria-expanded', 'true' ) );

		const firstInput = form ? form.querySelector( '#university-enquiry-name' ) : null;
		if ( firstInput ) {
			firstInput.focus();
		} else if ( dialog ) {
			dialog.focus();
		}
	}

	function closeModal() {
		modal.classList.remove( 'is-open' );
		modal.hidden = true;
		document.body.classList.remove( 'university-modal-open' );

		openButtons.forEach( ( btn ) => btn.setAttribute( 'aria-expanded', 'false' ) );

		if ( lastFocusedElement && typeof lastFocusedElement.focus === 'function' ) {
			lastFocusedElement.focus();
		}
	}

	function validateClientSide() {
		if ( ! form ) {
			return { valid: true, errors: {} };
		}

		const errors = {};
		const nameVal = ( form.elements.name?.value || '' ).trim();
		const emailVal = ( form.elements.email?.value || '' ).trim();
		const phoneVal = ( form.elements.phone?.value || '' ).trim();
		const programVal = ( form.elements.program_id?.value || '' ).trim();

		if ( ! nameVal ) {
			errors.name = config.i18n?.nameRequired || 'Please enter your full name.';
		} else if ( nameVal.length < 2 || nameVal.length > 100 ) {
			errors.name = config.i18n?.nameLength || 'Name must be between 2 and 100 characters.';
		}

		const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
		if ( ! emailVal ) {
			errors.email = config.i18n?.emailRequired || 'Please enter your email address.';
		} else if ( ! emailPattern.test( emailVal ) ) {
			errors.email = config.i18n?.emailInvalid || 'Please enter a valid email address.';
		}

		const phoneDigits = phoneVal.replace( /\D+/g, '' );
		const phonePattern = /^\+?[0-9\s().-]{7,25}$/;
		if ( ! phoneVal ) {
			errors.phone = config.i18n?.phoneRequired || 'Please enter your phone number.';
		} else if ( ! phonePattern.test( phoneVal ) || phoneDigits.length < 7 || phoneDigits.length > 15 ) {
			errors.phone = config.i18n?.phoneInvalid || 'Please enter a valid phone number (7 to 15 digits).';
		}

		if ( ! programVal || parseInt( programVal, 10 ) <= 0 ) {
			errors.program_id = config.i18n?.programRequired || 'Please select a valid programme.';
		}

		return {
			valid: Object.keys( errors ).length === 0,
			errors,
		};
	}

	openButtons.forEach( ( btn ) => {
		btn.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			openModal( btn );
		} );
	} );

	closeTriggers.forEach( ( trigger ) => {
		trigger.addEventListener( 'click', closeModal );
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( modal.hidden ) {
			return;
		}

		if ( event.key === 'Escape' ) {
			event.preventDefault();
			closeModal();
			return;
		}

		if ( event.key === 'Tab' ) {
			const focusable = getFocusableElements();
			if ( focusable.length === 0 ) {
				return;
			}

			const first = focusable[ 0 ];
			const last = focusable[ focusable.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}
	} );

	if ( form ) {
		form.addEventListener( 'submit', async ( event ) => {
			if ( ! config.restUrl || typeof window.fetch !== 'function' ) {
				return;
			}

			event.preventDefault();
			if ( isSubmitting ) {
				return;
			}

			clearErrors();
			const check = validateClientSide();
			if ( ! check.valid ) {
				applyErrors( check.errors, config.i18n?.fixErrors || 'Please correct the highlighted fields and try again.' );
				return;
			}

			isSubmitting = true;
			if ( submitBtn ) {
				submitBtn.disabled = true;
				submitBtn.textContent = config.i18n?.submitting || 'Submitting...';
			}

			try {
				const payload = {
					university_enquiry_nonce: form.elements.university_enquiry_nonce?.value || '',
					university_hp_field: form.elements.university_hp_field?.value || '',
					name: ( form.elements.name?.value || '' ).trim(),
					email: ( form.elements.email?.value || '' ).trim(),
					phone: ( form.elements.phone?.value || '' ).trim(),
					program_id: parseInt( form.elements.program_id?.value || '0', 10 ),
				};

				const headers = {
					'Content-Type': 'application/json',
				};
				if ( config.restNonce ) {
					headers[ 'X-WP-Nonce' ] = config.restNonce;
				}

				const response = await window.fetch( config.restUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers,
					body: JSON.stringify( payload ),
				} );

				const data = await response.json();

				if ( response.ok && data && data.success ) {
					showThankYouView( data.message, data.program_title );
				} else {
					const message = ( data && data.message ) ? data.message : ( config.i18n?.submitError || 'Unable to submit enquiry. Please try again.' );
					applyErrors( data?.errors || {}, message );
				}
			} catch {
				applyErrors( {}, config.i18n?.submitError || 'Unable to submit enquiry. Please try again.' );
			} finally {
				isSubmitting = false;
				if ( submitBtn ) {
					submitBtn.disabled = false;
					submitBtn.textContent = defaultSubmitLabel;
				}
			}
		} );
	}

	if ( ! modal.hidden ) {
		document.body.classList.add( 'university-modal-open' );
		if ( ! thankYouView?.hidden && thankYouHeading ) {
			thankYouHeading.focus();
		} else if ( dialog ) {
			dialog.focus();
		}
	}
} )();
