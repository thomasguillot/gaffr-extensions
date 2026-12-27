/**
 * Reads what spreadsheets and web pages put on the clipboard, in a browser.
 *
 * Needs no site. The files are in tests/clipboard, and its README says where each is from.
 */

import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const at = ( path ) => fileURLToPath( new URL( path, import.meta.url ) );
const read = ( path ) => readFileSync( at( path ), 'utf8' );

const CREWS = [
	{
		number: '8',
		name: 'Quillgate Racing',
		crew: 'Ilse Varnholt / Mika Solvane / Rafe Ondaro',
		laps: '214',
	},
	{
		number: '11',
		name: 'Varrick & Sons',
		crew: 'Priya Caldesh / Joren Veik',
		laps: '214',
		gap: '+41.220',
	},
	{
		number: '50',
		name: 'Halvorne',
		crew: 'Anneke Torvill',
		laps: '88',
		gap: 'Hybrid system',
		state: 'dnf',
	},
];
const EXPECTED = {
	'cocoa.html': CREWS,
	'excel.html': CREWS,
	'google-sheets.html': CREWS,
	// LibreOffice saw a number in this cell.
	'libreoffice.html': CREWS.map( ( row ) =>
		row.gap === '+41.220' ? { ...row, gap: '41.22' } : row
	),
	'web-page.html': [
		{
			class: 'Prototype',
			number: '8',
			name: 'Ilse Varnholt / Mika Solvane',
			laps: '214',
			time: '6:01:17.551',
		},
		{
			class: 'Prototype',
			number: '11',
			name: 'Priya Caldesh / Joren Veik',
			laps: '214',
			time: '+41.220',
		},
		{
			class: 'Grand touring',
			number: '63',
			name: 'Lucia Marrable',
			laps: '196',
			time: '+18 laps',
		},
		{
			class: 'Grand touring',
			number: '92',
			name: 'Osk Fenwarren',
			laps: '88',
			time: 'Gearbox',
			state: 'dnf',
		},
	],
};

// Merged cells that are easy to misread: what a page has, and what comes out of it.
const TABLES = {
	'A tie in one cell': [
		'<tr><th>Pos<th>Driver<th>Time<tr><td>1<td>Ann<td>58.1<tr><td rowspan=2>2<td>Bob<td>1:00.2<tr><td>Cy<td>1:00.2<tr><td>4<td>Dee<td>1:00.9',
		[
			{ name: 'Ann', time: '58.1' },
			{ name: 'Bob', time: '1:00.2', position: '2' },
			{ name: 'Cy', time: '1:00.2', position: '2' },
			{ name: 'Dee', time: '1:00.9' },
		],
	],
	'Headings under a heading': [
		'<tr><th rowspan=2>Pos<th rowspan=2>Driver<th colspan=3>Qualifying times<tr><th>Q1<th>Q2<th>Q3<tr><td>1<td>Ann<td>1:21.1<td>1:20.4<td>1:19.8',
		[ { name: 'Ann', part1: '1:21.1', part2: '1:20.4', part3: '1:19.8' } ],
	],
	'Two columns under one heading': [
		'<tr><th>Pos<th>Team<th colspan=2>Drivers<th>Laps<tr><td>1<td>Quillgate<td>Ann<td>Bob<td>52',
		[ { name: 'Quillgate', crew: 'Ann / Bob', laps: '52' } ],
	],
	'A class across the table': [
		'<tr><th>Driver<th>Laps<tr><td colspan=2>Prototype<tr><td>Ann<td>9<tr><td colspan=2>Grand touring<tr><td>Bob<td>8',
		[
			{ name: 'Ann', laps: '9', class: 'Prototype' },
			{ name: 'Bob', laps: '8', class: 'Grand touring' },
		],
	],
	'Two that retired, with a merged status and merged laps': [
		'<tr><th>Pos<th>Driver<th>Laps<tr><td>1<td>Ann<td>52<tr><td rowspan=2>DNF<td>Bob<td rowspan=2>31<tr><td>Cy',
		[
			{ name: 'Ann', laps: '52' },
			{ name: 'Bob', laps: '31', state: 'dnf' },
			{ name: 'Cy', laps: '31', state: 'dnf' },
		],
	],
	'A list of drivers with a class over them': [
		'<tr><th>Class<th>Driver<tr><td rowspan=2>Prototype<td>Ann<tr><td>Bob',
		[
			{ class: 'Prototype', name: 'Ann' },
			{ class: 'Prototype', name: 'Bob' },
		],
	],
};

const browser = await chromium.launch();
const page = await browser.newPage();
await page.addScriptTag( { path: at( '../assets/table.js' ) } );
const readRows = ( html ) =>
	page.evaluate( ( copied ) => {
		const { getCells, readResults } = window.gaffrRacing;
		return readResults( getCells( copied, '' ) )?.rows;
	}, html );

let failed = 0;
async function check( name, html, rows ) {
	try {
		assert.deepEqual( await readRows( html ), rows );
		console.log( 'ok    ' + name );
	} catch ( error ) {
		failed++;
		console.log( 'FAIL  ' + name + '\n' + error.message );
	}
}
const files = readdirSync( at( 'clipboard' ) ).filter( ( name ) =>
	name.endsWith( '.html' )
);
assert.deepEqual( files.sort(), Object.keys( EXPECTED ) );
for ( const name of files ) {
	await check( name, read( 'clipboard/' + name ), EXPECTED[ name ] );
}
for ( const [ name, [ html, rows ] ] of Object.entries( TABLES ) ) {
	await check( name, '<table>' + html + '</table>', rows );
}
await browser.close();
process.exitCode = failed ? 1 : 0;
