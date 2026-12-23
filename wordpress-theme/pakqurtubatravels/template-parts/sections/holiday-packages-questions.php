<?php
/**
 * Section template. Used by: holiday-packages:questions.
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
  <div class="container faq-home__inner">
    <div class="faq-home__aside">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <div class="faq-home__contact">
        <a class="btn btn--whatsapp"<?php pq_link_attrs(pq_f($p, 'button')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg><?php pq_link_title(pq_f($p, 'button')); ?></a>
        <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </div>
    </div>
    <div class="accordion" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
      <details class="accordion__item" name="faq-holiday"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
    </div>
  </div>
</section>
