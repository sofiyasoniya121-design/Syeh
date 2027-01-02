<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/portal-context.php';

function app_language(?string $requestedLanguage = null): string {
    if (isset($_SESSION) && is_array($_SESSION)
        && in_array($requestedLanguage, ['en', 'hi'], true)) {
        $_SESSION['app_language'] = $requestedLanguage;
    }

    $language = $_SESSION['app_language'] ?? 'en';
    return in_array($language, ['en', 'hi'], true) ? $language : 'en';
}

function app_translate(string $text): string {
    if (app_language() !== 'hi') {
        return $text;
    }

    static $translations = [
        'About Us' => 'हमारे बारे में',
        'Account' => 'खाता',
        'Address' => 'पता',
        'Admin panel' => 'एडमिन पैनल',
        'All categories' => 'सभी श्रेणियाँ',
        'All grocery products' => 'सभी किराना उत्पाद',
        'All sellers' => 'सभी विक्रेता',
        'Apply filters' => 'फ़िल्टर लागू करें',
        'Biggest discount' => 'सबसे बड़ी छूट',
        'Cart' => 'कार्ट',
        'Category' => 'श्रेणी',
        'Clear filters' => 'फ़िल्टर हटाएँ',
        'Contact' => 'संपर्क',
        'Contact Us' => 'संपर्क करें',
        'English' => 'अंग्रेज़ी',
        'Grocery store' => 'किराना स्टोर',
        'Hi,' => 'नमस्ते,',
        'Home' => 'होम',
        'Information' => 'जानकारी',
        'Language' => 'भाषा',
        'Login' => 'लॉग इन',
        'Maximum price' => 'अधिकतम कीमत',
        'Minimum price' => 'न्यूनतम कीमत',
        'Most viewed' => 'सबसे ज़्यादा देखे गए',
        'Name' => 'नाम',
        'New to old' => 'नए पहले',
        'Newest' => 'नवीनतम',
        'Next' => 'अगला',
        'No matching products' => 'कोई मिलता-जुलता उत्पाद नहीं मिला',
        'No products are currently listed in this category.' => 'इस श्रेणी में अभी कोई उत्पाद उपलब्ध नहीं है।',
        'Page' => 'पृष्ठ',
        'Price: high to low' => 'कीमत: अधिक से कम',
        'Price: low to high' => 'कीमत: कम से अधिक',
        'Products found' => 'उत्पाद मिले',
        'Search' => 'खोजें',
        'Search atta, rice, dal, snacks...' => 'आटा, चावल, दाल, स्नैक्स खोजें...',
        'Search products' => 'उत्पाद खोजें',
        'Search products or scan barcode' => 'उत्पाद खोजें या बारकोड स्कैन करें',
        'Seller' => 'विक्रेता',
        'Seller dashboard' => 'विक्रेता डैशबोर्ड',
        'Sell' => 'विक्रेता बनें',
        'Shop' => 'दुकान',
        'Sort by' => 'क्रमबद्ध करें',
        'Stop camera' => 'कैमरा बंद करें',
        'Top rated' => 'सबसे अच्छी रेटिंग',
        'Try another name or category.' => 'दूसरा नाम या श्रेणी आज़माएँ।',
        'Use voice' => 'आवाज़ से खोजें',
        'Voice recognition may be processed by your browser provider.' => 'आवाज़ की पहचान आपके ब्राउज़र सेवा प्रदाता द्वारा संसाधित हो सकती है।',
        'Voice search language' => 'आवाज़ से खोजने की भाषा',
        'Scan barcode/QR' => 'बारकोड/QR स्कैन करें',
        'Previous' => 'पिछला',
        "India's growing grocery marketplace." => 'भारत का उभरता हुआ किराना बाज़ार।',
        'Secure payments · COD · Seller support' => 'सुरक्षित भुगतान · कैश ऑन डिलीवरी · विक्रेता सहायता',
        'Products' => 'उत्पाद',
        'Filter' => 'फ़िल्टर',
        'Add alternative' => 'विकल्प जोड़ें',
        'Add groceries to begin checkout.' => 'खरीदारी शुरू करने के लिए किराने का सामान जोड़ें।',
        'Add to cart' => 'कार्ट में जोड़ें',
        'After dispatch' => 'भेजे जाने के बाद',
        'Average rating' => 'औसत रेटिंग',
        'Back to shop' => 'दुकान पर वापस जाएँ',
        'Become a seller' => 'विक्रेता बनें',
        'Buy groceries from trusted sellers or open your own store on Alien Enterprise.' => 'विश्वसनीय विक्रेताओं से किराने का सामान खरीदें या Alien Enterprise पर अपनी दुकान खोलें।',
        'Calculated at checkout' => 'चेकआउट पर गणना होगी',
        'Camera scanning is browser-based and starts only after permission.' => 'कैमरा स्कैनिंग ब्राउज़र में होती है और अनुमति मिलने के बाद ही शुरू होती है।',
        'Choose a banner' => 'बैनर चुनें',
        'Choose stars' => 'रेटिंग चुनें',
        'Choose a quantity between 1 and 20.' => '1 से 20 के बीच मात्रा चुनें।',
        'Customer feedback' => 'ग्राहकों की राय',
        'Daily essentials,<br><em>delivered with trust.</em>' => 'रोज़मर्रा की ज़रूरतें,<br><em>भरोसे के साथ आपके घर।</em>',
        'Delivery' => 'डिलीवरी',
        'Delivered order' => 'डिलीवर किया गया ऑर्डर',
        'Delivery zones' => 'डिलीवरी क्षेत्र',
        'Active zones use the longest matching PIN prefix. Once a zone exists, unmatched PINs are not serviceable.' => 'सक्रिय क्षेत्रों में PIN से सबसे लंबा मेल खाता प्रीफ़िक्स लागू होगा। क्षेत्र जोड़ने के बाद बिना मेल वाले PIN पर डिलीवरी उपलब्ध नहीं होगी।',
        'Zone name' => 'क्षेत्र का नाम',
        'PIN prefix (1-6 digits)' => 'PIN प्रीफ़िक्स (1-6 अंक)',
        'Delivery fee (₹)' => 'डिलीवरी शुल्क (₹)',
        'Free delivery above (optional)' => 'इससे अधिक पर मुफ़्त डिलीवरी (वैकल्पिक)',
        'Add delivery zone' => 'डिलीवरी क्षेत्र जोड़ें',
        'Deactivating every zone disables PIN-based delivery. If no zones exist, the existing global configuration remains in effect.' => 'सभी क्षेत्रों को निष्क्रिय करने पर PIN के आधार पर डिलीवरी बंद हो जाएगी। कोई क्षेत्र न होने पर मौजूदा वैश्विक सेटिंग लागू होगी।',
        'No delivery zones configured. Existing global PIN and fee settings remain in effect.' => 'कोई डिलीवरी क्षेत्र सेट नहीं है। मौजूदा वैश्विक PIN और शुल्क सेटिंग लागू रहेंगी।',
        'Zone' => 'क्षेत्र',
        'PIN prefix' => 'PIN प्रीफ़िक्स',
        'Free-delivery threshold' => 'मुफ़्त डिलीवरी की सीमा',
        'The delivery zone was not found or its status did not change.' => 'डिलीवरी क्षेत्र नहीं मिला या उसकी स्थिति में बदलाव नहीं हुआ।',
        'Delivery zone saved.' => 'डिलीवरी क्षेत्र सेव हुआ।',
        'Delivery zone status updated.' => 'डिलीवरी क्षेत्र की स्थिति अपडेट हुई।',
        'Apply migration 039 before managing delivery zones.' => 'डिलीवरी क्षेत्र प्रबंधित करने से पहले माइग्रेशन 039 लागू करें।',
        'Enter a zone name, a 1-6 digit PIN prefix, a nonnegative fee, and an optional positive free-delivery threshold.' => 'क्षेत्र का नाम, 1-6 अंकों का PIN प्रीफ़िक्स, शून्य या अधिक शुल्क और वैकल्पिक मुफ़्त डिलीवरी सीमा दर्ज करें।',
        'Choose a valid delivery zone and status.' => 'मान्य डिलीवरी क्षेत्र और स्थिति चुनें।',
        'Everyday grocery deals' => 'रोज़मर्रा के किराना ऑफ़र',
        'Expired' => 'समय सीमा समाप्त',
        'Expired products cannot be purchased. Remove these items or choose an available alternative.' => 'समय-सीमा समाप्त उत्पाद नहीं खरीदे जा सकते। इन्हें हटाएँ या उपलब्ध विकल्प चुनें।',
        'Expired — cannot purchase' => 'समय सीमा समाप्त — खरीद नहीं सकते',
        'Fresh grocery essentials' => 'ताज़ा किराना ज़रूरतें',
        'Grocery category representative image' => 'किराना श्रेणी की प्रतिनिधि तस्वीर',
        'Grow with us' => 'हमारे साथ आगे बढ़ें',
        'Have a product?<br><em>Start selling today.</em>' => 'क्या आपके पास कोई उत्पाद है?<br><em>आज ही बिक्री शुरू करें।</em>',
        'Marketplace offers' => 'मार्केटप्लेस ऑफ़र',
        'More choices' => 'और विकल्प',
        'Nutrition information' => 'पोषण संबंधी जानकारी',
        'Only verified delivered purchases are accepted. Reviews appear after moderation.' => 'केवल सत्यापित डिलीवर किए गए ऑर्डर की समीक्षा स्वीकार की जाती है। समीक्षा जाँच के बाद दिखाई देगी।',
        'Open your store' => 'अपनी दुकान शुरू करें',
        'Order summary' => 'ऑर्डर का सारांश',
        'Pause automatic banner rotation' => 'बैनर का अपने-आप बदलना रोकें',
        'Pause' => 'रोकें',
        'Per 100 g/ml' => 'प्रति 100 ग्राम/मिलीलीटर',
        'Per serving' => 'प्रति सर्विंग',
        'Popular essentials' => 'लोकप्रिय ज़रूरी सामान',
        'Proceed to checkout' => 'चेकआउट पर जाएँ',
        'Product added to your cart.' => 'उत्पाद आपके कार्ट में जोड़ दिया गया।',
        'Product details are temporarily unavailable.' => 'उत्पाद का विवरण अभी उपलब्ध नहीं है।',
        'Product not found' => 'उत्पाद नहीं मिला',
        'Product removed from your cart.' => 'उत्पाद आपके कार्ट से हटा दिया गया।',
        'Product reviews' => 'उत्पाद की समीक्षाएँ',
        'Products coming soon' => 'उत्पाद जल्द उपलब्ध होंगे',
        'Quantity' => 'मात्रा',
        'Read the Return Policy' => 'वापसी नीति पढ़ें',
        'Related products' => 'संबंधित उत्पाद',
        'Remove' => 'हटाएँ',
        'Review a delivered purchase' => 'डिलीवर किए गए ऑर्डर की समीक्षा करें',
        'Secure checkout' => 'सुरक्षित चेकआउट',
        'Seller managed delivery' => 'विक्रेता द्वारा डिलीवरी',
        'Shop by category' => 'श्रेणी के अनुसार खरीदें',
        'Shop groceries' => 'किराने का सामान खरीदें',
        'Shop now' => 'अभी खरीदें',
        'Some items are unavailable or exceed current stock. Update their quantities or remove them before checkout.' => 'कुछ सामान उपलब्ध नहीं हैं या मौजूदा स्टॉक से अधिक हैं। चेकआउट से पहले मात्रा बदलें या उन्हें हटाएँ।',
        'Start selling today.' => 'आज ही बिक्री शुरू करें।',
        'Store closed' => 'दुकान बंद है',
        'Store currently closed' => 'दुकान अभी बंद है',
        'Store open' => 'दुकान खुली है',
        'Submit review' => 'समीक्षा भेजें',
        'Subtotal' => 'उप-कुल',
        'The catalog is temporarily unavailable.' => 'कैटलॉग अभी उपलब्ध नहीं है।',
        'This product has expired and cannot be purchased.' => 'इस उत्पाद की समय सीमा समाप्त हो गई है और इसे खरीदा नहीं जा सकता।',
        'This product has expired and cannot be added to your cart.' => 'इस उत्पाद की समय सीमा समाप्त है और इसे कार्ट में नहीं जोड़ा जा सकता।',
        'This product is no longer available.' => 'यह उत्पाद अब उपलब्ध नहीं है।',
        'This seller has temporarily closed the store.' => 'इस विक्रेता ने दुकान अस्थायी रूप से बंद की है।',
        'Delivery & payment' => 'डिलीवरी और भुगतान',
        'Order placed successfully' => 'ऑर्डर सफलतापूर्वक दिया गया',
        'Order' => 'ऑर्डर',
        'has been received. Payment is due on delivery.' => 'मिल गया है। भुगतान डिलीवरी पर करना होगा।',
        'We could not email this order update. You can still track the order from your account.' => 'ऑर्डर का अपडेट ईमेल नहीं हो सका। आप अपने खाते से ऑर्डर ट्रैक कर सकते हैं।',
        'Track order' => 'ऑर्डर ट्रैक करें',
        'Continue shopping' => 'खरीदारी जारी रखें',
        'Payment status' => 'भुगतान की स्थिति',
        'Return to payment' => 'भुगतान पर वापस जाएँ',
        'View orders' => 'ऑर्डर देखें',
        'Complete sandbox payment' => 'सैंडबॉक्स भुगतान पूरा करें',
        'is awaiting payment. It will not be sent to a seller unless Cashfree confirms payment.' => 'भुगतान की प्रतीक्षा में है। Cashfree से पुष्टि होने तक इसे विक्रेता को नहीं भेजा जाएगा।',
        'Continue to Cashfree sandbox' => 'Cashfree सैंडबॉक्स पर जारी रखें',
        'Cashfree checkout could not be opened. Please retry shortly.' => 'Cashfree चेकआउट नहीं खुला। कृपया थोड़ी देर बाद फिर प्रयास करें।',
        'Sandbox payment unavailable' => 'सैंडबॉक्स भुगतान उपलब्ध नहीं है',
        'Your pending order is not confirmed. Restore the local Cashfree sandbox configuration or wait for its session to expire.' => 'आपके लंबित ऑर्डर की पुष्टि नहीं हुई। स्थानीय Cashfree सैंडबॉक्स सेटिंग बहाल करें या सत्र समाप्त होने तक प्रतीक्षा करें।',
        'No items in checkout' => 'चेकआउट में कोई सामान नहीं है',
        'Review cart' => 'कार्ट की जाँच करें',
        'Coupon code' => 'कूपन कोड',
        'Enter code' => 'कोड दर्ज करें',
        'Apply coupon' => 'कूपन लागू करें',
        'Remove coupon' => 'कूपन हटाएँ',
        'Delivery information' => 'डिलीवरी की जानकारी',
        'Full name' => 'पूरा नाम',
        'Mobile number' => 'मोबाइल नंबर',
        'Email' => 'ईमेल',
        'PIN code' => 'पिन कोड',
        'Valid six-digit PIN codes are accepted across India. The selected delivery time is a preference, not a carrier-confirmed appointment.' => 'भारत में छह अंकों के मान्य पिन कोड स्वीकार किए जाते हैं। चुना गया डिलीवरी समय आपकी पसंद है, कूरियर द्वारा पुष्ट समय नहीं।',
        'Valid six-digit PIN codes are checked for delivery coverage. The selected delivery time is a preference, not a carrier-confirmed appointment.' => 'छह अंकों के मान्य पिन कोड डिलीवरी कवरेज के लिए जाँचें जाते हैं। चुना गया डिलीवरी समय आपकी पसंद है, कूरियर द्वारा पुष्ट समय नहीं।',
        'City' => 'शहर',
        'State' => 'राज्य',
        'Preferred delivery time slot' => 'पसंदीदा डिलीवरी समय',
        'Select a time slot' => 'समय चुनें',
        'Morning (9:00 AM - 12:00 PM)' => 'सुबह (9:00 - दोपहर 12:00)',
        'Afternoon (12:00 PM - 3:00 PM)' => 'दोपहर (12:00 - 3:00)',
        'Evening (3:00 PM - 6:00 PM)' => 'शाम (3:00 - 6:00)',
        'Gift message (optional, up to 500 characters)' => 'उपहार संदेश (वैकल्पिक, अधिकतम 500 अक्षर)',
        'Preferred delivery date (optional)' => 'पसंदीदा डिलीवरी तारीख (वैकल्पिक)',
        'These preferences are visible to sellers assigned to your order and are not a delivery guarantee. Standard delivery timelines still apply.' => 'ये पसंद आपके ऑर्डर के विक्रेताओं को दिखाई देंगी, लेकिन डिलीवरी की गारंटी नहीं हैं। सामान्य डिलीवरी समय लागू रहेगा।',
        'Full address' => 'पूरा पता',
        'GST invoice details (optional)' => 'GST इनवॉइस की जानकारी (वैकल्पिक)',
        'Only enter these for a business invoice. GSTIN format is checked, but it is not verified against a government registry.' => 'यह जानकारी केवल व्यावसायिक इनवॉइस के लिए भरें। GSTIN का प्रारूप जाँचा जाता है, सरकारी रजिस्टर से सत्यापन नहीं होता।',
        'Buyer GSTIN' => 'खरीदार का GSTIN',
        'Business name' => 'व्यवसाय का नाम',
        'Registered business address' => 'पंजीकृत व्यावसायिक पता',
        'Payment method' => 'भुगतान का तरीका',
        'Cash on delivery' => 'कैश ऑन डिलीवरी',
        'Pay when your order is delivered' => 'ऑर्डर मिलने पर भुगतान करें',
        'Cashfree sandbox' => 'Cashfree सैंडबॉक्स',
        'Test payment only; verified before order confirmation' => 'केवल परीक्षण भुगतान; ऑर्डर की पुष्टि से पहले सत्यापित होगा',
        'Payable' => 'देय राशि',
        'Discount' => 'छूट',
        'Free' => 'मुफ़्त',
        'Total' => 'कुल',
        'Before ordering, please read our' => 'ऑर्डर करने से पहले हमारी',
        'Terms & Conditions' => 'नियम और शर्तें',
        'Privacy Policy' => 'गोपनीयता नीति',
        'Cancellation Policy' => 'रद्द करने की नीति',
        'Return Policy' => 'वापसी नीति',
        'and' => 'और',
        'Shipping Policy' => 'शिपिंग नीति',
        'See the' => 'विवरण के लिए',
        'Refund Policy' => 'रिफंड नीति',
        'for refund details.' => 'देखें।',
        'Place order' => 'ऑर्डर दें',
        'Cashfree sandbox payment verified. Your order is confirmed.' => 'Cashfree सैंडबॉक्स भुगतान सत्यापित है। आपके ऑर्डर की पुष्टि हो गई।',
        'The sandbox payment session expired. Your reserved items were released.' => 'सैंडबॉक्स भुगतान सत्र समाप्त हो गया। आपके लिए रोका गया सामान फिर स्टॉक में उपलब्ध है।',
        'We could not verify this sandbox payment. Please contact support before trying again.' => 'सैंडबॉक्स भुगतान सत्यापित नहीं हो सका। फिर प्रयास करने से पहले सहायता टीम से संपर्क करें।',
        'The provider could not confirm the expected order amount. Please contact support.' => 'भुगतान प्रदाता ऑर्डर की अपेक्षित राशि की पुष्टि नहीं कर सका। सहायता टीम से संपर्क करें।',
        'Payment is not confirmed yet. Please wait for the provider status to update.' => 'भुगतान की अभी पुष्टि नहीं हुई। प्रदाता की स्थिति अपडेट होने तक प्रतीक्षा करें।',
        'Payment verification is temporarily unavailable. Your order has not been confirmed.' => 'भुगतान सत्यापन अभी उपलब्ध नहीं है। आपके ऑर्डर की पुष्टि नहीं हुई।',
        'Coupon removed.' => 'कूपन हटा दिया गया।',
        'Enter a valid coupon code after checking your cart items.' => 'कार्ट के सामान की जाँच के बाद मान्य कूपन कोड दर्ज करें।',
        'This coupon is not available for the current cart.' => 'यह कूपन मौजूदा कार्ट पर लागू नहीं है।',
        'Coupon applied.' => 'कूपन लागू हो गया।',
        'Coupon validation is temporarily unavailable.' => 'कूपन सत्यापन अभी उपलब्ध नहीं है।',
        'Your saved coupon is no longer available.' => 'आपका सेव किया हुआ कूपन अब उपलब्ध नहीं है।',
        'This coupon does not apply to the current cart total.' => 'यह कूपन मौजूदा कार्ट कुल पर लागू नहीं होता।',
        'Coupon details are temporarily unavailable.' => 'कूपन की जानकारी अभी उपलब्ध नहीं है।',
        'Your cart has no available items. Please review it and try again.' => 'आपके कार्ट में कोई उपलब्ध सामान नहीं है। जाँच करके फिर प्रयास करें।',
        'Please provide a name, valid 10-digit mobile number, address, city, state, and 6-digit PIN code.' => 'नाम, मान्य 10 अंकों का मोबाइल नंबर, पता, शहर, राज्य और 6 अंकों का पिन कोड भरें।',
        'Choose a valid preferred delivery time slot.' => 'मान्य पसंदीदा डिलीवरी समय चुनें।',
        'Please provide a valid email address.' => 'मान्य ईमेल पता भरें।',
        'The selected payment method is not currently available.' => 'चुना गया भुगतान तरीका अभी उपलब्ध नहीं है।',
        'Cashfree sandbox is disabled until a local return URL and sandbox settings are configured.' => 'स्थानीय रिटर्न URL और सैंडबॉक्स सेटिंग कॉन्फ़िगर होने तक Cashfree सैंडबॉक्स बंद है।',
        'A valid email address is required for Cashfree sandbox checkout.' => 'Cashfree सैंडबॉक्स चेकआउट के लिए मान्य ईमेल पता आवश्यक है।',
        'Product availability changed during checkout.' => 'चेकआउट के दौरान उत्पाद की उपलब्धता बदल गई।',
        'A cart product expired during checkout. Remove it and review your cart again.' => 'चेकआउट के दौरान कार्ट के एक उत्पाद की समय सीमा समाप्त हो गई। उसे हटाकर कार्ट फिर जाँचें।',
        'Your coupon is no longer available. Remove it and try again.' => 'आपका कूपन अब उपलब्ध नहीं है। उसे हटाकर फिर प्रयास करें।',
        'Your coupon no longer applies to the current cart.' => 'आपका कूपन अब मौजूदा कार्ट पर लागू नहीं होता।',
        'Gift messages and preferred delivery dates are not available until migration 021 is applied.' => 'माइग्रेशन 021 लागू होने तक उपहार संदेश और पसंदीदा डिलीवरी तारीख उपलब्ध नहीं हैं।',
        'Product stock changed during checkout.' => 'चेकआउट के दौरान उत्पाद का स्टॉक बदल गया।',
        'Coupon usage limit was reached during checkout.' => 'चेकआउट के दौरान कूपन उपयोग सीमा पूरी हो गई।',
        'Cashfree sandbox could not start payment. Your reserved items were released.' => 'Cashfree सैंडबॉक्स भुगतान शुरू नहीं कर सका। आपके लिए रोका गया सामान फिर स्टॉक में उपलब्ध है।',
        'GST invoice details are unavailable until migration 035 is applied. Your order was not placed.' => 'माइग्रेशन 035 लागू होने तक GST इनवॉइस जानकारी उपलब्ध नहीं है। आपका ऑर्डर नहीं दिया गया।',
        'We could not place your order. Please check your cart and try again.' => 'आपका ऑर्डर नहीं दिया जा सका। कार्ट जाँचकर फिर प्रयास करें।',
        'The order update email could not be sent.' => 'ऑर्डर अपडेट का ईमेल नहीं भेजा जा सका।',
        'Cashfree sandbox payment verified. Your order is confirmed. The order update email could not be sent.' => 'Cashfree सैंडबॉक्स भुगतान सत्यापित है। आपके ऑर्डर की पुष्टि हो गई। ऑर्डर अपडेट का ईमेल नहीं भेजा जा सका।',
        'Check the gift message and preferred delivery date.' => 'उपहार संदेश और पसंदीदा डिलीवरी तारीख जाँचें।',
        'Expired products cannot be purchased. Remove them or choose an available alternative from your cart.' => 'समय-सीमा समाप्त उत्पाद नहीं खरीदे जा सकते। उन्हें हटाएँ या कार्ट से उपलब्ध विकल्प चुनें।',
        'Some cart items are unavailable or out of stock. Please review your cart before checking out.' => 'कार्ट के कुछ सामान उपलब्ध नहीं हैं या स्टॉक में नहीं हैं। चेकआउट से पहले कार्ट जाँचें।',
        'Enter GST invoice details as plain text.' => 'GST इनवॉइस की जानकारी साधारण टेक्स्ट में दर्ज करें।',
        'Enter a structurally valid 15-character GSTIN, or leave all business invoice fields empty.' => 'सही संरचना वाला 15 अक्षरों का GSTIN दर्ज करें या व्यवसाय इनवॉइस के सभी फ़ील्ड खाली छोड़ें।',
        'Enter a business name and registered address of up to 1,000 characters for the GST invoice.' => 'GST इनवॉइस के लिए व्यवसाय का नाम और 1,000 अक्षरों तक का पंजीकृत पता दर्ज करें।',
        'Keep the gift message within 500 characters and remove control characters.' => 'उपहार संदेश 500 अक्षरों के भीतर रखें और नियंत्रण वर्ण हटाएँ।',
        'Choose a valid preferred delivery date.' => 'मान्य पसंदीदा डिलीवरी तारीख चुनें।',
        'Choose a date from today through the next 180 days.' => 'आज से अगले 180 दिनों के भीतर की तारीख चुनें।',
        'Unavailable product' => 'अनुपलब्ध उत्पाद',
        'Unavailable, store closed, or insufficient stock' => 'उपलब्ध नहीं, दुकान बंद या स्टॉक कम है',
        'Update' => 'अपडेट करें',
        'View all products →' => 'सभी उत्पाद देखें →',
        'Your basket' => 'आपकी टोकरी',
        'Your cart is empty' => 'आपका कार्ट खाली है',
        'Your review was submitted for moderation.' => 'आपकी समीक्षा जाँच के लिए भेजी गई।',
        'Your review could not be submitted. Please try again.' => 'आपकी समीक्षा भेजी नहीं जा सकी। कृपया फिर प्रयास करें।',
        'Alternative:' => 'विकल्प:',
        'Approved seller products will appear here.' => 'स्वीकृत विक्रेताओं के उत्पाद यहाँ दिखाई देंगे।',
        'Based on your orders and saved items' => 'आपके ऑर्डर और सेव किए गए सामान के आधार पर',
        'Categories you shop:' => 'आप जिन श्रेणियों से खरीदते हैं:',
        'Checkout is unavailable until you update or remove every unavailable item.' => 'सभी अनुपलब्ध सामान अपडेट या हटाने तक चेकआउट नहीं हो सकता।',
        'Daily needs' => 'रोज़मर्रा की ज़रूरतें',
        'India grocery marketplace' => 'भारत का किराना बाज़ार',
        'Next banner' => 'अगला बैनर',
        'Previous banner' => 'पिछला बैनर',
        'Register your grocery shop, manage products, receive orders and grow across India.' => 'अपनी किराना दुकान रजिस्टर करें, उत्पाद संभालें, ऑर्डर पाएँ और पूरे भारत में आगे बढ़ें।',
        'categories' => 'श्रेणियाँ',
        'Explore more →' => 'और देखें →',
        'Picked for you' => 'आपके लिए चुने गए',
        'Shopping cart' => 'शॉपिंग कार्ट',
        'Available pack sizes' => 'उपलब्ध पैक आकार',
        'COD available' => 'कैश ऑन डिलीवरी उपलब्ध',
        "Check this product's description for any product-specific return terms before ordering. Returns are limited to wrong or damaged items where the product is marked return-eligible." => 'ऑर्डर करने से पहले उत्पाद के विवरण में दी गई वापसी की शर्तें देखें। वापसी केवल गलत या क्षतिग्रस्त सामान के लिए है, यदि उत्पाद वापसी-योग्य चिह्नित है।',
        'Currently out of stock.' => 'अभी स्टॉक में नहीं है।',
        'No approved reviews yet.' => 'अभी कोई स्वीकृत समीक्षा नहीं है।',
        'No description available.' => 'विवरण उपलब्ध नहीं है।',
        'Only' => 'केवल',
        'Out of stock' => 'स्टॉक में नहीं',
        'Rating' => 'रेटिंग',
        'Seller-provided information. Check the package label for the latest details.' => 'विक्रेता द्वारा दी गई जानकारी। नवीनतम विवरण के लिए पैकेट का लेबल देखें।',
        'Sign in' => 'साइन इन करें',
        'Sign in with a customer account to review a purchased product.' => 'खरीदे गए उत्पाद की समीक्षा के लिए ग्राहक खाते से साइन इन करें।',
        'Sold by' => 'विक्रेता:',
        'Suggested serving size:' => 'सुझाया गया सर्विंग आकार:',
        'Title' => 'शीर्षक',
        'Verified purchase' => 'सत्यापित खरीद',
        'Your review' => 'आपकी समीक्षा',
        'left' => 'बचा है',
        'out of 5 stars' => 'में से 5 सितारे',
        'reviews' => 'समीक्षाएँ',
        'Cart quantity updated.' => 'कार्ट की मात्रा अपडेट हो गई।',
        'Your cart could not be updated. Please try again.' => 'आपका कार्ट अपडेट नहीं हो सका। कृपया फिर प्रयास करें।',
        'Invalid cart action. Please try again.' => 'कार्ट का अनुरोध मान्य नहीं है। कृपया फिर प्रयास करें।',
        'Cart products are temporarily unavailable.' => 'कार्ट के उत्पाद अभी उपलब्ध नहीं हैं।',
        'Alternative product suggestions are temporarily unavailable.' => 'वैकल्पिक उत्पाद सुझाव अभी उपलब्ध नहीं हैं।',
        'The requested quantity exceeds the available stock.' => 'माँगी गई मात्रा उपलब्ध स्टॉक से अधिक है।',
        'Choose a delivered order, a 1–5 star rating, and a short title and review.' => 'डिलीवर किया गया ऑर्डर, 1–5 सितारों की रेटिंग, छोटा शीर्षक और समीक्षा चुनें।',
        'Reviews are temporarily unavailable.' => 'समीक्षाएँ अभी उपलब्ध नहीं हैं।',
        'Choose a valid seller.' => 'मान्य विक्रेता चुनें।',
        'Enter valid non-negative price limits.' => 'मान्य शून्य या उससे अधिक कीमत की सीमा दर्ज करें।',
        'Minimum price cannot be greater than maximum price.' => 'न्यूनतम कीमत अधिकतम कीमत से ज़्यादा नहीं हो सकती।',
        'Your saved cart could not be synchronized. The cart on this browser is unchanged.' => 'आपका सेव किया गया कार्ट सिंक नहीं हो सका। इस ब्राउज़र का कार्ट नहीं बदला है।',
        'An error occurred while loading product details.' => 'उत्पाद का विवरण लोड करते समय त्रुटि हुई।',
        'This order is not available in your account.' => 'यह ऑर्डर आपके खाते में उपलब्ध नहीं है।',
        'Reviews are available only for products in delivered orders.' => 'समीक्षाएँ केवल डिलीवर किए गए ऑर्डर के उत्पादों के लिए उपलब्ध हैं।',
        'The product catalog is temporarily unavailable. Please try again later.' => 'उत्पाद कैटलॉग अभी उपलब्ध नहीं है। कृपया बाद में फिर प्रयास करें।',
        'Addresses' => 'पते',
        'Account details' => 'खाते का विवरण',
        'Authenticator or recovery code' => 'ऑथेंटिकेटर या रिकवरी कोड',
        'Authenticator setup QR code' => 'ऑथेंटिकेटर सेटअप QR कोड',
        'Change password' => 'पासवर्ड बदलें',
        'Default' => 'डिफ़ॉल्ट',
        'Disable two-factor sign-in' => 'दो-चरणीय साइन-इन बंद करें',
        'Email me when an order status changes' => 'ऑर्डर की स्थिति बदलने पर मुझे ईमेल करें',
        'Hello,' => 'नमस्ते,',
        'Logout' => 'लॉग आउट',
        'Make default' => 'डिफ़ॉल्ट बनाएँ',
        'Make this the default address' => 'इस पते को डिफ़ॉल्ट बनाएँ',
        'My account' => 'मेरा खाता',
        'No saved addresses yet.' => 'अभी कोई पता सेव नहीं है।',
        'Notification preferences' => 'सूचना प्राथमिकताएँ',
        'Notifications' => 'सूचनाएँ',
        'Orders' => 'ऑर्डर',
        'Privacy' => 'गोपनीयता',
        'Profile' => 'प्रोफ़ाइल',
        'Save address' => 'पता सेव करें',
        'Save address changes' => 'पते में बदलाव सेव करें',
        'Save as default address' => 'डिफ़ॉल्ट पते के रूप में सेव करें',
        'Save preferences' => 'प्राथमिकताएँ सेव करें',
        'Saved addresses' => 'सेव किए गए पते',
        'Security' => 'सुरक्षा',
        'Status: Disabled' => 'स्थिति: बंद',
        'Status: Enabled' => 'स्थिति: चालू',
        'Two-factor sign-in' => 'दो-चरणीय साइन-इन',
        'Two-factor sign-in is optional. If enabled, your authenticator app adds a code after your usual sign-in. You can keep using your account without enabling it.' => 'दो-चरणीय साइन-इन वैकल्पिक है। चालू करने पर, सामान्य साइन-इन के बाद ऑथेंटिकेटर ऐप से एक कोड दर्ज करना होगा। इसे चालू किए बिना भी आप अपना खाता इस्तेमाल कर सकते हैं।',
        'Scan this QR code in Google Authenticator, Microsoft Authenticator, 1Password, or another TOTP app. The QR is generated in this browser; the setup key is not sent to a QR service.' => 'इस QR कोड को Google Authenticator, Microsoft Authenticator, 1Password या किसी अन्य TOTP ऐप से स्कैन करें। QR इसी ब्राउज़र में बनता है; सेटअप कुंजी किसी QR सेवा को नहीं भेजी जाती।',
        'Share wishlist on WhatsApp' => 'इच्छा-सूची WhatsApp पर साझा करें',
        'Contact support on WhatsApp' => 'WhatsApp पर सहायता से संपर्क करें',
        'Hello, I need help with an order or account.' => 'नमस्ते, मुझे ऑर्डर या खाते के बारे में सहायता चाहिए।',
        'Potential duplicate listings' => 'संभावित डुप्लिकेट लिस्टिंग',
        'Product name, category, brand and unit matches are grouped after case and whitespace normalization for human review only. Similar products are not proof of fraud; no listing is automatically rejected or suspended.' => 'उत्पाद का नाम, श्रेणी, ब्रांड और इकाई में बड़े-छोटे अक्षर तथा अतिरिक्त खाली जगह सामान्य करके मेल मानवीय समीक्षा के लिए दिखाए जाते हैं। समान उत्पाद धोखाधड़ी का प्रमाण नहीं हैं; कोई लिस्टिंग अपने-आप अस्वीकार या निलंबित नहीं होगी।',
        'No cross-seller duplicate candidates were found.' => 'अलग-अलग विक्रेताओं में कोई डुप्लिकेट संभावित मेल नहीं मिला।',
        'Potential duplicate listings could not be loaded.' => 'संभावित डुप्लिकेट लिस्टिंग लोड नहीं हो सकीं।',
        'Dispatch SLA score (last 90 days)' => 'पिछले 90 दिनों का डिस्पैच SLA स्कोर',
        'Informational only: a dispatch is late when it occurs more than 24 hours after order creation. No seller status or payout changes automatically.' => 'यह जानकारी के लिए है: ऑर्डर बनने के 24 घंटे बाद डिस्पैच होने पर उसे देर माना जाता है। विक्रेता की स्थिति या भुगतान अपने-आप नहीं बदलेगा।',
        'No dispatch records are available for this period.' => 'इस अवधि के लिए डिस्पैच रिकॉर्ड उपलब्ध नहीं हैं।',
        'SLA score' => 'SLA स्कोर',
        'Dispatched shipments' => 'डिस्पैच किए गए शिपमेंट',
        'Late dispatches' => 'देर से डिस्पैच',
        'Overdue open shipments' => 'समय-सीमा से बाहर खुले शिपमेंट',
        'No completed shipments to score.' => 'स्कोर के लिए पूरे शिपमेंट नहीं हैं।',
        'My wishlist' => 'मेरी इच्छा-सूची',
        'Saved products' => 'सेव किए गए उत्पाद',
        'Your wishlist is empty' => 'आपकी इच्छा-सूची खाली है',
        'Save products you love to view them later.' => 'पसंद के उत्पाद बाद में देखने के लिए सेव करें।',
        'Product saved to your wishlist.' => 'उत्पाद आपकी इच्छा-सूची में सेव हो गया।',
        'Product removed from your wishlist.' => 'उत्पाद आपकी इच्छा-सूची से हटा दिया गया।',
        'Your wishlist could not be updated. Please try again.' => 'आपकी इच्छा-सूची अपडेट नहीं हो सकी। कृपया फिर प्रयास करें।',
        'Your wishlist is temporarily unavailable.' => 'आपकी इच्छा-सूची अभी उपलब्ध नहीं है।',
        'Wishlist sharing is temporarily unavailable.' => 'इच्छा-सूची साझा करना अभी उपलब्ध नहीं है।',
        'Wishlist sharing is unavailable until the secure site URL is configured.' => 'सुरक्षित साइट URL सेट होने तक इच्छा-सूची साझा नहीं की जा सकती।',
        'Save these one-time recovery codes somewhere private. They are shown only once.' => 'इन एक-बार इस्तेमाल होने वाले रिकवरी कोड को किसी सुरक्षित निजी जगह पर सेव करें। ये केवल एक बार दिखाए जाएँगे।',
        'Ask an administrator to apply migration 018 before enabling this option.' => 'यह विकल्प चालू करने से पहले एडमिन से माइग्रेशन 018 लागू करने को कहें।',
        'To disable two-factor sign-in, confirm a current authenticator code or an unused recovery code.' => 'दो-चरणीय साइन-इन बंद करने के लिए मौजूदा ऑथेंटिकेटर कोड या इस्तेमाल न किया गया रिकवरी कोड दर्ज करें।',
        'Two-factor setup is not ready yet. Resolve the message above before trying again.' => 'दो-चरणीय सेटअप अभी तैयार नहीं है। फिर प्रयास करने से पहले ऊपर दिया संदेश ठीक करें।',
        'If scanning is unavailable, enter this setup key manually:' => 'स्कैन न हो पाए तो यह सेटअप कुंजी हाथ से दर्ज करें:',
        '6-digit code from your authenticator app' => 'ऑथेंटिकेटर ऐप का 6 अंकों का कोड',
        'Verify and enable' => 'सत्यापित करके चालू करें',
        'Add an address' => 'पता जोड़ें',
        'Type' => 'प्रकार',
        'Recipient name' => 'प्राप्तकर्ता का नाम',
        'Mobile' => 'मोबाइल',
        'Address line 1' => 'पते की पंक्ति 1',
        'Address line 2' => 'पते की पंक्ति 2',
        'Edit address' => 'पता बदलें',
        'Remove this saved address?' => 'यह सेव किया गया पता हटाएँ?',
        'Choose whether to receive order-status updates by email. Account security and payment-service messages are not controlled by this setting.' => 'चुनें कि ऑर्डर की स्थिति के अपडेट ईमेल से मिलें या नहीं। खाता सुरक्षा और भुगतान सेवा के संदेश इस सेटिंग से नियंत्रित नहीं होते।',
        'Delete account' => 'खाता हटाएँ',
        'Current password' => 'वर्तमान पासवर्ड',
        'Type DELETE to confirm' => 'पुष्टि के लिए DELETE लिखें',
        'Permanently delete this customer account and revoke all sessions?' => 'क्या यह ग्राहक खाता हमेशा के लिए हटाकर सभी सत्र बंद करने हैं?',
        'Profile updated successfully.' => 'प्रोफ़ाइल सफलतापूर्वक अपडेट हुई।',
        'Notification preferences updated.' => 'सूचना प्राथमिकताएँ अपडेट हुईं।',
        'Address saved.' => 'पता सेव हुआ।',
        'Address updated.' => 'पता अपडेट हुआ।',
        'Address removed.' => 'पता हटाया गया।',
        'Default address updated.' => 'डिफ़ॉल्ट पता अपडेट हुआ।',
        'Choose a valid product.' => 'मान्य उत्पाद चुनें।',
        'Invalid wishlist action.' => 'इच्छा-सूची का अनुरोध मान्य नहीं है।',
        'Choose a valid address.' => 'मान्य पता चुनें।',
        'Enter a valid address, recipient, 10-digit mobile number, city, state, and 6-digit PIN code.' => 'मान्य पता, प्राप्तकर्ता का नाम, 10 अंकों का मोबाइल नंबर, शहर, राज्य और 6 अंकों का पिन कोड दर्ज करें।',
        'Enter a name of at most 120 characters.' => 'अधिकतम 120 अक्षरों का नाम दर्ज करें।',
        'Enter a valid email address.' => 'मान्य ईमेल पता दर्ज करें।',
        'Enter a valid 10-digit mobile number, with an optional +91 country code.' => 'मान्य 10 अंकों का मोबाइल नंबर दर्ज करें; +91 देश कोड वैकल्पिक है।',
        'Keep at least one contact method on your account.' => 'अपने खाते में कम-से-कम एक संपर्क तरीका रखें।',
        'Email or mobile is already registered to another account.' => 'यह ईमेल या मोबाइल नंबर किसी अन्य खाते में पहले से दर्ज है।',
        'Could not update your profile. Please try again.' => 'प्रोफ़ाइल अपडेट नहीं हो सकी। कृपया फिर प्रयास करें।',
        'Choose a valid order email preference.' => 'ऑर्डर ईमेल की मान्य प्राथमिकता चुनें।',
        'Could not update notification preferences. Please try again.' => 'सूचना प्राथमिकताएँ अपडेट नहीं हो सकीं। कृपया फिर प्रयास करें।',
        'Notification preferences are not set up yet. Ask an administrator to apply migration 020.' => 'सूचना प्राथमिकताएँ अभी सेट नहीं हैं। एडमिन से माइग्रेशन 020 लागू करने को कहें।',
        'Could not load notification preferences. Please try again.' => 'सूचना प्राथमिकताएँ लोड नहीं हो सकीं। कृपया फिर प्रयास करें।',
        'Could not update your saved addresses. Please try again.' => 'सेव किए गए पते अपडेट नहीं हो सके। कृपया फिर प्रयास करें।',
        'Saved addresses are temporarily unavailable.' => 'सेव किए गए पते अभी उपलब्ध नहीं हैं।',
        'A valid account is required.' => 'मान्य खाता आवश्यक है।',
        'Enter your current password.' => 'अपना वर्तमान पासवर्ड दर्ज करें।',
        'Only an active customer account can be deleted here.' => 'यहाँ केवल सक्रिय ग्राहक खाता हटाया जा सकता है।',
        'Current password is incorrect.' => 'वर्तमान पासवर्ड गलत है।',
        'Type DELETE exactly to confirm account deletion.' => 'खाता हटाने की पुष्टि के लिए ठीक DELETE लिखें।',
        'Could not delete the account. Please try again.' => 'खाता हटाया नहीं जा सका। कृपया फिर प्रयास करें।',
        'This removes your profile contact details and personal data, blocks account access, and revokes your sessions. Your existing order records are retained for legal, payment, and support history.' => 'इससे आपकी प्रोफ़ाइल की संपर्क जानकारी और निजी डेटा हटेगा, खाते का उपयोग बंद होगा और आपके सत्र रद्द होंगे। कानूनी, भुगतान और सहायता रिकॉर्ड के लिए मौजूदा ऑर्डर विवरण रखे जाएँगे।',
        'Wishlist' => 'इच्छा-सूची',
        'Sell with us' => 'हमारे साथ बेचें',
        'Mobile number (10 digits; optional +91)' => 'मोबाइल नंबर (10 अंक; +91 वैकल्पिक)',
        'Update profile' => 'प्रोफ़ाइल अपडेट करें',
        'Preparing your QR code…' => 'आपका QR कोड तैयार हो रहा है…',
        'Too many attempts. Try again in %d seconds.' => 'बहुत अधिक प्रयास हुए। %d सेकंड बाद फिर प्रयास करें।',
        'Setup is temporarily locked. Try again in %d seconds.' => 'सेटअप कुछ समय के लिए लॉक है। %d सेकंड बाद फिर प्रयास करें।',
        'Work' => 'कार्यस्थल',
        'Other' => 'अन्य',
        'Browse products' => 'उत्पाद देखें',
        'Add' => 'जोड़ें',
        'Two-factor settings are unavailable until migration 018 is applied.' => 'माइग्रेशन 018 लागू होने तक दो-चरणीय सेटिंग उपलब्ध नहीं हैं।',
        'Two-factor sign-in is already enabled for this account.' => 'इस खाते के लिए दो-चरणीय साइन-इन पहले से चालू है।',
        'Setup is temporarily locked. Wait before trying again.' => 'सेटअप कुछ समय के लिए लॉक है। फिर प्रयास करने से पहले प्रतीक्षा करें।',
        'Too many incorrect codes. Setup is locked for 15 minutes.' => 'बहुत से गलत कोड दर्ज हुए। सेटअप 15 मिनट के लिए लॉक है।',
        'That authenticator code is invalid. Check the time on your device and try again.' => 'ऑथेंटिकेटर कोड मान्य नहीं है। अपने डिवाइस का समय जाँचकर फिर प्रयास करें।',
        'Two-factor sign-in was enabled in another request.' => 'किसी अन्य अनुरोध में दो-चरणीय साइन-इन चालू किया गया।',
        'Two-factor sign-in is enabled for this account.' => 'इस खाते के लिए दो-चरणीय साइन-इन चालू है।',
        'Two-factor sign-in is already disabled for this account.' => 'इस खाते के लिए दो-चरणीय साइन-इन पहले से बंद है।',
        'Too many incorrect codes. Try again after the 15-minute lockout.' => 'बहुत से गलत कोड दर्ज हुए। 15 मिनट का लॉक खत्म होने के बाद फिर प्रयास करें।',
        'Two-factor setup is missing. Refresh this page and try again.' => 'दो-चरणीय सेटअप उपलब्ध नहीं है। यह पेज रीफ़्रेश करके फिर प्रयास करें।',
        'That code is invalid or has already been used.' => 'यह कोड मान्य नहीं है या पहले ही इस्तेमाल हो चुका है।',
        'Two-factor sign-in is disabled. Your usual sign-in method is unchanged.' => 'दो-चरणीय साइन-इन बंद है। आपका सामान्य साइन-इन तरीका नहीं बदला।',
        'Two-factor setup requires the server encryption key to be configured. Contact an administrator.' => 'दो-चरणीय सेटअप के लिए सर्वर एन्क्रिप्शन कुंजी सेट होना ज़रूरी है। एडमिन से संपर्क करें।',
        'Could not load or update two-factor settings. Please try again.' => 'दो-चरणीय सेटिंग लोड या अपडेट नहीं हुई। कृपया फिर प्रयास करें।',
        'Your account could not be found.' => 'आपका खाता नहीं मिला।',
        'Choose a valid saved address.' => 'मान्य सेव किया गया पता चुनें।',
        'Saved address was not found.' => 'सेव किया गया पता नहीं मिला।',
        'My orders' => 'मेरे ऑर्डर',
        'Track your orders' => 'अपने ऑर्डर ट्रैक करें',
        'No orders yet' => 'अभी कोई ऑर्डर नहीं',
        'Your placed orders will appear here.' => 'आपके दिए गए ऑर्डर यहाँ दिखाई देंगे।',
        'ORDER ID' => 'ऑर्डर आईडी',
        'ORDER DATE' => 'ऑर्डर की तारीख',
        'TOTAL' => 'कुल',
        'Print invoice' => 'इनवॉइस प्रिंट करें',
        'Continue sandbox payment' => 'सैंडबॉक्स भुगतान जारी रखें',
        'Order details' => 'ऑर्डर का विवरण',
        'Items' => 'सामान',
        'Delivery address' => 'डिलीवरी का पता',
        'Preferred time:' => 'पसंदीदा समय:',
        'Not specified' => 'निर्दिष्ट नहीं',
        'Gift message:' => 'उपहार संदेश:',
        'Preferred delivery date:' => 'पसंदीदा डिलीवरी तारीख:',
        'Payment / transaction' => 'भुगतान / लेन-देन',
        'Coupon' => 'कूपन',
        'Method:' => 'तरीका:',
        'Amount:' => 'राशि:',
        'Status:' => 'स्थिति:',
        'Order time:' => 'ऑर्डर का समय:',
        'Transaction reference:' => 'लेन-देन संदर्भ:',
        'Not available (COD order)' => 'उपलब्ध नहीं (कैश ऑन डिलीवरी ऑर्डर)',
        'Cashfree transaction' => 'Cashfree लेन-देन',
        'Shipment tracking' => 'शिपमेंट ट्रैकिंग',
        'AWB / Tracking ID:' => 'AWB / ट्रैकिंग आईडी:',
        'The seller has not added a courier AWB yet.' => 'विक्रेता ने अभी कूरियर AWB नहीं जोड़ा है।',
        'Tracking:' => 'ट्रैकिंग:',
        'Live courier scans' => 'कूरियर की लाइव स्कैन जानकारी',
        'Live courier scans will appear here after Shiprocket sends an update for this AWB.' => 'Shiprocket से इस AWB का अपडेट आने के बाद कूरियर की लाइव स्कैन जानकारी यहाँ दिखेगी।',
        'Return request:' => 'वापसी अनुरोध:',
        'Return reason' => 'वापसी का कारण',
        'Request return / refund review' => 'वापसी / रिफंड की समीक्षा का अनुरोध करें',
        'Order history pages' => 'ऑर्डर इतिहास के पेज',
        'Cancel this order? Available stock will be restored.' => 'क्या यह ऑर्डर रद्द करें? उपलब्ध स्टॉक वापस जोड़ दिया जाएगा।',
        'Cancel order' => 'ऑर्डर रद्द करें',
        'Order again' => 'फिर से ऑर्डर करें',
        'Delivered' => 'डिलीवर किया गया',
        'Confirmed' => 'पुष्टि हुई',
        'Dispatched' => 'भेज दिया गया',
        'Shipped' => 'शिप किया गया',
        'Out For Delivery' => 'डिलीवरी के लिए निकला',
        'Order Placed' => 'ऑर्डर दिया गया',
        'In Progress' => 'प्रगति में',
        'Awaiting Payment' => 'भुगतान की प्रतीक्षा में',
        'Cancelled' => 'रद्द किया गया',
        'Paid' => 'भुगतान हुआ',
        'Pending' => 'लंबित',
        'Approved' => 'स्वीकृत',
        'Rejected' => 'अस्वीकृत',
        'Failed' => 'विफल',
        'Success' => 'सफल',
        'Refunded' => 'रिफंड किया गया',
        'Returned' => 'वापस किया गया',
        'Refund Pending' => 'रिफंड लंबित',
        'Choose a valid order.' => 'मान्य ऑर्डर चुनें।',
        'Order was not found in your account.' => 'यह ऑर्डर आपके खाते में नहीं मिला।',
        'This order has no items to reorder.' => 'इस ऑर्डर में फिर से ऑर्डर करने के लिए कोई सामान नहीं है।',
        'Some products are no longer available; nothing was added to the cart.' => 'कुछ उत्पाद अब उपलब्ध नहीं हैं; कार्ट में कुछ नहीं जोड़ा गया।',
        'Current stock or the cart quantity limit is too low; nothing was added to the cart.' => 'मौजूदा स्टॉक या कार्ट की मात्रा सीमा पर्याप्त नहीं है; कार्ट में कुछ नहीं जोड़ा गया।',
        'This order could not be reordered. Please try again.' => 'यह ऑर्डर फिर से नहीं दिया जा सका। कृपया फिर प्रयास करें।',
        'This order can no longer be cancelled online.' => 'यह ऑर्डर अब ऑनलाइन रद्द नहीं किया जा सकता।',
        'Shipment data is unavailable; contact support to cancel this order.' => 'शिपमेंट की जानकारी उपलब्ध नहीं है; ऑर्डर रद्द करने के लिए सहायता टीम से संपर्क करें।',
        'Product stock could not be restored for the cancelled order.' => 'रद्द किए गए ऑर्डर का उत्पाद स्टॉक वापस नहीं जोड़ा जा सका।',
        'Order status changed while cancellation was being processed.' => 'रद्द करने के दौरान ऑर्डर की स्थिति बदल गई।',
        'Shipment status changed while cancellation was being processed.' => 'रद्द करने के दौरान शिपमेंट की स्थिति बदल गई।',
        'Your order has been cancelled.' => 'आपका ऑर्डर रद्द कर दिया गया है।',
        'Your order has been cancelled, but the email update could not be sent. Please check order history.' => 'आपका ऑर्डर रद्द कर दिया गया है, लेकिन ईमेल अपडेट नहीं भेजा जा सका। ऑर्डर इतिहास देखें।',
        'The order could not be cancelled. Please try again.' => 'ऑर्डर रद्द नहीं हो सका। कृपया फिर प्रयास करें।',
        'Select a delivered shipment and provide a return reason under 1000 characters.' => 'डिलीवर किया गया शिपमेंट चुनें और 1000 अक्षरों से कम में वापसी का कारण दें।',
        'Shipment was not found.' => 'शिपमेंट नहीं मिला।',
        'This shipment is not available in your account.' => 'यह शिपमेंट आपके खाते में उपलब्ध नहीं है।',
        'Returns can only be requested for delivered shipments.' => 'वापसी का अनुरोध केवल डिलीवर किए गए शिपमेंट के लिए किया जा सकता है।',
        'A return request is already being reviewed for this shipment.' => 'इस शिपमेंट के लिए वापसी अनुरोध की पहले से समीक्षा हो रही है।',
        'Your return request was sent for review. Any refund must be processed separately.' => 'आपका वापसी अनुरोध समीक्षा के लिए भेज दिया गया है। कोई भी रिफंड अलग से प्रोसेस होगा।',
        'The return request could not be submitted. Please try again.' => 'वापसी अनुरोध भेजा नहीं जा सका। कृपया फिर प्रयास करें।',
        'Gift messages and preferred dates are unavailable until migration 021 is applied.' => 'माइग्रेशन 021 लागू होने तक उपहार संदेश और पसंदीदा तारीखें उपलब्ध नहीं हैं।',
        'Gift messages and preferred dates are temporarily unavailable.' => 'उपहार संदेश और पसंदीदा तारीखें अभी उपलब्ध नहीं हैं।',
        'Payment transaction details are temporarily unavailable.' => 'भुगतान लेन-देन का विवरण अभी उपलब्ध नहीं है।',
        'Live courier updates are temporarily unavailable.' => 'कूरियर के लाइव अपडेट अभी उपलब्ध नहीं हैं।',
        'Your orders are temporarily unavailable. Please try again later.' => 'आपके ऑर्डर अभी उपलब्ध नहीं हैं। कृपया बाद में फिर प्रयास करें।',
        'Start shopping' => 'खरीदारी शुरू करें',
        'Before requesting a return or refund, read the' => 'वापसी या रिफंड का अनुरोध करने से पहले पढ़ें',
        'of' => 'में से',
        'Customer Login' => 'ग्राहक लॉगिन',
        'Seller Login' => 'विक्रेता लॉगिन',
        'Admin Login' => 'एडमिन लॉगिन',
        'Welcome back' => 'फिर से स्वागत है',
        'Email or mobile number' => 'ईमेल या मोबाइल नंबर',
        'Password' => 'पासवर्ड',
        'Forgot password?' => 'पासवर्ड भूल गए?',
        'Login with one-time code' => 'एक-बार के कोड से लॉगिन करें',
        'Seller login' => 'विक्रेता लॉगिन',
        'Admin login' => 'एडमिन लॉगिन',
        'Customer login' => 'ग्राहक लॉगिन',
        'Verify account with a one-time code' => 'एक-बार के कोड से खाते की पुष्टि करें',
        'Your password has been updated. Sign in with your new password.' => 'आपका पासवर्ड अपडेट हो गया है। नए पासवर्ड से लॉगिन करें।',
        'Too many login attempts. Please try again in %d minutes.' => 'बहुत बार लॉगिन की कोशिश हुई। %d मिनट बाद फिर प्रयास करें।',
        'Too many login attempts. Please try again later.' => 'बहुत बार लॉगिन की कोशिश हुई। कृपया बाद में फिर प्रयास करें।',
        'Email/mobile and password are required.' => 'ईमेल/मोबाइल और पासवर्ड आवश्यक हैं।',
        'Too many failed attempts. Please try again in %d minutes.' => 'बहुत बार गलत कोशिश हुई। %d मिनट बाद फिर प्रयास करें।',
        'This account uses a different sign-in page.' => 'इस खाते के लिए अलग लॉगिन पेज का उपयोग करें।',
        'Verify your new account with a one-time code before signing in with a password.' => 'पासवर्ड से लॉगिन करने से पहले एक-बार के कोड से नए खाते की पुष्टि करें।',
        'Too many failed attempts. Please try again in 15 minutes.' => 'बहुत बार गलत कोशिश हुई। 15 मिनट बाद फिर प्रयास करें।',
        'Invalid login details. Attempts remaining: %d' => 'लॉगिन जानकारी गलत है। बाकी कोशिशें: %d',
        'Login is temporarily unavailable. Please try again later.' => 'लॉगिन अभी उपलब्ध नहीं है। कृपया बाद में फिर प्रयास करें।',
        'Two-factor sign-in is optional. If you enable it in Account → Security, an authenticator code will be requested after your usual sign-in.' => 'दो-चरणीय साइन-इन वैकल्पिक है। खाता → सुरक्षा में इसे चालू करने पर सामान्य लॉगिन के बाद ऑथेंटिकेटर कोड माँगा जाएगा।',
        'Use your email or mobile number and password, or choose one-time-code sign-in.' => 'ईमेल या मोबाइल नंबर और पासवर्ड से लॉगिन करें, या एक-बार के कोड से लॉगिन चुनें।',
        'New here?' => 'यहाँ नए हैं?',
        'Create account' => 'खाता बनाएँ',
        'Join Alien Enterprise' => 'Alien Enterprise से जुड़ें',
        'Create account and verify' => 'खाता बनाएँ और पुष्टि करें',
        'Already a customer?' => 'क्या पहले से ग्राहक हैं?',
        'A one-time code is required to verify each new account. Delivery:' => 'हर नए खाते की पुष्टि के लिए एक-बार का कोड आवश्यक है। कोड भेजने का माध्यम:',
        'Mobile / SMS' => 'मोबाइल / SMS',
        'Unavailable' => 'उपलब्ध नहीं',
        '. After verification, you can sign in with either your password or a one-time code.' => '। पुष्टि के बाद, पासवर्ड या एक-बार के कोड से लॉगिन कर सकते हैं।',
        'Human check:' => 'मानव सत्यापन:',
        'The account database is unavailable.' => 'खाता डेटाबेस उपलब्ध नहीं है।',
        'Signup verification is unavailable. Please contact support.' => 'साइनअप की पुष्टि उपलब्ध नहीं है। सहायता टीम से संपर्क करें।',
        'Signup verification is temporarily unavailable. Please try again later.' => 'साइनअप की पुष्टि अभी उपलब्ध नहीं है। कृपया बाद में फिर प्रयास करें।',
        'Too many incorrect human-check answers. Try again in 15 minutes.' => 'मानव सत्यापन के बहुत से गलत उत्तर दिए गए। 15 मिनट बाद फिर प्रयास करें।',
        'Answer the human-check question correctly before creating an account.' => 'खाता बनाने से पहले मानव सत्यापन प्रश्न का सही उत्तर दें।',
        'Enter your name, mobile number, and a password between 8 and 72 characters.' => 'अपना नाम, मोबाइल नंबर और 8 से 72 अक्षरों का पासवर्ड दर्ज करें।',
        'Enter your name, email address, and a password between 8 and 72 characters.' => 'अपना नाम, ईमेल पता और 8 से 72 अक्षरों का पासवर्ड दर्ज करें।',
        'Enter a valid 10-digit mobile number.' => 'मान्य 10 अंकों का मोबाइल नंबर दर्ज करें।',
        'Your account was created, but too many codes were requested. Please wait before requesting another code.' => 'आपका खाता बन गया है, लेकिन बहुत से कोड माँगे गए। दूसरा कोड माँगने से पहले प्रतीक्षा करें।',
        'Your account was created, but we could not confirm code delivery. Request a new code or try again later.' => 'आपका खाता बन गया है, लेकिन कोड भेजे जाने की पुष्टि नहीं हुई। नया कोड माँगें या बाद में फिर प्रयास करें।',
        'Email or mobile is already registered. Please log in instead.' => 'यह ईमेल या मोबाइल पहले से पंजीकृत है। कृपया लॉगिन करें।',
        'Your account was created but verification could not start. Use one-time-code login to verify it.' => 'आपका खाता बन गया है, लेकिन पुष्टि शुरू नहीं हो सकी। पुष्टि के लिए एक-बार के कोड से लॉगिन करें।',
        'We could not create your account. Please try again later.' => 'आपका खाता नहीं बनाया जा सका। कृपया बाद में फिर प्रयास करें।',
        'Your account was created. Enter the verification code sent to your mobile.' => 'आपका खाता बन गया है। मोबाइल पर भेजा गया पुष्टि कोड दर्ज करें।',
        'Your account was created. Enter the verification code sent to your email.' => 'आपका खाता बन गया है। ईमेल पर भेजा गया पुष्टि कोड दर्ज करें।',
        'Secure sign-in' => 'सुरक्षित लॉगिन',
        'Login with OTP' => 'OTP से लॉगिन',
        'One-time codes are delivered using the method selected by the administrator. No password is required for this sign-in.' => 'एक-बार के कोड एडमिन द्वारा चुने गए माध्यम से भेजे जाते हैं। इस लॉगिन के लिए पासवर्ड आवश्यक नहीं है।',
        'Two-factor sign-in is optional. If enabled in Account → Security, an authenticator code will be requested after the one-time code.' => 'दो-चरणीय साइन-इन वैकल्पिक है। खाता → सुरक्षा में इसे चालू करने पर एक-बार के कोड के बाद ऑथेंटिकेटर कोड माँगा जाएगा।',
        'OTP signing is not configured. Contact support.' => 'OTP साइनिंग सेट नहीं है। सहायता टीम से संपर्क करें।',
        'OTP provider settings are unavailable. Contact an administrator.' => 'OTP प्रदाता की सेटिंग उपलब्ध नहीं है। एडमिन से संपर्क करें।',
        'The same code is sent to the email address and mobile number registered on your account.' => 'एक ही कोड आपके खाते में दर्ज ईमेल पते और मोबाइल नंबर पर भेजा जाता है।',
        'SMS OTP is unavailable until Textlocal API, sender, DLT template, and encryption settings are configured.' => 'Textlocal API, प्रेषक, DLT टेम्पलेट और एन्क्रिप्शन सेटिंग कॉन्फ़िगर होने तक SMS OTP उपलब्ध नहीं है।',
        'Email OTP is unavailable until the secure SMTP mailbox, sender, and encryption settings are complete.' => 'सुरक्षित SMTP मेलबॉक्स, प्रेषक और एन्क्रिप्शन सेटिंग पूरी होने तक ईमेल OTP उपलब्ध नहीं है।',
        'If the account matches this sign-in page, a one-time code has been sent. It expires in 5 minutes. If no code arrives, use password login or contact support.' => 'यदि खाता इस लॉगिन पेज से मेल खाता है, तो एक-बार का कोड भेज दिया गया है। यह 5 मिनट में समाप्त होगा। कोड न मिले तो पासवर्ड से लॉगिन करें या सहायता टीम से संपर्क करें।',
        'Too many code requests. Please wait 15 minutes before trying again.' => 'बहुत बार कोड माँगा गया। फिर प्रयास करने से पहले 15 मिनट प्रतीक्षा करें।',
        'The configured OTP delivery method is invalid.' => 'कॉन्फ़िगर किया गया OTP भेजने का माध्यम मान्य नहीं है।',
        'Enter a valid email address or Indian mobile number (10 digits; optional +91).' => 'मान्य ईमेल पता या भारत का 10 अंकों का मोबाइल नंबर दर्ज करें (+91 वैकल्पिक)।',
        'That OTP delivery method is not configured yet. Please contact support.' => 'OTP भेजने का यह माध्यम अभी कॉन्फ़िगर नहीं है। सहायता टीम से संपर्क करें।',
        'The required signup verification channel is unavailable. Please contact support.' => 'साइनअप के लिए आवश्यक पुष्टि माध्यम उपलब्ध नहीं है। सहायता टीम से संपर्क करें।',
        'OTP login is temporarily unavailable. Please try again later.' => 'OTP लॉगिन अभी उपलब्ध नहीं है। कृपया बाद में फिर प्रयास करें।',
        'Enter the 6-digit code from your email or SMS.' => 'ईमेल या SMS से मिला 6 अंकों का कोड दर्ज करें।',
        'This code is invalid or expired. Request a new one.' => 'यह कोड मान्य नहीं है या समाप्त हो गया है। नया कोड माँगें।',
        'OTP verification is temporarily unavailable. Please try again.' => 'OTP पुष्टि अभी उपलब्ध नहीं है। कृपया फिर प्रयास करें।',
        'Email and Mobile' => 'ईमेल और मोबाइल',
        'Delivery:' => 'भेजने का माध्यम:',
        'Send one-time code' => 'एक-बार का कोड भेजें',
        '6-digit code' => '6 अंकों का कोड',
        'Verify and login' => 'पुष्टि करके लॉगिन करें',
        'Back to password login' => 'पासवर्ड लॉगिन पर वापस जाएँ',
        'Seller registration' => 'विक्रेता पंजीकरण',
        'Open your grocery store' => 'अपनी किराना दुकान शुरू करें',
        'Shop and owner details' => 'दुकान और मालिक का विवरण',
        'Step 1: sign in or create a customer account. After sign-in, you will return here to submit your seller application.' => 'चरण 1: लॉगिन करें या ग्राहक खाता बनाएँ। लॉगिन के बाद विक्रेता आवेदन जमा करने के लिए आप यहाँ लौटेंगे।',
        'An Admin or Staff account cannot also be used as a seller account. Create a separate account with a different email address to apply.' => 'एडमिन या स्टाफ खाते का उपयोग विक्रेता खाते के रूप में नहीं किया जा सकता। आवेदन के लिए अलग ईमेल पते से नया खाता बनाएँ।',
        'Create separate seller account' => 'अलग विक्रेता खाता बनाएँ',
        'application status:' => 'आवेदन की स्थिति:',
        'Your application is awaiting administrator approval. Product listings are available after approval.' => 'आपका आवेदन एडमिन की मंज़ूरी की प्रतीक्षा में है। मंज़ूरी के बाद उत्पाद सूचीबद्ध कर सकेंगे।',
        'View application status' => 'आवेदन की स्थिति देखें',
        'Your store is approved. Open your seller dashboard to add products and manage orders.' => 'आपकी दुकान स्वीकृत है। उत्पाद जोड़ने और ऑर्डर संभालने के लिए विक्रेता डैशबोर्ड खोलें।',
        'Open seller dashboard' => 'विक्रेता डैशबोर्ड खोलें',
        'Please contact support about this application before submitting another one.' => 'दूसरा आवेदन भेजने से पहले इस आवेदन के बारे में सहायता टीम से संपर्क करें।',
        'Complete every required field, including GSTIN. Applications are reviewed before product listing is enabled.' => 'GSTIN सहित सभी आवश्यक फ़ील्ड भरें। उत्पाद सूचीबद्ध करने से पहले आवेदनों की समीक्षा होती है।',
        'Shop name' => 'दुकान का नाम',
        'Owner name' => 'मालिक का नाम',
        'GSTIN' => 'GSTIN',
        'Enter a valid 15-character GSTIN' => 'मान्य 15 अक्षरों का GSTIN दर्ज करें',
        'PAN (optional)' => 'PAN (वैकल्पिक)',
        'Store address' => 'दुकान का पता',
        'Submit seller application' => 'विक्रेता आवेदन जमा करें',
        'Sell across India' => 'पूरे भारत में बेचें',
        'Own vendor dashboard' => 'अपना विक्रेता डैशबोर्ड',
        'Manage stock and prices' => 'स्टॉक और कीमतें संभालें',
        'Receive customer orders' => 'ग्राहक ऑर्डर प्राप्त करें',
        'Flexible payment settlement' => 'लचीला भुगतान निपटान',
        'Please sign in or create an account before submitting a seller application.' => 'विक्रेता आवेदन जमा करने से पहले लॉगिन करें या खाता बनाएँ।',
        'Enter a shop name, owner name, valid email, 10-digit mobile number, store address, and GSTIN.' => 'दुकान का नाम, मालिक का नाम, मान्य ईमेल, 10 अंकों का मोबाइल नंबर, दुकान का पता और GSTIN दर्ज करें।',
        'Enter a valid PAN or leave the field blank.' => 'मान्य PAN दर्ज करें या फ़ील्ड खाली छोड़ें।',
        'Enter a valid 15-character GSTIN.' => 'मान्य 15 अक्षरों का GSTIN दर्ज करें।',
        'A seller application already exists for this account.' => 'इस खाते के लिए विक्रेता आवेदन पहले से मौजूद है।',
        'This account type cannot submit a seller application.' => 'इस प्रकार के खाते से विक्रेता आवेदन जमा नहीं किया जा सकता।',
        'Seller application received. It will be reviewed before activation.' => 'विक्रेता आवेदन मिल गया है। सक्रिय करने से पहले इसकी समीक्षा होगी।',
        'We could not submit your application. Please try again.' => 'आपका आवेदन जमा नहीं हो सका। कृपया फिर प्रयास करें।',
        'Overview' => 'अवलोकन',
        'Analytics' => 'विश्लेषण',
        'Store profile' => 'दुकान की प्रोफ़ाइल',
        'Coupons' => 'कूपन',
        'Returns' => 'वापसी',
        'Earnings' => 'कमाई',
        'Payouts' => 'भुगतान',
        'Seller Center navigation' => 'विक्रेता केंद्र नेविगेशन',
        'Seller Center' => 'विक्रेता केंद्र',
        'Edit personal profile' => 'व्यक्तिगत प्रोफ़ाइल बदलें',
        'View storefront' => 'दुकान देखें',
        'Active products' => 'सक्रिय उत्पाद',
        'Approved listings' => 'स्वीकृत लिस्टिंग',
        'Pending review' => 'समीक्षा लंबित',
        'Awaiting moderation' => 'जाँच की प्रतीक्षा में',
        'Low stock' => 'कम स्टॉक',
        'Five units or fewer' => 'पाँच या उससे कम इकाइयाँ',
        'Open orders' => 'खुले ऑर्डर',
        'Across your products' => 'आपके सभी उत्पादों में',
        'Sales analytics · last 30 days' => 'बिक्री विश्लेषण · पिछले 30 दिन',
        'Includes all shipment statuses' => 'सभी शिपमेंट स्थितियाँ शामिल हैं',
        'Units ordered' => 'ऑर्डर की गई इकाइयाँ',
        'Across your orders' => 'आपके सभी ऑर्डर में',
        'Paid delivered sales' => 'भुगतान किए गए डिलीवर ऑर्डर की बिक्री',
        'Seller item subtotal; estimate before adjustments' => 'विक्रेता के सामान का उप-कुल; समायोजन से पहले का अनुमान',
        'Daily activity' => 'दैनिक गतिविधि',
        'Date' => 'तारीख',
        'No orders were recorded in this period.' => 'इस अवधि में कोई ऑर्डर दर्ज नहीं हुआ।',
        'Shipment status' => 'शिपमेंट की स्थिति',
        'Shipments' => 'शिपमेंट',
        'No shipments were recorded in this period.' => 'इस अवधि में कोई शिपमेंट दर्ज नहीं हुआ।',
        'Only orders assigned to your store are included. Sales figures use paid, delivered shipments and may not reflect later adjustments or manual refunds.' => 'केवल आपकी दुकान को दिए गए ऑर्डर शामिल हैं। बिक्री के आँकड़े भुगतान और डिलीवरी वाले शिपमेंट पर आधारित हैं; बाद के समायोजन या मैन्युअल रिफंड शामिल न भी हों।',
        'Gross sales' => 'कुल बिक्री',
        'Paid, delivered orders' => 'भुगतान किए गए, डिलीवर ऑर्डर',
        'Estimated commission' => 'अनुमानित कमीशन',
        'Current rate:' => 'मौजूदा दर:',
        'Estimated net payout' => 'अनुमानित शुद्ध भुगतान',
        'Before any other adjustments' => 'अन्य समायोजन से पहले',
        'Store mobile' => 'दुकान का मोबाइल',
        'Save store profile' => 'दुकान की प्रोफ़ाइल सेव करें',
        'Store status:' => 'दुकान की स्थिति:',
        'Open for orders' => 'ऑर्डर के लिए खुली',
        'Closed to new orders' => 'नए ऑर्डर के लिए बंद',
        'Close store' => 'दुकान बंद करें',
        'Open store' => 'दुकान खोलें',
        'Bank details for payouts' => 'भुगतान के लिए बैंक विवरण',
        'Bank account details are encrypted before storage. Only you and authorized administrators can view them.' => 'बैंक खाते का विवरण सेव करने से पहले एन्क्रिप्ट किया जाता है। इसे केवल आप और अधिकृत एडमिन देख सकते हैं।',
        'Bank details are unavailable until the encryption key is configured correctly.' => 'एन्क्रिप्शन कुंजी सही ढंग से सेट होने तक बैंक विवरण उपलब्ध नहीं हैं।',
        'Account holder name' => 'खाताधारक का नाम',
        'Bank name' => 'बैंक का नाम',
        'Account number' => 'खाता नंबर',
        'IFSC code' => 'IFSC कोड',
        'Account type' => 'खाते का प्रकार',
        'Savings' => 'बचत खाता',
        'Current' => 'चालू खाता',
        'Save bank details' => 'बैंक विवरण सेव करें',
        'Seller dashboard data is temporarily unavailable.' => 'विक्रेता डैशबोर्ड का डेटा अभी उपलब्ध नहीं है।',
        'Bank details cannot be loaded because the encryption key is missing or invalid.' => 'एन्क्रिप्शन कुंजी उपलब्ध या मान्य न होने के कारण बैंक विवरण लोड नहीं हो सके।',
        'Sales analytics are temporarily unavailable.' => 'बिक्री विश्लेषण अभी उपलब्ध नहीं है।',
        'Replenishment suggestions are temporarily unavailable.' => 'स्टॉक भरने के सुझाव अभी उपलब्ध नहीं हैं।',
        'Slow-stock review suggestions are temporarily unavailable.' => 'धीमी बिक्री वाले स्टॉक की समीक्षा के सुझाव अभी उपलब्ध नहीं हैं।',
        'Assortment ranking is temporarily unavailable.' => 'उत्पाद बिक्री रैंकिंग अभी उपलब्ध नहीं है।',
        'Product temperature logs are temporarily unavailable.' => 'उत्पाद तापमान लॉग अभी उपलब्ध नहीं हैं।',
        'The temperature reading could not be saved. Please try again.' => 'तापमान रीडिंग सेव नहीं हो सकी। फिर से कोशिश करें।',
        'Temperature reading saved.' => 'तापमान रीडिंग सेव की गई।',
        'Add product' => 'उत्पाद जोड़ें',
        'Apply to sell' => 'बेचने के लिए आवेदन करें',
        'to' => 'से',
        'Status' => 'स्थिति',
        'Store description' => 'दुकान का विवरण',
        'Your products' => 'आपके उत्पाद',
        'New products are reviewed by an administrator before they appear in the marketplace.' => 'मार्केटप्लेस में दिखने से पहले एडमिन नए उत्पादों की समीक्षा करता है।',
        'Low-stock replenishment suggestions' => 'कम स्टॉक के लिए भरपाई सुझाव',
        '14-day coverage estimate' => '14 दिनों के स्टॉक का अनुमान',
        'Suggestions use paid, delivered sales from the last 30 days. Review them before adjusting stock; no inventory is changed automatically.' => 'सुझाव पिछले 30 दिनों की भुगतान और डिलीवरी वाली बिक्री पर आधारित हैं। स्टॉक बदलने से पहले इनकी समीक्षा करें; स्टॉक अपने-आप नहीं बदलेगा।',
        'Product' => 'उत्पाद',
        'Current stock' => 'मौजूदा स्टॉक',
        'Units sold · 30 days' => 'बिकी इकाइयाँ · 30 दिन',
        'Suggested restock' => 'सुझाई गई भरपाई',
        'No approved products currently meet the low-stock threshold.' => 'अभी कोई स्वीकृत उत्पाद कम-स्टॉक सीमा में नहीं है।',
        'Slow-stock review' => 'धीमी बिक्री वाले स्टॉक की समीक्षा',
        'Below 15 units/week · 30-day estimate' => '15 इकाई/सप्ताह से कम · 30-दिन का अनुमान',
        'Shows approved products older than 30 days with stock and fewer than 15 paid, delivered units per week on average over the last 30 days. Review manually; nothing is removed automatically.' => 'यहाँ 30 दिन से पुराने, स्टॉक वाले स्वीकृत उत्पाद दिखते हैं जिनकी पिछले 30 दिनों में भुगतान और डिलीवरी वाली औसत बिक्री 15 इकाई प्रति सप्ताह से कम रही। मैन्युअल समीक्षा करें; कोई लिस्टिंग अपने-आप नहीं हटेगी।',
        'Average units / week' => 'औसत इकाई / सप्ताह',
        'Remaining stock' => 'बाकी स्टॉक',
        'Price' => 'कीमत',
        'Decision' => 'निर्णय',
        'Review listing and stock' => 'लिस्टिंग और स्टॉक की समीक्षा करें',
        'No approved, stocked products fall below the advisory 15-units/week threshold.' => 'कोई स्टॉक वाला स्वीकृत उत्पाद सलाहकारी 15-इकाई/सप्ताह सीमा से नीचे नहीं है।',
        'SKU assortment ranking' => 'SKU बिक्री रैंकिंग',
        'Last 90 days' => 'पिछले 90 दिन',
        'Top-selling approved products by paid, delivered units in the last 90 days. This ranking does not change stock or listings.' => 'यह पिछले 90 दिनों में भुगतान और डिलीवरी हुई इकाइयों के आधार पर सबसे अधिक बिके स्वीकृत उत्पाद दिखाता है। इससे स्टॉक या लिस्टिंग नहीं बदलती।',
        'Rank' => 'रैंक',
        'Units sold · 90 days' => 'बिकी इकाइयाँ · 90 दिन',
        'Paid delivered sales · 90 days' => 'भुगतान और डिलीवरी वाली बिक्री · 90 दिन',
        'No approved product has paid, delivered sales in the last 90 days.' => 'पिछले 90 दिनों में किसी स्वीकृत उत्पाद की भुगतान और डिलीवरी वाली बिक्री नहीं हुई।',
        'Manual cold-item temperature log' => 'ठंडे उत्पादों का मैन्युअल तापमान लॉग',
        'Record a product temperature in Celsius for observation. The app does not infer food-safety pass or fail from a reading.' => 'निगरानी के लिए उत्पाद का तापमान सेल्सियस में दर्ज करें। ऐप रीडिंग से खाद्य-सुरक्षा पास या फेल तय नहीं करता।',
        'Temperature (°C)' => 'तापमान (°C)',
        'Note (optional)' => 'नोट (वैकल्पिक)',
        'Save temperature reading' => 'तापमान रीडिंग सेव करें',
        'Add a product before recording a temperature reading.' => 'तापमान रीडिंग दर्ज करने से पहले उत्पाद जोड़ें।',
        'Recorded at' => 'दर्ज समय',
        'Note' => 'नोट',
        'No temperature readings have been recorded.' => 'अभी कोई तापमान रीडिंग दर्ज नहीं है।',
        'Excel import mode' => 'Excel आयात मोड',
        'Add new products for Admin review' => 'Admin समीक्षा के लिए नए उत्पाद जोड़ें',
        'Update stock for existing approved SKUs' => 'मौजूदा स्वीकृत SKU का स्टॉक अपडेट करें',
        'Imports the first worksheet using SKU, Category, Product_Title, Pack_Size_Weight, MRP_INR, Selling_Price_INR, Stock_Qty, and Keep_In_Store (YES/NO). Rows marked NO are skipped. Add mode submits new products and never overwrites existing SKUs. Inventory mode changes stock only for matching approved seller SKUs, records a count history, and rejects the whole upload if any SKU is missing or unapproved.' => 'पहली worksheet में SKU, Category, Product_Title, Pack_Size_Weight, MRP_INR, Selling_Price_INR, Stock_Qty और Keep_In_Store (YES/NO) कॉलम इस्तेमाल होते हैं। NO वाली पंक्तियाँ छोड़ दी जाती हैं। नए उत्पाद मोड में मौजूदा SKU नहीं बदलते। स्टॉक अपडेट मोड केवल मिलते हुए स्वीकृत seller SKU का स्टॉक बदलता है, गिनती का इतिहास रखता है और कोई SKU न मिलने या स्वीकृत न होने पर पूरा अपलोड रद्द करता है।',
        'Excel inventory update completed: %d product(s) updated; %d row(s) marked NO were skipped.' => 'Excel स्टॉक अपडेट पूरा: %d उत्पाद अपडेट हुए; NO वाली %d पंक्तियाँ छोड़ी गईं।',
        'Choose whether to add products or update existing inventory.' => 'चुनें कि नए उत्पाद जोड़ने हैं या मौजूदा स्टॉक अपडेट करना है।',
        'Run selected Excel import' => 'चुना गया Excel आयात चलाएँ',
        'Import product from a URL' => 'URL से उत्पाद आयात करें',
        'Fetches public page metadata only. Blocked sites and redirects are not bypassed. Review the details, add missing price/stock information, and confirm you have permission to use the details and image.' => 'यह केवल सार्वजनिक पेज की जानकारी लाता है। अवरुद्ध साइट या रीडायरेक्ट को बायपास नहीं किया जाता। विवरण जाँचें, छूटी हुई कीमत/स्टॉक भरें और पुष्टि करें कि आपको जानकारी व तस्वीर इस्तेमाल करने की अनुमति है।',
        'Public HTTPS product page URL' => 'सार्वजनिक HTTPS उत्पाद पेज URL',
        'Fetch product details' => 'उत्पाद विवरण लाएँ',
        'Detected currency' => 'मिली मुद्रा',
        '. Enter verified INR selling price and MRP manually.' => '। सत्यापित INR बिक्री कीमत और MRP हाथ से दर्ज करें।',
        'Product source URL (HTTPS)' => 'उत्पाद स्रोत URL (HTTPS)',
        'Product title' => 'उत्पाद का नाम',
        'Brand' => 'ब्रांड',
        'Unit' => 'इकाई',
        'SKU (optional)' => 'SKU (वैकल्पिक)',
        'Barcode (optional)' => 'बारकोड (वैकल्पिक)',
        '6–14 digits' => '6–14 अंक',
        'Pack size / unit' => 'पैक आकार / इकाई',
        'e.g. 1 kg, 500 ml' => 'जैसे 1 किलो, 500 मिली',
        'Selling price (₹)' => 'बिक्री कीमत (₹)',
        'MRP (₹)' => 'MRP (₹)',
        'MRP (₹, optional)' => 'MRP (₹, वैकल्पिक)',
        'Stock' => 'स्टॉक',
        'HSN code (optional)' => 'HSN कोड (वैकल्पिक)',
        'e.g. 1001' => 'जैसे 1001',
        'Manufacturing date' => 'निर्माण की तारीख',
        'Expiry date' => 'समाप्ति की तारीख',
        'Batch number' => 'बैच नंबर',
        'Country of origin' => 'मूल देश',
        'Nutrition facts' => 'पोषण तथ्य',
        'Suggested category fields (optional)' => 'श्रेणी के सुझाए गए फ़ील्ड (वैकल्पिक)',
        'These are optional listing hints and do not determine regulatory compliance.' => 'ये वैकल्पिक उत्पाद-सूची सुझाव हैं और नियामकीय अनुपालन तय नहीं करते।',
        'Manage category attribute templates' => 'श्रेणी के फ़ील्ड टेम्पलेट प्रबंधित करें',
        'Choose which optional product fields are suggested for each category. These suggestions do not make fields legally required.' => 'हर श्रेणी के लिए सुझाए जाने वाले वैकल्पिक उत्पाद फ़ील्ड चुनें। ये सुझाव किसी फ़ील्ड को कानूनी रूप से अनिवार्य नहीं बनाते।',
        'Apply migration 041 before editing category templates.' => 'श्रेणी टेम्पलेट संपादित करने से पहले माइग्रेशन 041 लागू करें।',
        'The product category template schema is incomplete. Review database migrations.' => 'उत्पाद श्रेणी टेम्पलेट का डेटाबेस ढाँचा अधूरा है। माइग्रेशन की जाँच करें।',
        'Choose a valid product category.' => 'उत्पाद की मान्य श्रेणी चुनें।',
        'Choose valid optional category fields.' => 'श्रेणी के मान्य वैकल्पिक फ़ील्ड चुनें।',
        'Optional suggested fields' => 'सुझाए गए वैकल्पिक फ़ील्ड',
        'Save category template' => 'श्रेणी टेम्पलेट सेव करें',
        'Optional category field suggestions saved.' => 'श्रेणी के वैकल्पिक फ़ील्ड सुझाव सेव हो गए।',
        'Category templates could not be loaded. Review the database migration state.' => 'श्रेणी टेम्पलेट लोड नहीं हो सके। डेटाबेस माइग्रेशन स्थिति जाँचें।',
        'Category field suggestions are unavailable because their configuration could not be loaded.' => 'कॉन्फ़िगरेशन लोड न होने के कारण श्रेणी फ़ील्ड सुझाव उपलब्ध नहीं हैं।',
        'Allergen information' => 'एलर्जेन जानकारी',
        'Additional image URLs (one HTTPS URL per line, max 8)' => 'अतिरिक्त तस्वीरों के URL (हर पंक्ति में एक HTTPS URL, अधिकतम 8)',
        'Primary image URL' => 'मुख्य तस्वीर का URL',
        'Product description' => 'उत्पाद का विवरण',
        'Image preview' => 'तस्वीर का पूर्वावलोकन',
        'Product image preview' => 'उत्पाद तस्वीर का पूर्वावलोकन',
        'I confirm I may use these product details and image in my store.' => 'मैं पुष्टि करता/करती हूँ कि अपनी दुकान में यह उत्पाद जानकारी और तस्वीर इस्तेमाल कर सकता/सकती हूँ।',
        'The product will remain pending until Admin review.' => 'एडमिन की समीक्षा तक उत्पाद लंबित रहेगा।',
        'Submit imported product for review' => 'आयात किया गया उत्पाद समीक्षा के लिए भेजें',
        'Import products from Excel (.xlsx, max 5 MB)' => 'Excel से उत्पाद आयात करें (.xlsx, अधिकतम 5 MB)',
        'Imports the first worksheet using SKU, Category, Product_Title, Pack_Size_Weight, MRP_INR, Selling_Price_INR, Stock_Qty, and Keep_In_Store (YES/NO). Rows marked NO are skipped; existing SKUs are not overwritten. New products stay pending until Admin review.' => 'पहली वर्कशीट से SKU, Category, Product_Title, Pack_Size_Weight, MRP_INR, Selling_Price_INR, Stock_Qty और Keep_In_Store (YES/NO) आयात होते हैं। NO वाली पंक्तियाँ छोड़ दी जाती हैं; मौजूदा SKU नहीं बदले जाते। नए उत्पाद एडमिन समीक्षा तक लंबित रहेंगे।',
        'Import Excel and submit products for review' => 'Excel आयात करके उत्पाद समीक्षा के लिए भेजें',
        'Choose a master catalog item (optional)' => 'मास्टर कैटलॉग का उत्पाद चुनें (वैकल्पिक)',
        'Custom product — enter details' => 'अपना उत्पाद — विवरण भरें',
        'Product name' => 'उत्पाद का नाम',
        'Selling price' => 'बिक्री कीमत',
        'MRP (optional)' => 'MRP (वैकल्पिक)',
        'Pack size' => 'पैक आकार',
        'Variant group key (optional)' => 'वेरिएंट समूह कुंजी (वैकल्पिक)',
        'e.g. basmati-rice' => 'जैसे basmati-rice',
        "This listing's variant label" => 'इस लिस्टिंग का वेरिएंट लेबल',
        'e.g. 1 kg pack' => 'जैसे 1 किलो का पैक',
        'Use the same group key on sibling pack listings and a different label for each. Each pack keeps its own price, stock and approval.' => 'संबंधित पैक लिस्टिंग में एक ही समूह कुंजी और हर पैक के लिए अलग लेबल रखें। हर पैक की कीमत, स्टॉक और मंज़ूरी अलग होगी।',
        'Barcode' => 'बारकोड',
        'HSN code' => 'HSN कोड',
        'Image URL (optional)' => 'तस्वीर का URL (वैकल्पिक)',
        'Or upload JPEG, PNG, or WebP (max 5 MB)' => 'या JPEG, PNG अथवा WebP अपलोड करें (अधिकतम 5 MB)',
        'Submit for review' => 'समीक्षा के लिए भेजें',
        'Pack' => 'पैक',
        'Barcode / Batch' => 'बारकोड / बैच',
        'Shelf life' => 'शेल्फ लाइफ़',
        'Expiry-first stock review' => 'समाप्ति तारीख के क्रम में स्टॉक समीक्षा',
        'In-stock products are ordered by their earliest recorded expiry date. This is a review aid; multi-batch allocation is not enabled.' => 'स्टॉक वाले उत्पाद उनकी सबसे नज़दीकी दर्ज समाप्ति तारीख के क्रम में हैं। यह समीक्षा हेतु है; कई बैचों से स्वचालित आवंटन सक्षम नहीं है।',
        'No in-stock products have an expiry date recorded.' => 'किसी स्टॉक वाले उत्पाद की समाप्ति तारीख दर्ज नहीं है।',
        'Action' => 'कार्रवाई',
        'Last count:' => 'पिछली गिनती:',
        'Batch:' => 'बैच:',
        'Master catalog item' => 'मास्टर कैटलॉग उत्पाद',
        'Custom product' => 'अपना उत्पाद',
        'Edit name' => 'नाम बदलें',
        'Edit category' => 'श्रेणी बदलें',
        'Edit description' => 'विवरण बदलें',
        'Edit barcode' => 'बारकोड बदलें',
        'Edit HSN code' => 'HSN कोड बदलें',
        'Edit manufacturing date' => 'निर्माण तारीख बदलें',
        'Edit expiry date' => 'समाप्ति तारीख बदलें',
        'Edit batch number' => 'बैच नंबर बदलें',
        'Edit country of origin' => 'मूल देश बदलें',
        'Variant label' => 'वेरिएंट लेबल',
        'Edit additional image URLs' => 'अतिरिक्त तस्वीरों के URL बदलें',
        'Edit image URL or stored image path' => 'तस्वीर का URL या सेव किया गया पथ बदलें',
        'Remove this product photo completely' => 'इस उत्पाद की तस्वीर पूरी तरह हटाएँ',
        'Or upload a replacement (JPEG, PNG, or WebP, max 5 MB)' => 'या दूसरी तस्वीर अपलोड करें (JPEG, PNG अथवा WebP, अधिकतम 5 MB)',
        'Upload replacement image' => 'दूसरी तस्वीर अपलोड करें',
        'Edit selling price' => 'बिक्री कीमत बदलें',
        'Edit MRP' => 'MRP बदलें',
        'Edit stock' => 'स्टॉक बदलें',
        'Edit pack size' => 'पैक आकार बदलें',
        'Save' => 'सेव करें',
        'Remove this product from your listings?' => 'क्या यह उत्पाद आपकी लिस्टिंग से हटाएँ?',
        'Record physical count' => 'भौतिक स्टॉक गिनती दर्ज करें',
        'Counted stock' => 'गिना गया स्टॉक',
        'Reason / note' => 'कारण / टिप्पणी',
        'Save count' => 'गिनती सेव करें',
        'Additional image URLs' => 'अतिरिक्त तस्वीरों के URL',
        'Deleted' => 'हटाया गया',
        'Orders for your products' => 'आपके उत्पादों के ऑर्डर',
        'Download an order summary for up to 366 days. Customer contact and address details are not included.' => 'अधिकतम 366 दिनों का ऑर्डर सारांश डाउनलोड करें। इसमें ग्राहक का संपर्क और पता शामिल नहीं है।',
        'Customer delivery requests' => 'ग्राहक की डिलीवरी संबंधी पसंद',
        'Gift message' => 'उपहार संदेश',
        'Preferred delivery date' => 'पसंदीदा डिलीवरी तारीख',
        'From' => 'से',
        'To' => 'तक',
        'Download sales CSV' => 'बिक्री CSV डाउनलोड करें',
        'No orders yet.' => 'अभी कोई ऑर्डर नहीं।',
        'Your subtotal' => 'आपका उप-कुल',
        'Packing slip' => 'पैकिंग पर्ची',
        'Dispatch target: within 24 hours' => 'भेजने का लक्ष्य: 24 घंटे के भीतर',
        'Compare courier rates (quote only)' => 'कूरियर दरों की तुलना करें (केवल अनुमान)',
        'This read-only quote does not book a courier or charge your Shiprocket wallet. Enter the packed shipment weight.' => 'यह केवल पढ़ने वाला अनुमान कूरियर बुक नहीं करता और Shiprocket वॉलेट से शुल्क नहीं लेता। पैक किए गए पार्सल का वजन दर्ज करें।',
        'Package weight (kg)' => 'पार्सल का वजन (किलो)',
        'Get no-charge courier quote' => 'बिना शुल्क कूरियर अनुमान लें',
        'Courier' => 'कूरियर',
        'Estimated rate' => 'अनुमानित दर',
        'Estimated delivery' => 'अनुमानित डिलीवरी',
        'Rate unavailable' => 'दर उपलब्ध नहीं',
        'No couriers are available for this shipment.' => 'इस शिपमेंट के लिए कोई कूरियर उपलब्ध नहीं है।',
        'GST' => 'GST',
        'Enter valid six-digit pickup and delivery PIN codes.' => 'पिकअप और डिलीवरी के मान्य छह अंकों के PIN कोड दर्ज करें।',
        'Package weight must be between 0.01 and 1000 kg.' => 'पार्सल का वजन 0.01 से 1000 किलो के बीच होना चाहिए।',
        'Choose a valid shipment and package weight.' => 'मान्य शिपमेंट और पार्सल का वजन चुनें।',
        'Courier quotes are only available for your unshipped orders.' => 'कूरियर अनुमान केवल आपके बिना भेजे गए ऑर्डर के लिए उपलब्ध हैं।',
        'Shiprocket quote service is not configured.' => 'Shiprocket अनुमान सेवा कॉन्फ़िगर नहीं है।',
        'Shiprocket courier quotes are temporarily unavailable.' => 'Shiprocket कूरियर अनुमान अभी उपलब्ध नहीं हैं।',
        'Shiprocket returned an invalid courier quote response.' => 'Shiprocket से अमान्य कूरियर अनुमान प्रतिक्रिया मिली।',
        'Shiprocket returned an invalid quote response.' => 'Shiprocket से अमान्य अनुमान प्रतिक्रिया मिली।',
        'Shiprocket authentication did not return a valid token.' => 'Shiprocket प्रमाणीकरण से मान्य टोकन नहीं मिला।',
        'Dispatch overdue · 24-hour target' => 'भेजने में देरी · 24 घंटे का लक्ष्य',
        'Update shipment' => 'शिपमेंट अपडेट करें',
        'Next status' => 'अगली स्थिति',
        'Shiprocket AWB / Tracking ID' => 'Shiprocket AWB / ट्रैकिंग आईडी',
        'Enter exact AWB for live scans' => 'लाइव स्कैन के लिए सटीक AWB दर्ज करें',
        'Tracking note' => 'ट्रैकिंग टिप्पणी',
        'Save status' => 'स्थिति सेव करें',
        'Return / refund requests' => 'वापसी / रिफंड अनुरोध',
        'Approved returns require a separate manual refund through the payment provider.' => 'स्वीकृत वापसी के लिए भुगतान प्रदाता से अलग मैन्युअल रिफंड करना होगा।',
        'No return requests for your store.' => 'आपकी दुकान के लिए कोई वापसी अनुरोध नहीं।',
        'Decision note' => 'निर्णय की टिप्पणी',
        'Approve' => 'स्वीकृत करें',
        'Reject' => 'अस्वीकार करें',
        'Payout requests & history' => 'भुगतान अनुरोध और इतिहास',
        'Available estimate:' => 'अनुमानित उपलब्ध राशि:',
        'Pending and approved requests are reserved.' => 'लंबित और स्वीकृत अनुरोधों की राशि रोककर रखी जाती है।',
        'Request amount' => 'अनुरोधित राशि',
        'Request payout' => 'भुगतान माँगें',
        'Download earnings and payout statement' => 'कमाई और भुगतान विवरण डाउनलोड करें',
        'Includes paid orders delivered in the selected dates, allocated coupon discounts, commission using your current rate, and payout requests made in that period. Historical commission rates are not stored, so past earnings are estimates.' => 'चुनी तारीखों में डिलीवर हुए भुगतान किए गए ऑर्डर, बाँटी गई कूपन छूट, मौजूदा दर से कमीशन और अवधि के भुगतान अनुरोध शामिल हैं। पुराने कमीशन दर सेव नहीं हैं, इसलिए पिछली कमाई अनुमानित है।',
        'Download settlement CSV' => 'निपटान CSV डाउनलोड करें',
        'No payout requests yet.' => 'अभी कोई भुगतान अनुरोध नहीं।',
        'Amount' => 'राशि',
        'Provider reference' => 'प्रदाता संदर्भ',
        'Note' => 'टिप्पणी',
        'Store profile updated.' => 'दुकान की प्रोफ़ाइल अपडेट हुई।',
        'Product details fetched. Review every field, enter stock and price details, and confirm image rights before submitting.' => 'उत्पाद विवरण लाए गए। हर फ़ील्ड जाँचें, स्टॉक और कीमत भरें, और भेजने से पहले तस्वीर इस्तेमाल करने के अधिकार की पुष्टि करें।',
        'Imported product submitted for Admin review.' => 'आयात किया गया उत्पाद एडमिन समीक्षा के लिए भेजा गया।',
        'Return approved for manual refund review.' => 'वापसी स्वीकृत हुई; मैन्युअल रिफंड समीक्षा बाकी है।',
        'Return request rejected.' => 'वापसी अनुरोध अस्वीकार हुआ।',
        'Payout request submitted for admin review.' => 'भुगतान अनुरोध एडमिन समीक्षा के लिए भेजा गया।',
        'Shipment tracking updated.' => 'शिपमेंट ट्रैकिंग अपडेट हुई।',
        'Your store is now open.' => 'आपकी दुकान अब खुली है।',
        'Your store is now closed to new orders.' => 'आपकी दुकान अब नए ऑर्डर के लिए बंद है।',
        'Bank details saved securely for settlement.' => 'निपटान के लिए बैंक विवरण सुरक्षित रूप से सेव हुए।',
        'Product submitted for review.' => 'उत्पाद समीक्षा के लिए भेजा गया।',
        'Product removed from your listings.' => 'उत्पाद आपकी लिस्टिंग से हटा दिया गया।',
        'Product details updated.' => 'उत्पाद विवरण अपडेट हुआ।',
        'The product could not be updated. Please try again.' => 'उत्पाद अपडेट नहीं हो सका। कृपया फिर प्रयास करें।',
        'The coupon could not be saved. Please try again.' => 'कूपन सेव नहीं हो सका। कृपया फिर प्रयास करें।',
        'Excel import completed: %d new product(s) sent for Admin review, %d existing product(s) matched, and %d row(s) marked NO were skipped.' => 'Excel आयात पूरा हुआ: %d नए उत्पाद एडमिन समीक्षा के लिए भेजे गए, %d मौजूदा उत्पाद मिले और NO वाली %d पंक्तियाँ छोड़ दी गईं।',
        'Physical count saved for %s: %d → %d.' => '%s की भौतिक गिनती सेव हुई: %d → %d।',
        'Coupon created.' => 'कूपन बनाया गया।',
        'Coupon updated.' => 'कूपन अपडेट हुआ।',
        'Coupon activated.' => 'कूपन सक्रिय हुआ।',
        'Coupon deactivated.' => 'कूपन निष्क्रिय हुआ।',
        'Choose a valid return request.' => 'मान्य वापसी अनुरोध चुनें।',
        'Enter a payout request of at least ₹1.' => 'कम से कम ₹1 का भुगतान अनुरोध दर्ज करें।',
        'Your approved store could not be verified.' => 'आपकी स्वीकृत दुकान की पुष्टि नहीं हो सकी।',
        'The requested amount exceeds your current available payout balance.' => 'अनुरोधित राशि आपकी अभी उपलब्ध भुगतान राशि से अधिक है।',
        'Enter a valid shipment and tracking details.' => 'मान्य शिपमेंट और ट्रैकिंग विवरण दर्ज करें।',
        'Shipment does not belong to your store.' => 'यह शिपमेंट आपकी दुकान का नहीं है।',
        'The order for this shipment could not be found.' => 'इस शिपमेंट का ऑर्डर नहीं मिला।',
        'This shipment transition is not allowed or does not belong to your store.' => 'यह शिपमेंट स्थिति बदलना मान्य नहीं है या शिपमेंट आपकी दुकान का नहीं है।',
        'Product was not found or is no longer available.' => 'उत्पाद नहीं मिला या अब उपलब्ध नहीं है।',
        'Choose whether your store is open or closed.' => 'चुनें कि आपकी दुकान खुली है या बंद।',
        'Enter the account holder, bank, valid account number, IFSC, and account type.' => 'खाताधारक, बैंक, मान्य खाता नंबर, IFSC और खाते का प्रकार दर्ज करें।',
        'Bank detail encryption is not configured. Please contact support.' => 'बैंक विवरण एन्क्रिप्शन सेट नहीं है। कृपया सहायता टीम से संपर्क करें।',
        'Enter a shop name, valid 10-digit phone, full address, city, state, and 6-digit PIN code.' => 'दुकान का नाम, मान्य 10 अंकों का फोन, पूरा पता, शहर, राज्य और 6 अंकों का PIN कोड दर्ज करें।',
        'Choose a valid master catalog item.' => 'मास्टर कैटलॉग का मान्य उत्पाद चुनें।',
        'Seller application under review' => 'विक्रेता आवेदन की समीक्षा हो रही है',
        'Seller application needs attention' => 'विक्रेता आवेदन पर ध्यान देना आवश्यक है',
        'Seller access is suspended' => 'विक्रेता की पहुँच निलंबित है',
        'Seller application not found' => 'विक्रेता आवेदन नहीं मिला',
        'Your application is being reviewed. You can add products after an administrator approves your store.' => 'आपके आवेदन की समीक्षा हो रही है। एडमिन द्वारा दुकान स्वीकृत करने के बाद उत्पाद जोड़ सकते हैं।',
        'Please contact marketplace support about your application.' => 'अपने आवेदन के बारे में मार्केटप्लेस सहायता टीम से संपर्क करें।',
        'Please contact marketplace support for help restoring access.' => 'पहुँच बहाल कराने में मदद के लिए मार्केटप्लेस सहायता टीम से संपर्क करें।',
        'Submit a seller application before opening the seller dashboard.' => 'विक्रेता डैशबोर्ड खोलने से पहले विक्रेता आवेदन जमा करें।',
        'Discount type' => 'छूट का प्रकार',
        'Percent' => 'प्रतिशत',
        'Fixed amount' => 'निश्चित राशि',
        'Discount value' => 'छूट की राशि',
        'Minimum eligible order (₹)' => 'न्यूनतम पात्र ऑर्डर (₹)',
        'Maximum discount (₹, optional)' => 'अधिकतम छूट (₹, वैकल्पिक)',
        'Starts on (optional)' => 'शुरू होने की तारीख (वैकल्पिक)',
        'Expires on (optional)' => 'समाप्ति की तारीख (वैकल्पिक)',
        'Total uses (optional)' => 'कुल उपयोग (वैकल्पिक)',
        'Create coupon' => 'कूपन बनाएँ',
        'No coupons have been created.' => 'अभी कोई कूपन नहीं बनाया गया।',
        'Platform-wide' => 'पूरे प्लेटफ़ॉर्म के लिए',
        'Active' => 'सक्रिय',
        'Inactive' => 'निष्क्रिय',
        'used' => 'उपयोग',
        'Save changes' => 'बदलाव सेव करें',
        'Deactivate this coupon? Existing order records will remain unchanged.' => 'क्या यह कूपन निष्क्रिय करें? मौजूदा ऑर्डर रिकॉर्ड नहीं बदलेंगे।',
        'Deactivate coupon' => 'कूपन निष्क्रिय करें',
        'Activate coupon' => 'कूपन सक्रिय करें',
        'Nutrition facts (optional)' => 'पोषण जानकारी (वैकल्पिक)',
        'Copy values from the package label; these seller-provided details are not independently verified.' => 'पैकेज के लेबल से मान कॉपी करें; विक्रेता द्वारा दी गई जानकारी की स्वतंत्र पुष्टि नहीं की जाती।',
        'Values are for' => 'जानकारी की मात्रा',
        'Not provided' => 'नहीं दी गई',
        'Serving size (required for per-serving values)' => 'सर्विंग का आकार (प्रति सर्विंग मानों के लिए आवश्यक)',
        'e.g. 30 g' => 'जैसे 30 ग्राम',
        'Energy (kcal)' => 'ऊर्जा (किलो कैलोरी)',
        'Protein (g)' => 'प्रोटीन (ग्राम)',
        'Carbohydrate (g)' => 'कार्बोहाइड्रेट (ग्राम)',
        'Total sugars (g)' => 'कुल शर्करा (ग्राम)',
        'Total fat (g)' => 'कुल वसा (ग्राम)',
        'Saturated fat (g)' => 'संतृप्त वसा (ग्राम)',
        'Sodium (mg)' => 'सोडियम (मिलीग्राम)',
        'Ingredients and storage (optional)' => 'सामग्री और भंडारण (वैकल्पिक)',
        'Use the current package label. These seller-provided details are not independently verified.' => 'वर्तमान पैकेज लेबल का उपयोग करें। विक्रेता द्वारा दी गई जानकारी की स्वतंत्र पुष्टि नहीं की जाती।',
        'Ingredients' => 'सामग्री',
        'Allergen information (contains / may contain)' => 'एलर्जेन जानकारी (इसमें है / हो सकता है)',
        'Storage instructions' => 'भंडारण निर्देश',
        'Admin Panel navigation' => 'एडमिन पैनल नेविगेशन',
        'Admin Panel' => 'एडमिन पैनल',
        'Seller applications' => 'विक्रेता आवेदन',
        'Seller bank accounts' => 'विक्रेता बैंक खाते',
        'All products' => 'सभी उत्पाद',
        'Product moderation' => 'उत्पाद समीक्षा',
        'Master grocery catalog' => 'मुख्य किराना कैटलॉग',
        'Payment transactions' => 'भुगतान लेन-देन',
        'Customers' => 'ग्राहक',
        'Returns/refunds' => 'वापसी / रिफंड',
        'Seller payouts' => 'विक्रेता भुगतान',
        'Seller commissions' => 'विक्रेता कमीशन',
        'Reviews' => 'समीक्षाएँ',
        'Homepage banners' => 'होमपेज बैनर',
        'Staff Management' => 'स्टाफ प्रबंधन',
        'OTP settings' => 'OTP सेटिंग',
        'Audit logs' => 'ऑडिट लॉग',
        'Database migrations' => 'डेटाबेस माइग्रेशन',
        'Dashboard' => 'डैशबोर्ड',
        'Catalog' => 'कैटलॉग',
        'Sellers' => 'विक्रेता',
        'Orders & Support' => 'ऑर्डर और सहायता',
        'Customers & Marketing' => 'ग्राहक और मार्केटिंग',
        'Staff & Settings' => 'स्टाफ और सेटिंग',
        'Support inbox' => 'सहायता इनबॉक्स',
        'Page content' => 'पेज सामग्री',
        'Link Watchdog' => 'लिंक वॉचडॉग',
        'Export orders CSV' => 'ऑर्डर CSV निर्यात करें',
        'Marketplace control' => 'मार्केटप्लेस नियंत्रण',
        'Edit profile' => 'प्रोफ़ाइल बदलें',
        'Active sellers' => 'सक्रिय विक्रेता',
        '%d pending' => '%d लंबित',
        'Active listings' => 'सक्रिय लिस्टिंग',
        'Approved products' => 'स्वीकृत उत्पाद',
        'All recorded orders' => 'सभी दर्ज ऑर्डर',
        'Customer accounts' => 'ग्राहक खाते',
        'Paid GMV' => 'भुगतान किया गया GMV',
        'Orders marked paid' => 'भुगतान चिह्नित ऑर्डर',
        'Customer support' => 'ग्राहक सहायता',
        'Open support inbox' => 'सहायता इनबॉक्स खोलें',
        'Review and reply to customer and seller support tickets.' => 'ग्राहक और विक्रेता सहायता टिकट देखें और उनका जवाब दें।',
        'Run Watchdog Now' => 'वॉचडॉग अभी चलाएँ',
        'Test error capture' => 'त्रुटि कैप्चर जाँचें',
        'Show all' => 'सभी दिखाएँ',
        'Scan registered pages and internal links; review scheduled audits and errors.' => 'पंजीकृत पेज और आंतरिक लिंक स्कैन करें; निर्धारित ऑडिट और त्रुटियाँ देखें।',
        '%s product(s)' => '%s उत्पाद',
        'All store products' => 'सभी दुकानों के उत्पाद',
        'View and edit seller listings across all statuses. New products are created under the selected approved store; Ali Enterprises is preselected when available. Master catalog entries remain managed from the separate Master grocery catalog tab.' => 'सभी स्थितियों में विक्रेता लिस्टिंग देखें और बदलें। नए उत्पाद चुनी हुई स्वीकृत दुकान में बनते हैं; उपलब्ध होने पर Ali Enterprises पहले से चुनी जाती है। मास्टर कैटलॉग उत्पाद अलग मास्टर किराना कैटलॉग टैब से संभाले जाते हैं।',
        'Add product to a store' => 'दुकान में उत्पाद जोड़ें',
        'No approved store is available for new products.' => 'नए उत्पादों के लिए कोई स्वीकृत दुकान उपलब्ध नहीं है।',
        'Master catalog item (optional)' => 'मास्टर कैटलॉग उत्पाद (वैकल्पिक)',
        'Store' => 'दुकान',
        'SKU' => 'SKU',
        'Approved (publish)' => 'स्वीकृत (प्रकाशित करें)',
        'Image URL or stored image path' => 'तस्वीर का URL या सेव किया गया पथ',
        'Create product' => 'उत्पाद बनाएँ',
        'Filter by status' => 'स्थिति के अनुसार फ़िल्टर करें',
        'All statuses' => 'सभी स्थितियाँ',
        'Removed' => 'हटाया गया',
        'No products match this status.' => 'इस स्थिति से मेल खाते उत्पाद नहीं हैं।',
        'Store unavailable' => 'दुकान उपलब्ध नहीं',
        'Description' => 'विवरण',
        'Save product' => 'उत्पाद सेव करें',
        'Product pages' => 'उत्पाद पेज',
        'Page %d of %d' => 'पेज %d / %d',
        'Additional image URLs (one per line, max 8)' => 'अतिरिक्त तस्वीरों के URL (हर पंक्ति में एक, अधिकतम 8)',
        'Open seller application form' => 'विक्रेता आवेदन फ़ॉर्म खोलें',
        'No seller applications.' => 'कोई विक्रेता आवेदन नहीं है।',
        'Reject this seller application?' => 'क्या यह विक्रेता आवेदन अस्वीकार करें?',
        'Reopen review' => 'समीक्षा फिर खोलें',
        'Suspend this seller and hide their products?' => 'क्या इस विक्रेता को निलंबित करके उनके उत्पाद छिपाएँ?',
        'Suspend' => 'निलंबित करें',
        "Block this seller's account?" => 'क्या इस विक्रेता का खाता ब्लॉक करें?',
        'Block' => 'ब्लॉक करें',
        'Reactivate this seller for review?' => 'क्या समीक्षा के लिए इस विक्रेता को फिर सक्रिय करें?',
        'Reactivate' => 'फिर सक्रिय करें',
        'Approve all for %s' => '%s के सभी उत्पाद स्वीकृत करें',
        'Approve and publish all %d pending products from %s?' => 'क्या %2$s के सभी %1$d लंबित उत्पाद स्वीकृत और प्रकाशित करें?',
        'I reviewed all %d pending product(s) from %s.' => 'मैंने %2$s के सभी %1$d लंबित उत्पादों की समीक्षा की है।',
        'Image:' => 'तस्वीर:',
        'MRP' => 'MRP',
        'No products pending review.' => 'समीक्षा के लिए कोई उत्पाद लंबित नहीं है।',
        'Permanently remove this product from the seller dashboard?' => 'क्या इस उत्पाद को विक्रेता डैशबोर्ड से हमेशा के लिए हटाएँ?',
        'Reject this product and return it to the seller?' => 'क्या इस उत्पाद को अस्वीकार करके विक्रेता को वापस भेजें?',
        'Review description, image, and product details' => 'विवरण, तस्वीर और उत्पाद जानकारी की समीक्षा करें',
        'not set' => 'सेट नहीं है',
        'generic storefront fallback' => 'सामान्य दुकान की डिफ़ॉल्ट तस्वीर',
        'Account holder:' => 'खाताधारक:',
        'Account number:' => 'खाता नंबर:',
        'Bank details cannot be decrypted. Verify the configured encryption key.' => 'बैंक विवरण डिक्रिप्ट नहीं हो सके। कॉन्फ़िगर की गई एन्क्रिप्शन कुंजी जाँचें।',
        'IFSC:' => 'IFSC:',
        'No sellers have added bank details.' => 'किसी विक्रेता ने बैंक विवरण नहीं जोड़े हैं।',
        'Updated' => 'अपडेट किया गया',
        'Approval records a manual refund decision; it does not send money.' => 'स्वीकृति मैन्युअल रिफंड निर्णय दर्ज करती है; इससे पैसे नहीं भेजे जाते।',
        'Commission' => 'कमीशन',
        'Customer' => 'ग्राहक',
        'Mark paid' => 'भुगतान किया चिह्नित करें',
        'No payout requests.' => 'कोई भुगतान अनुरोध नहीं है।',
        'No return requests yet.' => 'अभी कोई वापसी अनुरोध नहीं है।',
        'No sellers are registered.' => 'कोई विक्रेता पंजीकृत नहीं है।',
        'Provider transaction reference' => 'प्रदाता लेन-देन संदर्भ',
        'Reason' => 'कारण',
        'Requested' => 'अनुरोधित',
        'Seller payout requests' => 'विक्रेता भुगतान अनुरोध',
        'Transfer funds through the configured payout provider before marking a request paid.' => 'अनुरोध को भुगतान किया चिह्नित करने से पहले कॉन्फ़िगर किए गए भुगतान प्रदाता से राशि भेजें।',
        'Block this customer account?' => 'क्या इस ग्राहक का खाता ब्लॉक करें?',
        'By' => 'द्वारा',
        'Customer management' => 'ग्राहक प्रबंधन',
        'No customer accounts.' => 'कोई ग्राहक खाता नहीं है।',
        'No reviews awaiting moderation.' => 'समीक्षा के लिए कोई समीक्षा लंबित नहीं है।',
        'Product review moderation' => 'उत्पाद समीक्षा प्रबंधन',
        'Exact Shiprocket AWB' => 'सटीक Shiprocket AWB',
        'Next shipment status' => 'शिपमेंट की अगली स्थिति',
        'No orders have been placed.' => 'अभी कोई ऑर्डर नहीं दिया गया है।',
        'Order management' => 'ऑर्डर प्रबंधन',
        'Ref:' => 'संदर्भ:',
        'Shipment' => 'शिपमेंट',
        'Shiprocket AWB / tracking ID' => 'Shiprocket AWB / ट्रैकिंग आईडी',
        'Transaction' => 'लेन-देन',
        'Add banner' => 'बैनर जोड़ें',
        'Banner pages' => 'बैनर पेज',
        'Delete' => 'हटाएँ',
        'Delete this homepage banner?' => 'क्या यह होमपेज बैनर हटाएँ?',
        'Display order' => 'प्रदर्शन क्रम',
        'Display order (lower appears first)' => 'प्रदर्शन क्रम (कम संख्या पहले)',
        'Edit / reorder' => 'बदलें / क्रम बदलें',
        'Image URL' => 'तस्वीर का URL',
        'Image URL (HTTP or HTTPS)' => 'तस्वीर का URL (HTTP या HTTPS)',
        'Link URL' => 'लिंक URL',
        'Link URL (optional)' => 'लिंक URL (वैकल्पिक)',
        'Save / reorder' => 'सेव करें / क्रम बदलें',
        'There is no banner-count limit. Save a new display order to reposition a banner; only active, date-valid banners appear in the storefront slider.' => 'बैनर की संख्या पर कोई सीमा नहीं है। बैनर की जगह बदलने के लिए नया प्रदर्शन क्रम सेव करें; स्टोरफ्रंट स्लाइडर में केवल सक्रिय और तारीख के अनुसार मान्य बैनर दिखते हैं।',
        'total' => 'कुल',
        'Admin' => 'एडमिन',
        'Create staff account' => 'स्टाफ खाता बनाएँ',
        'Developer' => 'डेवलपर',
        'Email / login ID' => 'ईमेल / लॉगिन आईडी',
        'Financer' => 'वित्त प्रबंधक',
        'Initial password (12–72 characters)' => 'आरंभिक पासवर्ड (12–72 अक्षर)',
        'Manage Admin, Manager, Salesman, Developer, and Financer access.' => 'एडमिन, मैनेजर, सेल्समैन, डेवलपर और वित्त प्रबंधक की पहुँच संभालें।',
        'Manager' => 'मैनेजर',
        'Role' => 'भूमिका',
        'Salesman' => 'सेल्समैन',
        'Save role' => 'भूमिका सेव करें',
        'Staff role' => 'स्टाफ भूमिका',
        'Suspend this account and revoke its sessions?' => 'क्या यह खाता निलंबित करके इसकी सभी लॉगिन सत्र रद्द करें?',
        'Both Email and Mobile' => 'ईमेल और मोबाइल दोनों',
        'DLT entity ID' => 'DLT एंटिटी आईडी',
        'DLT template ID' => 'DLT टेम्पलेट आईडी',
        'Email OTP:' => 'ईमेल OTP:',
        'IMAP encryption' => 'IMAP एन्क्रिप्शन',
        'IMAP host (optional)' => 'IMAP होस्ट (वैकल्पिक)',
        'IMAP port' => 'IMAP पोर्ट',
        'Leave blank to keep saved secret' => 'सेव किया गया सीक्रेट बनाए रखने के लिए खाली छोड़ें',
        'OTP delivery' => 'OTP भेजने का माध्यम',
        'OTP delivery and provider settings' => 'OTP डिलीवरी और प्रदाता सेटिंग',
        'SMS API key' => 'SMS API कुंजी',
        'SMS OTP:' => 'SMS OTP:',
        'SMS endpoint (Textlocal HTTPS endpoint)' => 'SMS एंडपॉइंट (Textlocal HTTPS एंडपॉइंट)',
        'SMS provider' => 'SMS प्रदाता',
        'SMS sender ID' => 'SMS प्रेषक आईडी',
        'SMTP encryption' => 'SMTP एन्क्रिप्शन',
        'SMTP host' => 'SMTP होस्ट',
        'SMTP login email' => 'SMTP लॉगिन ईमेल',
        'SMTP password / app password' => 'SMTP पासवर्ड / ऐप पासवर्ड',
        'SMTP port' => 'SMTP पोर्ट',
        'SMTP sender email' => 'SMTP प्रेषक ईमेल',
        'Save OTP settings' => 'OTP सेटिंग सेव करें',
        'Saved passwords and API keys are encrypted at rest and never shown again. Leave secret fields blank to keep existing values. IMAP settings are optional and are not used to send OTP.' => 'सेव किए गए पासवर्ड और API कुंजियाँ एन्क्रिप्ट होकर रहती हैं और दोबारा नहीं दिखाई जातीं। मौजूदा मान बनाए रखने के लिए सीक्रेट फ़ील्ड खाली छोड़ें। IMAP सेटिंग वैकल्पिक हैं और OTP भेजने में उपयोग नहीं होतीं।',
        'All recognized migrations are applied.' => 'सभी पहचान वाली माइग्रेशन लागू हो चुकी हैं।',
        'Applied' => 'लागू',
        'Applied at' => 'लागू करने का समय',
        'Apply every pending database migration now?' => 'क्या सभी लंबित डेटाबेस माइग्रेशन अभी लागू करें?',
        'Apply pending migrations' => 'लंबित माइग्रेशन लागू करें',
        'Apply pending schema changes only after a verified restorable database backup. A failure or incomplete schema stops the batch; repair incomplete schemas manually before applying pending migrations.' => 'सत्यापित और बहाली योग्य डेटाबेस बैकअप के बाद ही लंबित स्कीमा बदलाव लागू करें। विफलता या अधूरी स्कीमा से पूरा बैच रुक जाएगा; माइग्रेशन लागू करने से पहले अधूरी स्कीमा हाथ से सुधारें।',
        'Incomplete — manual review required' => 'अधूरा — मैन्युअल समीक्षा आवश्यक',
        'Migration' => 'माइग्रेशन',
        'One or more migrations have a partial schema. The batch is disabled to avoid treating an incomplete change as successful.' => 'एक या अधिक माइग्रेशन की स्कीमा अधूरी है। अधूरा बदलाव सफल मानने से बचने के लिए बैच बंद है।',
        'Type APPLY to confirm' => 'पुष्टि के लिए APPLY लिखें',
        'applied' => 'लागू',
        'pending' => 'लंबित',
        'require review' => 'समीक्षा आवश्यक',
        'Actions are retained in the database and application logs.' => 'कार्रवाइयाँ डेटाबेस और एप्लिकेशन लॉग में सुरक्षित रहती हैं।',
        'Permanently delete' => 'हमेशा के लिए हटाएँ',
        'Permanently delete seller' => 'विक्रेता हमेशा के लिए हटाएँ',
        'Permanently delete this customer account and personal data? This cannot be undone.' => 'क्या इस ग्राहक खाते और व्यक्तिगत डेटा को हमेशा के लिए हटाएँ? यह वापस नहीं होगा।',
        'Permanently delete this seller account, listings and personal data? This cannot be undone.' => 'क्या इस विक्रेता खाते, लिस्टिंग और व्यक्तिगत डेटा को हमेशा के लिए हटाएँ? यह वापस नहीं होगा।',
        'Customer account permanently deleted and personal data anonymized.' => 'ग्राहक खाता हमेशा के लिए हटाया गया और व्यक्तिगत डेटा अनाम किया गया।',
        'Seller account permanently deleted and listings/personal data removed.' => 'विक्रेता खाता हमेशा के लिए हटाया गया और लिस्टिंग/व्यक्तिगत डेटा हटाया गया।',
        'This permanently removes profile contact details and personal data, blocks account access, revokes sessions, and removes saved addresses, cart, wishlist and seller bank details where applicable. Order, invoice, payment and support records are retained for legal and dispute history.' => 'यह प्रोफ़ाइल संपर्क विवरण और व्यक्तिगत डेटा हमेशा के लिए हटाता है, खाते की पहुँच रोकता है, सत्र रद्द करता है और जहाँ लागू हो सेव किए गए पते, कार्ट, इच्छा-सूची और विक्रेता बैंक विवरण हटाता है। कानूनी और विवाद इतिहास के लिए ऑर्डर, इनवॉइस, भुगतान और सहायता रिकॉर्ड सुरक्षित रहते हैं।',
        'Actor' => 'कर्ता',
        'Context' => 'संदर्भ',
        'Event' => 'घटना',
        'No audit events recorded yet.' => 'अभी कोई ऑडिट घटना दर्ज नहीं हुई है।',
        'Recent audit events' => 'हाल की ऑडिट घटनाएँ',
        'Time' => 'समय',
        'Captured' => 'कैप्चर किया गया',
        'Cashfree order reconciliation' => 'Cashfree ऑर्डर मिलान',
        'Cashfree payment transactions' => 'Cashfree भुगतान लेन-देन',
        'Latest transaction' => 'हाल का लेन-देन',
        'Local-record check: a match requires a paid order and exactly one captured SUCCESS INR transaction for the order total. This does not verify bank settlement.' => 'स्थानीय रिकॉर्ड जाँच: मिलान के लिए ऑर्डर भुगतान किया हुआ हो और ऑर्डर कुल के लिए ठीक एक कैप्चर किया हुआ SUCCESS INR लेन-देन हो। यह बैंक निपटान की पुष्टि नहीं करता।',
        'Matching captures' => 'मेल खाते कैप्चर',
        'Method' => 'माध्यम',
        'No Cashfree orders have been recorded.' => 'कोई Cashfree ऑर्डर दर्ज नहीं हुआ है।',
        'No Cashfree payment transactions have been recorded.' => 'कोई Cashfree भुगतान लेन-देन दर्ज नहीं हुआ है।',
        'Order total' => 'ऑर्डर कुल',
        'Order/payment status' => 'ऑर्डर/भुगतान स्थिति',
        'Payment time' => 'भुगतान का समय',
        'Reconciliation' => 'मिलान',
        'Transactions' => 'लेन-देन',
        'Verified provider transaction records only. Card details are not stored.' => 'केवल सत्यापित प्रदाता लेन-देन रिकॉर्ड। कार्ड विवरण सेव नहीं किए जाते।',
        'All extracted image URLs (one HTTPS URL per line, up to 8)' => 'सभी निकाले गए तस्वीर URL (हर पंक्ति में एक HTTPS URL, अधिकतम 8)',
        'Choose category' => 'श्रेणी चुनें',
        'Discount (%)' => 'छूट (%)',
        'Fetches public page metadata only. Blocked sites are not bypassed; use the editable manual fields. Imported information and images remain an inactive draft until checked and licensed.' => 'केवल सार्वजनिक पेज की जानकारी लाता है। अवरुद्ध साइट को बायपास नहीं किया जाता; संपादन योग्य मैन्युअल फ़ील्ड उपयोग करें। जाँच और लाइसेंस मिलने तक आयातित जानकारी और तस्वीर निष्क्रिय ड्राफ्ट रहती हैं।',
        'Image license / written permission reference' => 'तस्वीर लाइसेंस / लिखित अनुमति संदर्भ',
        'Import product by URL' => 'URL से उत्पाद आयात करें',
        'Long description' => 'विस्तृत विवरण',
        'Only activate entries after verifying pack-specific details and current MRP. Active entries require a product source, matching image source, and license or permission note. Sellers can edit their listing description and selling price.' => 'पैक से जुड़ी जानकारी और मौजूदा MRP जाँचने के बाद ही प्रविष्टि सक्रिय करें। सक्रिय प्रविष्टि में उत्पाद स्रोत, मेल खाता तस्वीर स्रोत और लाइसेंस या अनुमति टिप्पणी आवश्यक है। विक्रेता लिस्टिंग विवरण और बिक्री कीमत बदल सकते हैं।',
        'Price fields were left blank; enter verified INR amounts manually.' => 'कीमत फ़ील्ड खाली छोड़ी गई हैं; सत्यापित INR राशि हाथ से दर्ज करें।',
        'Required before making the catalog item available' => 'कैटलॉग आइटम उपलब्ध करने से पहले आवश्यक',
        'Save inactive catalog draft' => 'निष्क्रिय कैटलॉग ड्राफ्ट सेव करें',
        'Short description' => 'संक्षिप्त विवरण',
        'The item saves as an inactive master-catalog draft, not a seller listing. Confirm factual accuracy, selling rights, and image permission before activation.' => 'यह आइटम विक्रेता लिस्टिंग नहीं, निष्क्रिय मास्टर-कैटलॉग ड्राफ्ट के रूप में सेव होता है। सक्रिय करने से पहले तथ्य, बिक्री अधिकार और तस्वीर अनुमति की पुष्टि करें।',
        'Additional image URLs (one HTTPS URL per line, up to 8)' => 'अतिरिक्त तस्वीरों के URL (हर पंक्ति में एक HTTPS URL, अधिकतम 8)',
        'Brand (optional)' => 'ब्रांड (वैकल्पिक)',
        'For example: CC BY 4.0 with required attribution, or manufacturer permission' => 'उदाहरण: CC BY 4.0 के साथ आवश्यक श्रेय, या निर्माता की अनुमति',
        'HTTPS image URL or approved local image path' => 'HTTPS तस्वीर URL या स्वीकृत स्थानीय तस्वीर पथ',
        'Image source / attribution page (HTTPS)' => 'तस्वीर स्रोत / श्रेय पेज (HTTPS)',
        'Long product description' => 'उत्पाद का विस्तृत विवरण',
        'Make available to sellers' => 'विक्रेताओं के लिए उपलब्ध करें',
        'Official manufacturer or authorized supplier page' => 'निर्माता का आधिकारिक पेज या अधिकृत आपूर्तिकर्ता पेज',
        'Product facts / price source (HTTPS)' => 'उत्पाद तथ्य / कीमत स्रोत (HTTPS)',
        'Product image URL' => 'उत्पाद तस्वीर URL',
        'Short description (optional)' => 'संक्षिप्त विवरण (वैकल्पिक)',
        'Suggested seller price (₹)' => 'सुझाई गई विक्रेता कीमत (₹)',
        'No master catalog entries yet.' => 'अभी कोई मास्टर कैटलॉग प्रविष्टि नहीं है।',
        'Deactivate this master catalog item?' => 'क्या यह मास्टर कैटलॉग आइटम निष्क्रिय करें?',
        'Activate this master catalog item?' => 'क्या यह मास्टर कैटलॉग आइटम सक्रिय करें?',
        'Workbook review preview' => 'वर्कबुक समीक्षा पूर्वावलोकन',
        'Read-only fixture from the supplied workbook. These entries are not imported into the master-catalog table, cannot be selected by sellers, and are not storefront listings. All items are marked' => 'दी गई वर्कबुक का केवल-पठन नमूना। ये प्रविष्टियाँ मास्टर-कैटलॉग तालिका में आयात नहीं होतीं, विक्रेता चुन नहीं सकते और ये स्टोरफ्रंट लिस्टिंग नहीं हैं। सभी आइटम चिह्नित हैं',
        'Workbook prices, stock, product facts, and image permissions remain unverified.' => 'वर्कबुक की कीमतें, स्टॉक, उत्पाद तथ्य और तस्वीर की अनुमति सत्यापित नहीं हैं।',
        '%d items across %d categories. The first five SKUs are queued for sequential review. Image URLs are shown as text only and are never fetched in this preview.' => '%d आइटम %d श्रेणियों में। पहले पाँच SKU क्रमिक समीक्षा के लिए रखे गए हैं। तस्वीर URL केवल पाठ के रूप में दिखते हैं और इस पूर्वावलोकन में लाए नहीं जाते।',
        'Inactive preview' => 'निष्क्रिय पूर्वावलोकन',
        'items' => 'आइटम',
        'Workbook price' => 'वर्कबुक कीमत',
        'Workbook stock' => 'वर्कबुक स्टॉक',
        'Image URL (not fetched)' => 'तस्वीर URL (लाया नहीं गया)',
        'unverified' => 'सत्यापित नहीं',
        'Draft' => 'ड्राफ्ट',
        'Placeholder; not fetched.' => 'प्लेसहोल्डर; नहीं लाया गया।',
        'Short description:' => 'संक्षिप्त विवरण:',
        'Full description:' => 'पूरा विवरण:',
        'Dimensions / grade:' => 'आयाम / ग्रेड:',
        'Permissions' => 'अनुमतियाँ',
        'Staff permission audit' => 'स्टाफ अनुमति ऑडिट',
        '(inactive)' => '(निष्क्रिय)',
        'All' => 'सभी',
        'Assign to support staff' => 'सहायता स्टाफ को सौंपें',
        'Assigned to:' => 'सौंपा गया:',
        'Assigned:' => 'सौंपा गया:',
        'Canned support replies' => 'तैयार सहायता जवाब',
        'Closed' => 'बंद',
        'Current assignee' => 'वर्तमान जिम्मेदार',
        'Describe the issue without sharing passwords, OTPs, or full payment-card details.' => 'पासवर्ड, OTP या पूरा भुगतान-कार्ड विवरण साझा किए बिना समस्या बताएं।',
        'Filter support tickets' => 'सहायता टिकट फ़िल्टर करें',
        'Order disputes' => 'ऑर्डर विवाद',
        'Unresolved order-linked order, payment, and return tickets appear here. Reply with the decision and mark the ticket resolved; refunds remain a separate payment-provider action.' => 'यहाँ ऑर्डर से जुड़े अनसुलझे ऑर्डर, भुगतान और वापसी टिकट दिखते हैं। निर्णय के साथ जवाब दें और टिकट को हल के रूप में चिह्नित करें; रिफंड के लिए भुगतान प्रदाता पर अलग कार्रवाई करनी होगी।',
        'First response SLA:' => 'पहली प्रतिक्रिया SLA:',
        'First response:' => 'पहली प्रतिक्रिया:',
        'Inbox' => 'इनबॉक्स',
        'Latest 100 tickets' => 'हाल के 100 टिकट',
        'Message' => 'संदेश',
        'No specific order' => 'कोई खास ऑर्डर नहीं',
        'No support tickets yet.' => 'अभी कोई सहायता टिकट नहीं है।',
        'Open' => 'खुला',
        'Payment' => 'भुगतान',
        'Quick replies · choose a draft to edit before sending' => 'तुरंत जवाब · भेजने से पहले ड्राफ्ट चुनकर बदलें',
        'Related order (optional)' => 'संबंधित ऑर्डर (वैकल्पिक)',
        'Related order:' => 'संबंधित ऑर्डर:',
        'Requester:' => 'अनुरोधकर्ता:',
        'Resolved' => 'हल किया गया',
        'Return or refund' => 'वापसी या रिफंड',
        'Save assignment' => 'सौंपना सेव करें',
        'Seller account' => 'विक्रेता खाता',
        'Send reply' => 'जवाब भेजें',
        'Start a support request' => 'सहायता अनुरोध शुरू करें',
        'Subject' => 'विषय',
        'Submit request' => 'अनुरोध भेजें',
        'This support ticket is unavailable.' => 'यह सहायता टिकट उपलब्ध नहीं है।',
        'This ticket is closed. Create a new request if you need more help.' => 'यह टिकट बंद है। अधिक मदद चाहिए तो नया अनुरोध बनाएँ।',
        'Ticket status' => 'टिकट स्थिति',
        'Topic' => 'विषय',
        'Unassigned' => 'सौंपा नहीं गया',
        'Update status' => 'स्थिति अपडेट करें',
        'Waiting for customer' => 'ग्राहक की प्रतीक्षा में',
        'Waiting for you' => 'आपकी प्रतीक्षा में',
        'due' => 'देय',
        'is inactive' => 'निष्क्रिय है',
        'Too many new tickets. Please wait 15 minutes before trying again.' => 'बहुत से नए टिकट बनाए गए। फिर प्रयास करने से पहले 15 मिनट प्रतीक्षा करें।',
        'Enter a subject, choose a valid topic, and write a message of up to 5,000 characters.' => 'विषय दर्ज करें, मान्य विषय चुनें और अधिकतम 5,000 अक्षरों का संदेश लिखें।',
        'Choose a valid support ticket.' => 'मान्य सहायता टिकट चुनें।',
        'Write a message of up to 5,000 characters.' => 'अधिकतम 5,000 अक्षरों का संदेश लिखें।',
        'Support ticket was not found.' => 'सहायता टिकट नहीं मिला।',
        'This ticket is closed. Please create a new support request.' => 'यह टिकट बंद है। कृपया नया सहायता अनुरोध बनाएँ।',
        'Choose a valid ticket status.' => 'मान्य टिकट स्थिति चुनें।',
        'Choose an active support staff member or leave the ticket unassigned.' => 'सक्रिय सहायता स्टाफ चुनें या टिकट बिना सौंपे छोड़ें।',
        'This support action is not available.' => 'यह सहायता कार्रवाई उपलब्ध नहीं है।',
        'The support request could not be processed because the support service is unavailable.' => 'सहायता सेवा उपलब्ध न होने के कारण सहायता अनुरोध पूरा नहीं हुआ।',
        'The support request could not be processed. Please try again.' => 'सहायता अनुरोध पूरा नहीं हुआ। कृपया फिर प्रयास करें।',
        'Support is temporarily unavailable. Please use the Contact page while the support service is restored.' => 'सहायता अभी उपलब्ध नहीं है। सेवा बहाल होने तक संपर्क पेज का उपयोग करें।',
        'Your support request has been submitted.' => 'आपका सहायता अनुरोध भेज दिया गया है।',
        'Your reply has been added.' => 'आपका जवाब जोड़ दिया गया है।',
        'Ticket status updated.' => 'टिकट की स्थिति अपडेट हुई।',
        'Ticket unassigned.' => 'टिकट से सौंपा हटाया गया।',
        'Ticket assigned.' => 'टिकट सौंप दिया गया।',
        'Delivery is not currently available for this PIN code.' => 'इस पिन कोड के लिए अभी डिलीवरी उपलब्ध नहीं है।',
        'Not Requested' => 'अनुरोध नहीं किया गया',
        'Scheduled' => 'तय किया गया',
        'Picked Up' => 'पिकअप हो गया',
        'Received' => 'प्राप्त हुआ',
        'Pickup status' => 'पिकअप स्थिति',
        'Pickup date' => 'पिकअप तारीख',
        'Pickup tracking ID' => 'पिकअप ट्रैकिंग आईडी',
        'Pickup note' => 'पिकअप टिप्पणी',
        'Update pickup' => 'पिकअप अपडेट करें',
        'Enable payout schedule' => 'भुगतान शेड्यूल चालू करें',
        'Enabled' => 'चालू',
        'Disabled' => 'बंद',
        'Minimum payout amount' => 'न्यूनतम भुगतान राशि',
        'Preferred payout day' => 'पसंदीदा भुगतान दिवस',
        'Save payout schedule' => 'भुगतान शेड्यूल सेव करें',
        'Payout schedule preferences saved.' => 'भुगतान शेड्यूल प्राथमिकताएँ सेव हुईं।',
        'Choose a valid payout schedule, minimum amount, and day from 1 to 28.' => 'मान्य भुगतान शेड्यूल, न्यूनतम राशि और 1 से 28 का दिन चुनें।',
        'Return pickup updated.' => 'वापसी पिकअप अपडेट हुआ।',
        'Choose a valid pickup status, date, tracking ID, and note.' => 'मान्य पिकअप स्थिति, तारीख, ट्रैकिंग आईडी और टिप्पणी चुनें।',
        'Pickup updates are only available for approved return requests.' => 'पिकअप अपडेट केवल स्वीकृत वापसी अनुरोधों के लिए उपलब्ध हैं।',
        'Add a block' => 'ब्लॉक जोड़ें',
        'Add block' => 'ब्लॉक जोड़ें',
        'Admin tools' => 'एडमिन टूल',
        'Block type' => 'ब्लॉक का प्रकार',
        'Choose a supported content page.' => 'समर्थित सामग्री पेज चुनें।',
        'Confirm permanent deletion' => 'स्थायी हटाने की पुष्टि करें',
        'Delete block' => 'ब्लॉक हटाएँ',
        'Heading' => 'शीर्षक',
        'Image' => 'तस्वीर',
        'Image (for image blocks; JPEG, PNG or WebP; max 5 MB)' => 'तस्वीर (तस्वीर ब्लॉक के लिए; JPEG, PNG या WebP; अधिकतम 5 MB)',
        'Image description' => 'तस्वीर का विवरण',
        'Manage text and images shown on' => 'दिखाए जाने वाले पाठ और तस्वीरें संभालें:',
        'Move down' => 'नीचे ले जाएँ',
        'Move up' => 'ऊपर ले जाएँ',
        'Pages to edit' => 'बदलने के पेज',
        'Position' => 'स्थिति',
        'Preview this page' => 'यह पेज देखें',
        'Remove current image' => 'मौजूदा तस्वीर हटाएँ',
        'Replace image (JPEG, PNG or WebP; max 5 MB)' => 'तस्वीर बदलें (JPEG, PNG या WebP; अधिकतम 5 MB)',
        'Save block' => 'ब्लॉक सेव करें',
        'Text' => 'पाठ',
        'Text (for text blocks)' => 'पाठ (पाठ ब्लॉक के लिए)',
        'Use Move up/Move down or the position number to reorder blocks; hidden blocks stay saved but are not shown publicly. HTML is not accepted.' => 'ब्लॉक का क्रम बदलने के लिए ऊपर/नीचे जाएँ या स्थिति नंबर बदलें; छिपे ब्लॉक सेव रहते हैं लेकिन सार्वजनिक रूप से नहीं दिखते। HTML स्वीकार नहीं है।',
        'Visible on page' => 'पेज पर दिखाएँ',
        'to add a safe link to another managed page.' => 'किसी दूसरे प्रबंधित पेज का सुरक्षित लिंक जोड़ें।',
    ];

    return $translations[$text] ?? $text;
}

