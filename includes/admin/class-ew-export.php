<?php
/**
 * Export functionality
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Export {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_export_page' ) );
        add_action( 'admin_init', array( $this, 'handle_export' ) );
    }

    /**
     * Add export submenu page
     */
    public function add_export_page() {
        add_submenu_page(
            'edit.php?post_type=ew_enrollment',
            __( 'Exportar Registros', 'enrollment-workshop' ),
            __( 'Exportar CSV', 'enrollment-workshop' ),
            'manage_options',
            'ew-export',
            array( $this, 'render_export_page' )
        );
    }

    /**
     * Render the export page
     */
    public function render_export_page() {
        // Get enrollments for the filter (limited, most recent first)
        $enrollments = get_posts( array(
            'post_type'      => 'ew_enrollment',
            'posts_per_page' => 100,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'post_status'    => 'publish',
        ) );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Exportar Registros', 'enrollment-workshop' ); ?></h1>

            <form method="post" action="">
                <?php wp_nonce_field( 'ew_export_nonce', 'ew_export_nonce' ); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="enrollment_id"><?php esc_html_e( 'Filtrar por Matrícula', 'enrollment-workshop' ); ?></label>
                        </th>
                        <td>
                            <select name="enrollment_id" id="enrollment_id">
                                <option value=""><?php esc_html_e( '— Todas las matrículas —', 'enrollment-workshop' ); ?></option>
                                <?php foreach ( $enrollments as $enrollment ) : ?>
                                    <option value="<?php echo esc_attr( $enrollment->ID ); ?>">
                                        <?php echo esc_html( $enrollment->post_title ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <input type="submit" name="ew_export" class="button button-primary" value="<?php esc_attr_e( 'Descargar CSV', 'enrollment-workshop' ); ?>" />
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * Handle CSV export
     */
    public function handle_export() {
        if ( ! isset( $_POST['ew_export'] ) ) {
            return;
        }

        if ( ! isset( $_POST['ew_export_nonce'] ) || ! wp_verify_nonce( $_POST['ew_export_nonce'], 'ew_export_nonce' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $enrollment_id = isset( $_POST['enrollment_id'] ) ? intval( $_POST['enrollment_id'] ) : 0;

        // Build base query args
        $args = array(
            'post_type'      => 'ew_registration',
            'post_status'    => 'publish',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        );

        if ( $enrollment_id ) {
            $args['meta_query'] = array(
                array(
                    'key'   => '_ew_enrollment_id',
                    'value' => $enrollment_id,
                ),
            );
        }

        // Set headers for CSV download
        $filename = 'registros-matricula-' . date( 'Y-m-d' ) . '.csv';
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=' . $filename );

        // Create output stream
        $output = fopen( 'php://output', 'w' );

        // Add BOM for Excel UTF-8 compatibility
        fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

        // Add header row
        fputcsv( $output, array(
            __( 'Estudiante', 'enrollment-workshop' ),
            __( 'Cédula Estudiante', 'enrollment-workshop' ),
            __( 'Curso', 'enrollment-workshop' ),
            __( 'Matrícula', 'enrollment-workshop' ),
            __( 'Encargado', 'enrollment-workshop' ),
            __( 'Cédula Encargado', 'enrollment-workshop' ),
            __( 'Email Encargado', 'enrollment-workshop' ),
            __( 'Fecha de Registro', 'enrollment-workshop' ),
        ) );

        // Process in batches to avoid memory exhaustion
        $batch_size = 100;
        $offset     = 0;

        while ( true ) {
            $args['posts_per_page'] = $batch_size;
            $args['offset']         = $offset;

            $registrations = get_posts( $args );

            if ( empty( $registrations ) ) {
                break;
            }

            // Prefetch meta and related posts for this batch
            $reg_ids     = wp_list_pluck( $registrations, 'ID' );
            update_meta_cache( 'post', $reg_ids );

            $related_ids = array();
            foreach ( $reg_ids as $reg_id ) {
                $cid = get_post_meta( $reg_id, '_ew_course_id', true );
                $eid = get_post_meta( $reg_id, '_ew_enrollment_id', true );
                if ( $cid ) {
                    $related_ids[] = (int) $cid;
                }
                if ( $eid ) {
                    $related_ids[] = (int) $eid;
                }
            }
            $related_ids = array_unique( array_filter( $related_ids ) );
            if ( ! empty( $related_ids ) ) {
                _prime_post_caches( $related_ids, false, false );
            }

            // Write rows
            foreach ( $registrations as $registration ) {
                $reg_enrollment_id = get_post_meta( $registration->ID, '_ew_enrollment_id', true );
                $course_id         = get_post_meta( $registration->ID, '_ew_course_id', true );
                $enrollment_post   = $reg_enrollment_id ? get_post( $reg_enrollment_id ) : null;
                $course            = $course_id ? get_post( $course_id ) : null;
                $reg_date          = get_post_meta( $registration->ID, '_ew_registration_date', true );

                fputcsv( $output, array(
                    get_post_meta( $registration->ID, '_ew_student_name', true ),
                    get_post_meta( $registration->ID, '_ew_student_cedula', true ),
                    $course ? $course->post_title : '',
                    $enrollment_post ? $enrollment_post->post_title : '',
                    get_post_meta( $registration->ID, '_ew_guardian_name', true ),
                    get_post_meta( $registration->ID, '_ew_guardian_cedula', true ),
                    get_post_meta( $registration->ID, '_ew_guardian_email', true ),
                    $reg_date ? date_i18n( 'Y-m-d H:i:s', strtotime( $reg_date ) ) : '',
                ) );
            }

            // If fewer results than batch size, we're done
            if ( count( $registrations ) < $batch_size ) {
                break;
            }

            $offset += $batch_size;

            // Free memory from this batch
            foreach ( $registrations as $registration ) {
                clean_post_cache( $registration->ID );
            }
        }

        fclose( $output );
        exit;
    }
}
