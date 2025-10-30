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
$last_sync = get_option('hostaway_last_sync', '');

$amenities_manager = new Hostaway_Amenities_Manager();
$all_amenities = get_terms(array(
    'taxonomy' => 'amenity',
    'hide_empty' => false,
));
$display_amenities = $amenities_manager->get_display_amenities();
?>

<div class="wrap">
    <h1><?php _e('Hostaway Integration Settings', 'hostaway-integration'); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('hostaway_settings'); ?>
        
        <h2><?php _e('Hostaway API Configuration', 'hostaway-integration'); ?></h2>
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
                        <span class="description"><?php _e('No token generated yet. Click "Validate & Generate Token" below.', 'hostaway-integration'); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"></th>
                <td>
                    <button type="submit" name="hostaway_validate_credentials" class="button button-primary">
                        <?php _e('Validate & Generate Token', 'hostaway-integration'); ?>
                    </button>
                    <p class="description">
                        <?php _e('This will make a test API call to Hostaway to generate an access token.', 'hostaway-integration'); ?>
                    </p>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('Google Maps API', 'hostaway-integration'); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="hostaway_google_maps_api_key"><?php _e('Google Maps API Key', 'hostaway-integration'); ?></label>
                </th>
                <td>
                    <input type="text" id="hostaway_google_maps_api_key" name="hostaway_google_maps_api_key" 
                           value="<?php echo esc_attr($google_maps_key); ?>" class="regular-text" />
                    <p class="description">
                        <?php _e('Enter your Google Maps API Key for map functionality.', 'hostaway-integration'); ?>
                        <a href="https://developers.google.com/maps/documentation/javascript/get-api-key" target="_blank">
                            <?php _e('Get API Key', 'hostaway-integration'); ?>
                        </a>
                    </p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(__('Save Settings', 'hostaway-integration')); ?>
    </form>
    
    <hr>
    
    <h2><?php _e('Sync Settings', 'hostaway-integration'); ?></h2>
    <table class="form-table">
        <tr>
            <th scope="row"><?php _e('Last Sync', 'hostaway-integration'); ?></th>
            <td>
                <?php 
                if (!empty($last_sync)) {
                    echo esc_html(human_time_diff(strtotime($last_sync), current_time('timestamp')) . ' ago');
                    echo ' (' . esc_html($last_sync) . ')';
                } else {
                    _e('Never', 'hostaway-integration');
                }
                ?>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php _e('Manual Sync', 'hostaway-integration'); ?></th>
            <td>
                <form method="post" action="" style="display: inline;">
                    <?php wp_nonce_field('hostaway_settings'); ?>
                    <button type="submit" name="hostaway_sync_now" class="button button-secondary">
                        <?php _e('Sync Now', 'hostaway-integration'); ?>
                    </button>
                </form>
                <p class="description">
                    <?php _e('Syncs all properties from Hostaway. A daily sync runs automatically.', 'hostaway-integration'); ?>
                </p>
            </td>
        </tr>
    </table>
    
    <hr>
    
    <h2><?php _e('Amenities Mapping', 'hostaway-integration'); ?></h2>
    <p class="description">
        <?php _e('Select which amenities should appear in the frontend filter.', 'hostaway-integration'); ?>
    </p>
    
    <?php if (!empty($all_amenities) && !is_wp_error($all_amenities)): ?>
        <form method="post" id="amenities-display-form">
            <?php wp_nonce_field('hostaway_admin_nonce', 'amenities_nonce'); ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 20px;"><input type="checkbox" id="select-all-amenities" /></th>
                        <th><?php _e('Amenity Name', 'hostaway-integration'); ?></th>
                        <th><?php _e('Category', 'hostaway-integration'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_amenities as $amenity): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="amenity_ids[]" value="<?php echo esc_attr($amenity->term_id); ?>" 
                                       <?php checked(in_array($amenity->term_id, $display_amenities)); ?> />
                            </td>
                            <td><?php echo esc_html($amenity->name); ?></td>
                            <td>
                                <?php 
                                $category = get_term_meta($amenity->term_id, 'amenity_category', true);
                                echo esc_html($category ? $category : '—');
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary"><?php _e('Save Display Preferences', 'hostaway-integration'); ?></button>
            </p>
        </form>
    <?php else: ?>
        <p><?php _e('No amenities found. Please sync properties first.', 'hostaway-integration'); ?></p>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    $('#select-all-amenities').on('change', function() {
        $('input[name="amenity_ids[]"]').prop('checked', $(this).prop('checked'));
    });
    
    $('#amenities-display-form').on('submit', function(e) {
        e.preventDefault();
        
        var amenityIds = [];
        $(this).find('input[name="amenity_ids[]"]:checked').each(function() {
            amenityIds.push($(this).val());
        });
        
        $.ajax({
            url: hostawayAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hostaway_update_amenities_display',
                nonce: hostawayAdmin.nonce,
                amenity_ids: amenityIds
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php _e('Display preferences saved!', 'hostaway-integration'); ?>');
                }
            }
        });
    });
});

// Debug info
<?php
$last_error = get_option('hostaway_last_error', '');
$last_response = get_option('hostaway_last_api_response', array());

if (!empty($last_error) || !empty($last_response)):
?>
jQuery(document).ready(function($) {
    $('.wrap').append(`
        <hr>
        <h2><?php _e('Debug Information', 'hostaway-integration'); ?></h2>
        <table class="form-table">
            <?php if (!empty($last_error)): ?>
            <tr>
                <th scope="row"><?php _e('Last Error', 'hostaway-integration'); ?></th>
                <td><code><?php echo esc_js($last_error); ?></code></td>
            </tr>
            <?php endif; ?>
            
            <?php if (!empty($last_response['code'])): ?>
            <tr>
                <th scope="row"><?php _e('Last API Response Code', 'hostaway-integration'); ?></th>
                <td><code><?php echo esc_js($last_response['code']); ?></code></td>
            </tr>
            <?php endif; ?>
            
            <?php if (!empty($last_response['body'])): ?>
            <tr>
                <th scope="row"><?php _e('Last API Response', 'hostaway-integration'); ?></th>
                <td><textarea rows="5" cols="50" readonly><?php echo esc_js($last_response['body']); ?></textarea></td>
            </tr>
            <?php endif; ?>
        </table>
        <p class="submit">
            <a href="?page=hostaway-settings&clear_debug=1" class="button"><?php _e('Clear Debug Info', 'hostaway-integration'); ?></a>
        </p>
    `);
});
<?php endif; ?>
</script>
