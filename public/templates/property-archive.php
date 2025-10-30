<?php
/**
 * Properties Archive Template
 */

if (!defined('ABSPATH')) {
    exit;
}

global $hostaway_integration;
$shortcodes = $hostaway_integration->shortcodes;
$amenities_manager = $hostaway_integration->amenities_manager;

// Query properties
$paged = get_query_var('paged') ? get_query_var('paged') : 1;

$args = array(
    'post_type' => 'property',
    'posts_per_page' => intval($atts['per_page']),
    'paged' => $paged,
    'post_status' => 'publish',
);

// Apply filters
if (!empty($location) && $location !== 'all') {
    $args['meta_query'][] = array(
        'key' => '_hostaway_city',
        'value' => $location,
        'compare' => 'LIKE',
    );
}

if ($guests > 0) {
    if (empty($args['meta_query'])) {
        $args['meta_query'] = array();
    }
    $args['meta_query'][] = array(
        'key' => '_hostaway_person_capacity',
        'value' => $guests,
        'compare' => '>=',
        'type' => 'NUMERIC',
    );
}

if (!empty($amenities)) {
    $args['tax_query'][] = array(
        'taxonomy' => 'amenity',
        'field' => 'term_id',
        'terms' => $amenities,
    );
}

if (!empty($args['meta_query'])) {
    $args['meta_query']['relation'] = 'AND';
}

$query = new WP_Query($args);
$properties_data = array();

if ($query->have_posts()) {
    while ($query->have_posts()) {
        $query->the_post();
        $property_data = $shortcodes->prepare_property_data(get_the_ID(), $checkin, $checkout, $guests);
        if ($property_data) {
            $properties_data[] = $property_data;
        }
    }
    wp_reset_postdata();
}
?>

<div class="hostaway-properties-archive">
    <!-- Search Form -->
    <?php echo do_shortcode('[hostaway_search]'); ?>
    
    <!-- Filter Controls -->
    <div class="hostaway-filter-controls">
        <button class="hostaway-filter-btn" id="hostaway-open-filters">
            <i class="fas fa-filter"></i> <?php _e('Filters', 'hostaway-integration'); ?>
        </button>
        <button class="hostaway-map-toggle" id="hostaway-toggle-map">
            <i class="fas fa-map"></i> <span><?php _e('Show Map', 'hostaway-integration'); ?></span>
        </button>
        <button class="hostaway-reset-btn" id="hostaway-reset-filters">
            <?php _e('Reset', 'hostaway-integration'); ?>
        </button>
    </div>
    
    <!-- Amenities Filter Modal -->
    <div class="hostaway-filter-modal" id="hostaway-filter-modal">
        <div class="hostaway-filter-modal-content">
            <span class="hostaway-filter-modal-close">&times;</span>
            <h2><?php _e('Filter by Amenities', 'hostaway-integration'); ?></h2>
            <div class="hostaway-amenities-filter">
                <?php
                $display_amenities = $amenities_manager->get_display_amenities();
                $grouped_amenities = $amenities_manager->get_amenities_by_category();
                
                // Only show amenities that are selected for display in backend
                foreach ($grouped_amenities as $category => $amenities_list):
                    if (empty($amenities_list)) continue;
                    ?>
                    <div class="hostaway-amenity-category">
                        <h3><?php echo esc_html(ucfirst(str_replace('-', ' ', $category))); ?></h3>
                        <div class="hostaway-amenity-checkboxes">
                            <?php foreach ($amenities_list as $amenity): ?>
                                <?php 
                                // Only show if this amenity is in the display list
                                if (empty($display_amenities) || in_array($amenity['name'], $display_amenities)): 
                                ?>
                                <label>
                                    <input type="checkbox" name="amenity[]" value="<?php echo esc_attr($amenity['name']); ?>"
                                           <?php checked(in_array($amenity['name'], $amenities)); ?> />
                                    <?php if (!empty($amenity['icon'])): ?>
                                        <?php if (!empty($amenity['custom_icon'])): ?>
                                            <img src="<?php echo esc_url($amenity['icon']); ?>" alt="<?php echo esc_attr($amenity['name']); ?>" class="hostaway-amenity-custom-icon" />
                                        <?php else: ?>
                                            <i class="<?php echo esc_attr($amenity['icon']); ?>"></i>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php echo esc_html($amenity['name']); ?>
                                </label>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="hostaway-filter-modal-actions">
                <button class="button button-primary" id="hostaway-apply-filters">
                    <?php _e('Apply Filters', 'hostaway-integration'); ?>
                </button>
                <button class="button" id="hostaway-clear-filters">
                    <?php _e('Clear', 'hostaway-integration'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Properties Grid / Map Layout -->
    <div class="hostaway-properties-container <?php echo isset($_GET['show_map']) ? 'with-map' : ''; ?>">
        <div class="hostaway-properties-grid" id="hostaway-properties-grid">
            <?php if (!empty($properties_data)): ?>
                <?php foreach ($properties_data as $property): ?>
                    <?php include HOSTAWAY_PLUGIN_DIR . 'public/templates/partials/property-tile.php'; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="hostaway-no-properties"><?php _e('No properties found.', 'hostaway-integration'); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="hostaway-properties-map" id="hostaway-properties-map">
            <!-- Map will be loaded here via JavaScript -->
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if ($query->max_num_pages > 1): ?>
        <div class="hostaway-pagination">
            <?php
            echo paginate_links(array(
                'base' => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
                'total' => $query->max_num_pages,
                'current' => $paged,
                'format' => '?paged=%#%',
                'prev_text' => __('&laquo; Previous', 'hostaway-integration'),
                'next_text' => __('Next &raquo;', 'hostaway-integration'),
            ));
            ?>
        </div>
    <?php endif; ?>
</div>
