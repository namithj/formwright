<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Fixture variables local to the loader.
/**
 * Config 22: mail log, mail references and notes.
 *
 * Raw stored data of a site, written exactly as 1.2.0 stores it: a form with the default notification, a custom
 * one and an autoresponder; entries with sent and failed mails, one mail reference whose log row was pruned, and
 * notes (one with markup, one by a user who is gone).
 *
 * @package Formwright
 */

$fw_c22_form_id = '5f220001-0000-4000-8000-000000000001';
$fw_c22_hash    = hash( 'sha256', 'fw-config-22-contact' );

$fw_c22_fields = [
	[
		'type'           => 'text',
		'name'           => 'name',
		'label'          => 'Name',
		'help'           => '',
		'placeholder'    => '',
		'required'       => true,
		'defaultValue'   => '',
		'width'          => '100',
		'autocomplete'   => '',
		'minLength'      => 0,
		'maxLength'      => 0,
		'pattern'        => '',
		'patternMessage' => '',
	],
	[
		'type'         => 'email',
		'name'         => 'email',
		'label'        => 'Email',
		'help'         => '',
		'placeholder'  => '',
		'required'     => true,
		'defaultValue' => '',
		'width'        => '100',
		'autocomplete' => 'email',
	],
];

$fw_c22_entries = [];
$fw_c22_values  = [];
foreach ( [
	1 => [ 'Ada Lovelace', 'ada@example.com', '2026-11-18 09:00:00' ],
	2 => [ 'Grace Hopper', 'grace@example.com', '2026-11-18 10:00:00' ],
	3 => [ 'Old Sender', 'old@example.com', '2026-10-01 10:00:00' ],
] as $fw_c22_id => $fw_c22_person ) {
	$fw_c22_entries[] = [
		'id'          => $fw_c22_id,
		'form_id'     => $fw_c22_form_id,
		'schema_hash' => $fw_c22_hash,
		'source'      => 'post:{{post:contact}}',
		'status'      => 'read',
		'starred'     => 0,
		'user_id'     => 0,
		'created_gmt' => $fw_c22_person[2],
		'updated_gmt' => $fw_c22_person[2],
	];
	foreach ( [ 'name', 'email' ] as $fw_c22_i => $fw_c22_field ) {
		$fw_c22_values[] = [
			'entry_id' => $fw_c22_id,
			'field'    => $fw_c22_field,
			'idx'      => 0,
			'value'    => $fw_c22_person[ $fw_c22_i ],
		];
	}
}

$fw_c22_log = static function ( $id, $level, $message, array $context, $when ) use ( $fw_c22_form_id ) {
	return [
		'id'          => $id,
		'type'        => 'mail',
		'ref'         => $fw_c22_form_id,
		'level'       => $level,
		'message'     => $message,
		'context'     => json_encode( $context ), // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Stable bytes.
		'created_gmt' => $when,
	];
};

$fw_c22_meta = static function ( $entry, $key, $value, $user, $when ) {
	return [
		'entry_id'    => $entry,
		'meta_key'    => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Fixture row.
		'meta_value'  => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Fixture row.
		'user_id'     => $user,
		'created_gmt' => $when,
	];
};

