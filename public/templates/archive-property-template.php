<?php
/**
 * Property Archive Template
 * 
 * WordPress template for property archive pages
 */

get_header(); ?>

<main id="main" class="site-main">
    <?php echo do_shortcode('[hostaway_properties]'); ?>
</main>

<?php
get_footer();
