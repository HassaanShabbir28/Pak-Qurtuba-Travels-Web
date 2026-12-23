<?php
/**
 * Section template. Used by: home:booking_works.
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
    <div class="section-head section-head--center">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <ol class="steps__list" role="list">
      <?php foreach (pq_rows(pq_f($p, 'steps')) as $i => $row) : ?>
      <li class="step" data-reveal<?php if (isset($row['item_style']) && $row['item_style'] !== '') echo ' style="' . esc_attr($row['item_style']) . '"'; ?>>
        <span class="step__num"><?php pq_h($row['num']); ?></span>
        <h3><?php pq_h($row['heading']); ?></h3>
        <p><?php pq_h($row['text']); ?></p>
      </li><?php endforeach; ?>
    </ol>
  </div>
</section>
