/**
 * Edits the results of a race.
 *
 * Written without JSX, so that the repository needs no build step.
 */
( function ( wp ) {
	const { speak } = wp.a11y;
	const {
		BlockControls,
		InspectorControls,
		store: blockEditorStore,
		useBlockProps,
	} = wp.blockEditor;
	const { registerBlockType } = wp.blocks;
	const {
		Button,
		CheckboxControl,
		PanelBody,
		Placeholder,
		TextareaControl,
		TextControl,
		ToggleControl,
		ToolbarButton,
		ToolbarDropdownMenu,
		ToolbarGroup,
	} = wp.components;
	const { useMergeRefs, useRefEffect } = wp.compose;
	const { useDispatch, useSelect } = wp.data;
	const { createElement: el, Fragment, useEffect, useRef, useState } = wp.element;
	const { decodeEntities } = wp.htmlEntities;
	const { __, _n, sprintf } = wp.i18n;
	const { store: noticesStore } = wp.notices;
	const { Path, SVG } = wp.primitives;
	const {
		fillCells,
		getCells,
		getPositions,
		isByClass,
		isList,
		isShown,
		readResults,
		setState,
		tidyRow,
		toText,
	} = window.gaffrRacing;
	// "columns" are in the language of the user, and "headings" in that of the site.
	const {
		attributes,
		columns: { name: NAME, ...LABELS },
		headings: HEADINGS,
		states: STATES,
	} = window.gaffrRacingData;
	const ServerSideRender =
		wp.serverSideRender.ServerSideRender ?? wp.serverSideRender;

	const TEXT = [ 'crew', 'class', 'team', 'car', 'penalty' ];

	const icon = ( d ) =>
		el(
			SVG,
			{
				viewBox: '0 0 24 24',
				xmlns: 'http://www.w3.org/2000/svg',
				style: { fill: 'none' },
				stroke: 'currentColor',
				strokeWidth: 1.5,
			},
			el( Path, { d } )
		);
	const blockIcon = icon(
		'M6.75 20V4.75h11.5v8.5H6.75M12.5 4.75v8.5M6.75 9h11.5M11 17.5h8'
	);
	const tableIcon = icon(
		'M4.75 6A1.25 1.25 0 0 1 6 4.75h12A1.25 1.25 0 0 1 19.25 6v12A1.25 1.25 0 0 1 18 19.25H6A1.25 1.25 0 0 1 4.75 18zM5 9.5h14M5 14.25h14M10 9.5v9.75'
	);
	const stateIcon = icon(
		'M6.87 6.87 17.13 17.13M4.75 12a7.25 7.25 0 1 0 14.5 0 7.25 7.25 0 1 0-14.5 0Z'
	);

	// What somebody without unfiltered_html saves has HTML entities.
	const decode = ( value ) =>
		typeof value === 'string' && value.includes( '&' )
			? decodeEntities( value )
			: value ?? '';

	const getLabel = ( attributes, key ) =>
		toText( decode( attributes.labels?.[ key ] ) ) || HEADINGS[ key ];

	const getOn = ( { columns } ) =>
		Object.keys( LABELS ).filter( ( key ) => columns.includes( key ) );

	// Headings are saved, so that they are there without this plugin, and do not depend on
	// who opens the editor.
	const withLabels = ( attributes ) => ( {
		...attributes,
		labels: Object.fromEntries(
			[ 'name', ...getOn( attributes ) ].map( ( key ) => [
				key,
				getLabel( attributes, key ),
			] )
		),
	} );

	/**
	 * Get the columns that can be typed in, from the position on.
	 *
	 * @param {Object} attributes Block attributes.
	 * @return {string[]} Keys of a row.
	 */
	const getKeys = ( attributes ) => {
		const on = getOn( attributes );
		const first = on.filter( ( key ) =>
			[ 'change', 'number' ].includes( key )
		);
		return [
			isByClass( attributes.rows, attributes.groupByClass )
				? 'classPosition'
				: 'position',
			...first,
			'name',
			...on.filter( ( key ) => ! first.includes( key ) ),
		];
	};

	const getCellLabel = ( attributes, key ) =>
		[ 'position', 'classPosition' ].includes( key )
			? __( 'Position', 'gaffr-racing' )
			: getLabel( attributes, key );

	function NewResults( { onCreate, onText } ) {
		const [ count, setCount ] = useState( '10' );
		return el(
			Placeholder,
			{
				icon: blockIcon,
				label: __( 'Race Results', 'gaffr-racing' ),
				instructions: __(
					'Paste a table with its headings from a spreadsheet or a web page, or start with an empty one.',
					'gaffr-racing'
				),
			},
			el(
				'form',
				{
					className: 'gaffr-racing-results__new',
					onSubmit: ( event ) => {
						event.preventDefault();
						onCreate(
							Math.min( 200, Math.max( 1, parseInt( count, 10 ) || 10 ) )
						);
					},
				},
				el( TextareaControl, {
					label: __( 'Paste results here', 'gaffr-racing' ),
					rows: 2,
					value: '',
					onChange: onText,
				} ),
				el( TextControl, {
					__next40pxDefaultSize: true,
					type: 'number',
					min: 1,
					max: 200,
					label: __( 'Number of entries', 'gaffr-racing' ),
					value: count,
					onChange: setCount,
				} ),
				el(
					Button,
					{
						__next40pxDefaultSize: true,
						variant: 'primary',
						type: 'submit',
					},
					__( 'Create Table', 'gaffr-racing' )
				)
			)
		);
	}

	function Edit( { attributes, setAttributes, isSelected } ) {
		const { caption, columns, groupByClass, labels, note, rows } = attributes;
		const { createNotice } = useDispatch( noticesStore );
		const { __unstableMarkLastChangeAsPersistent: endUndoStep } =
			useDispatch( blockEditorStore );
		const isInPreview = useSelect(
			( select ) => select( blockEditorStore ).getSettings().isPreviewMode,
			[]
		);
		const [ isPreview, setIsPreview ] = useState( false );
		const [ active, setActive ] = useState( 0 );
		const node = useRef();
		const nextCell = useRef( null );
		const isNewStep = useRef( true );
		const current = Math.min( active, rows.length - 1 );
		const keys = getKeys( attributes );
		const positions = getPositions( rows, groupByClass );

		// The editor joins changes of the same attributes into one step of undo, and here all
		// cells are in one attribute. So a cell and a change of the rows start a new step.
		const startStep = () => {
			isNewStep.current = true;
		};
		const set = ( next ) => {
			if ( isNewStep.current ) {
				endUndoStep();
				isNewStep.current = false;
			}
			setAttributes( next );
		};
		const change = ( next ) =>
			set( {
				...next,
				labels: withLabels( { ...attributes, ...next } ).labels,
			} );
		const changeAtOnce = ( next ) => {
			startStep();
			change( next );
			startStep();
		};
		const replaceRow = ( index, next ) =>
			rows.map( ( row, at ) => ( at === index ? next : row ) );
		const focus = ( row, key ) => {
			nextCell.current = row + '.' + key;
		};

		useEffect( () => {
			if ( nextCell.current ) {
				node.current
					?.querySelector(
						'[data-cell="' + nextCell.current + '"]'
					)
					?.focus();
				nextCell.current = null;
			}
		} );

		const say = ( text, type = 'info' ) =>
			createNotice( type, text, {
				id: 'gaffr-racing-paste',
				type: 'snackbar',
			} );

		const replaceBy = ( cells ) => {
			const results = readResults( cells, {
				...LABELS,
				name: NAME,
				...HEADINGS,
				...labels,
			} );
			if ( ! results ) {
				return false;
			}
			changeAtOnce( {
				rows: results.rows,
				columns: results.columns,
				labels: { ...labels, ...results.labels },
				groupByClass:
					results.isGrouped ||
					( groupByClass && results.columns.includes( 'class' ) ),
			} );
			const count = sprintf(
				/* translators: %d: number of rows. */
				_n(
					'%d entry pasted.',
					'%d entries pasted.',
					results.rows.length,
					'gaffr-racing'
				),
				results.rows.length
			);
			say(
				results.ignored.length
					? count +
							' ' +
							sprintf(
								/* translators: %s: headings of a table, such as "Speed, Tires". */
								__( 'Left out: %s.', 'gaffr-racing' ),
								results.ignored.join( ', ' )
							)
					: count
			);
			return true;
		};
		const askForHeadings = () =>
			say(
				__(
					'It is not clear what the columns are. Add a row of headings, such as Pos, Driver, Team and Time, and paste again.',
					'gaffr-racing'
				),
				'error'
			);

		const onPaste = ( event ) => {
			const { clipboardData, target } = event;
			const html = clipboardData.getData( 'text/html' );
			const [ row, key ] = target.dataset?.cell?.split( '.' ) ?? [];
			// Copied blocks are for the editor.
			const cells = html.includes( '<!-- wp:' )
				? null
				: getCells( html, clipboardData.getData( 'text/plain' ) );
			if ( ! cells || ( ! key && isList( cells ) ) ) {
				if ( target.matches( 'input, textarea' ) ) {
					event.stopPropagation();
				}
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			if ( replaceBy( cells ) ) {
				return;
			}
			const next =
				key &&
				fillCells(
					rows,
					cells,
					Number( row ),
					keys.slice( keys.indexOf( key ) )
				);
			if ( next ) {
				changeAtOnce( { rows: next } );
			} else {
				askForHeadings();
			}
		};
		const paste = useRef();
		paste.current = onPaste;
		// Before the editor gets it, which would add a Table block.
		const pasteRef = useRefEffect( ( element ) => {
			const listener = ( event ) => paste.current( event );
			element.addEventListener( 'paste', listener );
			return () => element.removeEventListener( 'paste', listener );
		}, [] );
		const blockProps = useBlockProps( {
			ref: useMergeRefs( [ node, pasteRef ] ),
		} );

		const insertRow = ( index ) => {
			const next = [ ...rows ];
			const near = rows[ Math.min( index, rows.length - 1 ) ];
			next.splice(
				index,
				0,
				groupByClass && near?.class ? { class: near.class } : {}
			);
			changeAtOnce( { rows: next } );
			setActive( index );
			focus( index, 'name' );
		};
		const moveRow = ( by ) => {
			const next = [ ...rows ];
			const [ row ] = next.splice( current, 1 );
			next.splice( current + by, 0, row );
			changeAtOnce( { rows: next } );
			setActive( current + by );
			focus( current + by, 'name' );
			speak(
				sprintf(
					/* translators: %d: number of a row. */
					__( 'Moved to row %d.', 'gaffr-racing' ),
					current + by + 1
				)
			);
		};
		const removeRow = () => {
			changeAtOnce( {
				rows: rows.filter( ( _, index ) => index !== current ),
			} );
			focus( Math.max( 0, current - 1 ), 'name' );
		};

		const onKeyDown = ( event, index, key ) => {
			const by = { Enter: 1, ArrowDown: 1, ArrowUp: -1 }[ event.key ];
			if ( ! by || event.nativeEvent.isComposing ) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			if ( rows[ index + by ] ) {
				node.current
					.querySelector(
						'[data-cell="' + ( index + by ) + '.' + key + '"]'
					)
					.focus();
			} else if ( event.key === 'Enter' ) {
				insertRow( index + 1 );
			}
		};

		if ( ! rows.length ) {
			return el(
				'div',
				blockProps,
				el( NewResults, {
					onCreate: ( count ) => {
						change( {
							rows: Array.from( { length: count }, () => ( {} ) ),
						} );
						focus( 0, 'name' );
					},
					onText: ( text ) => {
						const cells = getCells( '', text );
						if ( ! cells || ! replaceBy( cells ) ) {
							askForHeadings();
						}
					},
				} )
			);
		}

		const row = rows[ current ] ?? {};
		const state = Object.hasOwn( STATES, toText( row.state ) )
			? row.state
			: '';
		const getItem = ( title, onClick, isDisabled = false ) => ( {
			title,
			onClick,
			isDisabled,
		} );
		const controls = el(
			BlockControls,
			null,
			! isPreview &&
				el(
					ToolbarGroup,
					null,
					el( ToolbarDropdownMenu, {
						icon: tableIcon,
						label: __( 'Edit table', 'gaffr-racing' ),
						controls: [
							[
								getItem(
									__( 'Insert row before', 'gaffr-racing' ),
									() => insertRow( current )
								),
								getItem(
									__( 'Insert row after', 'gaffr-racing' ),
									() => insertRow( current + 1 )
								),
							],
							[
								getItem(
									__( 'Move row up', 'gaffr-racing' ),
									() => moveRow( -1 ),
									current === 0
								),
								getItem(
									__( 'Move row down', 'gaffr-racing' ),
									() => moveRow( 1 ),
									current === rows.length - 1
								),
							],
							[
								getItem(
									__( 'Delete row', 'gaffr-racing' ),
									removeRow
								),
							],
						],
					} ),
					el( ToolbarDropdownMenu, {
						icon: stateIcon,
						label: __( 'Change status', 'gaffr-racing' ),
						controls: [
							[ '', [ '', __( 'Finished', 'gaffr-racing' ) ] ],
							...Object.entries( STATES ),
						].map( ( [ key, [ , title ] ] ) => ( {
							title,
							role: 'menuitemradio',
							isActive: state === key,
							onClick: () =>
								changeAtOnce( {
									rows: replaceRow( current, setState( row, key ) ),
								} ),
						} ) ),
					} )
				),
			el(
				ToolbarGroup,
				null,
				el(
					ToolbarButton,
					{
						isPressed: isPreview,
						onClick: () => setIsPreview( ! isPreview ),
					},
					__( 'Preview', 'gaffr-racing' )
				)
			)
		);

		const settings = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Columns', 'gaffr-racing' ) },
				Object.keys( LABELS ).map( ( key ) =>
					el( CheckboxControl, {
						key,
						label: getLabel( attributes, key ),
						checked: columns.includes( key ),
						onChange: ( isOn ) =>
							change( {
								columns: isOn
									? [ ...columns, key ]
									: columns.filter( ( other ) => other !== key ),
							} ),
						help:
							key === 'change'
								? __(
										'Counted from the grid. Type +2, -1 or 0 to say something else.',
										'gaffr-racing'
								  )
								: undefined,
					} )
				)
			),
			el(
				PanelBody,
				{ title: __( 'Classes', 'gaffr-racing' ) },
				el( ToggleControl, {
					label: __( 'Rank each class by itself', 'gaffr-racing' ),
					help: __(
						'Divides the table by class, with a position in each one.',
						'gaffr-racing'
					),
					checked: groupByClass,
					onChange: ( isOn ) =>
						change( {
							groupByClass: isOn,
							columns:
								isOn && ! columns.includes( 'class' )
									? [ ...columns, 'class' ]
									: columns,
						} ),
				} )
			)
		);

		if ( isPreview ) {
			return el(
				Fragment,
				null,
				controls,
				settings,
				el(
					'div',
					{
						...blockProps,
						// The colors, padding and borders are on the block inside.
						style: undefined,
						className: blockProps.className
							.split( ' ' )
							.filter( ( name ) => ! /^(has-|wp-block-gaffr)/.test( name ) )
							.join( ' ' ),
					},
					el( ServerSideRender, {
						block: 'gaffr-racing/results',
						attributes,
						httpMethod: 'POST',
					} )
				)
			);
		}

		const sizes = Object.fromEntries(
			keys.map( ( key ) => [
				key,
				Math.min(
					key === 'crew' ? 30 : 24,
					Math.max(
						[ 'position', 'classPosition', 'change' ].includes( key )
							? 3
							: getCellLabel( attributes, key ).length,
						...rows.map( ( item ) => toText( item[ key ] ).length ),
						3
					)
				),
			] )
		);

		return el(
			Fragment,
			null,
			controls,
			settings,
			el(
				'div',
				blockProps,
				el( 'input', {
					className:
						'gaffr-racing-results__caption gaffr-racing-results__input',
					type: 'text',
					'aria-label': __( 'Title', 'gaffr-racing' ),
					placeholder: __( 'Results', 'gaffr-racing' ),
					value: decode( caption ),
					disabled: isInPreview,
					onFocus: startStep,
					onChange: ( event ) => set( { caption: event.target.value } ),
				} ),
				el( 'input', {
					className:
						'gaffr-racing-results__note gaffr-racing-results__input',
					type: 'text',
					'aria-label': __( 'Note', 'gaffr-racing' ),
					placeholder: __(
						'What these results are, such as After stage 4',
						'gaffr-racing'
					),
					value: decode( note ),
					disabled: isInPreview,
					onFocus: startStep,
					onChange: ( event ) => set( { note: event.target.value } ),
				} ),
				el(
					'div',
					{ className: 'gaffr-racing-results__scroll' },
					el(
						'table',
						{ className: 'gaffr-racing-results__table' },
						el(
							'thead',
							null,
							el(
								'tr',
								null,
								keys.map( ( key ) =>
									el(
										'th',
										{
											key,
											scope: 'col',
											className:
												'gaffr-racing-results__' +
												key +
												( TEXT.includes( key )
													? ' is-text'
													: '' ),
										},
										[
											'position',
											'classPosition',
											'change',
										].includes( key )
											? el(
													'span',
													{ className: 'gaffr-racing-hidden' },
													getCellLabel( attributes, key )
											  )
											: el( 'input', {
													className:
														'gaffr-racing-results__input',
													type: 'text',
													'aria-label': sprintf(
														/* translators: %s: heading, such as Team. */
														__( 'Heading: %s', 'gaffr-racing' ),
														getLabel( attributes, key )
													),
													size: sizes[ key ],
													placeholder: HEADINGS[ key ],
													value: decode( labels[ key ] ),
													disabled: isInPreview,
													onFocus: startStep,
													onChange: ( event ) =>
														set( {
															labels: {
																...labels,
																[ key ]: event.target.value,
															},
														} ),
											  } )
									)
								)
							)
						),
						el(
							'tbody',
							null,
							rows.map( ( item, index ) =>
								el(
									'tr',
									{
										key: index,
										className:
											isSelected && index === current
												? 'is-current'
												: undefined,
									},
									keys.map( ( key ) => {
										const isPosition = [
											'position',
											'classPosition',
										].includes( key );
										const automatic = isPosition
											? positions[ index ] ||
											  STATES[ item.state ]?.[ 0 ]
											: '';
										return el(
											'td',
											{
												key,
												className:
													'gaffr-racing-results__' +
													( isPosition ? 'position' : key ) +
													( TEXT.includes( key ) ? ' is-text' : '' ),
											},
											el( 'input', {
												className: 'gaffr-racing-results__input',
												type: 'text',
												'data-cell': index + '.' + key,
												'aria-label': sprintf(
													/* translators: 1: heading, such as Team, 2: number of a row. */
													__( '%1$s, row %2$d', 'gaffr-racing' ),
													getCellLabel( attributes, key ),
													index + 1
												),
												size: sizes[ key ],
												placeholder: automatic || '–',
												// Not trimmed, or a space at the end could not be typed.
												value: decode( item[ key ] ),
												disabled: isInPreview,
												onFocus: () => {
													startStep();
													setActive( index );
												},
												onBlur: () => {
													const tidy = tidyRow( item );
													if (
														JSON.stringify( tidy ) !==
														JSON.stringify( item )
													) {
														change( {
															rows: replaceRow( index, tidy ),
														} );
													}
												},
												onKeyDown: ( event ) =>
													onKeyDown( event, index, key ),
												onChange: ( event ) =>
													change( {
														rows: replaceRow( index, {
															...item,
															[ key ]:
																event.target.value || undefined,
														} ),
													} ),
											} ),
											key === 'name' &&
												item.state &&
												toText( item[ keys[ 0 ] ] ) &&
												el(
													'span',
													{ className: 'gaffr-racing-results__state' },
													STATES[ item.state ]?.[ 0 ]
												)
										);
									} )
								)
							)
						)
					)
				)
			)
		);
	}

	/**
	 * Save a plain table, which is what a post has left without this plugin.
	 *
	 * With the plugin it is never printed. It uses only what is in the attributes, and no
	 * translations, so that it is the same for everyone who opens the post.
	 *
	 * @param {Object} props
	 * @param {Object} props.attributes Block attributes.
	 */
	function save( { attributes } ) {
		const { columns, groupByClass, labels, rows } = attributes;
		const shown = rows.filter( isShown );
		if ( ! shown.length ) {
			return null;
		}
		const text = ( value ) => toText( decode( value ) );
		const title = [ attributes.caption, attributes.note ]
			.map( text )
			.filter( Boolean )
			.join( '. ' );
		const keys = Object.keys( {
			number: 1,
			name: 1,
			crew: 1,
			class: 1,
			team: 1,
			car: 1,
			grid: 1,
			part1: 1,
			part2: 1,
			part3: 1,
			part4: 1,
			part5: 1,
			laps: 1,
			time: 1,
			gap: 1,
			interval: 1,
			pits: 1,
			best: 1,
			penalty: 1,
			points: 1,
		} ).filter( ( key ) => key === 'name' || columns.includes( key ) );
		const positions = getPositions( shown, groupByClass );
		return el(
			'figure',
			useBlockProps.save(),
			el(
				'table',
				null,
				el(
					'thead',
					null,
					el(
						'tr',
						null,
						el( 'th', null ),
						keys.map( ( key ) =>
							el( 'th', { key }, text( labels[ key ] ) )
						)
					)
				),
				el(
					'tbody',
					null,
					shown.map( ( row, index ) =>
						el(
							'tr',
							{ key: index },
							el(
								'td',
								null,
								text( positions[ index ] ) ||
									toText( row.state ).toUpperCase()
							),
							keys.map( ( key ) =>
								el( 'td', { key }, text( row[ key ] ) )
							)
						)
					)
				)
			),
			title ? el( 'figcaption', null, title ) : null
		);
	}

	registerBlockType( 'gaffr-racing/results', {
		icon: blockIcon,
		edit: Edit,
		save,
		// Written by a script or a pattern, without the plain table. Saving the post adds it.
		deprecated: [ { attributes, save: () => null, migrate: withLabels } ],
	} );
} )( window.wp );
