<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Contact_Page extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_contact_page'; }
	public function get_title() { return __( 'I&G Contact Form & Location Map', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-mail'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Contact Details & Map', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'hero_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'CONTACT' ) );
		$this->add_control( 'hero_title', array( 'label' => 'Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => "Let's talk training" ) );
		$this->add_control( 'hero_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => "Questions about a course or training for your team? We'll get back to you within one working day." ) );
		$this->add_control( 'phone', array( 'label' => 'Phone', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '+356 9976 4900' ) );
		$this->add_control( 'email_primary', array( 'label' => 'Email', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'hello@igacademy.mt' ) );
		$this->add_control( 'email_admin', array( 'label' => 'Email (Admin)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'admin@igacademy.mt' ) );
		$this->add_control( 'address', array( 'label' => 'Address', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Triq il-Bizantini, Qrendi, Malta' ) );
		$this->add_control( 'btn_text', array( 'label' => 'Submit Button Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Send message' ) );
		$this->add_control( 'map_kicker', array( 'label' => 'Map Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'FIND US' ) );
		$this->add_control( 'map_title', array( 'label' => 'Map Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Visit us in Qrendi' ) );
		$this->add_control( 'map_sub', array( 'label' => 'Map Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Triq il-Bizantini, Qrendi, Malta — directions and parking details available on arrival.' ) );
		$this->add_control( 'map_query', array( 'label' => 'Google Maps Address Query', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Triq il-Bizantini, Qrendi, Malta' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_contact_page( array(
			'hero_kicker'   => $s['hero_kicker'] ?? 'CONTACT',
			'hero_title'    => $s['hero_title'] ?? "Let's talk training",
			'hero_sub'      => $s['hero_sub'] ?? '',
			'phone'         => $s['phone'] ?? '+356 9976 4900',
			'email_primary' => $s['email_primary'] ?? 'hello@igacademy.mt',
			'email_admin'   => $s['email_admin'] ?? 'admin@igacademy.mt',
			'address'       => $s['address'] ?? 'Triq il-Bizantini, Qrendi, Malta',
			'btn_text'      => $s['btn_text'] ?? 'Send message',
			'map_kicker'    => $s['map_kicker'] ?? 'FIND US',
			'map_title'     => $s['map_title'] ?? 'Visit us in Qrendi',
			'map_sub'       => $s['map_sub'] ?? '',
			'map_query'     => $s['map_query'] ?? 'Triq il-Bizantini, Qrendi, Malta',
		) );
	}
}