return [
	'slug'          => '22-mail-log-and-notes',
	'represents'    => 'A site that keeps track of its mail: default, custom and automatic-reply mails, one failure, an expired log row and internal notes.',
	'guards'        => [ 'C-4.5', 'C-4.7', 'C-5', 'C-9' ],
	'site'          => [
		'theme'      => 'fw-test-block',
		'permalinks' => '/%postname%/',
	],
	'options'       => [
		'formwright_db_version'            => 1,
		'formwright_installed'             => [
			'version' => '1.2.0',
			'time'    => 1795082400,
		],
		'formwright_email_notification_to' => 'owner@mail-site.example',
		'formwright_email_log_bodies'      => '0',
		'formwright_email_failure_banner'  => '1',
	],
	'users'         => [ 'admin' ],
	'posts'         => [
		[
			'key'       => 'contact',
			'post_type' => 'page',
			'status'    => 'publish',
			'title'     => 'Contact',
			'slug'      => 'contact',
			'content'   => FW_FORM(
				[
					'formId'        => $fw_c22_form_id,
					'title'         => 'Contact',
					'notifications' => [
						[
							'enabled' => true,
							'to'      => 'team@mail-site.example',
							'subject' => 'Message from {field:name}',
							'body'    => '{all_fields}',
						],
					],
					'autoresponder' => [
						'enabled' => true,
						'toField' => 'email',
						'subject' => 'Thank you, {field:name}',
						'body'    => 'We will reply soon.',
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
							'name'         => 'email',
							'label'        => 'Email',
							'required'     => true,
							'autocomplete' => 'email',
						]
					),
				]
			),
		],
	],
	'tables'        => [
		'formwright_schemas'      => [
			[
				'schema_hash' => $fw_c22_hash,
				'form_id'     => $fw_c22_form_id,
				'schema'      => json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Stable bytes.
					[
						'v'         => 1,
						'hash'      => $fw_c22_hash,
						'form_id'   => $fw_c22_form_id,
						'stored_id' => $fw_c22_form_id,
						'source'    => 'post:900001',
						'title'     => 'Contact',
						'fields'    => $fw_c22_fields,
					]
				),
				'created_gmt' => '2026-10-01 09:00:00',
			],
		],
		'formwright_entries'      => $fw_c22_entries,
		'formwright_entry_values' => $fw_c22_values,
		'formwright_log'          => [
			$fw_c22_log(
				101,
				'info',
				'Notification sent.',
				[
					'entry'        => 1,
					'notification' => 0,
					'key'          => 'default',
					'kind'         => 'notification',
					'visitor'      => false,
					'to'           => [ 'owner@mail-site.example' ],
					'subject'      => 'New submission: Contact',
					'headers'      => [ 'From: Mail site <wordpress@example.org>', 'Content-Type: text/html; charset=UTF-8' ],
				],
				'2026-11-18 09:00:01'
			),
			$fw_c22_log(
				102,
				'info',
				'Notification sent.',
				[
					'entry'        => 1,
					'notification' => 2,
					'key'          => 'autoresponder',
					'kind'         => 'notification',
					'visitor'      => true,
					'to'           => [ 'ada@example.com' ],
					'subject'      => 'Thank you, Ada Lovelace',
					'headers'      => [ 'From: Mail site <wordpress@example.org>', 'Content-Type: text/plain; charset=UTF-8' ],
				],
				'2026-11-18 09:00:02'
			),
			$fw_c22_log(
				103,
				'error',
				'Notification could not be sent: wp_mail_failed SMTP connect() failed.',
				[
					'entry'        => 2,
					'notification' => 1,
					'key'          => 'custom:0',
					'kind'         => 'notification',
					'visitor'      => false,
					'to'           => [ 'team@mail-site.example' ],
					'subject'      => 'Message from Grace Hopper',
					'headers'      => [ 'From: Mail site <wordpress@example.org>' ],
					'error'        => 'wp_mail_failed SMTP connect() failed.',
				],
				'2026-11-18 10:00:01'
			),
		],
		'formwright_entry_meta'   => [
			$fw_c22_meta( 1, 'mail_ref', '{"log":101,"key":"default","kind":"notification","sent":true}', 0, '2026-11-18 09:00:01' ),
			$fw_c22_meta( 1, 'mail_ref', '{"log":102,"key":"autoresponder","kind":"notification","sent":true}', 0, '2026-11-18 09:00:02' ),
			$fw_c22_meta( 2, 'mail_ref', '{"log":103,"key":"custom:0","kind":"notification","sent":false}', 0, '2026-11-18 10:00:01' ),
			// Its log row was pruned.
			$fw_c22_meta( 3, 'mail_ref', '{"log":7,"key":"default","kind":"notification","sent":true}', 0, '2026-10-01 10:00:01' ),
			$fw_c22_meta( 1, 'note', "Called back.\nWants a quote.", '{{user:admin}}', '2026-11-18 11:00:00' ),
			$fw_c22_meta( 1, 'note', 'Is <script>alert(1)</script> safe here?', 0, '2026-11-18 11:05:00' ),
			$fw_c22_meta( 3, 'note', 'Kept from before the log was pruned.', '{{user:admin}}', '2026-10-02 09:00:00' ),
		],
	],
	'submissions'   => [
		'contact#1' => [
			'valid'   => [ 'c02-ada' ],
			'invalid' => [ 'c02-bad-email' ],
		],
	],
	'privacy_email' => 'ada@example.com',
	'checks'        => [ 'entry_details' ],
];
