<?php
declare(strict_types=1);

$appJs = file_get_contents(dirname(__DIR__) . '/assets/js/app.js');
$feedbackCss = file_get_contents(dirname(__DIR__) . '/assets/css/form-feedback.css');
$index = file_get_contents(dirname(__DIR__) . '/index.php');
if (!is_string($appJs)
    || !str_contains($appJs, "document.querySelectorAll('.form-success')")
    || !str_contains($appJs, "message.setAttribute('role', 'status')")
    || !str_contains($appJs, "dismiss.addEventListener('click', () => message.remove())")) {
    throw new RuntimeException('Success feedback must be announced and dismissible.');
}
if (!is_string($feedbackCss)
    || !str_contains($feedbackCss, '.toast-region')
    || !str_contains($feedbackCss, '.toast-dismiss')) {
    throw new RuntimeException('Toast notifications must have visible, responsive styling.');
}
if (!is_string($index)
    || !str_contains($index, 'form-feedback.min.css?v=20270101-1')
    || !str_contains($index, 'app.min.js?v=20270101-1')) {
    throw new RuntimeException('Toast assets must use fresh cache keys.');
}

fwrite(STDOUT, "Toast notification checks passed.\n");
