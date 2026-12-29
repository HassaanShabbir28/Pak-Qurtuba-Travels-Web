<?php
/**
 * Template Name: Package Calculator
 * Template Post Type: page
 *
 * Everything on this page is edited in Theme Options > Package Calculator.
 * The package choices and FAQ are printed as HTML; assets/wp/calculator.js adds the live estimate.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
$pkgs  = pq_calc_packages(true);
$rooms = pq_calc_rooms();
$c     = pq_contact();
$on    = pq_calc_on('calc_enabled');
$want  = sanitize_key(wp_unslash($_GET['pkg'] ?? ''));
$pick  = isset($pkgs[$want]) ? $want : (isset($pkgs[(string) pq_calc('calc_default_package')]) ? (string) pq_calc('calc_default_package') : '');
$wa    = preg_replace('/[^0-9]/', '', (string) pq_calc('calc_wa_number', '')) ?: preg_replace('/[^0-9]/', '', $c['whatsapp_display']);
$logo  = (int) pq_calc('calc_pdf_logo', 0);
$book  = pq_calc('calc_booking_link', null);

$data = [
	'currency' => pq_calc('calc_currency', 'PKR'),
	'packages' => array_map(function ($p) {
		$p['poster'] = $p['poster'] ? wp_get_attachment_image_url($p['poster'], 'pq-480') : '';
		unset($p['page_id']);
		return $p;
	}, $pkgs),
	'rooms' => $rooms,
	'selected' => $pick,
	'modes' => ['same' => pq_calc_on('calc_mode_same'), 'mixed' => pq_calc_on('calc_mode_mixed')],
	'cats' => ['child_bed' => pq_calc_on('calc_cat_child_bed'), 'child_nobed' => pq_calc_on('calc_cat_child_nobed'), 'infant' => pq_calc_on('calc_cat_infant')],
	'ages' => ['child' => (string) pq_calc('calc_age_child'), 'infant' => (string) pq_calc('calc_age_infant')],
	'maxPax' => max(1, (int) pq_calc('calc_max_passengers', 30)),
	'maxGroups' => max(1, (int) pq_calc('calc_max_groups', 6)),
	'roomRule' => (string) pq_calc('calc_room_rule', 'note'),
	'text' => [
		'empty' => pq_calc('calc_empty', 'Choose a package to see your estimate.'),
		'missing' => pq_calc('calc_missing', 'Price confirmation required'),
		'disclaimer' => pq_calc('calc_disclaimer'),
		'pricing' => pq_calc('calc_terms_pricing'),
		'booking' => pq_calc('calc_terms_booking'),
		'availability' => pq_calc('calc_terms_availability'),
		'validity' => pq_calc('calc_validity'),
		'pdfTitle' => pq_calc('calc_pdf_title', 'Package Estimate'),
		'pdfFooter' => pq_calc('calc_pdf_footer'),
		'pdfContact' => pq_calc('calc_pdf_contact') ?: trim($c['phone_display'] . "\n" . $c['email'] . "\n" . $c['city']),
		'waTemplate' => pq_calc('calc_wa_template'),
	],
	'logo' => $logo ? wp_get_attachment_image_url($logo, 'medium') : PQ_URI . '/assets/img/brand/lockup-640.webp',
	'site' => home_url('/'),
	'whatsapp' => (pq_calc_on('calc_wa_enabled') && $wa) ? $wa : '',
	'bookingUrl' => is_array($book) && !empty($book['url']) ? pq_url($book['url']) : '',
];
$faq = (array) pq_calc('calc_faq', []);
?>
<section class="page-hero page-hero--plain pqc-hero">
  <div class="container">
    <div class="page-hero__inner">
      <?php pq_breadcrumbs(); ?>
      <h1><?php echo esc_html(pq_calc('calc_heading', 'Calculate Your Umrah Package Estimate')); ?></h1>
      <p class="lead"><?php echo esc_html(pq_calc('calc_intro')); ?></p>
    </div>
  </div>
</section>

<section class="section pqc-app-wrap" aria-label="Package calculator">
  <div class="container">
  <?php if (!$on || !$pkgs) : ?>
    <div class="pqc-empty">
      <h2>The calculator is being updated</h2>
      <p>Please message us for today's package prices. We reply on WhatsApp.</p>
      <a class="btn btn--whatsapp" href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> WhatsApp us</a>
    </div>
  <?php else : ?>
    <form class="pqc-app" id="pqc" novalidate onsubmit="return false">
      <div class="pqc-app__steps">

        <fieldset class="pqc-step" id="pqc-step-1">
          <legend class="pqc-step__head"><span class="pqc-step__num" aria-hidden="true">1</span> <span><?php echo esc_html(pq_calc('calc_step1', 'Choose your package')); ?></span></legend>
          <?php foreach (pq_calc_by_season($pkgs) as $g) : ?>
          <p class="pqc-pkgs__season"><?php echo esc_html($g['season']); ?><?php if ($g['eyebrow'] !== $g['season']) : ?> <small><?php echo esc_html($g['eyebrow']); ?></small><?php endif; ?></p>
          <div class="pqc-pkgs">
            <?php foreach ($g['packages'] as $p) : ?>
            <label class="pqc-pkg">
              <input type="radio" name="package" value="<?php echo esc_attr($p['code']); ?>"<?php checked($pick, $p['code']); ?>>
              <span class="pqc-pkg__body">
                <span class="pqc-pkg__name"><?php echo esc_html($p['title']); ?></span>
                <?php if ($p['from'] !== null) : ?><span class="pqc-pkg__from">from <strong><?php echo esc_html(pq_calc_money($p['from'])); ?></strong> per person</span><?php endif; ?>
                <span class="pqc-pkg__hotels"><?php echo esc_html($p['makkah']['hotel'] . ' · ' . $p['madinah']['hotel']); ?></span>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
          <?php endforeach; ?>
          <div class="pqc-info" data-info hidden></div>
        </fieldset>

        <fieldset class="pqc-step" id="pqc-step-2" data-needs-package>
          <legend class="pqc-step__head"><span class="pqc-step__num" aria-hidden="true">2</span> <span><?php echo esc_html(pq_calc('calc_step2', 'Who is travelling?')); ?></span></legend>
          <p class="pqc-help"><?php echo esc_html(pq_calc('calc_step2_text')); ?></p>
          <div class="pqc-modes" data-modes role="radiogroup" aria-label="Rooms for your group">
            <label class="pqc-mode"><input type="radio" name="mode" value="same" checked><span><strong>Everyone in the same room type</strong><small>For example, the whole family in Quad</small></span></label>
            <label class="pqc-mode"><input type="radio" name="mode" value="mixed"><span><strong>Different room types</strong><small>For example, 2 in Double and 4 in Quad</small></span></label>
          </div>
          <div class="pqc-groups" data-groups></div>
          <button class="btn btn--ghost btn--sm pqc-add" type="button" data-add-group hidden>+ Add another room group</button>
          <p class="pqc-total-pax" data-pax aria-live="polite"></p>
        </fieldset>

        <?php if (array_filter(array_column($pkgs, 'charges'))) : ?>
        <fieldset class="pqc-step" id="pqc-step-3" data-needs-package>
          <legend class="pqc-step__head"><span class="pqc-step__num" aria-hidden="true">3</span> <span>Extras</span></legend>
          <div data-extras></div>
        </fieldset>
        <?php endif; ?>

        <noscript><p class="pqc-help">The calculator needs JavaScript. You can still see every price in the comparison below, or message us on WhatsApp.</p></noscript>
      </div>

      <aside class="pqc-sum" id="pqc-summary" aria-labelledby="pqc-sum-title">
        <div class="pqc-sum__box">
          <h2 class="pqc-sum__title" id="pqc-sum-title"><?php echo esc_html(pq_calc('calc_summary', 'Your estimate')); ?></h2>
          <div data-summary aria-live="polite"><p class="pqc-muted"><?php echo esc_html(pq_calc('calc_empty', 'Choose a package to see your estimate.')); ?></p></div>
          <p class="pqc-disclaimer"><?php echo esc_html(pq_calc('calc_disclaimer')); ?></p>
          <div class="pqc-sum__actions" data-actions hidden>
            <?php if ($data['whatsapp']) : ?><button class="btn btn--whatsapp btn--block" type="button" data-act="whatsapp"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> <?php echo esc_html(pq_calc('calc_wa_label', 'Send estimate on WhatsApp')); ?></button><?php endif; ?>
            <button class="btn btn--gold btn--block" type="button" data-act="book"><?php echo esc_html(pq_calc('calc_booking_label', 'Request booking confirmation')); ?></button>
            <div class="pqc-sum__row">
              <?php if (pq_calc_on('calc_print_enabled')) : ?><button class="btn btn--ghost btn--sm" type="button" data-act="print"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg> <?php echo esc_html(pq_calc('calc_print_label', 'Print or save as PDF')); ?></button><?php endif; ?>
              <button class="btn btn--ghost btn--sm" type="button" data-act="copy"><?php echo esc_html(pq_calc('calc_copy_label', 'Copy estimate')); ?></button>
              <button class="btn btn--ghost btn--sm" type="button" data-act="reset"><?php echo esc_html(pq_calc('calc_reset_label', 'Start again')); ?></button>
            </div>
            <p class="pqc-status" data-status role="status"></p>
          </div>
        </div>
      </aside>
    </form>
    <?php if (defined('PQT_CRM_REST_NS')) : ?>
    <dialog class="wa-pop pqc-lead" id="pqc-lead" data-url="<?php echo esc_url(rest_url(PQT_CRM_REST_NS . '/calc-lead')); ?>" aria-labelledby="pqc-lead-t">
      <form method="dialog" class="pqc-lead__form" novalidate>
        <button class="wa-pop__x" type="button" value="skip" aria-label="Close">&times;</button>
        <p class="wa-pop__title" id="pqc-lead-t">Want our team to check this estimate?</p>
        <p class="wa-pop__text">Leave your number and a consultant will confirm the final price with you. This is optional.</p>
        <label class="pqc-lead__field"><span>Your name</span><input type="text" name="lead_name" autocomplete="name" maxlength="120"></label>
        <label class="pqc-lead__field"><span>Phone or WhatsApp number</span><input type="tel" name="lead_phone" autocomplete="tel" maxlength="40" inputmode="tel"></label>
        <input type="text" name="lead_website" tabindex="-1" autocomplete="off" hidden>
        <label class="pqc-lead__consent"><input type="checkbox" name="lead_consent" value="1" checked> Pak Qurtuba Travels may contact me about this estimate.</label>
        <p class="pqc-lead__err" role="alert"></p>
        <div class="wa-pop__actions"><button class="btn btn--gold" type="button" value="send">Continue</button><button class="btn btn--ghost" type="button" value="skip">Skip</button></div>
      </form>
    </dialog>
    <?php endif; ?>
    <a class="pqc-bar" href="#pqc-summary" data-bar hidden><span>Estimated total</span><strong data-bar-total></strong><span class="pqc-bar__go">See estimate</span></a>
    <div class="pqc-print" id="pqc-print" aria-hidden="true"></div>
    <script type="application/json" id="pqc-data"><?php echo wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?></script>
  <?php endif; ?>
  </div>
</section>

<?php if ($pkgs) : ?>
<section class="section section--alt" aria-labelledby="calc-cmp-title">
  <div class="container">
    <div class="section-head"><p class="eyebrow">All prices per person</p><h2 id="calc-cmp-title">Compare packages and room prices</h2></div>
    <?php foreach (pq_calc_by_season($pkgs) as $g) : ?>
    <h3 class="pqc-subhead"><?php echo esc_html($g['title']); ?></h3>
    <?php get_template_part('template-parts/calculator/compare', null, ['packages' => $g['packages']]); ?>
    <?php endforeach; ?>
    <dl class="pqc-rooms-explain">
      <?php foreach ($rooms as $r) : if (!$r['explain']) continue; ?><div><dt><?php echo esc_html($r['label']); ?></dt><dd><?php echo esc_html($r['explain']); ?></dd></div><?php endforeach; ?>
    </dl>
  </div>
</section>
<?php endif; ?>

<?php if ($faq) : ?>
<section class="section faq-home" aria-labelledby="calc-faq-title">
  <div class="container faq-home__inner">
    <div class="faq-home__aside">
      <p class="eyebrow">Questions</p>
      <h2 id="calc-faq-title"><?php echo esc_html(pq_calc('calc_faq_title', 'Questions about prices')); ?></h2>
      <p class="lead"><?php echo esc_html(pq_calc('calc_terms_booking')); ?></p>
      <div class="faq-home__contact"><a class="btn btn--whatsapp" href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg>WhatsApp us</a></div>
    </div>
    <div class="accordion">
      <?php foreach ($faq as $q) : ?><details class="accordion__item" name="faq-calc"><summary><?php echo esc_html($q['question']); ?></summary><div class="accordion__body"><p><?php echo esc_html($q['answer']); ?></p></div></details><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php
get_footer();
