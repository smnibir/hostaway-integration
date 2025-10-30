<?php
/**
 * Property Post Type
 *
 * Registers and manages the Property custom post type
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Property_Post_Type {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_filter('manage_property_posts_columns', array($this, 'add_custom_columns'));
        add_action('manage_property_posts_custom_column', array($this, 'render_custom_columns'), 10, 2);
        add_filter('manage_edit-property_sortable_columns', array($this, 'make_columns_sortable'));
    }
    
    /**
     * Register Property post type
     */
    public function register_post_type() {
        $labels = array(
            'name' => __('Properties', 'hostaway-integration'),
            'singular_name' => __('Property', 'hostaway-integration'),
            'menu_name' => __('Properties', 'hostaway-integration'),
            'name_admin_bar' => __('Property', 'hostaway-integration'),
            'add_new' => __('Add New', 'hostaway-integration'),
            'add_new_item' => __('Add New Property', 'hostaway-integration'),
            'new_item' => __('New Property', 'hostaway-integration'),
            'edit_item' => __('Edit Property', 'hostaway-integration'),
            'view_item' => __('View Property', 'hostaway-integration'),
            'all_items' => __('All Properties', 'hostaway-integration'),
            'search_items' => __('Search Properties', 'hostaway-integration'),
            'not_found' => __('No properties found.', 'hostaway-integration'),
            'not_found_in_trash' => __('No properties found in Trash.', 'hostaway-integration'),
        );
        
        $args = array(
            'labels' => $labels,
            'description' => __('Hostaway property listings', 'hostaway-integration'),
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'property'),
            'capability_type' => 'post',
            'has_archive' => true,
            'hierarchical' => false,
            'menu_position' => 20,
            'menu_icon' => 'dashicons-building',
            'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'),
            'show_in_rest' => true,
        );
        
        register_post_type('property', $args);
    }
    
    /**
     * Add custom columns to admin list
     */
    public function add_custom_columns($columns) {
        $new_columns = array();
        
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            
            if ($key === 'title') {
                $new_columns['featured_image'] = __('Featured Image', 'hostaway-integration');
            }
        }
        
        return $new_columns;
    }
    
    /**
     * Render custom column content
     */
    public function render_custom_columns($column, $post_id) {
        switch ($column) {
            case 'featured_image':
                if (has_post_thumbnail($post_id)) {
                    echo get_the_post_thumbnail($post_id, array(50, 50));
                } else {
                    echo '<span class="dashicons dashicons-format-image"></span>';
                }
                break;
        }
    }
    
    /**
     * Make columns sortable
     */
    public function make_columns_sortable($columns) {
        return $columns;
    }
}
