import { describe, expect, it } from 'vitest';
import {
	formFields,
	insertTag,
	moveRow,
	tagsFor,
	updateRow,
	urlTakesTags,
} from '../../src/editor/merge-tags';

const field = ( type, name, label = '' ) => ( {
	name: `formwright/field-${ type }`,
	attributes: { name, label },
	innerBlocks: [],
} );

const fields = formFields( [
	field( 'text', 'name', 'Name' ),
	{ name: 'core/columns', innerBlocks: [ field( 'email', 'email' ) ] },
] );

const tagNames = ( list ) => list.map( ( item ) => item.tag );

describe( 'form fields', () => {
	it( 'walks wrappers, skips the confirmation and names like the server', () => {
		const list = formFields( [
			field( 'text', 'name' ),
			field( 'text', 'name' ),
			field( 'number', '' ),
			field( 'text', '2nd Choice' ),
			{
				name: 'formwright/confirmation',
				innerBlocks: [ field( 'text', 'no' ) ],
			},
			{
				name: 'formwright/form',
				innerBlocks: [ field( 'text', 'nor' ) ],
			},
		] );
		expect( list.map( ( item ) => item.name ) ).toEqual( [
			'name',
			'name-2',
			'number',
			'f-2nd-choice',
		] );
	} );
} );

describe( 'tags offered', () => {
	it( 'offers only email fields for recipients', () => {
		const tags = tagsFor( 'to', fields );
		expect( tagNames( tags.fields ) ).toEqual( [ '{field:email}' ] );
		expect( tags.general ).toEqual( [] );
	} );

	it( 'offers every field, the global tags and all_fields in text', () => {
		const tags = tagsFor( 'text', fields );
		expect( tagNames( tags.fields ) ).toEqual( [
			'{field:name}',
			'{field:email}',
		] );
		expect( tagNames( tags.general ) ).toContain( '{all_fields}' );
		expect( tagNames( tags.general ) ).toContain( '{user:display_name}' );
	} );

	it( 'has no all_fields for an address', () => {
		expect( tagNames( tagsFor( 'url', fields ).general ) ).not.toContain(
			'{all_fields}'
		);
	} );
} );

describe( 'insertion', () => {
	it( 'inserts at the caret, replaces a selection, appends without one', () => {
		expect( insertTag( 'text', 'Hi !', [ 3, 3 ], '{x}' ) ).toEqual( {
			value: 'Hi {x}!',
			caret: 6,
		} );
		expect( insertTag( 'text', 'Hi you', [ 3, 6 ], '{x}' ).value ).toBe(
			'Hi {x}'
		);
		expect( insertTag( 'text', 'Hi ', null, '{x}' ).value ).toBe(
			'Hi {x}'
		);
		expect( insertTag( 'text', 'a', [ 9, 9 ], '{x}' ).value ).toBe(
			'a{x}'
		);
	} );

	it( 'adds a recipient tag as its own entry', () => {
		const to = ( value, at ) =>
			insertTag( 'to', value, null === at ? null : [ at, at ], '{t}' )
				.value;
		expect( to( '', null ) ).toBe( '{t}' );
		expect( to( 'a@b.org', null ) ).toBe( 'a@b.org, {t}' );
		expect( to( 'a@b.org, ', null ) ).toBe( 'a@b.org, {t}' );
		expect( to( 'a@b.org, c@d.org', 2 ) ).toBe( 'a@b.org, {t}, c@d.org' );
		expect( to( 'a@b.org', 0 ) ).toBe( '{t}, a@b.org' );
	} );

	it( 'puts tags only after ? or #', () => {
		expect( urlTakesTags( 'https://a.org/x' ) ).toBe( false );
		expect(
			insertTag( 'url', 'https://a.org/x', [ 3, 3 ], '{t}' )
		).toBeNull();
		const url = 'https://a.org/?n=';
		expect( insertTag( 'url', url, [ 0, 0 ], '{t}' ).value ).toBe(
			url + '{t}'
		);
		expect(
			insertTag( 'url', url + '&m=1', [ 17, 17 ], '{t}' ).value
		).toBe( url + '{t}&m=1' );
		expect( insertTag( 'url', 'https://a.org/#', null, '{t}' ).value ).toBe(
			'https://a.org/#{t}'
		);
	} );
} );

describe( 'notification rows', () => {
	// As 1.1.0 or another tool may have stored them.
	const rows = [ { to: 'a@b.org', extra: { keep: 1 } }, {}, 'junk' ];

	it( 'changes one row and leaves the others exactly as stored', () => {
		const before = JSON.stringify( rows );
		const next = updateRow( rows, 1, { subject: 'S' } );
		expect( next[ 0 ] ).toBe( rows[ 0 ] );
		expect( next[ 2 ] ).toBe( 'junk' );
		expect( next[ 1 ] ).toEqual( { subject: 'S' } );
		expect( JSON.stringify( rows ) ).toBe( before );
		expect( updateRow( rows, 0, { to: '' } )[ 0 ] ).toEqual( {
			to: '',
			extra: { keep: 1 },
		} );
	} );

	it( 'moves rows within the list only', () => {
		expect( moveRow( rows, 0, -1 ) ).toBe( rows );
		expect( moveRow( rows, 0, 1 ) ).toEqual( [ {}, rows[ 0 ], 'junk' ] );
	} );
} );
