const { test } = require( 'node:test' );
const assert = require( 'node:assert' );
const { getChanges } = require( './set-version' );

const CHANGELOG = `# Changelog

## [1.2.0](https://example.test/compare/1.1.0...1.2.0) (2026-01-02)

### Features

* **hockey:** add a period ([abc1234](https://example.test/commit/abc1234))
* **rugby:** add a [kind](https://example.test/kind) ([abc1235](https://example.test/commit/abc1235)), closes [#1](https://example.test/1)
* require a newer Gaffr ([abc1236](https://example.test/commit/abc1236))

## 1.1.0 (2026-01-01)

* **rugby:** old
`;

test( 'an extension gets its own changes and those of all, of one version', () => {
	assert.deepStrictEqual( getChanges( CHANGELOG, '1.2.0', 'rugby' ), [
		'* Add a kind',
		'* Require a newer Gaffr',
	] );
	assert.deepStrictEqual( getChanges( CHANGELOG, '1.1.0', 'hockey' ), [] );
} );
