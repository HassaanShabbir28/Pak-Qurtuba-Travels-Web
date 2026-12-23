<?php
/**
 * Section template. Used by: family-umrah:inclusions, premium-hajj:inclusions, premium-umrah:inclusions, standard-hajj:inclusions, umrah-essentials:inclusions.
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
    <div class="pk-inc">
      <div class="pk-inc__col" data-reveal>
        <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
        <ul class="ticks" role="list"><?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?></ul>
      </div>
      <div class="pk-inc__col pk-inc__col--out" data-reveal>
        <h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3>
        <ul class="pk-out" role="list"><?php foreach (pq_rows(pq_f($p, 'items_2')) as $i => $row) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?></ul>
      </div>
    </div>
  </div>
</section>
