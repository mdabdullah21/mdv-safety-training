<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Testimonials_Logos extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_testimonials_logos'; }
	public function get_title() { return __( 'I&G Testimonial & Client Logos', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-testimonial'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Testimonials', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'quote', array( 'label' => 'Quote Text', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '"Booking was effortless and the trainer made first aid genuinely engaging."' ) );
		$repeater->add_control( 'author', array( 'label' => 'Attribution', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Sample learner · Office Manager (placeholder)' ) );

		$this->add_control( 'slides', array(
			'label'   => __( 'Testimonial Slides', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $repeater->get_controls(),
			'default' => array(
				array( 'quote' => '"Booking was effortless and the trainer made first aid genuinely engaging."', 'author' => 'Sample learner · Office Manager (placeholder)' ),
				array( 'quote' => '"We trained 30 staff and tracked everything from one dashboard. A huge time saver."', 'author' => 'Sample client · HR Director (placeholder)' ),
				array( 'quote' => '"The pre-recorded course fitted perfectly around my shifts."', 'author' => 'Sample learner · Care Assistant (placeholder)' ),
			),
		) );

		$logos_rep = new \Elementor\Repeater();
		$logos_rep->add_control( 'image', array( 'label' => 'Logo Image (Optional)', 'type' => \Elementor\Controls_Manager::MEDIA ) );
		$logos_rep->add_control( 'label', array( 'label' => 'Fallback Text / Alt', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Client logo' ) );
		$this->add_control( 'logos', array(
			'label'   => __( 'Client Logos (5 Boxes)', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $logos_rep->get_controls(),
			'default' => array(),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$logos = array();
		if ( ! empty( $s['logos'] ) ) {
			foreach ( $s['logos'] as $lg ) {
				$logos[] = array(
					'url'   => $lg['image']['url'] ?? '',
					'label' => $lg['label'] ?? 'Client logo',
				);
			}
		}
		echo mdv_render_testimonials_logos( array(
			'slides' => ! empty( $s['slides'] ) ? $s['slides'] : array(),
			'logos'  => $logos,
		) );
	}
}
