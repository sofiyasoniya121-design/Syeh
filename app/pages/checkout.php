<?php
require_once __DIR__ . '/../payments/GatewayFactory.php';
require_once __DIR__ . '/../payments/CashfreeOrderLifecycle.php';
require_once __DIR__ . '/../order-status-notifications.php';
require_once __DIR__ . '/../order-delivery-preferences.php';
require_once __DIR__ . '/../buyer-gst-details.php';
require_once __DIR__ . '/../gst-tax-config.php';

$cashfreeGateway = GatewayFactory::make('cashfree');
$cashfreeAvailable = $cashfreeGateway instanceof CashfreeGateway && $cashfreeGateway->isConfigured();
if ($cashfreeAvailable) {
    try {
        $schemaStmt = db()->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='order_status'");
        $schemaStmt->execute();
        $orderStatusType = (string)$schemaStmt->fetchColumn();
        $expiryStmt = db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='payment_expires_at'");
        $cashfreeAvailable = str_contains($orderStatusType, "'awaiting_payment'") && (int)$expiryStmt->fetchColumn() === 1;
    } catch (Throwable $e) {
        error_log('Cashfree schema readiness check failed: ' . $e->getMessage());
        $cashfreeAvailable = false;
    }
}
$cashfreeCheckout = is_array($_SESSION['cashfree_checkout'] ?? null) ? $_SESSION['cashfree_checkout'] : null;
$cashfreeNotice = '';
$giftMessageFormValue = is_string($_POST['gift_message'] ?? null) ? $_POST['gift_message'] : '';
$requestedDeliveryDateFormValue = is_string($_POST['requested_delivery_date'] ?? null) ? $_POST['requested_delivery_date'] : '';
$buyerGstFormValues = [
    'buyer_gstin' => is_string($_POST['buyer_gstin'] ?? null) ? $_POST['buyer_gstin'] : '',
    'buyer_business_name' => is_string($_POST['buyer_business_name'] ?? null) ? $_POST['buyer_business_name'] : '',
    'buyer_business_address' => is_string($_POST['buyer_business_address'] ?? null) ? $_POST['buyer_business_address'] : '',
];
if ($cashfreeAvailable) {
    try {
        CashfreeOrderLifecycle::expireDue(db(), $cashfreeGateway);
    } catch (Throwable $e) {
        error_log('Cashfree pending-order cleanup failed: ' . $e->getMessage());
    }
}
if ($cashfreeCheckout && isset($cashfreeCheckout['order_id'])) {
    try {
        $checkoutOrderStmt = db()->prepare('SELECT payment_status,order_status FROM orders WHERE order_number=? AND payment_method=?');
        $checkoutOrderStmt->execute([(string)$cashfreeCheckout['order_id'], 'cashfree']);
        $checkoutOrder = $checkoutOrderStmt->fetch(PDO::FETCH_ASSOC);
        if (!$checkoutOrder || $checkoutOrder['payment_status'] !== 'pending' || $checkoutOrder['order_status'] !== 'awaiting_payment') {
            if ($checkoutOrder && $checkoutOrder['payment_status'] === 'paid') {
                $cashfreeNotice = 'Cashfree sandbox payment verified. Your order is confirmed.';
            } elseif ($checkoutOrder) {
                $cashfreeNotice = 'The sandbox payment session expired. Your reserved items were released.';
            }
            unset($_SESSION['cashfree_checkout']);
            $cashfreeCheckout = null;
        }
    } catch (Throwable $e) {
        error_log('Cashfree checkout-session lookup failed: ' . $e->getMessage());
    }
}

$cashfreeReturnId = trim((string)($_GET['cashfree_order_id'] ?? ''));
if ($cashfreeReturnId !== '') {
    try {
        $connection = db();
        $orderLookup = $connection->prepare("SELECT id,email,order_number,payment_expires_at,user_id FROM orders WHERE order_number=? AND payment_method='cashfree' LIMIT 1");
        $orderLookup->execute([$cashfreeReturnId]);
        $cashfreeOrder = $orderLookup->fetch(PDO::FETCH_ASSOC);
        if (!$cashfreeOrder || !($cashfreeGateway instanceof CashfreeGateway) || !$cashfreeGateway->isConfigured()) {
            $cashfreeNotice = 'We could not verify this sandbox payment. Please contact support before trying again.';
        } else {
            $providerOrder = $cashfreeGateway->fetchOrder($cashfreeReturnId);
            $providerStatus = strtoupper((string)($providerOrder['order_status'] ?? ''));
            if ($providerStatus === 'PAID') {
                $providerPayments = $cashfreeGateway->fetchPayments($cashfreeReturnId);
                $newlySettled = false;
                if (CashfreeOrderLifecycle::settlePaid($connection, (int)$cashfreeOrder['id'], $providerOrder, $providerPayments, $newlySettled)) {
                    $cashfreeNotice = 'Cashfree sandbox payment verified. Your order is confirmed.';
                    if ($newlySettled && !send_order_status_email((string)$cashfreeOrder['email'], (string)$cashfreeOrder['order_number'], 'placed', isset($cashfreeOrder['user_id']) ? (int)$cashfreeOrder['user_id'] : null)) {
                        $cashfreeNotice .= ' The order update email could not be sent.';
                    }
                    audit_log('cashfree_payment_verified', ['order_id' => (int)$cashfreeOrder['id']]);
                    if (($cashfreeCheckout['order_id'] ?? '') === $cashfreeReturnId) {
                        unset($_SESSION['cashfree_checkout']);
                        $cashfreeCheckout = null;
                    }
                } else {
                    $cashfreeNotice = 'The provider could not confirm the expected order amount. Please contact support.';
                }
            } elseif (in_array($providerStatus, ['EXPIRED', 'TERMINATED'], true)
                && CashfreeOrderLifecycle::releaseExpired($connection, (int)$cashfreeOrder['id'])) {
                $cashfreeNotice = 'The sandbox payment session expired. Your reserved items were released.';
                if (($cashfreeCheckout['order_id'] ?? '') === $cashfreeReturnId) {
                    unset($_SESSION['cashfree_checkout']);
                    $cashfreeCheckout = null;
                }
            } else {
                $cashfreeNotice = 'Payment is not confirmed yet. Please wait for the provider status to update.';
            }
        }
    } catch (Throwable $e) {
        error_log('Cashfree return verification failed: ' . $e->getMessage());
        $cashfreeNotice = 'Payment verification is temporarily unavailable. Your order has not been confirmed.';
    }
}