function business_profile(): array {
    return [
        'name' => 'Ali Enterprises',
        'brand' => 'Alien Enterprise',
        'address' => 'Saliyer, Salhapur, Roorkee, Haridwar, Uttarakhand 247667',
        'phone' => '+917351281426',
        'email' => 'support@alienterprise.co.in',
        'gstin' => '05PCZPS9357A1ZL',
    ];
}

function env_value(string $key, string $default = ''): string {
    $envFile = $_SERVER['APP_ENV_FILE'] ?? getenv('APP_ENV_FILE');
    if (is_string($envFile) && trim($envFile) !== '') {
        $envFile = trim($envFile);
        $isAbsolutePath = str_starts_with($envFile, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $envFile) === 1;
        $envPath = $isAbsolutePath ? $envFile : dirname(__DIR__) . '/' . $envFile;
    } else {
        $envPath = dirname(__DIR__, 2) . '/.env';
    }
    static $env = null;
    if ($env === null) {
        $env = [];
        if (is_file($envPath)) {
            foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$name, $value] = array_map('trim', explode('=', $line, 2));
                $env[$name] = $value;
            }
        }
    }
    $processValue = getenv($key);
    if ($processValue !== false && $processValue !== '') {
        return $processValue;
    }
    return $env[$key] ?? $default;
}

