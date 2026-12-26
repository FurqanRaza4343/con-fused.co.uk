<?php
/**
 * Inner-page hero. Vars: eyebrow, title, lead, image_id, show_cta (bool), facts (bool)
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
$image_id = $image_id ?? 0;
$portrait = false;
if ($image_id) {
    $m = wp_get_attachment_metadata($image_id);
    $portrait = !empty($m['width']) && !empty($m['height']) && $m['height'] > $m['width'];
}
?>
<section class="page-hero<?php echo $image_id ? ' has-img' : ''; ?>">
    <div class="wrap">
        <?php cf_render_breadcrumbs('crumbs on-dark'); ?>
        <div class="ph-grid">
            <div class="ph-text">
                <?php if (!empty($eyebrow)) : ?><p class="eyebrow"><?php echo esc_html($eyebrow); ?></p><?php endif; ?>
                <h1><?php echo esc_html($title); ?></h1>
                <?php if (!empty($lead)) : ?><p class="lead"><?php echo wp_kses_post(cf_tokens($lead)); ?></p><?php endif; ?>
                <?php if (!empty($show_cta)) : ?>
                    <div class="actions">
                        <a class="btn volt" href="#enquiry">Get a free quote</a>
                        <a class="btn ghost" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <?php echo esc_html(cf_phone()); ?></a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($facts)) { cf_part('sections', ['section' => 'trust']); } ?>
            </div>
            <?php if ($image_id) : ?>
                <div class="ph-img skel<?php echo $portrait ? ' portrait' : ''; ?>"><?php echo cf_img($image_id, $portrait ? 'large' : 'cf-hero', ['loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => $portrait ? '(min-width: 900px) 440px, 100vw' : '(min-width: 900px) 520px, 100vw']); ?></div>
            <?php endif; ?>
        </div>
    </div>
</section>
