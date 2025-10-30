<?php
/**
 * Admin Notices
 *
 * Handles admin notices and messages
 */

if (!defined('ABSPATH')) {
    exit;
}

class Hostaway_Admin_Notices {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_notices', array($this, 'display_notices'));
    }
    
    /**
     * Display admin notices
     */
    public function display_notices() {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p><strong>' . __('Hostaway Integration', 'hostaway-integration') . ':</strong> ';
            echo __('WooCommerce plugin is required for booking functionality.', 'hostaway-integration');
            echo '</p></div>';
        }
        
        // Check if API credentials are set
        $account_id = get_option('hostaway_account_id', '');
        $api_key = get_option('hostaway_api_key', '');
        $access_token = get_option('hostaway_access_token', '');
        
        if (empty($account_id) || empty($api_key) || empty($access_token)) {
            $settings_url = admin_url('options-general.php?page=hostaway-settings');
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>' . __('Hostaway Integration', 'hostaway-integration') . ':</strong> ';
            echo sprintf(
                __('Please configure your Hostaway API credentials in the <a href="%s">settings page</a>.', 'hostaway-integration'),
                $settings_url
            );
            echo '</p></div>';
        }
    }
}
