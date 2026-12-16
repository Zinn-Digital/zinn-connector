<?php
/**
 * Post to Zinn® Social when a post is published (docs/1460 §3.3).
 *
 * The customer makes an inbound hook in their Zinn® Social dashboard (Social → Webhooks: the
 * channels, and whether a post arrives as a draft, joins the queue or goes out now), pastes the
 * hook address here, and from then on every newly published post of the chosen types and
 * categories is sent to it: its title, a short excerpt and its address. Zinn® Social does the
 * rest on the networks the hook names.
 *
 * ⛔ THE ADDRESS IS NEVER SENT WHERE THE DATABASE SAYS. Only the hook's token is kept from what
 * was pasted; the URL is rebuilt from `zinn_connector_api_base()`, which is a filter defaulting
 * to production and never an option. A compromised option therefore cannot turn this plugin into
 * a way of posting a site's content to somebody else's server.
 *
 * ⛔ PUBLISHING IS NEVER SLOWED DOWN BY THIS. The publish hook only queues a single WP-Cron
 * event; the request to Zinn® runs in that event, after the editor has had its answer.
 *
 * ⛔ A POST IS SENT ONCE. The first success is recorded on the post (`_zinn_social_post_id`)
 * and a later run of the event, a re-publish or an edit sends nothing. The engine also answers
 * a repeated `source_ref` with the post it already made, so a lost reply cannot double-post.
 *
 * ⛔ AN IMPORT OR A BACK-DATED POST IS NOT NEWS. A migration publishes thousands of posts in a
 * minute; sending them would flood the customer's channels with old articles. Posts published
 * while `WP_IMPORTING` is set, or dated more than a day before they were published, are skipped.
 *
 * @package ZinnConnector
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The publish-to-Zinn-Social bridge.
 */
final class Zinn_Connector_Social {

	/**
	 * The WP-Cron hook that sends one post.
	 */
	public const CRON_HOOK = 'zinn_connector_social_send';

	/**
	 * Post meta: the Zinn® Social post id, once sent.
	 */
	public const META_SENT = '_zinn_social_post_id';

	/**
	 * Post meta: how many times sending was tried.
	 */
	public const META_TRIES = '_zinn_social_tries';

	/**
	 * Option: the last outcome, for the settings screen.
	 */
	public const OPTION_LAST = 'zinn_connector_social_last';

	/**
	 * How many times one post is tried before it is left alone.
	 */
	public const MAX_TRIES = 3;

	/**
	 * Wire the hooks. Called once, at load.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition' ), 10, 3 );
		add_action( self::CRON_HOOK, array( __CLASS__, 'send' ) );
	}

	/**
	 * Drop every queued send (deactivation).
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		wp_unschedule_hook( self::CRON_HOOK );
	}

	/**
	 * Pull the hook token out of what the customer pasted: the full hook address or the bare token.
	 *
	 * @param string $pasted What is stored in the setting.
	 * @return string The token, or '' when it does not look like one.
	 */
	public static function token_from( string $pasted ): string {
		$pasted = trim( $pasted );
		if ( preg_match( '#/v1/social/hooks/([A-Za-z0-9_-]{16,200})/?$#', $pasted, $m ) ) {
			return $m[1];
		}
		return (bool) preg_match( '#^[A-Za-z0-9_-]{16,200}$#', $pasted ) ? $pasted : '';
	}

	/**
	 * Where the post is sent, rebuilt from the API base, never from the database.
	 *
	 * @param string $token The hook token.
	 * @return string
	 */
	public static function endpoint( string $token ): string {
		return rtrim( zinn_connector_api_base(), '/' ) . '/v1/social/hooks/' . rawurlencode( $token );
	}

