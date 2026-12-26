<?php
/**
 * Template Name: Contact
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args());
    $maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(cf_opt('company') . ' ' . cf_opt('address'));
    ?>
    <section class="pad">
        <div class="wrap two-col contact-grid">
            <div>
                <?php if (trim(get_the_content())) : ?><div class="prose"><?php the_content(); ?></div><?php endif; ?>
                <ul class="contact-cards">
                    <li><?php echo cf_icon('phone'); ?><div><strong>Call us</strong><a class="big-link" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo esc_html(cf_phone()); ?></a><span><?php echo esc_html(cf_opt('hours')); ?></span></div></li>
                    <li><?php echo cf_icon('mail'); ?><div><strong>Email</strong><a href="mailto:<?php echo esc_attr(cf_email()); ?>"><?php echo esc_html(cf_email()); ?></a></div></li>
                    <li><?php echo cf_icon('pin'); ?><div><strong>Head office</strong><span><?php echo esc_html(cf_opt('address')); ?></span><a href="<?php echo esc_url($maps); ?>" rel="noopener" target="_blank">Open in Google Maps<span class="sr"> (opens in a new tab)</span></a></div></li>
                </ul>
            </div>
            <div class="side">
                <div class="side-quote" id="enquiry">
                    <h2 class="h3">Send us a message</h2>
                    <p class="muted">We will contact you shortly. Urgent? Please ring.</p>
                    <?php cf_render_form(['id' => 'enquiry-form']); ?>
                </div>
            </div>
        </div>
    </section>
    <?php
endwhile;
get_footer();
