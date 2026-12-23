<?php
/**
 * Section template. Used by: contact:customers_abroad.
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
    <div class="table-wrap" data-reveal>
      <table class="table">
        <caption class="visually-hidden"><?php pq_h(pq_f($p, 'caption')); ?></caption>
        <thead><tr><?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?><th scope="col"><?php pq_h($row['column']); ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach (pq_rows(pq_f($p, 'rows')) as $i => $row) : ?>
          <tr><th scope="row"><?php pq_h($row['column']); ?></th><td><?php pq_h($row['cell']); ?></td><td><?php pq_h($row['cell_2']); ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="contact-note" data-reveal><?php pq_h(pq_f($p, 'text')); ?></p>
  </div>
</section>
