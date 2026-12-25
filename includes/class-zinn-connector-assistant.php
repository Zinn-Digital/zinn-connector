<?php
/**
 * Ask Zinn® in wp-admin (plan P4-122): the same assistant as the Zinn Digital® dashboard, for
 * this one site, with every change previewed first and made only by the admin's own click.
 *
 * WordPress.org rule, and the reason for the shape: nothing administers this site from outside
 * it. The service only ANSWERS and PREPARES (a list of at most two changes from a closed set);
 * this screen shows each as a preview and, when the admin presses Apply, makes it here with
 * WordPress's own functions, under that admin's capability and nonce. The prepared changes are
 * read back from what this site stored when the answer arrived, never from the Apply request.
 *
 * @package ZinnConnector
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Ask Zinn® tab.
 */
final class Zinn_Connector_Assistant {

	const ASK_ACTION   = 'zinn_connector_ask';
	const APPLY_ACTION = 'zinn_connector_ask_apply';
	const USER_META    = 'zinn_connector_ask_last';
	const TAB          = 'ask-zinn';
	const MAX_QUESTION = 4000;
	const MAX_PLUGINS  = 150;
	const CHANGES      = array( 'deactivate_plugin', 'flush_permalinks' );

	/**
	 * Hook the two form handlers. Both are `admin_post_` (signed-in admins only), never `nopriv`.
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ASK_ACTION, array( __CLASS__, 'handle_ask' ) );
		add_action( 'admin_post_' . self::APPLY_ACTION, array( __CLASS__, 'handle_apply' ) );
	}

	/**
	 * The service address, rebuilt from the API base, never from the database.
	 */
	public static function endpoint(): string {
		return rtrim( zinn_connector_api_base(), '/' ) . '/v1/connector/assistant/ask';
	}

	/**
	 * This site's facts for the assistant. Pure.
	 *
	 * @param array<string, array<string, mixed>> $installed `get_plugins()`.
	 * @param array<int, string>                  $active    The `active_plugins` option.
	 * @param array<string, object>               $updates   `update_plugins` transient `response`.
	 * @param array<string, string>               $env       wp_version, php_version, theme, theme_version.
	 * @return array<string, mixed>
	 */
	public static function snapshot_from( array $installed, array $active, array $updates, array $env ): array {
		$plugins = array();
		foreach ( $active as $file ) {
			$file = (string) $file;
			if ( ! isset( $installed[ $file ] ) || count( $plugins ) >= self::MAX_PLUGINS ) {
				continue;
			}
			$plugins[] = array(
				'file'    => $file,
				'name'    => (string) ( $installed[ $file ]['Name'] ?? $file ),
				'version' => (string) ( $installed[ $file ]['Version'] ?? '' ),
				'update'  => isset( $updates[ $file ]->new_version ) ? (string) $updates[ $file ]->new_version : '',
			);
		}
		return array(
			'wp_version'     => (string) ( $env['wp_version'] ?? '' ),
			'php_version'    => (string) ( $env['php_version'] ?? '' ),
			'theme'          => array(
				'name'    => (string) ( $env['theme'] ?? '' ),
				'version' => (string) ( $env['theme_version'] ?? '' ),
			),
			'active_plugins' => $plugins,
		);
	}

	/**
	 * This site's facts, read now.
	 *
	 * @return array<string, mixed>
	 */
	private static function snapshot(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$updates = get_site_transient( 'update_plugins' );
		$theme   = wp_get_theme();
		return self::snapshot_from(
			(array) get_plugins(),
			(array) get_option( 'active_plugins', array() ),
			( is_object( $updates ) && isset( $updates->response ) ) ? (array) $updates->response : array(),
			array(
				'wp_version'    => (string) get_bloginfo( 'version' ),
				'php_version'   => PHP_VERSION,
				'theme'         => (string) $theme->get( 'Name' ),
				'theme_version' => (string) $theme->get( 'Version' ),
			)
		);
	}

