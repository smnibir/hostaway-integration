<?php
/**
 * Amenities Tab Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
$listing_amenities = json_decode(get_post_meta(get_the_ID(), '_hostaway_listing_amenities', true), true);

$amenities_manager = new Hostaway_Amenities_Manager();
$amenities_by_category = $amenities_manager->get_amenities_by_category(get_the_ID());
?>

<div class="hostaway-amenities-tab">
    <?php if (!empty($listing_amenities) && is_array($listing_amenities)): ?>
        <div class="hostaway-amenities-loading" id="amenities-loading" style="display: none;">
            Loading amenities...
        </div>
        
        <div class="hostaway-amenities-list" id="amenities-list">
            <?php
            // Display amenities grouped by category if available
            if (!empty($amenities_by_category)):
                foreach ($amenities_by_category as $category => $amenities_list):
                    if (empty($amenities_list)) continue;
                    ?>
                    <div class="hostaway-amenity-category">
                        <?php if ($category !== 'all'): ?>
                            <h3><?php echo esc_html(ucfirst(str_replace('-', ' ', $category))); ?></h3>
                        <?php endif; ?>
                        <ul class="hostaway-amenities-list">
                            <?php foreach ($amenities_list as $amenity): ?>
                                <li class="hostaway-amenity-item">
                                    <?php if (!empty($amenity['icon'])): ?>
                                        <?php if (!empty($amenity['custom_icon'])): ?>
                                            <!-- Custom icon (SVG/PNG) -->
                                            <img src="<?php echo esc_url($amenity['icon']); ?>" 
                                                 alt="<?php echo esc_attr($amenity['name']); ?>" 
                                                 class="hostaway-amenity-custom-icon" />
                                        <?php else: ?>
                                            <!-- Font Awesome icon -->
                                            <i class="<?php echo esc_attr($amenity['icon']); ?>"></i>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <i class="fas fa-check"></i>
                                    <?php endif; ?>
                                    <span><?php echo esc_html($amenity['name']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach;
            else:
                ?>
                <p class="hostaway-no-amenities"><?php _e('No amenities listed.', 'hostaway-integration'); ?></p>
                <p><?php _e('Amenity data will be loaded from Hostaway API.', 'hostaway-integration'); ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="hostaway-no-amenities">
            <p><?php _e('No amenities available.', 'hostaway-integration'); ?></p>
        </div>
    <?php endif; ?>
</div>

<script type="text/javascript">
var hostawayAmenityIds = <?php echo json_encode(array_column($listing_amenities ?: [], 'amenityId')); ?>;
</script>