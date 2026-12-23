<?php
/**
 * Section template. Used by: umrah-packages:packages.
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
<section class="<?php echo esc_attr($a['a0']); ?>" id="<?php echo esc_attr($a['a1']); ?>" aria-labelledby="<?php echo esc_attr($a['a2']); ?>">
  <div class="container">
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <div class="card-grid">
      <?php foreach (pq_package_rows('umrah') as $i => $row) : ?>
      <article class="card" data-reveal>
        <div class="card__media"><?php pq_picture($row['image'], ['sizes' => '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw']); ?></div>
        <div class="card__body">
          <p class="card__kicker"><?php pq_h($row['kicker']); ?></p>
          <h3 class="card__title"><a<?php pq_link_attrs($row['title']); ?>><?php pq_link_title($row['title']); ?></a></h3>
          <p><?php pq_h($row['text']); ?></p>
        </div>
      </article><?php endforeach; ?>
    </div>
  </div>
</section>
