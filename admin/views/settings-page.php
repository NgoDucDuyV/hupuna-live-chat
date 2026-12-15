<?php
/**
 * Settings page. Variables from Admin::render(): $tab, $s, $conn, $flash, $c (texts + assistant knowledge).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

$hplc_tabs      = array(
	'connect'  => __( 'Connection', 'hupuna-live-chat' ),
	'display'  => __( 'Display', 'hupuna-live-chat' ),
	'content'  => __( 'Texts & AI', 'hupuna-live-chat' ),
	'advanced' => __( 'Advanced', 'hupuna-live-chat' ),
);
$hplc_types     = array(
	'front'    => __( 'Home page', 'hupuna-live-chat' ),
	'post'     => __( 'Blog posts', 'hupuna-live-chat' ),
	'page'     => __( 'Pages', 'hupuna-live-chat' ),
	'archive'  => __( 'Archives and categories', 'hupuna-live-chat' ),
	'search'   => __( 'Search results', 'hupuna-live-chat' ),
	'product'  => __( 'WooCommerce products', 'hupuna-live-chat' ),
	'cart'     => __( 'WooCommerce cart', 'hupuna-live-chat' ),
	'checkout' => __( 'WooCommerce checkout', 'hupuna-live-chat' ),
	'account'  => __( 'WooCommerce account', 'hupuna-live-chat' ),
);
$hplc_post      = admin_url( 'admin-post.php' );
$hplc_connected = Options::is_connected();
/**
 * The two ways to connect (connect code, or pasted site key). Used to connect a new website and, when it is
 * already connected, to switch to another key or Care address: the current connection stays until the new one
 * succeeds, and the display settings, texts and knowledge are kept.
 *
 * @param bool $change True when the website is already connected.
 */
