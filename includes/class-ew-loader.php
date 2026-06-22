<?php
/**
 * Plugin Loader
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Loader {

    /**
     * Initialize all components
     */
    public function init() {
        $this->load_dependencies();
        $this->init_post_types();
        $this->init_meta_boxes();
        $this->init_shortcodes();
        $this->init_ajax();
        $this->init_admin();
        $this->enqueue_assets();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once EW_PLUGIN_DIR . 'includes/class-ew-capacity.php';
        require_once EW_PLUGIN_DIR . 'includes/post-types/class-ew-enrollment-cpt.php';
        require_once EW_PLUGIN_DIR . 'includes/post-types/class-ew-student-registration-cpt.php';
        require_once EW_PLUGIN_DIR . 'includes/meta-boxes/class-ew-enrollment-meta-box.php';
        require_once EW_PLUGIN_DIR . 'includes/meta-boxes/class-ew-registration-meta-box.php';
        require_once EW_PLUGIN_DIR . 'includes/shortcodes/class-ew-enrollment-button-shortcode.php';
        require_once EW_PLUGIN_DIR . 'includes/ajax/class-ew-ajax-handler.php';
        require_once EW_PLUGIN_DIR . 'includes/admin/class-ew-export.php';
    }

    /**
     * Initialize Custom Post Types
     */
    private function init_post_types() {
        new EW_Enrollment_CPT();
        new EW_Student_Registration_CPT();
    }

    /**
     * Initialize Meta Boxes
     */
    private function init_meta_boxes() {
        new EW_Enrollment_Meta_Box();
        new EW_Registration_Meta_Box();
    }

    /**
     * Initialize Shortcodes
     */
    private function init_shortcodes() {
        new EW_Enrollment_Button_Shortcode();
    }

    /**
     * Initialize AJAX handlers
     */
    private function init_ajax() {
        new EW_Ajax_Handler();
        add_action( 'ew_send_queued_email', array( 'EW_Ajax_Handler', 'process_queued_email' ) );
    }

    /**
     * Initialize Admin pages
     */
    private function init_admin() {
        new EW_Export();
    }

    /**
     * Enqueue scripts and styles
     */
    private function enqueue_assets() {
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
    }

    /**
     * Enqueue admin assets
     */
    public function admin_assets( $hook ) {
        $screen = get_current_screen();

        if ( $screen && in_array( $screen->post_type, array( 'ew_enrollment', 'ew_registration' ), true ) ) {
            wp_enqueue_style(
                'ew-admin-css',
                EW_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                EW_VERSION
            );

            wp_enqueue_script(
                'ew-admin-js',
                EW_PLUGIN_URL . 'assets/js/admin.js',
                array( 'jquery' ),
                EW_VERSION,
                true
            );
        }
    }

    /**
     * Enqueue frontend assets (only on pages with the shortcode)
     */
    public function frontend_assets() {
        global $post;

        wp_enqueue_style(
            'ew-frontend-css',
            EW_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            EW_VERSION
        );

        wp_enqueue_script(
            'ew-frontend-js',
            EW_PLUGIN_URL . 'assets/js/frontend.js',
            array( 'jquery' ),
            EW_VERSION,
            true
        );

        wp_localize_script( 'ew-frontend-js', 'ew_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ew_enrollment_nonce' ),
            'strings'  => array(
                'error'            => __( 'Ocurrió un error. Por favor intente nuevamente.', 'enrollment-workshop' ),
                'required_fields'  => __( 'Por favor complete todos los campos requeridos.', 'enrollment-workshop' ),
                'success'          => __( 'Matrícula realizada exitosamente.', 'enrollment-workshop' ),
                'loading'          => __( 'Buscando...', 'enrollment-workshop' ),
                'no_results'       => __( 'No se encontraron estudiantes disponibles.', 'enrollment-workshop' ),
                'select_student'   => __( 'Por favor seleccione un estudiante.', 'enrollment-workshop' ),
                'clear'            => __( 'Quitar selección', 'enrollment-workshop' ),
            ),
        ) );
    }
}
