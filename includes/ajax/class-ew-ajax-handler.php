<?php
/**
 * AJAX Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class EW_Ajax_Handler
{

    /**
     * Constructor
     */
    public function __construct()
    {
        add_action('wp_ajax_ew_submit_enrollment', array($this, 'handle_enrollment'));
        add_action('wp_ajax_nopriv_ew_submit_enrollment', array($this, 'handle_enrollment'));
        add_action('wp_ajax_ew_search_students', array($this, 'search_students'));
        add_action('wp_ajax_nopriv_ew_search_students', array($this, 'search_students'));
        add_action('wp_ajax_ew_refresh_nonce', array($this, 'refresh_nonce'));
        add_action('wp_ajax_nopriv_ew_refresh_nonce', array($this, 'refresh_nonce'));
    }

    /**
     * Refresh nonce for long-lived frontend forms
     */
    public function refresh_nonce()
    {
        wp_send_json_success(array(
            'nonce' => wp_create_nonce('ew_enrollment_nonce'),
        ));
    }

    /**
     * Handle student search via AJAX
     */
    public function search_students()
    {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ew_enrollment_nonce')) {
            wp_send_json_error(array('message' => __('Error de seguridad.', 'enrollment-workshop')));
        }

        $enrollment_id = isset($_POST['enrollment_id']) ? intval($_POST['enrollment_id']) : 0;
        $search_term = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';

        if (!$enrollment_id) {
            wp_send_json_error(array('message' => __('Matrícula no especificada.', 'enrollment-workshop')));
        }

        // Get students from enrollment
        $students = get_post_meta($enrollment_id, '_ew_students', true);
        if (!is_array($students)) {
            $students = array();
        }

        // Get already registered cedulas (cached with transient)
        $cache_key = 'ew_registered_cedulas_' . $enrollment_id;
        $registered_cedulas = get_transient($cache_key);

        if (false === $registered_cedulas) {
            $registered = get_posts(array(
                'post_type'      => 'ew_registration',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'post_status'    => 'publish',
                'meta_query'     => array(
                    array(
                        'key'   => '_ew_enrollment_id',
                        'value' => $enrollment_id,
                    ),
                ),
            ));

            $registered_cedulas = array();
            if (!empty($registered)) {
                update_meta_cache('post', $registered);
                foreach ($registered as $reg_id) {
                    $cedula = get_post_meta($reg_id, '_ew_student_cedula', true);
                    if ($cedula) {
                        $registered_cedulas[] = $cedula;
                    }
                }
            }

            set_transient($cache_key, $registered_cedulas, 5 * MINUTE_IN_SECONDS);
        }

        // Use a hashmap for O(1) lookups instead of in_array O(n)
        $registered_map = array_flip($registered_cedulas);

        // Filter students by search term and exclude already registered
        $results = array();
        $search_lower = mb_strtolower($search_term);
        $max_results = 20;

        foreach ($students as $student) {
            if (count($results) >= $max_results) {
                break;
            }

            if (empty($student['cedula'])) {
                continue;
            }

            // Skip already registered students
            if (isset($registered_map[$student['cedula']])) {
                continue;
            }

            // Match by name or cedula
            $name_lower = mb_strtolower($student['name']);
            $cedula_lower = mb_strtolower($student['cedula']);

            if (
                empty($search_term) ||
                mb_strpos($name_lower, $search_lower) !== false ||
                mb_strpos($cedula_lower, $search_lower) !== false
            ) {
                $results[] = array(
                    'cedula' => $student['cedula'],
                    'name' => $student['name'],
                    'label' => $student['name'] . ' (' . $student['cedula'] . ')',
                );
            }
        }

        wp_send_json_success(array('students' => $results));
    }

    /**
     * Handle enrollment submission
     */
    public function handle_enrollment()
    {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ew_enrollment_nonce')) {
            wp_send_json_error(array(
                'message' => __('Error de seguridad. Por favor recargue la página e intente nuevamente.', 'enrollment-workshop'),
            ));
        }

        // Get and validate required fields
        $enrollment_id = isset($_POST['enrollment_id']) ? intval($_POST['enrollment_id']) : 0;
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        $student_cedula = isset($_POST['student_cedula']) ? sanitize_text_field($_POST['student_cedula']) : '';
        $guardian_name = isset($_POST['guardian_name']) ? sanitize_text_field($_POST['guardian_name']) : '';
        $guardian_cedula = isset($_POST['guardian_cedula']) ? sanitize_text_field($_POST['guardian_cedula']) : '';
        $guardian_email = isset($_POST['guardian_email']) ? sanitize_email($_POST['guardian_email']) : '';

        // Validate required fields
        if (!$enrollment_id || !$course_id || !$student_cedula || !$guardian_name || !$guardian_cedula || !$guardian_email) {
            wp_send_json_error(array(
                'message' => __('Por favor complete todos los campos requeridos.', 'enrollment-workshop'),
            ));
        }

        // Validate email
        if (!is_email($guardian_email)) {
            wp_send_json_error(array(
                'message' => __('Por favor ingrese un email válido.', 'enrollment-workshop'),
            ));
        }

        // Verify enrollment exists
        $enrollment = get_post($enrollment_id);
        if (!$enrollment || $enrollment->post_type !== 'ew_enrollment') {
            wp_send_json_error(array(
                'message' => __('Matrícula no encontrada.', 'enrollment-workshop'),
            ));
        }

        // Check date range
        $start_date = get_post_meta($enrollment_id, '_ew_start_date', true);
        $end_date = get_post_meta($enrollment_id, '_ew_end_date', true);
        $now = current_time('mysql');

        if ($start_date && strtotime($now) < strtotime($start_date)) {
            wp_send_json_error(array(
                'message' => __('El período de matrícula aún no ha comenzado.', 'enrollment-workshop'),
            ));
        }

        if ($end_date && strtotime($now) > strtotime($end_date)) {
            wp_send_json_error(array(
                'message' => __('El período de matrícula ha finalizado.', 'enrollment-workshop'),
            ));
        }

        // Verify course is in enrollment's course list
        $courses = get_post_meta($enrollment_id, '_ew_courses', true);
        if (!is_array($courses) || !in_array($course_id, $courses)) {
            wp_send_json_error(array(
                'message' => __('Este curso no está habilitado para esta matrícula.', 'enrollment-workshop'),
            ));
        }

        // Verify student is in the enrollment's student list
        $students = get_post_meta($enrollment_id, '_ew_students', true);
        if (!is_array($students)) {
            $students = array();
        }

        $student_data = null;
        foreach ($students as $student) {
            if (isset($student['cedula']) && $student['cedula'] === $student_cedula) {
                $student_data = $student;
                break;
            }
        }

        if (!$student_data) {
            wp_send_json_error(array(
                'message' => __('El estudiante seleccionado no está habilitado para esta matrícula.', 'enrollment-workshop'),
            ));
        }

        // Verify guardian cedula matches authorized cedula
        $autorizado = isset($student_data['autorizado']) ? $student_data['autorizado'] : '';
        if (!empty($autorizado) && $autorizado !== $guardian_cedula) {
            wp_send_json_error(array(
                'message' => __('La cédula que has ingresado no coincide con la cédula de la persona autorizada para matricular a este estudiante.', 'enrollment-workshop'),
            ));
        }

        // Acquire a MySQL named lock to prevent race conditions (duplicate enrollments).
        // If two requests arrive simultaneously for the same student, one will wait.
        global $wpdb;
        $lock_name = 'ew_enroll_' . $enrollment_id . '_' . substr(md5($student_cedula), 0, 16);
        $lock_acquired = $wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s, 5)", $lock_name));

        if (!$lock_acquired) {
            wp_send_json_error(array(
                'message' => __('El servidor está ocupado, por favor intente nuevamente.', 'enrollment-workshop'),
            ));
        }

        // Check if student is already enrolled in ANY course for this enrollment
        $existing = get_posts(array(
            'post_type' => 'ew_registration',
            'posts_per_page' => 1,
            'post_status' => 'publish',
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => '_ew_enrollment_id',
                    'value' => $enrollment_id,
                ),
                array(
                    'key' => '_ew_student_cedula',
                    'value' => $student_cedula,
                ),
            ),
        ));

        if (!empty($existing)) {
            $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock_name));
            wp_send_json_error(array(
                'message' => __('Este estudiante ya está matriculado en esta matrícula.', 'enrollment-workshop'),
            ));
        }

        // Check course capacity
        if (!EW_Capacity::has_available_spots($enrollment_id, $course_id)) {
            $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock_name));
            wp_send_json_error(array(
                'message' => __('No hay cupos disponibles para este curso.', 'enrollment-workshop'),
            ));
        }

        // Create the registration with all meta in a single operation
        $registration_id = wp_insert_post(array(
            'post_type'   => 'ew_registration',
            'post_title'  => $student_data['name'],
            'post_status' => 'publish',
            'meta_input'  => array(
                '_ew_enrollment_id'    => $enrollment_id,
                '_ew_student_name'     => $student_data['name'],
                '_ew_student_cedula'   => $student_cedula,
                '_ew_course_id'        => $course_id,
                '_ew_guardian_name'    => $guardian_name,
                '_ew_guardian_cedula'  => $guardian_cedula,
                '_ew_guardian_email'   => $guardian_email,
                '_ew_registration_date' => current_time('mysql'),
            ),
        ));

        // Release lock after insert
        $wpdb->get_var($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $lock_name));

        if (is_wp_error($registration_id)) {
            wp_send_json_error(array(
                'message' => __('Error al crear el registro. Por favor intente nuevamente.', 'enrollment-workshop'),
            ));
        }

        // Invalidate capacity and search caches
        EW_Capacity::invalidate_count_cache($enrollment_id, $course_id);
        delete_transient('ew_registered_cedulas_' . $enrollment_id);


        // Queue confirmation email to guardian (sent via WP Cron)
        $this->queue_confirmation_email($registration_id);

        wp_send_json_success(array(
            'message' => __('Matrícula realizada exitosamente. Por favor revise su correo electrónico, le hemos enviado un correo de confirmación.', 'enrollment-workshop'),
        ));
    }

    /**
     * Queue confirmation email to be sent via WP Cron.
     *
     * @param int $registration_id Registration post ID.
     */
    private function queue_confirmation_email($registration_id)
    {
        wp_schedule_single_event(time(), 'ew_send_queued_email', array($registration_id));
        spawn_cron();
    }

    /**
     * Process a queued confirmation email (called by WP Cron).
     *
     * @param int $registration_id Registration post ID.
     */
    public static function process_queued_email($registration_id)
    {
        $registration = get_post($registration_id);
        if (!$registration || $registration->post_type !== 'ew_registration') {
            return;
        }

        $to             = get_post_meta($registration_id, '_ew_guardian_email', true);
        $guardian_name   = get_post_meta($registration_id, '_ew_guardian_name', true);
        $student_name    = get_post_meta($registration_id, '_ew_student_name', true);
        $student_cedula  = get_post_meta($registration_id, '_ew_student_cedula', true);
        $course_id       = get_post_meta($registration_id, '_ew_course_id', true);
        $enrollment_id   = get_post_meta($registration_id, '_ew_enrollment_id', true);

        if (!$to || !$student_name) {
            return;
        }

        // Skip test emails
        if (strpos($to, 'test.com') !== false) {
            return;
        }

        $course_title     = get_the_title($course_id);
        $enrollment_title = get_the_title($enrollment_id);

        $subject = sprintf(
            /* translators: %s: student name */
            __('Confirmación de Matrícula - %s', 'enrollment-workshop'),
            $student_name
        );

        $instance = new self();
        $message = $instance->build_email_html(array(
            'guardian_name'    => $guardian_name,
            'student_name'    => $student_name,
            'student_cedula'  => $student_cedula,
            'course_title'    => $course_title,
            'enrollment_title' => $enrollment_title,
        ));

        $headers = array('Content-Type: text/html; charset=UTF-8');

        $data = array(
            'guardian_email' => $to,
            'guardian_name'  => $guardian_name,
            'student_name'   => $student_name,
            'student_cedula' => $student_cedula,
            'course_id'      => $course_id,
            'enrollment_id'  => $enrollment_id,
            'registration_id' => $registration_id,
        );

        /** This filter is documented in class-ew-ajax-handler.php */
        $email_args = apply_filters('ew_confirmation_email_args', array(
            'to'      => $to,
            'subject' => $subject,
            'message' => $message,
            'headers' => $headers,
        ), $data);

        wp_mail(
            $email_args['to'],
            $email_args['subject'],
            $email_args['message'],
            $email_args['headers']
        );
    }

    /**
     * Build HTML email content
     *
     * @param array $data Email data.
     * @return string HTML email content.
     */
    private function build_email_html($data)
    {
        // Get site logo (cached to avoid DB queries on every email)
        $logo_url = get_transient('ew_email_logo_url');
        if (false === $logo_url) {
            $logo_url = '';
            $custom_logo_id = get_theme_mod('custom_logo');
            if ($custom_logo_id) {
                $logo_url = wp_get_attachment_image_url($custom_logo_id, 'medium');
                if (!$logo_url) {
                    $logo_url = '';
                }
            }
            set_transient('ew_email_logo_url', $logo_url, DAY_IN_SECONDS);
        }

        // Variables available in the template
        $site_name        = get_bloginfo('name');
        $site_url         = home_url();
        $date             = wp_date(get_option('date_format') . ' ' . get_option('time_format'));
        $guardian_name    = $data['guardian_name'];
        $student_name     = $data['student_name'];
        $student_cedula   = $data['student_cedula'];
        $course_title     = $data['course_title'];
        $enrollment_title = $data['enrollment_title'];

        // Look for template in theme first, then plugin
        $template = locate_template('enrollment-workshop/email/enrollment-confirmation.php');
        if (!$template) {
            $template = EW_PLUGIN_DIR . 'templates/email/enrollment-confirmation.php';
        }

        /**
         * Filter the email template path
         *
         * @param string $template Template path.
         * @param array  $data     Email data.
         */
        $template = apply_filters('ew_email_template_path', $template, $data);

        ob_start();
        include $template;
        return ob_get_clean();
    }
}