require_once __DIR__ . '/delivery-zones.php';

function delivery_pincode_is_serviceable(string $pincode, ?PDO $pdo = null): bool {
    $pincode = trim($pincode);
    if (!preg_match('/^\d{6}$/', $pincode)) {
        return false;
    }
    if ($pdo instanceof PDO) {
        $zone = delivery_zone_for_pincode($pdo, $pincode);
        if ($zone !== null) {
            return delivery_zone_is_match($zone);
        }
    }
    $exactPincodes = env_value('DELIVERY_SERVICE_PINCODES');
    $prefixes = env_value('DELIVERY_SERVICE_PIN_PREFIXES');
    if ($exactPincodes === '' && $prefixes === '') {
        return true;
    }

    foreach (preg_split('/[\s,]+/', $exactPincodes, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $exactPincode) {
        if ($exactPincode === $pincode) {
            return true;
        }
    }
    foreach (preg_split('/[\s,]+/', $prefixes, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $prefix) {
        if (preg_match('/^\d{1,5}$/', $prefix) && str_starts_with($pincode, $prefix)) {
            return true;
        }
    }
    return false;
}

function delivery_fee_for_pincode(string $pincode, float $subtotalAfterDiscount, ?PDO $pdo = null): float {
    if ($pdo instanceof PDO) {
        $zone = delivery_zone_for_pincode($pdo, trim($pincode));
        if ($zone !== null) {
            if (!delivery_zone_is_match($zone)) {
                return 0.0;
            }
            $threshold = $zone['free_delivery_threshold'] ?? null;
            if ($threshold !== null && $subtotalAfterDiscount >= (float)$threshold) {
                return 0.0;
            }
            return round(max(0.0, (float)$zone['delivery_fee']), 2);
        }
    }
    $freeThreshold = (float)env_value('DELIVERY_FREE_THRESHOLD', '0');
    if ($freeThreshold > 0 && $subtotalAfterDiscount >= $freeThreshold) {
        return 0.0;
    }

    $zoneFees = env_value('DELIVERY_ZONE_FEES');
    if ($zoneFees === '') {
        return 0.0;
    }

    foreach (preg_split('/[\s,]+/', $zoneFees, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $zoneRule) {
        [$prefix, $fee] = array_pad(explode(':', $zoneRule, 2), 2, null);
        if (is_string($prefix) && is_string($fee)
            && preg_match('/^\d{1,5}$/', $prefix)
            && is_numeric($fee)
            && str_starts_with(trim($pincode), $prefix)) {
            return round(max(0.0, (float)$fee), 2);
        }
    }
    return 0.0;
}

function default_otp_provider_settings(): array {
    return [
        'mode' => 'email',
        'email' => [
            'from' => env_value('MAIL_FROM'),
            'username' => env_value('MAIL_USERNAME'),
            'password' => env_value('MAIL_PASSWORD'),
            'host' => env_value('MAIL_HOST'),
            'port' => env_value('MAIL_PORT', '465'),
            'encryption' => env_value('MAIL_ENCRYPTION', 'ssl'),
            'imap_host' => env_value('IMAP_HOST'),
            'imap_port' => env_value('IMAP_PORT', '993'),
            'imap_encryption' => env_value('IMAP_ENCRYPTION', 'ssl'),
        ],
        'sms' => [
            'provider' => 'textlocal',
            'api_key' => env_value('TEXTLOCAL_API_KEY'),
            'sender_id' => strtoupper(env_value('TEXTLOCAL_SENDER_ID')),
            'entity_id' => env_value('TEXTLOCAL_DLT_ENTITY_ID'),
            'template_id' => env_value('TEXTLOCAL_DLT_TEMPLATE_ID'),
            'endpoint' => 'https://api.textlocal.in/send/',
        ],
    ];
}

function otp_provider_settings(?PDO $connection = null): array {
    global $pdo;
    $connection = $connection ?? ($pdo instanceof PDO ? $pdo : null);
    $settings = default_otp_provider_settings();
    if (!$connection) {
        return $settings;
    }

    $stmt = $connection->query('SELECT encrypted_settings FROM otp_delivery_settings WHERE id=1');
    $encryptedSettings = $stmt->fetchColumn();
    if ($encryptedSettings === false) {
        return $settings;
    }
    $storedSettings = decrypt_private_data((string)$encryptedSettings);
    if (!isset($storedSettings['email'], $storedSettings['sms']) || !is_array($storedSettings['email']) || !is_array($storedSettings['sms'])) {
        throw new RuntimeException('Stored OTP provider settings have an invalid structure.');
    }
    return array_replace_recursive($settings, $storedSettings);
}

function email_settings_configured(array $email): bool {
    $mailFrom = trim((string)($email['from'] ?? ''));
    $siteParts = parse_url(env_value('APP_URL'));
    $mailDomain = strtolower(substr(strrchr($mailFrom, '@') ?: '', 1));
    $username = trim((string)($email['username'] ?? ''));
    $usernameDomain = strtolower(substr(strrchr($username, '@') ?: '', 1));
    $port = filter_var($email['port'] ?? null, FILTER_VALIDATE_INT);
    $host = trim((string)($email['host'] ?? ''));
    $encryption = (string)($email['encryption'] ?? '');
    return filter_var($mailFrom, FILTER_VALIDATE_EMAIL) !== false
        && $mailDomain !== ''
        && $mailDomain === strtolower((string)($siteParts['host'] ?? ''))
        && ($siteParts['scheme'] ?? '') === 'https'
        && filter_var($username, FILTER_VALIDATE_EMAIL) !== false
        && $usernameDomain === $mailDomain
        && preg_match('/^(?=.{1,253}$)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(?:\.(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?))*$/D', $host) === 1
        && (($port === 465 && $encryption === 'ssl') || ($port === 587 && $encryption === 'tls'))
        && (string)($email['password'] ?? '') !== '';
}

function sms_settings_configured(array $sms): bool {
    return function_exists('curl_init')
        && (string)($sms['provider'] ?? '') === 'textlocal'
        && (string)($sms['api_key'] ?? '') !== ''
        && preg_match('/^[A-Z0-9]{6}$/D', strtoupper((string)($sms['sender_id'] ?? ''))) === 1
        && preg_match('/^\d{10,20}$/D', (string)($sms['entity_id'] ?? '')) === 1
        && preg_match('/^\d{10,20}$/D', (string)($sms['template_id'] ?? '')) === 1
        && (string)($sms['endpoint'] ?? '') === 'https://api.textlocal.in/send/';
}

function registration_otp_channel(string $mode, bool $emailReady, bool $smsReady): ?string {
    if (in_array($mode, ['sms', 'both'], true) && $smsReady) {
        return 'sms';
    }

    return $emailReady ? 'email' : null;
}

function save_otp_provider_settings(PDO $connection, int $actorId, array $input): void {
    $settings = otp_provider_settings($connection);
    $mode = (string)($input['delivery_mode'] ?? '');
    if (!in_array($mode, ['email', 'sms', 'both'], true)) {
        throw new InvalidArgumentException('Choose Email, Mobile/SMS, or Both for OTP delivery.');
    }
    $settings['mode'] = $mode;

    foreach ([
        'from' => 'smtp_from',
        'username' => 'smtp_username',
        'host' => 'smtp_host',
        'port' => 'smtp_port',
        'encryption' => 'smtp_encryption',
        'imap_host' => 'imap_host',
        'imap_port' => 'imap_port',
        'imap_encryption' => 'imap_encryption',
    ] as $key => $field) {
        if (array_key_exists($field, $input)) {
            $settings['email'][$key] = trim((string)$input[$field]);
        }
    }
    $smtpPassword = (string)($input['smtp_password'] ?? '');
    if ($smtpPassword !== '') {
        if (strlen($smtpPassword) > 1024) {
            throw new InvalidArgumentException('The SMTP password is too long.');
        }
        $settings['email']['password'] = $smtpPassword;
    }

    $settings['sms']['provider'] = (string)($input['sms_provider'] ?? '');
    $settings['sms']['sender_id'] = strtoupper(trim((string)($input['sms_sender_id'] ?? '')));
    $settings['sms']['entity_id'] = trim((string)($input['sms_entity_id'] ?? ''));
    $settings['sms']['template_id'] = trim((string)($input['sms_template_id'] ?? ''));
    $settings['sms']['endpoint'] = trim((string)($input['sms_endpoint'] ?? ''));
    $smsApiKey = (string)($input['sms_api_key'] ?? '');
    if ($smsApiKey !== '') {
        if (strlen($smsApiKey) > 2048) {
            throw new InvalidArgumentException('The SMS API key is too long.');
        }
        $settings['sms']['api_key'] = $smsApiKey;
    }

    $imapHost = (string)$settings['email']['imap_host'];
    $imapPort = filter_var($settings['email']['imap_port'], FILTER_VALIDATE_INT);
    $imapEncryption = (string)$settings['email']['imap_encryption'];
    if ($imapHost !== '' && (preg_match('/^(?=.{1,253}$)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(?:\.(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?))*$/D', $imapHost) !== 1
        || !(($imapPort === 993 && $imapEncryption === 'ssl') || ($imapPort === 143 && $imapEncryption === 'tls')))) {
        throw new InvalidArgumentException('Use IMAP port 993 with SSL or port 143 with TLS. IMAP is not used to send OTP.');
    }
    if (($mode === 'email' || $mode === 'both') && !email_settings_configured($settings['email'])) {
        throw new InvalidArgumentException('Complete valid SMTP sender, mailbox, host, port, encryption, and password settings before enabling Email OTP.');
    }
    if (($mode === 'sms' || $mode === 'both') && !sms_settings_configured($settings['sms'])) {
        throw new InvalidArgumentException('Complete Textlocal API, sender ID, DLT entity/template IDs, and endpoint before enabling SMS OTP.');
    }

    $encryptedSettings = encrypt_private_data($settings);
    $stmt = $connection->prepare('INSERT INTO otp_delivery_settings (id,encrypted_settings,updated_by_user_id) VALUES (1,?,?) ON DUPLICATE KEY UPDATE encrypted_settings=VALUES(encrypted_settings),updated_by_user_id=VALUES(updated_by_user_id)');
    $stmt->execute([$encryptedSettings, $actorId]);
}

function app_encryption_key(): string {
    $key = base64_decode(env_value('APP_ENCRYPTION_KEY'), true);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('APP_ENCRYPTION_KEY must be configured as base64-encoded 32-byte key material.');
    }
    return $key;
}

function encrypt_private_data(array $details): string {
    $nonce = random_bytes(12);
    $tag = '';
    $plaintext = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', app_encryption_key(), OPENSSL_RAW_DATA, $nonce, $tag);
    if ($ciphertext === false) {
        throw new RuntimeException('Private settings could not be encrypted.');
    }
    return base64_encode($nonce . $tag . $ciphertext);
}

function decrypt_private_data(string $encryptedData): array {
    $payload = base64_decode($encryptedData, true);
    if ($payload === false || strlen($payload) < 29) {
        throw new RuntimeException('Stored private settings are invalid.');
    }
    $plaintext = openssl_decrypt(
        substr($payload, 28),
        'aes-256-gcm',
        app_encryption_key(),
        OPENSSL_RAW_DATA,
        substr($payload, 0, 12),
        substr($payload, 12, 16)
    );
    if ($plaintext === false) {
        throw new RuntimeException('Stored private settings could not be decrypted.');
    }
    try {
        $details = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('Stored private settings have an invalid format.', 0, $e);
    }
    if (!is_array($details)) {
        throw new RuntimeException('Stored private settings have an invalid format.');
    }
    return $details;
}

function encrypt_bank_details(array $details): string {
    return encrypt_private_data($details);
}

function decrypt_bank_details(string $encryptedDetails): array {
    return decrypt_private_data($encryptedDetails);
}

function otp_code_hash(string $code): string {
    return hash_hmac('sha256', $code, app_encryption_key());
}

function email_delivery_configured(): bool {
    $settings = otp_provider_settings();
    return email_settings_configured($settings['email']);
}

function sms_delivery_configured(): bool {
    $settings = otp_provider_settings();
    return sms_settings_configured($settings['sms']);
}

function smtp_read_response($socket): int {
    $responseCode = null;
    do {
        $line = fgets($socket, 2048);
        if ($line === false || preg_match('/^(\d{3})([ -])/', $line, $matches) !== 1) {
            throw new RuntimeException('Invalid SMTP server response.');
        }
        $responseCode = (int)$matches[1];
    } while ($matches[2] === '-');
    return $responseCode;
}

function smtp_command($socket, string $command, array $expectedCodes): void {
    $written = fwrite($socket, $command . "\r\n");
    if ($written === false || $written !== strlen($command) + 2) {
        throw new RuntimeException('SMTP command could not be sent.');
    }
    $responseCode = smtp_read_response($socket);
    if (!in_array($responseCode, $expectedCodes, true)) {
        throw new RuntimeException('SMTP server rejected a command with status ' . $responseCode . '.');
    }
}

function send_email_message(string $destination, string $subject, string $message): bool {
    $settings = otp_provider_settings();
    $email = $settings['email'];
    if (!email_settings_configured($email)
        || filter_var($destination, FILTER_VALIDATE_EMAIL) === false
        || preg_match('/[\r\n]/', $subject . (string)$email['from'] . $destination) === 1) {
        return false;
    }

    $host = (string)$email['host'];
    $mailFrom = (string)$email['from'];
    $username = (string)$email['username'];
    $password = (string)$email['password'];
    $port = (int)$email['port'];
    $encryption = (string)$email['encryption'];
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
        ],
    ]);
    $socket = @stream_socket_client(
        ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
        $errorCode,
        $errorMessage,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if ($socket === false) {
        error_log('SMTP connection failed with code ' . (int)$errorCode . '.');
        return false;
    }

    stream_set_timeout($socket, 15);
    try {
        if (smtp_read_response($socket) !== 220) {
            throw new RuntimeException('SMTP server did not accept the connection.');
        }
        $clientName = parse_url(env_value('APP_URL'), PHP_URL_HOST);
        if (!is_string($clientName) || preg_match('/^[A-Za-z0-9.-]+$/D', $clientName) !== 1) {
            $clientName = 'localhost';
        }
        smtp_command($socket, 'EHLO ' . $clientName, [250]);
        if ($encryption === 'tls') {
            smtp_command($socket, 'STARTTLS', [220]);
            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new RuntimeException('SMTP TLS encryption could not be established.');
            }
            smtp_command($socket, 'EHLO ' . $clientName, [250]);
        }
        smtp_command($socket, 'AUTH LOGIN', [334]);
        smtp_command($socket, base64_encode($username), [334]);
        smtp_command($socket, base64_encode($password), [235]);
        smtp_command($socket, 'MAIL FROM:<' . $mailFrom . '>', [250]);
        smtp_command($socket, 'RCPT TO:<' . $destination . '>', [250, 251]);
        smtp_command($socket, 'DATA', [354]);

        $body = chunk_split(base64_encode($message), 76, "\r\n");
        $headers = [
            'From: Alien Enterprise <' . $mailFrom . '>',
            'To: ' . $destination,
            'Subject: ' . $subject,
            'Date: ' . date(DATE_RFC2822),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $mailData = implode("\r\n", $headers) . "\r\n\r\n" . $body . ".\r\n";
        $written = fwrite($socket, $mailData);
        if ($written === false || $written !== strlen($mailData) || smtp_read_response($socket) !== 250) {
            throw new RuntimeException('SMTP server did not accept the email.');
        }
        smtp_command($socket, 'QUIT', [221]);
        return true;
    } catch (RuntimeException $e) {
        error_log('SMTP email delivery failed: ' . $e->getMessage());
        return false;
    } finally {
        fclose($socket);
    }
}

