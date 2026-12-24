<?php
/**
 * Plugin Name: TNS Floating Contact
 * Plugin URI: https://tnstack.com/plugin/tns-floating-contact
 * Description: Floating hotline, social media and QR contact buttons.
 * Version: 1.0
 * Author: TNStack
 * Author URI: https://tnstack.com
 * Text Domain: tns-floating-contact
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package TN_Floating_Contact
 */

defined( 'ABSPATH' ) || exit;

define( 'TNFC_VERSION', '1.0' );
define( 'TNFC_PATH', plugin_dir_path( __FILE__ ) );
define( 'TNFC_URL', plugin_dir_url( __FILE__ ) );

require_once TNFC_PATH . 'includes/class-tnfc-settings.php';
require_once TNFC_PATH . 'includes/class-tnfc-admin.php';
require_once TNFC_PATH . 'includes/class-tnfc-frontend.php';
require_once TNFC_PATH . 'includes/class-tnfc-plugin.php';

add_action( 'plugins_loaded', array( 'TNFC_Plugin', 'init' ) );
