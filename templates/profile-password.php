<?php
/**
 * Password form for protected player and team profiles.
 *
 * @package Sports_Player_Platform
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main class="spp-public-wrap">
    <h1><?php echo esc_html(get_the_title(get_queried_object_id())); ?></h1>
    <?php echo get_the_password_form(get_queried_object_id()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core renders the password form. ?>
</main>
<?php get_footer(); ?>
