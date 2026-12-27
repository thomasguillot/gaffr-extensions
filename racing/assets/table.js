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
	const PART =
		/^(s?q[1-5]|ss ?\d+|a|b|group [ab]|qf|sf|f|(quarter|semi)-?finals?|final)$/;
	const PARTS = [ 'part1', 'part2', 'part3', 'part4', 'part5' ];

	const clean = ( text ) =>
		text.toLowerCase().replaceAll( '.', '' ).replace( /\s+/g, ' ' ).trim();

	const readState = ( text ) =>
		Object.keys( STATES ).find( ( state ) =>
			STATES[ state ].includes( clean( text ) )
		);

	const toText = ( value ) =>
		[ 'string', 'number' ].includes( typeof value )
			? String( value ).trim()
			: '';

	function readCell( cell ) {
		cell.querySelectorAll( 'sup, style, script' ).forEach( ( element ) =>
			element.remove()
		);
		cell.querySelectorAll( 'br, div + div, p + p, li + li' ).forEach(
			( element ) => element.before( ' / ' )
		);
		return cell.textContent.replace( /\s+/g, ' ' ).trim();
	}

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
				( quoted?.replaceAll( '""', '"' ) ?? plain )
					.trim()
					.replace( /\s*[\r\n]+\s*/g, ' / ' )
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
	 * Read a table from the clipboard.
	 *
	 * @param {string} html HTML on the clipboard.
	 * @param {string} text Plain text on the clipboard.
	 * @return {?string[][]} Text of the cells, or null for anything that is not a table.
	 */
	function getCells( html, text ) {
		const table =
			html &&
			new window.DOMParser()
				.parseFromString( html, 'text/html' )
				.querySelector( 'table' );
		const cells = table
			? Array.from( table.rows, ( row ) =>
					Array.from( row.cells ).flatMap( ( cell ) => [
						readCell( cell ),
						...Array( cell.colSpan - 1 ).fill( '' ),
					] )
			  )
			: readTabs( text );
		const filled = cells.filter( ( row ) => row.some( Boolean ) );
		return filled.some( ( row ) => row.length > 1 ) ? filled : null;
	}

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
			( PART.test( heading ) ? 'part' : undefined ) ??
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
	 * @param {string[]} row    Cells.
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
		return row.map( ( text ) => {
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
			const isList =
				! getColumn( text, labels ) &&
				parts.length > 1 &&
				parts.every( ( part ) => getColumn( part, labels ) );
			const keys = new Set(
				parts.map( ( part ) => getColumn( part, labels ) )
			);
			return isList && keys.size > 1
				? {
						text,
						divide: ( cell ) => cell.split( /\s*\/\s*/ ),
						columns: parts.map( take ),
				  }
				: {
						text,
						divide: ( cell ) => [ cell ],
						columns: [ take( isList ? parts[ 0 ] : text ) ],
				  };
		} );
	}

	const getKeys = ( headings ) =>
		headings.flatMap( ( { columns } ) =>
			columns.filter( Boolean ).map( ( { key } ) => key )
		);

	const NAMES = [ 'name', 'team', 'crew', 'car' ];

	const tidyHeading = ( text ) =>
		text.length > 3 && text === text.toUpperCase()
			? text[ 0 ] + text.slice( 1 ).toLowerCase()
			: text;

	/**
	 * Get the position of each row: as typed, or else counted.
	 *
	 * Mirrors gaffr_racing_get_positions() in includes/results.php.
	 *
	 * @param {Object[]} rows    Rows.
	 * @param {boolean}  byClass Whether to count each class by itself.
	 * @return {string[]} Positions. Empty for none.
	 */
	function getPositions( rows, byClass ) {
		const counts = new Map();
		return rows.map( ( row ) => {
			const group = byClass ? toText( row.class ) : '';
			const typed = toText( byClass ? row.classPosition : row.position );
			if ( ! typed && Object.hasOwn( STATES, toText( row.state ) ) ) {
				return '';
			}
			counts.set( group, ( counts.get( group ) ?? 0 ) + 1 );
			return typed || String( counts.get( group ) );
		} );
	}

	// Positions that the block counts by itself stay right when a row moves.
	function dropCounted( rows, key, byClass ) {
		const bare = rows.map( ( row ) => ( { ...row, [ key ]: '' } ) );
		const counted = getPositions( bare, byClass );
		const isCounted = rows.every(
			( row, index ) => ( row[ key ] ?? '' ) === counted[ index ]
		);
		if ( isCounted ) {
			rows.forEach( ( row ) => delete row[ key ] );
		}
		return isCounted;
	}

	/**
	 * Read results from a table with headings.
	 *
	 * @param {string[][]} cells    Text of the cells.
	 * @param {Object}     [labels] Headings of the block, by column.
	 * @return {?Object} Rows, the columns that have something, the headings to keep, whether
	 *                   the table is divided by class, and the headings that were left out.
	 *                   Null when it does not say what its columns are.
	 */
	function readResults( cells, labels = {} ) {
		const at = cells.slice( 0, 4 ).findIndex( ( row ) => {
			const keys = getKeys( readHeadings( row, labels ) );
			return keys.length > 1 && keys.some( ( key ) => NAMES.includes( key ) );
		} );
		if ( at === -1 || at === cells.length - 1 ) {
			return null;
		}
		const headings = readHeadings( cells[ at ], labels );
		const body = cells.slice( at + 1 );
		if (
			! headings[ 0 ].text &&
			! getKeys( headings ).includes( 'position' ) &&
			body.some( ( row ) => /^\d+$/.test( row[ 0 ] ) )
		) {
			headings[ 0 ].columns = [ { key: 'position', heading: '' } ];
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

		const rows = [];
		let group = '';
		let groupState;
		let isGrouped = false;
		for ( const cellsOfRow of body ) {
			const filled = cellsOfRow.filter( Boolean );
			if ( filled.length === 1 && /\p{L}/u.test( filled[ 0 ] ) ) {
				groupState = readState( filled[ 0 ] );
				if ( ! groupState ) {
					group = filled[ 0 ];
				}
				continue;
			}
			const row = {};
			headings.forEach( ( { columns, divide }, index ) => {
				const parts = divide( cellsOfRow[ index ] ?? '' );
				columns.forEach( ( column, part ) => {
					const text = ( parts[ part ] ?? '' ).trim();
					if ( column && text && ! /^([-–—]+|—?n\/a)$/i.test( text ) ) {
						row[ column.key === nameKey ? 'name' : column.key ] =
							text;
					}
				} );
			} );
			if ( ! row.name && ! row.number ) {
				continue;
			}
			for ( const key of [ 'position', 'classPosition', 'time', 'gap' ] ) {
				const state = readState( row[ key ] ?? '' );
				if ( state ) {
					row.state ??= state;
					delete row[ key ];
				}
			}
			if ( row.state && ! readState( row.state ) ) {
				if ( ! /^(finished|classified|running)$/i.test( row.state ) ) {
					row.time ??= row.state;
				}
				delete row.state;
			}
			// Lists number every row. Only a car that stopped can still be classified.
			if ( row.state ) {
				row.state = readState( row.state ) ?? row.state;
				if ( row.state !== 'dnf' ) {
					delete row.position;
					delete row.classPosition;
				}
			}
			if ( groupState ) {
				row.state ??= groupState;
			}
			for ( const key of [ 'position', 'classPosition' ] ) {
				if ( row[ key ] ) {
					row[ key ] = row[ key ].replace(
						/^(=?\d+)(?:\.|st|nd|rd|th)$/i,
						'$1'
					);
				}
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

		if ( ! dropCounted( rows, 'position', false ) ) {
			const hasClasses = new Set( rows.map( ( row ) => row.class ) ).size > 1;
			if ( hasClasses && dropCounted( rows, 'position', true ) ) {
				isGrouped = true;
			}
		}
		if ( 'classPosition' in found ) {
			dropCounted( rows, 'classPosition', true );
			isGrouped = true;
		}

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
		if ( PARTS.some( has ) && ! has( 'time' ) ) {
			columns.push( 'time' );
		}
		if ( has( 'grid' ) && ! has( 'change' ) ) {
			columns.push( 'change' );
		}
		return {
			rows,
			columns,
			labels: kept,
			isGrouped,
			ignored: headings
				.filter(
					( { text, columns: taken } ) =>
						text && ! taken.some( Boolean )
				)
				.map( ( { text } ) => text ),
		};
	}

	/**
	 * Fill cells from a table without headings.
	 *
	 * @param {Object[]}   rows  Rows of the block.
	 * @param {string[][]} cells Text of the cells.
	 * @param {number}     start Row to start from.
	 * @param {string[]}   keys  Columns, from the one that was pasted in.
	 * @return {?Object[]} New rows, or null when the table is wider than the columns.
	 */
	function fillCells( rows, cells, start, keys ) {
		if ( cells.some( ( row ) => row.length > keys.length ) ) {
			return null;
		}
		const next = [ ...rows ];
		cells.forEach( ( row, offset ) => {
			next[ start + offset ] = {
				...next[ start + offset ],
				...Object.fromEntries(
					row.map( ( text, index ) => [ keys[ index ], text ] )
				),
			};
		} );
		return next;
	}

	window.gaffrRacing = {
		fillCells,
		getCells,
		getPositions,
		readResults,
		readTabs,
		toText,
	};
} )();
