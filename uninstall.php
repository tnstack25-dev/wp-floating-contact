<?php
/**
 * Remove TNS Floating Contact settings when the plugin is uninstalled.
 *
 * @package TN_Floating_Contact
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'tn_floating_contact' );

if ( is_multisite() ) {
	$tnfc_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $tnfc_site_ids as $tnfc_site_id ) {
		switch_to_blog( $tnfc_site_id );
		delete_option( 'tn_floating_contact' );
		restore_current_blog();
	}
}
