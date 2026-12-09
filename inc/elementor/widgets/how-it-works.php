<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_How_It_Works extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_how_it_works'; }
	public function get_title() { return __( 'I&G How It Works (4 Steps)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-number-field'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( '4 Steps', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'HOW IT WORKS' ) );
		$this->add_control( 'title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'From search to certificate in four steps' ) );
		$this->add_control( 's1_title', array( 'label' => 'Step 1 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Find Your Course' ) );
		$this->add_control( 's1_desc', array( 'label' => 'Step 1 Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Search by topic, format or category.' ) );
		$this->add_control( 's2_title', array( 'label' => 'Step 2 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Book & Register' ) );
		$this->add_control( 's2_desc', array( 'label' => 'Step 2 Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Choose a date and pay securely online.' ) );
		$this->add_control( 's3_title', array( 'label' => 'Step 3 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Complete Your Training' ) );
		$this->add_control( 's3_desc', array( 'label' => 'Step 3 Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Attend in person, live online or on demand.' ) );
		$this->add_control( 's4_title', array( 'label' => 'Step 4 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Track Your Progress' ) );
		$this->add_control( 's4_desc', array( 'label' => 'Step 4 Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'See progress and certificates in your dashboard.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_how_it_works( array(
			'kicker'   => $s['kicker'] ?? 'HOW IT WORKS',
			'title'    => $s['title'] ?? 'From search to certificate in four steps',
			's1_title' => $s['s1_title'] ?? 'Find Your Course',
			's1_desc'  => $s['s1_desc'] ?? '',
			's2_title' => $s['s2_title'] ?? 'Book & Register',
			's2_desc'  => $s['s2_desc'] ?? '',
			's3_title' => $s['s3_title'] ?? 'Complete Your Training',
			's3_desc'  => $s['s3_desc'] ?? '',
			's4_title' => $s['s4_title'] ?? 'Track Your Progress',
			's4_desc'  => $s['s4_desc'] ?? '',
		) );
	}
}
