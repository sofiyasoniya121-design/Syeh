<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

assertAppLanguageSame('Asia/Kolkata', date_default_timezone_get(), 'Website display time should use the local India timezone.');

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
assertAppLanguageSame('डिलीवरी क्षेत्र', app_translate('Delivery zones'), 'Delivery-zone administration should translate to Hindi.');
assertAppLanguageSame('GST इनवॉइस की जानकारी (वैकल्पिक)', app_translate('GST invoice details (optional)'), 'Optional invoice fields should translate to Hindi.');
assertAppLanguageSame('मेरा खाता', app_translate('My account'), 'Account navigation should translate to Hindi.');
assertAppLanguageSame('सेव किए गए पते', app_translate('Saved addresses'), 'Saved address controls should translate to Hindi.');
assertAppLanguageSame('दो-चरणीय साइन-इन', app_translate('Two-factor sign-in'), 'Account security should translate to Hindi.');
assertAppLanguageSame('आपकी इच्छा-सूची खाली है', app_translate('Your wishlist is empty'), 'Wishlist states should translate to Hindi.');
assertAppLanguageSame('मेरे ऑर्डर', app_translate('My orders'), 'Order history should translate to Hindi.');
assertAppLanguageSame('ऑर्डर दिया गया', app_translate('Order Placed'), 'Order status labels should translate to Hindi.');
assertAppLanguageSame('ग्राहक लॉगिन', app_translate('Customer Login'), 'Customer sign-in should translate to Hindi.');
assertAppLanguageSame('OTP से लॉगिन', app_translate('Login with OTP'), 'One-time-code sign-in should translate to Hindi.');
assertAppLanguageSame('विक्रेता पंजीकरण', app_translate('Seller registration'), 'Seller onboarding should translate to Hindi.');
assertAppLanguageSame('पूरे भारत में बेचें', app_translate('Sell across India'), 'Seller onboarding benefits should translate to Hindi.');
assertAppLanguageSame('बेचने के लिए आवेदन करें', app_translate('Apply to sell'), 'Seller navigation should translate to Hindi.');
assertAppLanguageSame('शिपमेंट ट्रैकिंग अपडेट हुई।', app_translate('Shipment tracking updated.'), 'Seller shipment feedback should translate to Hindi.');
assertAppLanguageSame('%s की भौतिक गिनती सेव हुई: %d → %d।', app_translate('Physical count saved for %s: %d → %d.'), 'Parameterized seller inventory feedback should preserve its placeholders.');
assertAppLanguageSame('कूपन सक्रिय हुआ।', app_translate('Coupon activated.'), 'Seller coupon feedback should translate to Hindi.');
assertAppLanguageSame('छूट का प्रकार', app_translate('Discount type'), 'Seller coupon controls should translate to Hindi.');
assertAppLanguageSame('पोषण जानकारी (वैकल्पिक)', app_translate('Nutrition facts (optional)'), 'Seller product nutrition controls should translate to Hindi.');
assertAppLanguageSame('पोषण तथ्य', app_translate('Nutrition facts'), 'Category attribute templates should translate nutrition labels to Hindi.');
assertAppLanguageSame('समाप्ति तारीख के क्रम में स्टॉक समीक्षा', app_translate('Expiry-first stock review'), 'Seller expiry visibility should translate to Hindi.');
assertAppLanguageSame('15 इकाई/सप्ताह से कम · 30-दिन का अनुमान', app_translate('Below 15 units/week · 30-day estimate'), 'Slow-SKU review threshold should translate to Hindi.');
assertAppLanguageSame('औसत इकाई / सप्ताह', app_translate('Average units / week'), 'Slow-SKU weekly sales should translate to Hindi.');
assertAppLanguageSame('ऑर्डर विवाद', app_translate('Order disputes'), 'The support dispute inbox should translate to Hindi.');
assertAppLanguageSame('विक्रेता आवेदन की समीक्षा हो रही है', app_translate('Seller application under review'), 'Seller application status should translate to Hindi.');
assertAppLanguageSame('एडमिन पैनल', app_translate('Admin Panel'), 'Admin navigation should translate to Hindi.');
assertAppLanguageSame('%d लंबित', app_translate('%d pending'), 'Admin overview counts should preserve translated placeholders.');
assertAppLanguageSame('सभी दुकानों के उत्पाद', app_translate('All store products'), 'Admin product management should translate to Hindi.');
assertAppLanguageSame('पेज %d / %d', app_translate('Page %d of %d'), 'Admin product pagination should preserve translated placeholders.');
assertAppLanguageSame('क्या इस विक्रेता का खाता ब्लॉक करें?', app_translate("Block this seller's account?"), 'Admin seller actions should translate confirmation prompts.');
assertAppLanguageSame('क्या दुकान के सभी 3 लंबित उत्पाद स्वीकृत और प्रकाशित करें?', sprintf(app_translate('Approve and publish all %d pending products from %s?'), 3, 'दुकान'), 'Admin bulk approval confirmations should translate and preserve parameters.');
assertAppLanguageSame('खाताधारक:', app_translate('Account holder:'), 'Admin bank-account labels should translate to Hindi.');
assertAppLanguageSame('स्वीकृति मैन्युअल रिफंड निर्णय दर्ज करती है; इससे पैसे नहीं भेजे जाते।', app_translate('Approval records a manual refund decision; it does not send money.'), 'Admin return guidance should preserve its manual-refund warning.');
assertAppLanguageSame('क्या इस ग्राहक का खाता ब्लॉक करें?', app_translate('Block this customer account?'), 'Admin customer controls should translate confirmation prompts.');
assertAppLanguageSame('ऑर्डर प्रबंधन', app_translate('Order management'), 'Admin order management should translate to Hindi.');
assertAppLanguageSame('बैनर जोड़ें', app_translate('Add banner'), 'Admin banner controls should translate to Hindi.');
assertAppLanguageSame('स्टाफ भूमिका', app_translate('Staff role'), 'Admin staff controls should translate to Hindi.');
assertAppLanguageSame('OTP डिलीवरी और प्रदाता सेटिंग', app_translate('OTP delivery and provider settings'), 'Admin OTP settings should translate to Hindi.');
assertAppLanguageSame('लंबित माइग्रेशन लागू करें', app_translate('Apply pending migrations'), 'Admin migration actions should translate to Hindi.');
assertAppLanguageSame('हाल की ऑडिट घटनाएँ', app_translate('Recent audit events'), 'Admin audit logs should translate to Hindi.');
assertAppLanguageSame('Cashfree ऑर्डर मिलान', app_translate('Cashfree order reconciliation'), 'Admin payment reconciliation should translate to Hindi.');
assertAppLanguageSame('URL से उत्पाद आयात करें', app_translate('Import product by URL'), 'Admin master-catalog import should translate to Hindi.');
assertAppLanguageSame('विक्रेताओं के लिए उपलब्ध करें', app_translate('Make available to sellers'), 'Admin master-catalog availability controls should translate to Hindi.');
assertAppLanguageSame('वर्कबुक समीक्षा पूर्वावलोकन', app_translate('Workbook review preview'), 'Admin workbook preview should translate to Hindi.');
assertAppLanguageSame('सहायता अनुरोध शुरू करें', app_translate('Start a support request'), 'Support request controls should translate to Hindi.');
assertAppLanguageSame('इस पिन कोड के लिए अभी डिलीवरी उपलब्ध नहीं है।', app_translate('Delivery is not currently available for this PIN code.'), 'Checkout serviceability feedback should translate to Hindi.');
assertAppLanguageSame('पिकअप स्थिति', app_translate('Pickup status'), 'Return pickup controls should translate to Hindi.');
assertAppLanguageSame('भुगतान शेड्यूल सेव करें', app_translate('Save payout schedule'), 'Seller payout schedule controls should translate to Hindi.');
assertAppLanguageSame('पेज सामग्री', app_translate('Page content'), 'Page Content CMS should translate to Hindi.');
assertAppLanguageSame('आपका सहायता अनुरोध भेज दिया गया है।', app_translate('Your support request has been submitted.'), 'Support feedback should translate to Hindi.');
assertAppLanguageSame('WhatsApp पर सहायता से संपर्क करें', app_translate('Contact support on WhatsApp'), 'The contact page WhatsApp support action should translate to Hindi.');
assertAppLanguageSame('संभावित डुप्लिकेट लिस्टिंग', app_translate('Potential duplicate listings'), 'Potential duplicate product review should translate to Hindi.');
assertAppLanguageSame('बहुत अधिक प्रयास हुए। 15 सेकंड बाद फिर प्रयास करें।', sprintf(app_translate('Too many attempts. Try again in %d seconds.'), 15), 'Security lockout feedback should include its duration in Hindi.');
assertAppLanguageSame('Unknown label', app_translate('Unknown label'), 'Untranslated content should remain unchanged.');
assertAppLanguageSame('hi', app_language('fr'), 'Unsupported languages must not replace the current locale.');
assertAppLanguageSame('en', app_language('en'), 'English should be selectable again.');
assertAppLanguageSame('Shop', app_translate('Shop'), 'English translations should return the source text.');

fwrite(STDOUT, "App language checks passed.\n");
