<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'fcat_settings' );
delete_option( 'fcat_sw_ver' );
delete_option( 'fcat_scope_ver' );
delete_option( 'fcat_version' );
delete_transient( 'fcat_tiles_list' );
global $wpdb;
// Caché de «Colores en el listado».
foreach ( array( 'fcat\\_sw\\_', 'fcat\\_sw2\\_', 'fcat\\_qa\\_', 'fcat\\_scope\\_' ) as $prefix ) {
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_{$prefix}%' OR option_name LIKE '\\_transient\\_timeout\\_{$prefix}%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
// Fotos con fondo de color: datos de cada foto, color elegido en cada producto y carpeta de copias.
delete_post_meta_by_key( '_fcat_tile' );
delete_post_meta_by_key( '_fcat_tone' );
$fcat_up  = wp_get_upload_dir();
$fcat_dir = trailingslashit( $fcat_up['basedir'] ) . 'fcat-fotos';
if ( is_dir( $fcat_dir ) ) {
	foreach ( (array) glob( $fcat_dir . '/*.webp' ) as $fcat_file ) {
		wp_delete_file( $fcat_file );
	}
	@rmdir( $fcat_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
}
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'fcat_make_tile' );
}
