<?php
/**
 * Connection tab: is the chat really on the website? Rules in force, caches, and a live check of the home page.
 * Variables from settings-page.php: $s (settings), $hplc_post (admin-post.php URL), $hplc_types (page type labels).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

$hplc_rows   = Admin::visibility_rows( $s, $hplc_types );
$hplc_caches = Cache::detected();
$hplc_last   = Cache::last_check();
$hplc_states = array(
	'ok'   => __( 'OK', 'hupuna-live-chat' ),
	'warn' => __( 'Check', 'hupuna-live-chat' ),
	'off'  => __( 'Off', 'hupuna-live-chat' ),
);
?>
<div class="hplc-card hplc-vis">
	<div class="hplc-card__head">
		<div>
			<h2><?php esc_html_e( 'Chat on the website', 'hupuna-live-chat' ); ?></h2>
			<p class="description"><?php esc_html_e( 'What visitors get right now. Settings are changed on the Display tab.', 'hupuna-live-chat' ); ?></p>
		</div>
		<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the home page', 'hupuna-live-chat' ); ?></a>
	</div>

	<ul class="hplc-vis__list">
		<?php foreach ( $hplc_rows as $hplc_row ) : ?>
			<li class="hplc-vis__row is-<?php echo esc_attr( $hplc_row['state'] ); ?>">
				<span class="hplc-vis__state"><?php echo esc_html( $hplc_states[ $hplc_row['state'] ] ); ?></span>
				<span class="hplc-vis__label"><?php echo esc_html( $hplc_row['label'] ); ?></span>
				<span class="hplc-vis__value"><?php echo esc_html( $hplc_row['value'] ); ?></span>
			</li>
		<?php endforeach; ?>
		<li class="hplc-vis__row is-<?php echo $hplc_caches ? 'warn' : 'ok'; ?>">
			<span class="hplc-vis__state"><?php echo esc_html( $hplc_caches ? $hplc_states['warn'] : $hplc_states['ok'] ); ?></span>
			<span class="hplc-vis__label"><?php esc_html_e( 'Page caches', 'hupuna-live-chat' ); ?></span>
			<span class="hplc-vis__value">
				<?php
				echo esc_html(
					$hplc_caches
						/* translators: %s: names of the cache plugins. */
						? sprintf( __( '%s. Cleared by the plugin after every change; pages saved before that may still lack the chat until cleared.', 'hupuna-live-chat' ), implode( ', ', $hplc_caches ) )
						: __( 'No cache plugin found. A cache at the host or Cloudflare may still keep old pages: check the home page below.', 'hupuna-live-chat' )
				);
				?>
			</span>
		</li>
	</ul>

	<div class="hplc-vis__check<?php echo $hplc_last ? ' is-' . esc_attr( 'ok' === $hplc_last['status'] ? 'ok' : 'bad' ) : ''; ?>">
		<p class="hplc-vis__check-title"><?php esc_html_e( 'Home page check', 'hupuna-live-chat' ); ?></p>
		<?php if ( $hplc_last ) : ?>
			<p>
				<?php echo esc_html( Admin::home_check_message( $hplc_last, $s ) ); ?>
				<span class="description">
					<?php
					/* translators: %s: date and time of the check. */
					echo esc_html( sprintf( __( 'Checked %s.', 'hupuna-live-chat' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $hplc_last['at'] ) ) );
					?>
				</span>
			</p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Not checked yet. The check loads the home page like a visitor and looks for the chat.', 'hupuna-live-chat' ); ?></p>
		<?php endif; ?>
		<div class="hplc-actions">
			<form method="post" action="<?php echo esc_url( $hplc_post ); ?>">
				<input type="hidden" name="action" value="hplc_check_home">
				<?php wp_nonce_field( 'hplc_check_home' ); ?>
				<?php submit_button( __( 'Check the home page', 'hupuna-live-chat' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( $hplc_post ); ?>">
				<input type="hidden" name="action" value="hplc_purge_cache">
				<?php wp_nonce_field( 'hplc_purge_cache' ); ?>
				<?php submit_button( __( 'Clear caches and check again', 'hupuna-live-chat' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
	</div>
</div>