function send_login_otp(string $channel, string $destination, string $code): bool {
    $message = "Your Alien Enterprise login OTP is {$code}. Valid for 5 minutes. Do not share this code.";
    if ($channel === 'email') {
        return send_email_message($destination, 'Your Alien Enterprise login OTP', $message);
    }

    if ($channel !== 'sms' || !function_exists('curl_init')) {
        return false;
    }
    $settings = otp_provider_settings();
    $sms = $settings['sms'];
    $apiKey = (string)$sms['api_key'];
    $sender = strtoupper((string)$sms['sender_id']);
    $entityId = (string)$sms['entity_id'];
    $templateId = (string)$sms['template_id'];
    $mobile = preg_replace('/\D/', '', $destination);
    if (!sms_settings_configured($sms) || !preg_match('/^\d{10}$/D', $mobile)) {
        return false;
    }

    $handle = curl_init((string)$sms['endpoint']);
    if ($handle === false) {
        return false;
    }
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'apikey' => $apiKey,
            'numbers' => '91' . $mobile,
            'sender' => $sender,
            'message' => $message,
            'dlt_entity_id' => $entityId,
            'dlt_template_id' => $templateId,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($handle);
    $httpStatus = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);
    if (!is_string($response) || $httpStatus !== 200) {
        return false;
    }
    $result = json_decode($response, true);
    return is_array($result) && ($result['status'] ?? '') === 'success';
}

