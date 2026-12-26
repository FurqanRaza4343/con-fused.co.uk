<?php
/**
 * Template Name: Booking
 * Shows the booking calendar embed if one is set in Con-Fused > Settings, otherwise the enquiry form.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args());
    $embed = cf_opt('booking_url');
    ?>
    <section class="pad">
        <div class="wrap<?php echo $embed ? '' : ' narrow'; ?>">
            <?php if (trim(get_the_content())) : ?><div class="prose"><?php the_content(); ?></div><?php endif; ?>
            <?php if ($embed) : ?>
                <div class="embed-book">
                    <iframe src="<?php echo esc_url($embed); ?>" title="Book an appointment" loading="lazy" width="100%" height="900"></iframe>
                </div>
            <?php else : ?>
                <div class="side-quote" id="enquiry"><h2 class="h3">Request an appointment</h2><?php cf_render_form(['id' => 'enquiry-form']); ?></div>
            <?php endif; ?>
        </div>
    </section>
    <?php
endwhile;
get_footer();
