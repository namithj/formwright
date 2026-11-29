<?php
require_once dirname( __DIR__, 2 ) . '/user-configs/normaliser.php';

/**
 * The user-config normaliser: one test per documented rule, plus idempotence.
 *
 * The rules are listed in the docblock of FW_Normaliser.
 */
class Formwright_Normaliser_Test extends PHPUnit\Framework\TestCase {

	public function test_html_line_endings() {
		$this->assertSame( "<p>a</p>\n<p>b</p>", FW_Normaliser::html( "<p>a</p>\r\n<p>b</p>" ) );
		$this->assertSame( "a\nb", FW_Normaliser::html( "a\rb" ) );
	}

	public function test_html_collapses_whitespace_between_tags_only() {
		$this->assertSame( "<div>\n<p>a  b</p>\n</div>", FW_Normaliser::html( "<div>\n\t  <p>a  b</p>\n\n   </div>" ) );
	}

	public function test_html_strips_ver_query_argument() {
		$this->assertSame( '<script src="http://example.org/a.js"></script>', FW_Normaliser::html( '<script src="http://example.org/a.js?ver=7.1.4"></script>' ) );
		$this->assertSame( '<link href="http://example.org/a.css?x=1">', FW_Normaliser::html( '<link href="http://example.org/a.css?x=1&#038;ver=1.2.3">' ) );
		$this->assertSame( '<link href="http://example.org/a.css?x=1&amp;y=2">', FW_Normaliser::html( '<link href="http://example.org/a.css?ver=9&amp;x=1&amp;y=2">' ) );
		$this->assertSame( '<a href="?server=1">', FW_Normaliser::html( '<a href="?server=1">' ), 'Only the ver argument is removed.' );
	}

	public function test_html_hashed_layout_classes() {
		$this->assertSame( 'wp-block-group wp-container-{HASH}', FW_Normaliser::html( 'wp-block-group wp-container-61a3b2c1' ) );
		$this->assertSame( 'wp-container-{HASH} is-layout-flow', FW_Normaliser::html( 'wp-container-core-group-is-layout-9f0d2b3c is-layout-flow' ) );
		$this->assertSame( 'wp-elements-{HASH}', FW_Normaliser::html( 'wp-elements-0123456789abcdef0123456789abcdef' ) );
		$this->assertSame( 'wp-block-group-is-layout-flow', FW_Normaliser::html( 'wp-block-group-is-layout-flow' ), 'Stable classes are kept.' );
		$this->assertSame( '<style id="wp-block-library-css">', FW_Normaliser::html( '<style id="wp-block-library-css">' ), 'Handle ids are kept.' );
	}

	public function test_html_nonces() {
		$this->assertSame( '<a href="/x?_wpnonce={NONCE}">', FW_Normaliser::html( '<a href="/x?_wpnonce=0a1b2c3d4e">' ) );
		$this->assertSame( '<input type="hidden" name="_wpnonce" value="{NONCE}">', FW_Normaliser::html( '<input type="hidden" name="_wpnonce" value="0a1b2c3d4e">' ) );
		$this->assertSame( '<input value="{NONCE}" name="_wpnonce">', FW_Normaliser::html( '<input value="0a1b2c3d4e" name="_wpnonce">' ) );
		$this->assertSame( '<div data-nonce="{NONCE}">', FW_Normaliser::html( '<div data-nonce="0a1b2c3d4e">' ) );
		$this->assertSame( '<div data-other="0a1b2c3d4e">', FW_Normaliser::html( '<div data-other="0a1b2c3d4e">' ), 'Only nonce attributes change.' );
	}

	public function test_html_tokens() {
		$this->assertSame( '<input value="{TOKEN}">', FW_Normaliser::html( '<input value="v1.lq3x9k.0123456789abcdef0123456789abcdef">' ) );
		$this->assertSame( 'v2.lq3x9k.0123456789abcdef0123456789abcdef', FW_Normaliser::html( 'v2.lq3x9k.0123456789abcdef0123456789abcdef' ), 'Only the v1 shape is a token.' );
	}

