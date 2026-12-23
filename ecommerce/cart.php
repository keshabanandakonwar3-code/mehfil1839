
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = "Your Shopping Bag";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int)$_POST['remove']]);
    } else {
        foreach (($_POST['qty'] ?? []) as $id => $qty) {
            $id  = (int)$id;
            $qty = (int)$qty;

            if ($qty < 1) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = min(99, $qty);
            }
        }
    }

    flash('Cart updated.');
    redirect('cart.php');
}

$items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $s = $db->prepare("
        SELECT p.*, u.name seller_name
        FROM products p
        JOIN users u ON u.id = p.seller_id
        WHERE p.id IN ($in)
        AND p.status = 'active'
    ");

    $s->bind_param($types, ...$ids);
    $s->execute();

    $rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as $p) {
        $qty = min(
            (int)($_SESSION['cart'][$p['id']] ?? 0),
            (int)$p['stock']
        );

        if ($qty < 1) {
            unset($_SESSION['cart'][$p['id']]);
            continue;
        }

        $p['qty'] = $qty;
        $p['line'] = $qty * (float)$p['price'];

        $total += $p['line'];
        $items[] = $p;
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* ==========================================
   ASSAM'S FLAVOURS - SHOPPING BAG
========================================== */

.af-cart {
    background: #f8f7f1;
    padding: 65px 0 85px;
    min-height: 75vh;
    color: #273a2c;
}

.af-cart .cart-container {
    max-width: 1180px;
    margin: auto;
}

.af-cart .cart-heading {
    margin-bottom: 35px;
}

.af-cart .cart-eyebrow {
    color: #718365;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.af-cart .cart-title {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: clamp(38px, 5vw, 58px);
    font-weight: 600;
    line-height: 1.1;
    color: #253c2c;
    margin: 0;
}

.af-cart .cart-subtitle {
    color: #7c8177;
    font-size: 15px;
    margin-top: 12px;
}

.af-cart .cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 355px;
    gap: 28px;
    align-items: start;
}

.af-cart .cart-items-card,
.af-cart .summary-card {
    background: #fff;
    border: 1px solid #e9e8df;
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(35, 56, 39, .035);
}

.af-cart .cart-items-card {
    padding: 25px;
}

.af-cart .cart-card-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eeeee7;
}

.af-cart .cart-card-heading h3 {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 27px;
    font-weight: 600;
    margin: 0;
}

.af-cart .item-count {
    background: #eef2e8;
    color: #536b46;
    border-radius: 50px;
    padding: 7px 13px;
    font-size: 12px;
    font-weight: 700;
}

.af-cart .cart-item {
    display: grid;
    grid-template-columns: 100px minmax(0, 1fr) 95px;
    gap: 20px;
    align-items: center;
    padding: 24px 0;
    border-bottom: 1px solid #eeeee7;
}

.af-cart .cart-item:last-child {
    border-bottom: none;
}

.af-cart .item-image {
    width: 100px;
    height: 110px;
    border-radius: 13px;
    background: #f4f4ec;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.af-cart .item-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 8px;
    transition: transform .35s ease;
}

.af-cart .cart-item:hover .item-image img {
    transform: scale(1.06);
}

.af-cart .item-category {
    color: #87917c;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1.8px;
    font-weight: 700;
    margin-bottom: 7px;
}

.af-cart .item-name {
    color: #293d2e;
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 24px;
    font-weight: 600;
    line-height: 1.15;
    margin: 0 0 7px;
}

.af-cart .item-weight {
    color: #888b82;
    font-size: 13px;
    margin-bottom: 12px;
}

.af-cart .item-price {
    font-size: 15px;
    font-weight: 700;
    color: #60764e;
}

.af-cart .item-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.af-cart .quantity-input {
    width: 76px;
    height: 40px;
    border: 1px solid #e3e4d9;
    border-radius: 10px;
    background: #fbfbf8;
    color: #344632;
    font-weight: 600;
    text-align: center;
    outline: none;
}

.af-cart .quantity-input:focus {
    border-color: #758963;
    box-shadow: 0 0 0 3px rgba(117, 137, 99, .12);
}

.af-cart .remove-btn {
    border: none;
    background: #fff1ed;
    color: #b35b48;
    border-radius: 9px;
    width: 38px;
    height: 38px;
    font-size: 18px;
    transition: .25s ease;
}

