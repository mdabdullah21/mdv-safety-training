<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Course_Catalog extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_course_catalog'; }
	public function get_title() { return __( 'I&G Popular Courses Grid', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-posts-grid'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array(
			'label' => __( 'Catalog Settings', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'section_kicker', array( 'label' => __( 'Kicker', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'POPULAR COURSES', 'mdv-safety' ) ) );
		$this->add_control( 'section_title', array( 'label' => __( 'Section Heading', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Most-booked training', 'mdv-safety' ) ) );
		$this->add_control( 'section_sub', array( 'label' => __( 'Subtitle', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __( 'Sample courses shown for demonstration — final course details to be supplied.', 'mdv-safety' ) ) );
		$this->add_control( 'posts_count', array( 'label' => __( 'Number of Courses', 'mdv-safety' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 6 ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mdv_render_course_catalog( array(
			'section_kicker' => $s['section_kicker'] ?? 'POPULAR COURSES',
			'section_title'  => $s['section_title'] ?? 'Most-booked training',
			'section_sub'    => $s['section_sub'] ?? 'Sample courses shown for demonstration — final course details to be supplied.',
			'posts_count'    => intval( $s['posts_count'] ?: 6 ),
		) );
	}
}
