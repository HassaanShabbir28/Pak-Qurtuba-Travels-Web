<?php
/**
 * Section template. Used by: home:testimonials.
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
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <div>
        <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
        <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </div>
    </div>

    <div class="t-slider" data-module="testimonials" aria-roledescription="carousel" aria-label="Customer testimonials">
      <div class="t-slider__track">
        <?php foreach (pq_review_rows('slider') as $i => $row) : ?>
        <figure class="t-card" aria-roledescription="slide"<?php if (isset($row['figure_aria_label']) && $row['figure_aria_label'] !== '') echo ' aria-label="' . esc_attr($row['figure_aria_label']) . '"'; ?>>
          <svg class="icon icon--fill t-card__quote" aria-hidden="true"><use href="#i-quote"/></svg>
          <blockquote><p><?php pq_h($row['quote']); ?></p></blockquote>
          <figcaption><span class="t-card__avatar" aria-hidden="true"><svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg></span><span><strong><?php pq_h($row['text']); ?></strong></span></figcaption>
        </figure><?php endforeach; ?>
      </div>
      <div class="t-slider__controls">
        <button class="icon-btn t-slider__btn" type="button" data-dir="-1"><svg class="icon" aria-hidden="true"><use href="#i-chevron-left"/></svg><span class="visually-hidden"><?php pq_h(pq_f($p, 'text')); ?></span></button>
        <div class="t-slider__dots" role="group" aria-label="Choose slide"></div>
        <button class="icon-btn t-slider__btn" type="button" data-dir="1"><svg class="icon" aria-hidden="true"><use href="#i-chevron-right"/></svg><span class="visually-hidden"><?php pq_h(pq_f($p, 'text_2')); ?></span></button>
      </div>
    </div>
  </div>
</section>
