<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'fcat_settings' );
delete_option( 'fcat_sw_ver' );
global $wpdb;
// Caché de «Colores en el listado».
foreach ( array( 'fcat\\_sw\\_', 'fcat\\_sw2\\_', 'fcat\\_qa\\_' ) as $prefix ) {
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_{$prefix}%' OR option_name LIKE '\\_transient\\_timeout\\_{$prefix}%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
