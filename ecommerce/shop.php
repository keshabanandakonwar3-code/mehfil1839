
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = "Shop | Assam's flavours";

$category = $_GET['category'] ?? '';
$q = trim($_GET['q'] ?? '');

/* =========================================
   PRODUCT SEARCH - EXISTING DATABASE LOGIC
========================================= */

$sql = "
    SELECT p.*, u.name seller_name
    FROM products p
    JOIN users u ON u.id = p.seller_id
    WHERE p.status = 'active'
    AND p.stock > 0
";

$params = [];
$types = '';

if (in_array($category, ['tea', 'pickle'], true)) {
    $sql .= " AND p.category = ?";
    $params[] = $category;
    $types .= 's';
}

if ($q !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $types .= 'ss';
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($sql);

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<style>
/* =========================================
   ASSAM'S FLAVOURS - SHOP PAGE
========================================= */

.bb-shop {
    background: #faf9f5;
    color: #303c29;
    font-family: 'Jost', sans-serif;
    padding-bottom: 90px;
}

.bb-shop-hero {
    position: relative;
    overflow: hidden;
    background: #edf0e5;
    padding: 95px 20px 85px;
    text-align: center;
}

.bb-shop-hero::before,
.bb-shop-hero::after {
    content: "";
    position: absolute;
    width: 280px;
    height: 280px;
    border: 1px solid rgba(110,130,77,.15);
    border-radius: 50%;
    pointer-events: none;
}

.bb-shop-hero::before {
    top: -150px;
    left: -90px;
}

.bb-shop-hero::after {
    bottom: -180px;
    right: -80px;
}

.bb-shop-eyebrow {
    color: #829263;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 18px;
}

.bb-shop-title {
    font-family: 'Cormorant Garamond', serif;
    color: #303c29;
    font-size: clamp(48px, 7vw, 78px);
    line-height: 1;
    font-weight: 500;
    margin: 0 0 20px;
}

.bb-shop-title em {
    color: #829263;
    font-weight: 400;
}

.bb-shop-description {
    max-width: 580px;
    margin: auto;
    color: #73776a;
    font-size: 16px;
    line-height: 1.9;
    font-weight: 300;
}

/* Category shortcuts */

.bb-shop-categories {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 35px;
}

.bb-shop-category {
    min-width: 145px;
    padding: 13px 25px;
    border: 1px solid #a5ae8e;
    color: #526344;
    text-decoration: none;
    font-size: 11px;
    letter-spacing: 1.5px;
    font-weight: 600;
    text-transform: uppercase;
    transition: all .3s ease;
}

.bb-shop-category:hover,
.bb-shop-category.active {
    background: #6e824d;
    border-color: #6e824d;
    color: white;
}

/* Main section */

.bb-shop-content {
    max-width: 1320px;
    margin: auto;
    padding: 75px 25px 0;
}

.bb-shop-section-heading {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 35px;
}

.bb-shop-section-heading h2 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 43px;
    font-weight: 500;
    color: #303c29;
    margin: 0;
}

.bb-shop-section-heading p {
    color: #858779;
    font-size: 13px;
    margin: 8px 0 0;
}

/* Search box */

.bb-shop-search {
    background: #fff;
    border: 1px solid #e8e9df;
    padding: 24px;
    margin-bottom: 45px;
    box-shadow: 0 12px 35px rgba(48,60,41,.035);
}

.bb-shop-search .form-control,
.bb-shop-search .form-select {
    min-height: 52px;
    border-radius: 0;
    border: 1px solid #e4e5dc;
    background-color: #fafaf7;
    color: #303c29;
    font-family: 'Jost', sans-serif;
    font-size: 14px;
    box-shadow: none;
}

.bb-shop-search .form-control:focus,
.bb-shop-search .form-select:focus {
    border-color: #829263;
    box-shadow: 0 0 0 3px rgba(130,146,99,.1);
}

.bb-shop-search .form-control::placeholder {
    color: #a0a294;
}

