<?php
/**
 * Integration tests for saving and restoring sections.
 *
 * Only for a throwaway site with ACF PRO and this plugin active:
 *
 *     wp eval-file wp-content/plugins/acf-revisions/tests/integration.php
 *
 * It creates pages and deletes them at the end.
 *
 * @package ACF_Revisions
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) )[0] );

$acfr_text = static function ( $name ) {
	return array( 'key' => "field_acfrt_$name", 'name' => $name, 'label' => $name, 'type' => 'text' );
};
acf_add_local_field_group( array(
	'key'      => 'group_acfrt',
	'title'    => 'ACFR test',
	'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ) ),
	'fields'   => array(
		array(
			'key'     => 'field_acfrt_sections',
			'name'    => 'sections',
			'label'   => 'Sections',
			'type'    => 'flexible_content',
			'layouts' => array(
				'layout_acfrt' => array(
					'key'        => 'layout_acfrt',
					'name'       => 'hero',
					'label'      => 'Hero',
					'sub_fields' => array(
						$acfr_text( 'title' ),
						array( 'key' => 'field_acfrt_box', 'name' => 'box', 'label' => 'Box', 'type' => 'group', 'sub_fields' => array( $acfr_text( 'inner' ) ) ),
						array( 'key' => 'field_acfrt_items', 'name' => 'items', 'label' => 'Items', 'type' => 'repeater', 'sub_fields' => array( $acfr_text( 'name' ) ) ),
					),
				),
			),
		),
	),
) );

$acfr_failed = 0;
$acfr_pages  = array();

$check = static function ( string $label, $expected, $actual ) use ( &$acfr_failed ) {
	if ( $expected === $actual ) {
		WP_CLI::log( "ok    $label" );
		return;
	}
	$acfr_failed++;
	WP_CLI::log( "FAIL  $label: expected " . wp_json_encode( $expected ) . ', got ' . wp_json_encode( $actual ) );
};

$page = static function () use ( &$acfr_pages ) {
	$id            = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'ACFR test' ) );
	$acfr_pages[] = $id;
	return $id;
};

// $full = false sends only a title, as a layout with one field would.
$rows = static function ( array $titles, bool $full = true ) {
	$rows = array();
	foreach ( $titles as $i => $title ) {
		$rows[ "row-$i" ] = array( 'acf_fc_layout' => 'hero', 'field_acfrt_title' => $title );
		if ( $full ) {
			$rows[ "row-$i" ]['field_acfrt_box']   = array( 'field_acfrt_inner' => "$title box" );
			$rows[ "row-$i" ]['field_acfrt_items'] = array( array( 'field_acfrt_name' => "$title item" ) );
		}
	}
	return $rows;
};

// Sends the same data as the classic editor. WordPress expects slashed input.
$save = static function ( int $id, array $rows ) {
	static $n = 0;
	$_POST = wp_slash( array(
		'post_ID'      => $id,
		'acf'          => array( 'field_acfrt_sections' => $rows ),
		'_acf_nonce'   => wp_create_nonce( 'post' ),
		'_acf_changed' => '1',
	) );
	acf_get_store( 'values' )->reset();
	wp_update_post( array( 'ID' => $id, 'post_content' => 'content ' . ( ++$n ) ) );
	$_POST = array();
};

$titles = static function ( int $id ) {
	acf_get_store( 'values' )->reset();
	return array_map( 'strval', wp_list_pluck( (array) get_field( 'sections', $id ), 'title' ) );
};

$latest = static function ( int $id ) {
	return (int) array_key_first( wp_get_post_revisions( $id ) );
};

// 1. Saving keeps the live post and the revision complete.
$id = $page();
$save( $id, $rows( array( 'a1', 'a2', 'a\\3 "q"' ) ) );
$check( 'save keeps the sections of the post', array( 'a1', 'a2', 'a\\3 "q"' ), $titles( $id ) );
$first = $latest( $id );
$check( 'revision has each value once', 1, count( get_post_meta( $first, 'sections_2_title' ) ) );
$check( 'revision keeps backslashes', 'a\\3 "q"', get_post_meta( $first, 'sections_2_title', true ) );
$check( 'revision keeps group values', 'a1 box', get_post_meta( $first, 'sections_0_box_inner', true ) );
$save( $id, $rows( array( 'b1', 'b2', 'b3', 'b4' ) ) );
$check( 'second save keeps the sections', array( 'b1', 'b2', 'b3', 'b4' ), $titles( $id ) );
$check( 'older revision is unchanged', 'a1', get_post_meta( $first, 'sections_0_title', true ) );

// 2. Restore in the admin, with another number of sections.
wp_restore_post_revision( $first );
$check( 'admin restore', array( 'a1', 'a2', 'a\\3 "q"' ), $titles( $id ) );

// 3. Restore with WP-CLI, with another number of sections.
$save( $id, $rows( array( 'c1', 'c2', 'c3', 'c4' ) ) );
acfr_restore_revision( $first );
$check( 'CLI restore, layouts and values', array( 'a1', 'a2', 'a\\3 "q"' ), $titles( $id ) );
$check( 'CLI restore, group value', 'a1 box', get_post_meta( $id, 'sections_0_box_inner', true ) );
$backup = (array) get_option( "_acfr_restore_backup_$id" );
$check( 'CLI backup has the layout list', 4, count( (array) maybe_unserialize( $backup['sections'] ?? '' ) ) );

// 4. A revision without section data is refused.
$before = get_post_meta( $id );
$empty  = wp_insert_post( array( 'post_type' => 'revision', 'post_status' => 'inherit', 'post_parent' => $id, 'post_name' => "$id-revision-v1", 'post_title' => 'empty' ) );
add_metadata( 'post', $empty, '_sections', 'field_acfrt_sections' ); // A reference key alone is not data.
$thrown = false;
try {
	acfr_restore_revision( $empty );
} catch ( InvalidArgumentException $e ) {
	$thrown = true;
}
$check( 'CLI restore refuses an empty revision', true, $thrown );
$check( 'refused restore changes nothing', $before, get_post_meta( $id ) );

// 5. Edits on small pages stay, also after sections were removed.
$id = $page();
$save( $id, $rows( array( 'old1', 'old2' ), false ) );
$save( $id, $rows( array( 'new1', 'new2' ), false ) );
$check( 'edit on a small page stays', array( 'new1', 'new2' ), $titles( $id ) );
$save( $id, $rows( array( 'x1', 'x2', 'x3', 'x4', 'x5', 'x6' ), false ) );
$save( $id, $rows( array( 'y1', 'y2' ), false ) );
$check( 'removing sections stays', array( 'y1', 'y2' ), $titles( $id ) );
$save( $id, $rows( array( '', '' ), false ) );
$check( 'clearing values stays', array( '', '' ), $titles( $id ) );

// 6. Values that disappear during a save come back.
$id = $page();
$save( $id, $rows( array( 'k\\1', 'k2', 'k3' ) ) );
$lose = static function ( $post_id ) {
	foreach ( array_keys( get_post_meta( $post_id ) ) as $key ) {
		if ( preg_match( '/^_?sections_/', $key ) ) {
			delete_post_meta( $post_id, $key );
		}
	}
};
add_action( 'acf/save_post', $lose, 15 );
$save( $id, $rows( array( 'k\\1', 'k2', 'k3' ) ) );
remove_action( 'acf/save_post', $lose, 15 );
$check( 'lost values are recovered', array( 'k\\1', 'k2', 'k3' ), $titles( $id ) );

// 7. Block editor: the post is saved first, the fields follow in a metabox request.
$id = $page();
$save( $id, $rows( array( 'm1', 'm2' ) ) );
wp_update_post( array( 'ID' => $id, 'post_content' => 'saved by REST' ) );
$_GET['meta-box-loader'] = '1';
$_POST                   = wp_slash( array(
	'post_ID'    => $id,
	'acf'        => array( 'field_acfrt_sections' => $rows( array( 'n1', 'n2' ) ) ),
	'_acf_nonce' => wp_create_nonce( 'post' ),
) );
wp_update_post( array( 'ID' => $id ) );
$_POST = array();
unset( $_GET['meta-box-loader'] );
$check( 'metabox request keeps the sections', array( 'n1', 'n2' ), $titles( $id ) );
$check( 'metabox request updates the revision', 'n1', get_post_meta( $latest( $id ), 'sections_0_title', true ) );

// 8. Long values are cut between characters. Half a character breaks the revisions screen of WordPress.
$id = $page();
$save( $id, $rows( array( str_repeat( 'x', 79 ) . 'ế' . str_repeat( 'ộ', 40 ), 'short' ) ) );
require_once dirname( __DIR__ ) . '/includes/class-acf-revisions-admin.php';
$summary = ( new ACFR_Admin() )->render_revision_field( '', 'acfr_sections', get_post( $latest( $id ) ) );
$check( 'summary has the long value', true, str_contains( $summary, str_repeat( 'x', 79 ) ) );
$check( 'summary is valid UTF-8', true, 1 === preg_match( '//u', $summary ) );
$check( 'options summary is valid UTF-8', true, 1 === preg_match( '//u', ACFR_Options_Bridge::format_value( str_repeat( 'x', 59 ) . 'ếộ' ) ) );

foreach ( $acfr_pages as $id ) {
	delete_option( "_acfr_restore_backup_$id" );
	wp_delete_post( $id, true );
}
delete_option( '_acfr_auto_restore_log' );

if ( $acfr_failed ) {
	WP_CLI::error( "$acfr_failed checks failed." );
}
WP_CLI::success( 'All checks passed.' );
