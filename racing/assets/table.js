/**
 * Reads results from a pasted table, and counts the positions.
 */
( function () {
	const STATES = {
		dnf: [ 'dnf', 'ret', 'retired', 'r', 'did not finish', 'abandoned' ],
		dns: [ 'dns', 'did not start', 'not started' ],
		dsq: [ 'dsq', 'dq', 'disqualified', 'ex', 'exc', 'excluded' ],
		nc: [ 'nc', 'not classified', 'unclassified' ],
		dnq: [ 'dnq', 'did not qualify', 'not qualified' ],
		wd: [ 'wd', 'withdrawn', 'withdrew' ],
		out: [ 'out', 'out for the day', 'restart', 'can restart' ],
	};

	// Headings that tables use, besides those of the block.
	const HEADINGS = {
		position: 'pos|position|p|rank|place|overall|pl',
		classPosition:
			'pic|class pos|class position|pos in class|position in class|cat pos',
		change: '+/-|gained|places gained|positions gained|change|movement',
		number: 'no|nr|#|number|num|car no|car number|start no',
		name: 'driver|name|rider|pilot|driver name',
		crew: 'drivers|crew|co-driver|codriver|navigator',
		team: 'team|entrant|constructor|team name|entry',
		car: 'car|vehicle|chassis|make|manufacturer|model',
		class: 'class|category|cat',
		grid: 'grid|start|grid position|starting position|start position',
		laps: 'laps|lap',
		time: 'time|total time|race time|stage time|retired|result|reason',
		state: 'status|state',
		gap: 'gap|diff|difference|gap first|gap to first|diff first|diff 1st|gap to leader|behind',
		interval:
			'interval|int|gap previous|gap prev|diff previous|diff prev|prev|previous|gap ahead|ahead',
		pits: 'pit|pits|stops|pit stops',
		best: 'best|best lap|fastest lap|best lap time|best time',
		penalty: 'penalty|penalties|pen',
		points: 'pts|pt|points',
	};
	const STAGE = /^ss ?\d+$/;
	const PART =
		/^(s?q[1-5]|a|b|group [ab]|qf|sf|f|(quarter|semi)-?finals?|final)$/;
	// A line on its own between the rows that is not a class.
	const REMARK = /^(fastest lap|source|note)s?\b/i;
	const PARTS = [ 'part1', 'part2', 'part3', 'part4', 'part5' ];

	// Soft hyphens and spaces without a width, which come along from web pages.
	const visible = ( text ) =>
		text.replace( /[\u{ad}\u{200b}\u{2060}\u{feff}]/gu, '' );

	const clean = ( text ) =>
		visible( text )
			.toLowerCase()
			.replaceAll( '.', '' )
			.replace( /\s+/g, ' ' )
			.trim();

	const readState = ( text ) =>
		Object.keys( STATES ).find( ( state ) =>
			STATES[ state ].includes( clean( text ) )
		);

	/**
	 * Read a cell that says how a car did not finish, and maybe why: "DNF (gearbox)".
	 *
	 * @param {string} text Text of the cell.
	 * @return {?Object} State and reason, or null for anything else.
	 */
	function readOutcome( text ) {
		const whole = readState( text );
		if ( whole ) {
			return { state: whole, reason: '' };
		}
		const parts = text.match( /^([^([:,–—-]+?)\s*[([:,–—-]\s*(.+?)[)\]]?$/ );
		const state = parts && parts[ 1 ].length > 2 && readState( parts[ 1 ] );
		if ( ! state ) {
			return null;
		}
		return {
			state,
			// "DNF (R)" says the same thing twice.
			reason: readState( parts[ 2 ] ) ? '' : parts[ 2 ],
		};
	}

	const toText = ( value ) =>
		[ 'string', 'number' ].includes( typeof value )
			? String( value ).trim()
			: '';

	const LINE = '\u{2028}';

	/**
	 * Read a cell. A line break in it is kept as a new line.
	 *
	 * @param {Element} cell Cell of a table.
	 * @return {string} Text.
	 */
	function readCell( cell ) {
		cell.querySelectorAll( 'sup, style, script' ).forEach( ( element ) =>
			element.remove()
		);
		cell.querySelectorAll( 'br, div + div, p + p, li + li' ).forEach(
			( element ) => element.before( LINE )
		);
		return visible( cell.textContent )
			.split( LINE )
			.map( ( line ) => line.replace( /\s+/g, ' ' ).trim() )
			.filter( Boolean )
			.join( '\n' );
	}

	const toLine = ( text ) => text.replaceAll( '\n', ' / ' );

	/**
	 * Read the cells of a table with tabs, where a cell in quotes can have several lines.
	 *
	 * @param {string} text Text.
	 * @return {string[][]} Text of the cells.
	 */
	function readTabs( text ) {
		const rows = [ [] ];
		const cells = /(?:"((?:[^"]|"")*)"|([^\t\r\n]*))(\t|\r?\n|$)/g;
		for ( const [ , quoted, plain, end ] of text.matchAll( cells ) ) {
			rows.at( -1 ).push(
				visible( quoted?.replaceAll( '""', '"' ) ?? plain )
					.trim()
					.replace( /\s*[\r\n]+\s*/g, '\n' )
			);
			if ( ! end ) {
				break;
			}
			if ( end !== '\t' ) {
				rows.push( [] );
			}
		}
		return rows;
	}

	/**
	 * Lay a table out as a grid, with the text of a merged cell in every row it covers.
	 *
	 * @param {Element} table Table.
	 * @return {Array[]} Rows of cells: text, and the element that it is from.
	 */
	function toGrid( table ) {
		const grid = Array.from( table.rows, () => [] );
		Array.from( table.rows ).forEach( ( row, top ) => {
			let left = 0;
			for ( const cell of row.cells ) {
				while ( grid[ top ][ left ] ) {
					left++;
				}
				const text = readCell( cell );
				const bottom = Math.min(
					grid.length,
					cell.rowSpan ? top + cell.rowSpan : grid.length
				);
				for ( let y = top; y < bottom; y++ ) {
					for ( let x = 0; x < cell.colSpan; x++ ) {
						grid[ y ][ left + x ] = {
							text: x ? '' : text,
							from: cell,
						};
					}
				}
				left += cell.colSpan;
			}
		} );
		return grid.map( ( row ) =>
			Array.from( row, ( cell ) => cell ?? { text: '' } )
		);
	}

	/**
	 * Read a table from the clipboard.
	 *
	 * @param {string} html HTML on the clipboard.
	 * @param {string} text Plain text on the clipboard.
	 * @return {?Array[]} Rows of cells, each with a text and maybe the element that it is
	 *                    from. Null for a single cell, and for anything that is not a table.
	 */
	function getCells( html, text ) {
		const table =
			html &&
			new window.DOMParser()
				.parseFromString( html, 'text/html' )
				.querySelector( 'table' );
		const cells = table
			? toGrid( table )
			: readTabs( text ).map( ( row ) =>
					row.map( ( value ) => ( { text: value } ) )
			  );
		const isEmpty = ( row ) => ! row.some( ( cell ) => cell.text );
		while ( cells.length && isEmpty( cells.at( -1 ) ) ) {
			cells.pop();
		}
		return cells.flat().length > 1 ? cells : null;
	}

	const isList = ( cells ) => cells.every( ( row ) => row.length < 2 );

	/**
	 * Find out what a heading stands for.
	 *
	 * @param {string} text   Heading.
	 * @param {Object} labels Headings of the block, by column.
	 * @return {string|undefined} Column, "part" for a part of qualifying, or nothing.
	 */
	function getColumn( text, labels ) {
		const heading = clean( text );
		if ( ! heading ) {
			return;
		}
		return (
			Object.keys( HEADINGS ).find( ( key ) =>
				HEADINGS[ key ].split( '|' ).includes( heading )
			) ??
			( PART.test( heading ) || STAGE.test( heading )
				? 'part'
				: undefined ) ??
			Object.keys( labels ).find(
				( key ) => clean( toText( labels[ key ] ) ) === heading
			)
		);
	}

	/**
	 * Read a row of headings.
	 *
	 * One heading can stand for several columns, such as "Driver / Co-driver" or
	 * "Diff 1st (prev)". The cells under it are then divided in the same way.
	 *
	 * @param {string[]} row    Texts of the cells.
	 * @param {Object}   labels Headings of the block, by column.
	 * @return {Object[]} The columns of each cell, and how to divide it.
	 */
	function readHeadings( row, labels ) {
		const used = new Set();
		const take = ( text ) => {
			let key = getColumn( text, labels );
			if ( key === 'part' ) {
				key = PARTS.find( ( part ) => ! used.has( part ) );
			}
			if ( ! key || used.has( key ) ) {
				return null;
			}
			used.add( key );
			return { key, heading: text.trim() };
		};
		return row.map( ( lines ) => {
			// A line break is mostly there to make a column narrow.
			const asWords = lines.replaceAll( '\n', ' ' );
			const text = getColumn( asWords, labels ) ? asWords : toLine( lines );
			const brackets = text.match( /^(.+?)\s*[([](.+)[)\]]$/ );
			if ( brackets && getColumn( brackets[ 2 ], labels ) ) {
				return {
					text,
					divide: ( cell ) => {
						const found = cell.match( /^(.*?)\s*[([](.+)[)\]]$/ );
						return found ? [ found[ 1 ], found[ 2 ] ] : [ cell ];
					},
					columns: [ take( brackets[ 1 ] ), take( brackets[ 2 ] ) ],
				};
			}
			const parts = text.split( '/' );
			const isSeveral =
				! getColumn( text, labels ) &&
				parts.length > 1 &&
				parts.every( ( part ) => getColumn( part, labels ) );
			const keys = new Set(
				parts.map( ( part ) => getColumn( part, labels ) )
			);
			return isSeveral && keys.size > 1
				? {
						text,
						divide: ( cell ) => cell.split( /\s*\/\s*/ ),
						columns: parts.map( take ),
				  }
				: {
						text,
						divide: ( cell ) => [ cell ],
						columns: [ take( isSeveral ? parts[ 0 ] : text ) ],
				  };
		} );
	}

	const getKeys = ( headings ) =>
		headings.flatMap( ( { columns } ) =>
			columns.filter( Boolean ).map( ( { key } ) => key )
		);

	const NAMES = [ 'name', 'team', 'crew', 'car' ];

	const tidyHeading = ( text ) =>
		text.length > 3 && ! /\d/.test( text ) && text === text.toUpperCase()
			? text[ 0 ] + text.slice( 1 ).toLowerCase()
			: text;

	// Only rows with a name or a number are on the page.
	const isShown = ( row ) => !! ( toText( row.name ) || toText( row.number ) );

	/**
	 * Whether the rows are divided by class.
	 *
	 * Mirrors gaffr_racing_is_by_class() in includes/results.php.
	 *
	 * @param {Object[]} rows         Rows.
	 * @param {boolean}  groupByClass Whether the block is set to it.
	 * @return {boolean} Whether they are: only once one of them has a class.
	 */
	const isByClass = ( rows, groupByClass ) =>
		!! groupByClass &&
		rows.some( ( row ) => isShown( row ) && toText( row.class ) );

	const hasState = ( row ) => Object.hasOwn( STATES, toText( row.state ) );

	/**
	 * Get the place of each row in the order, whatever was typed.
	 *
	 * @param {Object[]} rows    Rows.
	 * @param {boolean}  byClass Whether to count each class by itself.
	 * @return {string[]} Places. Empty for a row that takes none.
	 */
	function countRows( rows, byClass ) {
		const counts = new Map();
		return rows.map( ( row ) => {
			const typed = toText( byClass ? row.classPosition : row.position );
			if ( ! isShown( row ) || ( ! typed && hasState( row ) ) ) {
				return '';
			}
			const group = byClass ? toText( row.class ) : '';
			counts.set( group, ( counts.get( group ) ?? 0 ) + 1 );
			return String( counts.get( group ) );
		} );
	}

	/**
	 * Get the position of each row: as typed, or else counted.
	 *
	 * Mirrors gaffr_racing_get_positions() in includes/results.php.
	 *
	 * @param {Object[]} rows         Rows.
	 * @param {boolean}  groupByClass Whether to count each class by itself, if there are any.
	 * @return {string[]} Positions. Empty for none.
	 */
	function getPositions( rows, groupByClass ) {
		const byClass = isByClass( rows, groupByClass );
		return countRows( rows, byClass ).map( ( place, index ) => {
			const { classPosition, position } = rows[ index ];
			return (
				place && ( toText( byClass ? classPosition : position ) || place )
			);
		} );
	}

	/**
	 * Whether typed positions are only the places in the order, with ties.
	 *
	 * @param {Object[]} rows    Rows with a position.
	 * @param {boolean}  byClass Whether to count each class by itself.
	 * @return {boolean} Whether they are.
	 */
	function isInOrder( rows, byClass ) {
		const last = new Map();
		const places = countRows( rows, byClass );
		return rows.every( ( row, index ) => {
			if ( hasState( row ) ) {
				return true;
			}
			const group = byClass ? row.class : '';
			const number = row.position?.match( /\d+/ )?.[ 0 ];
			const isRight =
				number === places[ index ] || number === last.get( group );
			last.set( group, number );
			return isRight;
		} );
	}

	/**
	 * Remove the positions that the block counts by itself, so that they stay right when a
	 * row moves. Those that say more stay: a tie, or a car that stopped and was classified.
	 *
	 * @param {Object[]} rows    Rows, which change.
	 * @param {boolean}  byClass Whether the positions are those in a class.
	 */
	function dropCounted( rows, byClass ) {
		const key = byClass ? 'classPosition' : 'position';
		const places = countRows( rows, byClass );
		const isTied = rows.map( ( row, index ) =>
			rows.some(
				( other, at ) =>
					at !== index &&
					other[ key ] === row[ key ] &&
					( ! byClass || other.class === row.class )
			)
		);
		rows.forEach( ( row, index ) => {
			if (
				row[ key ] === places[ index ] &&
				! isTied[ index ] &&
				! hasState( row )
			) {
				delete row[ key ];
			}
		} );
	}

	/**
	 * Set how a car did not finish.
	 *
	 * Lists number every row, but only a car that stopped can still be classified. The
	 * others lose their position.
	 *
	 * @param {Object} row   Row.
	 * @param {string} state Key of STATES, or an empty string for a car that finished.
	 * @return {Object} New row.
	 */
	function setState( row, state ) {
		const next = { ...row, state };
		if ( ! state ) {
			delete next.state;
		} else if ( state !== 'dnf' ) {
			delete next.position;
			delete next.classPosition;
		}
		return next;
	}

	/**
	 * Read what cells say in the words of a result: a state, the end of an ordinal number
	 * or an arrow.
	 *
	 * @param {Object} row Row.
	 * @return {Object} New row.
	 */
	function tidyRow( row ) {
		let next = { ...row };
		let state = '';
		for ( const key of [ 'position', 'classPosition', 'time', 'gap' ] ) {
			const outcome = readOutcome( toText( next[ key ] ) );
			if ( outcome ) {
				state = state || outcome.state;
				delete next[ key ];
				if ( outcome.reason && ! next.time ) {
					next.time = outcome.reason;
				}
			}
		}
		for ( const key of [ 'position', 'classPosition' ] ) {
			const number = toText( next[ key ] ).match(
				/^(=?\d+)(?:\.|st|nd|rd|th)$/i
			);
			if ( number ) {
				next[ key ] = number[ 1 ];
			}
		}
		const moved = toText( next.change ).match( /^([▲△↑⬆▼▽↓⬇])\s*(\d+)$/ );
		if ( moved ) {
			next.change = ( '▲△↑⬆'.includes( moved[ 1 ] ) ? '+' : '-' ) + moved[ 2 ];
		} else if ( /^[►▶●=]$/.test( toText( next.change ) ) ) {
			next.change = '0';
		}
		if ( state ) {
			next = setState( next, state );
		}
		return next;
	}

	/**
	 * Find the headings among the first rows.
	 *
	 * A heading over several columns can have the real ones in the row under it.
	 *
	 * @param {Array[]} cells  Rows of cells.
	 * @param {Object}  labels Headings of the block, by column.
	 * @return {?Object} Cells with the headings, and the first row after them.
	 */
	function findHeadings( cells, labels ) {
		const at = cells.slice( 0, 4 ).findIndex( ( row ) => {
			const keys = getKeys(
				readHeadings(
					row.map( ( { text } ) => text ),
					labels
				)
			);
			return (
				keys.length > 1 && keys.some( ( key ) => NAMES.includes( key ) )
			);
		} );
		if ( at === -1 || at === cells.length - 1 ) {
			return null;
		}
		const top = cells[ at ];
		const under = cells[ at + 1 ];
		const isUnder = ( cell, index ) =>
			!! cell?.text && ( ! cell.from || cell.from !== top[ index ]?.from );
		const parts = under.filter( isUnder );
		const isSecondRow =
			parts.length > 0 &&
			parts.every( ( { text } ) =>
				getColumn( text.replaceAll( '\n', ' ' ), labels )
			);
		const row = isSecondRow
			? Array.from(
					{ length: Math.max( top.length, under.length ) },
					( _, index ) =>
						( isUnder( under[ index ], index )
							? under[ index ]
							: top[ index ] ) ?? { text: '' }
			  )
			: top;
		return { row, start: at + ( isSecondRow ? 2 : 1 ) };
	}

	/**
	 * Join the rows of one entry, where its position or number is merged over the names of
	 * its drivers.
	 *
	 * Rows that share only a position are a tie, and rows that share a class are in it. A
	 * "DNF" over several rows is not the position of one.
	 *
	 * @param {Array[]}  body  Rows of cells.
	 * @param {string[]} keys  First column that each cell is for.
	 * @param {number[]} names Which cells have names.
	 * @return {{rows: Array[], isJoined: boolean}} Rows, and whether any were joined.
	 */
	function joinCrews( body, keys, names ) {
		const rows = [];
		let isJoined = false;
		let last = null;
		for ( const row of body ) {
			const before = last;
			const isMerged = ( index ) =>
				!! row[ index ]?.from &&
				row[ index ].from === before?.[ index ]?.from;
			const merged = keys.filter(
				( key, index ) =>
					key &&
					key !== 'class' &&
					isMerged( index ) &&
					! readOutcome( toLine( row[ index ].text ) )
			);
			const isSameEntry =
				( merged.includes( 'number' ) ||
					( merged.some( ( key ) => /position/i.test( key ) ) &&
						merged.length > 1 ) ) &&
				row.every(
					( cell, index ) =>
						names.includes( index ) || ! cell.text || isMerged( index )
				);
			last = row;
			if ( ! isSameEntry ) {
				rows.push( row.map( ( cell ) => ( { ...cell } ) ) );
				continue;
			}
			isJoined = true;
			for ( const index of names ) {
				if ( row[ index ]?.text && ! isMerged( index ) ) {
					rows.at( -1 )[ index ].text += '\n' + row[ index ].text;
				}
			}
		}
		return { rows, isJoined };
	}

	/**
	 * Get the text of a row that has only one, such as the name of a class.
	 *
	 * In the column with the names it is an entry with nothing else yet, unless its cell is
	 * as wide as the table.
	 *
	 * @param {Object[]} row  Cells.
	 * @param {number}   name Which cell has the name.
	 * @return {string} Text, or an empty string for any other row.
	 */
	function getLoneText( row, name ) {
		const filled = row.filter( ( { text } ) => text );
		const { text = '', from } = row[ 0 ] ?? {};
		const isWide = from ? from.colSpan > 1 : row.length === 1;
		return filled.length === 1 &&
			/\p{L}/u.test( text ) &&
			( isWide || name !== 0 )
			? toLine( text )
			: '';
	}

	/**
	 * Read results from a table with headings.
	 *
	 * @param {Array[]} cells    Rows of cells. See getCells().
	 * @param {Object}  [labels] Headings of the block, by column.
	 * @return {?Object} Rows, the columns that have something, the headings to keep, whether
	 *                   the table is divided by class, and the headings that were left out.
	 *                   Null when it does not say what its columns are.
	 */
	function readResults( cells, labels = {} ) {
		const table = cells
			.filter( ( row ) => row.some( ( { text } ) => text ) )
			.map( ( row ) => row.map( ( cell ) => ( { ...cell } ) ) );
		const top = findHeadings( table, labels );
		if ( ! top ) {
			return null;
		}
		const headings = readHeadings(
			top.row.map( ( { text } ) => text ),
			labels
		);
		const body = table.slice( top.start );
		if (
			! headings[ 0 ].text &&
			! getKeys( headings ).includes( 'position' ) &&
			body.some( ( row ) => /^\d+$/.test( row[ 0 ]?.text ) )
		) {
			headings[ 0 ].columns = [ { key: 'position', heading: '' } ];
		}
		const ignored = headings
			.filter(
				( { text, columns: taken } ) => text && ! taken.some( Boolean )
			)
			.map( ( { text } ) => text );
		const getKey = ( { columns } ) => columns.find( Boolean )?.key ?? '';

		// Cells without a heading of their own, under one that is wider.
		top.row.forEach( ( { text, from }, index ) => {
			const first = top.row.findIndex( ( cell ) => cell.from === from );
			if ( text || ! from || first === index ) {
				return;
			}
			const isNames = NAMES.includes( getKey( headings[ first ] ) );
			const { text: heading } = headings[ first ];
			body.forEach( ( row ) => {
				if ( ! row[ index ]?.text ) {
					return;
				}
				if ( isNames && row[ first ].text ) {
					row[ first ].text += '\n' + row[ index ].text;
					row[ index ].text = '';
				} else if ( heading && ! ignored.includes( heading ) ) {
					ignored.push( heading );
				}
			} );
		} );

		const { rows: entries, isJoined } = joinCrews(
			body,
			headings.map( getKey ),
			headings.flatMap( ( heading, index ) =>
				[ 'name', 'crew' ].includes( getKey( heading ) ) ? [ index ] : []
			)
		);
		// With a driver in each row, the entry is the team.
		const keys = getKeys( headings );
		if ( isJoined && keys.includes( 'team' ) && ! keys.includes( 'crew' ) ) {
			headings
				.flatMap( ( { columns } ) => columns )
				.filter( ( column ) => column?.key === 'name' )
				.forEach( ( column ) => {
					column.key = 'crew';
				} );
		}
		const found = Object.fromEntries(
			headings.flatMap( ( { columns } ) =>
				columns
					.filter( Boolean )
					.map( ( { key, heading } ) => [ key, heading ] )
			)
		);
		// In an endurance race the entry is a team, and its drivers are the crew.
		const nameKey = NAMES.find( ( key ) => key in found );
		const nameCell = headings.findIndex( ( { columns } ) =>
			columns.some( ( column ) => column?.key === nameKey )
		);

		const rows = [];
		let group = '';
		let groupState;
		let isGrouped = false;
		for ( const entry of entries ) {
			const lone = getLoneText( entry, nameCell );
			if ( lone ) {
				if ( ! REMARK.test( lone ) ) {
					groupState = readState( lone );
					group = groupState ? group : lone;
				}
				continue;
			}
			const cellsByKey = {};
			headings.forEach( ( { columns, divide }, index ) => {
				const parts = divide( toLine( entry[ index ]?.text ?? '' ) );
				columns.forEach( ( column, part ) => {
					const text = ( parts[ part ] ?? '' ).trim();
					if ( column && text && ! /^([-–—]+|—?n\/a)$/i.test( text ) ) {
						cellsByKey[
							column.key === nameKey ? 'name' : column.key
						] = text;
					}
				} );
			} );
			const { state: status = '', ...others } = cellsByKey;
			if ( ! isShown( others ) ) {
				continue;
			}
			if ( isJoined && ! ( 'crew' in found ) && others.name ) {
				const [ first, ...crew ] = others.name.split( ' / ' );
				others.name = first;
				if ( crew.length ) {
					others.crew = crew.join( ' / ' );
				}
			}
			let row = tidyRow( others );
			const outcome = readOutcome( status );
			const reason = outcome
				? outcome.reason
				: status.replace( /^(finished|classified|running)$/i, '' );
			if ( reason ) {
				row.time ??= reason;
			}
			if ( outcome || groupState ) {
				row = setState(
					row,
					row.state ?? outcome?.state ?? groupState
				);
			}
			if ( group && ! row.class ) {
				row.class = group;
				isGrouped = true;
			}
			rows.push( row );
		}
		if ( ! rows.length ) {
			return null;
		}

		if ( 'classPosition' in found ) {
			isGrouped = true;
		} else if (
			new Set( rows.map( ( row ) => row.class ) ).size > 1 &&
			! isInOrder( rows, false ) &&
			isInOrder( rows, true )
		) {
			isGrouped = true;
			rows.forEach( ( row ) => {
				if ( row.position ) {
					row.classPosition = row.position;
					delete row.position;
				}
			} );
		}
		dropCounted( rows, true );
		dropCounted( rows, false );

		const has = ( key ) => rows.some( ( row ) => row[ key ] );
		const kept = Object.fromEntries(
			Object.entries( found )
				.filter(
					( [ key ] ) =>
						NAMES.includes( key ) || PARTS.includes( key )
				)
				.map( ( [ key, heading ] ) => [
					key === nameKey ? 'name' : key,
					tidyHeading( heading ),
				] )
		);
		const columns = Object.keys( HEADINGS )
			.concat( PARTS )
			.filter(
				( key ) =>
					has( key ) &&
					! [ 'position', 'classPosition', 'state', 'name' ].includes(
						key
					)
			);
		// The last part of qualifying is the result. The last stage of a rally is not.
		const isQualifying = PARTS.some(
			( key ) => has( key ) && ! STAGE.test( clean( found[ key ] ) )
		);
		if ( isQualifying && ! has( 'time' ) ) {
			columns.push( 'time' );
		}
		if ( has( 'grid' ) && ! has( 'change' ) ) {
			columns.push( 'change' );
		}
		return { rows, columns, labels: kept, isGrouped, ignored };
	}

	const fold = ( text ) =>
		toText( text ).toLowerCase().replace( /\s+/g, ' ' );

	const getLast = ( name ) => fold( name ).split( ' ' ).at( -1 );

	/**
	 * Whether a name is a shorter form of another one, or the same.
	 *
	 * @param {string} long  Name, such as "Ann Varnholt".
	 * @param {string} short Name, such as "A. Varnholt" or "VARNHOLT".
	 * @return {boolean} Whether it is.
	 */
	const isShort = ( long, short ) =>
		fold( long ) === fold( short ) ||
		( getLast( long ) === getLast( short ) &&
			( ! fold( short ).includes( ' ' ) ||
				( /^\p{L}\.? /u.test( fold( short ) ) &&
					fold( long )[ 0 ] === fold( short )[ 0 ] ) ) );

	/**
	 * Find the row of the same car in another table.
	 *
	 * By number, or else by name. Timing pages shorten names to "A. Varnholt" or "VARNHOLT",
	 * so a last name is enough when only one car has it.
	 *
	 * @param {Object}   row  Row.
	 * @param {Object[]} rows Rows to search.
	 * @return {?Object} Row.
	 */
	function findCar( row, rows ) {
		const tests = [
			( other ) =>
				toText( row.number ) &&
				fold( other.number ) === fold( row.number ) &&
				fold( other.name ) === fold( row.name ),
			( other ) =>
				toText( row.name ) &&
				fold( other.name ) === fold( row.name ) &&
				( ! toText( row.number ) || ! toText( other.number ) ),
			( other ) =>
				toText( row.number ) && fold( other.number ) === fold( row.number ),
			( other ) =>
				toText( row.name ) &&
				toText( other.name ) &&
				( ! toText( row.number ) || ! toText( other.number ) ) &&
				( isShort( other.name, row.name ) ||
					isShort( row.name, other.name ) ),
		];
		for ( const test of tests ) {
			const found = rows.filter( test );
			if ( found.length ) {
				return found.length === 1 ? found[ 0 ] : null;
			}
		}
		return null;
	}

	const countPoints = ( rows ) =>
		rows.filter( ( row ) => toText( row.points ) ).length;

	/**
	 * Whether readers do not see the points: fewer cars have some than before they were lost.
	 *
	 * Mirrors gaffr_racing_hides_points() in includes/results.php.
	 *
	 * @param {Object}   attributes            Block attributes.
	 * @param {Object[]} attributes.rows       Rows.
	 * @param {number}   attributes.lostPoints How many cars had points.
	 * @return {boolean} Whether they are hidden.
	 */
	const hidesPoints = ( { rows, lostPoints = 0 } ) => {
		const shown = rows.filter( isShown );
		const running = shown.filter( ( row ) => ! hasState( row ) );
		return countPoints( shown ) < Math.min( lostPoints, running.length );
	};

	const DISTANCES = [ 'time', 'gap', 'interval' ];

	/**
	 * Bring a new running order into a table that is already there.
	 *
	 * What the new one does not have stays, unless the new order makes it wrong: the rules
	 * are those of an entry, in includes/follow.php. Cars that it does not have stay behind
	 * the others.
	 *
	 * @param {Object} before The table: rows, columns and groupByClass.
	 * @param {Object} after  The new one. See readResults().
	 * @return {?Object} Rows and columns, the names of cars that run and are not in the new
	 *                   order, of those in it that are still out or run again, and the
	 *                   columns that lost something. Null when it is about
	 *                   other cars.
	 */
	function mergeResults( before, after ) {
		const old = before.rows.filter( isShown );
		const pairs = new Map();
		for ( const row of after.rows ) {
			const match = findCar( row, old );
			if ( match && ! [ ...pairs.values() ].includes( match ) ) {
				pairs.set( row, match );
			}
		}
		if ( pairs.size * 2 < Math.min( old.length, after.rows.length ) ) {
			return null;
		}

		const has = ( key ) => after.rows.some( ( row ) => toText( row[ key ] ) );
		const isGrouped = after.isGrouped || !! before.groupByClass;
		const placesBefore = getPositions( old, isGrouped );
		const placeOf = ( row ) => placesBefore[ old.indexOf( row ) ];
		const read = ( place ) => Number( place?.match( /\d+/ )?.[ 0 ] ?? 0 );
		// A list can have those that are out at its end without saying so.
		const lastRunning = after.rows.findLastIndex(
			( row ) => ! hasState( row ) && ! hasState( pairs.get( row ) ?? {} )
		);
		const stillOut = [];
		const backIn = [];
		const items = after.rows.map( ( row, index ) => {
			const match = pairs.get( row );
			if ( ! match ) {
				return { row };
			}
			const { position, classPosition, change, state, fastest, ...kept } =
				match;
			let next = { ...kept, ...row };
			// The name can be that of the team, and the list has who drives now.
			const names = [ kept.name, ...toText( kept.crew ).split( '/' ) ];
			if (
				toText( kept.name ) &&
				names.some( ( name ) => isShort( toText( name ), toText( row.name ) ) )
			) {
				next.name = kept.name;
			}
			if ( fastest && ! has( 'best' ) ) {
				next.fastest = fastest;
			}
			if ( state && ! hasState( row ) ) {
				( index > lastRunning ? stillOut : backIn ).push( getCar( next ) );
			}
			if ( state && ! hasState( row ) && index > lastRunning ) {
				next = setState( next, state );
				delete next.position;
				delete next.classPosition;
			}
			if ( DISTANCES.some( has ) || hasState( next ) ) {
				DISTANCES.forEach( ( key ) => {
					next[ key ] = row[ key ];
				} );
			}
			if ( hasState( next ) && hasState( match ) ) {
				// Why it is out.
				next.time ??= match.time;
			}
			return { row: next, match };
		} );
		const missing = old
			.filter( ( row ) => ! [ ...pairs.values() ].includes( row ) )
			.map( ( match ) => {
				const { position, classPosition, change, ...row } = match;
				return { row, match };
			} );
		const isOut = ( { row } ) => hasState( row );
		const isRunning = ( item ) => ! isOut( item );
		// A list can also be the second page of a longer one.
		const start = read( getPositions( after.rows, after.isGrouped )[ 0 ] );
		const isAhead = ( { match } ) => read( placeOf( match ) ) < start;
		const absent = missing.filter( isRunning );
		const all = [
			...absent.filter( isAhead ),
			...items.filter( isRunning ),
			...absent.filter( ( item ) => ! isAhead( item ) ),
			...items.filter( isOut ),
			...missing.filter( isOut ),
		];

		// The places tell which of the old values are no longer true.
		const places = getPositions( all.map( ( { row } ) => row ), isGrouped );
		const getGroup = ( { row } ) => ( isGrouped ? toText( row.class ) : '' );
		const newLeaders = new Set();
		const lastLaps = new Map();
		const wrongLaps = new Set();
		all.forEach( ( item, index ) => {
			const group = getGroup( item );
			item.hasMoved =
				! item.match ||
				hasState( item.row ) !== hasState( item.match ) ||
				placeOf( item.match ) !== places[ index ];
			if ( item.hasMoved && read( places[ index ] ) === 1 ) {
				newLeaders.add( group );
			}
			const laps = toText( item.row.laps );
			if ( isRunning( item ) && /^\d+$/.test( laps ) ) {
				if ( Number( laps ) > ( lastLaps.get( group ) ?? Infinity ) ) {
					wrongLaps.add( group );
				}
				lastLaps.set( group, Number( laps ) );
			}
		} );
		const lastMoved = new Map();
		const rows = all.map( ( item ) => {
			const group = getGroup( item );
			const next = { ...item.row };
			const drop = ( key ) => {
				if ( ! has( key ) ) {
					delete next[ key ];
				}
			};
			if ( item.hasMoved ) {
				drop( 'points' );
				if ( wrongLaps.has( group ) ) {
					drop( 'laps' );
				}
			}
			if ( isRunning( item ) ) {
				if ( item.hasMoved || newLeaders.has( group ) ) {
					DISTANCES.forEach( drop );
				} else if ( lastMoved.get( group ) ) {
					drop( 'interval' );
				}
				lastMoved.set( group, item.hasMoved );
			}
			return Object.fromEntries(
				Object.entries( next ).filter( ( [ , value ] ) => value !== undefined )
			);
		} );

		const count = ( list, key ) =>
			list.filter( ( row ) => toText( row[ key ] ) ).length;
		return {
			rows,
			columns: Object.keys( HEADINGS )
				.concat( PARTS )
				.filter( ( key ) =>
					[ ...before.columns, ...after.columns ].includes( key )
				),
			isGrouped,
			missing: absent.map( ( { row } ) => getCar( row ) ),
			stillOut,
			backIn,
			cleared: before.columns.filter(
				( key ) => ! has( key ) && count( rows, key ) < count( old, key )
			),
		};
	}

	/**
	 * Get the name of a car for a message.
	 *
	 * @param {Object} row Row.
	 * @return {string} Name, or number.
	 */
	const getCar = ( row ) => toText( row.name ) || '#' + toText( row.number );

	/**
	 * Fill cells from a table without headings.
	 *
	 * @param {Object[]} rows  Rows of the block.
	 * @param {Array[]}  cells Rows of cells. See getCells().
	 * @param {number}   start Row to start from.
	 * @param {string[]} keys  Columns, from the one that was pasted in.
	 * @return {?Object[]} New rows, or null when the table is wider than the columns.
	 */
	function fillCells( rows, cells, start, keys ) {
		if ( cells.some( ( row ) => row.length > keys.length ) ) {
			return null;
		}
		const next = [ ...rows ];
		cells.forEach( ( row, offset ) => {
			next[ start + offset ] = tidyRow( {
				...next[ start + offset ],
				...Object.fromEntries(
					row.map( ( { text }, index ) => [
						keys[ index ],
						toLine( text ),
					] )
				),
			} );
		} );
		return next;
	}

	window.gaffrRacing = {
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
	};
} )();
