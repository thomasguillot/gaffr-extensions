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
		countPoints,
		fillCells,
		getCar,
		getCells,
		getPositions,
		hidesPoints,
		isByClass,
		isList,
		isShown,
		mergeResults,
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

	const { useFollower } = window.gaffr;

	const NAME_OF_BLOCK = 'gaffr-racing/results';

	// What an editor can change without saving the post. See includes/follow.php.
	const FIELDS = [
		'caption',
		'note',
		'total',
		'rows',
		'columns',
		'labels',
		'groupByClass',
		'lostPoints',
	];

	// What the live blog counts. See includes/sport.php.
	const TOTALS = {
		lap: __( 'Laps in total', 'gaffr-racing' ),
		hour: __( 'Hours in total', 'gaffr-racing' ),
		stage: __( 'Stages in total', 'gaffr-racing' ),
	};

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
	const sourceIcon = icon(
		'M11 7h9M4 12.5h16M4 17.5h10M4.75 7a1.75 1.75 0 1 0 3.5 0 1.75 1.75 0 1 0-3.5 0Z'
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

	const pick = ( attributes ) =>
		Object.fromEntries( FIELDS.map( ( key ) => [ key, attributes[ key ] ] ) );

	// PHP writes an empty object as a list.
	const readFields = ( fields ) => ( {
		...fields,
		rows: ( fields.rows ?? [] ).map( ( row ) => ( { ...row } ) ),
		labels: { ...fields.labels },
	} );

	const dropPoints = ( rows ) => rows.map( ( { points, ...row } ) => row );

	const hasSameTable = ( first, second ) =>
		[ 'rows', 'columns', 'groupByClass' ].every(
			( key ) =>
				JSON.stringify( first[ key ] ) === JSON.stringify( second[ key ] )
		);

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
					label: __( 'Number of rows', 'gaffr-racing' ),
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

	const getDraftKey = ( postId, liveblogId ) =>
		'gaffr-racing-draft-' + postId + '-' + liveblogId;

	function readDraft( key ) {
		try {
			return JSON.parse( window.localStorage.getItem( key ) );
		} catch {
			return null;
		}
	}

	function writeDraft( key, draft ) {
		try {
			if ( draft && ! draft.now.isStart ) {
				window.localStorage.setItem(
					key,
					JSON.stringify( { ...draft, past: draft.past.slice( 0, 1 ), future: [] } )
				);
			} else {
				window.localStorage.removeItem( key );
			}
		} catch {
			// Private browsing or a full disk: the warning before leaving is still there.
		}
	}

	/**
	 * Keeps what is changed in a table that follows a live blog until it is published, also
	 * when the page is loaded again.
	 *
	 * Without a live blog, and until it has started, changes go into the post.
	 *
	 * @param {Object} props Props of the block.
	 * @return {Object} `attributes` that show now, `set( next, more )` to change some,
	 *                  `startStep()` for undo, and what the bar above the table needs.
	 */
	function useResults( { attributes: saved, setAttributes, clientId, context } ) {
		const {
			__unstableMarkLastChangeAsPersistent: endUndoStep,
			__unstableMarkNextChangeAsNotPersistent: joinUndoStep,
		} = useDispatch( blockEditorStore );
		const latest = useRef();
		latest.current = saved;
		const isNewStep = useRef( true );
		const [ drafts, setDrafts ] = useState( {} );
		const getDraft = ( id ) => {
			const key = getDraftKey( context.postId, id );
			return id ? ( key in drafts ? drafts[ key ] : readDraft( key ) ) : null;
		};
		const hasStarted = ( { state, status } ) =>
			!! state &&
			( status !== 'not-started' ||
				state.isUpdated ||
				! hasSameTable(
					readFields( state.attributes ),
					readFields( state.before )
				) );
		// Typed before the start, and not saved with the post since.
		const isTypedBefore = ( live ) =>
			hasStarted( live ) &&
			! live.state.isUpdated &&
			! live.isKept &&
			! hasSameTable( saved, readFields( live.state.before ) );

		const follower = useFollower( {
			name: NAME_OF_BLOCK,
			clientId,
			postId: context.postId,
			attributes: saved,
			keep: ( fields ) => {
				const kept = readFields( fields );
				const before = pick( latest.current );
				joinUndoStep();
				setAttributes( kept );
				return () => {
					if ( hasSameTable( latest.current, kept ) ) {
						joinUndoStep();
						setAttributes( before );
					}
				};
			},
			isEditing: ( live ) => {
				const draft = getDraft( live.liveblogId );
				return ( !! draft && ! draft.now.isStart ) || isTypedBefore( live );
			},
		} );
		const { liveblogId, state } = follower;
		const isLive = hasStarted( follower );
		const isUnsaved = isTypedBefore( follower );
		const current = state && readFields( state.attributes );
		const draft = getDraft( liveblogId );
		const setDraft = ( next ) => {
			const key = getDraftKey( context.postId, liveblogId );
			setDrafts( { ...drafts, [ key ]: next } );
			writeDraft( key, next );
		};
		let changes = null;
		if ( isLive && draft && ! draft.now.isStart ) {
			changes = draft;
		} else if ( isUnsaved ) {
			changes = {
				from: state,
				now: { fields: pick( saved ), missing: [], stillOut: [], note: '' },
				past: [],
				future: [],
			};
		}
		const attributes = {
			...saved,
			// After the end the block itself has it, maybe with a correction.
			...( changes
				? changes.now.fields
				: isLive && follower.kept !== 'block' && current ),
		};
		const hasChanges = !! changes;

		useEffect( () => {
			if ( ! hasChanges ) {
				return;
			}
			const warn = ( event ) => {
				event.preventDefault();
				event.returnValue = true;
			};
			window.addEventListener( 'beforeunload', warn );
			return () => window.removeEventListener( 'beforeunload', warn );
		}, [ hasChanges ] );

		// "more" is what the bar says about a pasted order: `missing` cars, and a `note`.
		const set = ( next, more ) => {
			const startsStep = isNewStep.current;
			isNewStep.current = false;
			if ( ! isLive ) {
				if ( startsStep ) {
					endUndoStep();
				}
				setAttributes( next );
				return;
			}
			const { from, now, past } = changes ?? {
				from: { version: state.version, asOf: state.asOf },
				now: {
					fields: pick( attributes ),
					missing: [],
					stillOut: [],
					note: '',
					isStart: true,
				},
				past: [],
			};
			setDraft( {
				from,
				now: {
					missing: now.missing,
					stillOut: now.stillOut,
					note: now.note,
					...more,
					fields: { ...now.fields, ...next },
				},
				past: startsStep || ! changes ? [ ...past, now ] : past,
				future: [],
			} );
		};
		const step = ( back ) => {
			const [ from, to ] = back ? [ 'past', 'future' ] : [ 'future', 'past' ];
			const steps = ( changes ?? draft )[ from ];
			isNewStep.current = true;
			setDraft( {
				...( changes ?? draft ),
				now: steps.at( -1 ),
				[ from ]: steps.slice( 0, -1 ),
				[ to ]: [ ...( changes ?? draft )[ to ], ( changes ?? draft ).now ],
			} );
		};

		return {
			...follower,
			attributes,
			set,
			startStep: () => {
				isNewStep.current = true;
			},
			isFollowing: !! liveblogId,
			isLive,
			hasChanges,
			missing: changes?.now.missing ?? [],
			stillOut: changes?.now.stillOut ?? [],
			note: changes?.now.note ?? '',
			isOutdated: hasChanges && changes.from.version !== state.version,
			hasNewEntries: hasChanges && state.asOf[ 1 ] > changes.from.asOf[ 1 ],
			canUndo: !! changes?.past.length,
			canRedo: isLive && !! ( changes ?? draft )?.future.length,
			undo: () => step( true ),
			redo: () => step( false ),
			discard: () => {
				setDraft( null );
				if ( isUnsaved ) {
					setAttributes( readFields( state.before ) );
				}
			},
			update: async ( isForced ) => {
				const failure = await follower.publish(
					changes.now.fields,
					changes.from,
					isForced
				);
				if ( ! failure ) {
					setDraft( null );
				}
				return failure;
			},
			choose: ( id ) => {
				follower.follow( id );
				if ( ! id ) {
					// Also what is not published yet.
					setAttributes( pick( attributes ) );
					setDraft( null );
				}
			},
		};
	}

	function SourceMenu( { liveblogs, liveblogId, choose } ) {
		if ( ! liveblogs.length ) {
			return null;
		}
		const getChoice = ( id, title ) => ( {
			title,
			role: 'menuitemradio',
			isActive: liveblogId === id,
			onClick: () => liveblogId !== id && choose( id ),
		} );
		return el(
			ToolbarGroup,
			null,
			el( ToolbarDropdownMenu, {
				icon: sourceIcon,
				label: __( 'Change source', 'gaffr-racing' ),
				controls: [
					getChoice( '', __( 'Entered manually', 'gaffr-racing' ) ),
					...liveblogs.map( ( id, index ) =>
						getChoice(
							id,
							liveblogs.length > 1
								? sprintf(
										/* translators: %d: which live blog in the post. */
										__( 'Live blog %d', 'gaffr-racing' ),
										index + 1
								  )
								: __( 'Live blog', 'gaffr-racing' )
						)
					),
				],
			} )
		);
	}

	/**
	 * Says that the table follows a live blog, and publishes changes to it.
	 *
	 * @param {Object}   props
	 * @param {Object}   props.results   See useResults().
	 * @param {Function} props.onSave    Publishes. Gets whether to overwrite newer changes.
	 * @param {Function} props.onMissing Decides about cars that a pasted order does not have.
	 *                                   Gets a state, or nothing to remove them.
	 * @param {Function} props.onBack    Lets cars that were out run again.
	 * @param {Function} props.onCorrection Answers whether a corrected entry changes the
	 *                                   final results.
	 */
	function LiveBar( { results, onSave, onMissing, onBack, onCorrection } ) {
		const {
			attributes,
			correction,
			hasChanges,
			isLive,
			isOutdated,
			isPublishing,
			kept,
			missing,
			state,
			stillOut,
		} = results;
		if ( ! results.isFollowing || ( ! state && ! results.status ) ) {
			return null;
		}
		const getButton = ( text, onClick, variant, isIdle = false ) =>
			el(
				Button,
				{
					__next40pxDefaultSize: true,
					variant,
					isBusy: isPublishing,
					disabled: isPublishing || isIdle,
					accessibleWhenDisabled: true,
					onClick,
				},
				text
			);
		const list = ( names ) =>
			names.length > 6
				? sprintf(
						/* translators: 1: names of drivers, 2: number of others. */
						__( '%1$s and %2$d more', 'gaffr-racing' ),
						names.slice( 0, 5 ).join( ', ' ),
						names.length - 5
				  )
				: names.join( ', ' );
		let texts = [
			__(
				'These results follow the live blog. Fill in the grid or the running order. Once the live blog has started, its entries change them.',
				'gaffr-racing'
			),
		];
		let idle = __(
			'These results follow the live blog. You can also change them here, or paste a new running order.',
			'gaffr-racing'
		);
		const notSeen = __( 'Readers do not see your changes yet.', 'gaffr-racing' );
		// The buttons are there before a change, and the texts take turns in one place, or the
		// table would move away under the first letter that somebody types.
		const idleButtons = [
			getButton( __( 'Update Results', 'gaffr-racing' ), undefined, 'primary', true ),
			getButton( __( 'Discard Changes', 'gaffr-racing' ), undefined, 'tertiary', true ),
		];
		let buttons = [];
		if ( ! state ) {
			texts = [
				__(
					'Save the post, and these results follow the live blog.',
					'gaffr-racing'
				),
			];
		} else if ( hasChanges ) {
			texts = [
				isOutdated &&
					__(
						'Someone else has updated the results since you started. Entries count either way.',
						'gaffr-racing'
					),
				missing.length > 0 &&
					sprintf(
						/* translators: %s: names of drivers. */
						__(
							'Not in what you pasted, and still in the table: %s.',
							'gaffr-racing'
						),
						list( missing )
					),
				stillOut.length > 0 &&
					sprintf(
						/* translators: %s: names of drivers. */
						__( 'Still out, as before you pasted: %s.', 'gaffr-racing' ),
						list( stillOut )
					),
				results.note,
			];
			buttons = isOutdated
				? [
						getButton( __( 'Keep Mine', 'gaffr-racing' ), () => onSave( true ), 'primary' ),
						getButton( __( 'Use Theirs', 'gaffr-racing' ), results.discard, 'tertiary' ),
				  ]
				: [
						getButton( __( 'Update Results', 'gaffr-racing' ), () => onSave( false ), 'primary' ),
						missing.length > 0 &&
							getButton(
								__( 'Mark as Retired', 'gaffr-racing' ),
								() => onMissing( 'dnf' ),
								'secondary'
							),
						missing.length > 0 &&
							getButton(
								__( 'Remove from Table', 'gaffr-racing' ),
								() => onMissing(),
								'secondary'
							),
						stillOut.length > 0 &&
							getButton( __( 'Back in the Race', 'gaffr-racing' ), onBack, 'secondary' ),
						getButton( __( 'Discard Changes', 'gaffr-racing' ), results.discard, 'tertiary' ),
				  ];
		} else if ( correction ) {
			texts = [
				__( 'This changes the final results. Update them?', 'gaffr-racing' ),
				correction.isEdited &&
					__(
						'They were changed by hand after the end, and the update would replace that.',
						'gaffr-racing'
					),
			];
			buttons = [
				getButton( __( 'Update Results', 'gaffr-racing' ), () => onCorrection( true ), 'primary' ),
				getButton( __( 'Keep Them', 'gaffr-racing' ), () => onCorrection( false ), 'tertiary' ),
			];
		} else if ( isLive && results.status === 'ended' ) {
			texts = [];
			idle =
				{
					post: __(
						'The live blog has ended, and the post has these results. Later entries still count. If you correct an earlier one, you are asked here.',
						'gaffr-racing'
					),
					block: __(
						'The live blog has ended. Save the post to keep these results in it.',
						'gaffr-racing'
					),
				}[ kept ] ??
				__(
					'The live blog has ended, but these results are not in the post yet. Without this plugin, they would be gone.',
					'gaffr-racing'
				);
			buttons = kept
				? idleButtons
				: [ getButton( __( 'Keep in Post', 'gaffr-racing' ), results.keepNow, 'primary' ) ];
		} else if ( isLive ) {
			texts = [];
			buttons = idleButtons;
		}
		if ( isLive && attributes.columns.includes( 'points' ) && hidesPoints( attributes ) ) {
			texts.push(
				sprintf(
					/* translators: %d: number of cars. */
					__(
						'Readers do not see the points, because the order has changed. Paste the new ones, or type them for %d cars.',
						'gaffr-racing'
					),
					attributes.lostPoints
				)
			);
		}
		const turns = [
			idle,
			notSeen +
				' ' +
				( results.status === 'ended'
					? __(
							'Update the results, and then save the post to keep them in it.',
							'gaffr-racing'
					  )
					: __( 'You do not have to save the post.', 'gaffr-racing' ) ),
			notSeen +
				' ' +
				__(
					'Entries that came in since you started change your table when you update it.',
					'gaffr-racing'
				),
		];
		let turn = 0;
		if ( hasChanges ) {
			turn = results.hasNewEntries ? 2 : 1;
		}
		return el(
			'div',
			{ className: 'gaffr-racing-results__bar' },
			el(
				'div',
				{ className: 'gaffr-racing-results__texts' },
				isLive &&
					! isOutdated &&
					( hasChanges || ! correction ) &&
					el(
						'div',
						{ className: 'gaffr-racing-results__turns' },
						...turns.map( ( text, index ) =>
							el(
								'p',
								{
									key: index,
									className: index === turn ? 'is-shown' : undefined,
									'aria-hidden': index !== turn,
								},
								text
							)
						)
					),
				...[ ...texts, results.error ]
					.filter( Boolean )
					.map( ( text ) => el( 'p', { key: text }, text ) )
			),
			buttons.length > 0 &&
				el( 'div', { className: 'gaffr-racing-results__buttons' }, ...buttons )
		);
	}

	function Edit( props ) {
		const { isSelected } = props;
		const results = useResults( props );
		const { attributes, set, startStep } = results;
		const { caption, columns, groupByClass, labels, note, rows } = attributes;
		const { createNotice } = useDispatch( noticesStore );
		const isInPreview = useSelect(
			( select ) => select( blockEditorStore ).getSettings().isPreviewMode,
			[]
		);
		const [ isPreview, setIsPreview ] = useState( false );
		const [ active, setActive ] = useState( 0 );
		const node = useRef();
		const nextCell = useRef( null );
		const current = Math.min( active, rows.length - 1 );
		const keys = getKeys( attributes );
		const positions = getPositions( rows, groupByClass );

		// The editor joins changes of the same attributes into one step of undo, and here all
		// cells are in one attribute. So a cell and a change of the rows start a new step.
		const change = ( next, more ) =>
			set(
				{
					// All of them are typed again.
					...( next.rows &&
						attributes.lostPoints > 0 &&
						! hidesPoints( { ...attributes, ...next } ) && {
							lostPoints: 0,
						} ),
					...next,
					labels: withLabels( { ...attributes, ...next } ).labels,
				},
				more
			);
		const changeAtOnce = ( next, more ) => {
			startStep();
			change( next, more );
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

		const isAsked = !! results.correction;
		useEffect( () => {
			if ( isAsked ) {
				speak(
					__( 'This changes the final results. Update them?', 'gaffr-racing' )
				);
			}
		}, [ isAsked ] );

		const save = async ( isForced ) => {
			// The button goes away, and the focus would go with it.
			node.current.focus();
			const failure = await results.update( isForced );
			if ( ! failure ) {
				say( __( 'Results updated.', 'gaffr-racing' ) );
			} else if ( failure.code !== 'gaffr_follower_changed' ) {
				say( failure.message, 'error' );
			}
		};
		const onShortcut = ( event ) => {
			if ( ! results.isLive || ! ( event.metaKey || event.ctrlKey ) ) {
				return;
			}
			const isUndo =
				event.key.toLowerCase() === 'z' && ! event.shiftKey && results.canUndo;
			const isRedo =
				( ( event.key.toLowerCase() === 'z' && event.shiftKey ) ||
					event.key.toLowerCase() === 'y' ) &&
				results.canRedo;
			const isSave = event.key === 'Enter' && results.hasChanges;
			if ( isUndo || isRedo || isSave ) {
				event.preventDefault();
				event.stopPropagation();
			}
			if ( isUndo ) {
				results.undo();
			} else if ( isRedo ) {
				results.redo();
			} else if ( isSave && ! results.isPublishing ) {
				save( false );
			}
		};

		const say = ( text, type = 'info' ) =>
			createNotice( type, text, {
				id: 'gaffr-racing-paste',
				type: 'snackbar',
			} );

		const getLost = ( isLost, before ) =>
			isLost ? Math.max( before, countPoints( rows ) ) : before;

		const replaceBy = ( cells ) => {
			const pasted = readResults( cells, {
				...LABELS,
				name: NAME,
				...HEADINGS,
				...labels,
			} );
			if ( ! pasted ) {
				return false;
			}
			// During the race a new order comes into the table. Before that it is a new one.
			const isInto = results.isLive && rows.some( isShown );
			const merged = isInto && mergeResults( attributes, pasted );
			// Points of some cars only would be read as those of all.
			const isLost = !! merged && merged.cleared.includes( 'points' );
			const { cleared, missing, stillOut, backIn, ...next } = merged || {
				rows: pasted.rows,
				columns: pasted.columns,
				isGrouped: pasted.isGrouped,
				cleared: [],
				missing: [],
				stillOut: [],
				backIn: [],
			};
			const notes = [];
			if ( isInto && ! merged ) {
				notes.push(
					__(
						'Most of these drivers were not in the table, so the pasted one has replaced it.',
						'gaffr-racing'
					)
				);
			}
			if ( backIn.length ) {
				notes.push(
					sprintf(
						/* translators: %s: names of drivers. */
						__( 'Back in the race: %s.', 'gaffr-racing' ),
						backIn.join( ', ' )
					)
				);
			}
			const values = cleared.filter( ( key ) => key !== 'points' );
			if ( values.length ) {
				notes.push(
					sprintf(
						/* translators: %s: headings of a table, such as "Laps, Points". */
						__(
							'Cleared where they are no longer true: %s.',
							'gaffr-racing'
						),
						values.map( ( key ) => getLabel( attributes, key ) ).join( ', ' )
					)
				);
			}
			if ( pasted.ignored.length ) {
				notes.push(
					sprintf(
						/* translators: %s: headings of a table, such as "Speed, Tires". */
						__( 'Left out: %s.', 'gaffr-racing' ),
						pasted.ignored.join( ', ' )
					)
				);
			}
			changeAtOnce(
				{
					rows: isLost ? dropPoints( next.rows ) : next.rows,
					lostPoints: getLost(
						isLost,
						pasted.columns.includes( 'points' ) ? 0 : attributes.lostPoints
					),
					columns: next.columns,
					// A heading that was chosen says more than that of a timing page.
					labels: merged
						? { ...pasted.labels, ...labels }
						: { ...labels, ...pasted.labels },
					groupByClass:
						next.isGrouped ||
						( groupByClass && next.columns.includes( 'class' ) ),
				},
				{ missing, stillOut, note: notes.join( ' ' ) }
			);
			say(
				[
					sprintf(
						/* translators: %d: number of rows. */
						_n(
							'%d row pasted.',
							'%d rows pasted.',
							pasted.rows.length,
							'gaffr-racing'
						),
						pasted.rows.length
					),
					...notes,
				].join( ' ' )
			);
			return true;
		};
		const letBack = () => {
			node.current.focus();
			const isBack = ( row ) =>
				!! row.state && results.stillOut.includes( getCar( row ) );
			// The reason stood in for a time.
			const back = rows
				.filter( isBack )
				.map( ( { time, ...row } ) =>
					setState( /^[+\d]/.test( toText( time ) ) ? { ...row, time } : row, '' )
				);
			const others = rows.filter( ( row ) => ! isBack( row ) );
			changeAtOnce(
				{
					rows: [
						...others.filter( ( row ) => ! row.state ),
						...back,
						...others.filter( ( row ) => row.state ),
					],
				},
				{ stillOut: [] }
			);
		};
		const decideMissing = ( state ) => {
			node.current.focus();
			const isMissing = ( row ) => results.missing.includes( getCar( row ) );
			const others = rows.filter( ( row ) => ! isMissing( row ) );
			const out = rows
				.filter( isMissing )
				.map( ( { number, name, crew, class: group, team, car, grid, laps } ) =>
					tidyRow( {
						number,
						name,
						crew,
						class: group,
						team,
						car,
						grid,
						laps,
						state,
					} )
				);
			const isLost = !! state && countPoints( rows.filter( isMissing ) ) > 0;
			const tidy = ( list ) => ( isLost ? dropPoints( list ) : list );
			changeAtOnce(
				{
					lostPoints: getLost( isLost, attributes.lostPoints ),
					rows: state
						? [
								...tidy( others.filter( ( row ) => ! row.state ) ),
								...out,
								...tidy( others.filter( ( row ) => row.state ) ),
						  ]
						: others,
				},
				{ missing: [] }
			);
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
			onKeyDownCapture: onShortcut,
		} );
		const bar =
			! isInPreview && el( LiveBar, {
				results,
				onSave: save,
				onMissing: decideMissing,
				onBack: letBack,
				onCorrection: ( isWanted ) => {
					node.current.focus();
					Promise.resolve( results.answerCorrection( isWanted ) ).catch(
						( failure ) => say( failure.message, 'error' )
					);
				},
			} );
		const source = el( SourceMenu, results );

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
			if (
				! by ||
				event.metaKey ||
				event.ctrlKey ||
				event.nativeEvent.isComposing
			) {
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
				el( BlockControls, null, source ),
				bar,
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
			source,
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
						block: NAME_OF_BLOCK,
						attributes: { ...attributes, source: 'manual' },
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
				bar,
				TOTALS[ results.unit ] &&
					el(
						'label',
						{ className: 'gaffr-racing-results__total' },
						TOTALS[ results.unit ],
						el( 'input', {
							className: 'gaffr-racing-results__input',
							type: 'text',
							inputMode: 'numeric',
							maxLength: 4,
							size: 4,
							placeholder: '–',
							value: decode( attributes.total ),
							disabled: isInPreview,
							onFocus: startStep,
							onChange: ( event ) =>
								set( { total: event.target.value.replace( /\D/g, '' ) } ),
						} ),
						attributes.total &&
							results.count > 0 &&
							el(
								'strong',
								{
									// It holds its room, so that a click on a lap moves nothing.
									className:
										results.count > Number( attributes.total )
											? undefined
											: 'is-held',
									'aria-hidden':
										results.count <= Number( attributes.total ),
								},
								sprintf(
									/* translators: %d: number of a lap, hour or stage. */
									__( 'The live blog is at %d. One of the two is wrong.', 'gaffr-racing' ),
									results.count
								)
							)
					),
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
														// A time that is typed counts again, over an entry.
														rows: (
															key === 'best'
																? rows.map( ( { fastest, ...other } ) => other )
																: rows
														).map( ( other, at ) =>
															at !== index
																? other
																: {
															...other,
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
		} ).filter(
			( key ) =>
				key === 'name' ||
				( columns.includes( key ) &&
					shown.some( ( row ) => text( row[ key ] ) ) &&
					! ( key === 'points' && hidesPoints( attributes ) ) )
		);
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

	registerBlockType( NAME_OF_BLOCK, {
		icon: blockIcon,
		edit: Edit,
		save,
		// Written by a script or a pattern, without the plain table. Saving the post adds it.
		deprecated: [ { attributes, save: () => null, migrate: withLabels } ],
	} );
} )( window.wp );
