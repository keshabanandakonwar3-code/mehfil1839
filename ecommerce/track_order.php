  
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = "Track My Orders";

require_login();

$userId = (int)$_SESSION['user']['id'];
$searchId = trim($_GET['order_id'] ?? '');

$sql = "
    SELECT
        id,
        total,
        status,
        payment_method,
        payment_status,
        transaction_id,
        shipping_name,
        phone,
        address,
        city,
        pincode,
        created_at
    FROM orders
    WHERE customer_id = ?
";

$params = [$userId];
$types = "i";

if ($searchId !== '' && ctype_digit($searchId)) {
    $sql .= " AND id = ?";
    $params[] = (int)$searchId;
    $types .= "i";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();

$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$statusSteps = [
    'placed' => 1,
    'processing' => 2,
    'shipped' => 3,
    'delivered' => 4
];

$statusLabels = [
    'awaiting_payment' => 'Awaiting Payment',
    'placed' => 'Order Placed',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled'
];

include __DIR__ . '/includes/header.php';
?>

<style>
.af-track {
    background: #f8f7f1;
    min-height: 80vh;
    padding: 60px 18px 90px;
    color: #2c4030;
}

.af-track .track-wrap {
    max-width: 1100px;
    margin: auto;
}

.af-track .track-heading {
    text-align: center;
    margin-bottom: 40px;
}

.af-track .track-heading small {
    color: #81916c;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 11px;
}

.af-track .track-heading h1 {
    font-family: Georgia, serif;
    font-size: clamp(34px, 5vw, 52px);
    margin: 15px 0;
    color: #294b36;
}

.af-track .track-heading p {
    color: #78816f;
}

.af-track .search-box {
    background: #fff;
    padding: 20px;
    border-radius: 16px;
    display: flex;
    gap: 12px;
    margin-bottom: 30px;
    box-shadow: 0 6px 25px rgba(45, 65, 40, .05);
}

.af-track .search-box input {
    flex: 1;
    min-width: 0;
    border: 1px solid #e3e6db;
    border-radius: 10px;
    padding: 13px 16px;
}

.af-track .btn-track {
    background: #355d43;
    color: white;
    border: none;
    border-radius: 10px;
    padding: 13px 22px;
    font-weight: 600;
}

.af-track .btn-track:hover {
    background: #244531;
}

.af-track .order-card {
    background: white;
    border: 1px solid #e8e9df;
    border-radius: 20px;
    margin-bottom: 25px;
    overflow: hidden;
    box-shadow: 0 8px 28px rgba(35, 55, 40, .045);
    animation: afFade .45s ease both;
}

.af-track .order-top {
    padding: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    border-bottom: 1px solid #edf0e7;
    flex-wrap: wrap;
}

.af-track .order-number {
    font-size: 20px;
    font-weight: 700;
    color: #294b36;
}

.af-track .order-date {
    color: #8a9183;
    font-size: 13px;
    margin-top: 5px;
}

.af-track .status-badge {
    background: #edf4e8;
    color: #42683e;
    border-radius: 30px;
    padding: 9px 15px;
    font-size: 12px;
    font-weight: 700;
}

.af-track .status-badge.cancelled {
    background: #fff0ed;
    color: #a13e30;
}

.af-track .status-badge.awaiting_payment {
    background: #fff5df;
    color: #8a641c;
}

.af-track .order-body {
    padding: 25px;
}

.af-track .progress-track {
    display: flex;
    align-items: flex-start;
    margin: 25px 0 35px;
    position: relative;
}

.af-track .progress-track:before {
    content: "";
    position: absolute;
    height: 3px;
    background: #e3e7dd;
    top: 15px;
    left: 12%;
    right: 12%;
}

.af-track .progress-step {
    flex: 1;
    text-align: center;
    position: relative;
    z-index: 1;
}

.af-track .progress-dot {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #e2e6dc;
    color: #88927f;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 12px;
    font-size: 13px;
}

.af-track .progress-step.done .progress-dot {
    background: #426c48;
    color: white;
}

.af-track .progress-step span {
    font-size: 12px;
    color: #939a8c;
}

.af-track .progress-step.done span {
    color: #355d43;
    font-weight: 600;
}

.af-track .order-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    padding: 20px 0;
    border-top: 1px solid #edf0e7;
}

.af-track .info-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #939a8c;
    margin-bottom: 7px;
}

.af-track .info-value {
    font-size: 14px;
    font-weight: 600;
    color: #314c37;
    overflow-wrap: anywhere;
}

