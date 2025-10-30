<?php
/**
 * Reviews Tab Partial
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get reviews from API
global $hostaway_integration;
$listing_id = get_post_meta(get_the_ID(), '_hostaway_listing_id', true);
$reviews = isset($hostaway_integration->api_handler) ? $hostaway_integration->api_handler->get_reviews($listing_id) : null;

// Calculate average rating if reviews exist
$avg_rating = 0;
if (!is_wp_error($reviews) && isset($reviews['result']) && !empty($reviews['result'])) {
    $total_rating = 0;
    $count = 0;
    foreach ($reviews['result'] as $review) {
        if (isset($review['rating']) && $review['rating'] > 0) {
            $total_rating += $review['rating'];
            $count++;
        }
    }
    if ($count > 0) {
        $avg_rating = $total_rating / $count;
    }
}
?>

<div class="hostaway-reviews-tab">
    <?php if ($avg_rating > 0): ?>
        <div class="hostaway-rating-summary">
            <h3><?php _e('Overall Rating', 'hostaway-integration'); ?></h3>
            <div class="hostaway-rating-value">
                <span class="hostaway-rating-number"><?php echo number_format($avg_rating, 1); ?></span>
                <div class="hostaway-stars">
                    <?php
                    $full_stars = floor($avg_rating);
                    $half_star = ($avg_rating - $full_stars) >= 0.5;
                    for ($i = 1; $i <= 5; $i++):
                        if ($i <= $full_stars):
                            echo '<i class="fas fa-star"></i>';
                        elseif ($half_star && $i == $full_stars + 1):
                            echo '<i class="fas fa-star-half-alt"></i>';
                        else:
                            echo '<i class="far fa-star"></i>';
                        endif;
                    endfor;
                    ?>
                </div>
                <p class="hostaway-review-count"><?php echo sprintf(_n('%d Review', '%d Reviews', $count, 'hostaway-integration'), $count); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="hostaway-reviews-list">
        <?php if (!is_wp_error($reviews) && isset($reviews['result']) && !empty($reviews['result'])): ?>
            <?php foreach ($reviews['result'] as $review): ?>
                <div class="hostaway-review-item">
                    <div class="hostaway-review-header">
                        <div class="hostaway-review-author">
                            <strong><?php echo esc_html(isset($review['reviewerName']) ? $review['reviewerName'] : __('Anonymous', 'hostaway-integration')); ?></strong>
                            <?php if (isset($review['reviewDate'])): ?>
                                <span class="hostaway-review-date"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($review['reviewDate']))); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (isset($review['rating'])): ?>
                            <div class="hostaway-review-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?php echo $i <= $review['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($review['text']) && !empty($review['text'])): ?>
                        <div class="hostaway-review-content">
                            <p><?php echo nl2br(esc_html($review['text'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p><?php _e('No reviews available yet.', 'hostaway-integration'); ?></p>
        <?php endif; ?>
    </div>
</div>
