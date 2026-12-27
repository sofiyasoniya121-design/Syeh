<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/registration-captcha.php';

function registrationCaptchaAnswer(string $prompt): string
{
    if (preg_match('/^What is (\d+) \+ (\d+)\?$/D', $prompt, $matches) !== 1) {
        throw new RuntimeException('The human-check prompt format is invalid.');
    }
    return (string)((int)$matches[1] + (int)$matches[2]);
}

$_SESSION = [];
$prompt = registration_captcha_issue();
$answer = registrationCaptchaAnswer($prompt);
if (!registration_captcha_verify($answer)) {
    throw new RuntimeException('A correct human-check answer should be accepted.');
}
if (registration_captcha_verify($answer)) {
    throw new RuntimeException('A human-check answer must not be replayable.');
}

$prompt = registration_captcha_issue();
$answer = registrationCaptchaAnswer($prompt);
$_SESSION['registration_captcha']['issued_at'] = time() - 601;
if (registration_captcha_verify($answer)) {
    throw new RuntimeException('Expired human-check challenges must be rejected.');
}

$prompt = registration_captcha_issue();
if (registration_captcha_verify('not-a-number')) {
    throw new RuntimeException('Malformed human-check answers must be rejected.');
}

$_SESSION = [];
for ($attempt = 0; $attempt < 5; $attempt++) {
    registration_captcha_issue();
    if (registration_captcha_verify('0')) {
        throw new RuntimeException('Incorrect human-check answers must be rejected.');
    }
}
$prompt = registration_captcha_issue();
if (registration_captcha_verify(registrationCaptchaAnswer($prompt))) {
    throw new RuntimeException('Five failed answers should lock registration checks.');
}

$_SESSION['registration_captcha_locked_until'] = time() - 1;
$prompt = registration_captcha_issue();
if (!registration_captcha_verify(registrationCaptchaAnswer($prompt))) {
    throw new RuntimeException('Registration checks should resume after the lock expires.');
}

fwrite(STDOUT, "Registration CAPTCHA checks passed.\n");
