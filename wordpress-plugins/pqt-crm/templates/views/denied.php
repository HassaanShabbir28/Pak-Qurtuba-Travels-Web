<?php defined('ABSPATH') || exit; ?>
<section class="card state reveal">
  <svg class="i state__icon"><use href="#i-lock"/></svg>
  <h2>You do not have access to this page</h2>
  <p>Your role does not include this area. If you need it for your work, ask your CRM admin.</p>
  <a class="btn btn--primary" href="<?php echo esc_url(pqt_crm_url()); ?>">Go to overview</a>
</section>
