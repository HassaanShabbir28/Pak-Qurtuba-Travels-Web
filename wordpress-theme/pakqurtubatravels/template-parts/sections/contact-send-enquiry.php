<?php
/**
 * Section template. Used by: contact:send_enquiry.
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
  <div class="container contact-main">
    <div class="contact-main__form" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <?php pq_form(pq_f($p, 'form'), ['p' => $a['a4'], 'subject' => pq_f($p, 'form_subject')]); ?>
    </div>

    <div class="contact-main__side">
      <div class="map-card" data-reveal>
        <div class="map-card__art" aria-hidden="true">
          <span class="map-card__pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span>
        </div>
        <div class="map-card__body">
          <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
          <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
          <p class="map-card__hours"><?php pq_h(pq_f($p, 'hours')); ?></p>
          <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right"/></svg></a>
        </div>
      </div>
      <div class="side-card" data-reveal>
        <h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3>
        <ol class="contact-steps">
          <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
          <li><?php pq_h($row['item']); ?></li><?php endforeach; ?>
        </ol>
      </div>
    </div>
  </div>
</section>
