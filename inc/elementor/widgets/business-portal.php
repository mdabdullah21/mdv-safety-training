<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Business_Portal extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_business_portal'; }
	public function get_title() { return __( 'Business Manager & Employee Portal', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-person'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array(
			'label' => __( 'For Businesses Hero & Buttons', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'hero_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'FOR BUSINESSES' ) );
		$this->add_control( 'hero_title', array( 'label' => 'Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => "One platform. Your entire team's training." ) );
		$this->add_control( 'hero_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Register a company account, assign courses to employees and monitor progress — all from a single dashboard.' ) );
		$this->add_control( 'cta1_text', array( 'label' => 'Primary Button', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Create a business account' ) );
		$this->add_control( 'cta2_text', array( 'label' => 'Secondary Button', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Preview the business portal' ) );
		$this->add_control( 'cta3_text', array( 'label' => 'Quote Button', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Request a quote' ) );

		$rep = new \Elementor\Repeater();
		$rep->add_control( 'icon', array(
			'label'   => 'Icon',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'user-plus',
			'options' => array(
				'user-plus'       => 'User Plus',
				'clipboard-check' => 'Clipboard Check',
				'chart-column'    => 'Chart Column',
				'file-text'       => 'File Text',
				'building'        => 'Building',
				'users'           => 'Users',
			),
		) );
		$rep->add_control( 'title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Add & invite employees' ) );
		$rep->add_control( 'desc', array( 'label' => 'Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Build your team directory in minutes.' ) );

		$this->add_control( 'features', array(
			'label'   => __( 'Feature Cards (6 Cards)', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $rep->get_controls(),
			'default' => array(
				array( 'icon' => 'user-plus', 'title' => 'Add & invite employees', 'desc' => 'Build your team directory in minutes.' ),
				array( 'icon' => 'clipboard-check', 'title' => 'Assign training', 'desc' => 'Choose courses and sessions for anyone on your team.' ),
				array( 'icon' => 'chart-column', 'title' => 'Track compliance', 'desc' => "See who's completed, in progress or overdue." ),
				array( 'icon' => 'file-text', 'title' => 'Invoices & records', 'desc' => 'Billing history and training records, always to hand.' ),
				array( 'icon' => 'building', 'title' => 'On-site delivery', 'desc' => 'We can train your team at your premises.' ),
				array( 'icon' => 'users', 'title' => 'Group pricing', 'desc' => 'Tailored rates for larger teams.' ),
			),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_business_portal( array(
			'hero_kicker' => $s['hero_kicker'] ?? 'FOR BUSINESSES',
			'hero_title'  => $s['hero_title'] ?? "One platform. Your entire team's training.",
			'hero_sub'    => $s['hero_sub'] ?? '',
			'cta1_text'   => $s['cta1_text'] ?? 'Create a business account',
			'cta2_text'   => $s['cta2_text'] ?? 'Preview the business portal',
			'cta3_text'   => $s['cta3_text'] ?? 'Request a quote',
			'features'    => ! empty( $s['features'] ) ? $s['features'] : array(),
		) );
	}
}
