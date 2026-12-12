<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_About_Page extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_about_page'; }
	public function get_title() { return __( 'I&G About Us (Story, Mission, Founders, Values)', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-info-circle'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'hero_sec', array( 'label' => __( 'Page Hero', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'hero_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'ABOUT US' ) );
		$this->add_control( 'hero_title', array( 'label' => 'Headline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Initiative to Grow' ) );
		$this->add_control( 'hero_sub', array( 'label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'We believe great training changes workplaces. I&G Training Academy brings professional Health & Safety learning together in one modern, simple platform.' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'story_sec', array( 'label' => __( 'Our Story', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'story_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'OUR STORY' ) );
		$this->add_control( 'story_title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'I&G Academy – Initiative to Grow' ) );
		$this->add_control( 'story_image', array( 'label' => 'Story Photo', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => array( 'url' => MDV_THEME_URI . '/assets/images/ig_fire_safety.jpg' ) ) );
		$this->add_control( 'story_body', array(
			'label'   => 'Story Paragraphs (one per line)',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 6,
			'default' => "I&G Academy – Initiative to Grow was founded by Ismay Gambin and Greta Bondin, two professionals who share a passion for learning, personal development and empowering others.\nWith over 30 years of professional experience each, Ismay and Greta bring together extensive knowledge and expertise in leadership, management, occupational health and safety, education, human resources and business administration.\nCombining their diverse backgrounds, qualifications and practical experience, they created I&G Academy with a shared vision: to make learning accessible, engaging and meaningful, providing individuals and organisations with opportunities to develop skills, build confidence and reach their full potential.\nAt I&G Academy, we believe that growth begins with initiative and that learning is a lifelong journey. We are committed to creating a welcoming and professional learning environment where knowledge is shared, potential is nurtured and personal and professional development is encouraged.\nOur mission is simple: to inspire people to take the initiative, embrace opportunities and grow with confidence.",
		) );
		$this->add_control( 'story_tagline', array( 'label' => 'Tagline', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Take the Initiative. Embrace Growth.' ) );
		$this->add_control( 'story_cta_text', array( 'label' => 'Button Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Explore courses' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'mission_sec', array( 'label' => __( 'Mission Statement', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'mission_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'MISSION STATEMENT' ) );
		$this->add_control( 'mission_title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Our mission' ) );
		$this->add_control( 'mission_body', array(
			'label'   => 'Mission Paragraphs (one per line)',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 6,
			'default' => "Our mission is to empower adults to take initiative in their personal and professional development by providing accessible, relevant and high-quality training that enhances their knowledge, skills, confidence and career opportunities.\nThrough practical learning, professional guidance and a learner-centred approach, we strive to understand and respond to the needs of individuals, employers and the wider community. We are committed to delivering valuable training solutions that address real workplace and professional challenges, support career progression and contribute to developing a competent, adaptable and safety-conscious workforce.\nWe aim to build lasting relationships based on trust, integrity, effective communication and customer satisfaction, while continuously improving our services and maintaining high professional standards.",
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'founders_sec', array( 'label' => __( 'Founders', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'founders_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'MEET THE FOUNDERS' ) );
		$this->add_control( 'founders_title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'The people behind I&G' ) );

		$f_rep = new \Elementor\Repeater();
		$f_rep->add_control( 'initials', array( 'label' => 'Initials (if no photo)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'IG' ) );
		$f_rep->add_control( 'photo_media', array( 'label' => 'Photo (Optional)', 'type' => \Elementor\Controls_Manager::MEDIA ) );
		$f_rep->add_control( 'name', array( 'label' => 'Name', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ismay Gambin, MBA' ) );
		$f_rep->add_control( 'role', array( 'label' => 'Role', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Founder | I&G Academy – Initiative to Grow' ) );
		$f_rep->add_control( 'bio', array( 'label' => 'Bio', 'type' => \Elementor\Controls_Manager::TEXTAREA ) );
		$f_rep->add_control( 'quote', array( 'label' => 'Highlight Quote (Optional)', 'type' => \Elementor\Controls_Manager::TEXT ) );
		$this->add_control( 'founders', array(
			'label'   => __( 'Founder Cards', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $f_rep->get_controls(),
			'default' => array(
				array(
					'initials' => 'IG',
					'name'     => 'Ismay Gambin, MBA',
					'role'     => 'Founder | I&G Academy – Initiative to Grow',
					'bio'      => "With over 30 years of experience in leadership, management, occupational health and safety, and education, Ismay Gambin is passionate about empowering people through knowledge and lifelong learning.\nHolding an MBA and qualifications in occupational health and safety, workplace psychology and industrial relations, she combines extensive practical experience with a people-focused approach to professional development.\nAs Founder of I&G Academy, Ismay is committed to making learning accessible and meaningful, helping individuals and organisations develop skills, build confidence and reach their full potential.",
					'quote'    => '“Take the Initiative. Embrace Growth.”',
				),
				array(
					'initials' => 'GB',
					'name'     => 'Greta Bondin',
					'role'     => 'Co-Founder | I&G Academy – Initiative to Grow',
					'bio'      => "With over 30 years of experience in administration, HR, business operations and project coordination, Greta Bondin brings extensive professional knowledge and organisational expertise to I&G Academy.\nShe holds a BA in Management, alongside qualifications in payroll, HR administration, employment law, GDPR, and coaching and mentoring.\nAs Co-Founder, Greta oversees the Academy's administration and daily operations, ensuring a professional and welcoming experience for learners and trainers alike.\nPassionate about continuous development, she believes in creating opportunities for individuals to build confidence, develop their skills and achieve their professional goals.",
					'quote'    => '',
				),
			),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'values_sec', array( 'label' => __( 'Our Values', 'mdv-safety' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'values_kicker', array( 'label' => 'Kicker', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'OUR VALUES' ) );
		$this->add_control( 'values_title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'What we stand for' ) );

		$v_rep = new \Elementor\Repeater();
		$v_rep->add_control( 'icon', array(
			'label'   => 'Icon',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'shield-check',
			'options' => array( 'shield-check' => 'Shield', 'sprout' => 'Sprout', 'lightbulb' => 'Lightbulb', 'heart' => 'Heart' ),
		) );
		$v_rep->add_control( 'title', array( 'label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Safety first' ) );
		$v_rep->add_control( 'desc', array( 'label' => 'Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Every course is built to protect people at work.' ) );
		$this->add_control( 'values', array(
			'label'   => __( 'Value Cards', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::REPEATER,
			'fields'  => $v_rep->get_controls(),
			'default' => array(
				array( 'icon' => 'shield-check', 'title' => 'Safety first', 'desc' => 'Every course is built to protect people at work.' ),
				array( 'icon' => 'sprout', 'title' => 'Initiative to grow', 'desc' => 'We help learners and teams build lasting capability.' ),
				array( 'icon' => 'lightbulb', 'title' => 'Practical learning', 'desc' => 'Real scenarios, clear guidance, no jargon.' ),
				array( 'icon' => 'heart', 'title' => 'Supportive', 'desc' => 'Friendly trainers and help whenever you need it.' ),
			),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$founders = array();
		if ( ! empty( $s['founders'] ) ) {
			foreach ( $s['founders'] as $f ) {
				$founders[] = array(
					'initials' => $f['initials'] ?? 'IG',
					'photo'    => $f['photo_media']['url'] ?? '',
					'name'     => $f['name'] ?? '',
					'role'     => $f['role'] ?? '',
					'bio'      => $f['bio'] ?? '',
					'quote'    => $f['quote'] ?? '',
				);
			}
		}
		echo mdv_render_about_page( array(
			'hero_kicker'     => $s['hero_kicker'] ?? 'ABOUT US',
			'hero_title'      => $s['hero_title'] ?? 'Initiative to Grow',
			'hero_sub'        => $s['hero_sub'] ?? '',
			'story_kicker'    => $s['story_kicker'] ?? 'OUR STORY',
			'story_title'     => $s['story_title'] ?? '',
			'story_image'     => ! empty( $s['story_image']['url'] ) ? $s['story_image']['url'] : MDV_THEME_URI . '/assets/images/ig_fire_safety.jpg',
			'story_body'      => $s['story_body'] ?? '',
			'story_tagline'   => $s['story_tagline'] ?? '',
			'story_cta_text'  => $s['story_cta_text'] ?? 'Explore courses',
			'mission_kicker'  => $s['mission_kicker'] ?? 'MISSION STATEMENT',
			'mission_title'   => $s['mission_title'] ?? 'Our mission',
			'mission_body'    => $s['mission_body'] ?? '',
			'founders_kicker' => $s['founders_kicker'] ?? 'MEET THE FOUNDERS',
			'founders_title'  => $s['founders_title'] ?? 'The people behind I&G',
			'founders'        => $founders,
			'values_kicker'   => $s['values_kicker'] ?? 'OUR VALUES',
			'values_title'    => $s['values_title'] ?? 'What we stand for',
			'values'          => ! empty( $s['values'] ) ? $s['values'] : array(),
		) );
	}
}
