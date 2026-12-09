<?php
/**
 * Elementor Category & Custom Widgets Loader (16 I&G Training Academy Widgets covering all site pages)
 *
 * @package MDV_Safety_Training
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'elementor/elements/categories_registered', function( $elements_manager ) {
	$elements_manager->add_category( 'mdv-safety-category', array(
		'title' => __( 'I&G Training Academy', 'mdv-safety' ),
		'icon'  => 'eicon-shield',
	) );
} );

add_action( 'elementor/widgets/register', function( $widgets_manager ) {
	$dir = MDV_THEME_DIR . '/inc/elementor/widgets/';
	require_once $dir . 'hero-banner.php';
	require_once $dir . 'training-formats.php';
	require_once $dir . 'course-catalog.php';
	require_once $dir . 'how-it-works.php';
	require_once $dir . 'trust-cta.php';
	require_once $dir . 'why-academy.php';
	require_once $dir . 'testimonials-logos.php';
	require_once $dir . 'faq-accordion.php';
	require_once $dir . 'course-player.php';
	require_once $dir . 'business-portal.php';
	require_once $dir . 'about-page.php';
	require_once $dir . 'contact-page.php';
	require_once $dir . 'how-it-works-page.php';
	require_once $dir . 'faqs-page.php';
	require_once $dir . 'login-portal.php';
	require_once $dir . 'course-catalogue-full.php';

	$widgets_manager->register( new \MDV_Elementor_Hero_Banner() );
	$widgets_manager->register( new \MDV_Elementor_Training_Formats() );
	$widgets_manager->register( new \MDV_Elementor_Course_Catalog() );
	$widgets_manager->register( new \MDV_Elementor_How_It_Works() );
	$widgets_manager->register( new \MDV_Elementor_Trust_CTA() );
	$widgets_manager->register( new \MDV_Elementor_Why_Academy() );
	$widgets_manager->register( new \MDV_Elementor_Testimonials_Logos() );
	$widgets_manager->register( new \MDV_Elementor_FAQ_Accordion() );
	$widgets_manager->register( new \MDV_Elementor_Course_Player() );
	$widgets_manager->register( new \MDV_Elementor_Business_Portal() );
	$widgets_manager->register( new \MDV_Elementor_About_Page() );
	$widgets_manager->register( new \MDV_Elementor_Contact_Page() );
	$widgets_manager->register( new \MDV_Elementor_How_It_Works_Page() );
	$widgets_manager->register( new \MDV_Elementor_FAQs_Page() );
	$widgets_manager->register( new \MDV_Elementor_Login_Portal() );
	$widgets_manager->register( new \MDV_Elementor_Course_Catalogue_Full() );
} );
