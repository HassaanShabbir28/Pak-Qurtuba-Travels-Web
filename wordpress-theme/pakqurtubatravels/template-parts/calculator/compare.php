<?php
/**
 * Comparison table of all live calculator packages (one source: Theme Options > Package Calculator).
 *
 * @var array $args ['current' => package code to highlight, 'packages' => only these packages (default: all live)]
 */
defined('ABSPATH') || exit;
$pkgs = $args['packages'] ?? pq_calc_packages(true);
if (!$pkgs) return;
$rooms = pq_calc_rooms();
$cur = $args['current'] ?? '';
$used = array_values(array_filter(PQ_CALC_ROOMS, fn($r) => array_filter($pkgs, fn($p) => isset($p['rooms'][$r]))));
$place = function ($h) {
	$bits = array_filter([$h['distance'], $h['shuttle'] ? 'Shuttle service' : '']);
	return $bits ? implode(' · ', $bits) : 'Ask our team';
};
?>
<div class="pqc-compare" role="region" aria-label="Package comparison" tabindex="0">
  <table class="pqc-compare__table">
    <caption class="visually-hidden">Prices per person in <?php echo esc_html(pq_calc('calc_currency', 'PKR')); ?> for each room type, with hotels</caption>
    <thead>
      <tr>
        <th scope="col">Package</th>
        <?php foreach ($used as $r) : ?><th scope="col"><?php echo esc_html($rooms[$r]['label']); ?><small>per person</small></th><?php endforeach; ?>
        <th scope="col">Makkah hotel</th>
        <th scope="col">Madinah hotel</th>
        <th scope="col"><span class="visually-hidden">Calculate</span></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($pkgs as $p) : ?>
      <tr<?php echo $p['code'] === $cur ? ' class="is-current"' : ''; ?>>
        <th scope="row"><?php if ($p['url']) : ?><a href="<?php echo esc_url($p['url']); ?>"><?php echo esc_html($p['title']); ?></a><?php else : echo esc_html($p['title']); endif; ?><?php if ($p['code'] === $cur) : ?><small>This package</small><?php endif; ?></th>
        <?php foreach ($used as $r) : $x = $p['rooms'][$r] ?? null; ?>
          <td data-label="<?php echo esc_attr($rooms[$r]['label']); ?>"><?php echo $x ? ($x['available'] ? esc_html(pq_calc_money($x['price'])) : '<span class="pqc-muted">Not available</span>') : '<span class="pqc-muted">Not offered</span>'; ?></td>
        <?php endforeach; ?>
        <td data-label="Makkah"><strong><?php echo esc_html($p['makkah']['hotel']); ?></strong><small><?php echo esc_html($place($p['makkah'])); ?></small></td>
        <td data-label="Madinah"><strong><?php echo esc_html($p['madinah']['hotel']); ?></strong><small><?php echo esc_html($place($p['madinah'])); ?></small></td>
        <td><a class="btn btn--sm btn--ghost" href="<?php echo esc_url(pq_calc_url($p['code'])); ?>">Calculate<span class="visually-hidden"> <?php echo esc_html($p['title']); ?></span></a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
