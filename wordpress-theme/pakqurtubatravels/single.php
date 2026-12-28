<?php
/**
 * Travel guide (blog post). Article text is the post content; the heading, sidebar card and closing
 * call to action are in the "Travel Guide Details" field group. The table of contents is built from
 * the H2 headings in the article.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	$id = get_the_ID();
	$content = apply_filters('the_content', get_the_content());
	// table of contents from the H2 headings (ids are added when missing)
	$toc = [];
	$content = preg_replace_callback('~<h2([^>]*)>(.*?)</h2>~s', function ($m) use (&$toc) {
		$attrs = $m[1];
		if (preg_match('~\bid="([^"]+)"~', $attrs, $i)) $anchor = $i[1];
		else { $anchor = sanitize_title(wp_strip_all_tags($m[2])); $attrs .= ' id="' . esc_attr($anchor) . '"'; }
		$toc[] = [$anchor, wp_strip_all_tags($m[2])];
		return '<h2' . $attrs . '>' . $m[2] . '</h2>';
	}, $content);
	$heading = get_field('guide_heading') ?: get_the_title();
	$side_btn = get_field('guide_side_button');
	$cta_1 = get_field('guide_cta_button');
	$cta_2 = get_field('guide_cta_button_2');
	$c = pq_contact();
	$related = pq_post_rows($id, 2);
	?>
<section class="page-hero">
  <?php if (has_post_thumbnail()) : ?><div class="page-hero__media"><?php pq_picture(get_post_thumbnail_id(), ['sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high']); ?></div><?php endif; ?>
  <div class="container page-hero__inner">
    <?php pq_breadcrumbs(); ?>
    <h1><?php pq_h($heading); ?></h1>
    <p class="post-byline">By <?php pq_t(get_field('guide_author') ?: 'Pak Qurtuba Travels team'); ?> · <time datetime="<?php echo esc_attr(get_the_date('Y-m-d')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time></p>
  </div>
</section>

<section class="section">
  <div class="container layout-aside">
    <article class="prose post-body">
      <?php echo pq_fix_links($content); // phpcs:ignore ?>
    </article>

    <aside class="layout-aside__side">
      <?php if ($toc) : ?>
      <nav class="toc side-card" aria-label="In this guide">
        <p class="toc__title">In this guide</p>
        <ol>
          <?php foreach ($toc as [$anchor, $label]) : ?><li><a href="#<?php echo esc_attr($anchor); ?>"><?php pq_t($label); ?></a></li><?php endforeach; ?>
        </ol>
      </nav>
      <?php endif; ?>

      <div class="side-card side-card--dark">
        <h2><?php pq_h(get_field('guide_side_title') ?: 'Plan your trip with us'); ?></h2>
        <p><?php pq_h(get_field('guide_side_text')); ?></p>
        <div class="contact-lines">
          <a href="<?php echo esc_url($c['phone_href']); ?>"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><?php pq_t($c['phone_display']); ?></a>
          <a href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg><?php pq_t($c['whatsapp_display']); ?></a>
          <span><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg><?php pq_t($c['hours']); ?></span>
        </div>
        <?php if ($side_btn) : ?><a class="btn btn--gold btn--block"<?php pq_link_attrs($side_btn); ?>><?php pq_link_title($side_btn); ?></a><?php endif; ?>
      </div>
    </aside>
  </div>
</section>

<?php if ($related) : ?>
<section class="section section--alt" aria-labelledby="related-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <p class="eyebrow">Keep reading</p>
      <h2 id="related-title">Related guides</h2>
    </div>
    <div class="card-grid">
      <?php foreach ($related as $i => $row) : ?>
      <article class="card" data-reveal<?php echo $i ? ' style="--reveal-delay:' . (90 * $i) . 'ms"' : ''; ?>>
        <div class="card__media"><?php pq_picture($row['image'], ['sizes' => '(min-width: 1024px) 33vw, 100vw']); ?></div>
        <div class="card__body"><p class="card__kicker"><?php pq_h($row['kicker']); ?></p><h3 class="card__title"><a<?php pq_link_attrs($row['title']); ?>><?php pq_link_title($row['title']); ?></a></h3></div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" aria-labelledby="post-cta-title">
  <div class="container">
    <div class="cta-band" data-reveal>
      <div><h2 id="post-cta-title"><?php pq_h(get_field('guide_cta_title')); ?></h2><p><?php pq_h(get_field('guide_cta_text')); ?></p></div>
      <div class="cta-band__actions">
        <?php if ($cta_1) : ?><a class="btn btn--whatsapp"<?php pq_link_attrs($cta_1); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> <?php pq_link_title($cta_1); ?></a><?php endif; ?>
        <?php if ($cta_2) : ?><a class="btn btn--gold"<?php pq_link_attrs($cta_2); ?>><?php pq_link_title($cta_2); ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
	<?php
endwhile;
get_footer();
