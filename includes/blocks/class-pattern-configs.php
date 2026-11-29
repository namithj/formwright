<?php
/**
 * The six form patterns.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Pattern_Configs
 *
 * Contact, quote request, callback request, newsletter signup, event RSVP and feedback
 * (F025 part 1), in the inserter's "Forms" pattern category. They use the v1 field
 * blocks and core layout blocks only, are translatable, and carry no formId: the editor
 * gives each inserted copy its own. A registered pattern is not a live location for
 * submissions (C-3.11).
 *
 * The patterns are handed to the block builder, which registers them on init.
 */
class Pattern_Configs {

	/**
	 * Every pattern in the builder's "patterns" format.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all() {
		return [
			self::contact(),
			self::quote(),
			self::callback(),
			self::newsletter(),
			self::rsvp(),
			self::feedback(),
		];
	}

	/**
	 * Contact form.
	 *
	 * @return array<string, mixed>
	 */
	private static function contact() {
		$form = self::form(
			self::field(
				'text',
				[
					'name'         => 'name',
					'label'        => __( 'Name', 'formwright' ),
					'required'     => true,
					'width'        => '50',
					'autocomplete' => 'name',
				]
			)
			. self::field(
				'email',
				[
					'name'         => 'email',
					'label'        => __( 'Email', 'formwright' ),
					'required'     => true,
					'width'        => '50',
					'autocomplete' => 'email',
				]
			)
			. self::field(
				'text',
				[
					'name'  => 'subject',
					'label' => __( 'Subject', 'formwright' ),
				]
			)
			. self::field(
				'textarea',
				[
					'name'     => 'message',
					'label'    => __( 'Message', 'formwright' ),
					'required' => true,
					'rows'     => 6,
				]
			)
			. self::submit( __( 'Send message', 'formwright' ) )
			. self::confirmation( __( "Thanks! We'll be in touch.", 'formwright' ) )
		);

		return self::pattern(
			'contact',
			__( 'Contact form', 'formwright' ),
			__( 'Name, email, subject and message.', 'formwright' ),
			[ __( 'contact', 'formwright' ), __( 'message', 'formwright' ) ],
			self::heading( __( 'Get in touch', 'formwright' ) ) . $form
		);
	}

	/**
	 * Quote request.
	 *
	 * @return array<string, mixed>
	 */
	private static function quote() {
		$form = self::form(
			self::field(
				'text',
				[
					'name'         => 'name',
					'label'        => __( 'Name', 'formwright' ),
					'required'     => true,
					'width'        => '50',
					'autocomplete' => 'name',
				]
			)
			. self::field(
				'email',
				[
					'name'         => 'email',
					'label'        => __( 'Email', 'formwright' ),
					'required'     => true,
					'width'        => '50',
					'autocomplete' => 'email',
				]
			)
			. self::field(
				'tel',
				[
					'name'         => 'phone',
					'label'        => __( 'Phone', 'formwright' ),
					'width'        => '50',
					'autocomplete' => 'tel',
				]
			)
			. self::field(
				'text',
				[
					'name'         => 'company',
					'label'        => __( 'Company', 'formwright' ),
					'width'        => '50',
					'autocomplete' => 'organization',
				]
			)
			. self::field(
				'select',
				[
					'name'              => 'service',
					'label'             => __( 'What do you need?', 'formwright' ),
					'required'          => true,
					'placeholderOption' => __( 'Choose one', 'formwright' ),
					'options'           => self::options( [ __( 'Design', 'formwright' ), __( 'Development', 'formwright' ), __( 'Consulting', 'formwright' ), __( 'Something else', 'formwright' ) ] ),
				]
			)
			. self::field(
				'radio',
				[
					'name'    => 'timeline',
					'label'   => __( 'When do you need it?', 'formwright' ),
					'layout'  => 'inline',
					'options' => self::options( [ __( 'As soon as possible', 'formwright' ), __( 'Within a month', 'formwright' ), __( 'No rush', 'formwright' ) ] ),
				]
			)
			. self::field(
				'textarea',
				[
					'name'     => 'details',
					'label'    => __( 'Project details', 'formwright' ),
					'required' => true,
					'rows'     => 6,
				]
			)
			. self::submit( __( 'Request a quote', 'formwright' ) )
			. self::confirmation( __( 'Thanks! We will send you a quote soon.', 'formwright' ) )
		);

		return self::pattern(
			'quote-request',
			__( 'Quote request', 'formwright' ),
			__( 'Contact details, what you need, when, and the details.', 'formwright' ),
			[ __( 'quote', 'formwright' ), __( 'estimate', 'formwright' ) ],
			self::heading( __( 'Request a quote', 'formwright' ) ) . $form
		);
	}

