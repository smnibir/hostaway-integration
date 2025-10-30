<?php
/**
 * Search Form Template
 */

if (!defined('ABSPATH')) {
    exit;
}

$shortcodes = new Hostaway_Shortcodes();
$cities = $shortcodes->get_cities();

// Get URL parameters if present
$location = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : '';
$checkin = isset($_GET['checkin']) ? sanitize_text_field($_GET['checkin']) : '';
$checkout = isset($_GET['checkout']) ? sanitize_text_field($_GET['checkout']) : '';
$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 1;
?>

<form class="hostaway-search-form" method="get" action="<?php echo esc_url(get_permalink()); ?>">
    <div class="hostaway-search-fields">
        <div class="hostaway-search-field">
            <label for="hostaway_location"><?php _e('Location', 'hostaway-integration'); ?></label>
            <select name="location" id="hostaway_location">
                <option value="all"><?php _e('All Locations', 'hostaway-integration'); ?></option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?php echo esc_attr($city); ?>" <?php selected($location, $city); ?>>
                        <?php echo esc_html($city); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="hostaway-search-field">
            <label for="hostaway_checkin"><?php _e('Check-in', 'hostaway-integration'); ?></label>
            <input type="text" name="checkin" id="hostaway_checkin" 
                   value="<?php echo esc_attr($checkin); ?>" 
                   placeholder="<?php _e('Select date', 'hostaway-integration'); ?>" readonly />
        </div>
        
        <div class="hostaway-search-field">
            <label for="hostaway_checkout"><?php _e('Check-out', 'hostaway-integration'); ?></label>
            <input type="text" name="checkout" id="hostaway_checkout" 
                   value="<?php echo esc_attr($checkout); ?>" 
                   placeholder="<?php _e('Select date', 'hostaway-integration'); ?>" readonly />
        </div>
        
        <div class="hostaway-search-field">
            <label for="hostaway_guests"><?php _e('Guests', 'hostaway-integration'); ?></label>
            <div class="hostaway-guests-selector">
                <button type="button" class="hostaway-guests-btn minus" data-action="minus">-</button>
                <input type="number" name="guests" id="hostaway_guests" 
                       value="<?php echo esc_attr($guests); ?>" min="1" max="20" readonly />
                <button type="button" class="hostaway-guests-btn plus" data-action="plus">+</button>
            </div>
        </div>
        
        <div class="hostaway-search-field">
            <button type="submit" class="hostaway-search-btn">
                <?php _e('Search Properties', 'hostaway-integration'); ?>
            </button>
        </div>
    </div>
</form>
