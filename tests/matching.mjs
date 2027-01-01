// Run with: node --test tests/matching.mjs
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { count, matches, plain } from '../assets/matching.js';

const { items, cases, counts } = JSON.parse( readFileSync( new URL( 'cases.json', import.meta.url ) ) );

for ( const { name, chosen, search, expect } of cases ) {
	test( name, () => assert.deepEqual( items.filter( ( item ) => matches( item, chosen, search ) ).map( ( item ) => item.id ), expect ) );
}
for ( const { name, chosen, search, group, slug, expect } of counts ) {
	test( name, () => assert.equal( count( items, chosen, search, group, slug ), expect ) );
}
test( 'search text loses accents and capitals', () => assert.equal( plain( '  Rehabilitación ' ), 'rehabilitacion' ) );