	public function test_html_signed_render_times() {
		$this->assertSame( '<input type="hidden" name="_fw_t" value="{T}">', FW_Normaliser::html( '<input type="hidden" name="_fw_t" value="1795082400.0123456789abcdef">' ) );
		$this->assertSame( '<input value="{T}" name="_fw_t">', FW_Normaliser::html( '<input value="1795082400.0123456789abcdef" name="_fw_t">' ) );
		$this->assertSame( '<input name="_fw_t" value="js.10000">', FW_Normaliser::html( '<input name="_fw_t" value="js.10000">' ), 'Only the signed shape is a render time.' );
		$this->assertSame( '<input name="other" value="1795082400.0123456789abcdef">', FW_Normaliser::html( '<input name="other" value="1795082400.0123456789abcdef">' ), 'Only the _fw_t control changes.' );
	}

	public function test_html_result_keys() {
		$this->assertSame( '<a href="http://example.org/contact/?fw_result={RESULT}">', FW_Normaliser::html( '<a href="http://example.org/contact/?fw_result=0123456789abcdef0123456789abcdef">' ) );
		$this->assertSame( 'fw_result=0123456789abcdef', FW_Normaliser::html( 'fw_result=0123456789abcdef' ), 'Only a 32-character key is a result key.' );
	}

	public function test_html_plugin_version_control() {
		$this->assertSame( '<input type="hidden" name="_fw_v" value="{VERSION}">', FW_Normaliser::html( '<input type="hidden" name="_fw_v" value="1.0.0">' ) );
		$this->assertSame( '<input type="hidden" name="_fw_v" value="{VERSION}">', FW_Normaliser::html( '<input type="hidden" name="_fw_v" value="0.1.0-beta.2">' ) );
		$this->assertSame( '<input name="x" value="1.0.0">', FW_Normaliser::html( '<input name="x" value="1.0.0">' ), 'Only the _fw_v control changes.' );
	}

	public function test_html_emoji_image_version() {
		$this->assertSame( '<img src="https://s.w.org/images/core/emoji/{EMOJI}/72x72/1f680.png" alt="x">', FW_Normaliser::html( '<img src="https://s.w.org/images/core/emoji/17.0.2/72x72/1f680.png" alt="x">' ) );
		$this->assertSame( '<img src="https://s.w.org/images/core/emoji/{EMOJI}/svg/1f680.svg">', FW_Normaliser::html( '<img src="https://s.w.org/images/core/emoji/16.0.0/svg/1f680.svg">' ) );
		$this->assertSame( '<img src="https://example.org/emoji/17.0.2/a.png">', FW_Normaliser::html( '<img src="https://example.org/emoji/17.0.2/a.png">' ), 'Only core emoji images change.' );
	}

	public function test_client_state_nonce() {
		$this->assertSame( '{"restUrl":"http://example.org/wp-json/","nonce": "{NONCE}"}', FW_Normaliser::tokens( '{"restUrl":"http://example.org/wp-json/","nonce": "88575b2429"}' ) );
		$this->assertSame( '{"nonce":"{NONCE}"}', FW_Normaliser::html( '{"nonce":"88575b2429"}' ) );
		$this->assertSame( '{"nonce":"short"}', FW_Normaliser::tokens( '{"nonce":"short"}' ), 'Only a ten-digit hex nonce changes.' );
	}

	public function test_tokens_for_text_that_is_not_html() {
		$this->assertSame( '{"token":"{TOKEN}"}', FW_Normaliser::tokens( '{"token":"v1.lq3x9k.0123456789abcdef0123456789abcdef"}' ) );
		$this->assertSame( 'Location: http://example.org/a/?fw_result={RESULT}', FW_Normaliser::tokens( 'Location: http://example.org/a/?fw_result=0123456789abcdef0123456789abcdef' ) );
		$this->assertSame( 'plain 1.0.0', FW_Normaliser::tokens( 'plain 1.0.0' ) );
	}

	public function test_scrub_replaces_literal_aliases_longest_first() {
		$this->assertSame(
			'post:about post:contact',
			FW_Normaliser::scrub(
				'post:12 post:123',
				[
					'post:12'  => 'post:about',
					'post:123' => 'post:contact',
				]
			)
		);
		$this->assertSame(
			'post:contact',
			FW_Normaliser::scrub(
				'post:123',
				[
					'post:12'  => 'post:about',
					'post:123' => 'post:contact',
				]
			),
			'The longer value wins over its own prefix.'
		);
		$this->assertSame( 'unchanged', FW_Normaliser::scrub( 'unchanged', [] ) );
	}

