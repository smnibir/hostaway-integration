<?php
/**
 * Shortcodes
 *
 * Handles all frontend shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Shortcodes {
    
    /**
     * API Handler instance
     */
    private $api_handler;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_handler = new Hostaway_API_Handler();
        
        add_shortcode('hostaway_search', array($this, 'render_search_form'));
        add_shortcode('hostaway_properties', array($this, 'render_properties_archive'));
        
        // AJAX handlers
        add_action('wp_ajax_hostaway_get_properties', array($this, 'ajax_get_properties'));
        add_action('wp_ajax_nopriv_hostaway_get_properties', array($this, 'ajax_get_properties'));
        add_action('wp_ajax_hostaway_get_price_details', array($this, 'ajax_get_price_details'));
        add_action('wp_ajax_nopriv_hostaway_get_price_details', array($this, 'ajax_get_price_details'));
        add_action('wp_ajax_hostaway_get_availability', array($this, 'ajax_get_availability'));
        add_action('wp_ajax_nopriv_hostaway_get_availability', array($this, 'ajax_get_availability'));
    }
    
    /**
     * Render search form shortcode
     */
    public function render_search_form($atts) {
        $atts = shortcode_atts(array(), $atts);
        
        ob_start();
        include HOSTAWAY_PLUGIN_DIR . 'public/templates/search-form.php';
        return ob_get_clean();
    }
    
    /**
     * Render properties archive shortcode
     */
    public function render_properties_archive($atts) {
        $atts = shortcode_atts(array(
            'per_page' => 15,
        ), $atts);
        
        // Get URL parameters
        $location = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : '';
        $checkin = isset($_GET['checkin']) ? sanitize_text_field($_GET['checkin']) : '';
        $checkout = isset($_GET['checkout']) ? sanitize_text_field($_GET['checkout']) : '';
        $guests = isset($_GET['guests']) ? intval($_GET['guests']) : 0;
        $amenities = isset($_GET['amenities']) ? array_map('sanitize_text_field', explode(',', $_GET['amenities'])) : array();
        
        ob_start();
        include HOSTAWAY_PLUGIN_DIR . 'public/templates/property-archive.php';
        return ob_get_clean();
    }
    
    /**
     * Get properties via AJAX
     */
    public function ajax_get_properties() {
        check_ajax_referer('hostaway_nonce', 'nonce');
        
        $location = isset($_POST['location']) ? sanitize_text_field($_POST['location']) : '';
        $checkin = isset($_POST['checkin']) ? sanitize_text_field($_POST['checkin']) : '';
        $checkout = isset($_POST['checkout']) ? sanitize_text_field($_POST['checkout']) : '';
        $guests = isset($_POST['guests']) ? intval($_POST['guests']) : 0;
        
        // Handle amenities - can be JSON array or comma-separated string
        $amenities = array();
        if (isset($_POST['amenities'])) {
            if (is_array($_POST['amenities'])) {
                $amenities = array_map('sanitize_text_field', $_POST['amenities']);
            } else {
                $decoded = json_decode($_POST['amenities'], true);
                $amenities = is_array($decoded) ? array_map('sanitize_text_field', $decoded) : array();
            }
        }
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 15;
        $show_map = isset($_POST['show_map']) ? (bool)$_POST['show_map'] : false;
        
        $args = array(
            'post_type' => 'property',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'post_status' => 'publish',
        );
        
        // Location filter
        if (!empty($location) && $location !== 'all') {
            $args['meta_query'][] = array(
                'key' => '_hostaway_city',
                'value' => $location,
                'compare' => 'LIKE',
            );
        }
        
        // Guests filter
        if ($guests > 0) {
            $args['meta_query'][] = array(
                'key' => '_hostaway_person_capacity',
                'value' => $guests,
                'compare' => '>=',
                'type' => 'NUMERIC',
            );
        }
        
        // Amenities filter - use name instead of ID
        if (!empty($amenities) && is_array($amenities) && count($amenities) > 0) {
            // Ensure we have tax_query array
            if (!isset($args['tax_query'])) {
                $args['tax_query'] = array();
            }
            
            // Filter out empty values
            $amenities = array_filter($amenities);
            
            if (!empty($amenities)) {
                $args['tax_query'][] = array(
                    'taxonomy' => 'amenity',
                    'field' => 'name',
                    'terms' => $amenities,
                    'operator' => 'AND' // Use AND to require all selected amenities
                );
            }
        }
        
        // Availability filter (basic - would need more complex logic for full calendar)
        if (!empty($checkin) && !empty($checkout)) {
            // This would require checking calendar data
            // For now, we'll just filter by basic criteria
        }
        
        if (!empty($args['meta_query'])) {
            $args['meta_query']['relation'] = 'AND';
        }
        
        $query = new WP_Query($args);
        
        $properties = array();
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $property = $this->prepare_property_data(get_the_ID(), $checkin, $checkout, $guests);
                if ($property) {
                    $properties[] = $property;
                }
            }
            wp_reset_postdata();
        }
        
        wp_send_json_success(array(
            'properties' => $properties,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $page,
        ));
    }
    
    /**
     * Prepare property data for output
     */
    public function prepare_property_data($post_id, $checkin = '', $checkout = '', $guests = 0) {
        $listing_id = get_post_meta($post_id, '_hostaway_listing_id', true);
        
        if (empty($listing_id)) {
            return false;
        }
        
        $images = json_decode(get_post_meta($post_id, '_hostaway_images', true), true);
        if (empty($images) || !is_array($images)) {
            $images = array();
        }
        
        // Get base price - handle both numeric and string values
        $base_price_meta = get_post_meta($post_id, '_hostaway_price', true);
        error_log('DEBUG: Base price meta for post ' . $post_id . ': ' . print_r($base_price_meta, true));
        
        $base_price = 0;
        
        if (!empty($base_price_meta)) {
            // Convert to float safely
            if (is_numeric($base_price_meta)) {
                $base_price = floatval($base_price_meta);
            } elseif (is_string($base_price_meta) && is_numeric($base_price_meta)) {
                $base_price = floatval($base_price_meta);
            }
        }
        
        error_log('DEBUG: Parsed base price: ' . $base_price);
        
        $price = $base_price;
        $price_label = '';
        
        // Get real-time price if dates provided
        if (!empty($checkin) && !empty($checkout) && $guests > 0) {
            // Standardize: checkin = start_date, checkout = end_date
            $price_details = $this->api_handler->get_listing_price_details($listing_id, $checkin, $checkout, $guests);
            if (!is_wp_error($price_details) && isset($price_details['result']['totalPrice'])) {
                $price = floatval($price_details['result']['totalPrice']);
                $cleaning_fee = floatval(get_post_meta($post_id, '_hostaway_cleaning_fee', true));
                if ($cleaning_fee > 0) {
                    $price += $cleaning_fee;
                }
                $nights = $this->calculate_nights($checkin, $checkout);
                $price_label = '£' . number_format($price, 2) . ' Total';
            } else {
                // Fallback to base price if API call fails
                $price = $base_price;
                $price_label = $base_price > 0 ? '£' . number_format($base_price, 2) . ' /Night' : '';
            }
        } else {
            // Default: show base price per night
            $price = $base_price;
            $price_label = $base_price > 0 ? '£' . number_format($base_price, 2) . ' /Night' : '';
        }
        
        error_log('DEBUG: Final price_label: ' . $price_label);
        
        // Build search params for URL
        $search_params = '';
        if (!empty($checkin) || !empty($checkout) || !empty($guests)) {
            $params = array();
            if (!empty($checkin)) $params['checkin'] = $checkin;
            if (!empty($checkout)) $params['checkout'] = $checkout;
            if (!empty($guests)) $params['guests'] = $guests;
            $search_params = http_build_query($params);
        }
        
        return array(
            'id' => $post_id,
            'listing_id' => $listing_id,
            'title' => get_the_title($post_id),
            'permalink' => get_permalink($post_id),
            'featured_image' => get_the_post_thumbnail_url($post_id, 'large'),
            'images' => $images,
            'city' => get_post_meta($post_id, '_hostaway_city', true),
            'country' => get_post_meta($post_id, '_hostaway_country', true),
            'guests' => get_post_meta($post_id, '_hostaway_person_capacity', true),
            'bedrooms' => get_post_meta($post_id, '_hostaway_bedrooms', true),
            'bathrooms' => get_post_meta($post_id, '_hostaway_bathrooms', true),
            'beds' => get_post_meta($post_id, '_hostaway_beds', true),
            'price' => $price,
            'price_label' => $price_label,
            'search_params' => $search_params,
            'lat' => get_post_meta($post_id, '_hostaway_lat', true),
            'lng' => get_post_meta($post_id, '_hostaway_lng', true),
        );
    }
    
    /**
     * AJAX handler for price details
     */
    public function ajax_get_price_details() {
        check_ajax_referer('hostaway_nonce', 'nonce');
        
        $listing_id = isset($_POST['listing_id']) ? intval($_POST['listing_id']) : 0;
        $checkin = isset($_POST['checkin']) ? sanitize_text_field($_POST['checkin']) : '';
        $checkout = isset($_POST['checkout']) ? sanitize_text_field($_POST['checkout']) : '';
        $guests = isset($_POST['guests']) ? intval($_POST['guests']) : 1;
        
        if (empty($listing_id) || empty($checkin) || empty($checkout)) {
            wp_send_json_error();
        }
        
        $price_details = $this->api_handler->get_listing_price_details($listing_id, $checkin, $checkout, $guests);
        
        if (is_wp_error($price_details)) {
            wp_send_json_error();
        }
        
        wp_send_json_success($price_details);
    }
    
    /**
     * AJAX handler for availability
     */
    public function ajax_get_availability() {
        check_ajax_referer('hostaway_nonce', 'nonce');
        
        $listing_id = isset($_POST['listing_id']) ? intval($_POST['listing_id']) : 0;
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
        
        if (empty($listing_id) || empty($start_date) || empty($end_date)) {
            wp_send_json_error();
        }
        
        $availability = $this->api_handler->get_listing_calendar($listing_id, $start_date, $end_date);
        
        if (is_wp_error($availability)) {
            wp_send_json_error();
        }
        
        wp_send_json_success($availability);
    }
    
    /**
     * Calculate number of nights
     */
    private function calculate_nights($checkin, $checkout) {
        $checkin_date = new DateTime($checkin);
        $checkout_date = new DateTime($checkout);
        $interval = $checkin_date->diff($checkout_date);
        return $interval->days;
    }
    
    /**
     * Get all unique cities from properties
     */
    public function get_cities() {
        global $wpdb;
        
        $cities = $wpdb->get_col("
            SELECT DISTINCT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_hostaway_city' 
            AND meta_value != ''
            ORDER BY meta_value ASC
        ");
        
        return $cities ? $cities : array();
    }
}
