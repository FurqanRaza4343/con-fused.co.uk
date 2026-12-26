<?php
/**
 * Sticky quote card used beside page content. Vars: $preset (service label, optional)
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
?>
<aside class="side-quote" id="enquiry" aria-labelledby="sq-h">
    <h2 id="sq-h" class="h3">Get a free quote</h2>
    <p class="muted">Tell us what you need and we will come back to you. Urgent? Ring us.</p>
    <a class="big" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <?php echo esc_html(cf_phone()); ?></a>
    <?php cf_render_form(['id' => 'enquiry-form', 'preset' => $preset ?? '']); ?>
</aside>