$defaultAddress = null;
if ($user) {
    try {
        $defaultAddressStmt = $pdo->prepare('SELECT full_name,mobile,address_line1,address_line2,city,state,pincode FROM addresses WHERE user_id=? AND is_default=1 ORDER BY id DESC LIMIT 1');
        $defaultAddressStmt->execute([(int)$user['id']]);
        $defaultAddress = $defaultAddressStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        error_log('Checkout default address lookup failed: ' . $e->getMessage());
    }
}
$cart = $_SESSION['cart'] ?? [];
$subtotal = 0;
$cartItems = [];
$hasUnavailableItems = false;
$hasExpiredItems = false;
$orderError = '';
if ($cart) {
    try {
        $pdo = db();
        $productIds = array_values(array_unique(array_filter(array_map('intval', array_keys($cart)), static fn(int $id): bool => $id > 0)));
        if (!$productIds) {
            throw new RuntimeException('Checkout cart contains no valid product IDs.');
        }
        $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
        $stmt = $pdo->prepare("SELECT p.id,p.vendor_id,p.name,p.price,p.stock,p.expiry_date,p.hsn_code FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id IN ($placeholders) AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'");
        $stmt->execute($productIds);
        $dbProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $productMap = [];
        foreach ($dbProducts as $p) {
            $productMap[$p['id']] = $p;
        }
        foreach ($cart as $id => $item) {
            $productId = (int)$id;
            $qty = (int)($item['qty'] ?? 1);
            if ($qty > 0 && isset($productMap[$productId])) {
                $product = $productMap[$productId];
                $expired = product_is_expired($product['expiry_date'] ?? null);
                if ($expired) {
                    $hasExpiredItems = true;
                }
                if (!$expired && $product['stock'] >= $qty) {
                    $cartItems[] = [
                        'id' => $productId,
                        'vendor_id' => $product['vendor_id'],
                        'name' => $product['name'],
                        'price' => (float)$product['price'],
                        'hsn_code' => $product['hsn_code'] ?? null,
                        'qty' => $qty,
                    ];
                    $subtotal += (float)$product['price'] * $qty;
                } else {
                    $hasUnavailableItems = true;
                }
            } else {
                $hasUnavailableItems = true;
            }
        }
        if (count($productMap) !== count($productIds)) {
            $hasUnavailableItems = true;
        }
    } catch (Throwable $e) {
        error_log('Checkout cart lookup failed: ' . $e->getMessage());
        $cartItems = [];
        $hasUnavailableItems = true;
    }
}
$success = false;
$orderNotificationWarning = false;
$pdo = null;
$couponError = '';
$couponMessage = '';
$appliedCoupon = null;
$couponDiscount = 0.0;
$deliverySlots = [
    'morning' => 'Morning (9:00 AM - 12:00 PM)',
    'afternoon' => 'Afternoon (12:00 PM - 3:00 PM)',
    'evening' => 'Evening (3:00 PM - 6:00 PM)',
];
if ($hasUnavailableItems) {
    $orderError = $hasExpiredItems
        ? 'Expired products cannot be purchased. Remove them or choose an available alternative from your cart.'
        : 'Some cart items are unavailable or out of stock. Please review your cart before checking out.';
}
$getCoupon = static function (PDO $connection, string $code, bool $forUpdate = false): ?array {
    $sql = 'SELECT id,vendor_id,discount_type,discount_value,min_order,max_discount,usage_limit,used_count FROM coupons WHERE code=? AND is_active=1 AND (starts_on IS NULL OR starts_on<=CURRENT_DATE) AND (expires_on IS NULL OR expires_on>=CURRENT_DATE) AND (usage_limit IS NULL OR used_count<usage_limit) LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $connection->prepare($sql);
    $stmt->execute([$code]);
    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
    return $coupon ?: null;
};
$calculateDiscount = static function (array $coupon, array $items): float {
    $eligibleSubtotal = 0.0;
    foreach ($items as $item) {
        if ($coupon['vendor_id'] === null || (int)$item['vendor_id'] === (int)$coupon['vendor_id']) {
            $eligibleSubtotal += (float)$item['price'] * (int)$item['qty'];
        }
    }
    if ($eligibleSubtotal < (float)$coupon['min_order']) {
        return 0.0;
    }
    $discount = $coupon['discount_type'] === 'percent'
        ? $eligibleSubtotal * (float)$coupon['discount_value'] / 100
        : min($eligibleSubtotal, (float)$coupon['discount_value']);
    if ($coupon['max_discount'] !== null) {
        $discount = min($discount, (float)$coupon['max_discount']);
    }
    return round(min($eligibleSubtotal, $discount), 2);
};