.af-cart .remove-btn:hover {
    background: #b35b48;
    color: #fff;
    transform: translateY(-2px);
}

.af-cart .item-subtotal {
    text-align: right;
    font-weight: 700;
    font-size: 16px;
    color: #2e4432;
    white-space: nowrap;
}

.af-cart .update-cart {
    margin-top: 20px;
    padding: 11px 22px;
    border: 1px solid #637950;
    background: #fff;
    color: #536a43;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 700;
    transition: .25s ease;
}

.af-cart .update-cart:hover {
    background: #637950;
    color: #fff;
}

.af-cart .summary-card {
    padding: 28px;
    position: sticky;
    top: 25px;
}

.af-cart .summary-title {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 30px;
    font-weight: 600;
    color: #2b402e;
    margin-bottom: 8px;
}

.af-cart .summary-subtitle {
    color: #888b81;
    font-size: 13px;
    margin-bottom: 24px;
}

.af-cart .summary-line {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 17px;
    color: #777d72;
    font-size: 14px;
}

.af-cart .summary-line strong {
    color: #304432;
}

.af-cart .summary-divider {
    border: none;
    border-top: 1px solid #e9e9e0;
    margin: 23px 0;
}

.af-cart .summary-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 16px;
    font-weight: 700;
    color: #293e2d;
    margin-bottom: 25px;
}

.af-cart .summary-total-price {
    font-size: 25px;
    color: #657c50;
}

.af-cart .checkout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    padding: 16px 20px;
    background: #536b43;
    color: #fff;
    border: 1px solid #536b43;
    border-radius: 50px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    transition: .3s ease;
}

.af-cart .checkout-btn:hover {
    background: #344b32;
    border-color: #344b32;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(52, 75, 50, .16);
}

.af-cart .secure-note {
    text-align: center;
    font-size: 11px;
    color: #8b9186;
    margin-top: 16px;
}

.af-cart .secure-note i {
    color: #71885c;
    margin-right: 5px;
}

.af-cart .continue-shopping {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #647a53;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    margin-top: 25px;
    transition: .2s;
}

.af-cart .continue-shopping:hover {
    color: #293f2e;
    gap: 13px;
}

.af-cart .empty-cart {
    background: #fff;
    border: 1px solid #e9e8df;
    border-radius: 22px;
    text-align: center;
    padding: 75px 25px;
    box-shadow: 0 8px 30px rgba(35, 56, 39, .035);
}

.af-cart .empty-icon {
    width: 100px;
    height: 100px;
    margin: 0 auto 25px;
    border-radius: 50%;
    background: #edf1e7;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #657c50;
    font-size: 38px;
}

.af-cart .empty-cart h2 {
    font-family: "Cormorant Garamond", Georgia, serif;
    font-size: 38px;
    color: #2c4230;
    font-weight: 600;
}

.af-cart .empty-cart p {
    color: #888b81;
    font-size: 14px;
    margin-bottom: 25px;
}

.af-cart .empty-shop-btn {
    display: inline-block;
    background: #536b43;
    color: #fff;
    padding: 14px 30px;
    border-radius: 50px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
}

.af-cart .empty-shop-btn:hover {
    background: #344b32;
    transform: translateY(-2px);
}

/* Responsive */

@media(max-width: 991px) {
    .af-cart .cart-layout {
        grid-template-columns: 1fr;
    }

    .af-cart .summary-card {
        position: static;
    }
}

@media(max-width: 600px) {
    .af-cart {
        padding: 40px 0 60px;
    }

    .af-cart .cart-items-card {
        padding: 16px;
    }

    .af-cart .cart-item {
        grid-template-columns: 78px minmax(0, 1fr);
        gap: 14px;
        padding: 20px 0;
    }

    .af-cart .item-image {
        width: 78px;
        height: 90px;
    }

    .af-cart .item-name {
        font-size: 21px;
    }

    .af-cart .item-price {
        font-size: 14px;
    }

    .af-cart .item-subtotal {
        grid-column: 2;
        text-align: left;
        font-size: 15px;
    }

    .af-cart .item-actions {
        margin-top: 10px;
    }

    .af-cart .summary-card {
        padding: 22px;
    }

    .af-cart .cart-card-heading h3 {
        font-size: 24px;
    }
}
</style>

