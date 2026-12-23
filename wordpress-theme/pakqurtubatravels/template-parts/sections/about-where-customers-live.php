<?php
/**
 * Section template. Used by: about:where_customers_live.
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
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <ul class="about-countries" role="list" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
      <li><span class="about-countries__code"><?php pq_h($row['code']); ?></span><h3><?php pq_h($row['heading']); ?></h3><p><?php pq_h($row['text']); ?></p></li><?php endforeach; ?>
    </ul>
  </div>
</section>
