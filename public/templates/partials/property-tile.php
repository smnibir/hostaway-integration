<?php
/**
 * Property Tile Partial
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="hostaway-property-tile" data-listing-id="<?php echo esc_attr($property['listing_id']); ?>"
     data-lat="<?php echo esc_attr($property['lat']); ?>" 
     data-lng="<?php echo esc_attr($property['lng']); ?>">
    
    <a href="<?php echo esc_url($property['permalink']); ?>" class="hostaway-property-link">
        
        <!-- Image Slider -->
        <div class="hostaway-property-images">
            <?php if (!empty($property['images']) && is_array($property['images'])): ?>
                <div class="swiper hostaway-property-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($property['images'] as $image): ?>
                            <div class="swiper-slide">
                                <img src="<?php echo esc_url($image['url'] ?? ''); ?>" 
                                     alt="<?php echo esc_attr($property['title']); ?>" />
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-pagination"></div>
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                </div>
            <?php elseif (!empty($property['featured_image'])): ?>
                <div class="hostaway-property-image-single">
                    <img src="<?php echo esc_url($property['featured_image']); ?>" 
                         alt="<?php echo esc_attr($property['title']); ?>" />
                </div>
            <?php endif; ?>
            
            <!-- Price Overlay -->
            <?php if (!empty($property['price_label'])): ?>
                <div class="hostaway-property-price">
                    <?php echo esc_html($property['price_label']); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Property Info -->
        <div class="hostaway-property-info">
            <h3 class="hostaway-property-title"><?php echo esc_html($property['title']); ?></h3>
            
            <div class="hostaway-property-location">
                <i class="fas fa-map-marker-alt"></i>
                <?php 
                $location_parts = array_filter(array($property['city'], $property['country']));
                echo esc_html(implode(', ', $location_parts));
                ?>
            </div>
            
            <div class="hostaway-property-features">
                <?php if (!empty($property['guests'])): ?>
                    <span class="hostaway-feature">
                        <i class="fas fa-users"></i>
                        <?php echo esc_html($property['guests']); ?> <?php _e('Guests', 'hostaway-integration'); ?>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($property['bedrooms'])): ?>
                    <span class="hostaway-feature">
                        <i class="fas fa-bed"></i>
                        <?php echo esc_html($property['bedrooms']); ?> <?php _e('Bedrooms', 'hostaway-integration'); ?>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($property['bathrooms'])): ?>
                    <span class="hostaway-feature">
                        <i class="fas fa-bath"></i>
                        <?php echo esc_html($property['bathrooms']); ?> <?php _e('Bathrooms', 'hostaway-integration'); ?>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($property['beds'])): ?>
                    <span class="hostaway-feature">
                        <i class="fas fa-hotel"></i>
                        <?php echo esc_html($property['beds']); ?> <?php _e('Beds', 'hostaway-integration'); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        
    </a>
</div>
