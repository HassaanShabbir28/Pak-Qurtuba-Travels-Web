<?php
/**
 * Section template. Used by: family-umrah:day_by_day, premium-hajj:day_by_day, premium-umrah:day_by_day, standard-hajj:day_by_day, umrah-essentials:day_by_day.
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
    <div class="section-head">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
    </div>
    <ol class="pk-days" role="list" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'days')) as $i => $row) : ?>
      <li class="pk-day"><p class="pk-day__when"><?php pq_h($row['when']); ?></p><div><h3><?php pq_h($row['heading']); ?></h3><p><?php pq_h($row['text']); ?></p></div></li><?php endforeach; ?>
    </ol>
    <p class="note"><svg class="icon" aria-hidden="true"><use href="#i-info"/></svg><span><?php pq_h(pq_f($p, 'note')); ?></span></p>
  </div>
</section>