	/**
	 * Keep only well-formed changes from the service's answer. Pure.
	 *
	 * @param mixed $raw The answer's `proposals`.
	 * @return array<int, array<string, string>>
	 */
	public static function clean_proposals( $raw ): array {
		$out = array();
		foreach ( is_array( $raw ) ? $raw : array() as $item ) {
			if ( ! is_array( $item ) || count( $out ) >= 2 ) {
				continue;
			}
			$change = (string) ( $item['change'] ?? '' );
			$id     = (string) ( $item['id'] ?? '' );
			if ( ! in_array( $change, self::CHANGES, true ) || ! preg_match( '/^[0-9a-f-]{36}$/', $id ) ) {
				continue;
			}
			$plugin = (string) ( $item['plugin'] ?? '' );
			if ( 'deactivate_plugin' === $change && ( '' === $plugin || false !== strpos( $plugin, '..' ) ) ) {
				continue;
			}
			$out[] = array(
				'id'          => $id,
				'change'      => $change,
				'plugin'      => $plugin,
				'plugin_name' => (string) ( $item['plugin_name'] ?? $plugin ),
				'why'         => (string) ( $item['why'] ?? '' ),
				'state'       => 'proposed',
			);
		}
		return $out;
	}

	/**
	 * The stored change with this id, still waiting for a decision, or null. Pure.
	 *
	 * @param mixed  $last The stored exchange.
	 * @param string $id   The change's id.
	 * @return array<string, string>|null
	 */
	public static function waiting( $last, string $id ): ?array {
		foreach ( (array) ( is_array( $last ) ? ( $last['proposals'] ?? array() ) : array() ) as $item ) {
			if ( is_array( $item ) && ( $item['id'] ?? '' ) === $id && 'proposed' === ( $item['state'] ?? '' ) ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * What Apply will do, in the admin's language. Pure apart from translation.
	 *
	 * @param array<string, string> $proposal One prepared change.
	 */
	public static function preview( array $proposal ): string {
		if ( 'deactivate_plugin' === $proposal['change'] ) {
			return sprintf(
				/* translators: %s: plugin name. */
				__( 'Deactivate the plugin "%s". Its settings and data stay; you can activate it again on the Plugins screen at any time.', 'zinn-connector' ),
				$proposal['plugin_name']
			);
		}
		return __( 'Re-save your permalinks (the same as pressing Save on Settings > Permalinks). Nothing else changes.', 'zinn-connector' );
	}

	/**
	 * The admin may make this change here.
	 *
	 * @param array<string, string> $proposal One prepared change.
	 */
	private static function may_apply( array $proposal ): bool {
		if ( 'deactivate_plugin' === $proposal['change'] ) {
			// activate_plugins is core's capability for the Plugins screen, deactivation included.
			return current_user_can( 'activate_plugins' ) && current_user_can( 'deactivate_plugin', $proposal['plugin'] );
		}
		return current_user_can( 'manage_options' );
	}

	/**
	 * Make one prepared change, here, with WordPress's own functions. False when it cannot be
	 * made (the plugin is no longer active, or it is this plugin).
	 *
	 * @param array<string, string> $proposal One prepared change.
	 */
	private static function apply( array $proposal ): bool {
		if ( 'flush_permalinks' === $proposal['change'] ) {
			flush_rewrite_rules();
			return true;
		}
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( 0 === strpos( $proposal['plugin'], 'zinn-connector/' ) || ! is_plugin_active( $proposal['plugin'] ) ) {
			return false;
		}
		deactivate_plugins( $proposal['plugin'] );
		return ! is_plugin_active( $proposal['plugin'] );
	}

	/**
	 * The form: ask a question.
	 */
	public static function handle_ask(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'zinn-connector' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ASK_ACTION );
		$question = isset( $_POST['zinn_question'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['zinn_question'] ) ) : '';
		$question = mb_substr( trim( $question ), 0, self::MAX_QUESTION );
		$user     = get_current_user_id();
		$last     = get_user_meta( $user, self::USER_META, true );
		$fresh    = ! empty( $_POST['zinn_new'] );
		$conv     = ( ! $fresh && is_array( $last ) ) ? (string) ( $last['conversation_id'] ?? '' ) : '';
		$token    = (string) get_option( 'zinn_connector_site_token', '' );

		$stored = array(
			'question'        => $question,
			'answer'          => '',
			'error'           => '',
			'needs_human'     => false,
			'proposals'       => array(),
			'conversation_id' => $conv,
		);
		if ( '' === $token ) {
			$stored['error'] = 'not_connected';
		} elseif ( '' === $question ) {
			$stored['error'] = 'empty';
		} else {
			$body = array(
				'question' => $question,
				'locale'   => get_user_locale(),
				'site'     => self::snapshot(),
			);
			if ( '' !== $conv ) {
				$body['conversation_id'] = $conv;
			}
			$response = wp_remote_post(
				self::endpoint(),
				array(
					'timeout' => 60,
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
						'Content-Type'  => 'application/json',
						'Accept'        => 'application/json',
					),
					'body'    => (string) wp_json_encode( $body ),
				)
			);
			$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
			$answer   = $code ? json_decode( (string) wp_remote_retrieve_body( $response ), true ) : null;
			if ( 200 === $code && is_array( $answer ) ) {
				$stored['answer']          = (string) ( $answer['answer'] ?? '' );
				$stored['needs_human']     = ! empty( $answer['needs_human'] );
				$stored['proposals']       = self::clean_proposals( $answer['proposals'] ?? array() );
				$stored['conversation_id'] = (string) ( $answer['conversation_id'] ?? '' );
			} else {
				$stored['error'] = self::error_kind( $code, is_array( $answer ) ? (string) ( $answer['detail'] ?? '' ) : '' );
			}
		}
		update_user_meta( $user, self::USER_META, $stored );
		wp_safe_redirect( Zinn_Connector_Admin_UI::page_url( self::TAB ) );
		exit;
	}

	/**
	 * The service's answer as one of our own error kinds. Pure.
	 *
	 * @param int    $code   HTTP status, 0 for no answer.
	 * @param string $detail The service's customer-safe sentence, when it sent one.
	 */
	public static function error_kind( int $code, string $detail = '' ): string {
		if ( 404 === $code ) {
			return 'not_connected';
		}
		if ( 429 === $code ) {
			return 'busy';
		}
		if ( 503 === $code && '' !== $detail ) {
			return 'refused:' . mb_substr( $detail, 0, 400 );
		}
		return 'unavailable';
	}

	/**
	 * The form: apply or dismiss one prepared change.
	 */
	public static function handle_apply(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'zinn-connector' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::APPLY_ACTION );
		$id       = isset( $_POST['zinn_change'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['zinn_change'] ) ) : '';
		$dismiss  = ! empty( $_POST['zinn_dismiss'] );
		$user     = get_current_user_id();
		$last     = get_user_meta( $user, self::USER_META, true );
		$proposal = self::waiting( $last, $id );
		$state    = $dismiss ? 'dismissed' : 'refused';
		if ( null !== $proposal && ! $dismiss && self::may_apply( $proposal ) ) {
			$state = self::apply( $proposal ) ? 'applied' : 'refused';
		}
		if ( null !== $proposal && is_array( $last ) ) {
			foreach ( $last['proposals'] as $i => $item ) {
				if ( ( $item['id'] ?? '' ) === $id ) {
					$last['proposals'][ $i ]['state'] = $state;
				}
			}
			update_user_meta( $user, self::USER_META, $last );
		}
		wp_safe_redirect( Zinn_Connector_Admin_UI::page_url( self::TAB ) );
		exit;
	}