.af-track .delivery-address {
    background: #f7f8f2;
    padding: 17px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.7;
    color: #6f7967;
}

.af-track .empty-orders {
    background: white;
    text-align: center;
    padding: 60px 25px;
    border-radius: 20px;
}

.af-track .empty-orders i {
    font-size: 45px;
    color: #9eaf91;
    margin-bottom: 20px;
}

.af-track .empty-orders h3 {
    font-family: Georgia, serif;
    color: #355d43;
}

.af-track .empty-orders a {
    display: inline-block;
    margin-top: 20px;
    background: #355d43;
    color: white;
    padding: 12px 24px;
    border-radius: 30px;
    text-decoration: none;
}

@keyframes afFade {
    from {opacity: 0; transform: translateY(12px);}
    to {opacity: 1; transform: translateY(0);}
}

@media(max-width:650px) {
    .af-track {
        padding: 35px 12px 60px;
    }

    .af-track .search-box {
        flex-direction: column;
    }

    .af-track .order-body,
    .af-track .order-top {
        padding: 18px;
    }

    .af-track .order-info {
        grid-template-columns: 1fr 1fr;
    }

    .af-track .progress-step span {
        font-size: 10px;
    }

    .af-track .progress-dot {
        width: 27px;
        height: 27px;
        font-size: 11px;
    }

    .af-track .progress-track:before {
        top: 13px;
    }
}
</style>

