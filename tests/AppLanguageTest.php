<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertAppLanguageSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$_SESSION = [];
assertAppLanguageSame('en', app_language(), 'English should be the default language.');
assertAppLanguageSame('hi', app_language('hi'), 'Hindi should be selectable.');
assertAppLanguageSame('hi', $_SESSION['app_language'], 'Language selection should persist in the session.');
assertAppLanguageSame('दुकान', app_translate('Shop'), 'Shared navigation text should translate to Hindi.');
assertAppLanguageSame('उत्पाद खोजें', app_translate('Search products'), 'Shop controls should translate to Hindi.');
assertAppLanguageSame('शॉपिंग कार्ट', app_translate('Shopping cart'), 'Cart headings should translate to Hindi.');
assertAppLanguageSame('चेकआउट पर जाएँ', app_translate('Proceed to checkout'), 'Checkout actions should translate to Hindi.');
assertAppLanguageSame('उत्पाद नहीं मिला', app_translate('Product not found'), 'Product page messages should translate to Hindi.');
assertAppLanguageSame('भारत का किराना बाज़ार', app_translate('India grocery marketplace'), 'Homepage labels should translate to Hindi.');
assertAppLanguageSame('डिलीवरी की जानकारी', app_translate('Delivery information'), 'Checkout labels should translate to Hindi.');
assertAppLanguageSame('GST इनवॉइस की जानकारी (वैकल्पिक)', app_translate('GST invoice details (optional)'), 'Optional invoice fields should translate to Hindi.');
assertAppLanguageSame('मेरा खाता', app_translate('My account'), 'Account navigation should translate to Hindi.');
assertAppLanguageSame('सेव किए गए पते', app_translate('Saved addresses'), 'Saved address controls should translate to Hindi.');
assertAppLanguageSame('दो-चरणीय साइन-इन', app_translate('Two-factor sign-in'), 'Account security should translate to Hindi.');
assertAppLanguageSame('आपकी इच्छा-सूची खाली है', app_translate('Your wishlist is empty'), 'Wishlist states should translate to Hindi.');
assertAppLanguageSame('मेरे ऑर्डर', app_translate('My orders'), 'Order history should translate to Hindi.');
assertAppLanguageSame('ऑर्डर दिया गया', app_translate('Order Placed'), 'Order status labels should translate to Hindi.');
assertAppLanguageSame('ग्राहक लॉगिन', app_translate('Customer Login'), 'Customer sign-in should translate to Hindi.');
assertAppLanguageSame('OTP से लॉगिन', app_translate('Login with OTP'), 'One-time-code sign-in should translate to Hindi.');
assertAppLanguageSame('बहुत अधिक प्रयास हुए। 15 सेकंड बाद फिर प्रयास करें।', sprintf(app_translate('Too many attempts. Try again in %d seconds.'), 15), 'Security lockout feedback should include its duration in Hindi.');
assertAppLanguageSame('Unknown label', app_translate('Unknown label'), 'Untranslated content should remain unchanged.');
assertAppLanguageSame('hi', app_language('fr'), 'Unsupported languages must not replace the current locale.');
assertAppLanguageSame('en', app_language('en'), 'English should be selectable again.');
assertAppLanguageSame('Shop', app_translate('Shop'), 'English translations should return the source text.');

fwrite(STDOUT, "App language checks passed.\n");
