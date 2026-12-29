<?php
/**
 * Section template. Used by: blog:all_guides.
 * Markup is identical to the approved static design. Content comes from ACF fields
 * named {prefix}_{field}; $a holds the section's id attributes.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
$prefix = $args['prefix'];
$p = $prefix . '_';
$a = $args['a'] ?? [];
if (!pq_section_on($prefix)) return;
?>
<section class="<?php echo esc_attr($a['a0']); ?>" aria-labelledby="<?php echo esc_attr($a['a1']); ?>">
  <div class="container">
    <div class="section-head" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
    </div>
    <?php $rows = pq_post_rows(); $per = 6; ?>
    <div class="card-grid" id="all-guides-grid">
      <?php foreach ($rows as $i => $row) : ?>
      <article class="card" data-reveal<?php echo $i >= $per ? ' hidden data-more' : ''; ?><?php if (isset($row['article_style']) && $row['article_style'] !== '') echo ' style="' . esc_attr($row['article_style']) . '"'; ?>>
        <div class="card__media"><?php pq_picture($row['image'], ['sizes' => '(min-width: 1024px) 33vw, 100vw']); ?></div>
        <div class="card__body">
          <p class="card__kicker"><?php pq_h($row['kicker']); ?></p>
          <h3 class="card__title"><a<?php pq_link_attrs($row['title']); ?>><?php pq_link_title($row['title']); ?></a></h3>
          <p><?php pq_h($row['text']); ?></p>
        </div>
      </article><?php endforeach; ?>
    </div>
    <?php if (count($rows) > $per) : ?>
    <div class="guides-more">
      <button type="button" class="btn btn--ghost" data-load-more="#all-guides-grid" data-step="<?php echo (int) $per; ?>" aria-controls="all-guides-grid">Load more guides</button>
    </div>
    <script>
    document.querySelectorAll('[data-load-more]').forEach(function (b) {
      b.addEventListener('click', function () {
        var g = document.querySelector(b.dataset.loadMore), step = +b.dataset.step || 6;
        var next = g.querySelectorAll('[data-more][hidden]');
        for (var i = 0; i < next.length && i < step; i++) { next[i].hidden = false; next[i].classList.add('is-visible'); }
        if (next.length <= step) b.parentNode.remove();
      });
    });
    </script>
    <?php endif; ?>
  </div>
</section>
