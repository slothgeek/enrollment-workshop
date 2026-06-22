<?php
/**
 * Registration Meta Box
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Registration_Meta_Box {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'ew_registration_details',
            __( 'Detalles del Registro', 'enrollment-workshop' ),
            array( $this, 'render_meta_box' ),
            'ew_registration',
            'normal',
            'high'
        );
    }

    /**
     * Render meta box (read-only)
     */
    public function render_meta_box( $post ) {
        $enrollment_id    = get_post_meta( $post->ID, '_ew_enrollment_id', true );
        $student_name     = get_post_meta( $post->ID, '_ew_student_name', true );
        $student_cedula   = get_post_meta( $post->ID, '_ew_student_cedula', true );
        $course_id        = get_post_meta( $post->ID, '_ew_course_id', true );
        $guardian_name    = get_post_meta( $post->ID, '_ew_guardian_name', true );
        $guardian_cedula  = get_post_meta( $post->ID, '_ew_guardian_cedula', true );
        $guardian_email   = get_post_meta( $post->ID, '_ew_guardian_email', true );
        $registration_date = get_post_meta( $post->ID, '_ew_registration_date', true );

        $enrollment = $enrollment_id ? get_post( $enrollment_id ) : null;
        $course     = $course_id ? get_post( $course_id ) : null;
        ?>
        <div class="ew-meta-box ew-readonly">
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Estudiante', 'enrollment-workshop' ); ?></th>
                    <td><?php echo esc_html( $student_name ); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Cédula del Estudiante', 'enrollment-workshop' ); ?></th>
                    <td><?php echo esc_html( $student_cedula ); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Curso', 'enrollment-workshop' ); ?></th>
                    <td>
                        <?php if ( $course ) : ?>
                            <a href="<?php echo esc_url( get_edit_post_link( $course_id ) ); ?>"><?php echo esc_html( $course->post_title ); ?></a>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Matrícula', 'enrollment-workshop' ); ?></th>
                    <td>
                        <?php if ( $enrollment ) : ?>
                            <a href="<?php echo esc_url( get_edit_post_link( $enrollment_id ) ); ?>"><?php echo esc_html( $enrollment->post_title ); ?></a>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Encargado', 'enrollment-workshop' ); ?></th>
                    <td><?php echo esc_html( $guardian_name ); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Cédula del Encargado', 'enrollment-workshop' ); ?></th>
                    <td><?php echo esc_html( $guardian_cedula ); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Email del Encargado', 'enrollment-workshop' ); ?></th>
                    <td><a href="mailto:<?php echo esc_attr( $guardian_email ); ?>"><?php echo esc_html( $guardian_email ); ?></a></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Fecha de Registro', 'enrollment-workshop' ); ?></th>
                    <td><?php echo esc_html( $registration_date ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $registration_date ) ) : '—' ); ?></td>
                </tr>
            </table>
        </div>
        <?php
    }
}