	/**
	 * Is this transition a first publish this plugin should send? Pure apart from the settings.
	 *
	 * @param string       $new_status The status the post is moving to.
	 * @param string       $old_status The status it had.
	 * @param WP_Post|null $post       The post.
	 * @return bool
	 */
	public static function should_send( string $new_status, string $old_status, $post ): bool {
		if ( 'publish' !== $new_status || 'publish' === $old_status || ! $post instanceof WP_Post ) {
			return false;
		}
		if ( ! self::setting( 'social_enabled', false ) || '' === self::token_from( (string) self::setting( 'social_hook', '' ) ) ) {
			return false;
		}
		if ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) {
			return false;
		}
		if ( '' !== (string) $post->post_password ) {
			return false; // A password-protected post is not for the public timeline.
		}
		$types = (array) self::setting( 'social_post_types', array( 'post' ) );
		if ( ! in_array( (string) $post->post_type, array_map( 'strval', $types ), true ) ) {
			return false;
		}
		$cats = array_filter( array_map( 'intval', (array) self::setting( 'social_categories', array() ) ) );
		if ( array() !== $cats && is_object_in_taxonomy( (string) $post->post_type, 'category' ) && ! has_category( $cats, $post ) ) {
			return false;
		}
		$dated = strtotime( (string) $post->post_date_gmt . ' UTC' );
		if ( false !== $dated && '0000-00-00 00:00:00' !== (string) $post->post_date_gmt && $dated < time() - DAY_IN_SECONDS ) {
			return false; // Back-dated: an old article being re-published, not news.
		}
		return '' === (string) get_post_meta( (int) $post->ID, self::META_SENT, true );
	}

	/**
	 * `transition_post_status`: queue the send; never block the publish.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       The post.
	 * @return void
	 */
	public static function on_transition( $new_status, $old_status, $post ): void {
		if ( ! self::should_send( (string) $new_status, (string) $old_status, $post ) ) {
			return;
		}
		$args = array( (int) $post->ID );
		if ( false === wp_next_scheduled( self::CRON_HOOK, $args ) ) {
			wp_schedule_single_event( time(), self::CRON_HOOK, $args );
		}
	}

	/**
	 * What is sent for one post.
	 *
	 * @param WP_Post $post The post.
	 * @return array<string, string>
	 */
	public static function payload( WP_Post $post ): array {
		$title   = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ) );
		$excerpt = has_excerpt( $post ) ? (string) $post->post_excerpt : (string) $post->post_content;
		$excerpt = trim( html_entity_decode( wp_strip_all_tags( strip_shortcodes( $excerpt ) ), ENT_QUOTES, 'UTF-8' ) );
		$excerpt = wp_trim_words( $excerpt, 40, '…' );
		$text    = '' !== $excerpt ? $title . "\n\n" . $excerpt : $title;
		$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$payload = array(
			'text'       => mb_substr( $text, 0, 10000 ),
			'link'       => (string) get_permalink( $post ),
			'source'     => 'wordpress',
			'source_ref' => substr( 'wp:' . $host . ':' . (int) $post->ID, 0, 200 ),
		);
		/**
		 * Filters what is sent to Zinn® Social for a newly published post.
		 *
		 * @param array<string, string> $payload `text`, `link`, `source`, `source_ref`.
		 * @param WP_Post               $post    The post.
		 */
		$filtered = apply_filters( 'zinn_connector_social_payload', $payload, $post );
		return is_array( $filtered ) ? array_merge( $payload, array_map( 'strval', $filtered ) ) : $payload;
	}

	/**
	 * The WP-Cron event: send one post, record the outcome, retry a temporary failure.
	 *
	 * @param int $post_id The post.
	 * @return void
	 */
	public static function send( $post_id ): void {
		$post = get_post( (int) $post_id );
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return;
		}
		if ( '' !== (string) get_post_meta( (int) $post->ID, self::META_SENT, true ) ) {
			return;
		}
		$token = self::token_from( (string) self::setting( 'social_hook', '' ) );
		if ( '' === $token || ! self::setting( 'social_enabled', false ) ) {
			return;
		}
		$tries = (int) get_post_meta( (int) $post->ID, self::META_TRIES, true ) + 1;
		update_post_meta( (int) $post->ID, self::META_TRIES, $tries );

		$response = wp_remote_post(
			self::endpoint( $token ),
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => (string) wp_json_encode( self::payload( $post ) ),
			)
		);
		$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$outcome  = self::outcome( $code );
		if ( 'sent' === $outcome ) {
			$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			$id   = is_array( $body ) && isset( $body['post_id'] ) ? (string) $body['post_id'] : 'sent';
			update_post_meta( (int) $post->ID, self::META_SENT, sanitize_text_field( $id ) );
		} elseif ( 'retry' === $outcome && $tries < self::MAX_TRIES ) {
			wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS * $tries, self::CRON_HOOK, array( (int) $post->ID ) );
		}
		update_option(
			self::OPTION_LAST,
			array(
				'at'      => time(),
				'post_id' => (int) $post->ID,
				'outcome' => $outcome,
				'code'    => $code,
			),
			false
		);
	}

	/**
	 * Classify the HTTP answer. Pure.
	 *
	 * @param int $code HTTP status, 0 for a transport error.
	 * @return string `sent`, `retry`, `not_found` (the hook was removed) or `refused`.
	 */
	public static function outcome( int $code ): string {
		if ( 200 === $code || 201 === $code ) {
			return 'sent';
		}
		if ( 404 === $code ) {
			return 'not_found';
		}
		if ( 0 === $code || 429 === $code || $code >= 500 ) {
			return 'retry';
		}
		return 'refused';
	}

	/**
	 * The last outcome, as a sentence for the settings screen.
	 *
	 * @return string '' when nothing has been sent yet.
	 */
	public static function last_outcome_sentence(): string {
		$last = get_option( self::OPTION_LAST, array() );
		if ( ! is_array( $last ) || empty( $last['at'] ) ) {
			return '';
		}
		$when = wp_date( (string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' ), (int) $last['at'] );
		switch ( (string) ( $last['outcome'] ?? '' ) ) {
			case 'sent':
				/* translators: %s: date and time. */
				return sprintf( __( 'Last post sent to Zinn® Social: %s.', 'zinn-connector' ), $when );
			case 'not_found':
				/* translators: %s: date and time. */
				return sprintf( __( 'Zinn® Social did not recognise this hook address on %s. Make a new hook in your Zinn® Social dashboard and paste its address here.', 'zinn-connector' ), $when );
			case 'refused':
				/* translators: %s: date and time. */
				return sprintf( __( 'Zinn® Social refused the last post on %s. Your plan may no longer include webhooks, or the hook has no connected channels. Your Zinn® Social dashboard says why.', 'zinn-connector' ), $when );
			default:
				/* translators: %s: date and time. */
				return sprintf( __( 'Zinn® Social could not be reached on %s. The post will be tried again.', 'zinn-connector' ), $when );
		}
	}

	/**
	 * The settings tab's fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function fields(): array {
		$last = self::last_outcome_sentence();
		return array(
			array(
				'type'        => 'heading',
				'label'       => __( 'Post to Zinn® Social on publish', 'zinn-connector' ),
				'description' => __( 'Each new post you publish is sent to Zinn® Social with its title, a short excerpt and its link, and Zinn® Social posts it to the channels you chose there. Updates to a post are never sent again.', 'zinn-connector' ) . ( '' !== $last ? ' ' . $last : '' ),
			),
			array(
				'key'            => 'social_enabled',
				'type'           => 'toggle',
				'label'          => __( 'Zinn® Social', 'zinn-connector' ),
				'checkbox_label' => __( 'Send new posts to Zinn® Social', 'zinn-connector' ),
				'default'        => false,
			),
			array(
				'key'         => 'social_hook',
				'type'        => 'password',
				'secret'      => true,
				'label'       => __( 'Hook address', 'zinn-connector' ),
				'description' => __( 'In your Zinn® Social dashboard open Webhooks, make an inbound hook with the channels and the mode you want (draft, queue or post now), and paste its address here. Webhooks are part of the Pro and Agency plans.', 'zinn-connector' ),
				'default'     => '',
				'show_if'     => array( 'social_enabled' => true ),
			),
			array(
				'key'         => 'social_post_types',
				'type'        => 'multiselect',
				'label'       => __( 'Post types', 'zinn-connector' ),
				'description' => __( 'Only these types are sent.', 'zinn-connector' ),
				'choices'     => array( __CLASS__, 'post_type_choices' ),
				'default'     => array( 'post' ),
				'show_if'     => array( 'social_enabled' => true ),
			),
			array(
				'key'         => 'social_categories',
				'type'        => 'multiselect',
				'label'       => __( 'Categories', 'zinn-connector' ),
				'description' => __( 'Only posts in one of these categories are sent. Leave empty to send every category.', 'zinn-connector' ),
				'choices'     => array( __CLASS__, 'category_choices' ),
				'default'     => array(),
				'show_if'     => array( 'social_enabled' => true ),
			),
		);
	}

	/**
	 * Public post types, by label.
	 *
	 * @return array<string, string>
	 */
	public static function post_type_choices(): array {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$out[ (string) $type->name ] = (string) $type->labels->singular_name;
		}
		return $out;
	}

	/**
	 * Categories, by name.
	 *
	 * @return array<string, string>
	 */
	public static function category_choices(): array {
		$out   = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$out[ (string) $term->term_id ] = $term->name;
				}
			}
		}
		return $out;
	}

	/**
	 * Read one setting, with a fallback when the framework is not up yet.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	private static function setting( string $key, $fallback ) {
		if ( ! class_exists( 'Zinn_Connector_Admin_UI' ) ) {
			return $fallback;
		}
		return Zinn_Connector_Admin_UI::get( $key, $fallback );
	}
}
