<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Login_Portal extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_login_portal'; }
	public function get_title() { return __( 'I&G Login / Register / Business Auth', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-lock-user'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Auth Card Labels', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'login_label', array( 'label' => 'Login Tab Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Login' ) );
		$this->add_control( 'register_label', array( 'label' => 'Register Tab Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Register' ) );
		$this->add_control( 'business_label', array( 'label' => 'Business Tab Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Business' ) );
		$this->add_control( 'helper_note', array( 'label' => 'Footer Helper Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Sign in as a student, employee, or business manager.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_login_page( array(
			'login_label'    => $s['login_label'] ?? 'Login',
			'register_label' => $s['register_label'] ?? 'Register',
			'business_label' => $s['business_label'] ?? 'Business',
			'helper_note'    => $s['helper_note'] ?? '',
		) );
	}
}
