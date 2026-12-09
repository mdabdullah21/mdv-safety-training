<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Why_Academy extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_why_academy'; }
	public function get_title() { return __( 'I&G Why Academy (6 Cards)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-gallery-grid'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Section Heading & Cards', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'WHY I&G TRAINING ACADEMY' ) );
		$this->add_control( 'title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Built around your growth' ) );

		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'icon', array(
			'label'   => 'Icon',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'shield-check',
			'options' => array(
				'shield-check' => 'Shield Check',
				'laptop'       => 'Laptop',
				'book-open'    => 'Book Open',
				'credit-card'  => 'Credit Card',
				'chart-column' => 'Chart Column',
				'briefcase'    => 'Briefcase',
			),
		) );
		$repeater->add_control( 'title', array( 'label' => 'Card Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Professional Training' ) );
		$repeater->add_control( 'desc', array( 'label' => 'Card Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Delivered by experienced, qualified trainers.' ) );

		$this->add_control( 'cards', array(
			'label'   => __( 'Feature Cards', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $repeater->get_controls(),
			'default' => array(
				array( 'icon' => 'shield-check', 'title' => 'Professional Training', 'desc' => 'Delivered by experienced, qualified trainers.' ),
				array( 'icon' => 'laptop', 'title' => 'Flexible Learning Options', 'desc' => 'In person, live online or self-paced.' ),
				array( 'icon' => 'book-open', 'title' => 'Simple Online Booking', 'desc' => 'Find, book and pay in a few clicks.' ),
				array( 'icon' => 'credit-card', 'title' => 'Secure Online Payments', 'desc' => 'Card and Google Pay via secure checkout.' ),
				array( 'icon' => 'chart-column', 'title' => 'Training Progress Tracking', 'desc' => 'Progress, history and certificates in one place.' ),
				array( 'icon' => 'briefcase', 'title' => 'Dedicated Business Solutions', 'desc' => 'Team accounts, assignments and reporting.' ),
			),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_why_academy( array(
			'kicker' => $s['kicker'] ?? 'WHY I&G TRAINING ACADEMY',
			'title'  => $s['title'] ?? 'Built around your growth',
			'cards'  => ! empty( $s['cards'] ) ? $s['cards'] : array(),
		) );
	}
}
