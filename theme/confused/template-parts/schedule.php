<?php
/**
 * Circuit-schedule service list: one line per service page under Electrical and Fire & Security.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
$rows = [];
foreach (['electrical', 'fire-and-security'] as $slug) {
    $parent = get_page_by_path($slug);
    if (!$parent) { continue; }
    foreach (cf_children($parent->ID) as $c) { $rows[] = $c; }
}
if (!$rows) { return; }
$n = 0;
?>
<div class="schedule reveal">
    <?php foreach ($rows as $r) : $n++; ?>
        <details>
            <summary><span class="cct" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $n)); ?></span><span class="st"><?php echo esc_html(get_the_title($r)); ?></span></summary>
            <div class="sd">
                <p><?php echo esc_html(wp_strip_all_tags(cf_summary($r->ID, 30))); ?></p>
                <a class="more" href="<?php echo esc_url(get_permalink($r)); ?>">See <?php echo esc_html(get_the_title($r)); ?> <?php echo cf_icon('arrow'); ?></a>
            </div>
        </details>
    <?php endforeach; ?>
</div>
