<?php
/**
 * Section template. Used by: gallery:videos.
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
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <ul class="gal-videos" role="list" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
      <li><a class="gal-video"<?php pq_link_attrs($row['link']); ?>><?php pq_picture($row['image'], ['alt' => '', 'sizes' => '(min-width: 900px) 33vw, 100vw']); ?><span class="gal-video__play" aria-hidden="true"><svg class="icon icon--fill"><use href="#i-play"/></svg></span><span class="gal-video__text"><span class="gal-video__kicker"><?php pq_h($row['kicker']); ?></span><span class="gal-video__title"><?php pq_h($row['video_title']); ?></span></span></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>
