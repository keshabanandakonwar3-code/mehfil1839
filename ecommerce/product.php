
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);

$s = $db->prepare("
    SELECT p.*, u.name seller_name
    FROM products p
    JOIN users u ON u.id = p.seller_id
    WHERE p.id = ?
    AND p.status = 'active'
");

$s->bind_param('i', $id);
$s->execute();

$p = $s->get_result()->fetch_assoc();

if (!$p) {
    http_response_code(404);
    exit('Product not found.');
}

$page_title = $p['name'] . " | Assam's flavours";

/* =========================================
   ADD TO CART - EXISTING LOGIC
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $qty = max(1, min(99, (int)($_POST['quantity'] ?? 1)));

    if ($qty > (int)$p['stock']) {
        flash('Requested quantity is not available.', 'danger');
        redirect('product.php?id=' . $id);
    }

    $_SESSION['cart'][$id] = min(
        (int)$p['stock'],
        ($_SESSION['cart'][$id] ?? 0) + $qty
    );

    flash('Added to your cart.');
    redirect('cart.php');
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* =========================================
   ASSAM'S FLAVOURS - PRODUCT PAGE
========================================= */

.bb-product {
    background: #faf9f5;
    color: #303c29;
    font-family: 'Jost', sans-serif;
    padding-bottom: 85px;
}

/* Breadcrumb */

.bb-product-breadcrumb {
    padding: 22px 0;
    font-size: 12px;
    color: #929586;
}

.bb-product-breadcrumb a {
    color: #71844e;
    text-decoration: none;
}

.bb-product-breadcrumb a:hover {
    color: #303c29;
}

/* Main layout */

.bb-product-main {
    max-width: 1250px;
    margin: auto;
    padding: 25px 20px 70px;
}

.bb-product-grid {
    display: grid;
    grid-template-columns: 1.05fr .95fr;
    gap: 75px;
    align-items: start;
}

/* Product image */

.bb-product-image-wrap {
    position: relative;
    background: #f0f1e9;
    padding: 25px;
    overflow: hidden;
}

.bb-product-image {
    width: 100%;
    height: 490px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #f7f7f1;
}

.bb-product-image img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: contain;
    object-position: center;
    transition: transform .6s ease;
}

.bb-product-image-wrap:hover .bb-product-image img {
    transform: scale(1.035);
}

.bb-product-image .placeholder-img {
    font-size: 100px;
    color: #829263;
}

