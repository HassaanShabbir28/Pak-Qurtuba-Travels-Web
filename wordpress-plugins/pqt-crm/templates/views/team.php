<?php
/**
 * Team: password requests, the member list (full width) and the add-member form below it.
 */
defined('ABSPATH') || exit;
$roles    = pqt_crm_assignable_roles();
$members  = pqt_crm_team_members();
$requests = pqt_crm_password_requests();
$me       = get_current_user_id();
?>
<?php if ($requests) : ?>
<section class="card card--alert reveal">
  <h2 class="card__title"><svg class="i"><use href="#i-key"/></svg> Password requests <span class="count"><?php echo count($requests); ?></span></h2>
  <ul class="req">
    <?php foreach ($requests as $r) : ?>
      <li><?php echo pqt_crm_avatar($r, 'avatar--sm'); // phpcs:ignore ?><span><strong><?php echo esc_html($r->display_name); ?></strong> asked for a new password · <?php echo esc_html(pqt_crm_when(get_user_meta($r->ID, 'pqt_pw_request', true))); ?></span>
      <a class="btn btn--sm btn--primary" href="<?php echo esc_url(add_query_arg('id', $r->ID, pqt_crm_url('member')) . '#password'); ?>">Set new password</a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-users"/></svg> Team members <span class="count"><?php echo count($members); ?></span></h2>
    <div class="card__tools">
      <label class="search"><span class="sr">Search team</span><input class="input input--sm" type="search" placeholder="Search name, username or email" data-filter="#team-table"></label>
      <a class="btn btn--primary btn--sm" href="#add-member"><svg class="i"><use href="#i-plus"/></svg> Add member</a>
    </div>
  </div>
  <div class="table-wrap">
    <table class="table table--team" id="team-table">
      <thead><tr><th>Member</th><th>Role</th><th>Status</th><th>Last sign-in</th><th class="right">Manage</th></tr></thead>
      <tbody>
      <?php foreach ($members as $m) :
        $r = pqt_crm_user_role($m);
        $off = (bool) get_user_meta($m->ID, 'pqt_disabled', true);
        $editable = pqt_crm_can_edit_member($m);
        $url = add_query_arg('id', $m->ID, pqt_crm_url('member')); ?>
        <tr data-row>
          <td>
            <a class="who" href="<?php echo $editable ? esc_url($url) : esc_url(pqt_crm_url('account')); ?>">
              <?php echo pqt_crm_avatar($m, 'avatar--sm'); // phpcs:ignore ?>
              <span><strong><?php echo esc_html($m->display_name); ?></strong><small>@<?php echo esc_html($m->user_login); ?> · <?php echo esc_html($m->user_email); ?></small></span>
            </a>
          </td>
          <td><span class="role-badge role-badge--<?php echo esc_attr($r); ?>"><?php echo esc_html(pqt_crm_role_label($r)); ?></span></td>
          <td>
            <span class="pill pill--<?php echo $off ? 'off' : 'on'; ?>"><?php echo $off ? 'Deactivated' : 'Active'; ?></span>
            <?php if (get_user_meta($m->ID, 'pqt_pw_request', true)) : ?><span class="pill pill--warn">Password request</span><?php endif; ?>
          </td>
          <td class="muted nowrap"><?php echo esc_html(pqt_crm_when(get_user_meta($m->ID, 'pqt_last_login', true))); ?></td>
          <td class="right">
            <?php if ($m->ID === $me) : ?>
              <span class="tag tag--you"><svg class="i"><use href="#i-user"/></svg> You</span>
            <?php elseif ($editable) : ?>
              <a class="btn btn--ghost btn--sm" href="<?php echo esc_url($url); ?>">Open</a>
            <?php else : ?>
              <span class="tag"><svg class="i"><use href="#i-lock"/></svg> Protected</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="empty" data-empty hidden><p>No team member matches your search.</p></div>
  </div>
</section>

<section class="card reveal" id="add-member">
  <h2 class="card__title"><svg class="i"><use href="#i-plus"/></svg> Add a team member</h2>
  <form method="post" class="form" enctype="multipart/form-data" novalidate data-validate>
    <?php wp_nonce_field('pqt_crm_team', 'pqt_team_nonce'); ?>
    <input type="hidden" name="do" value="add">
    <div class="form-grid">
      <label class="field"><span class="field__label">Full name</span><input class="input" name="name" required maxlength="80" autocomplete="off"><span class="field__error">Please enter their name.</span></label>
      <label class="field"><span class="field__label">Work email</span><input class="input" type="email" name="email" required maxlength="100" autocomplete="off"><span class="field__error">Please enter a valid email.</span></label>
      <label class="field"><span class="field__label">Username</span><input class="input" name="username" required minlength="3" maxlength="40" pattern="[A-Za-z0-9._-]+" autocomplete="off" data-username><span class="field__error">3 or more letters or numbers, no spaces.</span></label>
      <label class="field"><span class="field__label">Password</span>
        <span class="input-wrap"><input class="input" type="text" name="password" required minlength="10" autocomplete="new-password" data-password><button class="input-wrap__btn" type="button" data-generate>Generate</button></span>
        <span class="field__error">At least 10 characters, with letters and numbers.</span>
      </label>
    </div>
    <fieldset class="field">
      <legend class="field__label">Role</legend>
      <div class="role-pick">
        <?php foreach ($roles as $slug => [$label, $desc]) : ?>
          <label class="role-pick__opt"><input type="radio" name="role" value="<?php echo esc_attr($slug); ?>" required<?php checked($slug, 'pqt_agent'); ?>><span><strong><?php echo esc_html($label); ?></strong><small><?php echo esc_html($desc); ?></small></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label class="field photo-field"><span class="field__label">Profile photo <span class="muted">(optional)</span></span>
      <span class="photo-pick"><span class="avatar avatar--lg photo-pick__preview" data-photo-preview><svg class="i"><use href="#i-user"/></svg></span>
      <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-photo><span class="hint">JPG, PNG or WebP, up to 2 MB. Without a photo, their initials are shown.</span></span>
    </label>
    <div class="form-actions">
      <p class="hint">After adding, you get their sign-in details once to share with them privately.</p>
      <button class="btn btn--primary" type="submit" data-loading-text="Adding…">Add team member</button>
    </div>
  </form>
</section>
