<?php
/**
 * Amenities Manager
 *
 * Manages amenities taxonomy and display preferences
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Amenities_Manager {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'register_taxonomy'));
        add_action('amenity_add_form_fields', array($this, 'add_amenity_fields'));
        add_action('amenity_edit_form_fields', array($this, 'edit_amenity_fields'));
        add_action('created_amenity', array($this, 'save_amenity_fields'));
        add_action('edited_amenity', array($this, 'save_amenity_fields'));
        
        // Customize admin columns
        add_filter('manage_edit-amenity_columns', array($this, 'amenity_columns'));
        add_filter('manage_amenity_custom_column', array($this, 'amenity_column_content'), 10, 3);
    }
    
    /**
     * Register Amenities taxonomy
     */
    public function register_taxonomy() {
        $labels = array(
            'name' => __('Amenities', 'hostaway-integration'),
            'singular_name' => __('Amenity', 'hostaway-integration'),
            'menu_name' => __('Amenities', 'hostaway-integration'),
            'all_items' => __('All Amenities', 'hostaway-integration'),
            'edit_item' => __('Edit Amenity', 'hostaway-integration'),
            'view_item' => __('View Amenity', 'hostaway-integration'),
            'update_item' => __('Update Amenity', 'hostaway-integration'),
            'add_new_item' => __('Add New Amenity', 'hostaway-integration'),
            'new_item_name' => __('New Amenity Name', 'hostaway-integration'),
            'search_items' => __('Search Amenities', 'hostaway-integration'),
        );
        
        $args = array(
            'labels' => $labels,
            'hierarchical' => false,
            'public' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'amenity'),
            'show_in_rest' => true,
        );
        
        register_taxonomy('amenity', 'property', $args);
    }
    
    /**
     * Add custom fields to amenity add form
     */
    public function add_amenity_fields() {
        ?>
        <div class="form-field term-icon-wrap">
            <label for="amenity-icon"><?php _e('Icon', 'hostaway-integration'); ?></label>
            <input type="text" id="amenity-icon" name="amenity_icon" value="" />
            <p class="description"><?php _e('Font Awesome icon class (e.g., fa-wifi) OR image URL (PNG/SVG)', 'hostaway-integration'); ?></p>
        </div>
        <div class="form-field term-custom-icon-wrap">
            <label for="amenity-custom-icon"><?php _e('Custom Icon Upload', 'hostaway-integration'); ?></label>
            <input type="hidden" id="amenity-custom-icon" name="amenity_custom_icon" value="" />
            <input type="button" class="button upload-icon-button" value="<?php _e('Upload Icon', 'hostaway-integration'); ?>" />
            <div class="icon-preview" style="margin-top: 10px; display: none;"></div>
            <p class="description"><?php _e('Upload a custom PNG or SVG icon (will override icon class)', 'hostaway-integration'); ?></p>
        </div>
        <?php
    }
    
    /**
     * Add custom fields to amenity edit form
     */
    public function edit_amenity_fields($term) {
        $icon = get_term_meta($term->term_id, 'amenity_icon', true);
        $custom_icon = get_term_meta($term->term_id, 'amenity_custom_icon', true);
        $category = get_term_meta($term->term_id, 'amenity_category', true);
        ?>
        <tr class="form-field term-icon-wrap">
            <th scope="row">
                <label for="amenity-icon"><?php _e('Icon', 'hostaway-integration'); ?></label>
            </th>
            <td>
                <input type="text" id="amenity-icon" name="amenity_icon" value="<?php echo esc_attr($icon); ?>" />
                <p class="description"><?php _e('Font Awesome icon class (e.g., fa-wifi) OR image URL (PNG/SVG)', 'hostaway-integration'); ?></p>
            </td>
        </tr>
        <tr class="form-field term-custom-icon-wrap">
            <th scope="row">
                <label for="amenity-custom-icon"><?php _e('Custom Icon Upload', 'hostaway-integration'); ?></label>
            </th>
            <td>
                <input type="hidden" id="amenity-custom-icon" name="amenity_custom_icon" value="<?php echo esc_attr($custom_icon); ?>" />
                <input type="button" class="button upload-icon-button" value="<?php _e('Upload Icon', 'hostaway-integration'); ?>" />
                <div class="icon-preview" style="margin-top: 10px; <?php echo $custom_icon ? '' : 'display: none;'; ?>">
                    <?php if ($custom_icon): ?>
                        <img src="<?php echo esc_url($custom_icon); ?>" alt="Icon Preview" style="max-width: 50px; max-height: 50px;">
                    <?php endif; ?>
                </div>
                <p class="description"><?php _e('Upload a custom PNG or SVG icon (will override icon class)', 'hostaway-integration'); ?></p>
            </td>
        </tr>
        <?php
    }
    
    /**
     * Save amenity custom fields
     */
    public function save_amenity_fields($term_id) {
        if (isset($_POST['amenity_icon'])) {
            update_term_meta($term_id, 'amenity_icon', sanitize_text_field($_POST['amenity_icon']));
        }
        
        if (isset($_POST['amenity_custom_icon'])) {
            update_term_meta($term_id, 'amenity_custom_icon', esc_url_raw($_POST['amenity_custom_icon']));
        }
    }
    
    /**
     * Customize amenity columns
     */
    public function amenity_columns($columns) {
        // Remove description column
        unset($columns['description']);
        
        // Add icon column before posts
        $new_columns = array();
        foreach ($columns as $key => $value) {
            if ($key === 'posts') {
                $new_columns['icon'] = __('Icon', 'hostaway-integration');
            }
            $new_columns[$key] = $value;
        }
        
        return $new_columns;
    }
    
    /**
     * Custom column content
     */
    public function amenity_column_content($content, $column_name, $term_id) {
        if ($column_name === 'icon') {
            $custom_icon = get_term_meta($term_id, 'amenity_custom_icon', true);
            $fa_icon = get_term_meta($term_id, 'amenity_icon', true);
            
            if ($custom_icon) {
                return '<img src="' . esc_url($custom_icon) . '" alt="Icon" style="max-width: 30px; max-height: 30px;" />';
            } elseif ($fa_icon) {
                return '<i class="' . esc_attr($fa_icon) . '"></i>';
            }
            
            return '—';
        }
        
        return $content;
    }
    
    /**
     * Get amenities grouped by category
     */
    public function get_amenities_by_category($post_id = null) {
        $terms = get_terms(array(
            'taxonomy' => 'amenity',
            'hide_empty' => false,
        ));
        
        if (is_wp_error($terms) || empty($terms)) {
            return array();
        }
        
        $grouped = array();
        
        foreach ($terms as $term) {
            // No category grouping - just add to 'all' category
            $category = 'all';
            
            if (!isset($grouped[$category])) {
                $grouped[$category] = array();
            }
            
            // Check for custom icon first
            $custom_icon = get_term_meta($term->term_id, 'amenity_custom_icon', true);
            $icon = $custom_icon ? $custom_icon : get_term_meta($term->term_id, 'amenity_icon', true);
            
            $grouped[$category][] = array(
                'name' => $term->name, // Only name, no ID
                'icon' => $icon,
                'custom_icon' => !empty($custom_icon), // Flag to know if it's an image
            );
        }
        
        return $grouped;
    }
    
    /**
     * Get display preferences
     */
    public function get_display_amenities() {
        $option = get_option('hostaway_amenities_display', array());
        
        // Convert to names if needed (handle both IDs and names)
        if (!empty($option) && is_array($option)) {
            // Check if first element is numeric (IDs) or string (names)
            if (is_numeric($option[0])) {
                // Convert IDs to names
                $names = array();
                foreach ($option as $id) {
                    $term = get_term($id, 'amenity');
                    if ($term && !is_wp_error($term)) {
                        $names[] = $term->name;
                    }
                }
                return $names;
            }
        }
        
        return $option;
    }
    
    /**
     * Update display preferences
     */
    public function update_display_amenities($amenity_names) {
        // Store as names, not IDs
        update_option('hostaway_amenities_display', array_map('sanitize_text_field', $amenity_names));
    }
}
