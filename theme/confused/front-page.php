<?php
/**
 * Home page: breaker-board house hero, accreditation strip, circuit schedule, on-site photos, landlord band, why choose us, steps, projects, reviews, advice, areas, FAQs, quote.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<section class="hero">
    <div class="wrap">
        <div class="hero-text">
            <h1><?php echo esc_html(cf_opt('home_title')); ?></h1>
            <p class="lead"><?php echo esc_html(cf_opt('home_lead')); ?></p>
            <div class="actions">
                <a class="btn volt" href="#quote">Get a free quote</a>
                <a class="btn ghost" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> Call <?php echo esc_html(cf_phone()); ?></a>
            </div>
            <ul class="facts">
                <?php foreach (cf_lines(cf_opt('home_facts')) as $f) : ?><li><?php echo esc_html($f); ?></li><?php endforeach; ?>
            </ul>
        </div>
        <div class="hero-art"><?php cf_part('house', ['on' => ['emergency']]); ?></div>
        <?php cf_part('breaker-board'); ?>
    </div>
</section>

<?php cf_part('sections', ['section' => 'accred']); ?>

<section class="pad" id="services" aria-labelledby="services-h">
    <div class="wrap">
        <h2 id="services-h"><?php echo esc_html(cf_opt('home_services_title')); ?></h2>
        <p class="intro"><?php echo esc_html(cf_opt('home_services_intro')); ?></p>
        <?php cf_part('schedule'); ?>
    </div>
</section>

<?php
cf_part('sections', ['section' => 'onsite']);
cf_part('sections', ['section' => 'landlord']);
cf_part('sections', ['section' => 'why']);
cf_part('sections', ['section' => 'steps']);
cf_part('sections', ['section' => 'projects']);
cf_part('sections', ['section' => 'reviews']);
cf_part('sections', ['section' => 'news']);
cf_part('sections', ['section' => 'areas']);
cf_part('faq', ['faqs' => cf_faqs(get_option('page_on_front')), 'title' => cf_opt('faq_title'), 'intro' => cf_opt('faq_intro'), 'alt' => true]);
cf_part('sections', ['section' => 'quote']);
get_footer();