function create_user_otp_challenge(PDO $connection, int $userId, string $channel, array $destinations): array {
    if (!in_array($channel, ['email', 'sms', 'both'], true)) {
        throw new InvalidArgumentException('OTP delivery channel is invalid.');
    }
    $requiredChannels = $channel === 'both' ? ['email', 'sms'] : [$channel];
    if (array_diff($requiredChannels, array_keys($destinations))) {
        throw new InvalidArgumentException('OTP delivery destinations do not match the selected channel.');
    }
    foreach ($requiredChannels as $deliveryChannel) {
        $destination = trim((string)$destinations[$deliveryChannel]);
        $valid = $deliveryChannel === 'email'
            ? filter_var($destination, FILTER_VALIDATE_EMAIL) !== false
            : preg_match('/^\d{10}$/D', preg_replace('/\D/', '', $destination)) === 1;
        if (!$valid) {
            throw new InvalidArgumentException('OTP delivery destination is invalid.');
        }
        $destinations[$deliveryChannel] = $deliveryChannel === 'email'
            ? strtolower($destination)
            : preg_replace('/\D/', '', $destination);
    }

    $targetKey = implode("\0", array_map(static fn(string $key): string => (string)$destinations[$key], $requiredChannels));
    $targetHash = hash_hmac('sha256', $channel . "\0" . $targetKey, app_encryption_key());
    $requestHash = hash_hmac('sha256', "otp-request\0" . (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), app_encryption_key());
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $codeHash = otp_code_hash($code);

    $connection->beginTransaction();
    try {
        $cleanOld = $connection->prepare('DELETE FROM login_otp_challenges WHERE user_id=? AND created_at<DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $cleanOld->execute([$userId]);
        $rateQuery = $connection->prepare('SELECT COUNT(*) FROM login_otp_challenges WHERE target_hash=? AND created_at>=DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $rateQuery->execute([$targetHash]);
        $requestRateQuery = $connection->prepare('SELECT COUNT(*) FROM login_otp_challenges WHERE request_hash=? AND created_at>=DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $requestRateQuery->execute([$requestHash]);
        if ((int)$rateQuery->fetchColumn() >= 3 || (int)$requestRateQuery->fetchColumn() >= 10) {
            $connection->rollBack();
            return ['status' => 'rate_limited'];
        }

        $expireOld = $connection->prepare('UPDATE login_otp_challenges SET expires_at=NOW() WHERE target_hash=? AND consumed_at IS NULL AND expires_at>NOW()');
        $expireOld->execute([$targetHash]);
        $insertChallenge = $connection->prepare('INSERT INTO login_otp_challenges (user_id,channel,target_hash,request_hash,code_hash,expires_at) VALUES (?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 5 MINUTE))');
        $insertChallenge->execute([$userId, $channel, $targetHash, $requestHash, $codeHash]);
        $challengeId = (int)$connection->lastInsertId();
        $connection->commit();
    } catch (Throwable $e) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $e;
    }

    $deliverySucceeded = true;
    try {
        foreach ($requiredChannels as $deliveryChannel) {
            if (!send_login_otp($deliveryChannel, (string)$destinations[$deliveryChannel], $code)) {
                $deliverySucceeded = false;
            }
        }
    } catch (Throwable $e) {
        $deliverySucceeded = false;
        error_log('OTP delivery processing failed for user id ' . $userId . ' via ' . $channel . ': ' . get_class($e));
    }
    if (!$deliverySucceeded) {
        $expireFailedDelivery = $connection->prepare('UPDATE login_otp_challenges SET expires_at=NOW() WHERE id=? AND consumed_at IS NULL');
        $expireFailedDelivery->execute([$challengeId]);
        error_log('OTP delivery failed for user id ' . $userId . ' via ' . $channel);
    }

    return [
        'status' => $deliverySucceeded ? 'sent' : 'delivery_failed',
        'challenge_id' => $challengeId,
    ];
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        env_value('DB_HOST', 'localhost'),
        env_value('DB_NAME', 'alien_enterprise')
    );
    $pdo = new PDO($dsn, env_value('DB_USER'), env_value('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+05:30'",
    ]);
    return $pdo;
}

function esc(string|int|null $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalize_shop_search_query(string $query): string
{
    $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');
    return strlen($query) > 120 ? substr($query, 0, 120) : $query;
}

function shop_search_terms(string $query): array
{
    $query = normalize_shop_search_query($query);
    if ($query === '') {
        return [];
    }
    $terms = preg_split('/\s+/', $query) ?: [];
    $unique = [];
    foreach ($terms as $term) {
        $term = trim((string)$term);
        if (strlen($term) >= 2 && !in_array(strtolower($term), array_map('strtolower', $unique), true)) {
            $unique[] = $term;
        }
    }
    return $unique;
}

function shop_search_barcode(string $query): ?string
{
    $query = normalize_shop_search_query($query);
    return preg_match('/^\d{6,14}$/', $query) ? $query : null;
}

function shop_search_condition(string $query): array
{
    $query = normalize_shop_search_query($query);
    if ($query === '') {
        return ['sql' => '', 'params' => []];
    }

    $searchGroups = [];
    $params = [];
    $searchTerms = shop_search_terms($query);
    if ($searchTerms === []) {
        $searchTerms = [$query];
    }
    foreach ($searchTerms as $searchTerm) {
        $term = '%' . $searchTerm . '%';
        $searchGroups[] = '(p.name LIKE ? OR p.category LIKE ? OR v.shop_name LIKE ? OR p.name SOUNDS LIKE ? OR p.category SOUNDS LIKE ? OR v.shop_name SOUNDS LIKE ?)';
        array_push($params, $term, $term, $term, $searchTerm, $searchTerm, $searchTerm);
    }

    $sql = '(' . implode(' AND ', $searchGroups) . ')';
    $barcode = shop_search_barcode($query);
    if ($barcode !== null) {
        $sql = '(p.barcode_number=? OR ' . $sql . ')';
        array_unshift($params, $barcode);
    }

    return ['sql' => $sql, 'params' => $params];
}

function grocery_categories(): array {
    return [
        'Atta & Flour',
        'Rice & Grains',
        'Dal & Pulses',
        'Cooking Oils & Ghee',
        'Spices & Masala',
        'Sugar, Salt & Jaggery',
        'Tea, Coffee & Health Drinks',
        'Cold Drinks & Juices',
        'Packaged Water Bottles',
        'Chips & Wafers',
        'Kurkure & Puffs',
        'Namkeen & Mixtures',
        'Biscuits, Rusks & Cookies',
        'Noodles, Pasta & Instant Food',
        'Sauces, Ketchups & Spreads',
        'Dairy, Milk, Curd & Paneer',
        'Bread, Bakery & Eggs',
        'Dry Fruits & Nuts',
        'Soaps, Body Wash & Bathing Essentials',
        'Shampoo, Hair Oil & Personal Care',
        'Toothpaste & Oral Care',
        'Detergent, Dishwash & Household Cleaning',
    ];
}

function product_category_attribute_templates(): array
{
    $packagedFood = [
        'Brand',
        'Barcode',
        'Ingredients',
        'Allergen information',
        'Nutrition facts',
        'Batch number',
        'Manufacturing date',
        'Expiry date',
        'Storage instructions',
        'Country of origin',
    ];
    $staples = [
        'Brand',
        'Barcode',
        'Ingredients',
        'Batch number',
        'Manufacturing date',
        'Expiry date',
        'Storage instructions',
        'Country of origin',
    ];
    $perishableFood = [
        'Brand',
        'Barcode',
        'Ingredients',
        'Allergen information',
        'Nutrition facts',
        'Batch number',
        'Manufacturing date',
        'Expiry date',
        'Storage instructions',
        'Country of origin',
    ];
    $personalCare = [
        'Brand',
        'Barcode',
        'Ingredients',
        'Allergen information',
        'Batch number',
        'Manufacturing date',
        'Expiry date',
        'Storage instructions',
        'Country of origin',
    ];

    return [
        'Atta & Flour' => $staples,
        'Rice & Grains' => $staples,
        'Dal & Pulses' => $staples,
        'Cooking Oils & Ghee' => $packagedFood,
        'Spices & Masala' => $packagedFood,
        'Sugar, Salt & Jaggery' => $staples,
        'Tea, Coffee & Health Drinks' => $packagedFood,
        'Cold Drinks & Juices' => $packagedFood,
        'Packaged Water Bottles' => ['Brand', 'Barcode', 'Batch number', 'Manufacturing date', 'Expiry date', 'Country of origin'],
        'Chips & Wafers' => $packagedFood,
        'Kurkure & Puffs' => $packagedFood,
        'Namkeen & Mixtures' => $packagedFood,
        'Biscuits, Rusks & Cookies' => $packagedFood,
        'Noodles, Pasta & Instant Food' => $packagedFood,
        'Sauces, Ketchups & Spreads' => $packagedFood,
        'Dairy, Milk, Curd & Paneer' => $perishableFood,
        'Bread, Bakery & Eggs' => $perishableFood,
        'Dry Fruits & Nuts' => $perishableFood,
        'Soaps, Body Wash & Bathing Essentials' => $personalCare,
        'Shampoo, Hair Oil & Personal Care' => $personalCare,
        'Toothpaste & Oral Care' => $personalCare,
        'Detergent, Dishwash & Household Cleaning' => [
            'Brand',
            'Barcode',
            'Ingredients',
            'Batch number',
            'Manufacturing date',
            'Expiry date',
            'Storage instructions',
            'Country of origin',
        ],
    ];
}

function normalize_product_category_attribute_template(array $input): array
{
    $categoryValue = $input['category'] ?? null;
    if (!is_scalar($categoryValue)) {
        throw new InvalidArgumentException('Choose a valid product category.');
    }
    $category = trim((string)$categoryValue);
    if (!in_array($category, grocery_categories(), true)) {
        throw new InvalidArgumentException('Choose a valid product category.');
    }

    $fields = $input['attribute_fields'] ?? [];
    if (!is_array($fields)) {
        throw new InvalidArgumentException('Choose valid optional category fields.');
    }
    $allowedFields = array_values(array_unique(array_merge(
        ...array_values(product_category_attribute_templates())
    )));
    $normalizedFields = [];
    foreach ($fields as $field) {
        if (!is_string($field) || !in_array($field, $allowedFields, true)) {
            throw new InvalidArgumentException('Choose valid optional category fields.');
        }
        if (!in_array($field, $normalizedFields, true)) {
            $normalizedFields[] = $field;
        }
    }

    return ['category' => $category, 'attribute_fields' => $normalizedFields];
}

function product_image_upload_path(string $imageUrl): ?string {
    if (!preg_match('#\A/assets/uploads/products/([a-f0-9]{32})\.webp\z#', $imageUrl, $matches)) {
        return null;
    }

    return dirname(__DIR__) . '/assets/uploads/products/' . $matches[1] . '.webp';
}

function product_image_upload_variant_path(string $imageUrl, int $width): ?string {
    if (!in_array($width, [320, 640, 960], true)
        || !preg_match('#\A/assets/uploads/products/([a-f0-9]{32})\.webp\z#', $imageUrl, $matches)) {
        return null;
    }

    return dirname(__DIR__) . '/assets/uploads/products/' . $matches[1] . '-' . $width . '.webp';
}

function product_image_hidden_marker(): string {
    return '__no_product_image__';
}

function product_image_is_hidden_reference(string $imageUrl): bool {
    return $imageUrl === product_image_hidden_marker();
}

function validate_product_image_reference(string $imageUrl): void {
    if ($imageUrl === '' || product_image_is_hidden_reference($imageUrl)) {
        return;
    }

    $localPath = product_image_upload_path($imageUrl);
    if ($localPath !== null && is_file($localPath)) {
        return;
    }

    if (!filter_var($imageUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        throw new InvalidArgumentException('Choose a valid HTTP(S) image URL or upload a JPEG, PNG, or WebP image.');
    }
}

function gst_invoice_tax_breakdown(float $taxAmount, string $sellerState, string $buyerState): array
{
    $taxAmount = max(0, round($taxAmount, 2));
    $sellerState = strtolower(trim($sellerState));
    $buyerState = strtolower(trim($buyerState));
    if ($sellerState !== '' && $buyerState !== '' && $sellerState === $buyerState) {
        $cgst = round($taxAmount / 2, 2);
        $sgst = round($taxAmount - $cgst, 2);
        return [
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => 0.0,
        ];
    }
    return [
        'cgst' => 0.0,
        'sgst' => 0.0,
        'igst' => $taxAmount,
    ];
}

function normalize_optional_product_date(string $value, string $fieldLabel): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Enter a valid ' . $fieldLabel . ' in YYYY-MM-DD format.');
    }
    return $value;
}

function normalize_product_brand(mixed $value): ?string
{
    if ($value !== null && !is_scalar($value)) {
        throw new InvalidArgumentException('Enter a valid product brand.');
    }

    $brand = trim((string)($value ?? ''));
    if (strlen($brand) > 100 || preg_match('/[\x00-\x1F\x7F]/', $brand)) {
        throw new InvalidArgumentException('Product brand must be at most 100 characters and contain no control characters.');
    }

    return $brand !== '' ? $brand : null;
}

function normalize_product_compliance_fields(array $input): array
{
    $hsnCode = strtoupper(trim((string)($input['hsn_code'] ?? '')));
    $barcodeNumber = preg_replace('/\D/', '', (string)($input['barcode_number'] ?? ''));
    $barcodeNumber = is_string($barcodeNumber) ? $barcodeNumber : '';
    $batchNumber = trim((string)($input['batch_number'] ?? ''));
    $countryOfOrigin = trim((string)($input['country_of_origin'] ?? ''));
    $manufacturingDate = normalize_optional_product_date(
        (string)($input['manufacturing_date'] ?? ''),
        'manufacturing date'
    );
    $expiryDate = normalize_optional_product_date(
        (string)($input['expiry_date'] ?? ''),
        'expiry date'
    );

    if ($hsnCode !== '' && (!preg_match('/^\d{4,8}$/', $hsnCode))) {
        throw new InvalidArgumentException('HSN code must contain 4 to 8 digits.');
    }
    if ($barcodeNumber !== '' && !preg_match('/^\d{6,14}$/', $barcodeNumber)) {
        throw new InvalidArgumentException('Barcode must contain 6 to 14 digits.');
    }
    if (strlen($batchNumber) > 50) {
        throw new InvalidArgumentException('Batch number must be at most 50 characters.');
    }
    if (strlen($countryOfOrigin) > 100) {
        throw new InvalidArgumentException('Country of origin must be at most 100 characters.');
    }
    if ($manufacturingDate !== null && $expiryDate !== null && $expiryDate < $manufacturingDate) {
        throw new InvalidArgumentException('Expiry date cannot be before the manufacturing date.');
    }

    return [
        'hsn_code' => $hsnCode !== '' ? $hsnCode : null,
        'barcode_number' => $barcodeNumber !== '' ? $barcodeNumber : null,
        'manufacturing_date' => $manufacturingDate,
        'expiry_date' => $expiryDate,
        'batch_number' => $batchNumber !== '' ? $batchNumber : null,
        'country_of_origin' => $countryOfOrigin !== '' ? $countryOfOrigin : null,
    ];
}

function normalize_product_nutrition_fields(array $input): array
{
    $basis = trim((string)($input['nutrition_basis'] ?? ''));
    $servingSize = trim((string)($input['serving_size'] ?? ''));
    $nutrients = [
        'energy_kcal',
        'protein_g',
        'carbohydrate_g',
        'total_sugars_g',
        'total_fat_g',
        'saturated_fat_g',
        'sodium_mg',
    ];
    $values = [];
    $hasNutritionValue = false;

    foreach ($nutrients as $field) {
        $rawValue = trim((string)($input[$field] ?? ''));
        if ($rawValue === '') {
            $values[$field] = null;
            continue;
        }
        $numericValue = filter_var($rawValue, FILTER_VALIDATE_FLOAT);
        if ($numericValue === false
            || !is_finite((float)$numericValue)
            || $numericValue < 0
            || $numericValue > 999999.99
            || !preg_match('/^\d+(?:\.\d{1,2})?$/', $rawValue)) {
            throw new InvalidArgumentException('Nutrition values must be non-negative numbers with up to two decimal places.');
        }
        $values[$field] = $numericValue;
        $hasNutritionValue = true;
    }

    if (!$hasNutritionValue) {
        if ($basis !== '' || $servingSize !== '') {
            throw new InvalidArgumentException('Enter at least one nutrition value when choosing a serving basis.');
        }
        return [
            'nutrition_basis' => null,
            'serving_size' => null,
        ] + $values;
    }

    if (!in_array($basis, ['per_100g', 'per_serving'], true)) {
        throw new InvalidArgumentException('Choose whether nutrition values are per 100 g/ml or per serving.');
    }
    if (strlen($servingSize) > 80 || ($basis === 'per_serving' && $servingSize === '')) {
        throw new InvalidArgumentException('Per-serving nutrition values require a serving size of at most 80 characters.');
    }

    return [
        'nutrition_basis' => $basis,
        'serving_size' => $servingSize !== '' ? $servingSize : null,
    ] + $values;
}

function normalize_product_rich_attributes(array $input): array
{
    $fields = [
        'ingredients' => ['Ingredients', 10000],
        'allergen_information' => ['Allergen information', 2000],
        'storage_instructions' => ['Storage instructions', 500],
    ];
    $normalized = [];
    foreach ($fields as $field => [$label, $maximumLength]) {
        if (isset($input[$field]) && !is_scalar($input[$field])) {
            throw new InvalidArgumentException($label . ' must be plain text.');
        }
        $value = trim((string)($input[$field] ?? ''));
        $characterCount = preg_match_all('/./us', $value);
        if ($characterCount === false
            || $characterCount > $maximumLength
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException($label . ' is too long or contains unsupported control characters.');
        }
        $normalized[$field] = $value !== '' ? $value : null;
    }

    return $normalized;
}

function product_rich_attribute_rows(array $product): array
{
    $definitions = [
        'ingredients' => 'Ingredients',
        'allergen_information' => 'Allergen information',
        'storage_instructions' => 'Storage instructions',
    ];
    $rows = [];
    foreach ($definitions as $field => $label) {
        $value = trim((string)($product[$field] ?? ''));
        if ($value !== '') {
            $rows[] = ['label' => $label, 'value' => $value];
        }
    }

    return $rows;
}

function normalize_product_variant_fields(array $input): array
{
    foreach (['variant_group_key', 'variant_label'] as $field) {
        if (isset($input[$field]) && !is_scalar($input[$field])) {
            throw new InvalidArgumentException('Variant details must be plain text.');
        }
    }
    $groupKey = strtolower(trim((string)($input['variant_group_key'] ?? '')));
    $variantLabel = trim((string)($input['variant_label'] ?? ''));
    if ($groupKey === '' && $variantLabel === '') {
        return ['variant_group_key' => null, 'variant_label' => null];
    }
    if ($groupKey === '' || !preg_match('/^[a-z0-9][a-z0-9._-]{2,63}$/', $groupKey)) {
        throw new InvalidArgumentException('Use a shared variant group key of 3–64 letters, numbers, dots, underscores or hyphens.');
    }
    if ($variantLabel === '' || strlen($variantLabel) > 80 || preg_match('/[\x00-\x1F\x7F]/', $variantLabel)) {
        throw new InvalidArgumentException('Enter a variant label of up to 80 characters.');
    }

    return ['variant_group_key' => $groupKey, 'variant_label' => $variantLabel];
}

function product_shelf_life_status(?string $expiryDate, ?DateTimeImmutable $today = null): array
{
    if ($expiryDate === null || trim($expiryDate) === '') {
        return ['status' => 'unknown', 'label' => 'Not set', 'days' => null];
    }
    $today = $today ?? new DateTimeImmutable('today');
    $expiry = DateTimeImmutable::createFromFormat('!Y-m-d', $expiryDate);
    if (!$expiry) {
        return ['status' => 'unknown', 'label' => 'Invalid', 'days' => null];
    }
    $days = (int)$today->diff($expiry)->format('%r%a');
    if ($days < 0) {
        return ['status' => 'expired', 'label' => 'Expired', 'days' => $days];
    }
    if ($days <= 30) {
        return ['status' => 'expiring', 'label' => $days === 0 ? 'Expires today' : 'Expires in ' . $days . ' day(s)', 'days' => $days];
    }
    return ['status' => 'ok', 'label' => 'OK', 'days' => $days];
}

function product_is_expired(?string $expiryDate, ?DateTimeImmutable $today = null): bool
{
    return product_shelf_life_status($expiryDate, $today)['status'] === 'expired';
}

function seller_dispatch_sla_state(string $shipmentStatus, ?string $orderCreatedAt, ?int $now = null): string
{
    if ($shipmentStatus !== 'order_placed') {
        return 'not_pending';
    }

    $createdAt = $orderCreatedAt !== null ? strtotime($orderCreatedAt) : false;
    if ($createdAt === false) {
        return 'unknown';
    }

    return $createdAt + 86400 <= ($now ?? time()) ? 'overdue' : 'due';
}

function seller_dispatch_sla_score(int $dispatchedShipments, int $lateDispatches): ?float
{
    if ($dispatchedShipments < 1) {
        return null;
    }

    $lateDispatches = max(0, min($dispatchedShipments, $lateDispatches));
    return round((($dispatchedShipments - $lateDispatches) / $dispatchedShipments) * 100, 1);
}

function active_master_catalog_item(PDO $pdo, int $catalogId): array {
    $stmt = $pdo->prepare('SELECT id,name,category,description,unit,suggested_price,mrp,image_url FROM master_product_catalog WHERE id=? AND is_active=1');
    $stmt->execute([$catalogId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) {
        throw new InvalidArgumentException('Choose an active item from the master catalog.');
    }
    return $item;
}

function process_product_image_file(string $temporaryPath): string {
    if (!is_file($temporaryPath) || !function_exists('imagewebp') || !class_exists('finfo')) {
        throw new RuntimeException('Product image processing is not available on this server.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $imageInfo = @getimagesize($temporaryPath);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $imageInfo === false || ($imageInfo['mime'] ?? '') !== $mime) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
    }

    $width = (int)$imageInfo[0];
    $height = (int)$imageInfo[1];
    if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000 || $width * $height > 15000000) {
        throw new InvalidArgumentException('The image dimensions are too large. Use an image up to 15 megapixels.');
    }

    switch ($mime) {
        case 'image/jpeg':
            $source = @imagecreatefromjpeg($temporaryPath);
            break;
        case 'image/png':
            $source = @imagecreatefrompng($temporaryPath);
            break;
        case 'image/webp':
            if (!function_exists('imagecreatefromwebp')) {
                throw new RuntimeException('WebP image processing is not available on this server.');
            }
            $source = @imagecreatefromwebp($temporaryPath);
            break;
        default:
            throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
    }

    if ($source === false) {
        throw new InvalidArgumentException('The uploaded image could not be decoded.');
    }

    $uploadDirectory = dirname(__DIR__) . '/assets/uploads/products';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        imagedestroy($source);
        throw new RuntimeException('Product image storage could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.webp';
    $basePath = $uploadDirectory . '/' . $filename;
    $maximumScale = min(1, 1200 / max($width, $height));
    $outputWidth = max(1, (int)round($width * $maximumScale));
    $generatedPaths = [];
    $targets = [320, 640, 960, $outputWidth];
    $targets = array_values(array_unique(array_filter($targets, static fn(int $target): bool => $target <= $outputWidth)));
    sort($targets);

    try {
        foreach ($targets as $targetWidth) {
            $isPrimary = $targetWidth === $outputWidth;
            $scale = $targetWidth / $width;
            $variantWidth = max(1, (int)round($width * $scale));
            $variantHeight = max(1, (int)round($height * $scale));
            $output = imagecreatetruecolor($variantWidth, $variantHeight);
            if ($output === false) {
                throw new RuntimeException('The uploaded image could not be processed.');
            }

            imagealphablending($output, false);
            imagesavealpha($output, true);
            $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
            imagefilledrectangle($output, 0, 0, $variantWidth, $variantHeight, $transparent);
            if (!imagecopyresampled($output, $source, 0, 0, 0, 0, $variantWidth, $variantHeight, $width, $height)) {
                imagedestroy($output);
                throw new RuntimeException('The uploaded image could not be resized.');
            }

            $destination = $isPrimary
                ? $basePath
                : $uploadDirectory . '/' . pathinfo($filename, PATHINFO_FILENAME) . '-' . $targetWidth . '.webp';
            $generatedPaths[] = $destination;
            $saved = imagewebp($output, $destination, 82);
            imagedestroy($output);
            if (!$saved) {
                throw new RuntimeException('The uploaded image could not be saved.');
            }
        }
    } catch (Throwable $e) {
        foreach ($generatedPaths as $generatedPath) {
            if (is_file($generatedPath)) {
                unlink($generatedPath);
            }
        }
        imagedestroy($source);
        throw $e;
    }
    imagedestroy($source);

    return '/assets/uploads/products/' . $filename;
}

function store_product_image_upload(?array $upload): ?string {
    if ($upload === null) {
        return null;
    }

    $error = filter_var($upload['error'] ?? null, FILTER_VALIDATE_INT);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The image upload failed. Choose an image under 5 MB and try again.');
    }

    $temporaryPath = $upload['tmp_name'] ?? null;
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('The uploaded image could not be verified.');
    }

    $size = filesize($temporaryPath);
    if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Choose an image file under 5 MB.');
    }

    return process_product_image_file($temporaryPath);
}

