<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Course_Catalogue_Full extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_course_catalogue_full'; }
	public function get_title() { return __( 'I&G Full Course Catalogue (with Sidebar)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-archive-posts'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Catalogue Hero', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'hero_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'COURSE CATALOGUE' ) );
		$this->add_control( 'hero_title', array( 'label' => 'Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Find your next course' ) );
		$this->add_control( 'hero_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Professional Health & Safety training in three flexible formats. All courses shown are sample content.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_course_catalogue_section( array(
			'hero_kicker' => $s['hero_kicker'] ?? 'COURSE CATALOGUE',
			'hero_title'  => $s['hero_title'] ?? 'Find your next course',
			'hero_sub'    => $s['hero_sub'] ?? '',
		) );
	}
}
