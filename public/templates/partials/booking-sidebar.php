<?php
/**
 * Booking Sidebar Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
$base_price = get_post_meta(get_the_ID(), '_hostaway_price', true);
$cleaning_fee = get_post_meta(get_the_ID(), '_hostaway_cleaning_fee', true);
$price_extra_person = get_post_meta(get_the_ID(), '_hostaway_price_extra_person', true);

// Get URL parameters
$checkin = isset($_GET['checkin']) ? sanitize_text_field($_GET['checkin']) : '';
$checkout = isset($_GET['checkout']) ? sanitize_text_field($_GET['checkout']) : '';
$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 1;

$total_price = 0;
$price_breakdown = array();

// Calculate price if dates provided
if (!empty($checkin) && !empty($checkout)) {
    // This will be calculated via AJAX on frontend
}

$is_user_logged_in = is_user_logged_in();
?>

<div class="hostaway-booking-widget">
    
    <!-- Price Display -->
    <div class="hostaway-price-display">
        <?php if (!empty($base_price)): ?>
            <div class="hostaway-price-per-night" id="hostaway-price-per-night">
                <span class="hostaway-price-amount">
                    $<?php echo number_format($base_price, 2); ?> 
                    <small><?php _e('/night', 'hostaway-integration'); ?></small>
                </span>
            </div>
            <div class="hostaway-price-total" id="hostaway-total-price" style="display: none;">
                <span class="hostaway-total-label"><?php _e('Total:', 'hostaway-integration'); ?></span>
                <span class="hostaway-total-amount" id="total-amount-value"></span>
            </div>
        <?php else: ?>
            <span class="hostaway-price-amount">
                <?php _e('Price on request', 'hostaway-integration'); ?>
            </span>
        <?php endif; ?>
    </div>
    
    <!-- Validation Message -->
    <div class="hostaway-booking-message hostaway-error-message" id="hostaway-booking-message" style="display: none;">
        <?php _e('Please fill all the forms!', 'hostaway-integration'); ?>
    </div>
    
    <!-- Book Now Form -->
    <div class="hostaway-booking-form">
        <h3><?php _e('Book Now', 'hostaway-integration'); ?></h3>
        
        <div class="hostaway-form-field">
            <label for="booking_checkin"><?php _e('Check-in', 'hostaway-integration'); ?></label>
            <input type="text" id="booking_checkin" name="checkin" 
                   value="<?php echo esc_attr($checkin); ?>" 
                   placeholder="<?php _e('Select date', 'hostaway-integration'); ?>" readonly />
            <i class="fas fa-calendar"></i>
        </div>
        
        <div class="hostaway-form-field">
            <label for="booking_checkout"><?php _e('Check-out', 'hostaway-integration'); ?></label>
            <input type="text" id="booking_checkout" name="checkout" 
                   value="<?php echo esc_attr($checkout); ?>" 
                   placeholder="<?php _e('Select date', 'hostaway-integration'); ?>" readonly />
            <i class="fas fa-calendar"></i>
        </div>
        
        <div class="hostaway-form-field">
            <label for="booking_guests"><?php _e('Guests', 'hostaway-integration'); ?></label>
            <div class="hostaway-guests-selector">
                <button type="button" class="hostaway-guests-btn minus" data-action="minus">-</button>
                <input type="number" id="booking_guests" name="guests" 
                       value="<?php echo esc_attr($guests); ?>" min="1" max="20" readonly />
                <button type="button" class="hostaway-guests-btn plus" data-action="plus">+</button>
            </div>
            <i class="fas fa-user"></i>
        </div>
        
        <!-- Additional Fees -->
        <div class="hostaway-additional-fees" id="additional-services" style="display: none;">
            <h4><?php _e('Additional Services', 'hostaway-integration'); ?></h4>
            <div id="additional-fees-list">
                <!-- Will be populated dynamically if available -->
            </div>
        </div>
        
        <!-- Price Breakdown -->
        <div class="hostaway-price-breakdown" id="hostaway-price-breakdown" style="display: none;">
            <div class="hostaway-breakdown-item">
                <span><?php _e('Nights', 'hostaway-integration'); ?></span>
                <span id="breakdown-nights">0</span>
            </div>
            <div class="hostaway-breakdown-item">
                <span><?php _e('Base Price', 'hostaway-integration'); ?></span>
                <span id="breakdown-base">$0.00</span>
            </div>
            <?php if (!empty($cleaning_fee)): ?>
                <div class="hostaway-breakdown-item">
                    <span><?php _e('Cleaning Fee', 'hostaway-integration'); ?></span>
                    <span>$<?php echo number_format($cleaning_fee, 2); ?></span>
                </div>
            <?php endif; ?>
            <div class="hostaway-breakdown-item hostaway-breakdown-total">
                <span><?php _e('Total', 'hostaway-integration'); ?></span>
                <span id="breakdown-total">$0.00</span>
            </div>
        </div>
        
        <!-- Instant Booking Button -->
        <?php if (class_exists('WooCommerce')): ?>
            <button type="button" class="hostaway-instant-booking-btn" id="hostaway-instant-booking">
                <i class="fas fa-bolt"></i> <?php _e('Instant Booking', 'hostaway-integration'); ?>
            </button>
        <?php else: ?>
            <p class="hostaway-woocommerce-required">
                <?php _e('WooCommerce is required for bookings.', 'hostaway-integration'); ?>
            </p>
        <?php endif; ?>
        
        <!-- Additional Actions -->
        <div class="hostaway-booking-actions">
            <?php if ($is_user_logged_in): ?>
                <button type="button" class="hostaway-favorite-btn" id="hostaway-add-favorite">
                    <i class="far fa-heart"></i> <?php _e('Add to Favorites', 'hostaway-integration'); ?>
                </button>
            <?php endif; ?>
            
            <button type="button" class="hostaway-contact-btn" id="hostaway-contact-owner">
                <?php _e('Contact Owner', 'hostaway-integration'); ?>
            </button>
        </div>
        
        <!-- Share Buttons -->
        <div class="hostaway-social-share">
            <span><?php _e('Share:', 'hostaway-integration'); ?></span>
            <a href="#" class="hostaway-share-btn" data-platform="facebook" title="Facebook">
                <i class="fab fa-facebook"></i>
            </a>
            <a href="#" class="hostaway-share-btn" data-platform="twitter" title="Twitter">
                <i class="fab fa-twitter"></i>
            </a>
            <a href="#" class="hostaway-share-btn" data-platform="linkedin" title="LinkedIn">
                <i class="fab fa-linkedin"></i>
            </a>
            <a href="#" class="hostaway-share-btn" data-platform="email" title="Email">
                <i class="fas fa-envelope"></i>
            </a>
            <a href="#" class="hostaway-share-btn" data-platform="pinterest" title="Pinterest">
                <i class="fab fa-pinterest"></i>
            </a>
        </div>
    </div>
    
    <!-- Login Box (if not logged in) -->
    <?php if (!$is_user_logged_in): ?>
        <div class="hostaway-login-box">
            <h3><?php _e('Login', 'hostaway-integration'); ?></h3>
            <form id="hostaway-login-form">
                <div class="hostaway-form-field">
                    <input type="text" name="username" placeholder="<?php _e('Username/Email', 'hostaway-integration'); ?>" required />
                </div>
                <div class="hostaway-form-field">
                    <input type="password" name="password" id="hostaway-login-password" 
                           placeholder="<?php _e('Password', 'hostaway-integration'); ?>" required />
                    <i class="fas fa-eye" id="hostaway-toggle-password"></i>
                </div>
                <button type="submit" class="hostaway-login-btn"><?php _e('Login', 'hostaway-integration'); ?></button>
                <div class="hostaway-login-links">
                    <a href="<?php echo wp_lostpassword_url(); ?>"><?php _e('Forgot Password?', 'hostaway-integration'); ?></a>
                    <span> | </span>
                    <a href="<?php echo wp_registration_url(); ?>"><?php _e('Don\'t have an account?', 'hostaway-integration'); ?></a>
                </div>
            </form>
        </div>
    <?php endif; ?>
    
</div>
