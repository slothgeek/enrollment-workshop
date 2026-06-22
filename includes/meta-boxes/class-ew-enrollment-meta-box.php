<?php
/**
 * Enrollment Meta Box
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Enrollment_Meta_Box {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_ew_enrollment', array( $this, 'save_meta_box' ) );
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'ew_enrollment_details',
            __( 'Detalles de la Matrícula', 'enrollment-workshop' ),
            array( $this, 'render_meta_box' ),
            'ew_enrollment',
            'normal',
            'high'
        );

        add_meta_box(
            'ew_enrollment_shortcode',
            __( 'Shortcode', 'enrollment-workshop' ),
            array( $this, 'render_shortcode_box' ),
            'ew_enrollment',
            'side',
            'default'
        );
    }

    /**
     * Render the shortcode meta box
     */
    public function render_shortcode_box( $post ) {
        if ( $post->post_status === 'auto-draft' ) {
            echo '<p>' . esc_html__( 'Guarde la matrícula para obtener el shortcode.', 'enrollment-workshop' ) . '</p>';
            return;
        }

        $shortcode = sprintf( '[ew_enrollment_button enrollment_id="%d"]', $post->ID );
        ?>
        <p><?php esc_html_e( 'Copie este shortcode y péguelo en la página del curso de LearnPress:', 'enrollment-workshop' ); ?></p>
        <input type="text" value="<?php echo esc_attr( $shortcode ); ?>" readonly class="widefat" onclick="this.select();" />
        <?php
    }

    /**
     * Render meta box
     */
    public function render_meta_box( $post ) {
        wp_nonce_field( 'ew_enrollment_meta_box', 'ew_enrollment_nonce' );

        $start_date = get_post_meta( $post->ID, '_ew_start_date', true );
        $end_date   = get_post_meta( $post->ID, '_ew_end_date', true );
        $students   = get_post_meta( $post->ID, '_ew_students', true );
        $courses    = get_post_meta( $post->ID, '_ew_courses', true );
        $quotas     = get_post_meta( $post->ID, '_ew_course_quotas', true );
        $self_enrollment = get_post_meta( $post->ID, '_ew_self_enrollment', true );

        if ( ! is_array( $students ) ) {
            $students = array();
        }
        if ( ! is_array( $courses ) ) {
            $courses = array();
        }
        if ( ! is_array( $quotas ) ) {
            $quotas = array();
        }

        // Get LearnPress courses (limited to 200, ordered by title)
        $lp_courses = get_posts( array(
            'post_type'      => 'lp_course',
            'posts_per_page' => 200,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'post_status'    => 'publish',
        ) );

        // If there are selected courses not in the result, fetch them separately
        if ( ! empty( $courses ) ) {
            $fetched_ids = wp_list_pluck( $lp_courses, 'ID' );
            $missing_ids = array_diff( $courses, $fetched_ids );
            if ( ! empty( $missing_ids ) ) {
                $missing_courses = get_posts( array(
                    'post_type'      => 'lp_course',
                    'post__in'       => $missing_ids,
                    'posts_per_page' => count( $missing_ids ),
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                    'post_status'    => 'any',
                ) );
                $lp_courses = array_merge( $missing_courses, $lp_courses );
            }
        }
        ?>
        <div class="ew-meta-box">
            <div class="ew-field">
                <label for="ew_start_date"><?php esc_html_e( 'Fecha de Inicio', 'enrollment-workshop' ); ?></label>
                <input type="datetime-local" id="ew_start_date" name="ew_start_date" value="<?php echo esc_attr( $start_date ); ?>" class="widefat" />
            </div>

            <div class="ew-field">
                <label for="ew_end_date"><?php esc_html_e( 'Fecha de Fin', 'enrollment-workshop' ); ?></label>
                <input type="datetime-local" id="ew_end_date" name="ew_end_date" value="<?php echo esc_attr( $end_date ); ?>" class="widefat" />
            </div>

            <div class="ew-field">
                <label>
                    <input type="checkbox" name="ew_self_enrollment" value="1" <?php checked( $self_enrollment, '1' ); ?> />
                    <?php esc_html_e( 'Modo auto-matrícula', 'enrollment-workshop' ); ?>
                </label>
                <p class="description">
                    <?php esc_html_e( 'El estudiante se matricula por su cuenta. Asegúrese de registrar la cédula del estudiante en el campo "Autorizado" de la lista.', 'enrollment-workshop' ); ?>
                </p>
            </div>

            <div class="ew-field">
                <label><?php esc_html_e( 'Cursos de LearnPress', 'enrollment-workshop' ); ?></label>
                <div class="ew-courses-list">
                    <?php if ( empty( $lp_courses ) ) : ?>
                        <p class="description"><?php esc_html_e( 'No se encontraron cursos de LearnPress.', 'enrollment-workshop' ); ?></p>
                    <?php else : ?>
                        <?php foreach ( $lp_courses as $course ) : ?>
                            <?php
                            $lp_max = EW_Capacity::get_max_students( $course->ID );
                            $quota_placeholder = $lp_max > 0
                                ? sprintf( __( 'LearnPress: %d', 'enrollment-workshop' ), $lp_max )
                                : __( 'LearnPress: Ilimitado', 'enrollment-workshop' );
                            ?>
                            <div class="ew-course-row">
                                <label class="ew-checkbox-label">
                                    <input type="checkbox" name="ew_courses[]" value="<?php echo esc_attr( $course->ID ); ?>" <?php checked( in_array( $course->ID, $courses ) ); ?> />
                                    <?php echo esc_html( $course->post_title . ' ('.$course->ID.')' ); ?>
                                </label>
                                <label class="ew-course-quota">
                                    <?php esc_html_e( 'Cupo:', 'enrollment-workshop' ); ?>
                                    <input type="number" name="ew_course_quotas[<?php echo esc_attr( $course->ID ); ?>]" value="<?php echo esc_attr( ! empty( $quotas[ $course->ID ] ) ? $quotas[ $course->ID ] : '' ); ?>" min="1" step="1" placeholder="<?php echo esc_attr( $quota_placeholder ); ?>" />
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <p class="description"><?php esc_html_e( 'Si el cupo se deja vacío, se usará el cupo del curso definido en LearnPress.', 'enrollment-workshop' ); ?></p>
            </div>

            <div class="ew-field">
                <label><?php esc_html_e( 'Estudiantes Habilitados', 'enrollment-workshop' ); ?></label>

                <div class="ew-csv-import">
                    <p class="description"><?php esc_html_e( 'Importe estudiantes desde un archivo CSV con 3 columnas: Nombre, Cédula, Cédula Autorizado', 'enrollment-workshop' ); ?></p>
                    <div class="ew-csv-import-row">
                        <input type="file" id="ew-csv-file" accept=".csv" />
                        <button type="button" class="button" id="ew-import-csv"><?php esc_html_e( 'Importar CSV', 'enrollment-workshop' ); ?></button>
                        <span class="ew-csv-status"></span>
                    </div>
                    <div class="ew-csv-options">
                        <label>
                            <input type="checkbox" id="ew-csv-has-header" checked />
                            <?php esc_html_e( 'El archivo tiene encabezado (primera fila)', 'enrollment-workshop' ); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="ew-csv-replace" />
                            <?php esc_html_e( 'Reemplazar lista existente', 'enrollment-workshop' ); ?>
                        </label>
                    </div>
                </div>

                <div class="ew-students-header">
                    <span class="ew-header-name"><?php esc_html_e( 'Nombre', 'enrollment-workshop' ); ?></span>
                    <span class="ew-header-cedula"><?php esc_html_e( 'Cédula Estudiante', 'enrollment-workshop' ); ?></span>
                    <span class="ew-header-autorizado"><?php esc_html_e( 'Cédula Autorizado', 'enrollment-workshop' ); ?></span>
                    <span class="ew-header-actions"></span>
                </div>
                <div id="ew-students-repeater">
                    <?php if ( ! empty( $students ) ) : ?>
                        <?php foreach ( $students as $index => $student ) : ?>
                            <div class="ew-student-row">
                                <input type="text" name="ew_students[<?php echo esc_attr( $index ); ?>][name]" value="<?php echo esc_attr( $student['name'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Nombre del estudiante', 'enrollment-workshop' ); ?>" />
                                <input type="text" name="ew_students[<?php echo esc_attr( $index ); ?>][cedula]" value="<?php echo esc_attr( $student['cedula'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Cédula estudiante', 'enrollment-workshop' ); ?>" />
                                <input type="text" name="ew_students[<?php echo esc_attr( $index ); ?>][autorizado]" value="<?php echo esc_attr( $student['autorizado'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Cédula autorizado', 'enrollment-workshop' ); ?>" />
                                <button type="button" class="button ew-remove-student"><?php esc_html_e( 'Eliminar', 'enrollment-workshop' ); ?></button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="button button-secondary" id="ew-add-student"><?php esc_html_e( 'Añadir Estudiante', 'enrollment-workshop' ); ?></button>
            </div>
        </div>

        <script type="text/template" id="ew-student-template">
            <div class="ew-student-row">
                <input type="text" name="ew_students[{{index}}][name]" value="" placeholder="<?php esc_attr_e( 'Nombre del estudiante', 'enrollment-workshop' ); ?>" />
                <input type="text" name="ew_students[{{index}}][cedula]" value="" placeholder="<?php esc_attr_e( 'Cédula estudiante', 'enrollment-workshop' ); ?>" />
                <input type="text" name="ew_students[{{index}}][autorizado]" value="" placeholder="<?php esc_attr_e( 'Cédula autorizado', 'enrollment-workshop' ); ?>" />
                <button type="button" class="button ew-remove-student"><?php esc_html_e( 'Eliminar', 'enrollment-workshop' ); ?></button>
            </div>
        </script>
        <?php
    }

    /**
     * Save meta box data
     */
    public function save_meta_box( $post_id ) {
        if ( ! isset( $_POST['ew_enrollment_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( $_POST['ew_enrollment_nonce'], 'ew_enrollment_meta_box' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save dates
        if ( isset( $_POST['ew_start_date'] ) ) {
            update_post_meta( $post_id, '_ew_start_date', sanitize_text_field( $_POST['ew_start_date'] ) );
        }

        if ( isset( $_POST['ew_end_date'] ) ) {
            update_post_meta( $post_id, '_ew_end_date', sanitize_text_field( $_POST['ew_end_date'] ) );
        }

        // Save courses
        $courses = array();
        if ( isset( $_POST['ew_courses'] ) && is_array( $_POST['ew_courses'] ) ) {
            $courses = array_map( 'intval', $_POST['ew_courses'] );
        }
        update_post_meta( $post_id, '_ew_courses', $courses );

        // Save self enrollment
        $self_enrollment = isset( $_POST['ew_self_enrollment'] ) ? '1' : '';
        update_post_meta( $post_id, '_ew_self_enrollment', $self_enrollment );

        // Save per-course quotas (empty or 0 = use LearnPress capacity)
        $quotas = array();
        if ( isset( $_POST['ew_course_quotas'] ) && is_array( $_POST['ew_course_quotas'] ) ) {
            foreach ( $_POST['ew_course_quotas'] as $course_id => $quota ) {
                $course_id = intval( $course_id );
                $quota     = absint( $quota );
                if ( $course_id && $quota > 0 && in_array( $course_id, $courses ) ) {
                    $quotas[ $course_id ] = $quota;
                }
            }
        }
        update_post_meta( $post_id, '_ew_course_quotas', $quotas );

        // Save students
        if ( isset( $_POST['ew_students'] ) && is_array( $_POST['ew_students'] ) ) {
            $students = array();
            foreach ( $_POST['ew_students'] as $student ) {
                if ( ! empty( $student['name'] ) || ! empty( $student['cedula'] ) ) {
                    $students[] = array(
                        'name'       => sanitize_text_field( $student['name'] ?? '' ),
                        'cedula'     => sanitize_text_field( $student['cedula'] ?? '' ),
                        'autorizado' => sanitize_text_field( $student['autorizado'] ?? '' ),
                    );
                }
            }
            update_post_meta( $post_id, '_ew_students', $students );
        } else {
            update_post_meta( $post_id, '_ew_students', array() );
        }
    }
}
