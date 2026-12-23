<?php
/**
 * Section template. Used by: home:visa_services.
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
  <div class="container visa-band__inner">
    <div class="visa-band__media" data-reveal>
      <?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 1024px) 45vw, 100vw']); ?>
      <div class="visa-band__card">
        <p class="visa-band__card-title"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg><?php pq_h(pq_f($p, 'card_title')); ?></p>
        <ul class="check-list" role="list">
          <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
          <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?>
        </ul>
        <p class="fine-print"><?php pq_h(pq_f($p, 'text')); ?></p>
      </div>
    </div>
    <div class="visa-band__copy">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <ul class="visa-band__chips" role="list">
        <?php foreach (pq_rows(pq_f($p, 'chips')) as $i => $row) : ?>
        <li class="chip"><?php pq_h($row['item']); ?></li><?php endforeach; ?>
      </ul>
      <p class="fine-print visa-band__disclaimer"><?php pq_h(pq_f($p, 'disclaimer')); ?></p>
      <a class="btn"<?php pq_link_attrs(pq_f($p, 'button')); ?>><?php pq_link_title(pq_f($p, 'button')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
  </div>
</section>
