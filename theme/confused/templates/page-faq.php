<?php
/**
 * Template Name: FAQs
 * Every question grouped by topic, with a search box and topic links. Questions are edited in the page's
 * "Frequently asked questions" box (each row can have a topic heading).
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args(['show_cta' => false]));
    $faqs = cf_faqs();
    $groups = [];
    foreach ($faqs as $f) { $groups[$f['g'] !== '' ? $f['g'] : 'General'][] = $f; }
    ?>
    <section class="pad faq-page" aria-label="Questions and answers">
        <div class="wrap">
            <?php if (trim(get_the_content())) : ?><div class="prose faq-intro"><?php the_content(); ?></div><?php endif; ?>
            <?php if ($faqs) : ?>
            <div class="faq-tools">
                <label class="faq-search"><span class="sr">Search the questions</span>
                    <input type="search" id="faq-q" placeholder="Search questions, e.g. EICR, landlord, PAT" autocomplete="off" data-faq-search>
                </label>
                <ul class="chips chips-sm" aria-label="Topics">
                    <?php foreach (array_keys($groups) as $i => $g) : ?>
                        <li><a href="#topic-<?php echo (int) $i; ?>"><?php echo esc_html($g); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <p class="faq-count muted" data-faq-count aria-live="polite"><?php echo (int) count($faqs); ?> questions</p>
            </div>
            <div class="faq-groups" data-faq-groups>
                <?php foreach (array_keys($groups) as $i => $g) : ?>
                    <section class="faq-group" id="topic-<?php echo (int) $i; ?>" aria-labelledby="topic-h-<?php echo (int) $i; ?>">
                        <h2 id="topic-h-<?php echo (int) $i; ?>"><?php echo esc_html($g); ?></h2>
                        <div class="faq-list">
                            <?php foreach ($groups[$g] as $f) { cf_render_faq_item($f); } ?>
                        </div>
                    </section>
                <?php endforeach; ?>
                <p class="faq-none" data-faq-none hidden>No question matches that. Call <a href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo esc_html(cf_phone()); ?></a> and we will answer it.</p>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
endwhile;
cf_part('sections', ['section' => 'reviews']);
cf_part('sections', ['section' => 'quote', 'title' => 'Still have a question?', 'intro' => 'Ask us. Urgent? Ring, do not wait for a reply.']);
get_footer();