<section class="af-cart">
    <div class="container cart-container">

        <div class="cart-heading">
            <div class="cart-eyebrow">A little taste of Assam</div>
            <h1 class="cart-title">Your Shopping Bag</h1>
            <p class="cart-subtitle">
                Your favourite flavours, gathered in one place.
            </p>
        </div>

        <?php if (!$items): ?>

            <div class="empty-cart">
                <div class="empty-icon">
                    <i class="fa-solid fa-basket-shopping"></i>
                </div>

                <h2>Your bag is waiting for something delicious</h2>

                <p>
                    Discover authentic Assam tea and handcrafted pickles
                    made to bring a little joy to your table.
                </p>

                <a class="empty-shop-btn" href="<?= url('shop.php') ?>">
                    <i class="fa-solid fa-leaf me-2"></i>
                    Explore Our Shop
                </a>
            </div>

        <?php else: ?>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

                <div class="cart-layout">

                    <!-- CART ITEMS -->
                    <div class="cart-items-card">

                        <div class="cart-card-heading">
                            <h3>Selected Goodness</h3>

                            <span class="item-count">
                                <?= count($items) ?>
                                <?= count($items) === 1 ? 'item' : 'items' ?>
                            </span>
                        </div>

                        <?php foreach ($items as $p): ?>

                            <div class="cart-item">

                                <div class="item-image">
                                    <?php if (!empty($p['image'])): ?>
                                        <img
                                            src="<?= e(url($p['image'])) ?>"
                                            alt="<?= e($p['name']) ?>"
                                        >
                                    <?php else: ?>
                                        <i class="fa-solid fa-box text-secondary fs-2"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="item-details">

                                    <div class="item-category">
                                        <?= e($p['category'] ?? 'Assam Flavours') ?>
                                    </div>

                                    <h4 class="item-name">
                                        <?= e($p['name']) ?>
                                    </h4>

                                    <div class="item-weight">
                                        <?= e($p['weight'] ?? '') ?>
                                    </div>

                                    <div class="item-price">
                                        <?= money($p['price']) ?>
                                    </div>

                                    <div class="item-actions">

                                        <input
                                            class="quantity-input"
                                            type="number"
                                            min="0"
                                            max="<?= (int)$p['stock'] ?>"
                                            name="qty[<?= (int)$p['id'] ?>]"
                                            value="<?= (int)$p['qty'] ?>"
                                            aria-label="Quantity of <?= e($p['name']) ?>"
                                        >

                                        <button
                                            class="remove-btn"
                                            type="submit"
                                            name="remove"
                                            value="<?= (int)$p['id'] ?>"
                                            title="Remove product"
                                            aria-label="Remove <?= e($p['name']) ?>"
                                        >
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>

                                    </div>

                                </div>

                                <div class="item-subtotal">
                                    <?= money($p['line']) ?>
                                </div>

                            </div>

                        <?php endforeach; ?>

                        <button type="submit" class="update-cart">
                            <i class="fa-solid fa-rotate me-2"></i>
                            Update Shopping Bag
                        </button>

                    </div>

                    <!-- ORDER SUMMARY -->
                    <aside class="summary-card">

                        <h3 class="summary-title">Your Order</h3>

                        <p class="summary-subtitle">
                            Fresh flavours are just a step away.
                        </p>

                        <div class="summary-line">
                            <span>Items in your bag</span>
                            <strong><?= count($items) ?></strong>
                        </div>

                        <div class="summary-line">
                            <span>Subtotal</span>
                            <strong><?= money($total) ?></strong>
                        </div>

                        <div class="summary-line">
                            <span>Shipping</span>
                            <strong>At checkout</strong>
                        </div>

                        <hr class="summary-divider">

                        <div class="summary-total">
                            <span>Estimated Total</span>

                            <span class="summary-total-price">
                                <?= money($total) ?>
                            </span>
                        </div>

                        <a
                            href="<?= url('checkout.php') ?>"
                            class="checkout-btn"
                        >
                            Continue to Checkout
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>

                        <div class="secure-note">
                            <i class="fa-solid fa-shield-halved"></i>
                            Secure checkout · COD & online payment
                        </div>

                        <a href="<?= url('shop.php') ?>" class="continue-shopping">
                            <i class="fa-solid fa-arrow-left"></i>
                            Continue Shopping
                        </a>

                    </aside>

                </div>
            </form>

        <?php endif; ?>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
