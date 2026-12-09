<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class MDV_Elementor_Course_Player extends \Elementor\Widget_Base {
	public function get_name() { return 'mdv_course_player'; }
	public function get_title() { return __( 'Pre-Recorded Course Player & Quiz', 'mdv-safety' ); }
	public function get_icon() { return 'eicon-play'; }
	public function get_categories() { return array( 'mdv-safety-category' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content_section', array(
			'label' => __( 'Player Configuration', 'mdv-safety' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'heading', array(
			'label'   => __( 'Section Heading', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => __( 'Online Pre-Recorded Course & Automatic Quiz', 'mdv-safety' ),
		) );
		$this->add_control( 'course_id', array(
			'label'   => __( 'Specific Course ID (0 = auto)', 'mdv-safety' ),
			'type'    => \Elementor\Controls_Manager::NUMBER,
			'default' => 0,
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<div class="mdv-container" style="padding:40px 24px;">';
		if ( ! empty( $s['heading'] ) ) {
			echo '<h2 style="margin-bottom:20px;">' . esc_html( $s['heading'] ) . '</h2>';
		}
		echo do_shortcode( '[mdv_course_player course_id="' . intval( $s['course_id'] ) . '"]' );
		echo '</div>';
	}
}
