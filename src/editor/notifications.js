/**
 * The Notifications and redirect address controls of the Form block.
 *
 * The block builder registers the attributes (and keeps their order in the saved
 * markup), but its own controls are switched off in Block_Configs: they cannot
 * offer a merge-tag picker.
 */
import { InspectorControls } from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { MergeTagField } from './merge-tag-field';
import { moveRow, updateRow } from './merge-tags';

/**
 * One notification.
 *
 * @param {Object}                  props        Props.
 * @param {Object}                  props.row    Stored row; missing keys show the server's defaults.
 * @param {Array}                   props.fields Fields of the form.
 * @param {(patch: Object) => void} props.set    Changes keys of the row.
 * @return {Element} Controls.
 */
function NotificationRow( { row, fields, set } ) {
	const string = ( key ) =>
		'string' === typeof row[ key ] ? row[ key ] : '';
	const change = ( key ) => ( value ) => set( { [ key ]: value } );
	const plain = ( key, label ) => (
		<TextControl
			label={ label }
			value={ string( key ) }
			onChange={ change( key ) }
		/>
	);

	return (
		<>
			<ToggleControl
				label={ __( 'Send this notification', 'formwright' ) }
				checked={ !! ( row.enabled ?? true ) }
				onChange={ change( 'enabled' ) }
			/>
			<MergeTagField
				label={ __( 'To', 'formwright' ) }
				help={ __(
					'One or more email addresses, separated by commas.',
					'formwright'
				) }
				context="to"
				fields={ fields }
				value={ row.to }
				onChange={ change( 'to' ) }
			/>
			{ plain( 'cc', __( 'Cc', 'formwright' ) ) }
			{ plain( 'bcc', __( 'Bcc', 'formwright' ) ) }
			<MergeTagField
				label={ __( 'Subject', 'formwright' ) }
				fields={ fields }
				value={ row.subject }
				onChange={ change( 'subject' ) }
			/>
			{ plain( 'replyTo', __( 'Reply to', 'formwright' ) ) }
			<MergeTagField
				label={ __( 'Message', 'formwright' ) }
				multiline
				fields={ fields }
				value={ row.body }
				onChange={ change( 'body' ) }
			/>
			<SelectControl
				label={ __( 'Format', 'formwright' ) }
				value={ row.format || 'html' }
				options={ [
					{ value: 'html', label: __( 'HTML', 'formwright' ) },
					{ value: 'plain', label: __( 'Plain text', 'formwright' ) },
				] }
				onChange={ change( 'format' ) }
			/>
		</>
	);
}

/**
 * The redirect address and the notifications panels.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Form attributes.
 * @param {(attrs: Object) => void} props.setAttributes Attribute setter.
 * @param {Array}                   props.fields        Fields of the form.
 * @return {Element} Inspector controls.
 */
export function NotificationPanels( { attributes, setAttributes, fields } ) {
	const rows = Array.isArray( attributes.notifications )
		? attributes.notifications
		: [];
	const setRows = ( notifications ) => setAttributes( { notifications } );

	return (
		<InspectorControls>
			{ 'redirect' === attributes.confirmationType && (
				<PanelBody title={ __( 'Redirect address', 'formwright' ) }>
					<MergeTagField
						label={ __(
							'Or an address (http or https)',
							'formwright'
						) }
						help={ __(
							'Used when no page is chosen.',
							'formwright'
						) }
						context="url"
						fields={ fields }
						value={ attributes.redirectUrl }
						onChange={ ( redirectUrl ) =>
							setAttributes( { redirectUrl } )
						}
					/>
				</PanelBody>
			) }
			<PanelBody title={ __( 'Notifications', 'formwright' ) }>
				<ToggleControl
					label={ __(
						'Email the site default recipient',
						'formwright'
					) }
					help={ __(
						'The recipient set under Forms, Settings, Email.',
						'formwright'
					) }
					checked={ false !== attributes.useDefaultNotification }
					onChange={ ( useDefaultNotification ) =>
						setAttributes( { useDefaultNotification } )
					}
				/>
				{ rows.map( ( row, index ) => (
					// Stored rows have no ID.
					<fieldset key={ index }>
						<legend>
							{ sprintf(
								/* translators: %d: position of the notification. */
								__( 'Notification %d', 'formwright' ),
								index + 1
							) }
						</legend>
						{ row && 'object' === typeof row && (
							<NotificationRow
								row={ row }
								fields={ fields }
								set={ ( patch ) =>
									setRows( updateRow( rows, index, patch ) )
								}
							/>
						) }
						<Button
							variant="tertiary"
							disabled={ 0 === index }
							accessibleWhenDisabled
							onClick={ () =>
								setRows( moveRow( rows, index, -1 ) )
							}
						>
							{ __( 'Move up', 'formwright' ) }
						</Button>
						<Button
							variant="tertiary"
							disabled={ index === rows.length - 1 }
							accessibleWhenDisabled
							onClick={ () =>
								setRows( moveRow( rows, index, 1 ) )
							}
						>
							{ __( 'Move down', 'formwright' ) }
						</Button>
						<Button
							variant="link"
							isDestructive
							onClick={ () =>
								setRows(
									rows.filter( ( _, i ) => i !== index )
								)
							}
						>
							{ __( 'Remove', 'formwright' ) }
						</Button>
					</fieldset>
				) ) }
				<Button
					variant="secondary"
					onClick={ () => setRows( [ ...rows, {} ] ) }
				>
					{ __( 'Add notification', 'formwright' ) }
				</Button>
			</PanelBody>
		</InspectorControls>
	);
}
