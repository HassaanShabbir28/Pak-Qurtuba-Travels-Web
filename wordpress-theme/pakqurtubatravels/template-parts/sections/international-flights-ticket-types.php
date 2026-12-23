<?php
/**
 * Section template. Used by: international-flights:ticket_types.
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
<section class="<?php echo esc_attr($a['a0']); ?>">
  <div class="container">
    <div class="section-head section-head--center" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <div class="features features--3" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'features')) as $i => $row) : ?>
      <div class="feature">
        <span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg></span>
        <h3><?php pq_h($row['heading']); ?></h3>
        <p><?php pq_h($row['text']); ?></p>
      </div><?php endforeach; ?>
    </div>
  </div>
</section>
