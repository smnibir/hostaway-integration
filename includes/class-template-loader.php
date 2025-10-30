<?php
/**
 * Template Loader
 *
 * Loads custom templates for property post type
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Template_Loader {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_filter('single_template', array($this, 'load_single_property_template'));
        add_filter('archive_template', array($this, 'load_archive_template'));
    }
    
    /**
     * Load single property template
     */
    public function load_single_property_template($template) {
        if (is_singular('property')) {
            $custom_template = HOSTAWAY_PLUGIN_DIR . 'public/templates/single-property-template.php';
            
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Load archive template
     */
    public function load_archive_template($template) {
        if (is_post_type_archive('property')) {
            $custom_template = HOSTAWAY_PLUGIN_DIR . 'public/templates/archive-property-template.php';
            
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        
        return $template;
    }
}