	/**
	 * Callback request.
	 *
	 * @return array<string, mixed>
	 */
	private static function callback() {
		$form = self::form(
			self::field(
				'text',
				[
					'name'         => 'name',
					'label'        => __( 'Name', 'formwright' ),
					'required'     => true,
					'autocomplete' => 'name',
				]
			)
			. self::field(
				'tel',
				[
					'name'         => 'phone',
					'label'        => __( 'Phone number', 'formwright' ),
					'required'     => true,
					'autocomplete' => 'tel',
				]
			)
			. self::field(
				'select',
				[
					'name'              => 'best_time',
					'label'             => __( 'Best time to call', 'formwright' ),
					'placeholderOption' => __( 'Any time', 'formwright' ),
					'options'           => self::options( [ __( 'Morning', 'formwright' ), __( 'Afternoon', 'formwright' ), __( 'Evening', 'formwright' ) ] ),
				]
			)
			. self::field(
				'textarea',
				[
					'name'  => 'topic',
					'label' => __( 'What is it about?', 'formwright' ),
					'rows'  => 3,
				]
			)
			. self::field(
				'consent',
				[
					'name' => 'consent',
					'text' => __( 'I agree to be called back on this number.', 'formwright' ),
				]
			)
			. self::submit( __( 'Call me back', 'formwright' ) )
			. self::confirmation( __( 'Thanks! We will call you back soon.', 'formwright' ) )
		);

		return self::pattern(
			'callback-request',
			__( 'Callback request', 'formwright' ),
			__( 'A name, a phone number and the best time to call.', 'formwright' ),
			[ __( 'callback', 'formwright' ), __( 'phone', 'formwright' ) ],
			self::heading( __( 'Request a callback', 'formwright' ) ) . $form
		);
	}

	/**
	 * Newsletter signup.
	 *
	 * @return array<string, mixed>
	 */
	private static function newsletter() {
		$form = self::form(
			self::field(
				'email',
				[
					'name'         => 'email',
					'label'        => __( 'Email address', 'formwright' ),
					'required'     => true,
					'placeholder'  => __( 'Your email address', 'formwright' ),
					'autocomplete' => 'email',
				]
			)
			. self::field(
				'consent',
				[
					'name' => 'consent',
					'text' => __( 'I agree to receive the newsletter.', 'formwright' ),
				]
			)
			. self::submit( __( 'Subscribe', 'formwright' ) )
			. self::confirmation( __( 'Thanks for subscribing!', 'formwright' ) ),
			[ 'labelPosition' => 'hidden' ]
		);

		return self::pattern(
			'newsletter-signup',
			__( 'Newsletter signup', 'formwright' ),
			__( 'An email address, consent and a subscribe button.', 'formwright' ),
			[ __( 'newsletter', 'formwright' ), __( 'subscribe', 'formwright' ) ],
			self::heading( __( 'Stay in the loop', 'formwright' ) ) . $form
		);
	}

	/**
	 * Event RSVP.
	 *
	 * @return array<string, mixed>
	 */
	private static function rsvp() {
		$form = self::form(
			self::field(
				'text',
				[
					'name'         => 'name',
					'label'        => __( 'Name', 'formwright' ),
					'required'     => true,
					'width'        => '50',
					'autocomplete' => 'name',
				]
			)
			. self::field(
				'email',
				[
					'name'         => 'email',
					'label'        => __( 'Email', 'formwright' ),
					'required'     => true,
					'width'        => '50',
					'autocomplete' => 'email',
				]
			)
			. self::field(
				'radio',
				[
					'name'     => 'attending',
					'label'    => __( 'Will you be there?', 'formwright' ),
					'required' => true,
					'layout'   => 'inline',
					'options'  => self::options( [ __( 'Yes', 'formwright' ), __( 'No', 'formwright' ), __( 'Maybe', 'formwright' ) ] ),
				]
			)
			. self::field(
				'number',
				[
					'name'         => 'guests',
					'label'        => __( 'Number of guests', 'formwright' ),
					'width'        => '50',
					'min'          => '0',
					'max'          => '10',
					'step'         => '1',
					'defaultValue' => '1',
				]
			)
			. self::field(
				'textarea',
				[
					'name'  => 'dietary',
					'label' => __( 'Dietary needs', 'formwright' ),
					'rows'  => 3,
				]
			)
			. self::submit( __( 'Send RSVP', 'formwright' ) )
			. self::confirmation( __( 'Thanks for letting us know!', 'formwright' ) )
		);

		return self::pattern(
			'event-rsvp',
			__( 'Event RSVP', 'formwright' ),
			__( 'Who is coming, how many, and any dietary needs.', 'formwright' ),
			[ __( 'event', 'formwright' ), __( 'rsvp', 'formwright' ) ],
			self::heading( __( 'RSVP', 'formwright' ) ) . $form
		);
	}