.bb-product-image-label {
    position: absolute;
    top: 42px;
    left: 42px;
    background: #fff;
    padding: 9px 15px;
    color: #64764a;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

/* Product details */

.bb-product-info {
    padding-top: 15px;
}

.bb-product-eyebrow {
    color: #829263;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    margin-bottom: 20px;
}

.bb-product-title {
    font-family: 'Cormorant Garamond', serif;
    color: #303c29;
    font-size: clamp(38px, 5vw, 58px);
    font-weight: 500;
    line-height: 1.08;
    margin-bottom: 22px;
}

.bb-product-price {
    color: #71844e;
    font-size: 30px;
    font-weight: 600;
    margin-bottom: 8px;
}

.bb-product-weight {
    color: #929586;
    font-size: 13px;
    margin-bottom: 25px;
}

.bb-product-divider {
    height: 1px;
    background: #e6e8dd;
    margin: 27px 0;
}

.bb-product-description {
    color: #73776a;
    font-size: 15px;
    line-height: 2;
    font-weight: 300;
    white-space: normal;
    overflow-wrap: anywhere;
}

.bb-product-description p {
    margin-bottom: 0;
}

/* Seller */

.bb-product-seller {
    display: flex;
    align-items: center;
    gap: 14px;
    background: #f0f1e9;
    padding: 17px 20px;
    margin-top: 25px;
}

.bb-product-seller-icon {
    width: 43px;
    height: 43px;
    border-radius: 50%;
    background: #fff;
    color: #71844e;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
}

.bb-product-seller-label {
    font-size: 10px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #929586;
    margin-bottom: 3px;
}

.bb-product-seller-name {
    color: #303c29;
    font-size: 14px;
    font-weight: 600;
}

/* Stock */

.bb-product-stock {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 13px;
    margin-top: 23px;
    color: #64764a;
}

.bb-product-stock i {
    font-size: 10px;
}

/* Cart form */

.bb-product-cart {
    margin-top: 25px;
}

.bb-product-cart label {
    display: block;
    color: #526344;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.bb-product-quantity {
    width: 105px;
    height: 53px;
    border: 1px solid #dfe2d5;
    border-radius: 0;
    background: #fff;
    color: #303c29;
    text-align: center;
    outline: none;
    box-shadow: none;
}

.bb-product-quantity:focus {
    border-color: #829263;
}

.bb-product-add {
    height: 53px;
    flex: 1;
    border: 1px solid #6e824d;
    border-radius: 0;
    background: #6e824d;
    color: #fff;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    transition: all .3s ease;
}

.bb-product-add:hover {
    background: #303c29;
    border-color: #303c29;
    color: #fff;
}

/* Product reassurance */

.bb-product-note {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 27px;
    color: #858779;
    font-size: 12px;
}

.bb-product-note span {
    display: flex;
    align-items: center;
    gap: 7px;
}

.bb-product-note i {
    color: #829263;
}

/* Story strip */

.bb-product-story {
    max-width: 1250px;
    margin: 0 auto;
    padding: 35px 20px;
}

.bb-product-story-inner {
    background: #edf0e5;
    padding: 40px;
    text-align: center;
}

.bb-product-story h3 {
    font-family: 'Cormorant Garamond', serif;
    color: #303c29;
    font-size: 36px;
    font-weight: 500;
    margin-bottom: 12px;
}

.bb-product-story p {
    max-width: 620px;
    margin: auto;
    color: #73776a;
    font-size: 14px;
    line-height: 1.9;
}

/* Responsive */

@media (max-width: 991px) {
    .bb-product-grid {
        gap: 40px;
    }

    .bb-product-image {
        height: 400px;
    }
}

@media (max-width: 767px) {
    .bb-product-main {
        padding: 10px 16px 45px;
    }

    .bb-product-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .bb-product-image-wrap {
        padding: 13px;
    }

    .bb-product-image {
        height: 350px;
    }

    .bb-product-image-label {
        top: 25px;
        left: 25px;
    }

    .bb-product-info {
        padding-top: 0;
    }

    .bb-product-title {
        font-size: 43px;
    }

    .bb-product-price {
        font-size: 26px;
    }

    .bb-product-story-inner {
        padding: 30px 20px;
    }

    .bb-product-story h3 {
        font-size: 30px;
    }
}

@media (max-width: 400px) {
    .bb-product-image {
        height: 285px;
    }

    .bb-product-title {
        font-size: 37px;
    }

    .bb-product-cart .d-flex {
        gap: 9px !important;
    }

    .bb-product-quantity {
        width: 85px;
    }

    .bb-product-add {
        font-size: 10px;
        letter-spacing: 1px;
    }
}
</style>


<div class="bb-product">

    <!-- BREADCRUMB -->
    <div class="container">
        <div class="bb-product-breadcrumb">
            <a href="<?= url() ?>">Home</a>
            <span class="mx-2">/</span>
            <a href="<?= url('shop.php') ?>">Shop</a>
            <span class="mx-2">/</span>
            <span><?= e($p['name']) ?></span>
        </div>
    </div>


    <!-- PRODUCT DETAILS -->
    <section class="bb-product-main">

        <div class="bb-product-grid">

            <!-- PRODUCT IMAGE -->
            <div>

                <div class="bb-product-image-wrap">

                    <div class="bb-product-image">

                        <?php if (!empty($p['image'])): ?>

                            <img
                                src="<?= e(url($p['image'])) ?>"
                                alt="<?= e($p['name']) ?>"
                                onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                            >

                            <div class="placeholder-img"
                                 style="display:none;width:100%;height:100%;align-items:center;justify-content:center;">
                                <i class="fa-solid <?= $p['category'] === 'tea' ? 'fa-mug-hot' : 'fa-jar' ?>"></i>
                            </div>

                        <?php else: ?>

                            <i class="fa-solid <?= $p['category'] === 'tea' ? 'fa-mug-hot' : 'fa-jar' ?> placeholder-img"></i>

                        <?php endif; ?>

                    </div>

                    <div class="bb-product-image-label">
                        <?= e($p['category']) ?>
                    </div>

                </div>

            </div>


            <!-- PRODUCT INFORMATION -->
            <div class="bb-product-info">

                <div class="bb-product-eyebrow">
                    Authentic Assam Collection
                </div>

                <h1 class="bb-product-title">
                    <?= e($p['name']) ?>
                </h1>

                <div class="bb-product-price">
                    <?= money($p['price']) ?>
                </div>

                <div class="bb-product-weight">
                    Product quantity / <?= e($p['weight']) ?>
                </div>

                <div class="bb-product-divider"></div>

                <div class="bb-product-description">
                    <?= nl2br(e($p['description'])) ?>
                </div>


                <!-- SELLER -->
                <div class="bb-product-seller">

                    <div class="bb-product-seller-icon">
                        <i class="fa-solid fa-store"></i>
                    </div>

                    <div>
                        <div class="bb-product-seller-label">
                            Carefully brought to you by
                        </div>

                        <div class="bb-product-seller-name">
                            <?= e($p['seller_name']) ?>
                        </div>
                    </div>

                </div>


                <!-- STOCK -->
                <div class="bb-product-stock">

                    <i class="fa-solid fa-circle"></i>

                    <?php if ((int)$p['stock'] > 0): ?>
                        <?= (int)$p['stock'] ?> items available
                    <?php else: ?>
                        Currently unavailable
                    <?php endif; ?>

                </div>


                <!-- ADD TO CART -->
                <?php if ((int)$p['stock'] > 0): ?>

                    <form method="post" class="bb-product-cart">

                        <input type="hidden"
                               name="csrf"
                               value="<?= csrf_token() ?>">

                        <label for="productQuantity">
                            Select quantity
                        </label>

                        <div class="d-flex gap-3">

                            <input
                                id="productQuantity"
                                class="bb-product-quantity"
                                type="number"
                                name="quantity"
                                value="1"
                                min="1"
                                max="<?= (int)$p['stock'] ?>"
                                required
                            >

                            <button type="submit" class="bb-product-add">

                                <i class="fa-solid fa-bag-shopping me-2"></i>
                                Add to cart

                            </button>

                        </div>

                    </form>

                <?php endif; ?>


                <!-- REASSURANCE -->
                <div class="bb-product-note">

                    <span>
                        <i class="fa-solid fa-leaf"></i>
                        Assam flavours
                    </span>

                    <span>
                        <i class="fa-solid fa-store"></i>
                        Independent sellers
                    </span>

                    <span>
                        <i class="fa-solid fa-heart"></i>
                        Made with care
                    </span>

                </div>

            </div>

        </div>

    </section>


    <!-- BRAND STORY -->
    <section class="bb-product-story">

        <div class="bb-product-story-inner">

            <div class="bb-product-eyebrow">
                A little tradition, a lot of flavour
            </div>

            <h3>The taste of Assam, delivered with care.</h3>

            <p>
                Discover the distinctive flavours of Assam through
                authentic tea and handcrafted pickles from independent
                sellers. Every product brings a little piece of Assam
                closer to your home.
            </p>

        </div>

    </section>

</div>


<?php include __DIR__ . '/includes/footer.php'; ?>