if (in_array((string)($_POST['action'] ?? ''), ['apply_coupon', 'remove_coupon'], true)) {
    require_csrf();
    if ($_POST['action'] === 'remove_coupon') {
        unset($_SESSION['applied_coupon_code']);
        $couponMessage = 'Coupon removed.';
    } else {
        $couponCode = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/D', $couponCode) || $hasUnavailableItems || !$cartItems) {
            $couponError = 'Enter a valid coupon code after checking your cart items.';
        } else {
            try {
                $coupon = $getCoupon(db(), $couponCode);
                if (!$coupon || $calculateDiscount($coupon, $cartItems) <= 0) {
                    $couponError = 'This coupon is not available for the current cart.';
                } else {
                    $_SESSION['applied_coupon_code'] = $couponCode;
                    $couponMessage = 'Coupon applied.';
                }
            } catch (Throwable $e) {
                error_log('Checkout coupon validation failed: ' . $e->getMessage());
                $couponError = 'Coupon validation is temporarily unavailable.';
            }
        }
    }
}

$appliedCouponCode = (string)($_SESSION['applied_coupon_code'] ?? '');
if ($appliedCouponCode !== '' && $cartItems && !$hasUnavailableItems) {
    try {
        $appliedCoupon = $getCoupon(db(), $appliedCouponCode);
        if (!$appliedCoupon) {
            unset($_SESSION['applied_coupon_code']);
            $appliedCouponCode = '';
            $couponError = $couponError ?: 'Your saved coupon is no longer available.';
        } else {
            $couponDiscount = $calculateDiscount($appliedCoupon, $cartItems);
            if ($couponDiscount <= 0) {
                unset($_SESSION['applied_coupon_code']);
                $appliedCoupon = null;
                $appliedCouponCode = '';
                $couponError = $couponError ?: 'This coupon does not apply to the current cart total.';
            }
        }
    } catch (Throwable $e) {
        error_log('Checkout applied coupon lookup failed: ' . $e->getMessage());
        $couponError = 'Coupon details are temporarily unavailable.';
    }
}
$deliveryFeePreview = delivery_fee_for_pincode(
    (string)($_POST['pincode'] ?? $defaultAddress['pincode'] ?? ''),
    max(0, $subtotal - $couponDiscount),
    db()
);
$taxPreview = gst_cart_tax_amount($cartItems, $couponDiscount);

