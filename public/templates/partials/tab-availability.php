<?php
/**
 * Availability Tab Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
?>

<div class="hostaway-availability-tab">
    <div class="hostaway-availability-calendar" id="availability-calendar-container" 
         data-listing-id="<?php echo esc_attr($listing_id); ?>">
        
        <div class="hostaway-calendar-controls">
            <button class="hostaway-calendar-nav-btn" id="calendar-prev-months">‹ Previous</button>
            <button class="hostaway-calendar-nav-btn" id="calendar-next-months">Next ›</button>
        </div>
        
        <div class="hostaway-calendar-loading" id="calendar-loading" style="display: none;">
            <p><?php _e('Loading availability calendar...', 'hostaway-integration'); ?></p>
        </div>
        
        <div class="hostaway-calendar-months-row" id="availability-calendar-grid">
            <!-- Two months side by side will be populated via JavaScript -->
        </div>
    </div>
    
    <div class="hostaway-calendar-legend">
        <span class="hostaway-legend-item">
            <span class="hostaway-legend-box hostaway-legend-available"></span>
            <?php _e('Available', 'hostaway-integration'); ?>
        </span>
        <span class="hostaway-legend-item">
            <span class="hostaway-legend-box hostaway-legend-booked"></span>
            <?php _e('Booked', 'hostaway-integration'); ?>
        </span>
        <span class="hostaway-legend-item">
            <span class="hostaway-legend-box hostaway-legend-past"></span>
            <?php _e('Past', 'hostaway-integration'); ?>
        </span>
        <span class="hostaway-legend-item">
            <span class="hostaway-legend-box hostaway-legend-today"></span>
            <?php _e('Today', 'hostaway-integration'); ?>
        </span>
    </div>
</div>

<script type="text/javascript">
var hostawayAvailabilityData = {
    listingId: '<?php echo esc_js($listing_id); ?>',
    loadedMonths: [],
    startDate: new Date()
};
</script>