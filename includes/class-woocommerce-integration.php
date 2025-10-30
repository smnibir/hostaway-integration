<?php
/**
 * WooCommerce Integration
 *
 * Handles integration with WooCommerce for booking payments
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_WooCommerce_Integration {
    
    /**
     * API Handler instance
     */
    private $api_handler;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_handler = new Hostaway_API_Handler();
        
        add_action('wp_ajax_hostaway_add_to_cart', array($this, 'ajax_add_to_cart'));
        add_action('wp_ajax_nopriv_hostaway_add_to_cart', array($this, 'ajax_add_to_cart'));
        
        add_action('woocommerce_checkout_order_processed', array($this, 'create_hostaway_reservation'), 10, 3);
        add_action('woocommerce_order_status_completed', array($this, 'handle_order_completion'), 10, 2);
        
        add_filter('woocommerce_order_item_display_meta_key', array($this, 'display_meta_key'), 10, 3);
        add_filter('woocommerce_order_item_display_meta_value', array($this, 'display_meta_value'), 10, 3);
        
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_data'), 10, 3);
        add_filter('woocommerce_get_item_data', array($this, 'display_cart_item_meta'), 10, 2);
        add_action('woocommerce_before_calculate_totals', array($this, 'update_cart_item_price'), 10, 1);
    }
    
    /**
     * Add booking data to cart item
     */
    public function add_cart_item_data($cart_item_data, $product_id, $variation_id) {
        if (isset($_POST['hostaway_listing_id'])) {
            $cart_item_data['hostaway_listing_id'] = sanitize_text_field($_POST['hostaway_listing_id']);
        }
        if (isset($_POST['hostaway_checkin'])) {
            $cart_item_data['hostaway_checkin'] = sanitize_text_field($_POST['hostaway_checkin']);
        }
        if (isset($_POST['hostaway_checkout'])) {
            $cart_item_data['hostaway_checkout'] = sanitize_text_field($_POST['hostaway_checkout']);
        }
        if (isset($_POST['hostaway_guests'])) {
            $cart_item_data['hostaway_guests'] = intval($_POST['hostaway_guests']);
        }
        if (isset($_POST['hostaway_total_price'])) {
            $cart_item_data['hostaway_total_price'] = floatval($_POST['hostaway_total_price']);
        }
        return $cart_item_data;
    }
    
    /**
     * Update cart item price based on booking data
     */
    public function update_cart_item_price($cart) {
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            if (isset($cart_item['hostaway_total_price'])) {
                $cart_item['data']->set_price($cart_item['hostaway_total_price']);
            }
        }
    }
    
    /**
     * AJAX handler to add booking to cart
     */
    public function ajax_add_to_cart() {
        error_log('AJAX Add to Cart - Received POST data: ' . print_r($_POST, true));
        
        // Check nonce
        if (!check_ajax_referer('hostaway_nonce', 'nonce', false)) {
            error_log('AJAX Add to Cart - Nonce verification failed');
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page.', 'hostaway-integration')));
        }
        
        $listing_id = isset($_POST['listing_id']) ? intval($_POST['listing_id']) : 0;
        $checkin = isset($_POST['checkin']) ? sanitize_text_field($_POST['checkin']) : '';
        $checkout = isset($_POST['checkout']) ? sanitize_text_field($_POST['checkout']) : '';
        $guests = isset($_POST['guests']) ? intval($_POST['guests']) : 1;
        $additional_fees = isset($_POST['additional_fees']) ? $_POST['additional_fees'] : array();
        
        error_log('AJAX Add to Cart - Listing ID: ' . $listing_id . ', Checkin: ' . $checkin . ', Checkout: ' . $checkout . ', Guests: ' . $guests);
        
        if (empty($listing_id) || empty($checkin) || empty($checkout)) {
            error_log('AJAX Add to Cart - Missing required fields');
            wp_send_json_error(array('message' => __('Please fill all required fields', 'hostaway-integration')));
        }
        
        // Get property post
        $property_posts = get_posts(array(
            'post_type' => 'property',
            'meta_key' => '_hostaway_listing_id',
            'meta_value' => $listing_id,
            'posts_per_page' => 1
        ));
        
        if (empty($property_posts)) {
            wp_send_json_error(array('message' => __('Property not found', 'hostaway-integration')));
        }
        
        $property = $property_posts[0];
        
        // Get price details
        error_log('AJAX Add to Cart - Getting price for listing: ' . $listing_id . ', dates: ' . $checkin . ' to ' . $checkout . ', guests: ' . $guests);
        
        $price_details = $this->api_handler->get_listing_price_details(
            $listing_id,
            $checkin,
            $checkout,
            $guests
        );
        
        if (is_wp_error($price_details)) {
            error_log('AJAX Add to Cart - Price calculation error: ' . $price_details->get_error_message());
            wp_send_json_error(array('message' => __('Unable to calculate price', 'hostaway-integration')));
        }
        
        if (!isset($price_details['result'])) {
            error_log('AJAX Add to Cart - No result in price details: ' . print_r($price_details, true));
            wp_send_json_error(array('message' => __('Unable to calculate price', 'hostaway-integration')));
        }
        
        $price_data = $price_details['result'];
        $total_price = isset($price_data['totalPrice']) ? floatval($price_data['totalPrice']) : 0;
        error_log('AJAX Add to Cart - Base total price: ' . $total_price);
        
        // Add additional fees
        $cleaning_fee = floatval(get_post_meta($property->ID, '_hostaway_cleaning_fee', true));
        if ($cleaning_fee > 0) {
            $total_price += $cleaning_fee;
        }
        
        // Add custom fees (Catering, Bedding, etc.)
        if (is_array($additional_fees)) {
            foreach ($additional_fees as $fee) {
                if (isset($fee['price'])) {
                    $nights = $this->calculate_nights($checkin, $checkout);
                    $total_price += floatval($fee['price']) * $nights;
                }
            }
        }
        
        // Create or get product
        $product_id = $this->get_or_create_booking_product($property, $checkin, $checkout);
        
        if (is_wp_error($product_id)) {
            wp_send_json_error(array('message' => $product_id->get_error_message()));
        }
        
        // Initialize WooCommerce cart if needed
        if (!class_exists('WooCommerce') || !function_exists('WC')) {
            wp_send_json_error(array('message' => __('WooCommerce is not active', 'hostaway-integration')));
        }
        
        // Ensure cart is initialized
        if (!WC()->cart) {
            WC()->cart = new WC_Cart();
        }
        
        error_log('AJAX Add to Cart - Product ID: ' . $product_id . ', Total Price: ' . $total_price);
        
        // Add to cart
        WC()->cart->empty_cart();
        $cart_item_key = WC()->cart->add_to_cart($product_id, 1, 0, array(), array(
            'hostaway_listing_id' => $listing_id,
            'hostaway_property_id' => $property->ID,
            'hostaway_checkin' => $checkin,
            'hostaway_checkout' => $checkout,
            'hostaway_guests' => $guests,
            'hostaway_price_details' => $price_data,
            'hostaway_additional_fees' => $additional_fees,
            'hostaway_total_price' => $total_price,
        ));
        
        error_log('AJAX Add to Cart - Cart item key: ' . ($cart_item_key ? $cart_item_key : 'FAILED'));
        
        if ($cart_item_key) {
            wp_send_json_success(array(
                'message' => __('Added to cart', 'hostaway-integration'),
                'cart_url' => wc_get_cart_url(),
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to add to cart', 'hostaway-integration')));
        }
    }
    
    /**
     * Get or create booking product
     */
    private function get_or_create_booking_product($property, $checkin, $checkout) {
        $product_name = sprintf(
            '%s - %s to %s',
            $property->post_title,
            date('M j, Y', strtotime($checkin)),
            date('M j, Y', strtotime($checkout))
        );
        
        // Check if product already exists
        $existing = get_posts(array(
            'post_type' => 'product',
            'title' => $product_name,
            'posts_per_page' => 1,
        ));
        
        if (!empty($existing)) {
            return $existing[0]->ID;
        }
        
        // Create new product
        $product = new WC_Product_Simple();
        $product->set_name($product_name);
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden');
        $product->set_virtual(true);
        $product->set_downloadable(false);
        $product->set_sold_individually(true);
        $product->set_manage_stock(false);
        
        $product_id = $product->save();
        
        return $product_id;
    }
    
    /**
     * Store booking data in order meta
     */
    public function store_booking_data_in_cart($cart_item_data, $product_id) {
        // This will be handled via add_to_cart method above
        return $cart_item_data;
    }
    
    /**
     * Display cart item meta
     */
    public function display_cart_item_meta($item_data, $cart_item) {
        if (isset($cart_item['hostaway_checkin'])) {
            $item_data[] = array(
                'key' => __('Check-in', 'hostaway-integration'),
                'value' => date('F j, Y', strtotime($cart_item['hostaway_checkin']))
            );
        }
        
        if (isset($cart_item['hostaway_checkout'])) {
            $item_data[] = array(
                'key' => __('Check-out', 'hostaway-integration'),
                'value' => date('F j, Y', strtotime($cart_item['hostaway_checkout']))
            );
        }
        
        if (isset($cart_item['hostaway_guests'])) {
            $item_data[] = array(
                'key' => __('Guests', 'hostaway-integration'),
                'value' => $cart_item['hostaway_guests']
            );
        }
        
        return $item_data;
    }
    
    /**
     * Create Hostaway reservation after checkout
     */
    public function create_hostaway_reservation($order_id, $data, $order) {
        foreach ($order->get_items() as $item_id => $item) {
            $listing_id = wc_get_order_item_meta($item_id, '_hostaway_listing_id', true);
            
            if (empty($listing_id)) {
                continue;
            }
            
            $checkin = wc_get_order_item_meta($item_id, '_hostaway_checkin', true);
            $checkout = wc_get_order_item_meta($item_id, '_hostaway_checkout', true);
            $guests = wc_get_order_item_meta($item_id, '_hostaway_guests', true);
            $total_price = wc_get_order_item_meta($item_id, '_hostaway_total_price', true);
            
            $reservation_data = array(
                'listingMapId' => intval($listing_id),
                'channelId' => 2000, // Direct booking
                'guestName' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                'guestEmail' => $order->get_billing_email(),
                'numberOfGuests' => intval($guests),
                'arrivalDate' => $checkin,
                'departureDate' => $checkout,
                'phone' => $order->get_billing_phone(),
                'totalPrice' => floatval($total_price),
                'isPaid' => $order->get_status() === 'completed',
            );
            
            $result = $this->api_handler->create_reservation($reservation_data);
            
            if (!is_wp_error($result) && isset($result['result']['id'])) {
                update_post_meta($order_id, '_hostaway_reservation_id', $result['result']['id']);
                wc_add_order_item_meta($item_id, '_hostaway_reservation_id', $result['result']['id']);
            }
        }
    }
    
    /**
     * Handle order completion
     */
    public function handle_order_completion($order_id, $order) {
        $reservation_id = get_post_meta($order_id, '_hostaway_reservation_id', true);
        
        if ($reservation_id) {
            // Reservation already created
            return;
        }
        
        // Create reservation if not already created
        $this->create_hostaway_reservation($order_id, array(), $order);
    }
    
    /**
     * Display meta key nicely
     */
    public function display_meta_key($display_key, $meta, $order) {
        $nice_keys = array(
            '_hostaway_checkin' => __('Check-in Date', 'hostaway-integration'),
            '_hostaway_checkout' => __('Check-out Date', 'hostaway-integration'),
            '_hostaway_guests' => __('Number of Guests', 'hostaway-integration'),
            '_hostaway_reservation_id' => __('Hostaway Reservation ID', 'hostaway-integration'),
        );
        
        if (isset($nice_keys[$display_key])) {
            return $nice_keys[$display_key];
        }
        
        return $display_key;
    }
    
    /**
     * Display meta value nicely
     */
    public function display_meta_value($display_value, $meta, $order) {
        if ($meta->key === '_hostaway_checkin' || $meta->key === '_hostaway_checkout') {
            return date('F j, Y', strtotime($display_value));
        }
        
        return $display_value;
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
}
