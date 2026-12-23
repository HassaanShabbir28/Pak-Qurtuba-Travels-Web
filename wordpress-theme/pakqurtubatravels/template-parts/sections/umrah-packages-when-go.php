<?php
/**
 * Section template. Used by: umrah-packages:when_go.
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
    <div class="pk-two">
      <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
      <div data-reveal>
        <h3><?php pq_h($row['heading']); ?></h3>
        <p><?php pq_h($row['text']); ?></p>
        <p><?php pq_h($row['text_2']); ?></p>
      </div><?php endforeach; ?>
    </div>
  </div>
</section>