if (($_POST['place_order'] ?? '') === '1') {
    require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $mobile = preg_replace('/\D/', '', (string)($_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $state = trim((string)($_POST['state'] ?? ''));
    $pincode = trim((string)($_POST['pincode'] ?? ''));
    $deliverySlot = (string)($_POST['delivery_slot'] ?? '');
    $payment = (string)($_POST['payment'] ?? '');
    $buyerGstError = '';
    try {
        $buyerGstDetails = normalize_buyer_gst_invoice_details($_POST);
        $buyerGstFormValues = array_map(static fn($value): string => (string)($value ?? ''), $buyerGstDetails);
    } catch (InvalidArgumentException $e) {
        $buyerGstError = $e->getMessage();
        $buyerGstDetails = [
            'buyer_gstin' => null,
            'buyer_business_name' => null,
            'buyer_business_address' => null,
        ];
    }
    $giftMessageInput = $_POST['gift_message'] ?? '';
    $requestedDeliveryDateInput = $_POST['requested_delivery_date'] ?? '';
    $deliveryPreferenceError = '';
    try {
        if (!is_string($giftMessageInput) || !is_string($requestedDeliveryDateInput)) {
            throw new InvalidArgumentException('Check the gift message and preferred delivery date.');
        }
        $deliveryPreferences = validate_order_delivery_preferences($giftMessageInput, $requestedDeliveryDateInput);
        $giftMessage = $deliveryPreferences['gift_message'];
        $requestedDeliveryDate = (string)($deliveryPreferences['requested_delivery_date'] ?? '');
        $giftMessageFormValue = $giftMessage;
        $requestedDeliveryDateFormValue = $requestedDeliveryDate;
    } catch (InvalidArgumentException $e) {
        $deliveryPreferenceError = $e->getMessage();
        $deliveryPreferences = ['gift_message' => '', 'requested_delivery_date' => null];
    }

    if (!$cartItems || $hasUnavailableItems) {
        $orderError = 'Your cart has no available items. Please review it and try again.';
    } elseif ($deliveryPreferenceError !== '') {
        $orderError = $deliveryPreferenceError;
    } elseif ($buyerGstError !== '') {
        $orderError = $buyerGstError;
    } elseif ($name === '' || strlen($name) > 120 || strlen($mobile) !== 10 || $address === '' || strlen($address) > 10000 || $city === '' || strlen($city) > 100 || $state === '' || strlen($state) > 100 || !preg_match('/^\d{6}$/', $pincode)) {
        $orderError = 'Please provide a name, valid 10-digit mobile number, address, city, state, and 6-digit PIN code.';
    } elseif (!delivery_pincode_is_serviceable($pincode, db())) {
        $orderError = 'Delivery is not currently available for this PIN code.';
    } elseif (!array_key_exists($deliverySlot, $deliverySlots)) {
        $orderError = 'Choose a valid preferred delivery time slot.';
    } elseif ($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $orderError = 'Please provide a valid email address.';
    } elseif (!in_array($payment, ['cod', 'cashfree'], true)) {
        $orderError = 'The selected payment method is not currently available.';
    } elseif ($payment === 'cashfree' && !$cashfreeAvailable) {
        $orderError = 'Cashfree sandbox is disabled until a local return URL and sandbox settings are configured.';
    } elseif ($payment === 'cashfree' && ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $orderError = 'A valid email address is required for Cashfree sandbox checkout.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $checkoutIds = array_column($cartItems, 'id');
            $checkoutPlaceholders = implode(',', array_fill(0, count($checkoutIds), '?'));
            $lockProducts = $pdo->prepare("SELECT p.id,p.vendor_id,p.name,p.price,p.stock,p.expiry_date,p.hsn_code FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id IN ($checkoutPlaceholders) AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' AND v.store_open=1 FOR UPDATE");
            $lockProducts->execute($checkoutIds);
            $lockedProducts = [];
            foreach ($lockProducts->fetchAll(PDO::FETCH_ASSOC) as $product) {
                $lockedProducts[(int)$product['id']] = $product;
            }
            $lockedCartItems = [];
            $lockedSubtotal = 0;
            foreach ($cartItems as $item) {
                $product = $lockedProducts[$item['id']] ?? null;
                if (!$product) {
                    throw new RuntimeException('Product availability changed during checkout.');
                }
                if (product_is_expired($product['expiry_date'] ?? null)) {
                    throw new RuntimeException('A cart product expired during checkout. Remove it and review your cart again.');
                }
                if ((int)$product['stock'] < $item['qty']) {
                    throw new RuntimeException('Product availability changed during checkout.');
                }
                $item['vendor_id'] = (int)$product['vendor_id'];
                $item['name'] = $product['name'];
                $item['price'] = (float)$product['price'];
                $item['hsn_code'] = $product['hsn_code'] ?? null;
                $lockedCartItems[] = $item;
                $lockedSubtotal += $item['price'] * $item['qty'];
            }
            if (count($lockedCartItems) !== count($cartItems)) {
                throw new RuntimeException('Product availability changed during checkout.');
            }
            $cartItems = $lockedCartItems;
            $subtotal = $lockedSubtotal;
            $lockedCoupon = null;
            $discountAmount = 0.0;
            $couponCodeForOrder = (string)($_SESSION['applied_coupon_code'] ?? '');
            if ($couponCodeForOrder !== '') {
                $lockedCoupon = $getCoupon($pdo, $couponCodeForOrder, true);
                if (!$lockedCoupon) {
                    throw new InvalidArgumentException('Your coupon is no longer available. Remove it and try again.');
                }
                $discountAmount = $calculateDiscount($lockedCoupon, $cartItems);
                if ($discountAmount <= 0) {
                    throw new InvalidArgumentException('Your coupon no longer applies to the current cart.');
                }
            }
            $deliveryFee = delivery_fee_for_pincode($pincode, max(0, $subtotal - $discountAmount), $pdo);
            $taxAmount = gst_cart_tax_amount($cartItems, $discountAmount);
            $orderTotal = max(0, $subtotal - $discountAmount + $deliveryFee + $taxAmount);

            $orderNumber = 'AE-' . strtoupper(bin2hex(random_bytes(5)));
            $paymentExpiresAt = $payment === 'cashfree' ? date('Y-m-d H:i:s', time() + 900) : null;
            $orderStatus = $payment === 'cashfree' ? 'awaiting_payment' : 'placed';
            $paymentReference = $payment === 'cashfree' ? $orderNumber : null;
            if ($payment === 'cashfree') {
                $insertOrder = $pdo->prepare('INSERT INTO orders (user_id,order_number,customer_name,mobile,email,address,city,state,buyer_gstin,buyer_business_name,buyer_business_address,pincode,delivery_slot,coupon_id,coupon_code,discount_amount,subtotal,delivery_fee,tax_amount,total,payment_method,payment_reference,payment_expires_at,payment_status,order_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $insertOrder->execute([
                    $user['id'] ?? null,
                    $orderNumber,
                    $name,
                    $mobile,
                    $email,
                    $address,
                    $city,
                    $state,
                    $buyerGstDetails['buyer_gstin'],
                    $buyerGstDetails['buyer_business_name'],
                    $buyerGstDetails['buyer_business_address'],
                    $pincode,
                    $deliverySlot,
                    $lockedCoupon['id'] ?? null,
                    $lockedCoupon ? $couponCodeForOrder : null,
                    $discountAmount,
                    $subtotal,
                    $deliveryFee,
                    $taxAmount,
                    $orderTotal,
                    $payment,
                    $paymentReference,
                    $paymentExpiresAt,
                    'pending',
                    $orderStatus,
                ]);
            } else {
                $insertOrder = $pdo->prepare('INSERT INTO orders (user_id,order_number,customer_name,mobile,email,address,city,state,buyer_gstin,buyer_business_name,buyer_business_address,pincode,delivery_slot,coupon_id,coupon_code,discount_amount,subtotal,delivery_fee,tax_amount,total,payment_method,payment_status,order_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $insertOrder->execute([
                    $user['id'] ?? null,
                    $orderNumber,
                    $name,
                    $mobile,
                    $email,
                    $address,
                    $city,
                    $state,
                    $buyerGstDetails['buyer_gstin'],
                    $buyerGstDetails['buyer_business_name'],
                    $buyerGstDetails['buyer_business_address'],
                    $pincode,
                    $deliverySlot,
                    $lockedCoupon['id'] ?? null,
                    $lockedCoupon ? $couponCodeForOrder : null,
                    $discountAmount,
                    $subtotal,
                    $deliveryFee,
                    $taxAmount,
                    $orderTotal,
                    $payment,
                    'pending',
                    'placed',
                ]);
            }
            $orderId = (int)$pdo->lastInsertId();
            if ($deliveryPreferences['gift_message'] !== '' || $deliveryPreferences['requested_delivery_date'] !== null) {
                try {
                    $preferenceStmt = $pdo->prepare(
                        'INSERT INTO order_delivery_preferences (order_id,gift_message,requested_delivery_date) VALUES (?,?,?)'
                    );
                    $preferenceStmt->execute([
                        $orderId,
                        $deliveryPreferences['gift_message'],
                        $deliveryPreferences['requested_delivery_date'],
                    ]);
                } catch (PDOException $e) {
                    if (order_delivery_preferences_table_missing($e)) {
                        throw new InvalidArgumentException('Gift messages and preferred delivery dates are not available until migration 021 is applied.');
                    }
                    throw $e;
                }
            }
            $insertItem = $pdo->prepare('INSERT INTO order_items (order_id,product_id,vendor_id,product_name,quantity,price,subtotal) VALUES (?,?,?,?,?,?,?)');
            $updateStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($cartItems as $item) {
                $lineSubtotal = $item['price'] * $item['qty'];
                $insertItem->execute([$orderId, $item['id'], $item['vendor_id'], $item['name'], $item['qty'], $item['price'], $lineSubtotal]);
                $updateStock->execute([$item['qty'], $item['id'], $item['qty']]);
                if ($updateStock->rowCount() !== 1) {
                    throw new RuntimeException('Product stock changed during checkout.');
                }
            }
            if ($lockedCoupon) {
                $consumeCoupon = $pdo->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=? AND is_active=1 AND (usage_limit IS NULL OR used_count<usage_limit)');
                $consumeCoupon->execute([(int)$lockedCoupon['id']]);
                if ($consumeCoupon->rowCount() !== 1) {
                    throw new RuntimeException('Coupon usage limit was reached during checkout.');
                }
                $redemptionStmt = $pdo->prepare('INSERT INTO coupon_redemptions (coupon_id,order_id,user_id,discount_amount) VALUES (?,?,?,?)');
                $redemptionStmt->execute([(int)$lockedCoupon['id'], $orderId, isset($user['id']) ? (int)$user['id'] : null, $discountAmount]);
            }
            if ($payment === 'cod') {
                $insertShipment = $pdo->prepare("INSERT INTO order_shipments (order_id,vendor_id,status) VALUES (?,?,'order_placed')");
                $insertShipmentEvent = $pdo->prepare("INSERT INTO order_shipment_events (shipment_id,status,changed_by_user_id) VALUES (?,'order_placed',?)");
                $vendorIds = array_values(array_unique(array_map(static fn(array $item): int => (int)$item['vendor_id'], $cartItems)));
                foreach ($vendorIds as $vendorId) {
                    $insertShipment->execute([$orderId, $vendorId]);
                    $insertShipmentEvent->execute([(int)$pdo->lastInsertId(), isset($user['id']) ? (int)$user['id'] : null]);
                }
            }
            $pdo->commit();

            if ($payment === 'cashfree' && $cashfreeGateway instanceof CashfreeGateway) {
                try {
                    $gatewayResult = $cashfreeGateway->initiate([
                        'order_id' => $orderNumber,
                        'amount' => $orderTotal,
                        'customer_name' => $name,
                        'customer_email' => $email,
                        'customer_phone' => $mobile,
                        'expires_at' => $paymentExpiresAt,
                    ]);
                    if (empty($gatewayResult['configured']) || empty($gatewayResult['payment_session_id'])) {
                        throw new RuntimeException((string)($gatewayResult['message'] ?? 'Cashfree sandbox did not create a payment session.'));
                    }

                    $_SESSION['cart'] = [];
                    unset($_SESSION['applied_coupon_code']);
                    $_SESSION['cashfree_checkout'] = [
                        'order_id' => $orderNumber,
                        'payment_session_id' => (string)$gatewayResult['payment_session_id'],
                    ];
                    audit_log('order_created', ['order_id' => $orderId]);
                    header('Location: ' . app_url('checkout'), true, 303);
                    exit;
                } catch (Throwable $paymentError) {
                    try {
                        CashfreeOrderLifecycle::releaseExpired($pdo, $orderId, true);
                    } catch (Throwable $releaseError) {
                        error_log('Cashfree reservation release failed for order ' . $orderId . ': ' . $releaseError->getMessage());
                    }
                    error_log('Cashfree order initiation failed for order ' . $orderId . ': ' . $paymentError->getMessage());
                    throw new RuntimeException('Cashfree sandbox could not start payment. Your reserved items were released.', 0, $paymentError);
                }
            }

            $orderNotificationWarning = !send_order_status_email($email, $orderNumber, 'placed', isset($user['id']) ? (int)$user['id'] : null);
            $success = true;
            $_SESSION['cart'] = [];
            unset($_SESSION['applied_coupon_code']);
            audit_log('order_created', ['order_id' => $orderId]);
        } catch (InvalidArgumentException $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $orderError = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException && buyer_gst_invoice_columns_missing($e)) {
                $orderError = 'GST invoice details are unavailable until migration 035 is applied. Your order was not placed.';
            } else {
                error_log('Checkout order placement failed: ' . $e->getMessage());
                $orderError = 'We could not place your order. Please check your cart and try again.';
            }
        }
    }
}
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('Secure checkout')) ?></p><h1><?= esc(app_translate('Delivery & payment')) ?></h1></div></section>
<section class="section">
    <div class="container">
        <?php if ($success): ?>
            <div class="empty-state success"><h2><?= esc(app_translate('Order placed successfully')) ?></h2><p><?= esc(app_translate('Order')) ?> <?= esc($orderNumber) ?> <?= esc(app_translate('has been received. Payment is due on delivery.')) ?></p><?php if ($orderNotificationWarning): ?><p class="form-error" role="status"><?= esc(app_translate('We could not email this order update. You can still track the order from your account.')) ?></p><?php endif; ?><?php if ($user): ?><a class="button primary" href="<?= esc(app_url('orders')) ?>"><?= esc(app_translate('Track order')) ?></a><?php endif; ?> <a class="button ghost" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Continue shopping')) ?></a></div>
        <?php elseif ($cashfreeNotice !== ''): ?>
            <div class="empty-state <?= str_contains($cashfreeNotice, 'verified') ? 'success' : '' ?>"><h2><?= esc(app_translate('Payment status')) ?></h2><p><?= esc(app_translate($cashfreeNotice)) ?></p><?php if ($cashfreeCheckout && $cashfreeAvailable): ?><a class="button primary" href="<?= esc(app_url('checkout')) ?>"><?= esc(app_translate('Return to payment')) ?></a><?php endif; ?><?php if ($user): ?> <a class="button ghost" href="<?= esc(app_url('orders')) ?>"><?= esc(app_translate('View orders')) ?></a><?php endif; ?> <a class="button ghost" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Continue shopping')) ?></a></div>
        <?php elseif ($cashfreeCheckout && $cashfreeAvailable && !empty($cashfreeCheckout['payment_session_id'])): ?>
            <div class="empty-state">
                <h2><?= esc(app_translate('Complete sandbox payment')) ?></h2>
                <p><?= esc(app_translate('Order')) ?> <?= esc($cashfreeCheckout['order_id'] ?? '') ?> <?= esc(app_translate('is awaiting payment. It will not be sent to a seller unless Cashfree confirms payment.')) ?></p>
                <button class="button primary" type="button" id="cashfree-checkout-button"><?= esc(app_translate('Continue to Cashfree sandbox')) ?></button>
                <p id="cashfree-checkout-error" class="form-error" role="alert" hidden><?= esc(app_translate('Cashfree checkout could not be opened. Please retry shortly.')) ?></p>
            </div>
            <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
            <script>
                (function () {
                    var button = document.getElementById('cashfree-checkout-button');
                    button.addEventListener('click', function () {
                        if (typeof window.Cashfree !== 'function') {
                            document.getElementById('cashfree-checkout-error').hidden = false;
                            return;
                        }
                        var cashfree = window.Cashfree({ mode: 'sandbox' });
                        var checkoutResult = cashfree.checkout({
                            paymentSessionId: <?= json_encode((string)$cashfreeCheckout['payment_session_id'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                            redirectTarget: '_self'
                        });
                        if (checkoutResult && typeof checkoutResult.catch === 'function') {
                            checkoutResult.catch(function () {
                                document.getElementById('cashfree-checkout-error').hidden = false;
                            });
                        }
                    });
                }());
            </script>
        <?php elseif ($cashfreeCheckout): ?>
            <div class="empty-state">
                <h2><?= esc(app_translate('Sandbox payment unavailable')) ?></h2>
                <p><?= esc(app_translate('Your pending order is not confirmed. Restore the local Cashfree sandbox configuration or wait for its session to expire.')) ?></p>
            </div>
        <?php elseif (!$cart): ?>
            <div class="empty-state"><h2><?= esc(app_translate('No items in checkout')) ?></h2><a class="button primary" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Shop now')) ?></a></div>
        <?php else: ?>
            <?php if ($orderError): ?><p class="form-error" role="alert"><?= esc(app_translate($orderError)) ?></p><?php endif; ?>
            <?php if ($couponError): ?><p class="form-error" role="alert"><?= esc(app_translate($couponError)) ?></p><?php endif; ?>
            <?php if ($couponMessage): ?><p class="form-success" role="status"><?= esc(app_translate($couponMessage)) ?></p><?php endif; ?>
            <?php if ($hasUnavailableItems): ?>
                <a class="button ghost" href="<?= esc(app_url('cart')) ?>"><?= esc(app_translate('Review cart')) ?></a>
            <?php else: ?>
            <form method="post" class="coupon-apply-form">
                <?= csrf_field() ?>
                <label><span><?= esc(app_translate('Coupon code')) ?></span><input name="coupon_code" maxlength="40" value="<?= esc($appliedCouponCode) ?>" placeholder="<?= esc(app_translate('Enter code')) ?>"></label>
                <button class="button ghost" type="submit" name="action" value="apply_coupon"><?= esc(app_translate('Apply coupon')) ?></button>
                <?php if ($appliedCouponCode !== ''): ?><button class="button ghost" type="submit" name="action" value="remove_coupon"><?= esc(app_translate('Remove coupon')) ?></button><?php endif; ?>
            </form>
            <form method="post" class="checkout-grid">
                <?= csrf_field() ?>
                <div class="form-card">
                    <h2><?= esc(app_translate('Delivery information')) ?></h2>
                    <div class="form-grid">
                        <label><span><?= esc(app_translate('Full name')) ?></span><input name="name" value="<?= esc($_POST['name'] ?? $defaultAddress['full_name'] ?? $user['name'] ?? '') ?>" required></label>
                        <label><span><?= esc(app_translate('Mobile number')) ?></span><input name="mobile" type="tel" pattern="[0-9]{10}" value="<?= esc($_POST['mobile'] ?? $defaultAddress['mobile'] ?? $user['mobile'] ?? '') ?>" required></label>
                        <label><span><?= esc(app_translate('Email')) ?></span><input name="email" type="email" value="<?= esc($_POST['email'] ?? $user['email'] ?? '') ?>"></label>
                        <label><span><?= esc(app_translate('PIN code')) ?></span><input name="pincode" pattern="[0-9]{6}" value="<?= esc($_POST['pincode'] ?? $defaultAddress['pincode'] ?? '') ?>" required></label>
                        <p class="form-hint full"><?= esc(app_translate('Valid six-digit PIN codes are checked for delivery coverage. The selected delivery time is a preference, not a carrier-confirmed appointment.')) ?></p>
                        <label><span><?= esc(app_translate('City')) ?></span><input name="city" maxlength="100" value="<?= esc($_POST['city'] ?? $defaultAddress['city'] ?? '') ?>" required></label>
                        <label><span><?= esc(app_translate('State')) ?></span><input name="state" maxlength="100" value="<?= esc($_POST['state'] ?? $defaultAddress['state'] ?? '') ?>" required></label>
                        <label><span><?= esc(app_translate('Preferred delivery time slot')) ?></span><select name="delivery_slot" required><option value=""><?= esc(app_translate('Select a time slot')) ?></option><?php foreach ($deliverySlots as $slotCode => $slotLabel): ?><option value="<?= esc($slotCode) ?>" <?= ($_POST['delivery_slot'] ?? '') === $slotCode ? 'selected' : '' ?>><?= esc(app_translate($slotLabel)) ?></option><?php endforeach; ?></select></label>
                        <label class="full"><span><?= esc(app_translate('Gift message (optional, up to 500 characters)')) ?></span><textarea name="gift_message" rows="3" maxlength="500"><?= esc($giftMessageFormValue) ?></textarea></label>
                        <label><span><?= esc(app_translate('Preferred delivery date (optional)')) ?></span><input name="requested_delivery_date" type="date" min="<?= esc((new DateTimeImmutable('today'))->format('Y-m-d')) ?>" max="<?= esc((new DateTimeImmutable('today'))->modify('+180 days')->format('Y-m-d')) ?>" value="<?= esc($requestedDeliveryDateFormValue) ?>"></label>
                        <p class="form-hint full"><?= esc(app_translate('These preferences are visible to sellers assigned to your order and are not a delivery guarantee. Standard delivery timelines still apply.')) ?></p>
                        <?php
                        $defaultAddressText = $defaultAddress ? trim(implode("\n", array_filter([
                            $defaultAddress['address_line1'],
                            $defaultAddress['address_line2'],
                        ]))) : '';
                        ?>
                        <label class="full"><span><?= esc(app_translate('Full address')) ?></span><textarea name="address" rows="4" required><?= esc($_POST['address'] ?? $defaultAddressText) ?></textarea></label>
                    </div>
                    <h2><?= esc(app_translate('GST invoice details (optional)')) ?></h2>
                    <p class="form-hint"><?= esc(app_translate('Only enter these for a business invoice. GSTIN format is checked, but it is not verified against a government registry.')) ?></p>
                    <div class="form-grid">
                        <label class="full"><span><?= esc(app_translate('Buyer GSTIN')) ?></span><input name="buyer_gstin" maxlength="15" pattern="[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z][1-9A-Za-z][Zz][0-9A-Za-z]" value="<?= esc($buyerGstFormValues['buyer_gstin']) ?>" autocomplete="off"></label>
                        <label class="full"><span><?= esc(app_translate('Business name')) ?></span><input name="buyer_business_name" maxlength="180" value="<?= esc($buyerGstFormValues['buyer_business_name']) ?>" autocomplete="organization"></label>
                        <label class="full"><span><?= esc(app_translate('Registered business address')) ?></span><textarea name="buyer_business_address" rows="3" maxlength="1000" autocomplete="street-address"><?= esc($buyerGstFormValues['buyer_business_address']) ?></textarea></label>
                    </div>
                    <h2><?= esc(app_translate('Payment method')) ?></h2>
                    <label class="payment-option"><input type="radio" name="payment" value="cod" checked><span><strong><?= esc(app_translate('Cash on delivery')) ?></strong><small><?= esc(app_translate('Pay when your order is delivered')) ?></small></span></label>
                    <?php if ($cashfreeAvailable): ?><label class="payment-option"><input type="radio" name="payment" value="cashfree" <?= ($_POST['payment'] ?? '') === 'cashfree' ? 'checked' : '' ?>><span><strong><?= esc(app_translate('Cashfree sandbox')) ?></strong><small><?= esc(app_translate('Test payment only; verified before order confirmation')) ?></small></span></label><?php endif; ?>
                </div>
                <aside class="summary">
                    <h2><?= esc(app_translate('Payable')) ?></h2>
                    <div><span><?= esc(app_translate('Subtotal')) ?></span><strong>₹<?= number_format($subtotal, 2) ?></strong></div>
                    <?php if ($couponDiscount > 0): ?><div><span><?= esc(app_translate('Discount')) ?> (<?= esc($appliedCouponCode) ?>)</span><strong>-₹<?= number_format($couponDiscount, 2) ?></strong></div><?php endif; ?>
                    <div><span><?= esc(app_translate('Delivery')) ?></span><strong><?= $deliveryFeePreview > 0 ? '₹' . number_format($deliveryFeePreview, 2) : esc(app_translate('Free')) ?></strong></div>
                    <?php if ($taxPreview > 0): ?><div><span><?= esc(app_translate('GST')) ?></span><strong>₹<?= number_format($taxPreview, 2) ?></strong></div><?php endif; ?>
                    <hr>
                    <div><span><?= esc(app_translate('Total')) ?></span><strong>₹<?= number_format(max(0, $subtotal - $couponDiscount + $deliveryFeePreview + $taxPreview), 2) ?></strong></div>
                    <p class="form-hint"><?= esc(app_translate('Before ordering, please read our')) ?> <a href="<?= esc(app_url('terms')) ?>"><?= esc(app_translate('Terms & Conditions')) ?></a>, <a href="<?= esc(app_url('privacy-policy')) ?>"><?= esc(app_translate('Privacy Policy')) ?></a>, <a href="<?= esc(app_url('cancellation-policy')) ?>"><?= esc(app_translate('Cancellation Policy')) ?></a>, <a href="<?= esc(app_url('return-policy')) ?>"><?= esc(app_translate('Return Policy')) ?></a> <?= esc(app_translate('and')) ?> <a href="<?= esc(app_url('shipping-policy')) ?>"><?= esc(app_translate('Shipping Policy')) ?></a>. <?= esc(app_translate('See the')) ?> <a href="<?= esc(app_url('refund-policy')) ?>"><?= esc(app_translate('Refund Policy')) ?></a> <?= esc(app_translate('for refund details.')) ?></p>
                    <input type="hidden" name="place_order" value="1">
                    <button class="button primary full" type="submit"><?= esc(app_translate('Place order')) ?></button>
                </aside>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
