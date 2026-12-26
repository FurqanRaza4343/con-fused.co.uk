<?php
/**
 * "Flip a switch" service picker. Text comes from Con-Fused > Settings and each page's short summary.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

$defaults = [
    'emergency' => 'Power out, burning smell or a board that keeps tripping? Our emergency electricians are on call 24/7.',
    'rewire'    => 'Full or partial rewires. We check what you have first and tell you what actually needs replacing.',
    'board'     => 'Swap an old fuse box for a modern consumer unit with RCD protection, to current wiring regulations.',
    'eicr'      => 'Condition reports for landlords, homeowners and businesses, including fixed wire testing.',
    'ev'        => 'A home or workplace charge point, so you are not hunting for one.',
    'fire'      => 'Fire protection, emergency lighting and security systems, designed and installed.',
];
$items = [];
foreach (cf_lines(cf_opt('home_breakers')) as $line) {
    $p = array_map('trim', explode('|', $line));
    if (count($p) < 4 || !isset($defaults[$p[0]])) { continue; }
    $page = get_page_by_path(trim($p[2], '/'));
    $text = ($page && cf_meta($page->ID, 'summary')) ? cf_meta($page->ID, 'summary') : $defaults[$p[0]];
    $items[] = [
        'key' => $p[0], 'label' => $p[1], 'url' => $page ? get_permalink($page) : home_url($p[2]),
        'cta' => $p[3], 'text' => $text, 'img' => $page ? get_post_thumbnail_id($page->ID) : 0,
    ];
}
if (!$items) { return; }
?>
<div class="board" data-board>
    <div class="boardhead">
        <h2 class="h3"><?php echo esc_html(cf_opt('home_breakers_title')); ?></h2>
        <button type="button" class="linklike" data-all aria-pressed="false">Switch everything on</button>
    </div>
    <div class="breakers" role="group" aria-label="Services">
        <?php foreach ($items as $i => $it) : ?>
            <button type="button" class="breaker" data-b="<?php echo esc_attr($it['key']); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>" aria-controls="bp-<?php echo esc_attr($it['key']); ?>">
                <span class="lever" aria-hidden="true"></span><?php echo esc_html($it['label']); ?>
            </button>
        <?php endforeach; ?>
    </div>
    <div class="detail" aria-live="polite">
        <?php foreach ($items as $i => $it) : ?>
            <div class="detail-panel" id="bp-<?php echo esc_attr($it['key']); ?>" data-p="<?php echo esc_attr($it['key']); ?>"<?php echo $i === 0 ? '' : ' hidden'; ?>>
                <div class="detail-text">
                    <h3><?php echo esc_html($it['label']); ?></h3>
                    <p><?php echo esc_html(cf_tokens($it['text'])); ?></p>
                    <a class="btn volt" href="<?php echo esc_url($it['url']); ?>"><?php echo esc_html($it['cta']); ?></a>
                </div>
                <?php if ($it['img']) : ?>
                    <div class="detail-img"><?php echo cf_img($it['img'], 'cf-card', ['alt' => '', 'sizes' => '(min-width: 900px) 240px, 100vw']); ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
