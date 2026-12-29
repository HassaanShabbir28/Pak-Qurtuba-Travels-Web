<?php
/**
 * Umrah packages page: one section per package season (for example Ramadan 2027, Umrah 2026),
 * each with its package cards and comparison table. Seasons: Theme Options > Package Calculator.
 */
defined('ABSPATH') || exit;
if (!pq_calc_on('calc_list_show')) return;
$all = pq_calc_packages(true);
if (!$all) return;
foreach (pq_calc_by_season($all) as $si => $g) :
	$pkgs = $g['packages'];
	$first = reset($pkgs);
	$hid = $g['anchor'] . '-title';
	// The first (Ramadan) season keeps its original heading fields.
	$eyebrow = $g['eyebrow'];
	$title = $g['title'];
	$text = $g['text'] !== '' ? $g['text'] : ($si === 0 ? pq_calc('calc_list_text') : '');
?>
<section class="section pqc-list<?php echo $si % 2 ? ' section--alt' : ''; ?>" id="<?php echo esc_attr($g['anchor']); ?>" aria-labelledby="<?php echo esc_attr($hid); ?>">
  <div class="container">
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php echo esc_html($eyebrow); ?></p>
        <h2 id="<?php echo esc_attr($hid); ?>"><?php echo esc_html($title); ?></h2>
      </div>
      <p class="lead"><?php echo esc_html($text); ?><?php if ($first['airline'] && $first['out']['date']) : ?> <?php echo esc_html($first['airline'] . ': ' . $first['out']['route'] . ' ' . $first['out']['date'] . ', ' . $first['ret']['route'] . ' ' . $first['ret']['date'] . '.'); ?><?php endif; ?></p>
    </div>
    <div class="pqc-cards">
      <?php foreach ($pkgs as $p) : ?>
      <article class="pqc-card" data-reveal>
        <p class="pqc-card__season"><?php echo esc_html($p['season']); ?></p>
        <h3 class="pqc-card__title"><?php if ($p['url']) : ?><a href="<?php echo esc_url($p['url']); ?>"><?php echo esc_html($p['title']); ?></a><?php else : echo esc_html($p['title']); endif; ?></h3>
        <?php if ($p['from'] !== null) : ?><p class="pqc-card__from"><small>from</small> <?php echo esc_html(pq_calc_money($p['from'])); ?> <small>per person</small></p><?php endif; ?>
        <ul class="pqc-card__hotels" role="list">
          <li><svg class="icon" aria-hidden="true"><use href="#i-kaaba"/></svg><span><strong>Makkah:</strong> <?php echo esc_html($p['makkah']['hotel']); ?><?php echo $p['makkah']['distance'] ? ' · ' . esc_html($p['makkah']['distance']) : ''; ?><?php echo $p['makkah']['shuttle'] ? ' · Shuttle' : ''; ?></span></li>
          <li><svg class="icon" aria-hidden="true"><use href="#i-mosque"/></svg><span><strong>Madinah:</strong> <?php echo esc_html($p['madinah']['hotel']); ?><?php echo $p['madinah']['distance'] ? ' · ' . esc_html($p['madinah']['distance']) : ''; ?><?php echo $p['madinah']['shuttle'] ? ' · Shuttle' : ''; ?></span></li>
        </ul>
        <div class="pqc-card__actions">
          <?php if ($p['url']) : ?><a class="btn btn--sm btn--ghost" href="<?php echo esc_url($p['url']); ?>">View details<span class="visually-hidden"> of <?php echo esc_html($p['title']); ?></span></a><?php endif; ?>
          <a class="btn btn--sm btn--gold" href="<?php echo esc_url(pq_calc_url($p['code'])); ?>">Calculate estimate<span class="visually-hidden"> for <?php echo esc_html($p['title']); ?></span></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <h3 class="pqc-subhead" id="<?php echo esc_attr($g['anchor']); ?>-compare">Compare the <?php echo esc_html($g['season']); ?> packages</h3>
    <?php get_template_part('template-parts/calculator/compare', null, ['packages' => $pkgs]); ?>
    <p class="pqc-note"><?php echo esc_html(pq_calc('calc_terms_pricing')); ?></p>
    <p class="pqc-list__cta"><a class="btn btn--gold" href="<?php echo esc_url(pq_calc_url()); ?>"><?php echo esc_html(pq_calc('calc_home_button', 'Calculate My Package')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a></p>
  </div>
</section>
<?php endforeach;
