<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_FAQ_Accordion extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_faq_accordion'; }
	public function get_title() { return __( 'I&G Questions Answered (FAQs)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-accordion'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'FAQ Heading, Items & CTA', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'FAQS' ) );
		$this->add_control( 'title', array( 'label' => 'Heading', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Questions, answered' ) );

		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'q', array( 'label' => 'Question', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'How do I book a course?' ) );
		$repeater->add_control( 'a', array( 'label' => 'Answer', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Choose a course, pick a session, and pay securely online.' ) );

		$this->add_control( 'faqs', array(
			'label'   => __( 'FAQ Items', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $repeater->get_controls(),
			'default' => array(
				array( 'q' => 'How do I book a course?', 'a' => "Choose a course, pick a session (or instant access for pre-recorded courses), enter participant details and pay securely online. You'll get a booking reference straight away." ),
				array( 'q' => 'Do I receive a certificate?', 'a' => 'Yes — accredited completion certificates are issued immediately upon passing the assessment or completing your session.' ),
				array( 'q' => 'Can I book training for my whole team?', 'a' => 'Yes. Create a Business Manager account to add employees, assign courses and monitor completion from one dashboard.' ),
				array( 'q' => 'What do I need for live online training?', 'a' => 'A laptop, tablet or desktop with internet connection, webcam and audio. Your live link arrives automatically after booking.' ),
			),
		) );

		$this->add_control( 'cta_title', array( 'label' => 'Bottom CTA Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ready to Take the Next Step?' ) );
		$this->add_control( 'cta_sub', array( 'label' => 'Bottom CTA Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Start learning today — or talk to us about training for your whole team.' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_faq_accordion( array(
			'kicker'    => $s['kicker'] ?? 'FAQS',
			'title'     => $s['title'] ?? 'Questions, answered',
			'cta_title' => $s['cta_title'] ?? 'Ready to Take the Next Step?',
			'cta_sub'   => $s['cta_sub'] ?? 'Start learning today — or talk to us about training for your whole team.',
			'faqs'      => ! empty( $s['faqs'] ) ? $s['faqs'] : array(),
		) );
	}
}