function delete_product_image_upload(string $imageUrl): void {
    $path = product_image_upload_path($imageUrl);
    if ($path === null) {
        return;
    }

    $paths = [$path];
    foreach ([320, 640, 960] as $width) {
        $variantPath = product_image_upload_variant_path($imageUrl, $width);
        if ($variantPath !== null) {
            $paths[] = $variantPath;
        }
    }
    foreach ($paths as $imagePath) {
        if (is_file($imagePath) && !unlink($imagePath)) {
            error_log('Unable to remove an unreferenced product image upload.');
        }
    }
}

function audit_log(string $event, array $context = []): void {
    global $user, $pdo;
    $entry = [
        'time' => gmdate(DATE_ATOM),
        'event' => $event,
        'actor_id' => (int)($user['id'] ?? 0),
        'context' => $context,
    ];
    $contextJson = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($pdo instanceof PDO && $contextJson !== false) {
        try {
            $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_user_id,event,context_json) VALUES (?,?,?)');
            $stmt->execute([(int)($user['id'] ?? 0) ?: null, substr($event, 0, 100), $contextJson]);
        } catch (Throwable $e) {
            error_log('Persistent audit log write failed: ' . $e->getMessage());
        }
    }
    error_log('[AUDIT] ' . json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
}

function neutralize_csv_formula_values(array $row): array {
    foreach ($row as $index => $value) {
        if (is_string($value) && preg_match('/^(?:[\x00-\x20]*[=+\-@]|[\x09-\x0D])/', $value) === 1) {
            $row[$index] = "'" . $value;
        }
    }
    return $row;
}

