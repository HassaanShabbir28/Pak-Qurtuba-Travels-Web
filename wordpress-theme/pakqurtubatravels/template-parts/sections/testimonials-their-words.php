<?php
/**
 * Section template. Used by: testimonials:their_words.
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
    <div class="exp-reviews" data-reveal>
      <?php foreach (pq_review_rows('list') as $i => $row) : ?>
      <figure class="exp-review"><svg class="icon exp-review__mark" aria-hidden="true"><use href="#i-quote"/></svg><blockquote><p><?php pq_h($row['quote']); ?></p></blockquote><figcaption><?php pq_h($row['caption']); ?></figcaption></figure><?php endforeach; ?>
    </div>
  </div>
</section>
