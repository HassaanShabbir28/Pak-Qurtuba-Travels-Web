<?php
/**
 * Header: top bar, main navigation (Appearance > Menus) and the mobile drawer.
 * Texts, logo and buttons: Theme Options > Header. Contact details: Theme Options > Contact Details.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
$c = pq_contact();
$name = get_bloginfo('name');
$logo = pq_opt('header_logo');
$logo_src = $logo ? wp_get_attachment_image_url($logo, 'full') : PQ_URI . '/assets/img/brand/mark-96.webp';
$logo_2x = $logo ? '' : PQ_URI . '/assets/img/brand/mark-192.webp';
$brand_name = pq_opt('header_brand_name', 'PAK QURTUBA');
$brand_sub = pq_opt('header_brand_subtitle', 'TRAVELS');
$markets = array_filter(preg_split('/[\s,]+/', (string) pq_opt('header_market_codes', 'PK UK US AE TR')));
$cta = pq_opt('header_quote_button', ['url' => '/#enquire', 'title' => 'Get a quote', 'target' => '']);
$bookings = pq_opt('header_bookings_label', 'My bookings');
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-whatsapp="<?php echo esc_attr($c['whatsapp_href']); ?>" data-phone="<?php echo esc_attr($c['phone_href']); ?>" data-phone-display="<?php echo esc_attr($c['phone_display']); ?>">
<?php wp_body_open(); ?>
  <a class="skip-link" href="#main">Skip to main content</a>
  <?php pq_icons(); ?>
  <header class="site-header" data-module="header">
  <div class="topbar">
    <div class="container container--wide topbar__inner">
      <p class="topbar__note">
        <span><?php pq_h(pq_opt('header_topbar_text', 'Arranging travel since ' . $c['founded'] . ' for customers in')); ?></span>
        <span class="topbar__markets" aria-label="<?php echo esc_attr(pq_opt('header_markets_label', 'Pakistan, United Kingdom, United States, United Arab Emirates and Turkey')); ?>">
          <?php foreach ($markets as $code) : ?><span aria-hidden="true"><?php pq_t($code); ?></span><?php endforeach; ?>
        </span>
      </p>
      <div class="topbar__links">
        <a href="<?php echo esc_url($c['phone_href']); ?>"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><?php pq_t($c['phone_display']); ?></a>
        <a href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg>WhatsApp</a>
        <a href="<?php echo esc_url($c['email_href']); ?>"><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg><?php pq_t($c['email']); ?></a>
        <span class="topbar__sep" aria-hidden="true"></span>
        <button type="button" data-account-open="bookings"><svg class="icon" aria-hidden="true"><use href="#i-ticket"/></svg><?php pq_t($bookings); ?></button>
      </div>
    </div>
  </div>

  <div class="header-main">
    <div class="container container--wide header-main__inner">
      <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($name); ?>, home">
        <img class="brand__mark" src="<?php echo esc_url($logo_src); ?>"<?php if ($logo_2x) : ?> srcset="<?php echo esc_url($logo_2x); ?> 2x"<?php endif; ?> width="96" height="55" alt="">
        <span class="brand__text" aria-hidden="true">
          <span class="brand__name"><?php pq_t($brand_name); ?></span>
          <span class="brand__sub"><?php pq_t($brand_sub); ?></span>
        </span>
      </a>

      <nav class="nav" aria-label="Main">
        <?php pq_primary_nav(); ?>
      </nav>

      <div class="header-actions">
        <a class="header-call" href="<?php echo esc_url($c['phone_href']); ?>">
          <span class="header-call__icon"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg></span>
          <span class="header-call__text"><strong><?php pq_t($c['phone_display']); ?></strong></span>
          <span class="visually-hidden">Call <?php pq_t($c['phone_display']); ?></span>
        </a>
        <?php if (function_exists('pq_calc_on') && pq_calc_on('calc_enabled')) : ?><a class="btn header-calc" href="<?php echo esc_url(pq_calc_url()); ?>"><?php pq_t(pq_calc('calc_nav_label', 'Package Calculator')); ?></a><?php endif; ?>
        <a class="btn btn--gold header-cta"<?php pq_link_attrs($cta); ?>><?php pq_link_title($cta); ?></a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="drawer" data-drawer-open>
          <svg class="icon" aria-hidden="true"><use href="#i-menu"/></svg>
          <span class="visually-hidden">Open menu</span>
        </button>
      </div>
    </div>
  </div>
</header>

<div class="drawer" id="drawer" role="dialog" aria-modal="true" aria-label="Menu">
  <div class="drawer__backdrop" data-drawer-close></div>
  <div class="drawer__panel">
    <div class="drawer__head">
      <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($name); ?>, home">
        <img class="brand__mark" src="<?php echo esc_url($logo_src); ?>" width="96" height="55" alt="" loading="lazy">
        <span class="brand__text" aria-hidden="true"><span class="brand__name"><?php pq_t($brand_name); ?></span><span class="brand__sub"><?php pq_t($brand_sub); ?></span></span>
      </a>
      <button class="icon-btn" type="button" data-drawer-close>
        <svg class="icon" aria-hidden="true"><use href="#i-close"/></svg><span class="visually-hidden">Close menu</span>
      </button>
    </div>
    <nav class="drawer__nav" aria-label="Mobile">
      <?php pq_drawer_nav(); ?>
    </nav>
    <div class="drawer__foot">
      <a class="btn btn--gold btn--block"<?php pq_link_attrs($cta); ?> data-drawer-close><?php pq_link_title($cta); ?></a>
      <?php if (function_exists('pq_calc_on') && pq_calc_on('calc_enabled')) : ?><a class="btn btn--ghost btn--block" href="<?php echo esc_url(pq_calc_url()); ?>"><?php pq_t(pq_calc('calc_nav_label', 'Package Calculator')); ?></a><?php endif; ?>
      <a class="btn btn--whatsapp btn--block" href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg><?php pq_t(pq_opt('header_drawer_whatsapp_label', 'WhatsApp us')); ?></a>
      <a class="btn btn--ghost btn--block" href="<?php echo esc_url($c['phone_href']); ?>"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><?php pq_t($c['phone_display']); ?></a>
      <div class="drawer__account">
        <button class="btn btn--ghost btn--sm" type="button" data-account-open="bookings"><?php pq_t($bookings); ?></button>
      </div>
    </div>
  </div>
</div>

  <main id="main" tabindex="-1">