function manage_coupon(PDO $pdo, array $user, ?int $vendorId, string $action): void {
    $role = (string)($user['role'] ?? '');
    $isAdmin = admin_panel_can($user, 'manage_coupons');
    if (!$isAdmin && ($role !== 'seller' || $vendorId === null)) {
        throw new RuntimeException('Your account cannot manage coupons.');
    }

    $couponId = filter_var($_POST['coupon_id'] ?? null, FILTER_VALIDATE_INT);
    if ($action !== 'create_coupon' && ($couponId === false || $couponId < 1)) {
        throw new InvalidArgumentException('Choose a valid coupon.');
    }

    if (!in_array($action, ['deactivate_coupon', 'activate_coupon'], true)) {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $discountType = (string)($_POST['discount_type'] ?? '');
        $discountValue = filter_var($_POST['discount_value'] ?? null, FILTER_VALIDATE_FLOAT);
        $minOrder = filter_var($_POST['min_order'] ?? '0', FILTER_VALIDATE_FLOAT);
        $maxDiscountInput = trim((string)($_POST['max_discount'] ?? ''));
        $maxDiscount = $maxDiscountInput === '' ? null : filter_var($maxDiscountInput, FILTER_VALIDATE_FLOAT);
        $startsOn = trim((string)($_POST['starts_on'] ?? ''));
        $expiresOn = trim((string)($_POST['expires_on'] ?? ''));
        $usageLimitInput = trim((string)($_POST['usage_limit'] ?? ''));
        $usageLimit = $usageLimitInput === '' ? null : filter_var($usageLimitInput, FILTER_VALIDATE_INT);

        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/D', $code)
            || !in_array($discountType, ['fixed', 'percent'], true)
            || $discountValue === false || $discountValue <= 0
            || ($discountType === 'percent' && $discountValue > 100)
            || $discountValue > 99999999.99
            || $minOrder === false || $minOrder < 0 || $minOrder > 99999999.99
            || ($maxDiscountInput !== '' && ($maxDiscount === false || $maxDiscount <= 0 || $maxDiscount > 99999999.99))
            || ($usageLimitInput !== '' && ($usageLimit === false || $usageLimit < 1))) {
            throw new InvalidArgumentException('Enter a unique 3–40 character coupon code and valid discount limits.');
        }

        $parseCouponDate = static function (string $value): ?string {
            if ($value === '') {
                return null;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
                throw new InvalidArgumentException('Enter valid coupon start and expiry dates.');
            }
            return $value;
        };
        $startsOn = $parseCouponDate($startsOn);
        $expiresOn = $parseCouponDate($expiresOn);
        if ($startsOn !== null && $expiresOn !== null && $startsOn > $expiresOn) {
            throw new InvalidArgumentException('Coupon expiry must be on or after its start date.');
        }
    }

    if ($action === 'create_coupon') {
        $stmt = $pdo->prepare('INSERT INTO coupons (owner_user_id,vendor_id,code,discount_type,discount_value,min_order,max_discount,starts_on,expires_on,usage_limit) VALUES (?,?,?,?,?,?,?,?,?,?)');
        try {
            $stmt->execute([
                (int)$user['id'],
                $isAdmin ? null : $vendorId,
                $code,
                $discountType,
                $discountValue,
                $minOrder,
                $maxDiscount,
                $startsOn,
                $expiresOn,
                $usageLimit,
            ]);
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException('That coupon code is already in use.');
            }
            throw $e;
        }
        audit_log('coupon_created', ['coupon_id' => (int)$pdo->lastInsertId()]);
        return;
    }

    $couponStmt = $pdo->prepare('SELECT id,owner_user_id,vendor_id FROM coupons WHERE id=? FOR UPDATE');
    $couponStmt->execute([$couponId]);
    $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);
    if (!$coupon) {
        throw new RuntimeException('Coupon was not found.');
    }
    if (!$isAdmin && ((int)$coupon['owner_user_id'] !== (int)$user['id'] || (int)$coupon['vendor_id'] !== $vendorId)) {
        throw new RuntimeException('You can only manage coupons created for your store.');
    }

    if ($action === 'deactivate_coupon') {
        $stmt = $pdo->prepare('UPDATE coupons SET is_active=0 WHERE id=?');
        $stmt->execute([$couponId]);
        audit_log('coupon_deactivated', ['coupon_id' => (int)$couponId]);
        return;
    }
    if ($action === 'activate_coupon') {
        $stmt = $pdo->prepare('UPDATE coupons SET is_active=1 WHERE id=?');
        $stmt->execute([$couponId]);
        audit_log('coupon_activated', ['coupon_id' => (int)$couponId]);
        return;
    }

    $stmt = $pdo->prepare('UPDATE coupons SET code=?,discount_type=?,discount_value=?,min_order=?,max_discount=?,starts_on=?,expires_on=?,usage_limit=? WHERE id=?');
    try {
        $stmt->execute([$code, $discountType, $discountValue, $minOrder, $maxDiscount, $startsOn, $expiresOn, $usageLimit, $couponId]);
    } catch (PDOException $e) {
        if ((string)$e->getCode() === '23000') {
            throw new RuntimeException('That coupon code is already in use.');
        }
        throw $e;
    }
    audit_log('coupon_updated', ['coupon_id' => (int)$couponId]);
}

function manage_homepage_banner(PDO $pdo, array $user, string $action): void {
    if (!admin_panel_can($user, 'manage_banners')) {
        throw new RuntimeException('Only administrators can manage homepage banners.');
    }
    if (in_array($action, ['create_banner', 'update_banner'], true)) {
        $title = trim((string)($_POST['title'] ?? ''));
        $imageUrl = trim((string)($_POST['image_url'] ?? ''));
        $linkUrl = trim((string)($_POST['link_url'] ?? ''));
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $imageScheme = strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME));
        $linkScheme = strtolower((string)parse_url($linkUrl, PHP_URL_SCHEME));
        $validLink = $linkUrl === ''
            || (in_array($linkScheme, ['http', 'https'], true) && filter_var($linkUrl, FILTER_VALIDATE_URL) && parse_url($linkUrl, PHP_URL_USER) === null && parse_url($linkUrl, PHP_URL_PASS) === null)
            || (str_starts_with($linkUrl, '/') && !str_starts_with($linkUrl, '//') && !str_contains($linkUrl, '\\') && !preg_match('/[\x00-\x20]/', $linkUrl));
        if ($title === '' || strlen($title) > 160 || strlen($imageUrl) > 2048
            || !filter_var($imageUrl, FILTER_VALIDATE_URL) || !in_array($imageScheme, ['http', 'https'], true)
            || strlen($linkUrl) > 2048 || !$validLink
            || $sortOrder === false || $sortOrder < 0 || $sortOrder > 4294967295) {
            throw new InvalidArgumentException('Enter a title, an HTTP(S) image URL, an optional safe link, and a valid display order.');
        }
        if ($action === 'create_banner') {
            $stmt = $pdo->prepare('INSERT INTO homepage_banners (title,image_url,link_url,sort_order,created_by_user_id) VALUES (?,?,?,?,?)');
            $stmt->execute([$title, $imageUrl, $linkUrl !== '' ? $linkUrl : null, $sortOrder, (int)$user['id']]);
            audit_log('homepage_banner_created', ['banner_id' => (int)$pdo->lastInsertId()]);
            return;
        }
        $bannerId = filter_var($_POST['banner_id'] ?? null, FILTER_VALIDATE_INT);
        if ($bannerId === false || $bannerId < 1) {
            throw new InvalidArgumentException('Choose a valid homepage banner.');
        }
        $stmt = $pdo->prepare('UPDATE homepage_banners SET title=?,image_url=?,link_url=?,sort_order=? WHERE id=?');
        $stmt->execute([$title, $imageUrl, $linkUrl !== '' ? $linkUrl : null, $sortOrder, $bannerId]);
        if ($stmt->rowCount() !== 1) {
            $existsStmt = $pdo->prepare('SELECT id FROM homepage_banners WHERE id=?');
            $existsStmt->execute([$bannerId]);
            if (!$existsStmt->fetchColumn()) {
                throw new RuntimeException('Homepage banner was not found.');
            }
        }
        audit_log('homepage_banner_updated', ['banner_id' => $bannerId]);
        return;
    }

    $bannerId = filter_var($_POST['banner_id'] ?? null, FILTER_VALIDATE_INT);
    if ($bannerId === false || $bannerId < 1) {
        throw new InvalidArgumentException('Choose a valid homepage banner.');
    }
    if ($action === 'toggle_banner') {
        $stmt = $pdo->prepare('UPDATE homepage_banners SET is_active=IF(is_active=1,0,1) WHERE id=?');
        $stmt->execute([$bannerId]);
    } elseif ($action === 'delete_banner') {
        $stmt = $pdo->prepare('DELETE FROM homepage_banners WHERE id=?');
        $stmt->execute([$bannerId]);
    } else {
        throw new InvalidArgumentException('Choose a valid banner action.');
    }
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Homepage banner was not found or was unchanged.');
    }
    audit_log('homepage_banner_changed', ['banner_id' => $bannerId, 'action' => $action]);
}

function product_import_resolve_public_host(string $host): ?string {
    $host = strtolower($host);
    if ($host === '' || str_ends_with($host, '.') || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
        return null;
    }

    $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return filter_var($host, FILTER_VALIDATE_IP, $flags) !== false && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            ? $host
            : null;
    }
    if (preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/D', $host) !== 1) {
        return null;
    }

    $addresses = gethostbynamel($host);
    if (!$addresses) {
        return null;
    }
    foreach ($addresses as $address) {
        if (filter_var($address, FILTER_VALIDATE_IP, $flags) === false) {
            return null;
        }
    }
    return $addresses[0];
}

function product_import_validate_url(string $url, bool $requireHttps = true): array {
    $parts = parse_url($url);
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false
        || !is_array($parts) || !in_array($scheme, $requireHttps ? ['https'] : ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass'])
        || (isset($parts['port']) && (int)$parts['port'] !== 443)
        || preg_match('/[\x00-\x20\x7f]/', $url) === 1) {
        throw new InvalidArgumentException('Use a valid public HTTPS product or image URL without credentials or a custom port.');
    }
    $host = (string)($parts['host'] ?? '');
    $address = product_import_resolve_public_host($host);
    if ($address === null) {
        throw new InvalidArgumentException('That URL does not resolve to a public address. Use a public product page or enter the product manually.');
    }
    return ['parts' => $parts, 'host' => strtolower($host), 'address' => $address];
}

function product_import_resolve_url(string $baseUrl, string $reference): string {
    $reference = trim($reference);
    if ($reference === '' || preg_match('/[\x00-\x20\x7f]/', $reference) === 1) {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $reference) === 1) {
        return $reference;
    }
    $base = parse_url($baseUrl);
    if (!is_array($base) || empty($base['scheme']) || empty($base['host'])) {
        return '';
    }
    $origin = strtolower((string)$base['scheme']) . '://' . $base['host'] . (isset($base['port']) ? ':' . (int)$base['port'] : '');
    if (str_starts_with($reference, '//')) {
        return strtolower((string)$base['scheme']) . ':' . $reference;
    }
    if (str_starts_with($reference, '?')) {
        return $origin . (string)($base['path'] ?? '/') . $reference;
    }
    if (str_starts_with($reference, '#')) {
        return '';
    }
    $path = str_starts_with($reference, '/')
        ? $reference
        : rtrim(dirname((string)($base['path'] ?? '/')), '/') . '/' . $reference;
    $segments = [];
    foreach (explode('/', $path) as $segment) {
        if ($segment === '' || $segment === '.') {
            continue;
        }
        if ($segment === '..') {
            array_pop($segments);
            continue;
        }
        $segments[] = $segment;
    }
    $resolvedPath = '/' . implode('/', $segments);
    $query = parse_url($reference, PHP_URL_QUERY);
    return $origin . $resolvedPath . ($query !== null ? '?' . $query : '');
}

function product_import_fetch_html(string $url): string {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Automatic import is unavailable on this server. Use the manual product form below.');
    }
    $target = product_import_validate_url($url);
    $handle = curl_init($url);
    if ($handle === false) {
        throw new RuntimeException('The product page could not be opened. Enter its details manually.');
    }

    $body = '';
    $maxBytes = 1048576;
    $options = [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROXY => '',
        CURLOPT_USERAGENT => 'AlienEnterpriseProductImporter/1.0',
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ];
    if (filter_var($target['host'], FILTER_VALIDATE_IP) === false) {
        $options[CURLOPT_RESOLVE] = [$target['host'] . ':443:' . $target['address']];
    }
    curl_setopt_array($handle, $options);
    $requestResult = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $contentType = strtolower((string)curl_getinfo($handle, CURLINFO_CONTENT_TYPE));
    $curlError = curl_error($handle);
    curl_close($handle);

    if ($requestResult === false || strlen($body) > $maxBytes) {
        throw new RuntimeException('The page could not be fetched safely. Enter the product details manually.');
    }
    if (in_array($status, [401, 403, 429], true)) {
        throw new RuntimeException('This site blocks automated access. No bypass was attempted; enter the product details manually.');
    }
    if ($status >= 300 && $status < 400) {
        throw new RuntimeException('This page redirects to another address. For safety, automatic redirects are not followed; enter the product details manually.');
    }
    if ($status !== 200 || ($contentType !== '' && !str_contains($contentType, 'text/html') && !str_contains($contentType, 'application/xhtml+xml'))) {
        throw new RuntimeException('The URL did not return a readable product page. Enter the product details manually.');
    }
    if (trim($body) === '') {
        throw new RuntimeException($curlError !== '' ? 'The product page returned no readable content. Enter the details manually.' : 'The product page is empty. Enter the details manually.');
    }
    return $body;
}

function product_import_parse_metadata(string $url, string $html): array {
    if (!class_exists(DOMDocument::class)) {
        throw new RuntimeException('HTML parsing is unavailable on this server. Enter the product details manually.');
    }
    $previousLibxmlSetting = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $loaded = $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previousLibxmlSetting);
    if (!$loaded) {
        throw new RuntimeException('The product page could not be parsed. Enter the product details manually.');
    }

    $metadata = [];
    $images = [];
    foreach ($document->getElementsByTagName('meta') as $meta) {
        $key = strtolower(trim($meta->getAttribute('property') ?: $meta->getAttribute('name') ?: $meta->getAttribute('itemprop')));
        $value = trim($meta->getAttribute('content'));
        if ($key !== '' && $value !== '') {
            $metadata[$key] = $value;
        }
    }

    $jsonProducts = [];
    $walkJson = static function ($node, int $depth = 0) use (&$walkJson, &$jsonProducts): void {
        if (!is_array($node) || $depth > 32) {
            return;
        }
        $types = $node['@type'] ?? [];
        $types = is_array($types) ? $types : [$types];
        foreach ($types as $type) {
            if (is_string($type) && strtolower((string)basename(str_replace('#', '/', rtrim($type, '/')))) === 'product') {
                $jsonProducts[] = $node;
                break;
            }
        }
        foreach ($node as $value) {
            if (is_array($value)) {
                $walkJson($value, $depth + 1);
            }
        }
    };
    foreach ($document->getElementsByTagName('script') as $script) {
        if (strtolower(trim($script->getAttribute('type'))) !== 'application/ld+json') {
            continue;
        }
        $decoded = json_decode($script->textContent, true);
        if (is_array($decoded)) {
            $walkJson($decoded);
        }
    }
    $product = $jsonProducts[0] ?? [];
    $plainText = static function ($value, int $maxLength): string {
        if (!is_string($value)) {
            return '';
        }
        $value = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        return function_exists('mb_substr') ? mb_substr($value, 0, $maxLength, 'UTF-8') : substr($value, 0, $maxLength);
    };
    $title = $plainText($product['name'] ?? $metadata['og:title'] ?? $metadata['twitter:title'] ?? '', 180);
    if ($title === '') {
        $headings = $document->getElementsByTagName('h1');
        $title = $plainText($headings->length ? $headings->item(0)->textContent : '', 180);
    }
    if ($title === '') {
        $title = $plainText($document->getElementsByTagName('title')->item(0)?->textContent ?? '', 180);
    }
    $longDescription = $plainText($product['description'] ?? $metadata['og:description'] ?? $metadata['description'] ?? $metadata['twitter:description'] ?? '', 65535);
    $shortDescription = $plainText($metadata['og:description'] ?? $metadata['description'] ?? $metadata['twitter:description'] ?? $longDescription, 500);

    $currency = strtoupper((string)($metadata['product:price:currency'] ?? $metadata['og:price:currency'] ?? ''));
    $parseMoney = static function ($value): ?float {
        if (is_array($value)) {
            $value = $value['value'] ?? $value['price'] ?? null;
        }
        if (!is_scalar($value)) {
            return null;
        }
        $normalized = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string)$value));
        if (!is_string($normalized) || $normalized === '' || !is_numeric($normalized)) {
            return null;
        }
        $amount = (float)$normalized;
        return $amount > 0 && $amount <= 99999999.99 ? round($amount, 2) : null;
    };
    $price = $parseMoney($metadata['product:price:amount'] ?? $metadata['og:price:amount'] ?? null);
    $mrp = $parseMoney($metadata['product:original_price:amount'] ?? $metadata['product:price:original_amount'] ?? $metadata['product:mrp'] ?? null);
    $offers = $product['offers'] ?? [];
    $offers = is_array($offers) ? $offers : [];
    if (isset($offers[0]) && is_array($offers[0])) {
        $offers = $offers[0];
    }
    if ($currency === '' && isset($offers['priceCurrency'])) {
        $currency = strtoupper((string)$offers['priceCurrency']);
    }
    if ($price === null) {
        $price = $parseMoney($offers['price'] ?? $offers['lowPrice'] ?? null);
    }
    $priceSpecification = $offers['priceSpecification'] ?? $product['priceSpecification'] ?? [];
    if (is_array($priceSpecification) && isset($priceSpecification['price'])) {
        $priceSpecification = [$priceSpecification];
    }
    foreach (is_array($priceSpecification) ? $priceSpecification : [] as $specification) {
        if (!is_array($specification)) {
            continue;
        }
        $label = strtolower((string)($specification['name'] ?? $specification['priceType'] ?? ''));
        if (str_contains($label, 'mrp') || str_contains($label, 'retail') || str_contains($label, 'list')) {
            $mrp = $parseMoney($specification['price'] ?? null);
            break;
        }
    }
    if ($currency !== '' && $currency !== 'INR') {
        $price = null;
        $mrp = null;
    }

    $brandValue = $product['brand'] ?? '';
    $brand = is_array($brandValue) ? ($brandValue['name'] ?? '') : $brandValue;
    $brand = $plainText(is_string($brand) ? $brand : '', 100);
    $rawImages = $product['image'] ?? [];
    if (is_array($rawImages) && (isset($rawImages['url']) || isset($rawImages['contentUrl']))) {
        $rawImages = [$rawImages];
    } else {
        $rawImages = is_array($rawImages) ? $rawImages : [$rawImages];
    }
    foreach (['og:image', 'twitter:image'] as $imageKey) {
        if (!empty($metadata[$imageKey])) {
            $rawImages[] = $metadata[$imageKey];
        }
    }
    foreach ($rawImages as $rawImage) {
        if (is_array($rawImage)) {
            $rawImage = $rawImage['url'] ?? $rawImage['contentUrl'] ?? '';
        }
        if (!is_string($rawImage)) {
            continue;
        }
        $imageUrl = product_import_resolve_url($url, $rawImage);
        try {
            product_import_validate_url($imageUrl);
        } catch (InvalidArgumentException) {
            continue;
        }
        if (!in_array($imageUrl, $images, true)) {
            $images[] = $imageUrl;
        }
        if (count($images) >= 8) {
            break;
        }
    }

    return [
        'source_url' => $url,
        'name' => $title,
        'brand' => $brand,
        'category' => '',
        'unit' => '',
        'short_description' => $shortDescription,
        'long_description' => $longDescription,
        'price' => $price === null ? '' : number_format($price, 2, '.', ''),
        'mrp' => $mrp === null ? '' : number_format($mrp, 2, '.', ''),
        'discount_percent' => $price !== null && $mrp !== null && $mrp > $price ? number_format((($mrp - $price) / $mrp) * 100, 2, '.', '') : '0',
        'image_url' => $images[0] ?? '',
        'image_urls' => implode("\n", $images),
        'image_license' => '',
        'currency' => $currency,
    ];
}

