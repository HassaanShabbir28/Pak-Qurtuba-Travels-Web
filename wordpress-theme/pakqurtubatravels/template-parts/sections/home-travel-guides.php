<?php
/**
 * Section template. Used by: home:travel_guides.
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
    <div class="guides__grid">
      <article class="guide guide--lead" data-reveal>
        <a class="guide__link"<?php pq_link_attrs(pq_f($p, 'guide_link')); ?>>
          <div class="guide__media"><?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 1024px) 55vw, 100vw']); ?></div>
          <div class="guide__body">
            <p class="guide__meta"><?php pq_h(pq_f($p, 'guide_meta')); ?></p>
            <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
            <p><?php pq_h(pq_f($p, 'text')); ?></p>
          </div>
        </a>
      </article>
      <article class="guide" data-reveal style="--reveal-delay:90ms">
        <a class="guide__link"<?php pq_link_attrs(pq_f($p, 'guide_link_2')); ?>>
          <div class="guide__media"><?php pq_picture(pq_f($p, 'image_2'), ['sizes' => '(min-width: 1024px) 30vw, 100vw']); ?></div>
          <div class="guide__body">
            <p class="guide__meta"><?php pq_h(pq_f($p, 'guide_meta_2')); ?></p>
            <h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3>
          </div>
        </a>
      </article>
      <article class="guide" data-reveal style="--reveal-delay:180ms">
        <a class="guide__link"<?php pq_link_attrs(pq_f($p, 'guide_link_3')); ?>>
          <div class="guide__media"><?php pq_picture(pq_f($p, 'image_3'), ['sizes' => '(min-width: 1024px) 30vw, 100vw']); ?></div>
          <div class="guide__body">
            <p class="guide__meta"><?php pq_h(pq_f($p, 'guide_meta_3')); ?></p>
            <h3><?php pq_h(pq_f($p, 'heading_3')); ?></h3>
          </div>
        </a>
      </article>
    </div>
  </div>
</section>
