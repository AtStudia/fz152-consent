<?php
/**
 * Removes stored plugin data when uninstall cleanup is enabled.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes plugin settings and the update cache for the current site.
 *
 * Published pages are left unchanged.
 */
function fz152_uninstall_site() {
	$settings = get_option( 'fz152_settings' );
	if ( ! is_array( $settings ) || empty( $settings['delete_on_uninstall'] ) ) {
		return;
	}

	delete_option( 'fz152_settings' );
	delete_site_transient( 'fz152_github_release' );
}

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		fz152_uninstall_site();
		restore_current_blog();
	}
} else {
	fz152_uninstall_site();
}
