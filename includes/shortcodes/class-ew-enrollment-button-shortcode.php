<?php
/**
 * Enrollment Button Shortcode
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Enrollment_Button_Shortcode {

    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode( 'ew_enrollment_button', array( $this, 'render_shortcode' ) );
    }

    /**
     * Render the shortcode
     */
    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'enrollment_id' => 0,
        ), $atts, 'ew_enrollment_button' );

        $enrollment_id = intval( $atts['enrollment_id'] );

        if ( ! $enrollment_id ) {
            return $this->render_error( __( 'ID de matrícula no especificado.', 'enrollment-workshop' ) );
        }

        $enrollment = get_post( $enrollment_id );

        if ( ! $enrollment || $enrollment->post_type !== 'ew_enrollment' ) {
            return $this->render_error( __( 'Matrícula no encontrada.', 'enrollment-workshop' ) );
        }

        // Get current post (should be a LearnPress course)
        $current_post = get_queried_object();
        $course_id = 0;

        if ( $current_post && $current_post->post_type === 'lp_course' ) {
            $course_id = $current_post->ID;
        }

        // Check if we're on a LearnPress course page
        if ( ! $course_id ) {
            return $this->render_error( __( 'Este shortcode solo funciona en páginas de cursos de LearnPress.', 'enrollment-workshop' ) );
        }

        // Prime the meta cache in a single query for all subsequent get_post_meta calls
        update_meta_cache( 'post', array( $enrollment_id ) );

        // Get enrollment data (all served from cache now)
        $start_date = get_post_meta( $enrollment_id, '_ew_start_date', true );
        $end_date   = get_post_meta( $enrollment_id, '_ew_end_date', true );
        $students   = get_post_meta( $enrollment_id, '_ew_students', true );
        $courses    = get_post_meta( $enrollment_id, '_ew_courses', true );
        $self_enrollment = get_post_meta( $enrollment_id, '_ew_self_enrollment', true ) === '1';

        if ( ! is_array( $courses ) ) {
            $courses = array();
        }

        if ( ! is_array( $students ) ) {
            $students = array();
        }

        // Check if course is in the enrollment's course list
        if ( ! in_array( $course_id, $courses ) ) {
            return $this->render_error( __( 'Este curso no está habilitado para esta matrícula.', 'enrollment-workshop' ) );
        }

        // Check date range
        $now = current_time( 'mysql' );
        $is_active = true;
        $inactive_reason = '';

        if ( $start_date && strtotime( $now ) < strtotime( $start_date ) ) {
            $is_active = false;
            $inactive_reason = sprintf(
                __( 'La matrícula abre el %s.', 'enrollment-workshop' ),
                date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $start_date ) )
            );
        }

        if ( $end_date && strtotime( $now ) > strtotime( $end_date ) ) {
            $is_active = false;
            $inactive_reason = __( 'El período de matrícula ha finalizado.', 'enrollment-workshop' );
        }

        // Check capacity
        $capacity_info = EW_Capacity::get_capacity_info( $enrollment_id, $course_id );

        if ( $is_active && ! $capacity_info['has_spots'] ) {
            $is_active = false;
            $inactive_reason = __( 'No hay cupos disponibles para este curso.', 'enrollment-workshop' );
        }

        // Prepare template data
        $data = array(
            'enrollment_id'   => $enrollment_id,
            'enrollment_name' => $enrollment->post_title,
            'course_id'       => $course_id,
            'course_name'     => get_the_title( $course_id ),
            'students'        => $students,
            'is_active'       => $is_active,
            'inactive_reason' => $inactive_reason,
            'capacity'        => $capacity_info,
            'self_enrollment' => $self_enrollment,
        );

        return $this->load_template( $data );
    }

    /**
     * Render error message
     */
    private function render_error( $message ) {
        if ( current_user_can( 'manage_options' ) ) {
            return '<div class="ew-error">' . esc_html( $message ) . '</div>';
        }
        return '';
    }

    /**
     * Load the template
     */
    private function load_template( $data ) {
        ob_start();

        $template = EW_PLUGIN_DIR . 'templates/shortcode/enrollment-button.php';

        if ( file_exists( $template ) ) {
            extract( $data );
            include $template;
        }

        return ob_get_clean();
    }
}
