<?php
/**
 * Shared <head> for every CRM page.
 *
 * @var string $title
 */
defined('ABSPATH') || exit;
?><!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#033b8e">
<title><?php echo esc_html($title . ' · Pak Qurtuba CRM'); ?></title>
<link rel="preload" href="<?php echo esc_url(pqt_crm_theme_asset('fonts/jakarta-latin.woff2')); ?>" as="font" type="font/woff2" crossorigin>
<link rel="icon" href="<?php echo esc_url(pqt_crm_theme_asset('img/brand/favicon-32.png')); ?>" sizes="32x32">
<style>
@font-face{font-family:'Plus Jakarta Sans';src:url('<?php echo esc_url(pqt_crm_theme_asset('fonts/jakarta-latin.woff2')); ?>') format('woff2');font-weight:200 800;font-display:swap}
@font-face{font-family:'Fraunces';src:url('<?php echo esc_url(pqt_crm_theme_asset('fonts/fraunces-latin.woff2')); ?>') format('woff2');font-weight:300 900;font-display:swap}
</style>
<link rel="stylesheet" href="<?php echo esc_url(pqt_crm_asset('crm.css')); ?>">
</head>
