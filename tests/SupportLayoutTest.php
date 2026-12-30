<?php
declare(strict_types=1);

$css = file_get_contents(__DIR__ . '/../assets/css/support.css');
$source = file_get_contents(__DIR__ . '/../app/pages/support.php');
$bootstrap = file_get_contents(__DIR__ . '/../app/bootstrap.php');

if (!is_string($css)
    || !str_contains($css, '.support-layout.support-layout-inbox-only{grid-template-columns:1fr}')
    || !str_contains($css, '.support-layout .support-pagination a{width:auto!important')
    || !str_contains($css, '@media(max-width:760px){.support-layout{grid-template-columns:1fr}')) {
    throw new RuntimeException('Support layout must use one column for inbox-only and mobile views.');
}
if (!is_string($source)
    || !str_contains($source, 'support-layout<?= $selectedTicket ?')
    || !str_contains($source, 'pagination support-pagination')) {
    throw new RuntimeException('Support layout must switch to full-width mode when no ticket is selected.');
}
if (!is_string($bootstrap)
    || !str_contains($bootstrap, "date_default_timezone_set('Asia/Kolkata')")
    || !str_contains($bootstrap, "SET time_zone='+05:30'")) {
    throw new RuntimeException('PHP and database sessions must use the Asia/Kolkata local timezone.');
}

fwrite(STDOUT, "Support layout and local-time checks passed.\n");
