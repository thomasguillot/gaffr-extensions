/**
 * Tests what a pasted table becomes.
 *
 * Usage: node --test racing/tests/table.test.js
 */

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { test } = require( 'node:test' );
const vm = require( 'node:vm' );

const context = { window: {} };
vm.runInNewContext(
	fs.readFileSync( path.join( __dirname, '../assets/table.js' ), 'utf8' ),
	context
);
const {
	fillCells,
	getCells,
	getPositions,
	mergeResults,
	readResults,
	setState,
} = context.window.gaffrRacing;

// Values from the other context have other prototypes.
const plain = ( value ) => JSON.parse( JSON.stringify( value ?? null ) );
const paste = ( ...lines ) =>
	plain( readResults( getCells( '', lines.join( '\n' ) ) ) );

for ( const { name, rows, byClass, positions } of require( './positions.json' ) ) {
	test( name, () => {
		assert.deepEqual( plain( getPositions( rows, byClass ) ), positions );
	} );
}

test( 'Reads a circuit race, with retirements in the position or the time', () => {
	const { rows, columns, labels, ignored, isGrouped } = paste(
		'Pos.\tNo.\tDriver\tConstructor\tLaps\tTime/Retired\tGrid\tPoints\tKph',
		'1\t27\tIlse Varnholt\tQuillgate\t52\t1:31:07.482\t3\t25+1\t201',
		'2\t8\tTobin Achterra\tBrindlecott\t52\t+2.114\t1\t18\t200',
		'Ret\t14\tPriya Caldesh\tPellworth\t31\tGearbox\t2\t\t',
		'4\t5\tJoren Veik\tPellworth\t0\tDNS\t4\t0\t'
	);
	assert.deepEqual( rows[ 0 ], {
		number: '27',
		name: 'Ilse Varnholt',
		team: 'Quillgate',
		laps: '52',
		time: '1:31:07.482',
		grid: '3',
		points: '25+1',
	} );
	assert.equal( rows[ 2 ].state, 'dnf' );
	assert.equal( rows[ 2 ].time, 'Gearbox' );
	assert.equal( 'position' in rows[ 2 ], false );
	assert.equal( rows[ 3 ].state, 'dns' );
	assert.equal( 'position' in rows[ 3 ], false );
	assert.equal( 'time' in rows[ 3 ], false );
	assert.deepEqual( columns.sort(), [
		'change',
		'grid',
		'laps',
		'number',
		'points',
		'team',
		'time',
	] );
	assert.equal( labels.name, 'Driver' );
	assert.equal( labels.team, 'Constructor' );
	assert.deepEqual( ignored, [ 'Kph' ] );
	assert.equal( isGrouped, false );
} );

test( 'Leaves out positions that the block counts itself, and keeps ties', () => {
	assert.equal(
		'position' in paste( 'Pos\tDriver\tTime', '1\tA\t58.1', '2.\tB\t58.3' ).rows[ 1 ],
		false
	);
	const { rows } = paste(
		'Pos\tDriver\tTime',
		'1st\tA\t58.1',
		'2\tB\t58.3',
		'2\tC\t58.3',
		'4\tD\t58.9'
	);
	assert.deepEqual(
		rows.map( ( { position } ) => position ),
		[ undefined, '2', '2', undefined ]
	);
} );

test( 'Reads an endurance race with classes, crews and both positions', () => {
	const { rows, labels, isGrouped } = paste(
		'Pos\tPIC\tNo\tTeam\tDrivers\tCar\tClass\tLaps\tGap\tPits',
		'1\t1\t8\tQuillgate Racing\tVarnholt / Solvane / Ondaro\tQ9\tPrototype\t181\t-\t7',
		'2\t2\t11\tVarrick\tCaldesh / Veik\tV12R\tPrototype\t181\t+41.220\t7',
		'3\t1\t63\tPellworth\tMarrable / Achterra\tGT\tGrand touring\t166\t+15 laps\t8'
	);
	assert.equal( isGrouped, true );
	assert.equal( rows[ 0 ].name, 'Quillgate Racing' );
	assert.equal( rows[ 0 ].crew, 'Varnholt / Solvane / Ondaro' );
	assert.equal( rows[ 0 ].car, 'Q9' );
	assert.equal( 'gap' in rows[ 0 ], false );
	assert.equal( rows[ 2 ].class, 'Grand touring' );
	assert.equal( 'classPosition' in rows[ 2 ], false );
	assert.deepEqual( labels, { name: 'Team', crew: 'Drivers', car: 'Car' } );
} );