.bb-shop-search .btn-brand {
    min-height: 52px;
    border-radius: 0;
    background: #6e824d;
    border: 1px solid #6e824d;
    color: white;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    transition: all .3s ease;
}

.bb-shop-search .btn-brand:hover {
    background: #303c29;
    border-color: #303c29;
}

/* Results */

.bb-shop-results {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e8e9df;
}

.bb-shop-results span {
    font-size: 12px;
    color: #858779;
    letter-spacing: .5px;
}

.bb-shop-results strong {
    color: #526344;
    font-weight: 600;
}

/* Product grid */

.bb-shop .row.g-4 {
    --bs-gutter-x: 28px;
    --bs-gutter-y: 35px;
}

/* Product cards */

.bb-shop .product-card {
    height: 100%;
    background: #fff;
    border: 1px solid #efefe9;
    border-radius: 0;
    overflow: hidden;
    transition: transform .35s ease, box-shadow .35s ease;
}

.bb-shop .product-card:hover {
    transform: translateY(-7px);
    box-shadow: 0 18px 38px rgba(48,60,41,.09);
}


/* Product image container */
.bb-shop .product-img {
    width: 100%;
    height: 270px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 12px;
    background: #f7f7f1;
}

/* Actual product image */
.bb-shop .product-img img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
    transition: transform .4s ease;
}

/* Subtle hover effect */
.bb-shop .product-card:hover .product-img img {
    transform: scale(1.04);
}

/* Placeholder icon */
.bb-shop .product-img .placeholder-img {
    font-size: 65px;
    color: #829263;
}

/* Mobile */
@media (max-width: 767px) {
    .bb-shop .product-img {
        height: 210px;
    }
}

@media (max-width: 400px) {
    .bb-shop .product-img {
        height: 175px;
    }
}


.bb-shop .product-card:hover .product-img {
    transform: scale(1.045);
}

.bb-shop .product-card .card-body {
    padding: 20px;
}

.bb-shop .product-card .price {
    color: #71844e;
    font-size: 18px;
    font-weight: 600;
}

/* Empty results */

.bb-shop-empty {
    text-align: center;
    padding: 85px 20px;
    background: #fff;
    border: 1px solid #edeee6;
}

.bb-shop-empty i {
    font-size: 48px;
    color: #a3af8b;
    margin-bottom: 22px;
}

.bb-shop-empty h3 {
    font-family: 'Cormorant Garamond', serif;
    color: #303c29;
    font-size: 36px;
    font-weight: 500;
}

.bb-shop-empty p {
    color: #858779;
    font-size: 14px;
}

.bb-shop-reset {
    display: inline-flex;
    margin-top: 15px;
    padding: 13px 25px;
    background: #6e824d;
    color: white;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    transition: .3s ease;
}

.bb-shop-reset:hover {
    background: #303c29;
    color: white;
}

/* Responsive */

@media(max-width: 767px) {
    .bb-shop-hero {
        padding: 75px 18px 65px;
    }

    .bb-shop-content {
        padding: 50px 16px 0;
    }

    .bb-shop-section-heading {
        display: block;
    }

    .bb-shop-section-heading h2 {
        font-size: 36px;
    }

    .bb-shop-search {
        padding: 17px;
    }

    .bb-shop .product-img {
        height: 210px;
    }

    .bb-shop .row.g-4 {
        --bs-gutter-x: 13px;
        --bs-gutter-y: 22px;
    }
}

@media(max-width: 400px) {
    .bb-shop .product-img {
        height: 175px;
    }

    .bb-shop .product-card .card-body {
        padding: 13px;
    }

    .bb-shop-category {
        min-width: 125px;
        padding: 12px 16px;
    }
}
</style>

