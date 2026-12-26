<?php
/**
 * FAQ accordion section. Vars: faqs (array, default = this page's FAQs), title, intro, alt (bool), limit (int)
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
$faqs = $faqs ?? cf_faqs();
if (!empty($limit)) { $faqs = array_slice($faqs, 0, (int) $limit); }
if (!$faqs) { return; }
$title = $title ?? cf_opt('faq_title');
$intro = $intro ?? '';
?>
<section class="pad faq-sec<?php echo !empty($alt) ? ' alt' : ''; ?>" id="faq" aria-labelledby="faq-h">
    <div class="wrap faq-grid">
        <div class="faq-head reveal">
            <p class="kicker">FAQs</p>
            <h2 id="faq-h"><?php echo esc_html($title); ?></h2>
            <?php if ($intro) : ?><p class="intro"><?php echo esc_html($intro); ?></p><?php endif; ?>
            <div class="faq-help">
                <strong>Still have a question?</strong>
                <a class="head-phone" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <?php echo esc_html(cf_phone()); ?></a>
                <a class="more" href="<?php echo esc_url(home_url('/contact/#enquiry')); ?>">Send us a message <?php echo cf_icon('arrow'); ?></a>
            </div>
        </div>
        <div class="faq-list">
            <?php foreach ($faqs as $f) { cf_render_faq_item($f, 'reveal'); } ?>
        </div>
    </div>
</section>
