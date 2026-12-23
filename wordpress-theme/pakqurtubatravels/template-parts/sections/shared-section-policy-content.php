<?php
/**
 * Section template. Used by: privacy-policy:policy_content, terms-and-conditions:policy_content.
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
<section class="<?php echo esc_attr($a['a0']); ?>">
  <div class="container layout-aside legal">
    <article class="prose legal__body">
<?php pq_h(pq_f($p, 'content')); ?>
</article>

    <aside class="layout-aside__side">
      <nav class="legal-toc" aria-label="On this page">
        <p class="legal-toc__title"><?php pq_h(pq_f($p, 'toc_title')); ?></p>
        <ol>
          <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
          <li><a<?php pq_link_attrs($row['item']); ?>><?php pq_link_title($row['item']); ?></a></li><?php endforeach; ?>
        </ol>
      </nav>
    </aside>
  </div>
</section>
