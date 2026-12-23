<?php
/**
 * Section template. Used by: hajj-packages:register_interest_hajj, umrah-packages:plan_umrah, family-umrah:enquiry, premium-hajj:enquiry, premium-umrah:enquiry, standard-hajj:enquiry, umrah-essentials:enquiry.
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
  <div class="container layout-aside">
    <?php pq_form(pq_f($p, 'form'), ['p' => $a['a3'], 'heading' => pq_f($p, 'form_heading'), 'subject' => pq_f($p, 'form_subject')]); ?>
    <aside class="layout-aside__side side-card side-card--dark" aria-label="Talk to our team">
      <p class="pk-side__title"><?php pq_h(pq_f($p, 'side_title')); ?></p>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <ul class="contact-lines" role="list">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li><a<?php pq_link_attrs($row['item']); ?>><svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg><?php pq_link_title($row['item']); ?></a></li><?php endforeach; ?>
      </ul>
      <ul class="ticks" role="list"><?php foreach (pq_rows(pq_f($p, 'items_2')) as $i => $row) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?></ul>
    </aside>
  </div>
</section>