test( 'Takes a row with one name as the class of those after it', () => {
	const { rows, isGrouped } = paste(
		'Pos\tTeam\tLaps',
		'Prototype\t\t',
		'1\tQuillgate\t181',
		'2\tVarrick\t181',
		'Grand touring\t\t',
		'1\tPellworth\t166',
		'Not classified\t\t',
		'\tBrindlecott\t12'
	);
	assert.equal( isGrouped, true );
	assert.deepEqual(
		rows.map( ( row ) => [ row.class, row.position, row.state ].map( ( value ) => value ?? '' ) ),
		[
			[ 'Prototype', '', '' ],
			[ 'Prototype', '', '' ],
			[ 'Grand touring', '', '' ],
			[ 'Grand touring', '', 'nc' ],
		]
	);
} );

test( 'Reads a rally with several things in one column', () => {
	const { rows, columns, ignored } = paste(
		'POS\tNO\tDRIVER / CO-DRIVER / VEHICLE\tTOTAL TIME [PENALTY]\tDIFF 1ST (PREV)',
		'1\t4\tMika Solvane / Edda Rourke / Q9 Rally\t1:21:32.9\t',
		'2\t9\tRafe Ondaro / Lio Brandt\t1:22:52.0 [10.0]\t+1:19.1 (+33.1)'
	);
	assert.deepEqual( rows[ 1 ], {
		number: '9',
		name: 'Rafe Ondaro',
		crew: 'Lio Brandt',
		time: '1:22:52.0',
		penalty: '10.0',
		gap: '+1:19.1',
		interval: '+33.1',
	} );
	assert.equal( rows[ 0 ].car, 'Q9 Rally' );
	assert.ok( columns.includes( 'penalty' ) );
	assert.deepEqual( ignored, [] );
} );

test( 'Reads the parts of qualifying, and keeps their names', () => {
	const { rows, columns, labels } = paste(
		'Pos\tDriver\tTeam\tQ1\tQ2\tQ3',
		'1\tA\tX\t1:21.1\t1:20.4\t1:19.8',
		'2\tB\tY\t1:21.0\t—\t—'
	);
	assert.equal( rows[ 0 ].part3, '1:19.8' );
	assert.equal( 'part2' in rows[ 1 ], false );
	assert.ok( columns.includes( 'time' ) );
	assert.equal( labels.part1, 'Q1' );
	assert.equal(
		paste( 'Pos\tDriver\tA\tB\tQF\tSF\tF', '1\tA\t1\t\t2\t3\t4' ).labels.part5,
		'F'
	);
} );

test( 'Reads cells in quotes with several lines', () => {
	const { rows } = paste(
		'Pos\tDriver / Co-driver\tTime',
		'1\t"Mika Solvane',
		'Edda ""Ed"" Rourke"\t2:05.9'
	);
	assert.deepEqual( rows, [
		{ name: 'Mika Solvane', crew: 'Edda "Ed" Rourke', time: '2:05.9' },
	] );
} );

test( 'Finds the headings under a title, and a position without one', () => {
	const { rows } = paste(
		'Thornmere 200\t\t',
		'\tDriver\tTime',
		'1\tA\t58.1',
		'DNF\tB\tEngine'
	);
	assert.deepEqual( rows, [
		{ name: 'A', time: '58.1' },
		{ name: 'B', time: 'Engine', state: 'dnf' },
	] );
} );

test( 'Reads a column for the status, and keeps the reason', () => {
	const { rows, columns } = paste(
		'Pos\tDriver\tLaps\tStatus',
		'1\tA\t52\tFinished',
		'2\tB\t52\tRetired',
		'3\tC\t9\tDisqualified',
		'4\tD\t51\tClutch'
	);
	assert.deepEqual(
		rows.map( ( { state, position, time } ) => [ state, position, time ] ),
		[
			[ undefined, undefined, undefined ],
			[ 'dnf', '2', undefined ],
			[ 'dsq', undefined, undefined ],
			[ undefined, '4', 'Clutch' ],
		]
	);
	assert.equal( columns.includes( 'state' ), false );
} );

test( 'Does not guess without headings', () => {
	assert.equal( paste( '1\tA\t58.1', '2\tB\t58.3' ), null );
	assert.equal( paste( 'Driver', 'A', 'B' ), null );
} );

test( 'Fills cells from a table without headings', () => {
	const rows = [ { name: 'A', time: '1' }, { name: 'B' } ];
	assert.deepEqual(
		plain( fillCells( rows, getCells( '', '3\t4\n5\t6' ), 1, [ 'time', 'points' ] ) ),
		[ { name: 'A', time: '1' }, { name: 'B', time: '3', points: '4' }, { time: '5', points: '6' } ]
	);
	assert.equal( fillCells( rows, getCells( '', '3\t4' ), 0, [ 'time' ] ), null );
} );

