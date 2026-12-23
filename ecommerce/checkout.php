
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/shipping.php';

$page_title = "Checkout";

require_login();

$userId = (int)$_SESSION['user']['id'];

/* ==========================================
   FETCH SAVED CUSTOMER PROFILE
========================================== */

$profileStmt = $db->prepare("
    SELECT name, phone, address, country, state, city, pincode
    FROM users
    WHERE id = ?
    LIMIT 1
");

$profileStmt->bind_param('i', $userId);
$profileStmt->execute();

$customer = $profileStmt->get_result()->fetch_assoc();

if (!$customer) {
    flash('Customer profile not found.', 'danger');
    redirect('account.php');
}

/* ==========================================
   CHECK CART
========================================== */

if (empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$ids = array_map('intval', array_keys($_SESSION['cart']));
$in = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

$s = $db->prepare("
    SELECT *
    FROM products
    WHERE id IN ($in)
    AND status = 'active'
");

$s->bind_param($types, ...$ids);
$s->execute();

$products = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$subtotal = 0;

foreach ($products as $p) {
    $q = (int)($_SESSION['cart'][$p['id']] ?? 0);

    if ($q < 1 || $q > (int)$p['stock']) {
        flash('One or more cart quantities are no longer available. Please review your cart.', 'danger');
        redirect('cart.php');
    }

    $subtotal += (float)$p['price'] * $q;
}

$shippingFee = max(0, (float)SHIPPING_FLAT_RATE);
$total = $subtotal + $shippingFee;

/* ==========================================
   FORM VALUES - DATABASE DEFAULTS
========================================== */

$error = '';

$name = trim($_POST['name'] ?? $customer['name'] ?? '');
$phone = trim($_POST['phone'] ?? $customer['phone'] ?? '');
$address = trim($_POST['address'] ?? $customer['address'] ?? '');
$country = trim($_POST['country'] ?? $customer['country'] ?? 'India');
$state = trim($_POST['state'] ?? $customer['state'] ?? 'Assam');
$city = trim($_POST['city'] ?? $customer['city'] ?? '');
$pin = trim($_POST['pincode'] ?? $customer['pincode'] ?? '');

$method = $_POST['payment_method'] ?? 'cod';

/* ==========================================
   PLACE ORDER
========================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    if (
        !$name ||
        !$phone ||
        !$address ||
        !$country ||
        !$state ||
        !$city ||
        !$pin ||
        !in_array($method, ['cod', 'razorpay'], true)
    ) {
        $error = 'Please complete all delivery details and select a payment method.';
    } else {

        try {

            $db->begin_transaction();

            /* Lock and verify stock */

            foreach ($products as $p) {

                $q = (int)$_SESSION['cart'][$p['id']];

                $lock = $db->prepare("
                    SELECT stock
                    FROM products
                    WHERE id = ?
                    FOR UPDATE
                ");

                $lock->bind_param('i', $p['id']);
                $lock->execute();

                $stockRow = $lock->get_result()->fetch_assoc();

                if (!$stockRow || (int)$stockRow['stock'] < $q) {
                    throw new RuntimeException(
                        'Stock changed. Please review your cart.'
                    );
                }
            }

            $status = $method === 'cod' ? 'placed' : 'awaiting_payment';
            $pay = $method === 'cod' ? 'cod' : 'razorpay';

            /* Create order */

            $s = $db->prepare("
                INSERT INTO orders(
                    customer_id,
                    total,
                    shipping_fee,
                    status,
                    payment_method,
                    shipping_name,
                    phone,
                    address,
                    city,
                    pincode,
                    shipping_state,
                    shipping_country
                )
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?)
            ");

            $s->bind_param(
                'iddsssssssss',
                $userId,
                $total,
                $shippingFee,
                $status,
                $pay,
                $name,
                $phone,
                $address,
                $city,
                $pin,
                $state,
                $country
            );

            $s->execute();

            $orderId = $db->insert_id;

            /* Create order items and deduct stock */

            foreach ($products as $p) {

                $q = (int)$_SESSION['cart'][$p['id']];
                $price = (float)$p['price'];
                $seller = (int)$p['seller_id'];

                $item = $db->prepare("
                    INSERT INTO order_items(
                        order_id,
                        product_id,
                        seller_id,
                        product_name,
                        unit_price,
                        quantity
                    )
                    VALUES(?,?,?,?,?,?)
                ");

                $item->bind_param(
                    'iiisdi',
                    $orderId,
                    $p['id'],
                    $seller,
                    $p['name'],
                    $price,
                    $q
                );

                $item->execute();

                $upd = $db->prepare("
                    UPDATE products
                    SET stock = stock - ?
                    WHERE id = ?
                ");

                $upd->bind_param('ii', $q, $p['id']);
                $upd->execute();
            }

            // Create one separate parcel for each seller in this customer order.
            $sellerIds = array_values(array_unique(array_map('intval', array_column($products, 'seller_id'))));
            foreach ($sellerIds as $sellerId) {
                $parcel = $db->prepare("INSERT INTO shipments(order_id,seller_id,status) VALUES(?,?,'pending')");
                $parcel->bind_param('ii', $orderId, $sellerId);
                $parcel->execute();
                $shipmentId = (int)$db->insert_id;
                shipping_add_history($db, $shipmentId, 'pending', 'Order received. Waiting for seller to prepare the parcel.', '', 'system');
            }

            $db->commit();

            /* COD */

            if ($method === 'cod') {

                unset($_SESSION['cart']);

                flash('Your COD order has been placed successfully.');

                redirect('account.php');
            }

            /* Razorpay */

            $_SESSION['pending_order'] = $orderId;

            redirect('payment.php');

        } catch (Throwable $e) {

            $db->rollback();

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to place your order. Please try again.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
.af-checkout {
    background: #f8f7f1;
    padding: 60px 0 85px;
    color: #2c4030;
    min-height: 75vh;
}

.af-checkout .checkout-container {
    max-width: 1180px;
    margin: auto;
}

.af-checkout .checkout-eyebrow {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-weight: 700;
    color: #758666;
    margin-bottom: 12px;
}

.af-checkout .checkout-title {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: clamp(38px, 5vw, 58px);
    font-weight: 600;
    line-height: 1.1;
    color: #263b2b;
    margin-bottom: 12px;
}

.af-checkout .checkout-intro {
    color: #83877c;
    font-size: 15px;
    margin-bottom: 35px;
}

.af-checkout .checkout-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 380px;
    gap: 28px;
    align-items: start;
}

.af-checkout .checkout-panel,
.af-checkout .order-panel {
    background: #fff;
    border: 1px solid #e9e8df;
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(35, 56, 39, .035);
}

.af-checkout .checkout-panel {
    padding: 30px;
}

.af-checkout .panel-heading {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.af-checkout .heading-icon {
    width: 48px;
    height: 48px;
    background: #edf1e7;
    color: #647a53;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.af-checkout .panel-heading h3 {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 29px;
    font-weight: 600;
    margin: 0;
    color: #2b402f;
}

.af-checkout .panel-heading p {
    color: #888b81;
    font-size: 12px;
    margin: 3px 0 0;
}

.af-checkout .form-label {
    font-size: 12px;
    font-weight: 700;
    color: #53664a;
    margin-bottom: 9px;
}

.af-checkout .form-control {
    border: 1px solid #e3e4d9;
    background: #fcfcf9;
    color: #304332;
    border-radius: 11px;
    padding: 13px 15px;
    font-size: 14px;
    transition: .25s ease;
}

.af-checkout .form-control:focus {
    background: #fff;
    border-color: #7a9069;
    box-shadow: 0 0 0 4px rgba(122, 144, 105, .12);
}

.af-checkout textarea.form-control {
    resize: vertical;
    min-height: 115px;
}

.af-checkout .form-section {
    margin-bottom: 25px;
}

.af-checkout .section-divider {
    border: none;
    border-top: 1px solid #eeeee7;
    margin: 30px 0;
}

.af-checkout .payment-heading {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 28px;
    font-weight: 600;
    margin-bottom: 18px;
}

.af-checkout .payment-option {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 17px;
    border: 1px solid #e5e6dc;
    border-radius: 13px;
    margin-bottom: 12px;
    cursor: pointer;
    transition: .25s ease;
    background: #fff;
}

.af-checkout .payment-option:hover {
    border-color: #8a9a7b;
    background: #fafbf7;
}

.af-checkout .payment-option:has(input:checked) {
    border-color: #647b52;
    background: #f1f5eb;
}

.af-checkout .payment-option input {
    accent-color: #60774e;
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

.af-checkout .payment-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #edf1e7;
    color: #657c50;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.af-checkout .payment-info {
    flex: 1;
}

.af-checkout .payment-info strong {
    display: block;
    color: #334632;
    font-size: 14px;
    margin-bottom: 4px;
}

.af-checkout .payment-info small {
    display: block;
    color: #888b81;
    font-size: 11px;
    line-height: 1.5;
}

.af-checkout .order-panel {
    padding: 28px;
    position: sticky;
    top: 25px;
}

.af-checkout .order-title {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 31px;
    font-weight: 600;
    margin-bottom: 6px;
}

.af-checkout .order-subtitle {
    font-size: 12px;
    color: #888b81;
    margin-bottom: 25px;
}

.af-checkout .order-product {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #eeeee7;
    font-size: 13px;
}

.af-checkout .order-product-name {
    color: #495b43;
    line-height: 1.5;
}

.af-checkout .order-product-name small {
    display: block;
    font-size: 11px;
    color: #8a8d83;
    margin-top: 4px;
}

.af-checkout .order-product-price {
    color: #2e4331;
    font-weight: 700;
    white-space: nowrap;
}

.af-checkout .order-total-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: center;
    padding-top: 22px;
    color: #2e4331;
    font-weight: 700;
}

.af-checkout .order-total {
    font-size: 25px;
    color: #647b52;
}

.af-checkout .place-order-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    padding: 16px 20px;
    margin-top: 25px;
    border-radius: 50px;
    background: #536b43;
    color: #fff;
    border: 1px solid #536b43;
    font-size: 14px;
    font-weight: 700;
    transition: .3s ease;
}

.af-checkout .place-order-btn:hover {
    background: #344b32;
    border-color: #344b32;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(52, 75, 50, .16);
}

.af-checkout .secure-message {
    text-align: center;
    font-size: 11px;
    color: #898e82;
    margin-top: 15px;
    line-height: 1.7;
}

.af-checkout .secure-message i {
    color: #738760;
    margin-right: 5px;
}

.af-checkout .back-cart {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #647a53;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    margin-top: 22px;
    transition: .2s;
}

.af-checkout .back-cart:hover {
    color: #2d422f;
    gap: 13px;
}

.af-checkout .checkout-alert {
    border-radius: 12px;
    font-size: 14px;
    margin-bottom: 25px;
}

@media(max-width: 991px) {
    .af-checkout .checkout-layout {
        grid-template-columns: 1fr;
    }

    .af-checkout .order-panel {
        position: static;
    }
}

@media(max-width: 600px) {
    .af-checkout {
        padding: 40px 0 60px;
    }

    .af-checkout .checkout-panel {
        padding: 20px;
    }

    .af-checkout .order-panel {
        padding: 22px;
    }

    .af-checkout .panel-heading h3 {
        font-size: 25px;
    }

    .af-checkout .payment-option {
        padding: 13px;
        gap: 10px;
    }

    .af-checkout .payment-icon {
        width: 36px;
        height: 36px;
    }
}
</style>

<section class="af-checkout">

    <div class="container checkout-container">

        <div class="checkout-eyebrow">
            A little taste of Assam
        </div>

        <h1 class="checkout-title">
            Complete Your Order
        </h1>

        <p class="checkout-intro">
            Your saved delivery details are ready. Please review them before placing your order.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger checkout-alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="checkout-layout">

                <!-- DELIVERY DETAILS -->

                <div class="checkout-panel">

                    <div class="panel-heading">

                        <div class="heading-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div>
                            <h3>Delivery Details</h3>
                            <p>Fetched from your saved customer profile</p>
                        </div>

                    </div>

                    <div class="form-section">
                        <label class="form-label">Full Name</label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            placeholder="Enter your full name"
                            value="<?= e($name) ?>"
                            required
                            autocomplete="name"
                        >
                    </div>

                    <div class="form-section">
                        <label class="form-label">Phone Number</label>

                        <input
                            type="tel"
                            name="phone"
                            class="form-control"
                            placeholder="Enter your contact number"
                            value="<?= e($phone) ?>"
                            required
                            autocomplete="tel"
                        >
                    </div>

                    <div class="form-section">
                        <label class="form-label">Complete Delivery Address</label>

                        <textarea
                            name="address"
                            class="form-control"
                            placeholder="House number, street, locality, landmark..."
                            required
                            autocomplete="street-address"
                        ><?= e($address) ?></textarea>
                    </div>

                    <div class="form-section">
                        <label class="form-label">Country</label>

                        <input
                            type="text"
                            name="country"
                            class="form-control"
                            value="<?= e($country) ?>"
                            required
                            autocomplete="country-name"
                        >
                    </div>

                    <div class="form-section">
                        <label class="form-label">State</label>

                        <input
                            type="text"
                            name="state"
                            class="form-control"
                            value="<?= e($state) ?>"
                            required
                            autocomplete="address-level1"
                        >
                    </div>

                    <div class="row g-3">

                        <div class="col-md-7">
                            <label class="form-label">City / District</label>

                            <input
                                type="text"
                                name="city"
                                class="form-control"
                                placeholder="City or district"
                                value="<?= e($city) ?>"
                                required
                                autocomplete="address-level2"
                            >
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">PIN Code</label>

                            <input
                                type="text"
                                name="pincode"
                                class="form-control"
                                placeholder="PIN code"
                                value="<?= e($pin) ?>"
                                required
                                maxlength="12"
                                autocomplete="postal-code"
                            >
                        </div>

                    </div>

                    <hr class="section-divider">

                    <!-- PAYMENT -->

                    <h3 class="payment-heading">
                        Choose Payment Method
                    </h3>

                    <label class="payment-option">

                        <input
                            type="radio"
                            name="payment_method"
                            value="cod"
                            <?= $method === 'cod' ? 'checked' : '' ?>
                        >

                        <span class="payment-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </span>

                        <span class="payment-info">
                            <strong>Cash on Delivery</strong>

                            <small>
                                Pay when your order arrives at your doorstep.
                            </small>
                        </span>

                    </label>

                    <label class="payment-option">

                        <input
                            type="radio"
                            name="payment_method"
                            value="razorpay"
                            <?= $method === 'razorpay' ? 'checked' : '' ?>
                        >

                        <span class="payment-icon">
                            <i class="fa-solid fa-credit-card"></i>
                        </span>

                        <span class="payment-info">
                            <strong>Online Payment</strong>

                            <small>
                                UPI, debit card, credit card or netbanking through Razorpay.
                            </small>
                        </span>

                    </label>

                </div>

                <!-- ORDER SUMMARY -->

                <aside class="order-panel">

                    <h3 class="order-title">Your Order</h3>

                    <p class="order-subtitle">
                        A basket of authentic Assam flavours.
                    </p>

                    <?php foreach ($products as $p): ?>

                        <?php
                        $q = (int)$_SESSION['cart'][$p['id']];
                        $lineTotal = (float)$p['price'] * $q;
                        ?>

                        <div class="order-product">

                            <div class="order-product-name">

                                <?= e($p['name']) ?>

                                <small>
                                    <?= e($p['weight'] ?? '') ?>
                                    &nbsp;·&nbsp;
                                    Qty: <?= $q ?>
                                </small>

                            </div>

                            <div class="order-product-price">
                                <?= money($lineTotal) ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                    <div class="order-total-row">
                        <span>Subtotal</span>
                        <span><?= money($subtotal) ?></span>
                    </div>

                    <div class="order-total-row">
                        <span>Shipping</span>
                        <span style="font-size:13px;color:#888b81;">
                            <?= $shippingFee > 0 ? money($shippingFee) : 'Free' ?>
                        </span>
                    </div>

                    <div class="order-total-row">
                        <span>Total</span>
                        <span class="order-total"><?= money($total) ?></span>
                    </div>

                    <button type="submit" class="place-order-btn">
                        Place My Order
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                    <div class="secure-message">
                        <i class="fa-solid fa-shield-halved"></i>
                        Your checkout details are submitted securely.
                        <br>
                        COD and online payment available.
                    </div>

                    <a href="<?= url('cart.php') ?>" class="back-cart">
                        <i class="fa-solid fa-arrow-left"></i>
                        Return to Shopping Bag
                    </a>

                </aside>

            </div>

        </form>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
