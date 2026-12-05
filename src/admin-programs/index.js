import { createRoot, render, useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import './editor.scss';

const LOCK_ID = 'university-program-meta';

let sectionCounter = 0;

/**
 * Create a normalized section object with a stable client-only key.
 *
 * @param {Object} raw Section fields from saved metadata.
 * @return {Object} Normalized section item.
 */
function createSection( raw = {} ) {
	sectionCounter += 1;

	return {
		uid: `section-${ Date.now() }-${ sectionCounter }`,
		title: typeof raw.title === 'string' ? raw.title : '',
		description: typeof raw.description === 'string' ? raw.description : '',
		image_id: Number.isFinite( Number( raw.image_id ) ) ? Math.max( 0, parseInt( raw.image_id, 10 ) ) : 0,
		image_url: typeof raw.image_url === 'string' ? raw.image_url : '',
		collapsed: Boolean( raw.collapsed ),
	};
}

/**
 * Parse initial metadata JSON from the mount element.
 *
 * @param {HTMLElement} rootElement Mount container node.
 * @return {Object} Initial state data.
 */
function parseInitialMeta( rootElement ) {
	const fallback = {
		academic_year: '',
		duration: '',
		content_sections: [],
	};

	const rawAttr = rootElement?.dataset?.initialMeta;
	if ( ! rawAttr ) {
		return fallback;
	}

	try {
		const parsed = JSON.parse( rawAttr );
		if ( ! parsed || typeof parsed !== 'object' ) {
			return fallback;
		}

		return {
			academic_year: typeof parsed.academic_year === 'string' ? parsed.academic_year : '',
			duration: typeof parsed.duration === 'string' ? parsed.duration : '',
			content_sections: Array.isArray( parsed.content_sections )
				? parsed.content_sections.map( ( item ) => createSection( item ) )
				: [],
		};
	} catch {
		return fallback;
	}
}

/**
 * Validate core program fields and content sections.
 *
 * @param {string} academicYear Academic year string.
 * @param {string} duration     Duration string.
 * @param {Array}  sections     Repeater sections.
 * @return {Object} Validation result with fieldErrors, sectionErrors, and isValid.
 */
function validateProgramMeta( academicYear, duration, sections ) {
	const fieldErrors = {};
	const sectionErrors = {};

	const trimmedYear = academicYear.trim();
	if ( ! trimmedYear ) {
		fieldErrors.academic_year = __( 'Academic Year is required.', 'university-theme' );
	} else if ( trimmedYear.length > 100 ) {
		fieldErrors.academic_year = __( 'Academic Year must be 100 characters or fewer.', 'university-theme' );
	}

	const trimmedDuration = duration.trim();
	if ( ! trimmedDuration ) {
		fieldErrors.duration = __( 'Duration is required.', 'university-theme' );
	} else if ( trimmedDuration.length > 100 ) {
		fieldErrors.duration = __( 'Duration must be 100 characters or fewer.', 'university-theme' );
	}

	sections.forEach( ( section ) => {
		const errors = {};
		const trimmedTitle = section.title.trim();
		const trimmedDescription = section.description.trim();

		if ( ! trimmedTitle ) {
			errors.title = __( 'Section title is required.', 'university-theme' );
		} else if ( trimmedTitle.length > 255 ) {
			errors.title = __( 'Section title must be 255 characters or fewer.', 'university-theme' );
		}

		if ( ! trimmedDescription ) {
			errors.description = __( 'Section description is required.', 'university-theme' );
		}

		if ( Object.keys( errors ).length > 0 ) {
			sectionErrors[ section.uid ] = errors;
		}
	} );

	const isValid =
		Object.keys( fieldErrors ).length === 0 &&
		Object.keys( sectionErrors ).length === 0;

	return {
		fieldErrors,
		sectionErrors,
		isValid,
	};
}

/**
 * React application for Program Details and Content Sections metabox.
 *
 * @param {Object} props             Component props.
 * @param {Object} props.initialData Initial parsed metadata.
 * @return {JSX.Element} Metabox UI.
 */
function ProgramMetaApp( { initialData } ) {
	const [ academicYear, setAcademicYear ] = useState( initialData.academic_year );
	const [ duration, setDuration ] = useState( initialData.duration );
	const [ sections, setSections ] = useState( initialData.content_sections );
	const [ touched, setTouched ] = useState( {} );
	const [ showAllErrors, setShowAllErrors ] = useState( false );
	const mediaFrameRef = useRef( null );

	const validation = useMemo(
		() => validateProgramMeta( academicYear, duration, sections ),
		[ academicYear, duration, sections ]
	);

	// Keep the hidden metabox form input synchronized with React state.
	useEffect( () => {
		const payloadInput = document.getElementById( 'university-program-meta-payload' );
		if ( ! payloadInput ) {
			return;
		}

		const serialized = JSON.stringify( {
			academic_year: academicYear,
			duration,
			content_sections: sections.map( ( section ) => ( {
				title: section.title,
				description: section.description,
				image_id: section.image_id,
				image_url: section.image_url,
			} ) ),
		} );

		if ( payloadInput.value !== serialized ) {
			payloadInput.value = serialized;
			payloadInput.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}, [ academicYear, duration, sections ] );

	// Lock Gutenberg saving when required fields are invalid, and unlock when valid.
	useEffect( () => {
		const editorDispatch = window.wp?.data?.dispatch?.( 'core/editor' );
		if ( ! editorDispatch?.lockPostSaving || ! editorDispatch?.unlockPostSaving ) {
			return undefined;
		}

		if ( ! validation.isValid ) {
			editorDispatch.lockPostSaving( LOCK_ID );
		} else {
			editorDispatch.unlockPostSaving( LOCK_ID );
		}

		return () => {
			editorDispatch.unlockPostSaving( LOCK_ID );
		};
	}, [ validation.isValid ] );

	// Guard Classic Editor form submission if required fields are missing.
	useEffect( () => {
		const classicForm = document.getElementById( 'post' );
		if ( ! classicForm ) {
			return undefined;
		}

		const handleSubmit = ( event ) => {
			if ( ! validation.isValid ) {
				event.preventDefault();
				setShowAllErrors( true );
				const rootNode = document.getElementById( 'university-program-meta-root' );
				rootNode?.scrollIntoView?.( { behavior: 'smooth', block: 'center' } );
			}
		};

		classicForm.addEventListener( 'submit', handleSubmit );
		return () => classicForm.removeEventListener( 'submit', handleSubmit );
	}, [ validation.isValid ] );

	const markTouched = ( key ) => {
		setTouched( ( prev ) => ( prev[ key ] ? prev : { ...prev, [ key ]: true } ) );
	};

	const addSection = () => {
		setSections( ( prev ) => [
			...prev,
			createSection( {
				title: '',
				description: '',
				image_id: 0,
				image_url: '',
				collapsed: false,
			} ),
		] );
	};

	const removeSection = ( uid ) => {
		setSections( ( prev ) => prev.filter( ( item ) => item.uid !== uid ) );
	};

	const updateSectionField = ( uid, field, value ) => {
		setSections( ( prev ) =>
			prev.map( ( item ) => ( item.uid === uid ? { ...item, [ field ]: value } : item ) )
		);
	};

	const moveSection = ( index, direction ) => {
		const targetIndex = index + direction;
		setSections( ( prev ) => {
			if ( targetIndex < 0 || targetIndex >= prev.length ) {
				return prev;
			}
			const next = [ ...prev ];
			const [ moved ] = next.splice( index, 1 );
			next.splice( targetIndex, 0, moved );
			return next;
		} );
	};

	const toggleSectionCollapse = ( uid ) => {
		setSections( ( prev ) =>
			prev.map( ( item ) =>
				item.uid === uid ? { ...item, collapsed: ! item.collapsed } : item
			)
		);
	};

	const allCollapsed = sections.length > 0 && sections.every( ( item ) => item.collapsed );

	const toggleAllSections = () => {
		const nextCollapsed = ! allCollapsed;
		setSections( ( prev ) =>
			prev.map( ( item ) => ( { ...item, collapsed: nextCollapsed } ) )
		);
	};

	const openMediaLibrary = ( uid ) => {
		if ( ! window.wp?.media ) {
			return;
		}

		if ( mediaFrameRef.current ) {
			mediaFrameRef.current.off( 'select' );
		} else {
			mediaFrameRef.current = window.wp.media( {
				title: __( 'Select Section Image', 'university-theme' ),
				button: {
					text: __( 'Use this image', 'university-theme' ),
				},
				multiple: false,
				library: {
					type: 'image',
				},
			} );
		}

		mediaFrameRef.current.on( 'select', () => {
			const selection = mediaFrameRef.current.state().get( 'selection' );
			const attachment = selection?.first?.()?.toJSON?.();
			if ( ! attachment ) {
				return;
			}

			const imageUrl =
				attachment.sizes?.medium?.url ||
				attachment.sizes?.thumbnail?.url ||
				attachment.url ||
				'';

			setSections( ( prev ) =>
				prev.map( ( item ) =>
					item.uid === uid
						? {
								...item,
								image_id: attachment.id || 0,
								image_url: imageUrl,
						  }
						: item
				)
			);
		} );

		mediaFrameRef.current.open();
	};

	const removeSectionImage = ( uid ) => {
		setSections( ( prev ) =>
			prev.map( ( item ) =>
				item.uid === uid
					? {
							...item,
							image_id: 0,
							image_url: '',
					  }
					: item
			)
		);
	};

	const showYearError = ( showAllErrors || touched.academic_year ) && validation.fieldErrors.academic_year;
	const showDurationError = ( showAllErrors || touched.duration ) && validation.fieldErrors.duration;

	return (
		<div className="university-pm">
			{ ! validation.isValid && (
				<div className="university-pm__summary-alert" role="alert">
					<p>
						{ __(
							'Complete all required fields (Academic Year, Duration, and each Content Section title and description) before saving.',
							'university-theme'
						) }
					</p>
				</div>
			) }

			<div className="university-pm__core-grid">
				<div className="university-pm__field">
					<label className="university-pm__label" htmlFor="university-pm-academic-year">
						{ __( 'Academic Year', 'university-theme' ) }
						<span className="university-pm__required" aria-hidden="true">*</span>
					</label>
					<input
						id="university-pm-academic-year"
						type="text"
						className={ `university-pm__input${ showYearError ? ' is-invalid' : '' }` }
						value={ academicYear }
						placeholder={ __( 'e.g. 2025-26', 'university-theme' ) }
						aria-required="true"
						aria-invalid={ Boolean( showYearError ) }
						onChange={ ( event ) => setAcademicYear( event.target.value ) }
						onBlur={ () => markTouched( 'academic_year' ) }
					/>
					{ showYearError ? (
						<p className="university-pm__error" role="alert">
							{ validation.fieldErrors.academic_year }
						</p>
					) : (
						<p className="university-pm__hint">
							{ __( 'Displayed on program cards and detail pages.', 'university-theme' ) }
						</p>
					) }
				</div>

				<div className="university-pm__field">
					<label className="university-pm__label" htmlFor="university-pm-duration">
						{ __( 'Duration', 'university-theme' ) }
						<span className="university-pm__required" aria-hidden="true">*</span>
					</label>
					<input
						id="university-pm-duration"
						type="text"
						className={ `university-pm__input${ showDurationError ? ' is-invalid' : '' }` }
						value={ duration }
						placeholder={ __( 'e.g. 3 Years', 'university-theme' ) }
						aria-required="true"
						aria-invalid={ Boolean( showDurationError ) }
						onChange={ ( event ) => setDuration( event.target.value ) }
						onBlur={ () => markTouched( 'duration' ) }
					/>
					{ showDurationError ? (
						<p className="university-pm__error" role="alert">
							{ validation.fieldErrors.duration }
						</p>
					) : (
						<p className="university-pm__hint">
							{ __( 'Length of study (e.g. 1 Year, 3 Years).', 'university-theme' ) }
						</p>
					) }
				</div>
			</div>

			<div className="university-pm__repeater">
				<div className="university-pm__repeater-header">
					<h3 className="university-pm__repeater-title">
						{ sprintf(
							/* translators: %d: Number of content sections. */
							__( 'Content Sections (%d)', 'university-theme' ),
							sections.length
						) }
					</h3>
					<div className="university-pm__repeater-actions">
						{ sections.length > 0 && (
							<button
								type="button"
								className="university-pm__btn"
								onClick={ toggleAllSections }
							>
								{ allCollapsed
									? __( 'Expand All', 'university-theme' )
									: __( 'Collapse All', 'university-theme' ) }
							</button>
						) }
						<button
							type="button"
							className="university-pm__btn university-pm__btn--primary"
							onClick={ addSection }
						>
							{ __( '+ Add Section', 'university-theme' ) }
						</button>
					</div>
				</div>

				{ sections.length === 0 ? (
					<div className="university-pm__empty">
						<p>
							{ __(
								'No content sections added yet. Add sections to structure curriculum highlights, entry requirements, or career outcomes.',
								'university-theme'
							) }
						</p>
						<button
							type="button"
							className="university-pm__btn university-pm__btn--primary"
							onClick={ addSection }
						>
							{ __( 'Add First Section', 'university-theme' ) }
						</button>
					</div>
				) : (
					<div className="university-pm__sections-list">
						{ sections.map( ( section, index ) => {
							const errors = validation.sectionErrors[ section.uid ] || {};
							const hasSectionError = Object.keys( errors ).length > 0;
							const titleTouched = showAllErrors || touched[ `${ section.uid }-title` ];
							const descTouched = showAllErrors || touched[ `${ section.uid }-description` ];
							const showTitleError = titleTouched && errors.title;
							const showDescError = descTouched && errors.description;
							const displayTitle = section.title.trim()
								? section.title.trim()
								: __( 'Untitled section', 'university-theme' );

							return (
								<div
									key={ section.uid }
									className={ `university-pm__card${ section.collapsed ? ' is-collapsed' : '' }${ hasSectionError ? ' has-error' : '' }` }
								>
									<div className="university-pm__card-header">
										<button
											type="button"
											className="university-pm__collapse-toggle"
											aria-expanded={ ! section.collapsed }
											onClick={ () => toggleSectionCollapse( section.uid ) }
										>
											<span className="university-pm__chevron" aria-hidden="true">
												{ section.collapsed ? '▶' : '▼' }
											</span>
											<span>
												{ sprintf(
													/* translators: 1: 1-based index, 2: Section title. */
													__( 'Section %1$d: %2$s', 'university-theme' ),
													index + 1,
													displayTitle
												) }
											</span>
											{ section.collapsed && hasSectionError && (
												<span className="university-pm__badge-error">
													{ __( 'Incomplete', 'university-theme' ) }
												</span>
											) }
										</button>

										<div className="university-pm__card-controls">
											<button
												type="button"
												className="university-pm__btn university-pm__btn--sm"
												disabled={ index === 0 }
												aria-label={ sprintf(
													/* translators: %d: 1-based section index. */
													__( 'Move section %d up', 'university-theme' ),
													index + 1
												) }
												onClick={ () => moveSection( index, -1 ) }
											>
												{ __( 'Move Up', 'university-theme' ) }
											</button>
											<button
												type="button"
												className="university-pm__btn university-pm__btn--sm"
												disabled={ index === sections.length - 1 }
												aria-label={ sprintf(
													/* translators: %d: 1-based section index. */
													__( 'Move section %d down', 'university-theme' ),
													index + 1
												) }
												onClick={ () => moveSection( index, 1 ) }
											>
												{ __( 'Move Down', 'university-theme' ) }
											</button>
											<button
												type="button"
												className="university-pm__btn university-pm__btn--sm university-pm__btn--danger"
												aria-label={ sprintf(
													/* translators: %d: 1-based section index. */
													__( 'Remove section %d', 'university-theme' ),
													index + 1
												) }
												onClick={ () => removeSection( section.uid ) }
											>
												{ __( 'Remove', 'university-theme' ) }
											</button>
										</div>
									</div>

									{ ! section.collapsed && (
										<div className="university-pm__card-body">
											<div className="university-pm__field">
												<label
													className="university-pm__label"
													htmlFor={ `${ section.uid }-title` }
												>
													{ __( 'Section Title', 'university-theme' ) }
													<span className="university-pm__required" aria-hidden="true">*</span>
												</label>
												<input
													id={ `${ section.uid }-title` }
													type="text"
													className={ `university-pm__input${ showTitleError ? ' is-invalid' : '' }` }
													value={ section.title }
													placeholder={ __( 'e.g. Course Overview', 'university-theme' ) }
													aria-required="true"
													aria-invalid={ Boolean( showTitleError ) }
													onChange={ ( event ) =>
														updateSectionField( section.uid, 'title', event.target.value )
													}
													onBlur={ () => markTouched( `${ section.uid }-title` ) }
												/>
												{ showTitleError && (
													<p className="university-pm__error" role="alert">
														{ errors.title }
													</p>
												) }
											</div>

											<div className="university-pm__field">
												<label
													className="university-pm__label"
													htmlFor={ `${ section.uid }-description` }
												>
													{ __( 'Section Description', 'university-theme' ) }
													<span className="university-pm__required" aria-hidden="true">*</span>
												</label>
												<textarea
													id={ `${ section.uid }-description` }
													className={ `university-pm__textarea${ showDescError ? ' is-invalid' : '' }` }
													value={ section.description }
													placeholder={ __( 'Enter section content...', 'university-theme' ) }
													aria-required="true"
													aria-invalid={ Boolean( showDescError ) }
													onChange={ ( event ) =>
														updateSectionField( section.uid, 'description', event.target.value )
													}
													onBlur={ () => markTouched( `${ section.uid }-description` ) }
												/>
												{ showDescError && (
													<p className="university-pm__error" role="alert">
														{ errors.description }
													</p>
												) }
											</div>

											<div className="university-pm__field">
												<span className="university-pm__label">
													{ __( 'Section Image (Optional)', 'university-theme' ) }
												</span>
												<div className="university-pm__media-box">
													{ section.image_url ? (
														<div className="university-pm__media-preview">
															<img
																src={ section.image_url }
																alt={ displayTitle }
															/>
														</div>
													) : null }

													<div className="university-pm__media-actions">
														<button
															type="button"
															className="university-pm__btn"
															onClick={ () => openMediaLibrary( section.uid ) }
														>
															{ section.image_id > 0 || section.image_url
																? __( 'Replace Image', 'university-theme' )
																: __( 'Select Image', 'university-theme' ) }
														</button>
														{ ( section.image_id > 0 || section.image_url ) && (
															<button
																type="button"
																className="university-pm__btn university-pm__btn--danger"
																onClick={ () => removeSectionImage( section.uid ) }
															>
																{ __( 'Remove Image', 'university-theme' ) }
															</button>
														) }
													</div>
												</div>
											</div>
										</div>
									) }
								</div>
							);
						} ) }
					</div>
				) }
			</div>
		</div>
	);
}

/**
 * Mount the Program Meta React application once the DOM is ready.
 */
function mountProgramMetaApp() {
	const rootElement = document.getElementById( 'university-program-meta-root' );
	if ( ! rootElement ) {
		return;
	}

	const initialData = parseInitialMeta( rootElement );
	const app = <ProgramMetaApp initialData={ initialData } />;

	if ( typeof createRoot === 'function' ) {
		createRoot( rootElement ).render( app );
	} else if ( typeof render === 'function' ) {
		render( app, rootElement );
	}
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mountProgramMetaApp );
} else {
	mountProgramMetaApp();
}