test( 'Keeps empty cells and reads a state when it fills cells', () => {
	const rows = [ { name: 'A', points: '1' }, { name: 'B', points: '2' }, { name: 'C' } ];
	assert.deepEqual(
		plain( fillCells( rows, getCells( '', '25\n\n15\n' ), 0, [ 'points' ] ) ),
		[ { name: 'A', points: '25' }, { name: 'B', points: '' }, { name: 'C', points: '15' } ]
	);
	assert.deepEqual(
		plain( fillCells( rows, getCells( '', 'DNF\nDSQ' ), 1, [ 'position' ] ) )[ 2 ],
		{ name: 'C', state: 'dsq' }
	);
	assert.equal( getCells( '', 'Ann\n' ), null );
} );

test( 'Counts on after a tie, so that a disqualification moves the others up', () => {
	const { rows } = paste(
		'Pos\tDriver',
		'1\tA',
		'2\tB',
		'3\tC',
		'=4\tD',
		'=4\tE',
		'6\tF'
	);
	rows[ 1 ] = setState( rows[ 1 ], 'dsq' );
	assert.deepEqual( plain( getPositions( rows, false ) ), [
		'1',
		'',
		'2',
		'=4',
		'=4',
		'5',
	] );
} );

test( 'Reads a state with a reason, and not a word that starts like one', () => {
	const { rows } = paste(
		'Pos\tDriver\tTime',
		'1\tA\t58.1',
		'\tB\tDNF (gearbox)',
		'\tC\tRet - accident',
		'DNF (R)\tD\t',
		'\tE\tDNS: engine',
		'\tF\tOut of fuel'
	);
	assert.deepEqual(
		rows.map( ( { state, time } ) => [ state, time ] ),
		[
			[ undefined, '58.1' ],
			[ 'dnf', 'gearbox' ],
			[ 'dnf', 'accident' ],
			[ 'dnf', undefined ],
			[ 'dns', 'engine' ],
			[ undefined, 'Out of fuel' ],
		]
	);
} );

test( 'Keeps an entry that has only a name, and leaves out remarks', () => {
	const { rows, isGrouped } = paste(
		'Pos\tDriver\tTeam',
		'\tZed\t',
		'Fastest lap: Ann, 0:58.2\t\t',
		'\tAnn\tQuillgate'
	);
	assert.deepEqual( rows, [ { name: 'Zed' }, { name: 'Ann', team: 'Quillgate' } ] );
	assert.equal( isGrouped, false );
} );

test( 'Reads headings with a line break as one, and else as several', () => {
	const { rows, ignored } = paste(
		'Pos\t"Car\nNo"\t"Driver\nCo-driver"\t"Best\nlap"\tLaps\t"Gap to\nleader"',
		'1\t27\t"Ann Lee\nBo Ray\n"\t58.1\t52\t',
		'2\t8\t"Cy Dow\n"\t58.4\t51\t+1 lap'
	);
	assert.deepEqual( rows, [
		{ number: '27', name: 'Ann Lee', crew: 'Bo Ray', best: '58.1', laps: '52' },
		{ number: '8', name: 'Cy Dow', best: '58.4', laps: '51', gap: '+1 lap' },
	] );
	assert.deepEqual( ignored, [] );
} );

test( 'Does not take the last stage for the time of a rally', () => {
	const { columns, labels } = paste(
		'Pos\tDriver\tSS9\tSS 10',
		'1\tA\t9:48.2\t5:01.0'
	);
	assert.equal( columns.includes( 'time' ), false );
	assert.deepEqual( [ labels.part1, labels.part2 ], [ 'SS9', 'SS 10' ] );
} );

test( 'Reads arrows, invisible characters and headings of the block', () => {
	const { rows } = plain(
		readResults(
			getCells( '', 'Pos\u{200b}\t+/-\tFahrer\tZeit\n1\t▲ 2\tA\t58.1\n2\t▼1\tB\t58.2\n3\t=\tC\t58.3' ),
			{ name: 'Fahrer', time: 'Zeit' }
		)
	);
	assert.deepEqual(
		rows.map( ( { change, time } ) => [ change, time ] ),
		[ [ '+2', '58.1' ], [ '-1', '58.2' ], [ '0', '58.3' ] ]
	);
} );

