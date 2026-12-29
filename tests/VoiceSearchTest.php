<?php
declare(strict_types=1);

$shopPage = file_get_contents(__DIR__ . '/../app/pages/shop.php');
$appJs = file_get_contents(__DIR__ . '/../assets/js/app.js');
if (!is_string($shopPage)
    || !str_contains($shopPage, 'data-voice-search')
    || !str_contains($shopPage, 'value="en-IN"')
    || !str_contains($shopPage, 'value="hi-IN"')
    || !str_contains($shopPage, 'Voice recognition may be processed by your browser provider.')) {
    throw new RuntimeException('Shop voice search must offer Hindi/English and disclose browser processing.');
}
if (!is_string($appJs)
    || !str_contains($appJs, 'window.SpeechRecognition || window.webkitSpeechRecognition')
    || !str_contains($appJs, 'recognition.start()')
    || !str_contains($appJs, 'Review it, then apply filters.')
    || !str_contains($appJs, 'Microphone access was denied.')) {
    throw new RuntimeException('Voice search must handle support/permission states and leave results for review.');
}

fwrite(STDOUT, "Voice search checks passed.\n");
