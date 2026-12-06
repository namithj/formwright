<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Fixture variables local to the loader.
/**
 * Config 21: reusable form embeds and entries exports.
 *
 * @package Formwright
 */

$fw_c21_form = FW_FORM(
	[
		'formId'        => '5f210001-0000-4000-8000-000000000001',
		'title'         => 'Library contact',
		'autoresponder' => [
			'enabled' => true,
			'toField' => 'email',
			'subject' => 'Thank you, {field:name}',
			'body'    => 'We received your message: {field:message}',
			'format'  => 'plain',
		],
	],
	[
		FW_FIELD(
			'text',
			[
				'name'     => 'name',
				'label'    => 'Name',
				'required' => true,
			]
		),
		FW_FIELD(
			'email',
			[
				'name'     => 'email',
				'label'    => 'Email',
				'required' => true,
			]
		),
		FW_FIELD(
			'textarea',
			[
				'name'     => 'message',
				'label'    => 'Message',
				'required' => true,
			]
		),
	]
);

$fw_c21_posts = [
	[
		'key'       => 'library',
		'post_type' => 'formwright_form',
		'content'   => $fw_c21_form,
	],
];
foreach ( [ 'draft', 'private', 'trash' ] as $fw_c21_status ) {
	$fw_c21_posts[] = [
		'key'       => $fw_c21_status,
		'post_type' => 'formwright_form',
		'status'    => $fw_c21_status,
		'content'   => str_replace( '5f210001', '5f21000' . ( count( $fw_c21_posts ) + 1 ), $fw_c21_form ),
	];
}
// Published but password-protected: a visitor without the post-password cookie must not see or submit it.
$fw_c21_posts[] = [
	'key'       => 'password',
	'post_type' => 'formwright_form',
	'password'  => 'letmein',
	'content'   => str_replace( '5f210001', '5f21000' . ( count( $fw_c21_posts ) + 1 ), $fw_c21_form ),
];
$fw_c21_posts[] = [
	'key'       => 'classic',
	'post_type' => 'page',
	'content'   => '[formwright id="{{post:library}}"]',
];
$fw_c21_posts[] = [
	'key'       => 'block',
	'post_type' => 'page',
	'content'   => '<!-- wp:formwright/form-ref {"ref":{{post:library}}} /-->',
];
$fw_c21_posts[] = [
	'key'       => 'by-uuid',
	'post_type' => 'page',
	'content'   => '[formwright id="5f210001-0000-4000-8000-000000000001"]',
];

return [
	'slug'          => '21-library-and-export',
	'represents'    => 'One form embedded in several editors, with an automatic reply and a shared entries history.',
	'guards'        => [ 'C-2.3', 'C-6.4', 'C-8.1', 'C-8.2' ],
	'site'          => [
		'theme'      => 'fw-test-classic',
		'permalinks' => '/%postname%/',
	],
	'options'       => [
		'formwright_db_version' => 1,
		'formwright_installed'  => [
			'version' => '1.1.0',
			'time'    => 1795082400,
		],
	],
	'posts'         => $fw_c21_posts,
	'users'         => [ 'admin', 'editor' ],
	'submissions'   => [
		'library#1' => [
			'valid'   => [ 'c02-ada', 'c02-grace' ],
			'invalid' => [ 'c02-bad-email' ],
		],
	],
	// The password-protected library form answers "closed" to a visitor without the cookie (checked in check_library).
	'expect_closed' => [ 'password#1' ],
	'privacy_email' => 'ada@example.com',
	'checks'        => [ 'library' ],
];
