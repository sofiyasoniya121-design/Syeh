<?php
declare(strict_types=1);

$supportPage = file_get_contents(dirname(__DIR__) . '/app/pages/support.php');
$appJs = file_get_contents(dirname(__DIR__) . '/assets/js/app.js');
$supportCss = file_get_contents(dirname(__DIR__) . '/assets/css/support.css');
if (!is_string($supportPage)
    || !str_contains($supportPage, 'if ($supportStaff)')
    || !str_contains($supportPage, 'हिंदी · समीक्षा जारी')
    || !str_contains($supportPage, 'English · reviewing')) {
    throw new RuntimeException('Canned replies must be bilingual and limited to support staff.');
}
if (!is_string($appJs)
    || !str_contains($appJs, "event.target.closest('[data-canned-reply]')")
    || !str_contains($appJs, "replyField.value = cannedReplyButton.dataset.cannedReply || ''")
    || !str_contains($appJs, "replyField.focus()")) {
    throw new RuntimeException('Canned replies must only populate the reply field for staff review.');
}
if (!is_string($supportCss) || !str_contains($supportCss, '.support-canned-replies')) {
    throw new RuntimeException('Canned replies should have support-page styling.');
}

fwrite(STDOUT, "Support canned reply checks passed.\n");
