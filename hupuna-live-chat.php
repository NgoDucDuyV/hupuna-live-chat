<?php
/**
 * Plugin Name:       Hupuna Live Chat
 * Plugin URI:        https://github.com/NgoDucDuyV/hupuna-live-chat
 * Description:       Add the Hupuna live chat to your website: an AI assistant answers visitors 24/7 and your team takes over from the Hupuna Care inbox.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Hupuna
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hupuna-live-chat
 * Domain Path:       /languages
 *
 * @package HupunaLiveChat
 */

defined( 'ABSPATH' ) || exit;

define( 'HPLC_VERSION', '1.1.0' );
define( 'HPLC_FILE', __FILE__ );
define( 'HPLC_DIR', plugin_dir_path( __FILE__ ) );
define( 'HPLC_URL', plugin_dir_url( __FILE__ ) );

require_once HPLC_DIR . 'includes/class-options.php';
require_once HPLC_DIR . 'includes/class-crypto.php';
require_once HPLC_DIR . 'includes/class-api-client.php';
require_once HPLC_DIR . 'includes/class-connection.php';
require_once HPLC_DIR . 'includes/class-content.php';
require_once HPLC_DIR . 'includes/class-display-rules.php';
require_once HPLC_DIR . 'includes/class-context.php';
require_once HPLC_DIR . 'includes/class-embed.php';
require_once HPLC_DIR . 'includes/class-compat.php';
require_once HPLC_DIR . 'includes/class-cache.php';
require_once HPLC_DIR . 'includes/class-heartbeat.php';
require_once HPLC_DIR . 'includes/class-shortcode.php';
require_once HPLC_DIR . 'includes/class-site-health.php';
require_once HPLC_DIR . 'includes/class-privacy.php';
require_once HPLC_DIR . 'includes/class-admin.php';
require_once HPLC_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'Hupuna\\LiveChat\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Hupuna\\LiveChat\\Plugin', 'deactivate' ) );

\Hupuna\LiveChat\Plugin::boot();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once HPLC_DIR . 'includes/class-cli.php';
	\WP_CLI::add_command( 'hupuna-chat', 'Hupuna\\LiveChat\\Cli' );
}
