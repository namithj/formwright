/**
 * The logic of the merge-tag picker and of the notification rows. No React, so
 * that it can be tested on its own.
 *
 * Which tags work where follows the server (Merge_Tags): a recipient takes only
 * an email field, as a whole entry between commas; a redirect address takes tags
 * only in its query or fragment and has no {all_fields}.
 */
import { __ } from '@wordpress/i18n';

const FORM_BLOCK = 'formwright/form';
const CONFIRMATION_BLOCK = 'formwright/confirmation';
const FIELD_PREFIX = 'formwright/field-';
const NAME = /^[a-z][a-z0-9_-]{0,63}$/;

/**
 * The tags every form has (C-6.2), without {all_fields}.
 *
 * @return {Array<{tag: string, label: string}>} Tags with their labels.
 */
export function globalTags() {
	return [
		[ 'form:title', __( 'Form title', 'formwright' ) ],
		[ 'form:id', __( 'Form ID', 'formwright' ) ],
		[ 'entry:id', __( 'Entry number', 'formwright' ) ],
		[ 'entry:date', __( 'Entry date', 'formwright' ) ],
		[ 'site:name', __( 'Site name', 'formwright' ) ],
		[ 'site:url', __( 'Site address', 'formwright' ) ],
		[ 'page:url', __( 'Page address', 'formwright' ) ],
		[ 'page:title', __( 'Page title', 'formwright' ) ],
		[ 'user:id', __( 'User ID', 'formwright' ) ],
		[ 'user:email', __( 'User email', 'formwright' ) ],
		[ 'user:display_name', __( 'User name', 'formwright' ) ],
	].map( ( [ name, label ] ) => ( { tag: `{${ name }}`, label } ) );
}

/**
 * The field name the server uses for a stored name (Schema_Resolver::derive_name).
 *
 * @param {string | undefined} raw  Stored name.
 * @param {string}             type Field type.
 * @return {string} A valid name.
 */
function deriveName( raw, type ) {
	const text = 'string' === typeof raw ? raw : '';
	if ( NAME.test( text ) ) {
		return text;
	}
	let name = text
		.replace( /[A-Z]/g, ( letter ) => letter.toLowerCase() )
		.replace( /[^a-z0-9_-]+/g, '-' )
		.replace( /^[-_]+|[-_]+$/g, '' );
	if ( '' === name ) {
		name = type;
	} else if ( ! /^[a-z]/.test( name ) ) {
		name = 'f-' + name;
	}
	return name.slice( 0, 64 );
}

/**
 * The fields of a form, in document order, named as the server names them.
 *
 * @param {Array} blocks Inner blocks of the form block.
 * @return {Array<{name: string, label: string, type: string}>} Fields.
 */
export function formFields( blocks ) {
	const fields = [];
	const taken = new Set();
	const walk = ( list ) => {
		for ( const block of list || [] ) {
			if (
				FORM_BLOCK === block.name ||
				CONFIRMATION_BLOCK === block.name
			) {
				continue;
			}
			if ( block.name?.startsWith( FIELD_PREFIX ) ) {
				const type = block.name.slice( FIELD_PREFIX.length );
				const base = deriveName( block.attributes?.name, type );
				let name = base;
				for ( let n = 2; taken.has( name ); n++ ) {
					name = base.slice( 0, 63 - String( n ).length ) + '-' + n;
				}
				taken.add( name );
				fields.push( {
					name,
					type,
					label: String( block.attributes?.label || '' ),
				} );
			}
			walk( block.innerBlocks );
		}
	};
	walk( blocks );
	return fields;
}

/**
 * The tags a control offers.
 *
 * @param {'to'|'text'|'url'}                                  context Kind of control.
 * @param {Array<{name: string, label: string, type: string}>} fields  Fields of the form.
 * @return {{fields: Array, general: Array}} Field tags and the other tags.
 */
export function tagsFor( context, fields ) {
	const usable =
		'to' === context
			? fields.filter( ( field ) => 'email' === field.type )
			: fields;
	const fieldTags = usable.map( ( { name, label } ) => ( {
		tag: `{field:${ name }}`,
		label: label ? `${ label } (${ name })` : name,
	} ) );
	if ( 'to' === context ) {
		return { fields: fieldTags, general: [] };
	}
	const general = globalTags();
	if ( 'url' !== context ) {
		general.unshift( {
			tag: '{all_fields}',
			label: __( 'All fields', 'formwright' ),
		} );
	}
	return { fields: fieldTags, general };
}

/**
 * Whether a redirect address has a place for a tag.
 *
 * @param {string} value Address.
 * @return {boolean} True when it has a query or a fragment.
 */
export function urlTakesTags( value ) {
	return /[?#]/.test( value || '' );
}

/**
 * A recipient list with a tag added as an entry of its own at or after a position.
 *
 * @param {string} value Recipients.
 * @param {number} at    Position.
 * @param {string} tag   Tag.
 * @return {{value: string, caret: number}} New value and caret.
 */
function insertRecipient( value, at, tag ) {
	let position = at;
	// Inside an entry: go to its end, a tag works only on its own.
	if ( ! /(^|[,;])\s*$/.test( value.slice( 0, position ) ) ) {
		const next = value.slice( position ).search( /[,;]/ );
		position = -1 === next ? value.length : position + next;
	}
	let before = value.slice( 0, position ).replace( /\s+$/, '' );
	if ( before ) {
		before += /[,;]$/.test( before ) ? ' ' : ', ';
	}
	let after = value.slice( position ).replace( /^\s+/, '' );
	if ( after && ! /^[,;]/.test( after ) ) {
		after = ', ' + after;
	}
	return { value: before + tag + after, caret: ( before + tag ).length };
}

/**
 * Insert a tag at the caret.
 *
 * @param {'to'|'text'|'url'} context Kind of control.
 * @param {string}            value   Current value.
 * @param {number[]|null}     caret   Selection [start, end], or null when the control never had one (the end).
 * @param {string}            tag     Tag.
 * @return {{value: string, caret: number}|null} New value and caret, or null when the address takes no tag.
 */
export function insertTag( context, value, caret, tag ) {
	const length = value.length;
	let [ start, end ] = caret || [ length, length ];
	start = Math.min( start, length );
	end = Math.min( Math.max( end, start ), length );

	if ( 'to' === context ) {
		return insertRecipient( value, end, tag );
	}
	if ( 'url' === context ) {
		if ( ! urlTakesTags( value ) ) {
			return null;
		}
		if ( start <= value.search( /[?#]/ ) ) {
			start = length;
			end = length;
		}
	}
	return {
		value: value.slice( 0, start ) + tag + value.slice( end ),
		caret: start + tag.length,
	};
}

/**
 * Rows with one row changed. Every other row, and every key not named, stays as stored.
 *
 * @param {Array}  rows  Stored rows.
 * @param {number} index Row.
 * @param {Object} patch Changed keys.
 * @return {Array} New rows.
 */
export function updateRow( rows, index, patch ) {
	return rows.map( ( row, i ) =>
		i === index ? { ...row, ...patch } : row
	);
}

/**
 * Rows with one row moved by an offset.
 *
 * @param {Array}  rows  Stored rows.
 * @param {number} index Row.
 * @param {number} delta -1 or 1.
 * @return {Array} New rows, or the same ones when the move leaves the list.
 */
export function moveRow( rows, index, delta ) {
	const target = index + delta;
	if ( target < 0 || target >= rows.length ) {
		return rows;
	}
	const next = [ ...rows ];
	next.splice( target, 0, ...next.splice( index, 1 ) );
	return next;
}
