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
const { fillCells, getCells, getPositions, readResults } =
	context.window.gaffrRacing;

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
		[ '1', '2', '2', '4' ]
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
			[ undefined, '1', undefined ],
			[ 'dnf', '2', undefined ],
			[ 'dsq', undefined, undefined ],
			[ undefined, '4', 'Clutch' ],
		]
	);
	assert.equal( columns.includes( 'state' ), false );
} );

test( 'Does not guess without headings', () => {
	assert.equal( paste( '1\tA\t58.1', '2\tB\t58.3' ), null );
	assert.equal( getCells( '', 'Some words\nand more' ), null );
} );

test( 'Fills cells from a table without headings', () => {
	const rows = [ { name: 'A', time: '1' }, { name: 'B' } ];
	assert.deepEqual(
		plain( fillCells( rows, [ [ '3', '4' ], [ '5', '6' ] ], 1, [ 'time', 'points' ] ) ),
		[ { name: 'A', time: '1' }, { name: 'B', time: '3', points: '4' }, { time: '5', points: '6' } ]
	);
	assert.equal( fillCells( rows, [ [ '3', '4' ] ], 0, [ 'time' ] ), null );
} );
