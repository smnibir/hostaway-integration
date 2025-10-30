<?php
/**
 * API Handler for Hostaway Integration
 *
 * Handles all API communications with Hostaway
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_API_Handler {
    
    /**
     * Get access token from stored credentials
     */
    private function get_access_token() {
        $token = get_option('hostaway_access_token', '');
        $token_expiry = get_option('hostaway_token_expiry', 0);
        
        // If token exists and hasn't expired, return it
        if (!empty($token) && $token_expiry > time()) {
            return $token;
        }
        
        // Otherwise, generate new token
        return $this->generate_access_token();
    }
    
    /**
     * Generate new access token
     */
    public function generate_access_token($account_id = '', $api_key = '') {
        if (empty($account_id)) {
            $account_id = get_option('hostaway_account_id', '');
        }
        
        if (empty($api_key)) {
            $api_key = get_option('hostaway_api_key', '');
        }
        
        if (empty($account_id) || empty($api_key)) {
            return false;
        }
        
        $url = HOSTAWAY_API_URL . '/accessTokens';
        
        // Hostaway expects form-urlencoded data, not JSON
        $body = array(
            'grant_type' => 'client_credentials',
            'client_id' => $account_id,
            'client_secret' => $api_key,
            'scope' => 'general'
        );
        
        $response = wp_remote_post($url, array(
            'body' => http_build_query($body),
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            error_log('Hostaway API Error: ' . $response->get_error_message());
            update_option('hostaway_last_error', $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        error_log('Hostaway API Response Code: ' . $response_code);
        error_log('Hostaway API Response Body: ' . $response_body);
        
        update_option('hostaway_last_api_response', array(
            'code' => $response_code,
            'body' => $response_body
        ));
        
        $data = json_decode($response_body, true);
        
        if (isset($data['access_token'])) {
            $expires_in = isset($data['expires_in']) ? $data['expires_in'] : 15897600; // Default 184 days
            $expiry_time = time() + $expires_in - 3600; // Subtract 1 hour for safety
            
            update_option('hostaway_access_token', $data['access_token']);
            update_option('hostaway_token_expiry', $expiry_time);
            
            error_log('Hostaway Access Token Generated Successfully');
            return $data['access_token'];
        }
        
        error_log('Hostaway Access Token Generation Failed - No token in response');
        return false;
    }
    
    /**
     * Make API request
     */
    private function make_request($endpoint, $method = 'GET', $params = array(), $body = array()) {
        $token = $this->get_access_token();
        
        if (!$token) {
            return new WP_Error('no_token', 'Access token not available');
        }
        
        $url = HOSTAWAY_API_URL . $endpoint;
        
        // Add query parameters for GET requests
        if ($method === 'GET' && !empty($params)) {
            $url = add_query_arg($params, $url);
        }
        
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ),
            'timeout' => 30
        );
        
        if ($method === 'POST' || $method === 'PUT') {
            $args['body'] = json_encode($body);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);
        
        if ($response_code >= 200 && $response_code < 300) {
            return $data;
        }
        
        return new WP_Error('api_error', 'API request failed: ' . $response_body, array('status' => $response_code));
    }
    
    /**
     * Get all listings
     */
    public function get_listings($params = array()) {
        $cache_key = 'hostaway_listings_' . md5(serialize($params));
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }
        
        $response = $this->make_request('/listings', 'GET', $params);
        
        if (!is_wp_error($response) && isset($response['result'])) {
            set_transient($cache_key, $response, HOUR_IN_SECONDS);
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Get single listing
     */
    public function get_listing($listing_id, $include_resources = true) {
        $cache_key = 'hostaway_listing_' . $listing_id . ($include_resources ? '_full' : '');
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }
        
        $params = array();
        if ($include_resources) {
            $params['includeResources'] = 1;
        }
        
        $response = $this->make_request('/listings/' . intval($listing_id), 'GET', $params);
        
        if (!is_wp_error($response) && isset($response['result'])) {
            set_transient($cache_key, $response, HOUR_IN_SECONDS);
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Get listing calendar (availability)
     */
    public function get_listing_calendar($listing_id, $start_date, $end_date) {
        $params = array(
            'startDate' => $start_date,
            'endDate' => $end_date
        );
        
        $cache_key = 'hostaway_calendar_' . $listing_id . '_' . md5($start_date . $end_date);
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }
        
        $response = $this->make_request('/listings/' . intval($listing_id) . '/calendar', 'GET', $params);
        
        if (!is_wp_error($response) && isset($response['result'])) {
            set_transient($cache_key, $response, 15 * MINUTE_IN_SECONDS); // 15 min cache for availability
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Get listing price details
     */
    public function get_listing_price_details($listing_id, $start_date, $end_date, $number_of_guests) {
        // Primary endpoint: POST with JSON body (as per Hostaway API)
        $endpoint = '/listings/' . intval($listing_id) . '/calendar/priceDetails';
        
        $body = array(
            'startingDate' => $start_date,
            'endingDate' => $end_date,
            'numberOfGuests' => intval($number_of_guests)
        );
        
        error_log('Price calculation - Endpoint: POST ' . $endpoint);
        error_log('Price calculation - Body: ' . json_encode($body));
        
        // Try POST first (primary method per Hostaway API)
        $response = $this->make_request($endpoint, 'POST', array(), $body);
        
        if (!is_wp_error($response)) {
            error_log('Price calculation - Success with POST');
            return $response;
        }
        
        error_log('Price calculation - POST failed, trying GET fallback');
        
        // Fallback: Try GET with query parameters
        $endpoints_to_try = array(
            '/listings/' . intval($listing_id) . '/calendar/priceDetails',
            '/listings/' . intval($listing_id) . '/priceDetails',
        );
        
        $params_variations = array(
            array(
                'startingDate' => $start_date,
                'endingDate' => $end_date,
                'numberOfGuests' => intval($number_of_guests)
            ),
            array(
                'startDate' => $start_date,
                'endDate' => $end_date,
                'guests' => intval($number_of_guests)
            ),
        );
        
        // Try each GET combination
        foreach ($endpoints_to_try as $get_endpoint) {
            foreach ($params_variations as $params) {
                error_log('Trying GET endpoint: ' . $get_endpoint . ' with params: ' . print_r($params, true));
                
                $response = $this->make_request($get_endpoint, 'GET', $params);
                
                if (!is_wp_error($response)) {
                    error_log('Success with GET endpoint: ' . $get_endpoint);
                    return $response;
                }
                
                error_log('Failed with error: ' . $response->get_error_message());
            }
        }
        
        error_log('All price detail endpoints failed');
        
        // Return last error
        return $response;
    }
    
    /**
     * Create reservation
     */
    public function create_reservation($reservation_data) {
        return $this->make_request('/reservations', 'POST', array(), $reservation_data);
    }
    
    /**
     * Get cancellation policy
     */
    public function get_cancellation_policy($policy_id) {
        $cache_key = 'hostaway_policy_' . $policy_id;
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }
        
        $response = $this->make_request('/cancellationPolicies/' . intval($policy_id));
        
        if (!is_wp_error($response) && isset($response['result'])) {
            set_transient($cache_key, $response, DAY_IN_SECONDS);
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Get reviews for a listing
     */
    public function get_reviews($listing_id, $params = array()) {
        $cache_key = 'hostaway_reviews_' . $listing_id . '_' . md5(serialize($params));
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }
        
        $response = $this->make_request('/listings/' . intval($listing_id) . '/reviews', 'GET', $params);
        
        if (!is_wp_error($response) && isset($response['result'])) {
            set_transient($cache_key, $response, HOUR_IN_SECONDS);
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Get all amenities
     */
    public function get_amenities() {
        $cache_key = 'hostaway_all_amenities';
        $cached = get_transient($cache_key);
        
        if ($cached !== false) {
            return $cached;
        }
        
        $response = $this->make_request('/amenities');
        
        // Log the API response for debugging
        error_log('=== AMENITIES API RESPONSE ===');
        error_log('Response: ' . print_r($response, true));
        
        if (!is_wp_error($response) && isset($response['result'])) {
            error_log('Amenities count: ' . count($response['result']));
            if (!empty($response['result'])) {
                error_log('First amenity example: ' . print_r($response['result'][0], true));
            }
            set_transient($cache_key, $response, DAY_IN_SECONDS);
            return $response;
        }
        
        error_log('Failed to get amenities - is_wp_error: ' . (is_wp_error($response) ? 'yes' : 'no'));
        if (is_wp_error($response)) {
            error_log('WP_Error: ' . $response->get_error_message());
        }
        
        return $response;
    }
    
    /**
     * Clear cache
     */
    public function clear_cache($type = 'all') {
        global $wpdb;
        
        if ($type === 'all') {
            $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_hostaway_%'");
            $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_hostaway_%'");
        } else {
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '%_transient_hostaway_' . $type . '_%'
            ));
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '%_transient_timeout_hostaway_' . $type . '_%'
            ));
        }
    }
}
