<?php
/**
 * Map Tab Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

$lat = get_post_meta(get_the_ID(), '_hostaway_lat', true);
$lng = get_post_meta(get_the_ID(), '_hostaway_lng', true);
$address = get_post_meta(get_the_ID(), '_hostaway_address', true);
$city = get_post_meta(get_the_ID(), '_hostaway_city', true);
$country = get_post_meta(get_the_ID(), '_hostaway_country', true);
$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);

// Get first image for map marker
$images = json_decode(get_post_meta(get_the_ID(), '_hostaway_images', true), true);
$first_image = '';
if (!empty($images) && is_array($images) && isset($images[0]['url'])) {
    $first_image = $images[0]['url'];
} else {
    $first_image = get_the_post_thumbnail_url(get_the_ID(), 'medium');
}
?>

<div class="hostaway-map-tab">
    <?php if (!empty($lat) && !empty($lng)): ?>
        <div class="hostaway-map-container" 
             id="hostaway-property-map-single"
             style="height: 500px; width: 100%;">
            <!-- Map will be loaded here via JavaScript -->
        </div>
        
        <?php if (!empty($address) || !empty($city)): ?>
            <div class="hostaway-map-address">
                <h3><?php _e('Property Address', 'hostaway-integration'); ?></h3>
                <p>
                    <i class="fas fa-map-marker-alt"></i>
                    <?php 
                    $address_parts = array_filter(array($address, $city, $country));
                    echo esc_html(implode(', ', $address_parts));
                    ?>
                </p>
            </div>
        <?php endif; ?>
        
        <?php
        $description = get_post_meta(get_the_ID(), '_hostaway_description', true) ?: get_the_content();
        if (!empty($description)):
            ?>
            <div class="hostaway-nearby-info">
                <h3><?php _e('About the Location', 'hostaway-integration'); ?></h3>
                <p><?php echo wp_kses_post($description); ?></p>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <p><?php _e('Location information not available.', 'hostaway-integration'); ?></p>
    <?php endif; ?>
</div>

<script type="text/javascript">
var hostawayMapData = {
    lat: <?php echo !empty($lat) ? floatval($lat) : 0; ?>,
    lng: <?php echo !empty($lng) ? floatval($lng) : 0; ?>,
    title: '<?php echo esc_js(get_the_title()); ?>',
    address: '<?php echo esc_js($address . ', ' . $city . ', ' . $country); ?>',
    image: '<?php echo esc_js($first_image); ?>'
};
</script>