<?php
/**
 * All Info Tab Partial - Shows all information combined
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get all the data
$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
$description = get_post_meta(get_the_ID(), '_hostaway_description', true) ?: get_the_content();
$house_rules = get_post_meta(get_the_ID(), '_hostaway_house_rules', true);

// Get amenities
$amenities_manager = new Hostaway_Amenities_Manager();
$amenities_by_category = $amenities_manager->get_amenities_by_category(get_the_ID());
$property_amenities = wp_get_post_terms(get_the_ID(), 'amenity');

// Get price info
$base_price = get_post_meta(get_the_ID(), '_hostaway_price', true);
$cleaning_fee = get_post_meta(get_the_ID(), '_hostaway_cleaning_fee', true);
$price_extra_person = get_post_meta(get_the_ID(), '_hostaway_price_extra_person', true);

// Get property details
$bedrooms = get_post_meta(get_the_ID(), '_hostaway_bedrooms', true);
$bathrooms = get_post_meta(get_the_ID(), '_hostaway_bathrooms', true);
$beds = get_post_meta(get_the_ID(), '_hostaway_beds', true);
$guests = get_post_meta(get_the_ID(), '_hostaway_person_capacity', true);
$checkin_start = get_post_meta(get_the_ID(), '_hostaway_checkin_start', true);
$checkout = get_post_meta(get_the_ID(), '_hostaway_checkout', true);
$min_nights = get_post_meta(get_the_ID(), '_hostaway_min_nights', true);
$cancellation_policy = get_post_meta(get_the_ID(), '_hostaway_cancellation_policy', true);
?>

<div class="hostaway-all-info-tab">
    
    <!-- Description Section -->
    <?php if (!empty($description)): ?>
        <section class="hostaway-info-section">
            <h3><?php _e('About This Property', 'hostaway-integration'); ?></h3>
            <div class="hostaway-description">
                <?php echo wp_kses_post(wpautop($description)); ?>
            </div>
        </section>
    <?php endif; ?>
    
    <!-- Quick Details -->
    <section class="hostaway-info-section">
        <h3><?php _e('Quick Details', 'hostaway-integration'); ?></h3>
        <div class="hostaway-quick-details-grid">
            <?php if (!empty($guests)): ?>
                <div class="hostaway-quick-detail">
                    <i class="fas fa-users"></i>
                    <span><strong><?php echo esc_html($guests); ?></strong> <?php _e('Guests', 'hostaway-integration'); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($bedrooms)): ?>
                <div class="hostaway-quick-detail">
                    <i class="fas fa-bed"></i>
                    <span><strong><?php echo esc_html($bedrooms); ?></strong> <?php _e('Bedrooms', 'hostaway-integration'); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($bathrooms)): ?>
                <div class="hostaway-quick-detail">
                    <i class="fas fa-bath"></i>
                    <span><strong><?php echo esc_html($bathrooms); ?></strong> <?php _e('Bathrooms', 'hostaway-integration'); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($beds)): ?>
                <div class="hostaway-quick-detail">
                    <i class="fas fa-hotel"></i>
                    <span><strong><?php echo esc_html($beds); ?></strong> <?php _e('Beds', 'hostaway-integration'); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($checkin_start) && !empty($checkout)): ?>
                <div class="hostaway-quick-detail">
                    <i class="fas fa-clock"></i>
                    <span><strong><?php echo esc_html($checkin_start); ?> - <?php echo esc_html($checkout); ?></strong></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($min_nights)): ?>
                <div class="hostaway-quick-detail">
                    <i class="fas fa-moon"></i>
                    <span><strong><?php echo esc_html($min_nights); ?></strong> <?php _e('Min Nights', 'hostaway-integration'); ?></span>
                </div>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Pricing -->
    <?php if (!empty($base_price) || !empty($cleaning_fee)): ?>
        <section class="hostaway-info-section">
            <h3><?php _e('Pricing', 'hostaway-integration'); ?></h3>
            <div class="hostaway-price-breakdown-all">
                <?php if (!empty($base_price)): ?>
                    <div class="hostaway-price-item">
                        <span><?php _e('Base Price', 'hostaway-integration'); ?></span>
                        <strong>$<?php echo number_format($base_price, 2); ?> <?php _e('per night', 'hostaway-integration'); ?></strong>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($cleaning_fee)): ?>
                    <div class="hostaway-price-item">
                        <span><?php _e('Cleaning Fee', 'hostaway-integration'); ?></span>
                        <strong>$<?php echo number_format($cleaning_fee, 2); ?></strong>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($price_extra_person)): ?>
                    <div class="hostaway-price-item">
                        <span><?php _e('Extra Person', 'hostaway-integration'); ?></span>
                        <strong>$<?php echo number_format($price_extra_person, 2); ?></strong>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    
    <!-- Amenities -->
    <?php if (!empty($amenities_by_category)): ?>
        <section class="hostaway-info-section">
            <h3><?php _e('Amenities', 'hostaway-integration'); ?></h3>
            <div class="hostaway-amenities-all">
                <?php foreach ($amenities_by_category as $category => $amenities_list): ?>
                    <?php if (empty($amenities_list)) continue; ?>
                    <div class="hostaway-amenity-category-all">
                        <h4><?php echo esc_html(ucfirst(str_replace('-', ' ', $category))); ?></h4>
                        <ul class="hostaway-amenities-list-all">
                            <?php foreach ($amenities_list as $amenity): ?>
                                <?php
                                $has_amenity = false;
                                foreach ($property_amenities as $property_amenity) {
                                    if ($property_amenity->term_id == $amenity['id']) {
                                        $has_amenity = true;
                                        break;
                                    }
                                }
                                ?>
                                <?php if ($has_amenity): ?>
                                    <li class="hostaway-amenity-item-all">
                                        <?php if (!empty($amenity['icon'])): ?>
                                            <i class="<?php echo esc_attr($amenity['icon']); ?>"></i>
                                        <?php endif; ?>
                                        <span><?php echo esc_html($amenity['name']); ?></span>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    
    <!-- House Rules -->
    <?php if (!empty($house_rules)): ?>
        <section class="hostaway-info-section">
            <h3><?php _e('House Rules', 'hostaway-integration'); ?></h3>
            <div class="hostaway-house-rules-all">
                <?php echo wp_kses_post(wpautop($house_rules)); ?>
            </div>
        </section>
    <?php endif; ?>
    
    <!-- Cancellation Policy -->
    <?php if (!empty($cancellation_policy)): ?>
        <section class="hostaway-info-section">
            <h3><?php _e('Cancellation Policy', 'hostaway-integration'); ?></h3>
            <div class="hostaway-cancellation-policy-all">
                <?php echo wp_kses_post($cancellation_policy); ?>
            </div>
        </section>
    <?php endif; ?>
    
</div>
