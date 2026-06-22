<?php
/**
 * Student Registration Custom Post Type
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Student_Registration_CPT {

    /**
     * Cache for prefetched related posts (courses and enrollments)
     */
    private static $related_posts_cache = array();

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_filter( 'manage_ew_registration_posts_columns', array( $this, 'add_columns' ) );
        add_action( 'manage_ew_registration_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );
        add_action( 'pre_get_posts', array( $this, 'prefetch_related_posts' ) );
    }

    /**
     * Register the Student Registration post type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => __( 'Registros', 'enrollment-workshop' ),
            'singular_name'         => __( 'Registro', 'enrollment-workshop' ),
            'menu_name'             => __( 'Registros', 'enrollment-workshop' ),
            'add_new'               => __( 'Añadir Nuevo', 'enrollment-workshop' ),
            'add_new_item'          => __( 'Añadir Nuevo Registro', 'enrollment-workshop' ),
            'edit_item'             => __( 'Ver Registro', 'enrollment-workshop' ),
            'new_item'              => __( 'Nuevo Registro', 'enrollment-workshop' ),
            'view_item'             => __( 'Ver Registro', 'enrollment-workshop' ),
            'search_items'          => __( 'Buscar Registros', 'enrollment-workshop' ),
            'not_found'             => __( 'No se encontraron registros', 'enrollment-workshop' ),
            'not_found_in_trash'    => __( 'No hay registros en la papelera', 'enrollment-workshop' ),
            'all_items'             => __( 'Todos los Registros', 'enrollment-workshop' ),
        );

        $args = array(
            'labels'              => $labels,
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => 'edit.php?post_type=ew_enrollment',
            'supports'            => array( 'title' ),
            'has_archive'         => false,
            'rewrite'             => false,
            'capability_type'     => 'post',
            'hierarchical'        => false,
            'capabilities'        => array(
                'create_posts' => 'do_not_allow',
            ),
            'map_meta_cap'        => true,
        );

        register_post_type( 'ew_registration', $args );
    }

    /**
     * Add custom columns
     */
    public function add_columns( $columns ) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = __( 'Estudiante', 'enrollment-workshop' );
        $new_columns['cedula'] = __( 'Cédula', 'enrollment-workshop' );
        $new_columns['course'] = __( 'Curso', 'enrollment-workshop' );
        $new_columns['enrollment'] = __( 'Matrícula', 'enrollment-workshop' );
        $new_columns['guardian'] = __( 'Encargado', 'enrollment-workshop' );
        $new_columns['date'] = __( 'Fecha', 'enrollment-workshop' );

        return $new_columns;
    }

    /**
     * Prefetch related posts (courses and enrollments) to avoid N+1 queries
     * when rendering admin list columns.
     */
    public function prefetch_related_posts( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() ) {
            return;
        }

        if ( $query->get( 'post_type' ) !== 'ew_registration' ) {
            return;
        }

        add_filter( 'the_posts', array( $this, 'cache_related_posts' ), 10, 2 );
    }

    /**
     * After the main query runs, batch-fetch all related courses and enrollments.
     */
    public function cache_related_posts( $posts, $query ) {
        // Remove this filter to avoid running on other queries
        remove_filter( 'the_posts', array( $this, 'cache_related_posts' ), 10 );

        if ( empty( $posts ) ) {
            return $posts;
        }

        $post_ids       = wp_list_pluck( $posts, 'ID' );
        $related_ids    = array();

        // Prime the post meta cache in one query instead of per-post
        update_meta_cache( 'post', $post_ids );

        // Collect all referenced course and enrollment IDs
        foreach ( $post_ids as $post_id ) {
            $course_id     = get_post_meta( $post_id, '_ew_course_id', true );
            $enrollment_id = get_post_meta( $post_id, '_ew_enrollment_id', true );

            if ( $course_id ) {
                $related_ids[] = (int) $course_id;
            }
            if ( $enrollment_id ) {
                $related_ids[] = (int) $enrollment_id;
            }
        }

        $related_ids = array_unique( array_filter( $related_ids ) );

        // Batch-fetch all related posts in a single query (primes WP object cache)
        if ( ! empty( $related_ids ) ) {
            _prime_post_caches( $related_ids, true, false );
        }

        return $posts;
    }

    /**
     * Render custom columns (related posts are already in WP cache)
     */
    public function render_columns( $column, $post_id ) {
        switch ( $column ) {
            case 'cedula':
                echo esc_html( get_post_meta( $post_id, '_ew_student_cedula', true ) );
                break;

            case 'course':
                $course_id = get_post_meta( $post_id, '_ew_course_id', true );
                if ( $course_id ) {
                    $course = get_post( $course_id );
                    echo $course ? esc_html( $course->post_title ) : '—';
                }
                break;

            case 'enrollment':
                $enrollment_id = get_post_meta( $post_id, '_ew_enrollment_id', true );
                if ( $enrollment_id ) {
                    $enrollment = get_post( $enrollment_id );
                    if ( $enrollment ) {
                        printf(
                            '<a href="%s">%s</a>',
                            esc_url( get_edit_post_link( $enrollment_id ) ),
                            esc_html( $enrollment->post_title )
                        );
                    }
                }
                break;

            case 'guardian':
                echo esc_html( get_post_meta( $post_id, '_ew_guardian_name', true ) );
                break;
        }
    }
}
