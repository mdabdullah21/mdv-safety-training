<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Hero_Banner extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_hero_banner'; }
	public function get_title() { return __( 'I&G Hero Banner & Search', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-banner'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array(
			'label' => __( 'Hero Content & Image', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'title', array( 'label' => __( 'Main Headline', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Initiative to Grow', 'mdv-safety' ) ) );
		$this->add_control( 'gold_sub', array( 'label' => __( 'Gold Tagline', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Building Skills. Creating Opportunities.', 'mdv-safety' ) ) );
		$this->add_control( 'subtitle', array( 'label' => __( 'Description', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => __( 'Discover professional Health & Safety courses designed for individuals and businesses. Learn online, attend live sessions or train in person — all from one simple platform.', 'mdv-safety' ) ) );
		$this->add_control( 'cta_text', array( 'label' => __( 'Primary Button Text', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Explore Courses', 'mdv-safety' ) ) );
		$this->add_control( 'cta_url', array( 'label' => __( 'Primary Button Link', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::URL, 'default' => array( 'url' => '/courses/' ) ) );
		$this->add_control( 'secondary_cta_text', array( 'label' => __( 'Secondary Button Text', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Training for Businesses', 'mdv-safety' ) ) );
		$this->add_control( 'secondary_cta_url', array( 'label' => __( 'Secondary Button Link', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::URL, 'default' => array( 'url' => '/business-portal/' ) ) );
		$this->add_control( 'hero_image', array( 'label' => __( 'Hero Image (Editable in Elementor)', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => array( 'url' => MDV_THEME_URI . '/assets/images/ig_hero_classroom.jpg' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'stats_section', array(
			'label' => __( 'Hero Stats & Footnote', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'stat1_val', array( 'label' => 'Stat 1 Number', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '40+' ) );
		$this->add_control( 'stat1_label', array( 'label' => 'Stat 1 Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Courses*' ) );
		$this->add_control( 'stat2_val', array( 'label' => 'Stat 2 Number', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '5,000+' ) );
		$this->add_control( 'stat2_label', array( 'label' => 'Stat 2 Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Learners*' ) );
		$this->add_control( 'stat3_val', array( 'label' => 'Stat 3 Number', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '98%' ) );
		$this->add_control( 'stat3_label', array( 'label' => 'Stat 3 Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Satisfaction*' ) );
		$this->add_control( 'footnote', array( 'label' => 'Footnote', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '*Placeholder figures — to be verified.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_hero_section( array(
			'title'              => $s['title'] ?? 'Initiative to Grow',
			'gold_sub'           => $s['gold_sub'] ?? 'Building Skills. Creating Opportunities.',
			'subtitle'           => $s['subtitle'] ?? '',
			'cta_text'           => $s['cta_text'] ?? 'Explore Courses',
			'cta_url'            => ! empty( $s['cta_url']['url'] ) ? $s['cta_url']['url'] : ( get_post_type_archive_link( 'hs_course' ) ?: home_url( '/courses/' ) ),
			'secondary_cta_text' => $s['secondary_cta_text'] ?? 'Training for Businesses',
			'secondary_cta_url'  => ! empty( $s['secondary_cta_url']['url'] ) ? $s['secondary_cta_url']['url'] : home_url( '/business-portal/' ),
			'stat1_val'          => $s['stat1_val'] ?? '40+',
			'stat1_label'        => $s['stat1_label'] ?? 'Courses*',
			'stat2_val'          => $s['stat2_val'] ?? '5,000+',
			'stat2_label'        => $s['stat2_label'] ?? 'Learners*',
			'stat3_val'          => $s['stat3_val'] ?? '98%',
			'stat3_label'        => $s['stat3_label'] ?? 'Satisfaction*',
			'footnote'           => $s['footnote'] ?? '',
			'image'              => ! empty( $s['hero_image']['url'] ) ? $s['hero_image']['url'] : MDV_THEME_URI . '/assets/images/ig_hero_classroom.jpg',
		) );
	}
}
