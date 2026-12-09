<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Trust_CTA extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_trust_cta'; }
	public function get_title() { return __( 'I&G For Businesses Dashboard Band', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-call-to-action'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array(
			'label' => __( 'For Businesses Content', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'kicker', array( 'label' => __( 'Kicker', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'FOR BUSINESSES', 'mdv-safety' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Headline', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => __( "One Platform. Your Entire Team's Training.", 'mdv-safety' ) ) );
		$this->add_control( 'description', array( 'label' => __( 'Description', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => __( 'Manage employee training, assign courses and monitor progress through one centralised business dashboard.', 'mdv-safety' ) ) );
		$this->add_control( 'button_text', array( 'label' => __( 'Button Label', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Explore Business Training', 'mdv-safety' ) ) );

		$bullets = new \Elementor\Repeater();
		$bullets->add_control( 'text', array( 'label' => 'Checklist Item', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Manage employee profiles' ) );
		$this->add_control( 'bullets', array(
			'label'   => __( 'Checklist Items', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $bullets->get_controls(),
			'default' => array(
				array( 'text' => 'Manage employee profiles' ),
				array( 'text' => 'Assign training courses' ),
				array( 'text' => 'Monitor completion' ),
				array( 'text' => 'Track upcoming training' ),
				array( 'text' => 'Centralise employee learning records' ),
			),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'card_section', array(
			'label' => __( 'Team Overview Card', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'card_title', array( 'label' => 'Card Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Team overview' ) );
		$this->add_control( 'compliance_badge', array( 'label' => 'Compliance Pill', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '82% compliant' ) );
		$this->add_control( 'kpi1_val', array( 'label' => 'KPI 1 Value', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '24' ) );
		$this->add_control( 'kpi1_label', array( 'label' => 'KPI 1 Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Employees' ) );
		$this->add_control( 'kpi2_val', array( 'label' => 'KPI 2 Value', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '11' ) );
		$this->add_control( 'kpi2_label', array( 'label' => 'KPI 2 Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'In progress' ) );
		$this->add_control( 'kpi3_val', array( 'label' => 'KPI 3 Value', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '3' ) );
		$this->add_control( 'kpi3_label', array( 'label' => 'KPI 3 Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Need attention' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_trust_section( array(
			'kicker'           => $s['kicker'] ?? 'FOR BUSINESSES',
			'title'            => $s['title'] ?? "One Platform. Your Entire Team's Training.",
			'description'      => $s['description'] ?? '',
			'button_text'      => $s['button_text'] ?? 'Explore Business Training',
			'bullets'          => ! empty( $s['bullets'] ) ? $s['bullets'] : array(),
			'card_title'       => $s['card_title'] ?? 'Team overview',
			'compliance_badge' => $s['compliance_badge'] ?? '82% compliant',
			'kpi1_val'         => $s['kpi1_val'] ?? '24',
			'kpi1_label'       => $s['kpi1_label'] ?? 'Employees',
			'kpi2_val'         => $s['kpi2_val'] ?? '11',
			'kpi2_label'       => $s['kpi2_label'] ?? 'In progress',
			'kpi3_val'         => $s['kpi3_val'] ?? '3',
			'kpi3_label'       => $s['kpi3_label'] ?? 'Need attention',
		) );
	}
}
