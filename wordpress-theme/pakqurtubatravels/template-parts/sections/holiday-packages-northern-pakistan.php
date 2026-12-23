<?php
/**
 * Section template. Used by: holiday-packages:northern_pakistan.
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
  <div class="container">
    <div class="split" data-reveal>
      <div class="split__media">
        <?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 1024px) 50vw, 100vw']); ?>
      </div>
      <div class="split__body">
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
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
