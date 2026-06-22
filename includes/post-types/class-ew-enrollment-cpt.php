<?php
/**
 * Enrollment Custom Post Type
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EW_Enrollment_CPT {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
    }

    /**
     * Register the Enrollment post type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => __( 'Matrículas', 'enrollment-workshop' ),
            'singular_name'         => __( 'Matrícula', 'enrollment-workshop' ),
            'menu_name'             => __( 'Matrículas', 'enrollment-workshop' ),
            'add_new'               => __( 'Añadir Nueva', 'enrollment-workshop' ),
            'add_new_item'          => __( 'Añadir Nueva Matrícula', 'enrollment-workshop' ),
            'edit_item'             => __( 'Editar Matrícula', 'enrollment-workshop' ),
            'new_item'              => __( 'Nueva Matrícula', 'enrollment-workshop' ),
            'view_item'             => __( 'Ver Matrícula', 'enrollment-workshop' ),
            'search_items'          => __( 'Buscar Matrículas', 'enrollment-workshop' ),
            'not_found'             => __( 'No se encontraron matrículas', 'enrollment-workshop' ),
            'not_found_in_trash'    => __( 'No hay matrículas en la papelera', 'enrollment-workshop' ),
            'all_items'             => __( 'Todas las Matrículas', 'enrollment-workshop' ),
        );

        $args = array(
            'labels'              => $labels,
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'menu_position'       => 26,
            'menu_icon'           => 'dashicons-welcome-learn-more',
            'supports'            => array( 'title' ),
            'has_archive'         => false,
            'rewrite'             => false,
            'capability_type'     => 'post',
            'hierarchical'        => false,
        );

        register_post_type( 'ew_enrollment', $args );
    }
}