	/**
	 * The tab's body.
	 */
	public static function render(): void {
		$last  = get_user_meta( get_current_user_id(), self::USER_META, true );
		$last  = is_array( $last ) ? $last : array();
		$ready = '' !== (string) get_option( 'zinn_connector_site_token', '' );
		?>
		<div class="zinn-ask">
			<p><?php esc_html_e( 'Ask Zinn® about this site: why it is slow or down, an error, DNS or SSL, or how to do something. It can read this site and our help articles, and it may prepare a change inside WordPress for you. Nothing changes until you press Apply.', 'zinn-connector' ); ?></p>
			<?php if ( ! $ready ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Connect this site on the Connection tab first.', 'zinn-connector' ); ?></p></div>
			<?php endif; ?>

			<?php if ( '' !== (string) ( $last['question'] ?? '' ) ) : ?>
				<div class="card">
					<p><strong><?php esc_html_e( 'You asked', 'zinn-connector' ); ?></strong><br><?php echo esc_html( (string) $last['question'] ); ?></p>
					<?php self::render_answer( $last ); ?>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ASK_ACTION ); ?>">
				<?php wp_nonce_field( self::ASK_ACTION ); ?>
				<p>
					<label for="zinn_question" class="screen-reader-text"><?php esc_html_e( 'Your question', 'zinn-connector' ); ?></label>
					<textarea id="zinn_question" name="zinn_question" class="large-text" rows="4" maxlength="<?php echo esc_attr( (string) self::MAX_QUESTION ); ?>" required></textarea>
				</p>
				<?php if ( '' !== (string) ( $last['conversation_id'] ?? '' ) ) : ?>
					<p><label><input type="checkbox" name="zinn_new" value="1"> <?php esc_html_e( 'Start a new conversation', 'zinn-connector' ); ?></label></p>
				<?php endif; ?>
				<?php submit_button( __( 'Ask Zinn®', 'zinn-connector' ), 'primary', 'submit', false, $ready ? array() : array( 'disabled' => 'disabled' ) ); ?>
			</form>
			<p class="description"><?php esc_html_e( 'Your question, this site\'s address and its WordPress facts (WordPress and PHP versions, theme, active plugins) are sent to Zinn Digital® to answer it.', 'zinn-connector' ); ?></p>
		</div>
		<?php
	}

