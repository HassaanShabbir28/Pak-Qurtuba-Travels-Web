<?php
/**
 * Section template. Used by: services:individual_group_travel.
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
  <div class="container split">
    <div class="split__media" data-reveal>
      <?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 900px) 50vw, 100vw']); ?>
    </div>
    <div class="split__body" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <div class="services-groups">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <div><h3><?php pq_h($row['heading']); ?></h3><p><?php pq_h($row['text']); ?></p></div><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
