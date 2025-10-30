<?php
/**
 * Details Tab Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
$bedrooms = get_post_meta(get_the_ID(), '_hostaway_bedrooms', true);
$bathrooms = get_post_meta(get_the_ID(), '_hostaway_bathrooms', true);
$beds = get_post_meta(get_the_ID(), '_hostaway_beds', true);
$rooms = get_post_meta(get_the_ID(), '_hostaway_rooms', true) ?: $bedrooms;
$square_meters = get_post_meta(get_the_ID(), '_hostaway_square_meters', true);
$room_type = get_post_meta(get_the_ID(), '_hostaway_room_type', true);
$checkin_start = get_post_meta(get_the_ID(), '_hostaway_checkin_start', true);
$checkin_end = get_post_meta(get_the_ID(), '_hostaway_checkin_end', true);
$checkout = get_post_meta(get_the_ID(), '_hostaway_checkout', true);
$min_nights = get_post_meta(get_the_ID(), '_hostaway_min_nights', true);
$max_nights = get_post_meta(get_the_ID(), '_hostaway_max_nights', true);
$cancellation_policy = get_post_meta(get_the_ID(), '_hostaway_cancellation_policy', true);
$description = get_post_meta(get_the_ID(), '_hostaway_description', true) ?: get_the_content();
$house_rules = get_post_meta(get_the_ID(), '_hostaway_house_rules', true);
?>

<div class="hostaway-details-tab">
    
    <!-- Property Details (Two Columns) -->
    <div class="hostaway-property-details">
        <h3><?php _e('Property Details', 'hostaway-integration'); ?></h3>
        
        <div class="hostaway-details-grid">
            <div class="hostaway-details-column">
                <?php if (!empty($listing_id)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Property ID', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($listing_id); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($bedrooms)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Bedrooms', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($bedrooms); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($bathrooms)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Bathrooms', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($bathrooms); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($beds)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Beds', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($beds); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($rooms)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Rooms', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($rooms); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($square_meters)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Square Meters', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($square_meters); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($room_type)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Room Type', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($room_type); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="hostaway-details-column">
                <?php if (!empty($checkin_start) && !empty($checkin_end)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Check-in Time', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($checkin_start . ' - ' . $checkin_end); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($checkout)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Check-out Time', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($checkout); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($min_nights)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Min Nights', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($min_nights); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($max_nights)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Max Nights', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($max_nights); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($cancellation_policy)): ?>
                    <div class="hostaway-detail-item">
                        <strong><?php _e('Cancellation Policy', 'hostaway-integration'); ?>:</strong>
                        <span><?php echo esc_html($cancellation_policy); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Description -->
    <?php if (!empty($description)): ?>
        <div class="hostaway-description-section">
            <h3><?php _e('Ship Description', 'hostaway-integration'); ?></h3>
            <div class="hostaway-description-content">
                <?php echo wp_kses_post(wpautop($description)); ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- House Rules -->
    <?php if (!empty($house_rules)): ?>
        <div class="hostaway-house-rules-section">
            <h3><?php _e('House Rules', 'hostaway-integration'); ?></h3>
            <div class="hostaway-house-rules-content">
                <?php echo wp_kses_post(wpautop($house_rules)); ?>
            </div>
        </div>
    <?php endif; ?>
    
</div>