<div class="bb-shop">

    <!-- SHOP HERO -->
    <section class="bb-shop-hero">

        <div class="bb-shop-eyebrow">
            The Marketplace
        </div>

        <h1 class="bb-shop-title">
            A taste of <em>Assam</em>
        </h1>

        <p class="bb-shop-description">
            Explore authentic Assam tea and handcrafted pickles,
            thoughtfully brought together from independent sellers.
            Discover flavours that feel like home.
        </p>

        <div class="bb-shop-categories">

            <a href="<?= url('shop.php?category=tea') ?>"
               class="bb-shop-category <?= $category === 'tea' ? 'active' : '' ?>">
                <i class="fa-solid fa-mug-hot me-2"></i>
                Assam Tea
            </a>

            <a href="<?= url('shop.php?category=pickle') ?>"
               class="bb-shop-category <?= $category === 'pickle' ? 'active' : '' ?>">
                <i class="fa-solid fa-jar me-2"></i>
                Pickles
            </a>

            <a href="<?= url('shop.php') ?>"
               class="bb-shop-category <?= $category === '' ? 'active' : '' ?>">
                Explore All
            </a>

        </div>

    </section>


    <!-- SHOP CONTENT -->
    <section class="bb-shop-content">

        <div class="bb-shop-section-heading">

            <div>
                <div class="bb-shop-eyebrow">
                    Carefully selected for you
                </div>

                <h2>
                    <?= $category === 'tea'
                        ? 'Our Assam Tea Collection'
                        : ($category === 'pickle'
                            ? 'Our Pickle Collection'
                            : 'Discover Our Collection') ?>
                </h2>

                <p>
                    A little tradition, a lot of flavour.
                </p>
            </div>

        </div>


        <!-- SEARCH AND FILTER -->
        <form class="bb-shop-search" method="GET"
              action="<?= url('shop.php') ?>">

            <div class="row g-3 align-items-center">

                <div class="col-lg-6">

                    <input
                        type="search"
                        class="form-control"
                        name="q"
                        value="<?= e($q) ?>"
                        placeholder="What are you looking for?"
                        aria-label="Search products">

                </div>

                <div class="col-lg-3">

                    <select class="form-select"
                            name="category"
                            aria-label="Choose category">

                        <option value="">All Products</option>

                        <option value="tea"
                            <?= $category === 'tea' ? 'selected' : '' ?>>
                            Assam Tea
                        </option>

                        <option value="pickle"
                            <?= $category === 'pickle' ? 'selected' : '' ?>>
                            Pickles
                        </option>

                    </select>

                </div>

                <div class="col-lg-3">

                    <button type="submit"
                            class="btn btn-brand w-100">

                        <i class="fa-solid fa-magnifying-glass me-2"></i>
                        Find Products

                    </button>

                </div>

            </div>

        </form>


        <!-- PRODUCT RESULTS -->
        <div class="bb-shop-results">

            <span>
                Showing <strong><?= count($products) ?></strong>
                <?= count($products) === 1 ? 'product' : 'products' ?>
            </span>

            <?php if ($q !== '' || $category !== ''): ?>

                <a href="<?= url('shop.php') ?>"
                   class="text-decoration-none"
                   style="color:#829263;font-size:12px;">

                    Clear filters
                    <i class="fa-solid fa-xmark ms-1"></i>

                </a>

            <?php endif; ?>

        </div>


        <!-- PRODUCT GRID -->
        <div class="row g-4">

            <?php foreach ($products as $p): ?>

                <div class="col-6 col-lg-3">

                    <?php include __DIR__ . '/includes/product_card.php'; ?>

                </div>

            <?php endforeach; ?>


            <!-- EMPTY STATE -->
            <?php if (!$products): ?>

                <div class="col-12">

                    <div class="bb-shop-empty">

                        <i class="fa-solid fa-basket-shopping"></i>

                        <h3>No products found</h3>

                        <p>
                            We couldn't find anything matching your search.
                            Try another keyword or explore our collection.
                        </p>

                        <a href="<?= url('shop.php') ?>"
                           class="bb-shop-reset">

                            Explore All Products

                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </section>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
