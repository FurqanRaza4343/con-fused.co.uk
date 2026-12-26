<?php
/**
 * 404 page.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
cf_part('page-hero', ['eyebrow' => 'Error 404', 'title' => 'We cannot find that page', 'lead' => 'The link may be old or mistyped. Try the search, one of the pages below, or ring us and we will point you in the right direction.']);
$quick = ['electrical/emergency-electrician' => 'Emergency electrician', 'electrical/electrical-re-wiring' => 'Rewiring', 'electrical/fixed-wire-testing' => 'EICR and fixed wire testing', 'fire-and-security' => 'Fire and security', 'areas-covered' => 'Areas covered', 'contact' => 'Contact us'];
?>
<section class="pad">
    <div class="wrap narrow">
        <?php get_search_form(); ?>
        <h2 class="h3 mt">Popular pages</h2>
        <ul class="chips">
            <?php foreach ($quick as $path => $label) : $pg = get_page_by_path($path); if (!$pg) { continue; } ?>
                <li><a href="<?php echo esc_url(get_permalink($pg)); ?>"><?php echo esc_html($label); ?></a></li>
            <?php endforeach; ?>
        </ul>
        <p class="mt"><a class="btn alarm" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> Call <?php echo esc_html(cf_phone()); ?></a></p>
    </div>
</section>
<?php get_footer();
