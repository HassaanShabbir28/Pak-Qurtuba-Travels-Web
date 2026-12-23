<?php
/**
 * Section template. Used by: umrah-essentials:at_glance_v4.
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
  <div class="container pk-glance">
    <div class="pk-glance__text" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <div class="pk-split" aria-label="8 nights in Makkah, 7 nights in Madinah">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <span<?php if (isset($row['text_style']) && $row['text_style'] !== '') echo ' style="' . esc_attr($row['text_style']) . '"'; ?>><?php pq_h($row['text']); ?></span><?php endforeach; ?>
        </div>
    </div>
    <dl class="pk-facts" data-reveal><?php foreach (pq_rows(pq_f($p, 'items_2')) as $i => $row) : ?><div><dt><?php pq_h($row['term']); ?></dt><dd><?php pq_h($row['detail']); ?></dd></div><?php endforeach; ?></dl>
  </div>
</section>
