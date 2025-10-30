<?php
/**
 * Single Property Template
 * 
 * WordPress template for single property pages
 */

get_header(); ?>

<main id="main" class="site-main">
    <?php
    while (have_posts()) :
        the_post();
        include HOSTAWAY_PLUGIN_DIR . 'public/templates/property-single.php';
    endwhile;
    ?>
</main>

<?php
get_footer();