	/**
	 * Feedback.
	 *
	 * @return array<string, mixed>
	 */
	private static function feedback() {
		$form = self::form(
			self::field(
				'radio',
				[
					'name'     => 'rating',
					'label'    => __( 'How would you rate your experience?', 'formwright' ),
					'required' => true,
					'layout'   => 'inline',
					'options'  => self::options( [ __( 'Excellent', 'formwright' ), __( 'Good', 'formwright' ), __( 'Fair', 'formwright' ), __( 'Poor', 'formwright' ) ] ),
				]
			)
			. self::field(
				'textarea',
				[
					'name'  => 'comments',
					'label' => __( 'Tell us more', 'formwright' ),
					'rows'  => 5,
				]
			)
			. self::field(
				'email',
				[
					'name'         => 'email',
					'label'        => __( 'Email (optional)', 'formwright' ),
					'help'         => __( 'Only if you would like a reply.', 'formwright' ),
					'autocomplete' => 'email',
				]
			)
			. self::submit( __( 'Send feedback', 'formwright' ) )
			. self::confirmation( __( 'Thank you for your feedback!', 'formwright' ) )
		);

		return self::pattern(
			'feedback',
			__( 'Feedback form', 'formwright' ),
			__( 'A rating, comments and an optional email.', 'formwright' ),
			[ __( 'feedback', 'formwright' ), __( 'survey', 'formwright' ) ],
			self::heading( __( 'Share your feedback', 'formwright' ) ) . $form
		);
	}

	// ---------------------------------------------------------------------
	// Markup helpers.
	// ---------------------------------------------------------------------

	/**
	 * A pattern in the builder's format.
	 *
	 * @param string   $slug        Slug below "formwright/".
	 * @param string   $title       Title.
	 * @param string   $description Description.
	 * @param string[] $keywords    Search keywords.
	 * @param string   $content     Block markup.
	 * @return array<string, mixed>
	 */
	private static function pattern( $slug, $title, $description, array $keywords, $content ) {
		return [
			'slug'        => 'formwright/' . $slug,
			'title'       => $title,
			'description' => $description,
			'categories'  => [ Block_Configs::CATEGORY ],
			'keywords'    => $keywords,
			'content'     => $content,
		];
	}

	/**
	 * A form block around inner markup. No formId: the editor gives the inserted copy one.
	 *
	 * @param string               $inner Inner block markup.
	 * @param array<string, mixed> $attrs Form attributes.
	 * @return string
	 */
	private static function form( $inner, array $attrs = [] ) {
		return '<!-- wp:formwright/form' . self::attrs( $attrs ) . ' -->' . $inner . '<!-- /wp:formwright/form -->';
	}

	/**
	 * A self-closing field block.
	 *
	 * @param string               $type  Field type.
	 * @param array<string, mixed> $attrs Attributes.
	 * @return string
	 */
	private static function field( $type, array $attrs ) {
		return '<!-- wp:formwright/field-' . $type . self::attrs( $attrs ) . ' /-->';
	}

	/**
	 * The submit block.
	 *
	 * @param string $label Button text.
	 * @return string
	 */
	private static function submit( $label ) {
		return '<!-- wp:formwright/submit' . self::attrs( [ 'label' => $label ] ) . ' /-->';
	}

	/**
	 * The confirmation block with one paragraph.
	 *
	 * @param string $text Message.
	 * @return string
	 */
	private static function confirmation( $text ) {
		return '<!-- wp:formwright/confirmation -->' . self::paragraph( $text ) . '<!-- /wp:formwright/confirmation -->';
	}

	/**
	 * A core paragraph.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	private static function paragraph( $text ) {
		return '<!-- wp:paragraph --><p>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
	}

	/**
	 * A core heading (level 2).
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	private static function heading( $text ) {
		return '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $text ) . '</h2><!-- /wp:heading -->';
	}

	/**
	 * Options whose value is their label.
	 *
	 * @param string[] $labels Option labels.
	 * @return array<int, array<string, string>>
	 */
	private static function options( array $labels ) {
		$options = [];
		foreach ( $labels as $label ) {
			$options[] = [
				'value' => $label,
				'label' => $label,
			];
		}
		return $options;
	}

	/**
	 * Attribute JSON for a block comment, with a leading space; empty when there are none.
	 *
	 * @param array<string, mixed> $attrs Attributes.
	 * @return string
	 */
	private static function attrs( array $attrs ) {
		return [] === $attrs ? '' : ' ' . serialize_block_attributes( $attrs );
	}
}