function create_seller_product_from_url_import(PDO $pdo, int $vendorId, array $input): int {
    if ((string)($input['confirm_product_rights'] ?? '') !== '1') {
        throw new InvalidArgumentException('Confirm that you may use the product details and image before submitting.');
    }

    $name = trim((string)($input['name'] ?? ''));
    $brand = trim((string)($input['brand'] ?? ''));
    $sku = trim((string)($input['sku'] ?? ''));
    $category = trim((string)($input['category'] ?? ''));
    $unit = trim((string)($input['unit'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $price = filter_var(trim((string)($input['price'] ?? '')), FILTER_VALIDATE_FLOAT);
    $mrpInput = trim((string)($input['mrp'] ?? ''));
    $mrp = $mrpInput === '' ? null : filter_var($mrpInput, FILTER_VALIDATE_FLOAT);
    $stock = filter_var(trim((string)($input['stock'] ?? '')), FILTER_VALIDATE_INT);
    $imageUrl = trim((string)($input['image'] ?? $input['image_url'] ?? ''));
    $sourceUrl = trim((string)($input['product_source_url'] ?? ''));
    $compliance = normalize_product_compliance_fields($input);
    $nutrition = normalize_product_nutrition_fields($input);
    $richAttributes = normalize_product_rich_attributes($input);
    $imageGallery = normalize_product_image_gallery((string)($input['image_gallery_urls'] ?? ''), $imageUrl);

    if ($name === '' || strlen($name) > 180 || strlen($brand) > 100
        || ($sku !== '' && (strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9._-]+$/', $sku)))
        || $category === '' || strlen($category) > 80 || $unit === '' || strlen($unit) > 30
        || strlen($description) > 65535 || $price === false || !is_finite((float)$price) || $price <= 0 || $price > 99999999.99
        || ($mrp !== null && ($mrp === false || !is_finite((float)$mrp) || $mrp < $price || $mrp > 99999999.99))
        || $stock === false || $stock < 0 || $stock > 4294967295) {
        throw new InvalidArgumentException('Enter a product name, category, pack size, valid selling price, and non-negative stock.');
    }
    product_import_validate_url($sourceUrl);
    validate_product_image_reference($imageUrl);

    $pdo->beginTransaction();
    try {
        $vendorLock = $pdo->prepare("SELECT id FROM vendors WHERE id=? AND status='approved' FOR UPDATE");
        $vendorLock->execute([$vendorId]);
        if (!$vendorLock->fetchColumn()) {
            throw new RuntimeException('Your approved store could not be verified.');
        }
        if ($sku !== '') {
            $skuCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND sku=? AND status<>'deleted' LIMIT 1 FOR UPDATE");
            $skuCheck->execute([$vendorId, $sku]);
            if ($skuCheck->fetchColumn()) {
                throw new InvalidArgumentException('This SKU is already used by another product in your store.');
            }
        }
        if ($compliance['barcode_number'] !== null) {
            $barcodeCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND barcode_number=? AND status<>'deleted' LIMIT 1 FOR UPDATE");
            $barcodeCheck->execute([$vendorId, $compliance['barcode_number']]);
            if ($barcodeCheck->fetchColumn()) {
                throw new InvalidArgumentException('This barcode is already used by another product in your store.');
            }
        }

        $slugBase = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $slug = ($slugBase !== '' ? $slugBase : 'product') . '-' . bin2hex(random_bytes(4));
        $insertColumns = [
            'vendor_id', 'master_catalog_id', 'name', 'slug', 'sku', 'barcode_number', 'category',
            'description', 'price', 'mrp', 'stock', 'unit', 'image_url', 'image_gallery_json', 'brand',
            'hsn_code', 'expiry_date', 'manufacturing_date', 'batch_number', 'country_of_origin',
            'ingredients', 'allergen_information', 'storage_instructions',
            'nutrition_basis', 'serving_size', 'energy_kcal', 'protein_g', 'carbohydrate_g',
            'total_sugars_g', 'total_fat_g', 'saturated_fat_g', 'sodium_mg',
        ];
        $insert = $pdo->prepare(
            'INSERT INTO products (' . implode(',', $insertColumns) . ",status) VALUES ("
            . implode(',', array_fill(0, count($insertColumns), '?')) . ",'pending')"
        );
        $insert->execute(array_merge([
            $vendorId,
            null,
            $name,
            $slug,
            $sku !== '' ? $sku : null,
            $compliance['barcode_number'],
            $category,
            $description,
            $price,
            $mrp,
            $stock,
            $unit,
            $imageUrl !== '' ? $imageUrl : null,
            $imageGallery,
            $brand !== '' ? $brand : null,
            $compliance['hsn_code'],
            $compliance['expiry_date'],
            $compliance['manufacturing_date'],
            $compliance['batch_number'],
            $compliance['country_of_origin'],
        ], array_values($richAttributes), array_values($nutrition)));
        $productId = (int)$pdo->lastInsertId();
        $pdo->commit();
        return $productId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function import_master_catalog_draft(PDO $pdo, array $user, array $input): int {
    if (!admin_panel_can($user, 'manage_catalog')) {
        throw new RuntimeException('Only authorized Admin staff can import product details.');
    }
    $name = trim((string)($input['name'] ?? ''));
    $brand = trim((string)($input['brand'] ?? ''));
    $category = trim((string)($input['category'] ?? ''));
    $unit = trim((string)($input['unit'] ?? ''));
    $shortDescription = trim((string)($input['short_description'] ?? ''));
    $description = trim((string)($input['long_description'] ?? ''));
    $suggestedPrice = filter_var($input['suggested_price'] ?? null, FILTER_VALIDATE_FLOAT);
    $mrp = filter_var($input['mrp'] ?? null, FILTER_VALIDATE_FLOAT);
    $discountPercent = filter_var($input['discount_percent'] ?? null, FILTER_VALIDATE_FLOAT);
    $sourceUrl = trim((string)($input['product_source_url'] ?? ''));
    $imageUrl = trim((string)($input['image_url'] ?? ''));
    $imageLicense = trim((string)($input['image_license'] ?? ''));
    if ($name === '' || strlen($name) > 180 || strlen($brand) > 100
        || !in_array($category, grocery_categories(), true) || $unit === '' || strlen($unit) > 30
        || strlen($shortDescription) > 500 || strlen($description) > 65535
        || ($shortDescription === '' && $description === '')
        || $suggestedPrice === false || $suggestedPrice <= 0 || $suggestedPrice > 99999999.99
        || $mrp === false || $mrp < $suggestedPrice || $mrp > 99999999.99
        || $discountPercent === false || $discountPercent < 0 || $discountPercent > 100
        || strlen($imageLicense) > 255) {
        throw new InvalidArgumentException('Complete the product name, category, pack size, descriptions, selling price, and MRP before saving.');
    }
    $expectedDiscountPercent = round((($mrp - $suggestedPrice) / $mrp) * 100, 2);
    if (abs(round($discountPercent, 2) - $expectedDiscountPercent) > 0.001) {
        throw new InvalidArgumentException('The discount percentage must match the MRP and selling price shown.');
    }
    product_import_validate_url($sourceUrl);
    if ($imageUrl !== '') {
        product_import_validate_url($imageUrl);
    }

    $images = [];
    foreach (preg_split('/\R/', (string)($input['image_urls'] ?? '')) ?: [] as $candidate) {
        $candidate = trim($candidate);
        if ($candidate === '' || in_array($candidate, $images, true)) {
            continue;
        }
        product_import_validate_url($candidate);
        $images[] = $candidate;
        if (count($images) > 8) {
            throw new InvalidArgumentException('Use at most eight product image URLs.');
        }
    }
    if ($imageUrl !== '' && !in_array($imageUrl, $images, true)) {
        array_unshift($images, $imageUrl);
    }
    $images = array_slice($images, 0, 8);
    if ($imageUrl === '' && $images) {
        $imageUrl = $images[0];
    }
    $description = $description !== '' ? $description : $shortDescription;
    $imageGallery = $images ? json_encode($images, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null;

    $stmt = $pdo->prepare('INSERT INTO master_product_catalog (name,brand,category,short_description,description,image_gallery_json,unit,suggested_price,mrp,image_url,product_source_url,image_source_url,image_license,is_active,created_by_user_id,updated_by_user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?)');
    $stmt->execute([
        $name,
        $brand !== '' ? $brand : null,
        $category,
        $shortDescription,
        $description,
        $imageGallery,
        $unit,
        $suggestedPrice,
        $mrp,
        $imageUrl !== '' ? $imageUrl : null,
        $sourceUrl,
        $imageUrl !== '' ? $sourceUrl : null,
        $imageLicense !== '' ? $imageLicense : null,
        (int)$user['id'],
        (int)$user['id'],
    ]);
    $catalogId = (int)$pdo->lastInsertId();
    audit_log('product_url_imported_as_catalog_draft', ['catalog_id' => $catalogId, 'source_host' => (string)parse_url($sourceUrl, PHP_URL_HOST)]);
    return $catalogId;
}

function manage_master_catalog_item(PDO $pdo, array $user, string $action): void {
    if (!admin_panel_can($user, 'manage_catalog')) {
        throw new RuntimeException('Only administrators can manage the master product catalog.');
    }
    if (!in_array($action, ['create_master_catalog_item', 'update_master_catalog_item', 'toggle_master_catalog_item'], true)) {
        throw new InvalidArgumentException('Choose a valid master catalog action.');
    }

    $catalogId = null;
    if ($action !== 'create_master_catalog_item') {
        $catalogId = filter_var($_POST['catalog_id'] ?? null, FILTER_VALIDATE_INT);
        if ($catalogId === false || $catalogId < 1) {
            throw new InvalidArgumentException('Choose a valid master catalog item.');
        }
    }

    if ($action === 'toggle_master_catalog_item') {
        $stmt = $pdo->prepare('SELECT is_active,image_url,product_source_url,image_source_url,image_license FROM master_product_catalog WHERE id=?');
        $stmt->execute([$catalogId]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            throw new RuntimeException('Master catalog item was not found.');
        }
        $nextActive = (int)$item['is_active'] === 0;
        if ($nextActive) {
            $imageUrl = trim((string)($item['image_url'] ?? ''));
            $productSource = trim((string)($item['product_source_url'] ?? ''));
            $imageSource = trim((string)($item['image_source_url'] ?? ''));
            $imageLicense = trim((string)($item['image_license'] ?? ''));
            $imageScheme = strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME));
            $sourceScheme = strtolower((string)parse_url($productSource, PHP_URL_SCHEME));
            $imageSourceScheme = strtolower((string)parse_url($imageSource, PHP_URL_SCHEME));
            if ($imageUrl === '' || ($imageScheme !== '' && $imageScheme !== 'https')
                || !filter_var($productSource, FILTER_VALIDATE_URL) || $sourceScheme !== 'https'
                || !filter_var($imageSource, FILTER_VALIDATE_URL) || $imageSourceScheme !== 'https'
                || $imageLicense === '') {
                throw new InvalidArgumentException('Before activation, add a product source, matching image, image source, and license/permission note.');
            }
            validate_product_image_reference($imageUrl);
        }
        $update = $pdo->prepare('UPDATE master_product_catalog SET is_active=?,updated_by_user_id=? WHERE id=?');
        $update->execute([$nextActive ? 1 : 0, (int)$user['id'], $catalogId]);
        audit_log($nextActive ? 'master_catalog_item_activated' : 'master_catalog_item_deactivated', ['catalog_id' => $catalogId]);
        return;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $brand = trim((string)($_POST['brand'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $shortDescription = trim((string)($_POST['short_description'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $unit = trim((string)($_POST['unit'] ?? ''));
    $suggestedPrice = filter_var($_POST['suggested_price'] ?? null, FILTER_VALIDATE_FLOAT);
    $mrp = filter_var($_POST['mrp'] ?? null, FILTER_VALIDATE_FLOAT);
    $imageUrl = trim((string)($_POST['image_url'] ?? ''));
    $imageUrls = [];
    foreach (preg_split('/\R/', (string)($_POST['image_urls'] ?? '')) ?: [] as $candidate) {
        $candidate = trim($candidate);
        if ($candidate === '' || in_array($candidate, $imageUrls, true)) {
            continue;
        }
        product_import_validate_url($candidate);
        $imageUrls[] = $candidate;
        if (count($imageUrls) > 8) {
            throw new InvalidArgumentException('Use at most eight product image URLs.');
        }
    }
    if ($imageUrl !== '' && filter_var($imageUrl, FILTER_VALIDATE_URL) !== false
        && strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME)) === 'https'
        && !in_array($imageUrl, $imageUrls, true)) {
        array_unshift($imageUrls, $imageUrl);
    }
    $imageGallery = $imageUrls ? json_encode(array_slice($imageUrls, 0, 8), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null;
    $productSource = trim((string)($_POST['product_source_url'] ?? ''));
    $imageSource = trim((string)($_POST['image_source_url'] ?? ''));
    $imageLicense = trim((string)($_POST['image_license'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $isHttpsSource = static function (string $url): bool {
        $parts = parse_url($url);
        return strlen($url) <= 2048
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && is_array($parts)
            && strtolower((string)($parts['scheme'] ?? '')) === 'https'
            && !isset($parts['user'])
            && !isset($parts['pass']);
    };

    if ($name === '' || strlen($name) > 180 || strlen($brand) > 100 || !in_array($category, grocery_categories(), true)
        || strlen($shortDescription) > 500 || $description === '' || strlen($description) > 65535 || $unit === '' || strlen($unit) > 30
        || $suggestedPrice === false || $suggestedPrice <= 0 || $suggestedPrice > 99999999.99
        || $mrp === false || $mrp < $suggestedPrice || $mrp > 99999999.99
        || strlen($imageUrl) > 2048 || strlen($imageLicense) > 255
        || ($productSource !== '' && !$isHttpsSource($productSource))
        || ($imageSource !== '' && !$isHttpsSource($imageSource))) {
        throw new InvalidArgumentException('Enter valid product details, prices, and HTTPS source links.');
    }
    validate_product_image_reference($imageUrl);
    $imageScheme = strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME));
    if ($imageScheme !== '' && $imageScheme !== 'https') {
        throw new InvalidArgumentException('Master catalog image URLs must use HTTPS.');
    }
    if ($isActive && ($imageUrl === '' || !$isHttpsSource($productSource) || !$isHttpsSource($imageSource) || $imageLicense === '')) {
        throw new InvalidArgumentException('Before activation, add a product source, matching image, image source, and license/permission note.');
    }

    if ($action === 'create_master_catalog_item') {
        $stmt = $pdo->prepare('INSERT INTO master_product_catalog (name,brand,category,short_description,description,image_gallery_json,unit,suggested_price,mrp,image_url,product_source_url,image_source_url,image_license,is_active,created_by_user_id,updated_by_user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$name, $brand !== '' ? $brand : null, $category, $shortDescription, $description, $imageGallery, $unit, $suggestedPrice, $mrp, $imageUrl !== '' ? $imageUrl : null, $productSource !== '' ? $productSource : null, $imageSource !== '' ? $imageSource : null, $imageLicense !== '' ? $imageLicense : null, $isActive, (int)$user['id'], (int)$user['id']]);
        audit_log('master_catalog_item_created', ['catalog_id' => (int)$pdo->lastInsertId(), 'active' => (bool)$isActive]);
        return;
    }

    $stmt = $pdo->prepare('UPDATE master_product_catalog SET name=?,brand=?,category=?,short_description=?,description=?,image_gallery_json=?,unit=?,suggested_price=?,mrp=?,image_url=?,product_source_url=?,image_source_url=?,image_license=?,is_active=?,updated_by_user_id=? WHERE id=?');
    $stmt->execute([$name, $brand !== '' ? $brand : null, $category, $shortDescription, $description, $imageGallery, $unit, $suggestedPrice, $mrp, $imageUrl !== '' ? $imageUrl : null, $productSource !== '' ? $productSource : null, $imageSource !== '' ? $imageSource : null, $imageLicense !== '' ? $imageLicense : null, $isActive, (int)$user['id'], $catalogId]);
    if ($stmt->rowCount() !== 1) {
        $exists = $pdo->prepare('SELECT id FROM master_product_catalog WHERE id=?');
        $exists->execute([$catalogId]);
        if (!$exists->fetchColumn()) {
            throw new RuntimeException('Master catalog item was not found.');
        }
    }
    audit_log('master_catalog_item_updated', ['catalog_id' => $catalogId, 'active' => (bool)$isActive]);
}

function manage_admin_product(PDO $pdo, array $user, string $action, array $input, ?array $imageUpload = null): int {
    if (!admin_panel_can($user, 'manage_products') || !in_array($action, ['create_admin_product', 'edit_admin_product'], true)) {
        throw new RuntimeException('You are not allowed to manage marketplace products.');
    }

    $isCreate = $action === 'create_admin_product';
    $productId = $isCreate ? 0 : filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$isCreate && ($productId === false || $productId < 1)) {
        throw new InvalidArgumentException('Choose a valid product.');
    }
    $catalogIdInput = trim((string)($input['master_catalog_id'] ?? ''));
    $catalogId = $catalogIdInput === '' ? null : filter_var($catalogIdInput, FILTER_VALIDATE_INT);
    if ($catalogId === false || ($catalogId !== null && $catalogId < 1)) {
        throw new InvalidArgumentException('Choose a valid master catalog item.');
    }
    $catalogItem = $catalogId !== null ? active_master_catalog_item($pdo, (int)$catalogId) : null;
    $name = $catalogItem['name'] ?? trim((string)($input['name'] ?? ''));
    $brand = trim((string)($input['brand'] ?? ''));
    $sku = trim((string)($input['sku'] ?? ''));
    $category = $catalogItem['category'] ?? trim((string)($input['category'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    if ($description === '' && $catalogItem) {
        $description = (string)$catalogItem['description'];
    }
    $priceInput = trim((string)($input['price'] ?? ''));
    $price = $priceInput === '' && $catalogItem
        ? (float)$catalogItem['suggested_price']
        : filter_var($priceInput, FILTER_VALIDATE_FLOAT);
    $mrpInput = trim((string)($input['mrp'] ?? ''));
    $mrp = $catalogItem
        ? (float)$catalogItem['mrp']
        : ($mrpInput === '' ? null : filter_var($mrpInput, FILTER_VALIDATE_FLOAT));
    $stock = filter_var(trim((string)($input['stock'] ?? '')), FILTER_VALIDATE_INT);
    $unit = $catalogItem['unit'] ?? trim((string)($input['unit'] ?? ''));
    $compliance = normalize_product_compliance_fields($input);
    $richAttributes = normalize_product_rich_attributes($input);
    $removeImage = !$isCreate && (string)($input['remove_image'] ?? '') === '1';
    $imageUrl = $removeImage
        ? product_image_hidden_marker()
        : trim((string)($input['image'] ?? $input['image_url'] ?? ''));
    if ($imageUrl === '' && !$removeImage && $catalogItem) {
        $imageUrl = (string)($catalogItem['image_url'] ?? '');
    }
    $imageGallery = normalize_product_image_gallery(
        (string)($input['image_gallery_urls'] ?? ''),
        $imageUrl
    );
    $status = strtolower(trim((string)($input['status'] ?? ($isCreate ? 'approved' : ''))));
    $allowedStatuses = $isCreate ? ['pending', 'approved', 'rejected'] : ['pending', 'approved', 'rejected', 'deleted'];
    if ($name === '' || strlen($name) > 180 || strlen($brand) > 100
        || ($sku !== '' && (strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9._-]+$/', $sku)))
        || $category === '' || strlen($category) > 80 || strlen($description) > 65535
        || $price === false || !is_finite((float)$price) || $price <= 0 || $price > 99999999.99
        || ($mrp !== null && ($mrp === false || !is_finite((float)$mrp) || $mrp < $price || $mrp > 99999999.99))
        || $stock === false || $stock < 0 || $stock > 4294967295
        || $unit === '' || strlen($unit) > 30 || !in_array($status, $allowedStatuses, true)) {
        throw new InvalidArgumentException('Enter valid product details, a positive selling price, and non-negative stock.');
    }
    validate_product_image_reference($imageUrl);
    $vendorId = $isCreate ? filter_var($input['vendor_id'] ?? null, FILTER_VALIDATE_INT) : null;
    if ($isCreate && ($vendorId === false || $vendorId < 1)) {
        throw new InvalidArgumentException('Choose an approved store for this product.');
    }

    $uploadedImage = store_product_image_upload($imageUpload);
    if ($uploadedImage !== null) {
        $imageUrl = $uploadedImage;
    }
    $imageGallery = normalize_product_image_gallery(
        (string)($input['image_gallery_urls'] ?? ''),
        $imageUrl
    );

    try {
        $pdo->beginTransaction();
        if ($isCreate) {
            $productVendorId = (int)$vendorId;
        } else {
            $productLock = $pdo->prepare('SELECT vendor_id FROM products WHERE id=? FOR UPDATE');
            $productLock->execute([(int)$productId]);
            $productVendorId = (int)$productLock->fetchColumn();
            if ($productVendorId < 1) {
                throw new RuntimeException('Product was not found.');
            }
        }
        $vendorLock = $pdo->prepare('SELECT status FROM vendors WHERE id=? FOR UPDATE');
        $vendorLock->execute([$productVendorId]);
        $vendorStatus = $vendorLock->fetchColumn();
        if (!is_string($vendorStatus)) {
            throw new RuntimeException('The product store could not be found.');
        }
        if ($status === 'approved' && $vendorStatus !== 'approved') {
            throw new InvalidArgumentException('Products can only be published for an approved store.');
        }
        if ($sku !== '') {
            $skuCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND sku=? AND status<>'deleted' AND id<>? LIMIT 1 FOR UPDATE");
            $skuCheck->execute([$productVendorId, $sku, (int)$productId]);
            if ($skuCheck->fetchColumn()) {
                throw new InvalidArgumentException('This SKU is already used by another product in the selected store.');
            }
        }
        if ($compliance['barcode_number'] !== null) {
            $barcodeCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND barcode_number=? AND status<>'deleted' AND id<>? LIMIT 1 FOR UPDATE");
            $barcodeCheck->execute([$productVendorId, $compliance['barcode_number'], (int)$productId]);
            if ($barcodeCheck->fetchColumn()) {
                throw new InvalidArgumentException('This barcode is already used by another product in the selected store.');
            }
        }

        if ($isCreate) {
            $slugBase = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            $slug = ($slugBase !== '' ? $slugBase : 'product') . '-' . bin2hex(random_bytes(4));
            $stmt = $pdo->prepare('INSERT INTO products (vendor_id,master_catalog_id,name,slug,sku,barcode_number,brand,category,description,price,mrp,stock,unit,image_url,image_gallery_json,hsn_code,expiry_date,manufacturing_date,batch_number,country_of_origin,ingredients,allergen_information,storage_instructions,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $productVendorId,
                $catalogId,
                $name,
                $slug,
                $sku !== '' ? $sku : null,
                $compliance['barcode_number'],
                $brand !== '' ? $brand : null,
                $category,
                $description,
                $price,
                $mrp,
                $stock,
                $unit,
                $imageUrl !== '' ? $imageUrl : null,
                $imageGallery,
                $compliance['hsn_code'],
                $compliance['expiry_date'],
                $compliance['manufacturing_date'],
                $compliance['batch_number'],
                $compliance['country_of_origin'],
                $richAttributes['ingredients'],
                $richAttributes['allergen_information'],
                $richAttributes['storage_instructions'],
                $status,
            ]);
            $productId = (int)$pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare('UPDATE products SET master_catalog_id=?,name=?,sku=?,barcode_number=?,brand=?,category=?,description=?,image_url=?,image_gallery_json=?,price=?,mrp=?,stock=?,unit=?,hsn_code=?,expiry_date=?,manufacturing_date=?,batch_number=?,country_of_origin=?,ingredients=?,allergen_information=?,storage_instructions=?,status=?,deleted_at=IF(?=\'deleted\',COALESCE(deleted_at,NOW()),NULL) WHERE id=?');
            $stmt->execute([
                $catalogId,
                $name,
                $sku !== '' ? $sku : null,
                $compliance['barcode_number'],
                $brand !== '' ? $brand : null,
                $category,
                $description,
                $imageUrl !== '' ? $imageUrl : null,
                $imageGallery,
                $price,
                $mrp,
                $stock,
                $unit,
                $compliance['hsn_code'],
                $compliance['expiry_date'],
                $compliance['manufacturing_date'],
                $compliance['batch_number'],
                $compliance['country_of_origin'],
                $richAttributes['ingredients'],
                $richAttributes['allergen_information'],
                $richAttributes['storage_instructions'],
                $status,
                $status,
                (int)$productId,
            ]);
            if ($stmt->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM products WHERE id=?');
                $exists->execute([(int)$productId]);
                if (!$exists->fetchColumn()) {
                    throw new RuntimeException('Product was not found.');
                }
            }
        }
        $pdo->commit();
        audit_log($isCreate ? 'admin_product_created' : 'admin_product_updated', [
            'product_id' => (int)$productId,
            'vendor_id' => $productVendorId,
            'status' => $status,
        ]);
        return (int)$productId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedImage !== null) {
            delete_product_image_upload($uploadedImage);
        }
        throw $e;
    }
}

function resolve_return_request(PDO $pdo, int $requestId, ?int $vendorId, int $actorId, string $status, string $note): void {
    if (!in_array($status, ['approved', 'rejected'], true) || strlen($note) > 1000) {
        throw new InvalidArgumentException('Choose an approval decision and keep the note under 1000 characters.');
    }
    $pdo->beginTransaction();
    $sql = 'SELECT id,status FROM return_requests WHERE id=?';
    $params = [$requestId];
    if ($vendorId !== null) {
        $sql .= ' AND vendor_id=?';
        $params[] = $vendorId;
    }
    $sql .= ' FOR UPDATE';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$request || $request['status'] !== 'pending') {
        throw new RuntimeException('This return request is not pending or is outside your store.');
    }
    $update = $pdo->prepare("UPDATE return_requests SET status=?,resolution_note=?,resolved_by_user_id=?,resolved_at=NOW() WHERE id=? AND status='pending'");
    $update->execute([$status, $note !== '' ? $note : null, $actorId, $requestId]);
    if ($update->rowCount() !== 1) {
        throw new RuntimeException('The return request changed while being processed.');
    }
    $pdo->commit();
    audit_log('return_request_resolved', ['request_id' => $requestId, 'status' => $status]);
}

function seller_available_payout(PDO $pdo, int $vendorId): float {
    $earnedStmt = $pdo->prepare("SELECT COALESCE(SUM(GREATEST(0,oi.subtotal-CASE WHEN o.discount_amount<=0 THEN 0 WHEN c.vendor_id IS NULL AND o.subtotal>0 THEN (oi.subtotal/o.subtotal)*o.discount_amount WHEN c.vendor_id=oi.vendor_id THEN (oi.subtotal/NULLIF((SELECT SUM(eligible.subtotal) FROM order_items eligible WHERE eligible.order_id=o.id AND eligible.vendor_id=oi.vendor_id),0))*o.discount_amount ELSE 0 END)*(1-v.commission_percent/100)),0) FROM orders o INNER JOIN order_items oi ON oi.order_id=o.id INNER JOIN vendors v ON v.id=oi.vendor_id INNER JOIN order_shipments s ON s.order_id=o.id AND s.vendor_id=oi.vendor_id AND s.status='delivered' LEFT JOIN coupons c ON c.id=o.coupon_id WHERE oi.vendor_id=? AND o.payment_status='paid' AND NOT EXISTS (SELECT 1 FROM return_requests r WHERE r.order_id=o.id AND r.vendor_id=oi.vendor_id AND r.status IN ('pending','approved'))");
    $earnedStmt->execute([$vendorId]);
    $earned = (float)$earnedStmt->fetchColumn();
    $reservedStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM seller_payout_requests WHERE vendor_id=? AND status IN ('pending','approved','paid')");
    $reservedStmt->execute([$vendorId]);
    $reserved = (float)$reservedStmt->fetchColumn();
    return round(max(0, $earned - $reserved), 2);
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . esc($_SESSION['csrf_token'] ?? '') . '">';
}

function require_csrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $valid = isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            && hash_equals((string)$_SESSION['csrf_token'], (string)$_POST['csrf_token']);
        if (!$valid) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}

function page_title(string $page): string {
    return match ($page) {
        'orders' => 'My Orders',
        'wishlist' => 'Wishlist',
        'role-login' => 'Secure Role Login',
        'admin-two-factor' => 'Two-Factor Authentication',
        'content-manager' => 'Page Content Manager',
        'seller-dashboard' => 'Seller Dashboard',
        'admin-dashboard' => 'Admin Panel',
        'super-admin-dashboard' => 'Admin Panel',
        'shop' => 'Shop Grocery',
        'cart' => 'Shopping Cart',
        'checkout' => 'Checkout',
        'account' => 'My Account',
        'login' => 'Login',
        'register' => 'Create Account',
        'forgot-password' => 'Forgot Password',
        'reset-password' => 'Reset Password',
        'otp' => 'OTP Login',
        'vendors' => 'Trusted Sellers',
        'vendor-register' => 'Become a Seller',
        'contact' => 'Contact',
        'support' => 'Customer support',
        'about' => 'About',
        'change-password' => 'Change Password',
        'privacy-policy' => 'Privacy Policy',
        'terms' => 'Terms of Service',
        'refund-policy' => 'Refund Policy',
        'shipping-policy' => 'Shipping Policy',
        'cancellation-policy' => 'Cancellation Policy',
        'return-policy' => 'Return Policy',
        'image-credits' => 'Image Credits',
        'marketplace' => 'Marketplace Access',
        'product' => 'Product Details',
        'invoice' => 'Order Invoice',
        default => 'Daily Grocery Marketplace',
    };
}

function page_description(string $page): string {
    return match ($page) {
        'home' => 'Shop everyday groceries from approved local sellers, or open a store on Alien Enterprise.',
        'shop' => 'Browse approved grocery products and filter by seller, category, price, or discount.',
        'product' => 'Check product details, availability, seller information, and current price.',
        'vendors' => 'Explore approved grocery sellers and browse products from each store.',
        'vendor-register' => 'Apply to sell groceries on Alien Enterprise and manage products from a seller dashboard.',
        'about' => 'Learn about Alien Enterprise and its local grocery marketplace.',
        'contact' => 'Contact Alien Enterprise for grocery orders, delivery, payment, and seller support.',
        'support' => 'Create a support request and follow replies from the Alien Enterprise support team.',
        'privacy-policy' => 'Read the Alien Enterprise privacy policy and learn how account information is handled.',
        'terms' => 'Review the terms for using the Alien Enterprise grocery marketplace.',
        'refund-policy' => 'Review the refund process and timelines for eligible Alien Enterprise orders.',
        'shipping-policy' => 'Review dispatch and delivery timelines for Alien Enterprise orders.',
        'cancellation-policy' => 'Review when Alien Enterprise orders can be cancelled.',
        'return-policy' => 'Review return eligibility for wrong or damaged products.',
        'image-credits' => 'View attribution and license details for product and category photos used on Alien Enterprise.',
        'cart' => 'Review grocery items and quantities in your shopping cart.',
        'checkout' => 'Review your delivery details and place a grocery order.',
        'login' => 'Sign in to your Alien Enterprise customer account.',
        'register' => 'Create an Alien Enterprise account to shop and manage grocery orders.',
        'forgot-password' => 'Request a secure password reset link for your Alien Enterprise account.',
        'reset-password' => 'Set a new password for your Alien Enterprise account.',
        'account' => 'Manage your Alien Enterprise account and contact details.',
        'orders' => 'Review order details and track grocery deliveries.',
        'invoice' => 'View and print an order invoice.',
        'wishlist' => 'View saved grocery products in your wishlist.',
        'otp' => 'Sign in using a one-time email or SMS code.',
        'role-login' => 'Sign in through the secure seller or administrator portal for your account.',
        'admin-two-factor' => 'Complete authenticator verification for your sign-in.',
        'content-manager' => 'Manage public page content in the Admin Panel.',
        'change-password' => 'Change the password for your Alien Enterprise account.',
        'marketplace' => 'Continue to the protected seller or administrator dashboard for your account.',
        'seller-dashboard' => 'Manage approved store products, profile information, and seller orders.',
        'admin-dashboard' => 'Manage marketplace sellers, products, customers, and orders.',
        'super-admin-dashboard' => 'Manage marketplace staff, sellers, products, orders, and platform settings.',
        default => 'Explore Alien Enterprise grocery marketplace services and information.',
    };
}

function current_user(?PDO $pdo): ?array {
    if ($pdo === null) return null;
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id,name,email,mobile,role,mobile_verified,email_verified,status,auth_version FROM users WHERE id=?');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active' || (int)($_SESSION['auth_version'] ?? 0) !== (int)$user['auth_version']) {
        unset($_SESSION['user_id'], $_SESSION['auth_last_activity'], $_SESSION['auth_version']);
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['auth_version'] = (int)$user['auth_version'];
    return $user;
}

function current_vendor_id(?PDO $pdo): ?int {
    if ($pdo === null) return null;
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id FROM vendors WHERE user_id=? AND status=?');
    $stmt->execute([(int)$_SESSION['user_id'], 'approved']);
    $result = $stmt->fetch();
    return $result ? (int)$result['id'] : null;
}

function cart_count(): int {
    return array_sum(array_map(static fn(array $item): int => (int)$item['qty'], $_SESSION['cart'] ?? []));
}

function app_base(): string {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim(dirname($script), '/');
    return $dir === '.' || $dir === '' ? '/' : $dir . '/';
}

function app_url(string $page = '', array $query = [], bool $preservePortal = true): string {
    global $activePortal;
    $base = app_base();
    $slugs = [
        'home'=>'', 'shop'=>'shop', 'cart'=>'cart', 'checkout'=>'checkout',
        'login'=>'login', 'register'=>'register', 'otp'=>'otp',
        'account'=>'account', 'orders'=>'orders', 'wishlist'=>'wishlist',
        'vendor-register'=>'seller', 'vendors'=>'vendors',
        'marketplace'=>'marketplace',
        'about'=>'about', 'contact'=>'contact', 'support'=>'support',
        'privacy-policy'=>'privacy-policy', 'terms'=>'terms',
        'refund-policy'=>'refund-policy',
        'shipping-policy'=>'shipping-policy',
        'cancellation-policy'=>'cancellation-policy',
        'return-policy'=>'return-policy',
        'image-credits'=>'image-credits',
        'product'=>'product',
        'invoice'=>'invoice',
        'role-login'=>'role-login',
        'seller-dashboard'=>'seller-dashboard',
        'admin-dashboard'=>'admin-dashboard',
        'super-admin-dashboard'=>'admin-dashboard',
        'seller-login'=>'seller/login',
        'admin-login'=>'admin/login',
        'super-admin-login'=>'admin/login',
        'change-password'=>'change-password',
        'forgot-password'=>'forgot-password',
        'reset-password'=>'reset-password',
    ];
    $slug = $slugs[$page] ?? $page;
    $path = $page === '' ? $base : $base . $slug;
    if ($page === 'home' || $slug === '') {
        $path = rtrim($base, '/') . '/';
    }
    if ($preservePortal) {
        $targetPortal = (string)($activePortal ?? 'customer');
        if (in_array($page, ['seller-login', 'seller-dashboard'], true)) {
            $targetPortal = 'seller';
        } elseif (in_array($page, ['admin-login', 'super-admin-login', 'admin-dashboard', 'super-admin-dashboard'], true)) {
            $targetPortal = 'admin';
        } elseif (in_array($page, ['login', 'register', 'vendor-register'], true)) {
            $targetPortal = 'customer';
        } elseif ($page === 'otp') {
            $targetPortal = match ((string)($query['role'] ?? 'customer')) {
                'seller' => 'seller',
                'admin' => 'admin',
                default => 'customer',
            };
        }
        if ($targetPortal === 'customer') {
            unset($query['portal']);
        } else {
            $query['portal'] = $targetPortal;
        }
    } else {
        unset($query['portal']);
    }
    if ($query) $path .= (str_contains($path, '?') ? '&' : '?') . http_build_query($query);
    return $path;
}

function require_role(array $allowed, string $loginPage = 'login'): void {
    global $user, $pdo;
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if (!$user || !in_array($role, $allowed, true)) {
        $_SESSION['access_denied'] = 'Access denied. Please login with the required role.';
        header('Location: ' . app_url($loginPage));
        exit;
    }
    if ($role === 'seller') {
        $vendorId = current_vendor_id($pdo);
        if ($vendorId === null) {
            $_SESSION['access_denied'] = 'Seller access requires an approved seller account.';
            header('Location: ' . app_url('seller-login'));
            exit;
        }
    }
}

function admin_panel_roles(): array {
    return ['admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer'];
}

function admin_panel_can(array $account, string $capability): bool {
    $role = (string)($account['role'] ?? '');
    if (in_array($role, ['admin', 'super_admin'], true)) {
        return true;
    }
    $roleCapabilities = [
        'manager' => ['manage_sellers', 'manage_products', 'manage_catalog', 'manage_product_import', 'manage_orders', 'manage_customers', 'manage_coupons', 'manage_returns', 'manage_reviews', 'manage_banners', 'manage_support'],
        'salesman' => ['manage_orders'],
        'developer' => ['view_audit'],
        'financer' => ['view_financials', 'manage_payouts', 'manage_commissions', 'export_orders'],
    ];
    return in_array($capability, $roleCapabilities[$role] ?? [], true);
}

function admin_panel_role_permissions(): array {
    return [
        'super_admin' => ['All administrative capabilities'],
        'admin' => ['All administrative capabilities'],
        'manager' => ['manage_sellers', 'manage_products', 'manage_catalog', 'manage_product_import', 'manage_orders', 'manage_customers', 'manage_coupons', 'manage_returns', 'manage_reviews', 'manage_banners', 'manage_support'],
        'salesman' => ['manage_orders'],
        'developer' => ['view_audit'],
        'financer' => ['view_financials', 'manage_payouts', 'manage_commissions', 'export_orders'],
    ];
}

function support_ticket_staff_can_manage(array $account): bool {
    return in_array((string)($account['role'] ?? ''), admin_panel_roles(), true)
        && admin_panel_can($account, 'manage_support');
}

function admin_panel_action_capability(string $action): ?string {
    return match ($action) {
        'create_coupon', 'update_coupon', 'deactivate_coupon', 'activate_coupon' => 'manage_coupons',
        'create_banner', 'update_banner', 'toggle_banner', 'delete_banner' => 'manage_banners',
        'import_product_url', 'save_imported_catalog_item' => 'manage_product_import',
        'create_master_catalog_item', 'update_master_catalog_item', 'toggle_master_catalog_item' => 'manage_catalog',
        'approve_vendor', 'reject_vendor', 'reopen_vendor', 'suspend_vendor', 'block_vendor', 'reactivate_vendor' => 'manage_sellers',
        'permanent_delete_seller', 'permanent_delete_customer' => 'delete_accounts',
        'approve_product', 'approve_seller_products', 'reject_product', 'remove_product', 'create_admin_product', 'edit_admin_product' => 'manage_products',
        'save_product_category_template' => 'manage_products',
        'update_shipment', 'update_order' => 'manage_orders',
        'block_customer', 'unblock_customer' => 'manage_customers',
        'approve_return', 'reject_return' => 'manage_returns',
        'approve_payout', 'reject_payout', 'mark_payout_paid' => 'manage_payouts',
        'approve_review', 'reject_review' => 'manage_reviews',
        'update_commission' => 'manage_commissions',
        'create_staff', 'update_staff_role', 'suspend_staff', 'reactivate_staff' => 'manage_staff',
        'save_otp_settings' => 'manage_otp',
        'save_delivery_zone', 'toggle_delivery_zone' => 'manage_delivery_zones',
        'reply_support_ticket', 'update_support_ticket', 'assign_support_ticket' => 'manage_support',
        default => null,
    };
}

function require_seller_or_admin(): void {
    require_role(['seller','admin','super_admin']);
}
