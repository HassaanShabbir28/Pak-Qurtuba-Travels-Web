<?php
/**
 * Team: password requests, the member list and (for people who manage the team) the add-member form.
 * Managers see only the members they may preview, with a Preview button and no management controls.
 */
defined('ABSPATH') || exit;
$me       = pqt_crm_me();
$manage   = pqt_crm_can('pqt_manage_team');
$roles    = pqt_crm_assignable_roles();
$members  = pqt_crm_team_members();
$requests = $manage ? pqt_crm_password_requests() : [];
?>
<?php if ($requests) : ?>
<section class="card card--alert reveal">
  <h2 class="card__title"><svg class="i"><use href="#i-key"/></svg> Password help requests <span class="count"><?php echo count($requests); ?></span></h2>
  <p class="muted small">These people used Forgot password in the last 24 hours. They were emailed a link; if it did not reach them, open them to send a new link or set a password.</p>
  <ul class="req">
    <?php foreach ($requests as $r) : ?>
      <li><?php echo pqt_crm_avatar($r, 'avatar--sm'); // phpcs:ignore ?><span><strong><?php echo esc_html($r->display_name); ?></strong> asked for password help</span>
      <a class="btn btn--sm btn--primary" href="<?php echo esc_url(add_query_arg('id', $r->id, pqt_crm_url('member')) . '#password'); ?>">Open</a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="card reveal">
  <div class="card__head">
    <h2 class="card__title"><svg class="i"><use href="#i-users"/></svg> Team members <span class="count"><?php echo count($members); ?></span></h2>
    <div class="card__tools">
      <label class="search"><span class="sr">Search team</span><input class="input input--sm" type="search" placeholder="Search name, username or email" data-filter="#team-table"></label>
      <?php if ($manage) : ?><a class="btn btn--primary btn--sm" href="#add-member"><svg class="i"><use href="#i-plus"/></svg> Add member</a><?php endif; ?>
    </div>
  </div>
  <?php if ($members) : ?>
  <div class="table-wrap">
    <table class="table table--team" id="team-table">
      <thead><tr><th>Member</th><th>Role</th><th>Status</th><th>Last sign-in</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($members as $m) :
        $mine = (int) $m->id === (int) $me->id;
        $editable = pqt_crm_can_manage($m);
        $preview = pqt_crm_can_preview($m);
        $st = pqt_crm_status_label($m); ?>
        <tr data-row>
          <td>
            <div class="who">
              <?php echo pqt_crm_avatar($m, 'avatar--sm'); // phpcs:ignore ?>
              <span><strong><?php echo esc_html($m->display_name); ?></strong><small>@<?php echo esc_html($m->username); ?><?php echo $manage ? ' · ' . esc_html($m->email) : ''; ?></small></span>
            </div>
          </td>
          <td><span class="role-badge role-badge--<?php echo esc_attr($m->role); ?>"><?php echo esc_html(pqt_crm_role_label($m->role)); ?></span></td>
          <td><span class="pill pill--<?php echo $st === 'Active' ? 'on' : ($st === 'Invitation pending' ? 'warn' : 'off'); ?>"><?php echo esc_html($st); ?></span></td>
          <td class="muted nowrap"><?php echo esc_html(pqt_crm_when($m->last_login_at)); ?></td>
          <td class="right"><div class="btn-row btn-row--end">
            <?php if ($mine) : ?>
              <a class="tag tag--you" href="<?php echo esc_url(pqt_crm_url('account')); ?>"><svg class="i"><use href="#i-user"/></svg> You</a>
            <?php else : ?>
              <?php if ($preview) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('id', $m->id, pqt_crm_url('member-dashboard'))); ?>"><svg class="i"><use href="#i-eye"/></svg> Preview</a><?php endif; ?>
              <?php if ($editable) : ?><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(add_query_arg('id', $m->id, pqt_crm_url('member'))); ?>">Manage</a><?php endif; ?>
              <?php if (!$preview && !$editable) : ?><span class="tag"><svg class="i"><use href="#i-lock"/></svg> Protected</span><?php endif; ?>
            <?php endif; ?>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="empty" data-empty hidden><p>No team member matches your search.</p></div>
  </div>
  <?php else : ?>
    <div class="empty"><p>No team members yet.<?php echo $manage ? ' Add the first one below.' : ''; ?></p></div>
  <?php endif; ?>
</section>

<?php if ($manage && $roles) : ?>
<details class="card reveal more" id="add-member">
  <summary class="card__title"><svg class="i"><use href="#i-plus"/></svg> Add a team member</summary>
  <form method="post" class="form" enctype="multipart/form-data" novalidate data-validate>
    <?php echo pqt_crm_csrf_field('team'); // phpcs:ignore ?>
    <input type="hidden" name="do" value="add">
    <div class="form-grid">
      <label class="field"><span class="field__label">Full name</span><input class="input" name="name" required maxlength="80" autocomplete="off"><span class="field__error">Please enter their name.</span></label>
      <label class="field"><span class="field__label">Work email</span><input class="input" type="email" name="email" required maxlength="100" autocomplete="off"><span class="field__error">Please enter a valid email.</span></label>
      <label class="field"><span class="field__label">Username</span><input class="input" name="username" required minlength="3" maxlength="40" pattern="[A-Za-z0-9._-]+" autocomplete="off"><span class="field__error">3 or more letters or numbers, no spaces.</span></label>
      <label class="field"><span class="field__label">Password <span class="muted">(optional)</span></span>
        <span class="input-wrap"><input class="input" type="text" name="password" minlength="10" autocomplete="new-password" data-password><button class="input-wrap__btn" type="button" data-generate>Generate</button></span>
        <span class="field__error">At least 10 characters, with letters and numbers.</span>
      </label>
    </div>
    <p class="hint">Leave the password empty to email them an invitation, so they choose their own password (recommended). If you type one, give it to them privately: it is never shown again.</p>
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
      <button class="btn btn--primary" type="submit" data-loading-text="Adding…">Add team member</button>
    </div>
  </form>
</details>
<?php endif; ?>