// Reads a paste into a table, and gives it in short: position or state, name and values.
const merge = ( before, keys, ...lines ) => {
	const result = plain(
		mergeResults(
			{ columns: [], ...before },
			readResults( getCells( '', lines.join( '\n' ) ) )
		)
	);
	if ( ! result ) {
		return null;
	}
	const places = getPositions( result.rows, result.isGrouped );
	return {
		...result,
		table: result.rows
			.map( ( row, index ) =>
				[
					places[ index ] || row.state,
					row.name,
					...keys.map( ( key ) => row[ key ] ?? '-' ),
				].join( ' ' )
			)
			.join( ', ' ),
	};
};
const race = {
	columns: [ 'number', 'team', 'grid', 'laps', 'gap', 'interval', 'points' ],
	rows: [
		[ '1', 'Ann Lee', '52', '', '', '25' ],
		[ '2', 'Bob Brack', '52', '+1', '+1', '18' ],
		[ '3', 'Cy Dorn', '51', '+9', '+8', '15' ],
		[ '4', 'Dee Veik', '51', '+12', '+3', '12' ],
	].map( ( [ number, name, laps, gap, interval, points ] ) => ( {
		number,
		name,
		team: 'Quillgate',
		grid: number,
		laps,
		gap: gap || undefined,
		interval: interval || undefined,
		points,
	} ) ),
};

test( 'A paste during the race keeps the columns that it does not have', () => {
	const { table, columns, missing, cleared } = merge(
		race,
		[ 'team', 'grid', 'laps', 'gap', 'interval', 'points' ],
		'Pos\tDriver\tGap',
		'1\tANN LEE\t',
		'2\tC. Dorn\t+0.5',
		'3\tBrack\t+2',
		'4\tDee Veik\t+14'
	);
	assert.equal(
		table,
		'1 Ann Lee Quillgate 1 52 - - 25, 2 Cy Dorn Quillgate 3 - +0.5 - -, 3 Bob Brack Quillgate 2 - +2 - -, 4 Dee Veik Quillgate 4 51 +14 - 12'
	);
	assert.deepEqual( columns.sort(), [ ...race.columns ].sort() );
	assert.deepEqual( missing, [] );
	assert.deepEqual( cleared, [ 'laps', 'interval', 'points' ] );
} );

test( 'A paste with only an order keeps the gaps that are still true', () => {
	assert.equal(
		merge(
			race,
			[ 'gap', 'interval' ],
			'Pos\tNo\tDriver',
			'1\t1\tAnn Lee',
			'2\t2\tBob Brack',
			'3\t4\tDee Veik',
			'4\t3\tCy Dorn'
		).table,
		'1 Ann Lee - -, 2 Bob Brack +1 +1, 3 Dee Veik - -, 4 Cy Dorn - -'
	);
} );

test( 'A paste names the cars that it does not have, and keeps them', () => {
	const out = {
		...race,
		rows: race.rows.map( ( row ) =>
			row.name === 'Bob Brack'
				? { ...row, state: 'dnf', time: 'Gearbox' }
				: row
		),
	};
	const top = merge( out, [], 'Pos\tDriver', '1\tDee Veik', '2\tAnn Lee' );
	assert.equal( top.table, '1 Dee Veik, 2 Ann Lee, 3 Cy Dorn, dnf Bob Brack' );
	assert.deepEqual( top.missing, [ 'Cy Dorn' ] );

	const rest = merge( race, [], 'Pos\tDriver', '3\tDee Veik', '4\tCy Dorn' );
	assert.equal( rest.table, '1 Ann Lee, 2 Bob Brack, 3 Dee Veik, 4 Cy Dorn' );

	const listed = merge(
		out,
		[ 'time' ],
		'Pos\tDriver\tGap',
		'1\tCy Dorn\t',
		'2\tAnn Lee\t+3',
		'3\tDee Veik\t+4',
		'4\tBob Brack\t'
	);
	assert.equal(
		listed.table,
		'1 Cy Dorn -, 2 Ann Lee -, 3 Dee Veik -, dnf Bob Brack Gearbox'
	);
	const back = merge( out, [], 'Pos\tDriver', '1\tBob Brack', '2\tAnn Lee' );
	assert.ok( back.table.startsWith( '1 Bob Brack, 2 Ann Lee, 3 Cy Dorn' ) );
} );

test( 'A paste about other cars is not brought together', () => {
	assert.equal( merge( race, [], 'Pos\tDriver', '1\tZed', '2\tYan' ), null );
} );

test( 'A paste of the whole order keeps the classes', () => {
	const classes = {
		columns: [ 'class' ],
		groupByClass: true,
		rows: [
			{ name: 'Ann', class: 'P', number: '1', crew: 'Lee / I. Varnholt' },
			{ name: 'Gus', class: 'GT', number: '51' },
			{ name: 'Bob', class: 'P', number: '2' },
			{ name: 'Hal', class: 'GT', number: '52' },
		],
	};
	const { table, isGrouped } = merge(
		classes,
		[ 'class' ],
		'Pos\tNo\tDriver',
		'1\t2\tBob',
		'2\t1\tVARNHOLT',
		'3\t52\tHal',
		'4\t51\tGus'
	);
	assert.equal( isGrouped, true );
	assert.equal( table, '1 Bob P, 2 Ann P, 1 Hal GT, 2 Gus GT' );
} );
