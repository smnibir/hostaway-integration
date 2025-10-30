<?php
/**
 * Settings Page View
 */

if (!defined('ABSPATH')) {
    exit;
}

$account_id = get_option('hostaway_account_id', '');
$api_key = get_option('hostaway_api_key', '');
$access_token = get_option('hostaway_access_token', '');
$token_expiry = get_option('hostaway_token_expiry', 0);
$google_maps_key = get_option('hostaway_google_maps_api_key', '');
$custom_map_icon = get_option('hostaway_custom_map_icon', '');
$last_sync = get_option('hostaway_last_sync', '');

// Get sync interval setting
$sync_interval = get_option('hostaway_sync_interval', 24); // Default 24 hours

$amenities_manager = new Hostaway_Amenities_Manager();
$all_amenities = get_terms(array(
    'taxonomy' => 'amenity',
    'hide_empty' => false,
));
$display_amenities = $amenities_manager->get_display_amenities();
?>

<div class="wrap hostaway-settings-page">
    <h1><?php _e('Hostaway Integration', 'hostaway-integration'); ?></h1>
    
    <!-- Tabs Navigation -->
    <nav class="nav-tab-wrapper">
        <a href="#tab-api" class="nav-tab nav-tab-active"><?php _e('API Settings', 'hostaway-integration'); ?></a>
        <a href="#tab-sync" class="nav-tab"><?php _e('Sync Settings', 'hostaway-integration'); ?></a>
        <a href="#tab-amenities" class="nav-tab"><?php _e('Amenities Filter', 'hostaway-integration'); ?></a>
        <a href="#tab-debug" class="nav-tab"><?php _e('Debug Info', 'hostaway-integration'); ?></a>
    </nav>
    
    <!-- Tab: API Settings -->
    <div id="tab-api" class="hostaway-tab-content">
        <form method="post" action="">
            <?php wp_nonce_field('hostaway_settings'); ?>
            
            <h2><?php _e('API Configuration', 'hostaway-integration'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="hostaway_account_id"><?php _e('Account ID', 'hostaway-integration'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="hostaway_account_id" name="hostaway_account_id" 
                               value="<?php echo esc_attr($account_id); ?>" class="regular-text" />
                        <p class="description"><?php _e('Your Hostaway Account ID', 'hostaway-integration'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hostaway_api_key"><?php _e('API Key', 'hostaway-integration'); ?></label>
                    </th>
                    <td>
                        <input type="password" id="hostaway_api_key" name="hostaway_api_key" 
                               value="<?php echo esc_attr($api_key); ?>" class="regular-text" />
                        <p class="description"><?php _e('Your Hostaway API Key', 'hostaway-integration'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label><?php _e('Access Token', 'hostaway-integration'); ?></label>
                    </th>
                    <td>
                        <?php if (!empty($access_token)): ?>
                            <input type="text" value="<?php echo esc_attr(substr($access_token, 0, 30)); ?>..." 
                                   class="regular-text" readonly />
                            <p class="description">
                                <?php 
                                if ($token_expiry > time()) {
                                    $expires_in = human_time_diff($token_expiry, current_time('timestamp'));
                                    echo sprintf(__('Token expires in %s', 'hostaway-integration'), $expires_in);
                                } else {
                                    _e('Token expired. Please regenerate.', 'hostaway-integration');
                                }
                                ?>
                            </p>
                        <?php else: ?>
                            <span class="description"><?php _e('No token generated yet.', 'hostaway-integration'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"></th>
                    <td>
                        <button type="submit" name="hostaway_validate_credentials" class="button button-primary">
                            <?php _e('Validate & Generate Token', 'hostaway-integration'); ?>
                        </button>
                    </td>
                </tr>
            </table>
            
            <h2><?php _e('Maps Settings', 'hostaway-integration'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="hostaway_google_maps_api_key"><?php _e('Google Maps API Key', 'hostaway-integration'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="hostaway_google_maps_api_key" name="hostaway_google_maps_api_key" 
                               value="<?php echo esc_attr($google_maps_key); ?>" class="regular-text" />
                        <p class="description">
                            <?php _e('Optional: For advanced map features (currently using Leaflet/OpenStreetMap)', 'hostaway-integration'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hostaway_custom_map_icon"><?php _e('Custom Map Icon', 'hostaway-integration'); ?></label>
                    </th>
                    <td>
                        <input type="hidden" id="hostaway_custom_map_icon" name="hostaway_custom_map_icon" 
                               value="<?php echo esc_attr($custom_map_icon); ?>" />
                        <button type="button" class="button" id="upload-map-icon-btn">
                            <?php _e('Upload Icon', 'hostaway-integration'); ?>
                        </button>
                        <button type="button" class="button" id="remove-map-icon-btn" 
                                style="<?php echo empty($custom_map_icon) ? 'display:none;' : ''; ?>">
                            <?php _e('Remove', 'hostaway-integration'); ?>
                        </button>
                        <div id="map-icon-preview" style="margin-top: 10px;">
                            <?php if (!empty($custom_map_icon)): ?>
                                <img src="<?php echo esc_url($custom_map_icon); ?>" 
                                     alt="Map Icon" 
                                     style="max-width: 50px; max-height: 50px; display: block;" />
                            <?php endif; ?>
                        </div>
                        <p class="description">
                            <?php _e('Upload a custom PNG or SVG icon for map markers. Recommended size: 40x40px.', 'hostaway-integration'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button(__('Save Settings', 'hostaway-integration')); ?>
        </form>
    </div>
    
    <!-- Tab: Sync Settings -->
    <div id="tab-sync" class="hostaway-tab-content" style="display: none;">
        <h2><?php _e('Sync Configuration', 'hostaway-integration'); ?></h2>
        
        <form method="post" action="">
            <?php wp_nonce_field('hostaway_settings'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="hostaway_sync_interval"><?php _e('Auto Sync Interval', 'hostaway-integration'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="hostaway_sync_interval" name="hostaway_sync_interval" 
                               value="<?php echo esc_attr($sync_interval); ?>" min="1" max="168" class="small-text" />
                        <span><?php _e('hours', 'hostaway-integration'); ?></span>
                        <p class="description">
                            <?php _e('How often to automatically sync properties (1-168 hours). Default is 24 hours.', 'hostaway-integration'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('Save Sync Settings', 'hostaway-integration'), 'primary', 'save_sync_settings'); ?>
        </form>
        
        <hr>
        
        <h3><?php _e('Manual Sync', 'hostaway-integration'); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Last Sync', 'hostaway-integration'); ?></th>
                <td>
                    <?php 
                    if (!empty($last_sync)) {
                        echo esc_html(human_time_diff(strtotime($last_sync), current_time('timestamp')) . ' ago');
                        echo ' <small>(' . esc_html($last_sync) . ')</small>';
                    } else {
                        _e('Never', 'hostaway-integration');
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <th scope="row"></th>
                <td>
                    <form method="post" action="" style="display: inline;">
                        <?php wp_nonce_field('hostaway_settings'); ?>
                        <button type="submit" name="hostaway_sync_now" class="button button-secondary">
                            <?php _e('Sync Now', 'hostaway-integration'); ?>
                        </button>
                    </form>
                    <p class="description">
                        <?php _e('Manually sync all properties from Hostaway.', 'hostaway-integration'); ?>
                    </p>
                </td>
            </tr>
        </table>
    </div>
    
    <!-- Tab: Amenities Filter -->
    <div id="tab-amenities" class="hostaway-tab-content" style="display: none;">
        <h2><?php _e('Amenities Filter Selection', 'hostaway-integration'); ?></h2>
        <p class="description">
            <?php _e('Select which amenities should appear in the frontend filter.', 'hostaway-integration'); ?>
        </p>
        
        <?php if (!empty($all_amenities) && !is_wp_error($all_amenities)): ?>
            <form method="post" id="amenities-display-form">
                <?php wp_nonce_field('hostaway_admin_nonce', 'amenities_nonce'); ?>
                <div class="hostaway-amenities-filter-wrapper">
                    <div class="hostaway-amenities-list-left">
                        <h3><?php _e('Available Amenities', 'hostaway-integration'); ?></h3>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 20px;"><input type="checkbox" id="select-all-amenities" /></th>
                                    <th><?php _e('Amenity Name', 'hostaway-integration'); ?></th>
                                    <th style="width: 80px;"><?php _e('Icon', 'hostaway-integration'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_amenities as $amenity): ?>
                                    <?php 
                                    $custom_icon = get_term_meta($amenity->term_id, 'amenity_custom_icon', true);
                                    $fa_icon = get_term_meta($amenity->term_id, 'amenity_icon', true);
                                    $is_selected = empty($display_amenities) || in_array($amenity->name, $display_amenities);
                                    ?>
                                    <tr data-amenity-name="<?php echo esc_attr($amenity->name); ?>" class="<?php echo $is_selected ? 'selected' : ''; ?>">
                                        <td>
                                            <input type="checkbox" name="amenity_names[]" value="<?php echo esc_attr($amenity->name); ?>" 
                                                   <?php checked($is_selected); ?> />
                                        </td>
                                        <td><strong><?php echo esc_html($amenity->name); ?></strong></td>
                                        <td>
                                            <?php if ($custom_icon): ?>
                                                <img src="<?php echo esc_url($custom_icon); ?>" alt="Icon" style="width: 20px; height: 20px;" />
                                            <?php elseif ($fa_icon): ?>
                                                <i class="<?php echo esc_attr($fa_icon); ?>"></i>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="hostaway-amenities-selected-right">
                        <h3><?php _e('Selected Amenities', 'hostaway-integration'); ?></h3>
                        <div id="selected-amenities-preview">
                            <?php if (!empty($display_amenities)): ?>
                                <ul class="selected-amenities-list">
                                    <?php foreach ($display_amenities as $amenity_name): ?>
                                        <?php
                                        $term = get_term_by('name', $amenity_name, 'amenity');
                                        if ($term && !is_wp_error($term)):
                                            $custom_icon = get_term_meta($term->term_id, 'amenity_custom_icon', true);
                                            $fa_icon = get_term_meta($term->term_id, 'amenity_icon', true);
                                        ?>
                                            <li>
                                                <?php if ($custom_icon): ?>
                                                    <img src="<?php echo esc_url($custom_icon); ?>" alt="Icon" style="width: 16px; height: 16px; vertical-align: middle;" />
                                                <?php elseif ($fa_icon): ?>
                                                    <i class="<?php echo esc_attr($fa_icon); ?>"></i>
                                                <?php endif; ?>
                                                <?php echo esc_html($amenity_name); ?>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="description"><?php _e('No amenities selected for filter display.', 'hostaway-integration'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <p class="submit">
                    <button type="submit" class="button button-primary"><?php _e('Save Display Preferences', 'hostaway-integration'); ?></button>
                </p>
            </form>
        <?php else: ?>
            <p><?php _e('No amenities found. Please sync properties first.', 'hostaway-integration'); ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Tab: Debug Info -->
    <div id="tab-debug" class="hostaway-tab-content" style="display: none;">
        <h2><?php _e('Debug Information', 'hostaway-integration'); ?></h2>
        
        <?php
        $last_error = get_option('hostaway_last_error', '');
        $last_response = get_option('hostaway_last_api_response', array());
        ?>
        
        <?php if (!empty($last_error) || !empty($last_response)): ?>
            <table class="form-table">
                <?php if (!empty($last_error)): ?>
                <tr>
                    <th scope="row"><?php _e('Last Error', 'hostaway-integration'); ?></th>
                    <td>
                        <code style="display: block; padding: 10px; background: #f5f5f5; border-radius: 4px;"><?php echo esc_html($last_error); ?></code>
                    </td>
                </tr>
                <?php endif; ?>
                
                <?php if (!empty($last_response['code'])): ?>
                <tr>
                    <th scope="row"><?php _e('Last API Response Code', 'hostaway-integration'); ?></th>
                    <td><code><?php echo esc_html($last_response['code']); ?></code></td>
                </tr>
                <?php endif; ?>
                
                <?php if (!empty($last_response['body'])): ?>
                <tr>
                    <th scope="row"><?php _e('Last API Response', 'hostaway-integration'); ?></th>
                    <td>
                        <textarea rows="10" style="width: 100%;" readonly><?php echo esc_html($last_response['body']); ?></textarea>
                    </td>
                </tr>
                <?php endif; ?>
            </table>
            <p class="submit">
                <a href="?page=hostaway-settings&clear_debug=1" class="button"><?php _e('Clear Debug Info', 'hostaway-integration'); ?></a>
            </p>
        <?php else: ?>
            <p><?php _e('No debug information available.', 'hostaway-integration'); ?></p>
        <?php endif; ?>
    </div>
</div>

<style>
.hostaway-settings-page .hostaway-tab-content {
    display: none;
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    border-top: none;
    margin-top: -1px;
}
.hostaway-settings-page .hostaway-tab-content.active,
.hostaway-settings-page .hostaway-tab-content:first-of-type {
    display: block;
}

/* Amenities Filter UI */
.hostaway-amenities-filter-wrapper {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-top: 20px;
}

.hostaway-amenities-list-left table {
    margin-top: 0;
}

.hostaway-amenities-list-left tbody tr.selected {
    background: #f0f7ff;
}

.hostaway-amenities-list-left tbody tr:hover {
    background: #e8f5e9;
    cursor: pointer;
}

.hostaway-amenities-selected-right {
    background: #f9f9f9;
    padding: 20px;
    border-radius: 8px;
    height: fit-content;
    position: sticky;
    top: 40px;
}

.selected-amenities-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.selected-amenities-list li {
    padding: 8px 12px;
    margin: 5px 0;
    background: #fff;
    border-radius: 4px;
    border-left: 3px solid #2271b1;
}

@media (max-width: 1024px) {
    .hostaway-amenities-filter-wrapper {
        grid-template-columns: 1fr;
    }
    .hostaway-amenities-selected-right {
        position: relative;
        top: 0;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Set default active tab on page load (API Settings)
    $('.nav-tab[href="#tab-api"]').addClass('nav-tab-active');
    $('.hostaway-tab-content#tab-api').addClass('active').show();
    
    // Tab switching
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        const targetTab = $(this).attr('href');
        
        // Update tabs
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        // Update content
        $('.hostaway-tab-content').removeClass('active').hide();
        $(targetTab).addClass('active').show();
    });
    
    // Select all amenities
    $('#select-all-amenities').on('change', function() {
        $('input[name="amenity_names[]"]').prop('checked', $(this).prop('checked'));
        updateSelectedAmenities();
    });
    
    // Individual amenity checkbox change
    $('input[name="amenity_names[]"]').on('change', function() {
        const row = $(this).closest('tr');
        if ($(this).is(':checked')) {
            row.addClass('selected');
        } else {
            row.removeClass('selected');
        }
        updateSelectedAmenities();
    });
    
    // Update selected amenities preview
    function updateSelectedAmenities() {
        const selected = [];
        $('input[name="amenity_names[]"]:checked').each(function() {
            selected.push($(this).val());
        });
        
        // Update preview - this will be done via AJAX on save
    }
    
    // Amenities form AJAX save
    $('#amenities-display-form').on('submit', function(e) {
        e.preventDefault();
        
        var amenityNames = [];
        $(this).find('input[name="amenity_names[]"]:checked').each(function() {
            amenityNames.push($(this).val());
        });
        
        $.ajax({
            url: hostawayAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hostaway_update_amenities_display',
                nonce: hostawayAdmin.nonce,
                amenity_names: amenityNames
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php _e('Display preferences saved!', 'hostaway-integration'); ?>');
                    location.reload();
                }
            }
        });
    });
    
    // Map icon uploader
    var mapIconUploader;
    $('#upload-map-icon-btn').on('click', function(e) {
        e.preventDefault();
        
        if (mapIconUploader) {
            mapIconUploader.open();
            return;
        }
        
        mapIconUploader = wp.media({
            title: '<?php _e('Choose Map Icon', 'hostaway-integration'); ?>',
            button: {
                text: '<?php _e('Use this icon', 'hostaway-integration'); ?>'
            },
            multiple: false,
            library: {
                type: 'image'
            }
        });
        
        mapIconUploader.on('select', function() {
            var attachment = mapIconUploader.state().get('selection').first().toJSON();
            $('#hostaway_custom_map_icon').val(attachment.url);
            $('#map-icon-preview').html('<img src="' + attachment.url + '" alt="Map Icon" style="max-width: 50px; max-height: 50px; display: block;" />');
            $('#remove-map-icon-btn').show();
        });
        
        mapIconUploader.open();
    });
    
    // Remove map icon
    $('#remove-map-icon-btn').on('click', function(e) {
        e.preventDefault();
        $('#hostaway_custom_map_icon').val('');
        $('#map-icon-preview').html('');
        $(this).hide();
    });
});
</script>

<?php
$last_error = get_option('hostaway_last_error', '');
$last_response = get_option('hostaway_last_api_response', array());

if (!empty($last_error) || !empty($last_response)):
    wp_localize_script('hostaway-admin', 'hostawayAdmin', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('hostaway_admin_nonce')
    ));
endif;
?>