$hplc_connect_forms = function ( $change ) use ( $s, $hplc_post ) {
	$suggest = Options::suggested_api_base();
	// Not connected yet: start from the live Hupuna Care address. Connected: keep the address in use.
	$base = '' !== $s['api_base'] ? $s['api_base'] : $suggest;
	/* translators: %s: Hupuna Care address, e.g. https://care.example.com. */
	$use = sprintf( __( 'Use %s', 'hupuna-live-chat' ), $suggest );
	?>
	<datalist id="hplc-care-urls">
		<option value="<?php echo esc_attr( $suggest ); ?>"></option>
		<?php if ( $base !== $suggest ) : ?>
			<option value="<?php echo esc_attr( $base ); ?>"></option>
		<?php endif; ?>
	</datalist>
	<form method="post" action="<?php echo esc_url( $hplc_post ); ?>">
		<input type="hidden" name="action" value="hplc_connect">
		<?php wp_nonce_field( 'hplc_connect' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="hplc-api-base"><?php esc_html_e( 'Hupuna Care address', 'hupuna-live-chat' ); ?></label></th>
				<td>
					<input type="url" id="hplc-api-base" name="api_base" class="regular-text" required list="hplc-care-urls" placeholder="<?php echo esc_attr( $suggest ); ?>" value="<?php echo esc_attr( $base ); ?>">
					<?php if ( $base !== $suggest ) : ?>
						<p class="description"><button type="button" class="button-link" data-hplc-fill="hplc-api-base" data-value="<?php echo esc_attr( $suggest ); ?>"><?php echo esc_html( $use ); ?></button></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="hplc-code"><?php esc_html_e( 'Connect code', 'hupuna-live-chat' ); ?></label></th>
				<td><input type="text" id="hplc-code" name="code" class="regular-text hplc-code" required autocomplete="off" spellcheck="false" placeholder="HPC-XXXX-XXXX" pattern="[Hh][Pp][Cc]-[A-Za-z0-9]{4}-[A-Za-z0-9]{4}"></td>
			</tr>
		</table>
		<?php submit_button( $change ? __( 'Connect with the new code', 'hupuna-live-chat' ) : __( 'Connect', 'hupuna-live-chat' ), $change ? 'secondary' : 'primary' ); ?>
		<p class="description hplc-legal">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: 1: Terms of Service URL, 2: Privacy Policy URL. */
					__( 'Connecting sends the website address and versions to Hupuna Care, and visitors\' chats go through it. See the <a href="%1$s" target="_blank" rel="noopener noreferrer">Terms of Service</a> and the <a href="%2$s" target="_blank" rel="noopener noreferrer">Privacy Policy</a>.', 'hupuna-live-chat' ),
					esc_url( 'https://care.hpntech.net/dieu-khoan' ),
					esc_url( 'https://care.hpntech.net/chinh-sach-bao-mat' )
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			);
			?>
		</p>
	</form>

	<details class="hplc-manual">
		<summary><?php echo esc_html( $change ? __( 'Or paste a site key', 'hupuna-live-chat' ) : __( 'Cannot connect? Paste the site key instead', 'hupuna-live-chat' ) ); ?></summary>
		<p class="description"><?php esc_html_e( 'Use this when your host blocks outgoing requests. The chat works the same; only the version reports to Hupuna Care are off.', 'hupuna-live-chat' ); ?></p>
		<form method="post" action="<?php echo esc_url( $hplc_post ); ?>">
			<input type="hidden" name="action" value="hplc_connect_manual">
			<?php wp_nonce_field( 'hplc_connect_manual' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hplc-api-base-2"><?php esc_html_e( 'Hupuna Care address', 'hupuna-live-chat' ); ?></label></th>
					<td>
						<input type="url" id="hplc-api-base-2" name="api_base" class="regular-text" required list="hplc-care-urls" placeholder="<?php echo esc_attr( $suggest ); ?>" value="<?php echo esc_attr( $base ); ?>">
						<?php if ( $base !== $suggest ) : ?>
							<p class="description"><button type="button" class="button-link" data-hplc-fill="hplc-api-base-2" data-value="<?php echo esc_attr( $suggest ); ?>"><?php echo esc_html( $use ); ?></button></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hplc-site-key"><?php esc_html_e( 'Site key', 'hupuna-live-chat' ); ?></label></th>
					<td><input type="text" id="hplc-site-key" name="site_key" class="regular-text" required autocomplete="off" spellcheck="false" placeholder="hpk_…"></td>
				</tr>
			</table>
			<?php submit_button( __( 'Save site key', 'hupuna-live-chat' ), 'secondary' ); ?>
		</form>
	</details>
	<?php
};
?>
<?php
if ( ! $hplc_connected ) {
	$hplc_pill = array( 'off', __( 'Not connected', 'hupuna-live-chat' ) );
} elseif ( empty( $s['enabled'] ) ) {
	$hplc_pill = array( 'warn', __( 'Connected, chat turned off', 'hupuna-live-chat' ) );
} else {
	$hplc_pill = array( 'ok', __( 'Connected, chat shown', 'hupuna-live-chat' ) );
}
?>
<div class="wrap hplc-wrap">
	<div class="hplc-head">
		<div class="hplc-head__title">
			<span class="hplc-head__logo" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/></svg></span>
			<div>
				<h1><?php esc_html_e( 'Hupuna Live Chat', 'hupuna-live-chat' ); ?></h1>
				<p class="hplc-head__sub">
					<?php
					/* translators: %s: plugin version. */
					echo esc_html( sprintf( __( 'Version %s. Chat bubble with an AI assistant; your staff answer from Hupuna Care.', 'hupuna-live-chat' ), HPLC_VERSION ) );
					?>
				</p>
			</div>
		</div>
		<div class="hplc-head__aside">
			<span class="hplc-pill is-<?php echo esc_attr( $hplc_pill[0] ); ?>"><?php echo esc_html( $hplc_pill[1] ); ?></span>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View website', 'hupuna-live-chat' ); ?></a>
			<?php if ( $hplc_connected && '' !== (string) $s['api_base'] ) : ?>
				<a class="button" href="<?php echo esc_url( $s['api_base'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Hupuna Care', 'hupuna-live-chat' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php if ( $flash ) : ?>
		<div class="notice <?php echo $flash['ok'] ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p><?php echo esc_html( $flash['message'] ); ?></p></div>
	<?php endif; ?>

	<nav class="nav-tab-wrapper">
		<?php foreach ( $hplc_tabs as $hplc_key => $hplc_label ) : ?>
			<a href="<?php echo esc_url( Admin::page_url( $hplc_key ) ); ?>" class="nav-tab <?php echo $tab === $hplc_key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $hplc_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php if ( 'connect' === $tab ) : ?>

		<div class="hplc-cols hplc-cols--connect">
		<?php if ( $hplc_connected ) : ?>
			<div class="hplc-card">
				<h2><span class="hplc-dot hplc-dot--ok" aria-hidden="true"></span><?php esc_html_e( 'Connected', 'hupuna-live-chat' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php if ( ! empty( $conn['site_name'] ) ) : ?>
						<tr><th scope="row"><?php esc_html_e( 'Website in Hupuna Care', 'hupuna-live-chat' ); ?></th><td><?php echo esc_html( $conn['site_name'] ); ?></td></tr>
					<?php endif; ?>
					<tr><th scope="row"><?php esc_html_e( 'Hupuna Care address', 'hupuna-live-chat' ); ?></th><td><code><?php echo esc_html( $s['api_base'] ); ?></code></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Site key', 'hupuna-live-chat' ); ?></th><td><code><?php echo esc_html( Site_Health::mask( $s['site_key'] ) ); ?></code></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Connected by', 'hupuna-live-chat' ); ?></th><td><?php echo isset( $conn['mode'] ) && 'manual' === $conn['mode'] ? esc_html__( 'Pasted site key (no status reports)', 'hupuna-live-chat' ) : esc_html__( 'Connect code', 'hupuna-live-chat' ); ?></td></tr>
					<?php if ( ! empty( $conn['last_heartbeat'] ) ) : ?>
						<tr><th scope="row"><?php esc_html_e( 'Last status report', 'hupuna-live-chat' ); ?></th><td>
							<?php
							echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $conn['last_heartbeat'] ) );
							if ( isset( $conn['last_heartbeat_status'] ) && 'ok' !== $conn['last_heartbeat_status'] ) {
								echo ' — <span class="hplc-error">' . esc_html( Api_Client::message_for( (string) $conn['last_heartbeat_status'] ) ) . '</span>';
							}
							?>
						</td></tr>
					<?php endif; ?>
					<tr><th scope="row"><?php esc_html_e( 'Chat on the website', 'hupuna-live-chat' ); ?></th><td><?php echo $s['enabled'] ? esc_html__( 'Shown', 'hupuna-live-chat' ) : esc_html__( 'Turned off (Display tab)', 'hupuna-live-chat' ); ?></td></tr>
				</table>
				<div class="hplc-actions">
					<form method="post" action="<?php echo esc_url( $hplc_post ); ?>">
						<input type="hidden" name="action" value="hplc_check">
						<?php wp_nonce_field( 'hplc_check' ); ?>
						<?php submit_button( __( 'Check connection', 'hupuna-live-chat' ), 'secondary', 'submit', false ); ?>
					</form>
					<form method="post" action="<?php echo esc_url( $hplc_post ); ?>">
						<input type="hidden" name="action" value="hplc_disconnect">
						<?php wp_nonce_field( 'hplc_disconnect' ); ?>
						<?php submit_button( __( 'Disconnect', 'hupuna-live-chat' ), 'delete', 'submit', false ); ?>
					</form>
				</div>
				<p class="description"><?php esc_html_e( 'Replies, bot settings and conversations are managed in Hupuna Care. Staff answer visitors from the Hupuna Care inbox.', 'hupuna-live-chat' ); ?></p>
				<details class="hplc-manual hplc-change">
					<summary><?php esc_html_e( 'Change connection (new code, site key or Care address)', 'hupuna-live-chat' ); ?></summary>
					<p class="description"><?php esc_html_e( 'No need to disconnect first. The current connection keeps working until the new one succeeds; if it fails, nothing changes. Display settings, texts and knowledge are kept.', 'hupuna-live-chat' ); ?></p>
					<?php $hplc_connect_forms( true ); ?>
				</details>
			</div>
		<?php else : ?>
			<div class="hplc-card">
				<h2><?php esc_html_e( 'Connect this website', 'hupuna-live-chat' ); ?></h2>
				<ol class="hplc-steps">
					<li><?php esc_html_e( 'In Hupuna Care, create a connect code for websites and copy it (it looks like HPC-XXXX-XXXX).', 'hupuna-live-chat' ); ?></li>
					<li><?php esc_html_e( 'The same code can connect several websites until it expires; each website appears in Hupuna Care on its own.', 'hupuna-live-chat' ); ?></li>
					<li><?php esc_html_e( 'Paste the Hupuna Care address and the code below.', 'hupuna-live-chat' ); ?></li>
				</ol>
				<?php $hplc_connect_forms( false ); ?>
			</div>
		<?php endif; ?>
		<?php include HPLC_DIR . 'admin/views/visibility-card.php'; ?>
		</div>

	<?php elseif ( 'display' === $tab ) : ?>

		<?php
		$hplc_avatar     = Embed::avatar_url( (int) $s['avatar_id'] );
		$hplc_chat_svg   = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/><path d="M8 12h.01"/><path d="M12 12h.01"/><path d="M16 12h.01"/></svg>';
		$hplc_positions  = array(
			''      => __( 'As set in Hupuna Care', 'hupuna-live-chat' ),
			'right' => __( 'Right', 'hupuna-live-chat' ),
			'left'  => __( 'Left', 'hupuna-live-chat' ),
		);
		$hplc_offset_set = array(
			'desktop' => array(
				'icon'  => 'dashicons-desktop',
				'title' => __( 'Computers', 'hupuna-live-chat' ),
				'x'     => 'offset_x',
				'y'     => 'offset_y',
			),
			'mobile'  => array(
				'icon'  => 'dashicons-smartphone',
				'title' => __( 'Phones', 'hupuna-live-chat' ),
				'x'     => 'offset_x_mobile',
				'y'     => 'offset_y_mobile',
			),
		);
		/**
		 * Number box (label, input, unit) used by the fine-tuning fields.
		 *
		 * @param string $key   Settings key.
		 * @param string $label Visible label.
		 * @param string $unit  Unit after the box.
		 * @param string $step  Input step.
		 */
		$hplc_num = function ( $key, $label, $unit, $step = '1' ) use ( $s ) {
			$lim = Options::LOOK_LIMITS[ $key ];
			?>
			<label class="hplc-num">
				<span class="hplc-num__label"><?php echo esc_html( $label ); ?></span>
				<span class="hplc-num__box"><input type="number" name="hplc[<?php echo esc_attr( $key ); ?>]" min="<?php echo esc_attr( (string) $lim[0] ); ?>" max="<?php echo esc_attr( (string) $lim[1] ); ?>" step="<?php echo esc_attr( $step ); ?>" inputmode="decimal" value="<?php echo esc_attr( (string) $s[ $key ] ); ?>" data-hplc-look-field="<?php echo esc_attr( $key ); ?>"><span class="hplc-num__unit"><?php echo esc_html( $unit ); ?></span></span>
			</label>
			<?php
		};
		/**
		 * Colour field: a big swatch (the browser's colour picker), the hex code, suggested colours one click away and
		 * "Use default". Empty = the default described next to it; the swatch then shows the colour in use.
		 *
		 * @param string $key   Settings key.
		 * @param string $label Visible label.
		 * @param string $hint  What an empty value means.
		 */
		$hplc_color = function ( $key, $label, $hint ) use ( $s ) {
			$swatches = array( '#2563eb', '#0891b2', '#16a34a', '#f59e0b', '#ea580c', '#dc2626', '#db2777', '#7c3aed', '#111827', '#ffffff' );
			$id       = 'hplc-' . $key;
			/* translators: %s: colour field name. */
			$pick = sprintf( __( 'Pick a colour: %s', 'hupuna-live-chat' ), $label );
			?>
			<div class="hplc-color" data-hplc-color-box>
				<label class="hplc-color__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<div class="hplc-color__ctl">
					<span class="hplc-color__chip" data-hplc-chip>
						<input type="color" class="hplc-color__native" value="#2563eb" data-hplc-native aria-label="<?php echo esc_attr( $pick ); ?>">
					</span>
					<input type="text" id="<?php echo esc_attr( $id ); ?>" name="hplc[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $s[ $key ] ); ?>" maxlength="7" placeholder="<?php echo esc_attr( 'launcher_border_color' === $key ? '#ffffff' : '#2563eb' ); ?>" class="hplc-color__input code" spellcheck="false" autocomplete="off" data-hplc-color="<?php echo esc_attr( $key ); ?>">
					<button type="button" class="button-link hplc-color__clear" data-hplc-color-clear><?php esc_html_e( 'Use default', 'hupuna-live-chat' ); ?></button>
					<span class="hplc-color__auto" data-hplc-auto></span>
				</div>
				<div class="hplc-color__swatches" role="group" aria-label="<?php esc_attr_e( 'Suggested colours', 'hupuna-live-chat' ); ?>">
					<?php foreach ( $swatches as $hplc_sw ) : ?>
						<button type="button" class="hplc-swatch" style="--c:<?php echo esc_attr( $hplc_sw ); ?>" data-hplc-swatch="<?php echo esc_attr( $hplc_sw ); ?>" aria-label="<?php echo esc_attr( $hplc_sw ); ?>" aria-pressed="false"></button>
					<?php endforeach; ?>
				</div>
				<?php if ( '' !== $hint ) : ?>
					<span class="description hplc-color__hint"><?php echo esc_html( $hint ); ?></span>
				<?php endif; ?>
			</div>
			<?php
		};
	?>
		<form method="post" action="<?php echo esc_url( $hplc_post ); ?>" class="hplc-form">
			<input type="hidden" name="action" value="hplc_save">
			<input type="hidden" name="tab" value="display">
			<?php wp_nonce_field( 'hplc_save' ); ?>

			<div class="hplc-card hplc-look" data-hplc-look data-left="<?php esc_attr_e( 'Left', 'hupuna-live-chat' ); ?>" data-right="<?php esc_attr_e( 'Right', 'hupuna-live-chat' ); ?>" data-tip="<?php /* translators: 1: screen side, 2: px from the side, 3: px from the bottom. */ esc_attr_e( '%1$s: %2$s px from the side, %3$s px from the bottom', 'hupuna-live-chat' ); ?>" data-tip-size="<?php /* translators: %s: button diameter in px. */ esc_attr_e( 'Chat button: %s px', 'hupuna-live-chat' ); ?>" data-tip-round="<?php /* translators: %s: corner radius in px. */ esc_attr_e( 'Corner rounding: %s px', 'hupuna-live-chat' ); ?>" data-auto="<?php /* translators: %s: colour code in use. */ esc_attr_e( 'Automatic: %s', 'hupuna-live-chat' ); ?>">
				<div class="hplc-look__head">
					<h2><?php esc_html_e( 'Chat button look', 'hupuna-live-chat' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Drag the round button on the screen to any spot, drag the corner of the chat window to resize it. Colours left empty, the greeting and the replies come from Hupuna Care.', 'hupuna-live-chat' ); ?></p>
				</div>

				<div class="hplc-look__grid">
					<div class="hplc-look__controls">

						<div class="hplc-field">
							<span class="hplc-field__label" id="hplc-avatar-label"><?php esc_html_e( 'Avatar or logo', 'hupuna-live-chat' ); ?></span>
							<div class="hplc-avatar" data-hplc-avatar data-title="<?php esc_attr_e( 'Choose an avatar or logo', 'hupuna-live-chat' ); ?>" data-button="<?php esc_attr_e( 'Use this image', 'hupuna-live-chat' ); ?>" data-change="<?php esc_attr_e( 'Change image', 'hupuna-live-chat' ); ?>" data-choose="<?php esc_attr_e( 'Choose image', 'hupuna-live-chat' ); ?>">
								<span class="hplc-avatar__img" data-hplc-avatar-img aria-hidden="true">
									<?php if ( '' !== $hplc_avatar ) : ?>
										<img src="<?php echo esc_url( $hplc_avatar ); ?>" alt="">
									<?php else : ?>
										<span class="dashicons dashicons-format-image"></span>
									<?php endif; ?>
								</span>
								<div class="hplc-avatar__body">
									<div class="hplc-avatar__actions">
										<button type="button" class="button" data-hplc-pick aria-describedby="hplc-avatar-label"><?php echo '' !== $hplc_avatar ? esc_html__( 'Change image', 'hupuna-live-chat' ) : esc_html__( 'Choose image', 'hupuna-live-chat' ); ?></button>
										<button type="button" class="button-link hplc-link-danger" data-hplc-clear <?php echo '' === $hplc_avatar ? 'hidden' : ''; ?>><?php esc_html_e( 'Remove', 'hupuna-live-chat' ); ?></button>
									</div>
									<p class="description"><?php esc_html_e( 'Shown at the top of the chat window and next to assistant replies. Square image, at least 128 px. Leave empty to use the image set in Hupuna Care.', 'hupuna-live-chat' ); ?></p>
								</div>
								<input type="hidden" name="hplc[avatar_id]" value="<?php echo esc_attr( (string) (int) $s['avatar_id'] ); ?>" data-hplc-avatar-id>
							</div>
						</div>

						<?php $hplc_staff_avatar = Embed::avatar_url( (int) $s['staff_avatar_id'] ); ?>
						<div class="hplc-field">
							<span class="hplc-field__label" id="hplc-staff-avatar-label"><?php esc_html_e( 'Staff photo', 'hupuna-live-chat' ); ?></span>
							<div class="hplc-avatar hplc-avatar--staff" data-hplc-staff data-title="<?php esc_attr_e( 'Choose a photo for staff replies', 'hupuna-live-chat' ); ?>" data-button="<?php esc_attr_e( 'Use this image', 'hupuna-live-chat' ); ?>" data-change="<?php esc_attr_e( 'Change image', 'hupuna-live-chat' ); ?>" data-choose="<?php esc_attr_e( 'Choose image', 'hupuna-live-chat' ); ?>">
								<span class="hplc-avatar__img" data-hplc-staff-img aria-hidden="true">
									<?php if ( '' !== $hplc_staff_avatar ) : ?>
										<img src="<?php echo esc_url( $hplc_staff_avatar ); ?>" alt="">
									<?php else : ?>
										<span class="dashicons dashicons-businessperson"></span>
									<?php endif; ?>
								</span>
								<div class="hplc-avatar__body">
									<div class="hplc-avatar__actions">
										<button type="button" class="button" data-hplc-staff-pick aria-describedby="hplc-staff-avatar-label"><?php echo '' !== $hplc_staff_avatar ? esc_html__( 'Change image', 'hupuna-live-chat' ) : esc_html__( 'Choose image', 'hupuna-live-chat' ); ?></button>
										<button type="button" class="button-link hplc-link-danger" data-hplc-staff-clear <?php echo '' === $hplc_staff_avatar ? 'hidden' : ''; ?>><?php esc_html_e( 'Remove', 'hupuna-live-chat' ); ?></button>
									</div>
									<p class="description"><?php esc_html_e( 'The default photo for every staff member: shown next to staff replies, in the chat header while a staff member is helping, and when one joins the chat. Use a team photo or a support-person portrait, square, at least 128 px. Leave empty to show the initial of the name visitors see on a grey circle.', 'hupuna-live-chat' ); ?></p>
								</div>
								<input type="hidden" name="hplc[staff_avatar_id]" value="<?php echo esc_attr( (string) (int) $s['staff_avatar_id'] ); ?>" data-hplc-staff-id>
							</div>
						</div>

						<div class="hplc-field">
							<span class="hplc-field__label" id="hplc-staff-name-label"><?php esc_html_e( 'Staff name shown to visitors', 'hupuna-live-chat' ); ?></span>
							<label><input type="checkbox" name="hplc[staff_name_alias]" value="1" <?php checked( ! empty( $s['staff_name_alias'] ) ); ?> data-hplc-alias> <?php esc_html_e( 'Use one shared name for every staff member', 'hupuna-live-chat' ); ?></label>
							<input type="text" id="hplc-staff-name" name="hplc[staff_name]" class="regular-text" maxlength="<?php echo esc_attr( (string) Options::STAFF_NAME_MAX ); ?>" value="<?php echo esc_attr( (string) $s['staff_name'] ); ?>" placeholder="<?php esc_attr_e( 'Consultant', 'hupuna-live-chat' ); ?>" aria-labelledby="hplc-staff-name-label" data-hplc-alias-name<?php echo empty( $s['staff_name_alias'] ) ? ' disabled' : ''; ?>>
							<p class="description"><?php esc_html_e( 'On: visitors see this name (for example "Hupuna consultant") instead of each staff member\'s own name, in messages, the chat header and "joined the chat". Leave the box empty to use "Consultant". Off: visitors see the first name of the staff member replying, as set in Hupuna Care.', 'hupuna-live-chat' ); ?></p>
						</div>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'The round chat button shows', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-seg">
								<label><input type="radio" name="hplc[launcher_icon]" value="chat" <?php checked( $s['launcher_icon'], 'chat' ); ?>><span><span class="dashicons dashicons-format-chat" aria-hidden="true"></span><?php esc_html_e( 'Chat icon', 'hupuna-live-chat' ); ?></span></label>
								<label><input type="radio" name="hplc[launcher_icon]" value="avatar" <?php checked( $s['launcher_icon'], 'avatar' ); ?>><span><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?php esc_html_e( 'Avatar or logo', 'hupuna-live-chat' ); ?></span></label>
							</div>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Chat button size', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-offsets">
								<?php
								$hplc_btn_sizes = array(
									'launcher_size'        => $hplc_offset_set['desktop'],
									'launcher_size_mobile' => $hplc_offset_set['mobile'],
								);
								?>
								<?php foreach ( $hplc_btn_sizes as $hplc_size_key => $hplc_o ) : ?>
									<div class="hplc-offset-group">
										<p class="hplc-offset-group__title"><span class="dashicons <?php echo esc_attr( $hplc_o['icon'] ); ?>" aria-hidden="true"></span><?php echo esc_html( $hplc_o['title'] ); ?></p>
										<label class="hplc-num">
											<span class="hplc-num__label"><?php esc_html_e( 'Diameter', 'hupuna-live-chat' ); ?></span>
											<span class="hplc-num__box"><input type="number" name="hplc[<?php echo esc_attr( $hplc_size_key ); ?>]" min="<?php echo esc_attr( (string) Options::LAUNCHER_SIZE_MIN ); ?>" max="<?php echo esc_attr( (string) Options::LAUNCHER_SIZE_MAX ); ?>" step="2" inputmode="numeric" value="<?php echo esc_attr( (string) $s[ $hplc_size_key ] ); ?>" data-hplc-field="<?php echo esc_attr( $hplc_size_key ); ?>"><span class="hplc-num__unit">px</span></span>
										</label>
									</div>
								<?php endforeach; ?>
							</div>
							<p class="description">
								<?php
								printf(
									/* translators: 1: smallest size in px, 2: largest size in px. */
									esc_html__( 'From %1$d to %2$d px, 56 px by default. Use a bigger button on busy themes, a smaller one when it covers other buttons on phones.', 'hupuna-live-chat' ),
									(int) Options::LAUNCHER_SIZE_MIN,
									(int) Options::LAUNCHER_SIZE_MAX
								);
								?>
							</p>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Button effect', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-seg">
								<?php
								$hplc_effects = array(
									'both'  => __( 'Glow and shake', 'hupuna-live-chat' ),
									'glow'  => __( 'Glow', 'hupuna-live-chat' ),
									'shake' => __( 'Shake', 'hupuna-live-chat' ),
									'none'  => __( 'None', 'hupuna-live-chat' ),
								);
								?>
								<?php foreach ( $hplc_effects as $hplc_fx => $hplc_fx_label ) : ?>
									<label><input type="radio" name="hplc[launcher_effect]" value="<?php echo esc_attr( $hplc_fx ); ?>" <?php checked( $s['launcher_effect'], $hplc_fx ); ?>><span><?php echo esc_html( $hplc_fx_label ); ?></span></label>
								<?php endforeach; ?>
							</div>
							<p class="description"><?php esc_html_e( 'Glow: rings in your brand colour spread out from the button. Shake: the button rings like a phone every few seconds. Stops while the chat is open; visitors who turned off animations on their device see a still button.', 'hupuna-live-chat' ); ?></p>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Colours', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-colors">
								<?php
								$hplc_color( 'primary_color', __( 'Main colour', 'hupuna-live-chat' ), __( 'Chat header, visitor messages and buttons. Empty: the colour set in Hupuna Care.', 'hupuna-live-chat' ) );
								$hplc_color( 'launcher_color', __( 'Chat button colour', 'hupuna-live-chat' ), __( 'Empty: the main colour.', 'hupuna-live-chat' ) );
								$hplc_color( 'glow_color', __( 'Glow colour', 'hupuna-live-chat' ), __( 'Empty: the chat button colour.', 'hupuna-live-chat' ) );
								?>
							</div>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Button shape and border', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-seg">
								<label><input type="radio" name="hplc[launcher_shape]" value="circle" <?php checked( $s['launcher_shape'], 'circle' ); ?>><span><?php esc_html_e( 'Circle', 'hupuna-live-chat' ); ?></span></label>
								<label><input type="radio" name="hplc[launcher_shape]" value="rounded" <?php checked( $s['launcher_shape'], 'rounded' ); ?>><span><?php esc_html_e( 'Rounded square', 'hupuna-live-chat' ); ?></span></label>
							</div>
							<div class="hplc-offsets hplc-offsets--top">
								<div class="hplc-offset-group">
									<?php $hplc_num( 'launcher_border', __( 'Border width', 'hupuna-live-chat' ), 'px' ); ?>
								</div>
								<div class="hplc-offset-group">
									<?php $hplc_color( 'launcher_border_color', __( 'Border colour', 'hupuna-live-chat' ), '' ); ?>
								</div>
							</div>
							<p class="description"><?php esc_html_e( 'A white border of 2 to 3 px keeps the button visible on dark or busy pictures. 0 = no border.', 'hupuna-live-chat' ); ?></p>
						</fieldset>

						<details class="hplc-field hplc-more"<?php echo ( abs( (float) $s['glow_speed'] - 2.4 ) > 0.001 || 175 !== (int) $s['glow_size'] || 50 !== (int) $s['glow_opacity'] || abs( (float) $s['shake_every'] - 3.5 ) > 0.001 || 14 !== (int) $s['shake_angle'] ) ? ' open' : ''; ?>>
							<summary class="hplc-field__label"><?php esc_html_e( 'Fine-tune the effect', 'hupuna-live-chat' ); ?></summary>
							<div class="hplc-offsets">
								<div class="hplc-offset-group">
									<p class="hplc-offset-group__title"><?php esc_html_e( 'Glow', 'hupuna-live-chat' ); ?></p>
									<?php
									$hplc_num( 'glow_speed', __( 'One ring every', 'hupuna-live-chat' ), __( 'sec', 'hupuna-live-chat' ), '0.1' );
									$hplc_num( 'glow_size', __( 'Spreads to', 'hupuna-live-chat' ), '%' );
									$hplc_num( 'glow_opacity', __( 'Brightness', 'hupuna-live-chat' ), '%' );
									?>
								</div>
								<div class="hplc-offset-group">
									<p class="hplc-offset-group__title"><?php esc_html_e( 'Shake', 'hupuna-live-chat' ); ?></p>
									<?php
									$hplc_num( 'shake_every', __( 'Once every', 'hupuna-live-chat' ), __( 'sec', 'hupuna-live-chat' ), '0.1' );
									$hplc_num( 'shake_angle', __( 'Tilt', 'hupuna-live-chat' ), __( 'degrees', 'hupuna-live-chat' ) );
									?>
								</div>
							</div>
							<p class="description"><?php esc_html_e( 'Faster rings and a wider spread draw more attention; slow, soft settings suit calm designs. Default: a ring every 2.4 sec to 175 %, 50 % bright; a 14 degree shake every 3.5 sec.', 'hupuna-live-chat' ); ?></p>
						</details>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Screen side', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-seg">
								<?php foreach ( $hplc_positions as $hplc_pos => $hplc_pos_label ) : ?>
									<label><input type="radio" name="hplc[position]" value="<?php echo esc_attr( $hplc_pos ); ?>" <?php checked( $s['position'], $hplc_pos ); ?>><span><?php echo esc_html( $hplc_pos_label ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Distance from the screen edges', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-offsets">
								<?php foreach ( $hplc_offset_set as $hplc_dev => $hplc_o ) : ?>
									<div class="hplc-offset-group">
										<p class="hplc-offset-group__title"><span class="dashicons <?php echo esc_attr( $hplc_o['icon'] ); ?>" aria-hidden="true"></span><?php echo esc_html( $hplc_o['title'] ); ?></p>
										<label class="hplc-num">
											<span class="hplc-num__label"><?php esc_html_e( 'From the side', 'hupuna-live-chat' ); ?></span>
											<span class="hplc-num__box"><input type="number" name="hplc[<?php echo esc_attr( $hplc_o['x'] ); ?>]" min="0" max="<?php echo esc_attr( (string) Options::OFFSET_MAX ); ?>" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s[ $hplc_o['x'] ] ); ?>" data-hplc-field="<?php echo esc_attr( $hplc_o['x'] ); ?>"><span class="hplc-num__unit">px</span></span>
										</label>
										<label class="hplc-num">
											<span class="hplc-num__label"><?php esc_html_e( 'From the bottom', 'hupuna-live-chat' ); ?></span>
											<span class="hplc-num__box"><input type="number" name="hplc[<?php echo esc_attr( $hplc_o['y'] ); ?>]" min="0" max="<?php echo esc_attr( (string) Options::OFFSET_Y_MAX ); ?>" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s[ $hplc_o['y'] ] ); ?>" data-hplc-field="<?php echo esc_attr( $hplc_o['y'] ); ?>"><span class="hplc-num__unit">px</span></span>
										</label>
									</div>
								<?php endforeach; ?>
							</div>
							<p class="description"><?php esc_html_e( 'Raise the bubble when it covers a back-to-top, call or cart button of your theme. On phones, a bottom bar usually needs 70 to 90 px.', 'hupuna-live-chat' ); ?></p>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Chat window size on computers', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-offsets">
								<div class="hplc-offset-group hplc-offset-group--plain">
									<label class="hplc-num">
										<span class="hplc-num__label"><?php esc_html_e( 'Width', 'hupuna-live-chat' ); ?></span>
										<span class="hplc-num__box"><input type="number" name="hplc[panel_width]" min="<?php echo esc_attr( (string) Options::PANEL_W_MIN ); ?>" max="<?php echo esc_attr( (string) Options::PANEL_W_MAX ); ?>" step="10" inputmode="numeric" value="<?php echo esc_attr( (string) $s['panel_width'] ); ?>" data-hplc-field="panel_width"><span class="hplc-num__unit">px</span></span>
									</label>
									<label class="hplc-num">
										<span class="hplc-num__label"><?php esc_html_e( 'Height', 'hupuna-live-chat' ); ?></span>
										<span class="hplc-num__box"><input type="number" name="hplc[panel_height]" min="<?php echo esc_attr( (string) Options::PANEL_H_MIN ); ?>" max="<?php echo esc_attr( (string) Options::PANEL_H_MAX ); ?>" step="10" inputmode="numeric" value="<?php echo esc_attr( (string) $s['panel_height'] ); ?>" data-hplc-field="panel_height"><span class="hplc-num__unit">px</span></span>
									</label>
								</div>
							</div>
							<p class="description"><?php esc_html_e( 'When opened, the chat window appears on the button\'s side, covers it and reaches down to the bottom of the screen; on short screens it shrinks to fit. Phones always use the full screen.', 'hupuna-live-chat' ); ?></p>
						</fieldset>

						<fieldset class="hplc-field">
							<legend class="hplc-field__label"><?php esc_html_e( 'Chat window style', 'hupuna-live-chat' ); ?></legend>
							<div class="hplc-offsets">
								<div class="hplc-offset-group">
									<?php
									$hplc_num( 'panel_radius', __( 'Corner rounding', 'hupuna-live-chat' ), 'px' );
									$hplc_num( 'font_scale', __( 'Text size', 'hupuna-live-chat' ), '%' );
									?>
								</div>
							</div>
							<p class="description"><?php esc_html_e( 'Corner rounding: 0 for square corners, 20 px by default. Text size: 100 % by default; raise it for older visitors. Phones never go below 16 px in the typing box, so they do not zoom in.', 'hupuna-live-chat' ); ?></p>
						</fieldset>
					</div>

					<div class="hplc-look__stage" data-hplc-preview<?php echo $hplc_connected ? ' data-api-base="' . esc_attr( $s['api_base'] ) . '" data-site-key="' . esc_attr( $s['site_key'] ) . '"' : ''; ?>>
						<div class="hplc-stage__bar">
							<div class="hplc-seg hplc-seg--sm" role="radiogroup" aria-label="<?php esc_attr_e( 'Preview device', 'hupuna-live-chat' ); ?>">
								<label><input type="radio" name="hplc_pv_device" value="desktop" checked data-hplc-device><span><span class="dashicons dashicons-desktop" aria-hidden="true"></span><?php esc_html_e( 'Computer', 'hupuna-live-chat' ); ?></span></label>
								<label><input type="radio" name="hplc_pv_device" value="mobile" data-hplc-device><span><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><?php esc_html_e( 'Phone', 'hupuna-live-chat' ); ?></span></label>
							</div>
							<div class="hplc-seg hplc-seg--sm" role="radiogroup" aria-label="<?php esc_attr_e( 'Preview zoom', 'hupuna-live-chat' ); ?>">
								<label><input type="radio" name="hplc_pv_zoom" value="fit" checked data-hplc-zoom><span><?php esc_html_e( 'Whole screen', 'hupuna-live-chat' ); ?></span></label>
								<label><input type="radio" name="hplc_pv_zoom" value="real" data-hplc-zoom><span><?php esc_html_e( 'Real size', 'hupuna-live-chat' ); ?></span></label>
							</div>
							<label class="hplc-toggle"><input type="checkbox" data-hplc-open> <?php esc_html_e( 'Show the open chat window', 'hupuna-live-chat' ); ?></label>
						</div>
						<div class="hplc-screen-wrap">
							<div class="hplc-pv" data-hplc-screen>
								<span class="hplc-pv__top"><i></i><i></i><i></i></span>
								<span class="hplc-pv__page" aria-hidden="true"><b></b><i></i><i></i><i></i><i></i><i></i></span>
								<div class="hplc-pv__panel" data-hplc-panel hidden>
									<span class="hplc-pv__head"><span class="hplc-pv__ava" data-hplc-pv-ava>
									<?php
									if ( '' !== $hplc_avatar ) :
										?>
										<img src="<?php echo esc_url( $hplc_avatar ); ?>" alt=""><?php endif; ?></span><span class="hplc-pv__lines"><i></i><i></i></span></span>
									<span class="hplc-pv__msgs" aria-hidden="true"><i></i><i class="me"></i><i></i></span>
									<span class="hplc-pv__input" aria-hidden="true"></span>
									<button type="button" class="hplc-pv__grip" data-hplc-grip aria-label="<?php esc_attr_e( 'Resize the chat window', 'hupuna-live-chat' ); ?>"></button>
									<button type="button" class="hplc-pv__handle hplc-pv__round" data-hplc-round aria-label="<?php esc_attr_e( 'Round the window corners: drag, or use the arrow keys', 'hupuna-live-chat' ); ?>"></button>
								</div>
								<span class="hplc-pv__teaser" data-hplc-pv-teaser hidden></span>
								<button type="button" class="hplc-pv__btn" data-hplc-btn aria-label="<?php esc_attr_e( 'Chat button: drag to move, or use the arrow keys', 'hupuna-live-chat' ); ?>"><?php echo $hplc_chat_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></button>
								<button type="button" class="hplc-pv__handle hplc-pv__size" data-hplc-size aria-label="<?php esc_attr_e( 'Resize the chat button: drag, or use the arrow keys', 'hupuna-live-chat' ); ?>"></button>
							</div>
						</div>
						<p class="hplc-pv__tip" data-hplc-tip aria-live="polite"></p>
						<div class="hplc-quick" data-hplc-quick-bar>
							<p class="hplc-quick__title"><?php esc_html_e( 'Quick adjust', 'hupuna-live-chat' ); ?></p>
							<?php
							$hplc_quick = array(
								'@size'           => array( __( 'Button size', 'hupuna-live-chat' ), 'px' ),
								'launcher_border' => array( __( 'Button border', 'hupuna-live-chat' ), 'px' ),
								'glow_size'       => array( __( 'Glow spread', 'hupuna-live-chat' ), '%' ),
								'panel_radius'    => array( __( 'Window corners', 'hupuna-live-chat' ), 'px' ),
								'panel_width'     => array( __( 'Window width', 'hupuna-live-chat' ), 'px' ),
								'panel_height'    => array( __( 'Window height', 'hupuna-live-chat' ), 'px' ),
							);
							?>
							<?php foreach ( $hplc_quick as $hplc_q_key => $hplc_q ) : ?>
								<label class="hplc-quick__row">
									<span class="hplc-quick__label"><?php echo esc_html( $hplc_q[0] ); ?></span>
									<input type="range" data-hplc-quick="<?php echo esc_attr( $hplc_q_key ); ?>">
									<output class="hplc-quick__val" data-hplc-quick-out data-unit="<?php echo esc_attr( $hplc_q[1] ); ?>"></output>
								</label>
							<?php endforeach; ?>
						</div>
						<p class="description hplc-stage__note"><?php esc_html_e( 'Drag the button to move it and the dot on its corner to resize it. With the window open, drag its outer corner to resize it and the dot inside the other corner to round the corners. "Real size" shows everything at 100 %, as visitors see it. Empty colours follow Hupuna Care.', 'hupuna-live-chat' ); ?></p>
					</div>
				</div>
			</div>

			<div class="hplc-cols">
			<div class="hplc-card">
				<h2><?php esc_html_e( 'Opening the chat and invitation', 'hupuna-live-chat' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="hplc-auto-open"><?php esc_html_e( 'Open the chat by itself', 'hupuna-live-chat' ); ?></label></th>
						<td>
							<div class="hplc-inline">
								<select id="hplc-auto-open" name="hplc[auto_open]">
									<option value="off" <?php selected( $s['auto_open'], 'off' ); ?>><?php esc_html_e( 'No, stay closed until clicked', 'hupuna-live-chat' ); ?></option>
									<option value="desktop" <?php selected( $s['auto_open'], 'desktop' ); ?>><?php esc_html_e( 'On computers', 'hupuna-live-chat' ); ?></option>
									<option value="mobile" <?php selected( $s['auto_open'], 'mobile' ); ?>><?php esc_html_e( 'On phones', 'hupuna-live-chat' ); ?></option>
									<option value="all" <?php selected( $s['auto_open'], 'all' ); ?>><?php esc_html_e( 'On computers and phones', 'hupuna-live-chat' ); ?></option>
								</select>
								<label class="hplc-inline__after" for="hplc-auto-open-delay"><?php esc_html_e( 'after', 'hupuna-live-chat' ); ?></label>
								<span class="hplc-num__box hplc-num__box--inline"><input type="number" id="hplc-auto-open-delay" name="hplc[auto_open_delay]" min="0" max="120" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s['auto_open_delay'] ); ?>"><span class="hplc-num__unit"><?php esc_html_e( 'sec', 'hupuna-live-chat' ); ?></span></span>
							</div>
							<div class="hplc-inline hplc-inline--gap">
								<label for="hplc-auto-open-quiet"><?php esc_html_e( 'A visitor who closed it: open again after', 'hupuna-live-chat' ); ?></label>
								<span class="hplc-num__box hplc-num__box--inline"><input type="number" id="hplc-auto-open-quiet" name="hplc[auto_open_quiet]" min="0" max="720" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s['auto_open_quiet'] ); ?>"><span class="hplc-num__unit"><?php esc_html_e( 'hours', 'hupuna-live-chat' ); ?></span></span>
							</div>
							<p class="description"><?php esc_html_e( 'The chat window opens on its own on every page load (also after a refresh), counted from when the chat button appears. Closing it only closes it on that page. To leave visitors who closed it alone for a while, enter the hours (24 = one day). On phones the window covers the whole screen, so opening it there by itself can annoy visitors.', 'hupuna-live-chat' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hplc-teaser"><?php esc_html_e( 'Invitation bubble', 'hupuna-live-chat' ); ?></label></th>
						<td>
							<input type="text" id="hplc-teaser" name="hplc[teaser]" class="large-text" maxlength="<?php echo esc_attr( (string) Options::TEASER_MAX ); ?>" value="<?php echo esc_attr( (string) $s['teaser'] ); ?>" placeholder="<?php esc_attr_e( 'Need a quote? Chat with us now.', 'hupuna-live-chat' ); ?>" data-hplc-teaser>
							<div class="hplc-inline hplc-inline--gap">
								<label for="hplc-teaser-delay"><?php esc_html_e( 'Show after', 'hupuna-live-chat' ); ?></label>
								<span class="hplc-num__box hplc-num__box--inline"><input type="number" id="hplc-teaser-delay" name="hplc[teaser_delay]" min="0" max="120" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s['teaser_delay'] ); ?>"><span class="hplc-num__unit"><?php esc_html_e( 'sec', 'hupuna-live-chat' ); ?></span></span>
							</div>
							<p class="description">
								<?php
								printf(
									/* translators: %d: maximum number of characters. */
									esc_html__( 'A short message next to the chat button, up to %d characters. Clicking it opens the chat; the visitor can close it, and it stays hidden until they come back in a new browser tab. Empty: no bubble.', 'hupuna-live-chat' ),
									(int) Options::TEASER_MAX
								);
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Chat button', 'hupuna-live-chat' ); ?></th>
						<td>
							<label><input type="checkbox" name="hplc[hide_launcher]" value="1" <?php checked( $s['hide_launcher'] ); ?>> <?php esc_html_e( 'Hide the round chat button', 'hupuna-live-chat' ); ?></label>
							<p class="description"><?php esc_html_e( 'Only for themes with their own chat button or menu item: visitors then open the chat with the shortcode, the #hupuna-chat link below, or by itself as set above. The invitation bubble is hidden too.', 'hupuna-live-chat' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hplc-z-index"><?php esc_html_e( 'Layer order', 'hupuna-live-chat' ); ?></label></th>
						<td>
							<span class="hplc-num__box hplc-num__box--inline"><input type="number" id="hplc-z-index" name="hplc[z_index]" min="0" max="<?php echo esc_attr( (string) Options::LOOK_LIMITS['z_index'][1] ); ?>" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s['z_index'] ); ?>"></span>
							<p class="description"><?php esc_html_e( '0 = automatic, above almost everything. Enter a number (at least 1000) only when a theme popup or cookie bar must appear above the chat: a number lower than that popup\'s z-index.', 'hupuna-live-chat' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<div class="hplc-card" id="hplc-where" data-hplc-where>
				<div class="hplc-card__head">
					<div>
						<h2><?php esc_html_e( 'Where the chat appears', 'hupuna-live-chat' ); ?></h2>
						<p class="description"><?php esc_html_e( 'By default the chat is on every page of the website, on computers and phones.', 'hupuna-live-chat' ); ?></p>
					</div>
					<button type="button" class="button" data-hplc-show-all><?php esc_html_e( 'Show on every page', 'hupuna-live-chat' ); ?></button>
				</div>
				<p class="hplc-where__note" data-hplc-show-all-note hidden><?php esc_html_e( 'Every page and every device selected. Click "Save changes" to apply.', 'hupuna-live-chat' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Show the chat', 'hupuna-live-chat' ); ?></th>
						<td>
							<label><input type="checkbox" name="hplc[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Show the chat bubble on the website', 'hupuna-live-chat' ); ?></label><br>
							<label><input type="checkbox" name="hplc[hide_for_admins]" value="1" <?php checked( $s['hide_for_admins'] ); ?>> <?php esc_html_e( 'Hide it while I am logged in as an administrator (I will not see the chat myself)', 'hupuna-live-chat' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hplc-device"><?php esc_html_e( 'Devices', 'hupuna-live-chat' ); ?></label></th>
						<td>
							<select id="hplc-device" name="hplc[device]">
								<option value="all" <?php selected( $s['device'], 'all' ); ?>><?php esc_html_e( 'Computers and phones', 'hupuna-live-chat' ); ?></option>
								<option value="desktop" <?php selected( $s['device'], 'desktop' ); ?>><?php esc_html_e( 'Computers only', 'hupuna-live-chat' ); ?></option>
								<option value="mobile" <?php selected( $s['device'], 'mobile' ); ?>><?php esc_html_e( 'Phones only', 'hupuna-live-chat' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hplc-delay"><?php esc_html_e( 'Delay', 'hupuna-live-chat' ); ?></label></th>
						<td>
							<span class="hplc-num__box hplc-num__box--inline"><input type="number" id="hplc-delay" name="hplc[delay]" min="0" max="120" step="1" inputmode="numeric" value="<?php echo esc_attr( (string) $s['delay'] ); ?>"><span class="hplc-num__unit"><?php esc_html_e( 'sec', 'hupuna-live-chat' ); ?></span></span>
							<p class="description"><?php esc_html_e( 'Wait before the bubble appears (0 = at once).', 'hupuna-live-chat' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Hide on', 'hupuna-live-chat' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Hide on', 'hupuna-live-chat' ); ?></legend>
								<?php foreach ( $hplc_types as $hplc_type => $hplc_label ) : ?>
									<label class="hplc-check"><input type="checkbox" name="hplc[hide_on][]" value="<?php echo esc_attr( $hplc_type ); ?>" <?php checked( in_array( $hplc_type, (array) $s['hide_on'], true ) ); ?>> <?php echo esc_html( $hplc_label ); ?></label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hplc-exclude"><?php esc_html_e( 'Hide on these addresses', 'hupuna-live-chat' ); ?></label></th>
						<td>
							<textarea id="hplc-exclude" name="hplc[exclude_urls]" rows="5" class="large-text code" placeholder="/checkout*&#10;/landing/black-friday"><?php echo esc_textarea( $s['exclude_urls'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One address per line. * matches anything, for example /blog/* or *?preview=true. Up to 50 lines.', 'hupuna-live-chat' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Product context', 'hupuna-live-chat' ); ?></th>
						<td>
							<label><input type="checkbox" name="hplc[product_context]" value="1" <?php checked( $s['product_context'] ); ?>> <?php esc_html_e( 'On WooCommerce product pages, tell the assistant which product the visitor is looking at (name, price, link)', 'hupuna-live-chat' ); ?></label>
						</td>
					</tr>
				</table>
			</div>
			</div>

			<div class="hplc-savebar"><?php submit_button( __( 'Save changes', 'hupuna-live-chat' ), 'primary', 'submit', false ); ?></div>

			<div class="hplc-card">
				<h2><?php esc_html_e( 'Open the chat from your own button or menu', 'hupuna-live-chat' ); ?></h2>
				<p><?php esc_html_e( 'Shortcode:', 'hupuna-live-chat' ); ?> <code>[hupuna_chat_button text="Chat with us"]</code></p>
				<p><?php esc_html_e( 'Menu or link: point it to', 'hupuna-live-chat' ); ?> <code>#hupuna-chat</code> <?php esc_html_e( 'or give any element the CSS class', 'hupuna-live-chat' ); ?> <code>hupuna-chat-open</code>.</p>
			</div>
		</form>

	<?php elseif ( 'content' === $tab ) : ?>

		<?php
		$hplc_avatar  = Embed::avatar_url( (int) $s['avatar_id'] );
		$hplc_sync    = is_array( $c['sync'] ) ? $c['sync'] : array();
		$hplc_signed  = isset( $conn['mode'] ) && 'code' === $conn['mode'];
		$hplc_used    = Content::knowledge_chars( $c );
		$hplc_replies = '' === $c['quick_replies'] ? array() : explode( "\n", $c['quick_replies'] );
		$hplc_texts   = array(
			'title'          => array( __( 'Title', 'hupuna-live-chat' ), Content::TITLE_MAX, __( 'Shown at the top of the chat window, for example: Carton boxes Ha Noi', 'hupuna-live-chat' ) ),
			'subtitle'       => array( __( 'Subtitle', 'hupuna-live-chat' ), Content::SUBTITLE_MAX, __( 'Small line under the title, for example: Usually replies within 5 minutes', 'hupuna-live-chat' ) ),
			'launcher_label' => array( __( 'Chat button label', 'hupuna-live-chat' ), Content::LAUNCHER_MAX, __( 'Read by screen readers and shown as the button tooltip', 'hupuna-live-chat' ) ),
		);
		?>
		<p class="description hplc-intro"><?php esc_html_e( 'Every website can have its own texts and its own knowledge for the assistant. Leave a field empty to use the setting in Hupuna Care.', 'hupuna-live-chat' ); ?></p>

		<?php if ( ! $hplc_signed ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'This website was connected with a pasted site key, which cannot sign changes. You can write the texts here, but they reach Hupuna Care only after you connect with a connect code (Connection tab).', 'hupuna-live-chat' ); ?></p></div>
		<?php elseif ( ! empty( $hplc_sync ) && empty( $hplc_sync['ok'] ) ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( Api_Client::message_for( (string) $hplc_sync['code'] ) ); ?> <?php esc_html_e( 'The plugin sends it again automatically.', 'hupuna-live-chat' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( $hplc_post ); ?>" class="hplc-form" enctype="multipart/form-data">
			<input type="hidden" name="action" value="hplc_save_content">
			<?php wp_nonce_field( 'hplc_save_content' ); ?>

			<div class="hplc-card hplc-look">
				<h2><?php esc_html_e( 'Texts in the chat window', 'hupuna-live-chat' ); ?></h2>
				<div class="hplc-look__grid">
					<div class="hplc-look__form">
						<?php foreach ( $hplc_texts as $hplc_key => $hplc_t ) : ?>
							<p class="hplc-tf">
								<label for="hplc-<?php echo esc_attr( $hplc_key ); ?>"><?php echo esc_html( $hplc_t[0] ); ?></label>
								<input type="text" id="hplc-<?php echo esc_attr( $hplc_key ); ?>" name="hplc[<?php echo esc_attr( $hplc_key ); ?>]" class="regular-text" maxlength="<?php echo esc_attr( (string) $hplc_t[1] ); ?>" value="<?php echo esc_attr( $c[ $hplc_key ] ); ?>" data-hplc-bind="<?php echo esc_attr( $hplc_key ); ?>" data-hplc-count>
								<span class="description"><?php echo esc_html( $hplc_t[2] ); ?></span>
							</p>
						<?php endforeach; ?>
						<p class="hplc-tf">
							<label for="hplc-greeting"><?php esc_html_e( 'Greeting', 'hupuna-live-chat' ); ?></label>
							<textarea id="hplc-greeting" name="hplc[greeting]" rows="3" class="large-text" maxlength="<?php echo esc_attr( (string) Content::GREETING_MAX ); ?>" data-hplc-bind="greeting" data-hplc-count><?php echo esc_textarea( $c['greeting'] ); ?></textarea>
							<span class="description"><?php esc_html_e( 'The first message the visitor sees. It is also saved in the conversation, so your staff see the same words.', 'hupuna-live-chat' ); ?></span>
						</p>
						<p class="hplc-tf">
							<label for="hplc-quick"><?php esc_html_e( 'Suggestion buttons', 'hupuna-live-chat' ); ?></label>
							<textarea id="hplc-quick" name="hplc[quick_replies]" rows="4" class="large-text" placeholder="<?php esc_attr_e( "Price list\nBox sizes\nTalk to staff", 'hupuna-live-chat' ); ?>" data-hplc-bind="quick_replies"><?php echo esc_textarea( $c['quick_replies'] ); ?></textarea>
							<span class="description"><?php esc_html_e( 'One button per line, up to 6 buttons of 60 characters. A tap sends the text as the visitor\'s message.', 'hupuna-live-chat' ); ?></span>
						</p>
					</div>

					<div class="hplc-look__stage" data-hplc-textpv<?php echo $hplc_connected ? ' data-api-base="' . esc_attr( $s['api_base'] ) . '" data-site-key="' . esc_attr( $s['site_key'] ) . '"' : ''; ?>>
						<div class="hplc-testchat" data-hplc-testchat data-msg-dirty="<?php esc_attr_e( 'You have unsaved changes: the assistant still uses the saved texts and knowledge. Save first to test the new ones.', 'hupuna-live-chat' ); ?>" data-msg-error="<?php esc_attr_e( 'Could not load the chat from Hupuna Care. Check the connection on the Connection tab, then try again.', 'hupuna-live-chat' ); ?>">
							<span class="hplc-testchat__icon" aria-hidden="true"><span class="dashicons dashicons-format-chat"></span></span>
							<div class="hplc-testchat__text">
								<b><?php esc_html_e( 'Test the chat here', 'hupuna-live-chat' ); ?></b>
								<?php if ( $hplc_connected ) : ?>
									<span><?php esc_html_e( 'Opens the real chat of this website on this page. The assistant answers with the saved texts and knowledge. The conversation appears in the Hupuna Care inbox, marked as a test from the settings page.', 'hupuna-live-chat' ); ?></span>
								<?php else : ?>
									<span><?php esc_html_e( 'Connect this website to Hupuna Care first (Connection tab).', 'hupuna-live-chat' ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $hplc_connected ) : ?>
								<div class="hplc-testchat__actions">
									<button type="button" class="button button-primary" data-hplc-test-open><?php esc_html_e( 'Open test chat', 'hupuna-live-chat' ); ?></button>
									<button type="button" class="button" data-hplc-test-new><?php esc_html_e( 'New conversation', 'hupuna-live-chat' ); ?></button>
								</div>
								<p class="hplc-testchat__status" data-hplc-test-status aria-live="polite" hidden></p>
							<?php endif; ?>
						</div>

						<div class="hplc-tpv" aria-label="<?php esc_attr_e( 'Preview of the chat window', 'hupuna-live-chat' ); ?>">
							<div class="hplc-tpv__head">
								<span class="hplc-tpv__ava" data-hplc-tpv-ava>
								<?php
								if ( '' !== $hplc_avatar ) :
									?>
									<img src="<?php echo esc_url( $hplc_avatar ); ?>" alt=""><?php endif; ?><i></i></span>
								<span class="hplc-tpv__names"><b data-hplc-show="title"></b><small data-hplc-show="subtitle"></small></span>
								<span class="hplc-tpv__x" aria-hidden="true">&times;</span>
							</div>
							<div class="hplc-tpv__body">
								<span class="hplc-tpv__ava hplc-tpv__ava--lg" data-hplc-tpv-ava>
								<?php
								if ( '' !== $hplc_avatar ) :
									?>
									<img src="<?php echo esc_url( $hplc_avatar ); ?>" alt=""><?php endif; ?></span>
								<b class="hplc-tpv__hero" data-hplc-show="title"></b>
								<p class="hplc-tpv__greet" data-hplc-show="greeting"></p>
							</div>
							<div class="hplc-tpv__chips" data-hplc-show="quick_replies"></div>
							<div class="hplc-tpv__input"><?php esc_html_e( 'Type a message…', 'hupuna-live-chat' ); ?></div>
						</div>
						<p class="description hplc-stage__note"><?php esc_html_e( 'Updates as you type. Empty fields show the text set in Hupuna Care.', 'hupuna-live-chat' ); ?></p>
					</div>
				</div>
			</div>

			<div class="hplc-card hplc-prechat">
				<h2><?php esc_html_e( 'Form before the chat', 'hupuna-live-chat' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Ask for the visitor\'s name and phone number before the first message, so your staff know who they are talking to and can call back. What the visitor types in "What do you need help with" is sent right away as their first message and answered at once. Visitors can change their name and phone later with "Your details" in the chat window. Every browser on every website gets its own conversation.', 'hupuna-live-chat' ); ?></p>
				<fieldset class="hplc-field">
					<legend class="hplc-field__label"><?php esc_html_e( 'On this website', 'hupuna-live-chat' ); ?></legend>
					<div class="hplc-seg">
						<label><input type="radio" name="hplc[prechat]" value="on" <?php checked( $s['prechat'], 'on' ); ?>><span><?php esc_html_e( 'Ask before chatting', 'hupuna-live-chat' ); ?></span></label>
						<label><input type="radio" name="hplc[prechat]" value="off" <?php checked( $s['prechat'], 'off' ); ?>><span><?php esc_html_e( 'Chat right away', 'hupuna-live-chat' ); ?></span></label>
						<label><input type="radio" name="hplc[prechat]" value="care" <?php checked( $s['prechat'], 'care' ); ?>><span><?php esc_html_e( 'As set in Hupuna Care', 'hupuna-live-chat' ); ?></span></label>
					</div>
				</fieldset>
				<fieldset class="hplc-field">
					<legend class="hplc-field__label"><?php esc_html_e( 'Required when asking', 'hupuna-live-chat' ); ?></legend>
					<label class="hplc-check"><input type="checkbox" name="hplc[prechat_name_required]" value="1" <?php checked( $s['prechat_name_required'] ); ?>> <?php esc_html_e( 'Name', 'hupuna-live-chat' ); ?></label>
					<label class="hplc-check"><input type="checkbox" name="hplc[prechat_phone_required]" value="1" <?php checked( $s['prechat_phone_required'] ); ?>> <?php esc_html_e( 'Phone number', 'hupuna-live-chat' ); ?></label>
				</fieldset>
				<p class="hplc-tf">
					<label for="hplc-prechat-intro"><?php esc_html_e( 'Text above the form', 'hupuna-live-chat' ); ?></label>
					<input type="text" id="hplc-prechat-intro" name="hplc[prechat_intro]" class="large-text" maxlength="<?php echo esc_attr( (string) Options::PRECHAT_INTRO_MAX ); ?>" value="<?php echo esc_attr( $s['prechat_intro'] ); ?>" placeholder="<?php esc_attr_e( 'Leave your details so we can help you faster.', 'hupuna-live-chat' ); ?>">
					<span class="description"><?php esc_html_e( 'Optional. Works right after saving, also when the website was connected with a pasted site key. Visitors who already chatted on this browser are not asked again.', 'hupuna-live-chat' ); ?></span>
				</p>
			</div>

			<div class="hplc-card">
				<h2><?php esc_html_e( 'Knowledge for the assistant on this website', 'hupuna-live-chat' ); ?></h2>
				<p class="description"><?php esc_html_e( 'What the assistant should know only on this website: what it sells, delivery area, policies, how to talk to visitors. The price list and the rules in Hupuna Care still apply; when they disagree, Hupuna Care wins.', 'hupuna-live-chat' ); ?></p>
				<p class="hplc-tf">
					<label for="hplc-ai"><?php esc_html_e( 'Context', 'hupuna-live-chat' ); ?></label>
					<textarea id="hplc-ai" name="hplc[ai_context]" rows="10" class="large-text code" maxlength="<?php echo esc_attr( (string) Content::KNOWLEDGE_MAX ); ?>" placeholder="<?php esc_attr_e( "This website only sells 3-ply and 5-ply carton boxes.\nFree delivery in Ha Noi for orders from 2,000,000 VND.\nAlways ask for the box size (L x W x H) before quoting.", 'hupuna-live-chat' ); ?>" data-hplc-knowledge><?php echo esc_textarea( $c['ai_context'] ); ?></textarea>
				</p>

				<h3 class="hplc-sub"><?php esc_html_e( 'Skill files (.md, .txt)', 'hupuna-live-chat' ); ?></h3>
				<?php if ( empty( $c['ai_docs'] ) ) : ?>
					<p class="description"><?php esc_html_e( 'No file yet. Add product notes, FAQs or a skill written in Markdown.', 'hupuna-live-chat' ); ?></p>
				<?php else : ?>
					<ul class="hplc-docs">
						<?php foreach ( $c['ai_docs'] as $hplc_doc ) : ?>
							<?php $hplc_doc_chars = function_exists( 'mb_strlen' ) ? mb_strlen( $hplc_doc['content'], 'UTF-8' ) : strlen( $hplc_doc['content'] ); ?>
							<li data-hplc-doc data-chars="<?php echo esc_attr( (string) $hplc_doc_chars ); ?>">
								<span class="dashicons dashicons-media-text" aria-hidden="true"></span>
								<span class="hplc-docs__name"><?php echo esc_html( $hplc_doc['name'] ); ?></span>
								<span class="hplc-docs__size">
									<?php
									/* translators: %s: number of characters. */
									echo esc_html( sprintf( __( '%s characters', 'hupuna-live-chat' ), number_format_i18n( $hplc_doc_chars ) ) );
									?>
								</span>
								<details class="hplc-docs__peek"><summary><?php esc_html_e( 'View', 'hupuna-live-chat' ); ?></summary><pre><?php echo esc_html( $hplc_doc['content'] ); ?></pre></details>
								<label class="hplc-docs__rm"><input type="checkbox" name="hplc[remove_docs][]" value="<?php echo esc_attr( $hplc_doc['name'] ); ?>" data-hplc-rm> <?php esc_html_e( 'Remove', 'hupuna-live-chat' ); ?></label>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p class="hplc-tf">
					<label for="hplc-docs"><?php esc_html_e( 'Add files', 'hupuna-live-chat' ); ?></label>
					<input type="file" id="hplc-docs" name="hplc_docs[]" accept=".md,.markdown,.txt,text/markdown,text/plain" multiple>
					<span class="description"><?php esc_html_e( 'Up to 5 files, 64 KB each. A file with the same name replaces the old one. Files are read once and not stored in the Media Library.', 'hupuna-live-chat' ); ?></span>
				</p>
				<p class="hplc-meter" data-hplc-meter data-max="<?php echo esc_attr( (string) Content::KNOWLEDGE_MAX ); ?>" data-label="<?php /* translators: 1: characters used, 2: limit. */ esc_attr_e( '%1$s / %2$s characters used (context + files)', 'hupuna-live-chat' ); ?>">
					<span class="hplc-meter__bar"><i style="width:<?php echo esc_attr( (string) min( 100, round( $hplc_used * 100 / Content::KNOWLEDGE_MAX ) ) ); ?>%"></i></span>
					<span class="hplc-meter__text">
						<?php
						/* translators: 1: characters used, 2: limit. */
						echo esc_html( sprintf( __( '%1$s / %2$s characters used (context + files)', 'hupuna-live-chat' ), number_format_i18n( $hplc_used ), number_format_i18n( Content::KNOWLEDGE_MAX ) ) );
						?>
					</span>
				</p>
				<?php if ( ! empty( $hplc_sync['at'] ) ) : ?>
					<p class="description">
						<?php
						echo esc_html(
							! empty( $hplc_sync['ok'] )
								/* translators: %s: time ago. */
								? sprintf( __( 'Last sent to Hupuna Care %s ago.', 'hupuna-live-chat' ), human_time_diff( (int) $hplc_sync['at'] ) )
								/* translators: %s: time ago. */
								: sprintf( __( 'Last attempt to send %s ago did not succeed.', 'hupuna-live-chat' ), human_time_diff( (int) $hplc_sync['at'] ) )
						);
						?>
					</p>
				<?php endif; ?>
			</div>

			<div class="hplc-savebar"><?php submit_button( __( 'Save and send to Hupuna Care', 'hupuna-live-chat' ), 'primary', 'submit', false ); ?></div>
		</form>

	<?php else : ?>

		<div class="hplc-card">
			<h2><?php esc_html_e( 'Updates', 'hupuna-live-chat' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Updates come from WordPress.org like any other plugin. To install them automatically, use "Enable auto-updates" next to Hupuna Live Chat on the Plugins screen.', 'hupuna-live-chat' ); ?></p>
			<h2><?php esc_html_e( 'Command line', 'hupuna-live-chat' ); ?></h2>
			<p><code>wp hupuna-chat connect HPC-XXXX-XXXX --api-base=https://care.example.com</code></p>
			<p><code>wp hupuna-chat status</code> · <code>wp hupuna-chat test</code> · <code>wp hupuna-chat disconnect</code></p>
			<h2><?php esc_html_e( 'Uninstall', 'hupuna-live-chat' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Deleting the plugin removes its settings and keys from this website. Conversations stay in Hupuna Care.', 'hupuna-live-chat' ); ?></p>
		</div>

	<?php endif; ?>
</div>
