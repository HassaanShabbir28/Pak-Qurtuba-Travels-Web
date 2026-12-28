<?php
/**
 * A simple signed-out message page (for example after confirming an email).
 *
 * @var string $title
 * @var array  $notice [type, message]
 */
defined('ABSPATH') || exit;
$tag = 'Every enquiry in one place. Every customer followed up.';
include __DIR__ . '/auth-start.php';
?>
    <div class="auth__form">
      <h1 class="auth__title"><?php echo esc_html($title); ?></h1>
      <div class="notice notice--<?php echo esc_attr($notice[0]); ?>" role="status"><?php echo esc_html($notice[1]); ?></div>
<?php include __DIR__ . '/auth-end.php';
