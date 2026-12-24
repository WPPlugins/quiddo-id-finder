<?php
/**
 * Uninstall routine for Quiddo ID Finder.
 *
 * @package Quiddo_ID_Finder
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $avi_site_id ) {
		switch_to_blog( $avi_site_id );
		delete_option( 'avi_quiddo_options' );
		restore_current_blog();
	}
} else {
	delete_option( 'avi_quiddo_options' );
}
