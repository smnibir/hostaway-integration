<?php
/**
 * Admin Settings
 *
 * Handles plugin settings page
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Admin_Settings {
    
    /**
     * API Handler instance
     */
    private $api_handler;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_handler = new Hostaway_API_Handler();
        
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_hostaway_validate_credentials', array($this, 'ajax_validate_credentials'));
        add_action('wp_ajax_hostaway_update_amenities_display', array($this, 'ajax_update_amenities_display'));
    }
    
    /**
     * Add settings page
     */
    public function add_settings_page() {
        add_options_page(
            __('Hostaway Settings', 'hostaway-integration'),
            __('Hostaway', 'hostaway-integration'),
            'manage_options',
            'hostaway-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('hostaway_settings', 'hostaway_account_id');
        register_setting('hostaway_settings', 'hostaway_api_key');
        register_setting('hostaway_settings', 'hostaway_access_token');
        register_setting('hostaway_settings', 'hostaway_token_expiry');
        register_setting('hostaway_settings', 'hostaway_google_maps_api_key');
        register_setting('hostaway_settings', 'hostaway_custom_map_icon');
        register_setting('hostaway_settings', 'hostaway_amenities_display');
        register_setting('hostaway_settings', 'hostaway_sync_interval');
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Clear debug info
        if (isset($_GET['clear_debug'])) {
            delete_option('hostaway_last_error');
            delete_option('hostaway_last_api_response');
            echo '<div class="notice notice-success"><p>' . __('Debug information cleared.', 'hostaway-integration') . '</p></div>';
        }
        
        // Handle form submission
        if (isset($_POST['hostaway_validate_credentials']) && check_admin_referer('hostaway_settings')) {
            $account_id = isset($_POST['hostaway_account_id']) ? sanitize_text_field($_POST['hostaway_account_id']) : '';
            $api_key = isset($_POST['hostaway_api_key']) ? sanitize_text_field($_POST['hostaway_api_key']) : '';
            
            update_option('hostaway_account_id', $account_id);
            update_option('hostaway_api_key', $api_key);
            
            $token = $this->api_handler->generate_access_token($account_id, $api_key);
            
            if ($token) {
                add_settings_error(
                    'hostaway_settings',
                    'token_generated',
                    __('Access token generated successfully!', 'hostaway-integration'),
                    'success'
                );
            } else {
                $last_error = get_option('hostaway_last_error', 'Unknown error');
                $last_response = get_option('hostaway_last_api_response', array());
                
                $error_message = __('Failed to generate access token. ', 'hostaway-integration');
                if (!empty($last_error)) {
                    $error_message .= sprintf(__('Error: %s', 'hostaway-integration'), $last_error);
                }
                if (!empty($last_response['code'])) {
                    $error_message .= sprintf(__(' Response Code: %s', 'hostaway-integration'), $last_response['code']);
                }
                if (!empty($last_response['body'])) {
                    $error_message .= sprintf(__(' Response: %s', 'hostaway-integration'), substr($last_response['body'], 0, 200));
                }
                
                add_settings_error(
                    'hostaway_settings',
                    'token_failed',
                    $error_message,
                    'error'
                );
            }
        }
        
        if (isset($_POST['hostaway_sync_now']) && check_admin_referer('hostaway_settings')) {
            $sync_manager = new Hostaway_Sync_Manager();
            $result = $sync_manager->sync_properties();
            
            if ($result['success']) {
                add_settings_error(
                    'hostaway_settings',
                    'sync_success',
                    $result['message'],
                    'success'
                );
            } else {
                add_settings_error(
                    'hostaway_settings',
                    'sync_failed',
                    $result['message'],
                    'error'
                );
            }
        }
        
        // Handle Google Maps API Key save
        if (isset($_POST['submit']) && check_admin_referer('hostaway_settings')) {
            $google_maps_key = isset($_POST['hostaway_google_maps_api_key']) ? sanitize_text_field($_POST['hostaway_google_maps_api_key']) : '';
            $custom_map_icon = isset($_POST['hostaway_custom_map_icon']) ? esc_url_raw($_POST['hostaway_custom_map_icon']) : '';
            
            update_option('hostaway_google_maps_api_key', $google_maps_key);
            update_option('hostaway_custom_map_icon', $custom_map_icon);
            
            add_settings_error(
                'hostaway_settings',
                'settings_saved',
                __('Settings saved.', 'hostaway-integration'),
                'success'
            );
        }
        
        // Handle Sync Settings save
        if (isset($_POST['save_sync_settings']) && check_admin_referer('hostaway_settings')) {
            $sync_interval = isset($_POST['hostaway_sync_interval']) ? intval($_POST['hostaway_sync_interval']) : 24;
            update_option('hostaway_sync_interval', $sync_interval);
            
            // Clear existing schedule
            wp_clear_scheduled_hook('hostaway_daily_sync');
            
            // Create single event that reschedules itself
            $next_time = time() + ($sync_interval * HOUR_IN_SECONDS);
            wp_schedule_single_event($next_time, 'hostaway_daily_sync');
            
            add_settings_error(
                'hostaway_settings',
                'sync_settings_saved',
                __('Sync settings saved. New interval: ' . $sync_interval . ' hours', 'hostaway-integration'),
                'success'
            );
        }
        
        settings_errors('hostaway_settings');
        
        include HOSTAWAY_PLUGIN_DIR . 'admin/views/settings-page.php';
    }
    
    /**
     * AJAX handler for credential validation
     */
    public function ajax_validate_credentials() {
        check_ajax_referer('hostaway_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }
        
        $account_id = isset($_POST['account_id']) ? sanitize_text_field($_POST['account_id']) : '';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        
        $token = $this->api_handler->generate_access_token($account_id, $api_key);
        
        if ($token) {
            wp_send_json_success(array(
                'message' => __('Credentials validated and token generated successfully!', 'hostaway-integration'),
                'token_preview' => substr($token, 0, 20) . '...'
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to validate credentials. Please check your Account ID and API Key.', 'hostaway-integration')
            ));
        }
    }
    
    /**
     * AJAX handler for updating amenities display preferences
     */
    public function ajax_update_amenities_display() {
        check_ajax_referer('hostaway_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }
        
        // Handle both amenity_ids (old) and amenity_names (new)
        $amenity_names = array();
        
        if (isset($_POST['amenity_names']) && is_array($_POST['amenity_names'])) {
            $amenity_names = array_map('sanitize_text_field', $_POST['amenity_names']);
        } elseif (isset($_POST['amenity_ids']) && is_array($_POST['amenity_ids'])) {
            // Legacy: convert IDs to names
            foreach ($_POST['amenity_ids'] as $id) {
                $term = get_term(intval($id), 'amenity');
                if ($term && !is_wp_error($term)) {
                    $amenity_names[] = $term->name;
                }
            }
        }
        
        $amenities_manager = new Hostaway_Amenities_Manager();
        $amenities_manager->update_display_amenities($amenity_names);
        
        wp_send_json_success();
    }
}
