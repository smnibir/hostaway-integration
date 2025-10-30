<?php
/**
 * Single Property Page Template
 */

if (!defined('ABSPATH')) {
    exit;
}

$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
$images = json_decode(get_post_meta(get_the_ID(), '_hostaway_images', true), true);
if (empty($images) || !is_array($images)) {
    $images = array();
}

// Get property meta
$city = get_post_meta(get_the_ID(), '_hostaway_city', true);
$country = get_post_meta(get_the_ID(), '_hostaway_country', true);
$person_capacity = get_post_meta(get_the_ID(), '_hostaway_person_capacity', true);
$bedrooms = get_post_meta(get_the_ID(), '_hostaway_bedrooms', true);
$bathrooms = get_post_meta(get_the_ID(), '_hostaway_bathrooms', true);
$beds = get_post_meta(get_the_ID(), '_hostaway_beds', true);
$lat = get_post_meta(get_the_ID(), '_hostaway_lat', true);
$lng = get_post_meta(get_the_ID(), '_hostaway_lng', true);
$base_price = get_post_meta(get_the_ID(), '_hostaway_price', true);

// Get amenities
$amenities_manager = new Hostaway_Amenities_Manager();
$amenities_by_category = $amenities_manager->get_amenities_by_category(get_the_ID());
$property_amenities = wp_get_post_terms(get_the_ID(), 'amenity', array('fields' => 'ids'));
?>

<div class="hostaway-single-property-page">
    
    <!-- Full Width Image Gallery -->
    <section class="hostaway-image-section">
        <?php if (!empty($images)): ?>
            <div class="hostaway-main-gallery">
                <!-- Main large image -->
                <div class="hostaway-gallery-large">
                    <a href="<?php echo esc_url($images[0]['url']); ?>" 
                       data-fancybox="property-gallery" 
                       data-caption="<?php echo esc_attr($images[0]['caption'] ?? get_the_title()); ?>">
                        <img src="<?php echo esc_url($images[0]['url']); ?>" 
                             alt="<?php echo esc_attr(get_the_title()); ?>" />
                    </a>
                </div>
                
                <!-- 4 thumbnail images in grid -->
                <div class="hostaway-gallery-thumbs">
                    <?php for ($i = 1; $i < 5 && $i < count($images); $i++): ?>
                        <?php if (!empty($images[$i]['url'])): ?>
                            <div class="hostaway-thumb">
                                <a href="<?php echo esc_url($images[$i]['url']); ?>" 
                                   data-fancybox="property-gallery" 
                                   data-caption="<?php echo esc_attr($images[$i]['caption'] ?? ''); ?>">
                                    <img src="<?php echo esc_url($images[$i]['url']); ?>" alt="" />
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <!-- View all overlay -->
                    <?php if (count($images) > 5): ?>
                        <div class="hostaway-view-all-thumb">
                            <a href="<?php echo esc_url($images[5]['url'] ?? $images[0]['url']); ?>" 
                               data-fancybox="property-gallery" 
                               data-caption="<?php echo esc_attr(get_the_title()); ?>">
                                <img src="<?php echo esc_url($images[5]['url'] ?? $images[0]['url']); ?>" alt="" />
                                <span>+<?php echo (count($images) - 5); ?></span>
                                <small>View All</small>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Hidden gallery items for Fancybox -->
            <?php if (count($images) > 5): ?>
                <div style="display: none;">
                    <?php for ($i = 6; $i < count($images); $i++): ?>
                        <?php if (!empty($images[$i]['url'])): ?>
                            <a href="<?php echo esc_url($images[$i]['url']); ?>" 
                               data-fancybox="property-gallery" 
                               data-caption="<?php echo esc_attr($images[$i]['caption'] ?? ''); ?>"></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    
    <!-- Title Section -->
    <section class="hostaway-title-section">
        <div class="container">
            <h1 class="hostaway-property-title"><?php the_title(); ?></h1>
            <div class="hostaway-title-meta">
                <span><i class="fas fa-users"></i> <?php echo esc_html($person_capacity); ?> <?php _e('Guests', 'hostaway-integration'); ?></span>
                <span><i class="fas fa-bed"></i> <?php echo esc_html($bedrooms); ?> <?php _e('Bedrooms', 'hostaway-integration'); ?></span>
                <span><i class="fas fa-bath"></i> <?php echo esc_html($bathrooms); ?> <?php _e('Bathrooms', 'hostaway-integration'); ?></span>
                <span><i class="fas fa-map-marker-alt"></i> <?php echo esc_html($city . ', ' . $country); ?></span>
            </div>
        </div>
    </section>
    
    <!-- Main Content with Sidebar -->
    <section class="hostaway-content-section">
        <div class="hostaway-content-layout">
            
            <!-- Left Content -->
            <div class="hostaway-content-left">
                
                <!-- Anchor Navigation -->
                <div class="hostaway-anchor-nav" id="anchor-nav">
                    <a href="#section-overview"><?php _e('Overview', 'hostaway-integration'); ?></a>
                    <a href="#section-details"><?php _e('Details', 'hostaway-integration'); ?></a>
                    <a href="#section-amenities"><?php _e('Amenities', 'hostaway-integration'); ?></a>
                    <a href="#section-availability"><?php _e('Availability', 'hostaway-integration'); ?></a>
                    <a href="#section-reviews"><?php _e('Reviews', 'hostaway-integration'); ?></a>
                    <a href="#section-location"><?php _e('Location', 'hostaway-integration'); ?></a>
                </div>
                
                <!-- Overview Section -->
                <div class="hostaway-content-section-block" id="section-overview">
                    <h2><?php _e('Overview', 'hostaway-integration'); ?></h2>
                    <div class="hostaway-description">
                        <?php the_content(); ?>
                    </div>
                </div>
                
                <!-- Details Section -->
                <div class="hostaway-content-section-block" id="section-details">
                    <h2><?php _e('Property Details', 'hostaway-integration'); ?></h2>
                    <?php include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/tab-details.php'; ?>
                </div>
                
                <!-- Amenities Section -->
                <div class="hostaway-content-section-block" id="section-amenities">
                    <h2><?php _e('Amenities', 'hostaway-integration'); ?></h2>
                    <?php include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/tab-amenities.php'; ?>
                </div>
                
                <!-- Availability Section -->
                <div class="hostaway-content-section-block" id="section-availability">
                    <h2><?php _e('Availability', 'hostaway-integration'); ?></h2>
                    <?php include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/tab-availability.php'; ?>
                </div>
                
                <!-- Reviews Section -->
                <div class="hostaway-content-section-block" id="section-reviews">
                    <h2><?php _e('Reviews', 'hostaway-integration'); ?></h2>
                    <?php 
                    global $hostaway_integration;
                    if (isset($hostaway_integration->api_handler)) {
                        $reviews = $hostaway_integration->api_handler->get_reviews($listing_id);
                        if (!is_wp_error($reviews) && isset($reviews['result']) && !empty($reviews['result'])) {
                            include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/tab-reviews.php';
                        } else {
                            echo '<p>' . __('No reviews available yet.', 'hostaway-integration') . '</p>';
                        }
                    }
                    ?>
                </div>
                
                <!-- Location Section -->
                <div class="hostaway-content-section-block" id="section-location">
                    <h2><?php _e('Location', 'hostaway-integration'); ?></h2>
                    <?php include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/tab-map.php'; ?>
                </div>
                
            </div>
            
            <!-- Right Booking Sidebar -->
            <div class="hostaway-booking-sidebar-fixed">
                <?php include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/booking-sidebar.php'; ?>
            </div>
            
        </div>
    </section>
    
</div>