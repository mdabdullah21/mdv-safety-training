<?php
/**
 * Course Categories taxonomy (Safety Courses → Course Categories).
 * Categories created here drive the course page label, the home search
 * and the course catalogue filters automatically.
 *
 * The first category is also mirrored to the `_mdv_category` meta so existing
 * cards, filters and dashboards keep working unchanged.
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MDV_COURSE_CAT_TAX', 'hs_course_category' );

add_action( 'init', function() {
	register_taxonomy( MDV_COURSE_CAT_TAX, 'hs_course', array(
		'labels'            => array(
			'name'          => __( 'Course Categories', 'mdv-safety' ),
			'singular_name' => __( 'Course Category', 'mdv-safety' ),
			'menu_name'     => __( 'Course Categories', 'mdv-safety' ),
			'all_items'     => __( 'All Categories', 'mdv-safety' ),
			'add_new_item'  => __( 'Add New Course Category', 'mdv-safety' ),
			'edit_item'     => __( 'Edit Course Category', 'mdv-safety' ),
			'search_items'  => __( 'Search Categories', 'mdv-safety' ),
			'not_found'     => __( 'No categories yet.', 'mdv-safety' ),
		),
		'hierarchical'      => true,
		'public'            => true,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'show_in_quick_edit'=> true,
		'rewrite'           => array( 'slug' => 'course-category' ),
	) );
}, 5 );

/**
 * Default starter categories (used for first-time setup only).
 */
function mdv_default_course_categories() {
	return array( 'Fire Safety', 'First Aid', 'Manual Handling', 'Risk Management', 'Workplace Safety', 'Health & Wellbeing' );
}

/**
 * Category choices for filters: array( 'UPPERCASE NAME' => 'Label' ).
 * Only categories that have at least one published course are listed
 * (falls back to all categories when none are assigned yet).
 */
function mdv_course_category_choices( $only_used = true ) {
	$terms = get_terms( array(
		'taxonomy'   => MDV_COURSE_CAT_TAX,
		'hide_empty' => $only_used,
		'orderby'    => 'name',
	) );
	if ( ( is_wp_error( $terms ) || empty( $terms ) ) && $only_used ) {
		return mdv_course_category_choices( false );
	}
	$out = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$out[ mb_strtoupper( html_entity_decode( $t->name ) ) ] = html_entity_decode( $t->name );
		}
	}
	if ( empty( $out ) ) {
		foreach ( mdv_default_course_categories() as $n ) {
			$out[ mb_strtoupper( $n ) ] = $n;
		}
	}
	return $out;
}

/**
 * Display label of a course's (first) category.
 */
function mdv_course_category_label( $course_id ) {
	$terms = get_the_terms( $course_id, MDV_COURSE_CAT_TAX );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return html_entity_decode( $terms[0]->name );
	}
	$meta = get_post_meta( $course_id, '_mdv_category', true );
	return $meta ? ucwords( strtolower( $meta ) ) : __( 'Safety Training', 'mdv-safety' );
}

/**
 * Keep the `_mdv_category` meta in sync with the taxonomy.
 */
function mdv_sync_course_category_meta( $object_id ) {
	if ( 'hs_course' !== get_post_type( $object_id ) ) {
		return;
	}
	$terms = get_the_terms( $object_id, MDV_COURSE_CAT_TAX );
	if ( $terms && ! is_wp_error( $terms ) ) {
		update_post_meta( $object_id, '_mdv_category', mb_strtoupper( html_entity_decode( $terms[0]->name ) ) );
	} else {
		delete_post_meta( $object_id, '_mdv_category' );
	}
}
add_action( 'set_object_terms', function( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( MDV_COURSE_CAT_TAX === $taxonomy ) {
		mdv_sync_course_category_meta( $object_id );
	}
}, 10, 4 );

// Renaming a category updates every course that uses it.
add_action( 'edited_' . MDV_COURSE_CAT_TAX, function( $term_id ) {
	$ids = get_objects_in_term( $term_id, MDV_COURSE_CAT_TAX );
	foreach ( (array) $ids as $id ) {
		mdv_sync_course_category_meta( intval( $id ) );
	}
} );
add_action( 'delete_term_relationships', function( $object_id, $tt_ids, $taxonomy ) {
	if ( MDV_COURSE_CAT_TAX === $taxonomy ) {
		add_action( 'shutdown', function() use ( $object_id ) { mdv_sync_course_category_meta( $object_id ); } );
	}
}, 10, 3 );

/**
 * Assign a category by name (creates it when missing). Used by the importer and migration.
 */
function mdv_assign_course_category( $course_id, $name ) {
	$name = trim( ucwords( strtolower( (string) $name ) ) );
	if ( '' === $name ) {
		return;
	}
	$term = term_exists( $name, MDV_COURSE_CAT_TAX );
	if ( ! $term ) {
		$term = wp_insert_term( $name, MDV_COURSE_CAT_TAX );
	}
	if ( ! is_wp_error( $term ) ) {
		wp_set_object_terms( $course_id, array( intval( $term['term_id'] ) ), MDV_COURSE_CAT_TAX, false );
	}
}

/**
 * One-time migration: create starter categories and move the old text labels into the taxonomy.
 */
add_action( 'admin_init', function() {
	if ( get_option( 'mdv_course_cat_tax_migrated' ) ) {
		return;
	}
	foreach ( mdv_default_course_categories() as $n ) {
		if ( ! term_exists( $n, MDV_COURSE_CAT_TAX ) ) {
			wp_insert_term( $n, MDV_COURSE_CAT_TAX );
		}
	}
	$courses = get_posts( array( 'post_type' => 'hs_course', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( $courses as $cid ) {
		$has = get_the_terms( $cid, MDV_COURSE_CAT_TAX );
		$old = get_post_meta( $cid, '_mdv_category', true );
		if ( ( ! $has || is_wp_error( $has ) ) && $old ) {
			mdv_assign_course_category( $cid, $old );
		}
	}
	update_option( 'mdv_course_cat_tax_migrated', '1' );
	flush_rewrite_rules( false );
} );

/**
 * Category archive URLs (/course-category/fire-safety/) open the filtered catalogue.
 */
add_action( 'template_redirect', function() {
	if ( is_tax( MDV_COURSE_CAT_TAX ) ) {
		$term = get_queried_object();
		$url  = add_query_arg( 'cat', rawurlencode( mb_strtoupper( html_entity_decode( $term->name ) ) ), get_post_type_archive_link( 'hs_course' ) ?: home_url( '/courses/' ) );
		wp_safe_redirect( $url, 301 );
		exit;
	}
} );