	public function test_html_removes_the_core_paragraph_class() {
		$this->assertSame( '<p>a</p>', FW_Normaliser::html( '<p class="wp-block-paragraph">a</p>' ) );
		$this->assertSame( '<p class="has-large-font-size">a</p>', FW_Normaliser::html( '<p class="has-large-font-size wp-block-paragraph">a</p>' ) );
		$this->assertSame( '<p class="wp-block-paragraph-x">a</p>', FW_Normaliser::html( '<p class="wp-block-paragraph-x">a</p>' ), 'Only the exact class is removed.' );
	}

	public function test_html_removes_the_anchor_of_a_form_element() {
		$this->assertSame( '<form class="formwright-form a" method="post">', FW_Normaliser::html( '<form class="formwright-form a" id="hero" method="post">' ) );
		$this->assertSame( '<div class="formwright-form formwright-form--submitted">', FW_Normaliser::html( '<div class="formwright-form formwright-form--submitted" id="hero">' ) );
		$this->assertSame( '<div class="other" id="hero"><input id="x">', FW_Normaliser::html( '<div class="other" id="hero"><input id="x">' ), 'Other elements keep their id.' );
	}

	public function test_html_keeps_the_test_home_url() {
		$this->assertSame( '<a href="http://example.org/contact/">', FW_Normaliser::html( '<a href="http://example.org/contact/">' ) );
	}

	public function test_html_trims_the_edges() {
		$this->assertSame( '<p>a</p>', FW_Normaliser::html( "\n  <p>a</p>\n\n" ) );
	}

	public function test_json_is_pretty_ordered_and_unescaped() {
		$expected = "{\n    \"z\": \"http://example.org/\",\n    \"a\": \"\u{00FC}\"\n}\n";
		$this->assertSame(
			$expected,
			FW_Normaliser::json(
				[
					'z' => 'http://example.org/',
					'a' => "\u{00FC}",
				]
			)
		);
	}

	public function test_text_trims_trailing_whitespace_per_line() {
		$this->assertSame( "a\n\nb\n", FW_Normaliser::text( "a  \r\n\t\nb \t\n" ) );
	}

	/**
	 * Every rule is idempotent.
	 *
	 * @dataProvider samples
	 *
	 * @param string $input Raw input.
	 */
	public function test_idempotence( $input ) {
		$html = FW_Normaliser::html( $input );
		$this->assertSame( $html, FW_Normaliser::html( $html ) );
		$text = FW_Normaliser::text( $input );
		$this->assertSame( $text, FW_Normaliser::text( $text ) );
	}

	/**
	 * Inputs that touch every rule.
	 *
	 * @return array<string, array{string}>
	 */
	public function samples() {
		return [
			'everything' => [ "<div class=\"wp-container-core-group-is-layout-9f0d2b3c\">\r\n  <a href=\"/x?ver=1&amp;_wpnonce=0a1b2c3d4e\"> </a>\n<input name=\"_wpnonce\" value=\"0a1b2c3d4e\"> <b data-nonce=\"0a1b2c3d4e\">v1.abc.0123456789abcdef0123456789abcdef</b>  \n</div>  " ],
			'ver only'   => [ '<script src="a.js?ver=1.2"></script> <link href="b.css?a=1&ver=2&b=3">' ],
			'paragraph'  => [ '<p class="x wp-block-paragraph">a</p> <p class="wp-block-paragraph">b</p>' ],
			'controls'   => [ '<input name="_fw_t" value="1795082400.0123456789abcdef"><input name="_fw_v" value="1.0.0"><a href="?fw_result=0123456789abcdef0123456789abcdef">' ],
			'emoji'      => [ '<img src="https://s.w.org/images/core/emoji/17.0.2/72x72/1f680.png" alt="x"> <p>a</p>' ],
			'plain'      => [ "just text  \n\n" ],
		];
	}
}