<div class="af-track">
<div class="track-wrap">

    <div class="track-heading">
        <small>From our kitchen to your doorstep</small>
        <h1>Track Your Order</h1>
        <p>Follow your Assam flavours delivery every step of the way.</p>
    </div>

    <form class="search-box" method="GET"
          action="<?= e(url('track_order.php')) ?>">

        <input
            type="search"
            name="order_id"
            value="<?= e($searchId) ?>"
            placeholder="Enter your order number"
            aria-label="Search order number">

        <button type="submit" class="btn-track">
            <i class="fa-solid fa-magnifying-glass me-2"></i>
            Track Order
        </button>

        <?php if ($searchId !== ''): ?>
            <a href="<?= e(url('track_order.php')) ?>"
               class="btn btn-outline-secondary"
               style="border-radius:10px;padding:12px;">
                All Orders
            </a>
        <?php endif; ?>

    </form>

    <?php if ($searchId !== '' && !ctype_digit($searchId)): ?>

        <div class="alert alert-warning">
            Please enter a valid numeric order number.
        </div>

    <?php elseif (empty($orders)): ?>

        <div class="empty-orders">
            <i class="fa-solid fa-box-open"></i>
            <h3>No orders found</h3>
            <p class="text-muted">
                We couldn't find an order matching your search.
            </p>
            <a href="<?= e(url('shop.php')) ?>">
                Explore Our Shop
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <?php
            $status = strtolower($order['status']);
            $step = $statusSteps[$status] ?? 0;
            $parcelStmt = $db->prepare("SELECT sh.*, sc.name company_name, sc.tracking_url, u.name seller_name FROM shipments sh JOIN users u ON u.id=sh.seller_id LEFT JOIN shipping_companies sc ON sc.id=sh.shipping_company_id WHERE sh.order_id=? ORDER BY sh.id");
            $parcelStmt->bind_param('i', $order['id']);
            $parcelStmt->execute();
            $parcels = $parcelStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            ?>

            <div class="order-card">

                <div class="order-top">
                    <div>
                        <div class="order-number">
                            Order #<?= (int)$order['id'] ?>
                        </div>

                        <div class="order-date">
                            Placed on
                            <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                        </div>
                    </div>

                    <span class="status-badge <?= e($status) ?>">
                        <?= e($statusLabels[$status] ?? ucfirst($status)) ?>
                    </span>
                </div>

                <div class="order-body">

                    <?php if ($status === 'cancelled'): ?>

                        <div class="alert alert-danger">
                            <i class="fa-solid fa-circle-xmark me-2"></i>
                            This order has been cancelled.
                        </div>

                    <?php elseif ($status === 'awaiting_payment'): ?>

                        <div class="alert alert-warning">
                            <i class="fa-solid fa-clock me-2"></i>
                            Your order is waiting for payment confirmation.
                        </div>

                    <?php else: ?>

                        <div class="progress-track">

                            <?php
                            $steps = [
                                1 => 'Placed',
                                2 => 'Processing',
                                3 => 'Shipped',
                                4 => 'Delivered'
                            ];
                            ?>

                            <?php foreach ($steps as $number => $label): ?>

                                <div class="progress-step <?= $step >= $number ? 'done' : '' ?>">

                                    <div class="progress-dot">
                                        <?php if ($step >= $number): ?>
                                            <i class="fa-solid fa-check"></i>
                                        <?php else: ?>
                                            <?= $number ?>
                                        <?php endif; ?>
                                    </div>

                                    <span><?= e($label) ?></span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <div class="order-info">

                        <div>
                            <div class="info-label">Order Total</div>
                            <div class="info-value">
                                <?= money($order['total']) ?>
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Payment Method</div>
                            <div class="info-value">
                                <?= strtoupper(e($order['payment_method'])) ?>
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Payment Status</div>
                            <div class="info-value">
                                <?= ucfirst(e($order['payment_status'])) ?>
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Recipient</div>
                            <div class="info-value">
                                <?= e($order['shipping_name']) ?>
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Contact Number</div>
                            <div class="info-value">
                                <?= e($order['phone']) ?>
                            </div>
                        </div>

                        <div>
                            <div class="info-label">Order Reference</div>
                            <div class="info-value">
                                #<?= (int)$order['id'] ?>
                            </div>
                        </div>

                    </div>

                    <div class="delivery-address">
                        <strong>
                            <i class="fa-solid fa-location-dot me-2"></i>
                            Delivery Address
                        </strong>
                        <br>

                        <?= e($order['address']) ?>,
                        <?= e($order['city']) ?> -
                        <?= e($order['pincode']) ?>
                    </div>

                    <?php if (!empty($parcels)): ?>
                        <div class="mt-4">
                            <h5 style="font-family:Georgia,serif;color:#355d43;font-weight:700;">Parcel & Courier Tracking</h5>
                            <?php foreach ($parcels as $parcel): ?>
                                <div style="border:1px solid #e8ede3;border-radius:13px;padding:16px;margin-top:12px;background:#fff;">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                        <div>
                                            <strong style="color:#294b36;">Parcel #<?= (int)$parcel['id'] ?></strong>
                                            <div class="small text-muted mt-1">Seller: <?= e($parcel['seller_name']) ?></div>
                                            <div class="small text-muted">Courier: <?= e($parcel['company_name'] ?: ($parcel['courier_name'] ?: 'Not assigned')) ?></div>
                                        </div>
                                        <span class="status-badge <?= e($parcel['status']) ?>"><?= e(ucwords(str_replace('_',' ',$parcel['status']))) ?></span>
                                    </div>
                                    <?php if (!empty($parcel['tracking_number'])): ?>
                                        <div class="mt-3 small"><b>Tracking / AWB:</b> <span style="letter-spacing:.4px;"><?= e($parcel['tracking_number']) ?></span></div>
                                        <?php if (!empty($parcel['tracking_url']) && strpos($parcel['tracking_url'], '{tracking}') !== false): ?>
                                            <a class="btn btn-sm btn-outline-success mt-2" target="_blank" rel="noopener" href="<?= e(str_replace('{tracking}', rawurlencode($parcel['tracking_number']), $parcel['tracking_url'])) ?>">Track on courier website</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="small text-muted mt-2">Tracking number will appear after the courier is assigned.</div>
                                    <?php endif; ?>
                                    <?php
                                    $historyStmt = $db->prepare('SELECT status,location,description,created_at FROM shipment_tracking_history WHERE shipment_id=? ORDER BY id DESC LIMIT 8');
                                    $historyStmt->bind_param('i', $parcel['id']);
                                    $historyStmt->execute();
                                    $parcelHistory = $historyStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                                    ?>
                                    <?php if ($parcelHistory): ?>
                                        <div class="mt-3 pt-2" style="border-top:1px solid #edf0e7;">
                                            <div class="small fw-bold mb-2" style="color:#536c4b;">Tracking updates</div>
                                            <?php foreach ($parcelHistory as $event): ?>
                                                <div class="d-flex gap-2 small mb-2">
                                                    <i class="fa-solid fa-circle-check mt-1" style="color:#78936a;"></i>
                                                    <div><b><?= e(ucwords(str_replace('_',' ',$event['status']))) ?></b> — <?= e($event['description']) ?>
                                                        <?php if ($event['location']): ?><span class="text-muted"> · <?= e($event['location']) ?></span><?php endif; ?>
                                                        <div class="text-muted" style="font-size:10px;"><?= e(date('d M Y, h:i A', strtotime($event['created_at']))) ?></div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
