<?php
/**
 * Sync Manager
 *
 * Handles synchronization of properties from Hostaway API
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Sync_Manager {
    
    /**
     * API Handler instance
     */
    private $api_handler;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_handler = new Hostaway_API_Handler();
        
        add_action('hostaway_daily_sync', array($this, 'sync_properties'));
        add_action('wp_ajax_hostaway_sync_now', array($this, 'ajax_sync_properties'));
        add_action('wp_ajax_hostaway_get_sync_status', array($this, 'ajax_get_sync_status'));
    }
    
    /**
     * Sync all properties
     */
    public function sync_properties($clear_cache = true) {
        if ($clear_cache) {
            $this->api_handler->clear_cache('listings');
        }
        
        $listings = $this->api_handler->get_listings();
        
        if (is_wp_error($listings)) {
            error_log('Hostaway Sync Error: ' . $listings->get_error_message());
            return array('success' => false, 'message' => $listings->get_error_message());
        }
        
        if (!isset($listings['result']) || !is_array($listings['result'])) {
            return array('success' => false, 'message' => 'No listings found');
        }
        
        $synced = 0;
        $updated = 0;
        $created = 0;
        
        foreach ($listings['result'] as $listing) {
            $result = $this->sync_single_property($listing['id']);
            
            if ($result['success']) {
                $synced++;
                if ($result['created']) {
                    $created++;
                } else {
                    $updated++;
                }
            }
        }
        
        // Extract and sync amenities
        $this->sync_amenities_from_listings($listings['result']);
        
        // Update last sync timestamp
        update_option('hostaway_last_sync', current_time('mysql'));
        
        // Reschedule next sync based on interval setting
        $sync_interval = get_option('hostaway_sync_interval', 24);
        wp_clear_scheduled_hook('hostaway_daily_sync');
        $next_time = time() + ($sync_interval * HOUR_IN_SECONDS);
        wp_schedule_single_event($next_time, 'hostaway_daily_sync');
        
        return array(
            'success' => true,
            'synced' => $synced,
            'created' => $created,
            'updated' => $updated,
            'message' => sprintf(
                __('Synced %d properties (%d created, %d updated)', 'hostaway-integration'),
                $synced,
                $created,
                $updated
            )
        );
    }
    
    /**
     * Sync single property
     */
    public function sync_single_property($listing_id) {
        $listing_detail = $this->api_handler->get_listing($listing_id);
        
        if (is_wp_error($listing_detail) || !isset($listing_detail['result'])) {
            return array('success' => false);
        }
        
        $listing = $listing_detail['result'];
        
        // Find existing post by Hostaway ID
        $existing_posts = get_posts(array(
            'post_type' => 'property',
            'meta_key' => '_hostaway_listing_id',
            'meta_value' => $listing['id'],
            'posts_per_page' => 1,
            'post_status' => 'any'
        ));
        
        $post_data = array(
            'post_title' => sanitize_text_field($listing['name']),
            'post_content' => wp_kses_post($listing['description'] ?? ''),
            'post_type' => 'property',
            'post_status' => 'publish',
        );
        
        if (!empty($existing_posts)) {
            $post_data['ID'] = $existing_posts[0]->ID;
            $post_id = wp_update_post($post_data);
            $created = false;
        } else {
            $post_id = wp_insert_post($post_data);
            $created = true;
        }
        
        if (is_wp_error($post_id)) {
            return array('success' => false);
        }
        
        // Store all listing data as post meta
        $this->store_listing_meta($post_id, $listing);
        
        // Set featured image
        if (!empty($listing['listingImages']) && is_array($listing['listingImages'])) {
            $first_image = reset($listing['listingImages']);
            if (!empty($first_image['url'])) {
                $this->set_featured_image($post_id, $first_image['url']);
            }
        }
        
        // Sync amenities as taxonomy terms
        if (!empty($listing['listingAmenities']) && is_array($listing['listingAmenities'])) {
            error_log('=== STARTING AMENITY SYNC ===');
            error_log('Listing amenity data: ' . print_r($listing['listingAmenities'], true));
            
            $term_ids = array();
            
            // Process each listing amenity
            foreach ($listing['listingAmenities'] as $listing_amenity) {
                error_log('--- Processing listing amenity: ' . print_r($listing_amenity, true));
                
                // Try to get name from listing data first (if includeResources=1 was used)
                if (isset($listing_amenity['name']) && !empty($listing_amenity['name'])) {
                    $amenity_name = trim($listing_amenity['name']);
                    error_log('Found name in listing data: ' . $amenity_name);
                    
                    // Validate the name
                    if (!is_numeric($amenity_name) && 
                        !ctype_digit($amenity_name) &&
                        strlen($amenity_name) >= 3 &&
                        preg_match('/^[A-Za-z]/', $amenity_name)) {
                        
                        // Check if term exists by name
                        $existing_term = get_term_by('name', $amenity_name, 'amenity');
                        
                        if (!$existing_term || is_wp_error($existing_term)) {
                            // Create new term with name only
                            $term = wp_insert_term($amenity_name, 'amenity');
                            if (is_wp_error($term)) {
                                error_log('Error creating term: ' . $term->get_error_message());
                                continue;
                            }
                            $term_id = isset($term['term_id']) ? $term['term_id'] : 0;
                        } else {
                            $term_id = $existing_term->term_id;
                        }
                        
                        if ($term_id > 0) {
                            $term_ids[] = $term_id;
                            error_log('Added amenity: ' . $amenity_name . ' (Term ID: ' . $term_id . ')');
                        }
                    } else {
                        error_log('Invalid name format: ' . $amenity_name);
                    }
                }
                // If no name in listing data, try API lookup
                elseif (isset($listing_amenity['amenityId'])) {
                    error_log('No name in listing, fetching from API for ID: ' . $listing_amenity['amenityId']);
                    
                    // Fetch from API
                    $all_amenities = $this->api_handler->get_amenities();
                    
                    if (!is_wp_error($all_amenities) && isset($all_amenities['result'])) {
                        foreach ($all_amenities['result'] as $amenity) {
                            if (isset($amenity['id']) && $amenity['id'] == $listing_amenity['amenityId']) {
                                $amenity_name = isset($amenity['name']) ? trim($amenity['name']) : '';
                                error_log('Found name from API: ' . $amenity_name);
                                
                                // Validate
                                if (!empty($amenity_name) &&
                                    !is_numeric($amenity_name) && 
                                    !ctype_digit($amenity_name) &&
                                    strlen($amenity_name) >= 3 &&
                                    preg_match('/^[A-Za-z]/', $amenity_name)) {
                                    
                                    // Check if term exists by name
                                    $existing_term = get_term_by('name', $amenity_name, 'amenity');
                                    
                                    if (!$existing_term || is_wp_error($existing_term)) {
                                        // Create new term with name only
                                        $term = wp_insert_term($amenity_name, 'amenity');
                                        if (is_wp_error($term)) {
                                            error_log('Error creating term: ' . $term->get_error_message());
                                            continue;
                                        }
                                        $term_id = isset($term['term_id']) ? $term['term_id'] : 0;
                                    } else {
                                        $term_id = $existing_term->term_id;
                                    }
                                    
                                    if ($term_id > 0) {
                                        $term_ids[] = $term_id;
                                        
                                        // Store metadata
                                        if (isset($amenity['category'])) {
                                            update_term_meta($term_id, 'amenity_category', $amenity['category']);
                                        }
                                        if (isset($amenity['icon'])) {
                                            update_term_meta($term_id, 'amenity_icon', $amenity['icon']);
                                        }
                                        
                                        error_log('Added amenity from API: ' . $amenity_name . ' (Term ID: ' . $term_id . ')');
                                    }
                                }
                                break;
                            }
                        }
                    }
                }
            }
            
            // Set all amenities for this property
            if (!empty($term_ids)) {
                wp_set_object_terms($post_id, $term_ids, 'amenity', false); // false = replace all
                error_log('Set ' . count($term_ids) . ' amenities for property ' . $post_id);
            } else {
                error_log('No valid amenities found for property ' . $post_id);
            }
        }
        
        return array('success' => true, 'created' => $created, 'post_id' => $post_id);
    }
    
    /**
     * Store listing meta data
     */
    private function store_listing_meta($post_id, $listing) {
        $meta_fields = array(
            'id' => '_hostaway_listing_id',
            'name' => '_hostaway_name',
            'description' => '_hostaway_description',
            'houseRules' => '_hostaway_house_rules',
            'city' => '_hostaway_city',
            'address' => '_hostaway_address',
            'country' => '_hostaway_country',
            'lat' => '_hostaway_lat',
            'lng' => '_hostaway_lng',
            'personCapacity' => '_hostaway_person_capacity',
            'bedroomsNumber' => '_hostaway_bedrooms',
            'bathroomsNumber' => '_hostaway_bathrooms',
            'bedsNumber' => '_hostaway_beds',
            'checkInTimeStart' => '_hostaway_checkin_start',
            'checkInTimeEnd' => '_hostaway_checkin_end',
            'checkOutTime' => '_hostaway_checkout',
            'minNights' => '_hostaway_min_nights',
            'maxNights' => '_hostaway_max_nights',
            'cleaningFee' => '_hostaway_cleaning_fee',
            'priceForExtraPerson' => '_hostaway_price_extra_person',
            'cancellationPolicy' => '_hostaway_cancellation_policy',
            'cancellationPolicyId' => '_hostaway_cancellation_policy_id',
            'roomType' => '_hostaway_room_type',
            'bathroomType' => '_hostaway_bathroom_type',
            'squareMeters' => '_hostaway_square_meters',
            'averageReviewRating' => '_hostaway_avg_rating',
            'starRating' => '_hostaway_star_rating',
        );
        
        foreach ($meta_fields as $listing_key => $meta_key) {
            if (isset($listing[$listing_key])) {
                update_post_meta($post_id, $meta_key, $listing[$listing_key]);
            }
        }
        
        // Store base price if available (from 'price' or 'basePrice' field)
        if (!empty($listing['price'])) {
            update_post_meta($post_id, '_hostaway_price', floatval($listing['price']));
        } elseif (!empty($listing['basePrice'])) {
            update_post_meta($post_id, '_hostaway_price', floatval($listing['basePrice']));
        }
        
        // Store arrays as JSON
        if (!empty($listing['listingImages'])) {
            update_post_meta($post_id, '_hostaway_images', json_encode($listing['listingImages']));
        }
        
        if (!empty($listing['listingBedTypes'])) {
            update_post_meta($post_id, '_hostaway_bed_types', json_encode($listing['listingBedTypes']));
        }
        
        // Store amenities
        if (!empty($listing['listingAmenities'])) {
            update_post_meta($post_id, '_hostaway_listing_amenities', json_encode($listing['listingAmenities']));
        }
        
        // Store contact info if available
        if (isset($listing['contactName'])) {
            update_post_meta($post_id, '_hostaway_contact_name', $listing['contactName']);
        }
        if (isset($listing['contactEmail'])) {
            update_post_meta($post_id, '_hostaway_contact_email', $listing['contactEmail']);
        }
        if (isset($listing['contactPhone'])) {
            update_post_meta($post_id, '_hostaway_contact_phone', $listing['contactPhone']);
        }
    }
    
    /**
     * Set featured image from URL
     */
    private function set_featured_image($post_id, $image_url) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        // Check if image already exists
        $existing_id = get_post_meta($post_id, '_hostaway_featured_image_id', true);
        if ($existing_id) {
            $existing_url = wp_get_attachment_url($existing_id);
            if ($existing_url && $existing_url === $image_url) {
                set_post_thumbnail($post_id, $existing_id);
                return;
            }
        }
        
        $tmp = download_url($image_url);
        if (is_wp_error($tmp)) {
            return;
        }
        
        $file_array = array(
            'name' => basename($image_url),
            'tmp_name' => $tmp
        );
        
        $id = media_handle_sideload($file_array, $post_id);
        
        if (is_wp_error($id)) {
            @unlink($tmp);
            return;
        }
        
        set_post_thumbnail($post_id, $id);
        update_post_meta($post_id, '_hostaway_featured_image_id', $id);
    }
    
    /**
     * Sync property amenities as taxonomy terms
     */
    private function sync_property_amenities($post_id, $amenities) {
        // This method is replaced by the new logic in sync_single_property
        // Keeping for backwards compatibility but it won't be used
        return true;
    }
    
    /**
     * Sync amenities from listings
     */
    private function sync_amenities_from_listings($listings) {
        // This method is no longer used - amenities are now synced via the /amenities API
        // during sync_single_property. Keeping method for compatibility but it does nothing.
        error_log('sync_amenities_from_listings called but disabled - amenities now synced per property');
        return true;
    }
    
    /**
     * AJAX handler for manual sync
     */
    public function ajax_sync_properties() {
        check_ajax_referer('hostaway_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'hostaway-integration')));
        }
        
        $result = $this->sync_properties();
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * AJAX handler for sync status
     */
    public function ajax_get_sync_status() {
        check_ajax_referer('hostaway_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }
        
        $last_sync = get_option('hostaway_last_sync', '');
        
        wp_send_json_success(array(
            'last_sync' => $last_sync,
            'formatted' => $last_sync ? human_time_diff(strtotime($last_sync), current_time('timestamp')) . ' ago' : __('Never', 'hostaway-integration')
        ));
    }
}
