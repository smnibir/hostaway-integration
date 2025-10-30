<?php
/**
 * Plugin Name: Hostaway Property Listings Integration
 * Plugin URI: https://example.com/hostaway-integration
 * Description: A comprehensive WordPress plugin that integrates Hostaway property listings with custom booking system and WooCommerce payment processing.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: hostaway-integration
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('HOSTAWAY_VERSION', '1.0.0');
define('HOSTAWAY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HOSTAWAY_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HOSTAWAY_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('HOSTAWAY_API_URL', 'https://api.hostaway.com/v1');

// Include required files
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-api-handler.php';
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-property-post-type.php';
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-sync-manager.php';
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-amenities-manager.php';
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-woocommerce-integration.php';
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once HOSTAWAY_PLUGIN_DIR . 'includes/class-template-loader.php';

// Admin files
if (is_admin()) {
    require_once HOSTAWAY_PLUGIN_DIR . 'admin/class-admin-settings.php';
    require_once HOSTAWAY_PLUGIN_DIR . 'admin/class-admin-notices.php';
}

/**
 * Main plugin class
 */
class Hostaway_Integration {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * API Handler instance
     */
    public $api_handler;
    
    /**
     * Property Post Type instance
     */
    public $property_post_type;
    
    /**
     * Sync Manager instance
     */
    public $sync_manager;
    
    /**
     * Amenities Manager instance
     */
    public $amenities_manager;
    
    /**
     * WooCommerce Integration instance
     */
    public $woocommerce_integration;
    
    /**
     * Shortcodes instance
     */
    public $shortcodes;
    
    /**
     * Admin Settings instance
     */
    public $admin_settings;
    
    /**
     * Get instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
        $this->init_hooks();
    }
    
    /**
     * Initialize plugin components
     */
    private function init() {
        $this->api_handler = new Hostaway_API_Handler();
        $this->property_post_type = new Hostaway_Property_Post_Type();
        $this->sync_manager = new Hostaway_Sync_Manager();
        $this->amenities_manager = new Hostaway_Amenities_Manager();
        $this->shortcodes = new Hostaway_Shortcodes();
        new Hostaway_Template_Loader();
        
        if (class_exists('WooCommerce')) {
            $this->woocommerce_integration = new Hostaway_WooCommerce_Integration();
        }
        
        if (is_admin()) {
            $this->admin_settings = new Hostaway_Admin_Settings();
            new Hostaway_Admin_Notices();
        }
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Register activation/deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain('hostaway-integration', false, dirname(HOSTAWAY_PLUGIN_BASENAME) . '/languages');
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_frontend_scripts() {
        // CSS
        wp_enqueue_style(
            'hostaway-frontend',
            HOSTAWAY_PLUGIN_URL . 'public/css/frontend-styles.css',
            array(),
            HOSTAWAY_VERSION
        );
        
        // Flatpickr CSS
        wp_enqueue_style(
            'flatpickr',
            'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css',
            array(),
            '4.6.13'
        );
        
        // Swiper CSS
        wp_enqueue_style(
            'swiper',
            'https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css',
            array(),
            '10.0.0'
        );
        
        // Font Awesome
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
            array(),
            '6.4.0'
        );
        
        // JavaScript
        wp_enqueue_script('jquery');
        
        wp_enqueue_script(
            'flatpickr',
            'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.js',
            array(),
            '4.6.13',
            true
        );
        
        wp_enqueue_script(
            'swiper',
            'https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js',
            array(),
            '10.0.0',
            true
        );
        
        wp_enqueue_script(
            'hostaway-search-form',
            HOSTAWAY_PLUGIN_URL . 'public/js/search-form.js',
            array('jquery', 'flatpickr'),
            HOSTAWAY_VERSION,
            true
        );
        
        wp_enqueue_script(
            'hostaway-property-archive',
            HOSTAWAY_PLUGIN_URL . 'public/js/property-archive.js',
            array('jquery'),
            HOSTAWAY_VERSION,
            true
        );
        
        wp_enqueue_script(
            'hostaway-property-single',
            HOSTAWAY_PLUGIN_URL . 'public/js/property-single.js',
            array('jquery', 'flatpickr'),
            HOSTAWAY_VERSION,
            true
        );
        
        wp_enqueue_script(
            'hostaway-map-integration',
            HOSTAWAY_PLUGIN_URL . 'public/js/map-integration.js',
            array('jquery'),
            HOSTAWAY_VERSION,
            true
        );
        
        wp_enqueue_script(
            'hostaway-availability-calendar',
            HOSTAWAY_PLUGIN_URL . 'public/js/property-single-availability.js',
            array('jquery'),
            HOSTAWAY_VERSION,
            true
        );
        
        wp_enqueue_script(
            'hostaway-calendar-pricing',
            HOSTAWAY_PLUGIN_URL . 'public/js/property-single-calendar.js',
            array('jquery'),
            HOSTAWAY_VERSION,
            true
        );
        
        // Google Maps API
        $maps_api_key = get_option('hostaway_google_maps_api_key', '');
        if (!empty($maps_api_key)) {
            wp_enqueue_script(
                'google-maps',
                'https://maps.googleapis.com/maps/api/js?key=' . esc_attr($maps_api_key) . '&libraries=places',
                array(),
                null,
                true
            );
        }
        
        // Localize scripts
        wp_localize_script('hostaway-search-form', 'hostawayData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hostaway_nonce'),
        ));
        
        wp_localize_script('hostaway-property-archive', 'hostawayData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hostaway_nonce'),
        ));
        
        wp_localize_script('hostaway-property-single', 'hostawayData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hostaway_nonce'),
            'listingId' => is_singular('property') ? get_post_meta(get_the_ID(), '_hostaway_listing_id', true) : '',
        ));
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ('settings_page_hostaway-settings' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'hostaway-admin',
            HOSTAWAY_PLUGIN_URL . 'admin/css/admin-styles.css',
            array(),
            HOSTAWAY_VERSION
        );
        
        wp_enqueue_script(
            'hostaway-admin',
            HOSTAWAY_PLUGIN_URL . 'admin/js/admin-scripts.js',
            array('jquery'),
            HOSTAWAY_VERSION,
            true
        );
        
        wp_localize_script('hostaway-admin', 'hostawayAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hostaway_admin_nonce'),
        ));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Schedule daily sync cron job
        if (!wp_next_scheduled('hostaway_daily_sync')) {
            wp_schedule_event(time(), 'daily', 'hostaway_daily_sync');
        }
        
        // Set default options
        add_option('hostaway_last_sync', '');
        add_option('hostaway_amenities_display', array());
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled cron jobs
        $timestamp = wp_next_scheduled('hostaway_daily_sync');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'hostaway_daily_sync');
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

/**
 * Initialize the plugin
 */
function hostaway_integration_init() {
    global $hostaway_integration;
    $hostaway_integration = Hostaway_Integration::get_instance();
    return $hostaway_integration;
}

// Start the plugin
hostaway_integration_init();
