<?php
/**
 * Template Name: Thank you
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<section class="pad thanks">
    <div class="wrap narrow center">
        <div class="tick"><?php echo cf_icon('check'); ?></div>
        <h1>Thank you, we have your message</h1>
        <p class="lead-dark">We will be in touch shortly. If it is urgent, please do not wait for a reply.</p>
        <p><a class="btn alarm" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> Call <?php echo esc_html(cf_phone()); ?></a>
        <a class="btn dark" href="<?php echo esc_url(home_url('/')); ?>">Back to the home page</a></p>
    </div>
</section>
<?php get_footer();