	/**
	 * The answer, or what went wrong, and the prepared changes.
	 *
	 * @param array<string, mixed> $last The stored exchange.
	 */
	private static function render_answer( array $last ): void {
		$error = (string) ( $last['error'] ?? '' );
		if ( '' !== $error ) {
			if ( 'not_connected' === $error ) {
				$text = __( 'This site is not connected, or its connection was removed. Reconnect it on the Connection tab.', 'zinn-connector' );
			} elseif ( 'empty' === $error ) {
				$text = __( 'Type a question first.', 'zinn-connector' );
			} elseif ( 'busy' === $error ) {
				$text = __( 'Too many questions in a short time. Wait a minute and ask again.', 'zinn-connector' );
			} elseif ( 0 === strpos( $error, 'refused:' ) ) {
				$text = substr( $error, 8 );
			} else {
				$text = __( 'Ask Zinn® could not answer just now. Try again in a moment, or open a support ticket in your Zinn Digital® dashboard.', 'zinn-connector' );
			}
			echo '<div class="notice notice-error inline"><p>' . esc_html( $text ) . '</p></div>';
			return;
		}
		echo '<div class="zinn-ask__answer">' . wp_kses_post( wpautop( esc_html( (string) ( $last['answer'] ?? '' ) ) ) ) . '</div>';
		if ( ! empty( $last['needs_human'] ) ) {
			echo '<p><a href="' . esc_url( Zinn_Connector_Brand::dashboard_link( Zinn_Connector_Brand::OUR_DASHBOARD . '/support', Zinn_Connector_Brand::current() ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open a support ticket', 'zinn-connector' ) . '</a></p>';
		}
		foreach ( (array) ( $last['proposals'] ?? array() ) as $proposal ) {
			if ( ! is_array( $proposal ) || ! isset( $proposal['change'], $proposal['id'] ) ) {
				continue;
			}
			self::render_proposal( $proposal );
		}
	}

	/**
	 * One prepared change: the preview, then Apply / Dismiss (or what happened).
	 *
	 * @param array<string, string> $proposal One prepared change.
	 */
	private static function render_proposal( array $proposal ): void {
		$state = (string) ( $proposal['state'] ?? 'proposed' );
		?>
		<div class="notice notice-info inline zinn-ask__change">
			<p><strong><?php esc_html_e( 'Prepared change: preview', 'zinn-connector' ); ?></strong></p>
			<p><?php echo esc_html( self::preview( $proposal ) ); ?></p>
			<?php if ( '' !== (string) ( $proposal['why'] ?? '' ) ) : ?>
				<p><em><?php echo esc_html( (string) $proposal['why'] ); ?></em></p>
			<?php endif; ?>
			<?php if ( 'proposed' === $state ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::APPLY_ACTION ); ?>">
					<input type="hidden" name="zinn_change" value="<?php echo esc_attr( (string) $proposal['id'] ); ?>">
					<?php wp_nonce_field( self::APPLY_ACTION ); ?>
					<p>
						<?php submit_button( __( 'Apply', 'zinn-connector' ), 'primary', 'zinn_apply', false ); ?>
						<?php submit_button( __( 'Dismiss', 'zinn-connector' ), 'secondary', 'zinn_dismiss', false ); ?>
					</p>
				</form>
			<?php elseif ( 'applied' === $state ) : ?>
				<p><?php esc_html_e( 'Applied.', 'zinn-connector' ); ?></p>
			<?php elseif ( 'dismissed' === $state ) : ?>
				<p><?php esc_html_e( 'Dismissed. Nothing was changed.', 'zinn-connector' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Not applied: your account cannot make this change here, or it was already made.', 'zinn-connector' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
