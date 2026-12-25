/**
 * A text control with a merge-tag picker that inserts at the caret.
 */
import { useRef } from '@wordpress/element';
import {
	DropdownMenu,
	MenuGroup,
	MenuItem,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { insertTag, tagsFor, urlTakesTags } from './merge-tags';

/**
 * The control and its picker.
 *
 * @param {Object}                  props           Props.
 * @param {string}                  props.label     Control label.
 * @param {string}                  props.value     Current value.
 * @param {(value: string) => void} props.onChange  Called with the new value.
 * @param {Array}                   props.fields    Fields of the form, from formFields().
 * @param {'to'|'text'|'url'}       props.context   Which tags apply.
 * @param {boolean}                 props.multiline Whether it is a textarea.
 * @param {string}                  props.help      Help text.
 * @return {Element} Control.
 */
export function MergeTagField( {
	label,
	value,
	onChange,
	fields,
	context = 'text',
	multiline = false,
	help,
} ) {
	const wrapper = useRef( null );
	const caret = useRef( null );
	const text = 'string' === typeof value ? value : '';
	const tags = tagsFor( context, fields );
	const blocked = 'url' === context && ! urlTakesTags( text );
	const Control = multiline ? TextareaControl : TextControl;

	const remember = ( event ) => {
		if ( event.target.matches( 'input, textarea' ) ) {
			caret.current = [
				event.target.selectionStart,
				event.target.selectionEnd,
			];
		}
	};

	const insert = ( tag ) => {
		const next = insertTag( context, text, caret.current, tag );
		if ( ! next ) {
			return;
		}
		caret.current = [ next.caret, next.caret ];
		onChange( next.value );
		// After the menu has closed and the new value is in the control.
		const node = wrapper.current;
		// The closing menu gives the focus back to its button first, so wait for that.
		const view = node.ownerDocument.defaultView;
		view.requestAnimationFrame( () =>
			view.setTimeout( () => {
				const input = node.querySelector( 'input, textarea' );
				input?.focus();
				input?.setSelectionRange( next.caret, next.caret );
			}, 0 )
		);
	};

	const group = ( items, title, onClose ) =>
		items.length > 0 && (
			<MenuGroup label={ title }>
				{ items.map( ( item ) => (
					<MenuItem
						key={ item.tag }
						info={ item.tag }
						onClick={ () => {
							onClose();
							insert( item.tag );
						} }
					>
						{ item.label }
					</MenuItem>
				) ) }
			</MenuGroup>
		);

	let note = help;
	if ( blocked ) {
		note = __(
			'Add ? or # to the address to use merge tags after it.',
			'formwright'
		);
	}

	return (
		<div
			className="formwright-merge-field"
			ref={ wrapper }
			onBlur={ remember }
			style={ { marginBottom: '16px' } }
		>
			<Control
				label={ label }
				help={ note }
				value={ text }
				onChange={ onChange }
				// Not type="url": it has no selection, so no caret to insert at.
				{ ...( 'url' === context ? { inputMode: 'url' } : {} ) }
			/>
			{ tags.fields.length + tags.general.length > 0 && (
				<DropdownMenu
					icon="shortcode"
					text={ __( 'Merge tags', 'formwright' ) }
					label={ sprintf(
						/* translators: %s: label of a form control, for example "Subject". */
						__( 'Insert merge tag into %s', 'formwright' ),
						label
					) }
					toggleProps={ {
						size: 'small',
						variant: 'secondary',
						disabled: blocked,
						accessibleWhenDisabled: true,
					} }
				>
					{ ( { onClose } ) => (
						<>
							{ group(
								tags.fields,
								__( 'Fields', 'formwright' ),
								onClose
							) }
							{ group(
								tags.general,
								__( 'General', 'formwright' ),
								onClose
							) }
						</>
					) }
				</DropdownMenu>
			) }
		</div>
	);
}
