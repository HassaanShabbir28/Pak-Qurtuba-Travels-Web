<?php
/**
 * Section template. Used by: hotel-reservations:makkah_madinah.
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
    <div class="section-head section-head--split" data-reveal>
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>

    <div class="tiers" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'tiers')) as $i => $row) : ?>
      <article class="tier">
        <p class="tier__tag"><?php pq_h($row['tag']); ?></p>
        <h3><?php pq_h($row['heading']); ?></h3>
        <p><?php pq_h($row['text']); ?></p>
      </article><?php endforeach; ?>
    </div>

    <div class="split" data-reveal>
      <div class="split__media">
        <?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 1024px) 50vw, 100vw']); ?>
      </div>
      <div class="split__body">
        <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
        <ul class="ticks">
          <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
          <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> <?php pq_h($row['item']); ?></li><?php endforeach; ?>
        </ul>
        <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
        <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </div>
    </div>
  </div>
</section>
