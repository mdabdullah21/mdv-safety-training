<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_FAQs_Page extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_faqs_page'; }
	public function get_title() { return __( 'I&G FAQs (Full Page)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-help-o'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'FAQs Page Content', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'hero_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'FAQS' ) );
		$this->add_control( 'hero_title', array( 'label' => 'Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Frequently asked questions' ) );
		$this->add_control( 'hero_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '' ) );

		$rep = new \Elementor\Repeater();
		$rep->add_control( 'q', array( 'label' => 'Question', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'How do I book a course?' ) );
		$rep->add_control( 'a', array( 'label' => 'Answer', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Choose a course and pay securely online.' ) );
		$this->add_control( 'faqs', array(
			'label'   => __( 'FAQ Questions', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $rep->get_controls(),
			'default' => array(
				array( 'q' => 'How do I book a course?', 'a' => "Choose a course, pick a session (or instant access for pre-recorded courses), enter participant details and pay securely online. You'll get a booking reference straight away." ),
				array( 'q' => 'Do I receive a certificate?', 'a' => 'Yes — accredited completion certificates are issued immediately upon passing the assessment or completing your session.' ),
				array( 'q' => 'Can I book training for my whole team?', 'a' => 'Yes. Create a Business Manager account to add employees, assign courses and monitor completion from one dashboard.' ),
				array( 'q' => 'What do I need for live online training?', 'a' => 'A laptop, tablet or desktop with internet connection, webcam and audio. Your live link arrives automatically after booking.' ),
				array( 'q' => 'Can you deliver training at our premises?', 'a' => 'Yes — we offer on-site group delivery across Malta and Gozo tailored to your workplace schedule.' ),
				array( 'q' => 'What is your cancellation policy?', 'a' => 'You can reschedule face-to-face or live online sessions up to 48 hours before the start date at no extra charge.' ),
			),
		) );

		$this->add_control( 'bottom_prompt', array( 'label' => 'Bottom Prompt', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Still have a question?' ) );
		$this->add_control( 'bottom_link_text', array( 'label' => 'Bottom Link Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Contact our team.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_faqs_page( array(
			'hero_kicker'      => $s['hero_kicker'] ?? 'FAQS',
			'hero_title'       => $s['hero_title'] ?? 'Frequently asked questions',
			'hero_sub'         => $s['hero_sub'] ?? '',
			'faqs'             => ! empty( $s['faqs'] ) ? $s['faqs'] : array(),
			'bottom_prompt'    => $s['bottom_prompt'] ?? 'Still have a question?',
			'bottom_link_text' => $s['bottom_link_text'] ?? 'Contact our team.',
		) );
	}
}
