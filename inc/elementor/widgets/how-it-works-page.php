<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_How_It_Works_Page extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_how_it_works_page'; }
	public function get_title() { return __( 'I&G How It Works (Full Page)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-post-list'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Page Hero & Steps', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'hero_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'HOW IT WORKS' ) );
		$this->add_control( 'hero_title', array( 'label' => 'Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Simple from start to certificate' ) );
		$this->add_control( 'hero_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Four easy steps, whichever way you choose to learn.' ) );
		$this->add_control( 'cta_text', array( 'label' => 'CTA Button Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Find your course' ) );

		$rep = new \Elementor\Repeater();
		$rep->add_control( 'icon', array(
			'label'   => 'Icon',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'search',
			'options' => array( 'search' => 'Search', 'credit-card' => 'Credit Card', 'graduation-cap' => 'Graduation Cap', 'chart-line' => 'Chart Line' ),
		) );
		$rep->add_control( 'kicker', array( 'label' => 'Step Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'STEP 1' ) );
		$rep->add_control( 'title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Find Your Course' ) );
		$rep->add_control( 'desc', array( 'label' => 'Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Search by topic, format or category.' ) );

		$this->add_control( 'steps', array(
			'label'   => __( 'Steps', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $rep->get_controls(),
			'default' => array(
				array( 'icon' => 'search', 'kicker' => 'STEP 1', 'title' => 'Find Your Course', 'desc' => 'Search by topic, format or category.' ),
				array( 'icon' => 'credit-card', 'kicker' => 'STEP 2', 'title' => 'Book & Register', 'desc' => 'Choose a date and pay securely online.' ),
				array( 'icon' => 'graduation-cap', 'kicker' => 'STEP 3', 'title' => 'Complete Your Training', 'desc' => 'Attend in person, live online or on demand.' ),
				array( 'icon' => 'chart-line', 'kicker' => 'STEP 4', 'title' => 'Track Your Progress', 'desc' => 'See progress and certificates in your dashboard.' ),
			),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_how_it_works_page( array(
			'hero_kicker' => $s['hero_kicker'] ?? 'HOW IT WORKS',
			'hero_title'  => $s['hero_title'] ?? 'Simple from start to certificate',
			'hero_sub'    => $s['hero_sub'] ?? '',
			'cta_text'    => $s['cta_text'] ?? 'Find your course',
			'steps'       => ! empty( $s['steps'] ) ? $s['steps'] : array(),
		) );
	}
}
