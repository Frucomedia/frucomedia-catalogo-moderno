<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'fcat_settings' );
delete_option( 'fcat_sw_ver' );
global $wpdb;
// Caché de «Colores en el listado».
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_fcat\\_sw\\_%' OR option_name LIKE '\\_transient\\_timeout\\_fcat\\_sw\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
