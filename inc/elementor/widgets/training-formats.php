<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Training_Formats extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_training_formats'; }
	public function get_title() { return __( 'I&G 3 Training Formats (Overlay Cards)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-columns'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array(
			'label' => __( 'Format Cards Content & Images', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'section_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'CHOOSE HOW YOU LEARN' ) );
		$this->add_control( 'section_title', array( 'label' => 'Heading', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Training that fits around you' ) );
		$this->add_control( 'section_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Three flexible formats, one simple platform.' ) );
		$this->add_control( 'card1_img', array( 'label' => 'Card 1 Image', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => array( 'url' => MDV_THEME_URI . '/assets/images/ig_hero_classroom.jpg' ) ) );
		$this->add_control( 'card1_title', array( 'label' => 'Card 1 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Face-to-Face Training' ) );
		$this->add_control( 'card1_desc', array( 'label' => 'Card 1 Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Practical, instructor-led training delivered in person.' ) );
		$this->add_control( 'card2_img', array( 'label' => 'Card 2 Image', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => array( 'url' => MDV_THEME_URI . '/assets/images/ig_live_online_webinar.jpg' ) ) );
		$this->add_control( 'card2_title', array( 'label' => 'Card 2 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Live Online Training' ) );
		$this->add_control( 'card2_desc', array( 'label' => 'Card 2 Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Join interactive training sessions from wherever you are.' ) );
		$this->add_control( 'card3_img', array( 'label' => 'Card 3 Image', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => array( 'url' => MDV_THEME_URI . '/assets/images/course_online_learning.jpg' ) ) );
		$this->add_control( 'card3_title', array( 'label' => 'Card 3 Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Pre-Recorded Training' ) );
		$this->add_control( 'card3_desc', array( 'label' => 'Card 3 Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Learn at your own pace, whenever it suits you.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_training_formats( array(
			'section_kicker' => $s['section_kicker'] ?? 'CHOOSE HOW YOU LEARN',
			'section_title'  => $s['section_title'] ?? 'Training that fits around you',
			'section_sub'    => $s['section_sub'] ?? 'Three flexible formats, one simple platform.',
			'card1_img'      => ! empty( $s['card1_img']['url'] ) ? $s['card1_img']['url'] : MDV_THEME_URI . '/assets/images/ig_hero_classroom.jpg',
			'card1_title'    => $s['card1_title'] ?? 'Face-to-Face Training',
			'card1_desc'     => $s['card1_desc'] ?? '',
			'card2_img'      => ! empty( $s['card2_img']['url'] ) ? $s['card2_img']['url'] : MDV_THEME_URI . '/assets/images/ig_live_online_webinar.jpg',
			'card2_title'    => $s['card2_title'] ?? 'Live Online Training',
			'card2_desc'     => $s['card2_desc'] ?? '',
			'card3_img'      => ! empty( $s['card3_img']['url'] ) ? $s['card3_img']['url'] : MDV_THEME_URI . '/assets/images/course_online_learning.jpg',
			'card3_title'    => $s['card3_title'] ?? 'Pre-Recorded Training',
			'card3_desc'     => $s['card3_desc'] ?? '',
		) );
	}
}
