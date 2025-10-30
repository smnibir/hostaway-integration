<?php
/**
 * Price Tab Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$base_price = get_post_meta(get_the_ID(), '_hostaway_price', true);
$cleaning_fee = get_post_meta(get_the_ID(), '_hostaway_cleaning_fee', true);
$price_extra_person = get_post_meta(get_the_ID(), '_hostaway_price_extra_person', true);
?>

<div class="hostaway-price-tab">
    <?php if (!empty($base_price)): ?>
        <div class="hostaway-price-main">
            <h2><?php _e('Price per Night', 'hostaway-integration'); ?></h2>
            <p class="hostaway-price-value">$<?php echo number_format($base_price, 2); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="hostaway-additional-fees-list">
        <h3><?php _e('Additional Fees', 'hostaway-integration'); ?></h3>
        
        <?php if (!empty($cleaning_fee)): ?>
            <div class="hostaway-fee-item">
                <span><?php _e('Cleaning Fee', 'hostaway-integration'); ?></span>
                <span class="hostaway-fee-amount">$<?php echo number_format($cleaning_fee, 2); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($price_extra_person)): ?>
            <div class="hostaway-fee-item">
                <span><?php _e('Price for Extra Person', 'hostaway-integration'); ?></span>
                <span class="hostaway-fee-amount">$<?php echo number_format($price_extra_person, 2); ?></span>
            </div>
        <?php endif; ?>
    </div>
    
    <p class="hostaway-price-note">
        <?php _e('Final price will be calculated based on selected dates, number of guests, and any additional services.', 'hostaway-integration'); ?>
    </p>
</div>
