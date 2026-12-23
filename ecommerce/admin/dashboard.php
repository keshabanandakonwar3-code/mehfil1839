
<?php
require_once __DIR__.'/../includes/bootstrap.php';

if (empty($_SESSION['admin_id'])) {
    redirect('admin/login.php');
}

$page_title = 'Admin Dashboard';

/* =========================================
   PRODUCT APPROVAL
========================================= */

if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];

    $s = $db->prepare("UPDATE products SET status='active' WHERE id=? AND status='pending'");
    $s->bind_param('i', $id);
    $s->execute();

    flash('Product approved.');
    redirect('admin/dashboard.php');
}

if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];

    $s = $db->prepare("UPDATE products SET status='rejected' WHERE id=? AND status='pending'");
    $s->bind_param('i', $id);
    $s->execute();

    flash('Product rejected.');
    redirect('admin/dashboard.php');
}

/* =========================================
   DASHBOARD STATISTICS
========================================= */

$counts = [];

foreach (['users', 'products', 'orders'] as $t) {
    $counts[$t] = (int)$db->query(
        "SELECT COUNT(*) n FROM `$t`"
    )->fetch_assoc()['n'];
}

/* Pending products */

$pending = $db->query("
    SELECT p.*, u.name seller_name
    FROM products p
    JOIN users u ON u.id=p.seller_id
    WHERE p.status='pending'
    ORDER BY p.id DESC
")->fetch_all(MYSQLI_ASSOC);

/* Recent orders */

$orders = $db->query("
    SELECT id,total,status,payment_method,created_at
    FROM orders
    ORDER BY id DESC
    LIMIT 30
")->fetch_all(MYSQLI_ASSOC);

include __DIR__.'/../includes/header.php';
?>

<style>

/* =========================================
   MARKETPLACE ADMIN DASHBOARD
========================================= */

.admin-dashboard {
    background: #f5f8f7;
    min-height: 100vh;
    padding: 35px 0 60px;
    color: #173d3d;
}

/* Top Header */

.admin-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 35px;
}

.admin-welcome {
    display: flex;
    align-items: center;
    gap: 15px;
}

.admin-brand-icon {
    width: 58px;
    height: 58px;
    border-radius: 18px;
    background: linear-gradient(135deg, #006466, #053f42);
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 24px;
    box-shadow: 0 8px 20px rgba(0,100,102,.18);
}

.admin-eyebrow {
    font-size: 11px;
    color: #008577;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.admin-topbar h1 {
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -1px;
    margin: 0;
    color: #123b3b;
}

.admin-subtitle {
    font-size: 13px;
    color: #849391;
    margin-top: 5px;
}

/* Logout */

.admin-logout {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: white;
    color: #bd4242;
    border: 1px solid #f0dddd;
    padding: 12px 20px;
    border-radius: 13px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: .3s ease;
}

.admin-logout:hover {
    background: #fff0f0;
    color: #a52c2c;
    transform: translateY(-2px);
}

/* Dashboard Stats */

.admin-stats {
    margin-bottom: 35px;
}

.admin-stat-card {
    height: 100%;
    position: relative;
    overflow: hidden;
    background: white;
    border: 1px solid #eaf0ee;
    border-radius: 22px;
    padding: 27px;
    transition: .3s ease;
}

.admin-stat-card:hover {
    box-shadow: 0 12px 30px rgba(10,60,60,.07);
    transform: translateY(-3px);
}

.admin-stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.admin-stat-label {
    color: #82918f;
    font-size: 13px;
    font-weight: 600;
}

.admin-stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.admin-stat-icon.members {
    background: #e8f3ff;
    color: #367ac4;
}

.admin-stat-icon.products {
    background: #e2f7ef;
    color: #008577;
}

.admin-stat-icon.orders {
    background: #fff1df;
    color: #d68b30;
}

.admin-stat-number {
    font-size: 38px;
    font-weight: 800;
    color: #173d3d;
    letter-spacing: -1px;
    line-height: 1;
}

.admin-stat-bottom {
    margin-top: 13px;
    color: #a1adaa;
    font-size: 12px;
}

/* Section Heading */

.admin-section {
    margin-bottom: 35px;
}

.admin-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.admin-section-heading h2 {
    font-size: 21px;
    font-weight: 800;
    color: #173d3d;
    margin: 0;
}

.admin-section-heading p {
    color: #8b9997;
    font-size: 13px;
    margin: 7px 0 0;
}

.admin-count-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #e3f5ef;
    color: #087866;
    border-radius: 30px;
    padding: 8px 14px;
    font-size: 12px;
    font-weight: 800;
}

/* Main Panels */

.admin-panel {
    background: white;
    border: 1px solid #e8efec;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(10,60,60,.025);
}

.admin-panel-header {
    padding: 22px 25px;
    border-bottom: 1px solid #edf2f0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.admin-panel-header i {
    color: #008577;
    font-size: 18px;
}

.admin-panel-header h3 {
    font-size: 15px;
    font-weight: 800;
    margin: 0;
    color: #173d3d;
}

.admin-panel-body {
    padding: 0;
}

/* Tables */

.admin-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin: 0;
}

.admin-table thead th {
    background: #f9fbfa;
    color: #8a9996;
    text-transform: uppercase;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
    padding: 17px 22px;
    white-space: nowrap;
    border-bottom: 1px solid #edf2f0;
}

.admin-table tbody td {
    padding: 19px 22px;
    vertical-align: middle;
    border-bottom: 1px solid #f0f4f2;
    color: #526765;
    font-size: 13px;
}

.admin-table tbody tr:last-child td {
    border-bottom: none;
}

.admin-table tbody tr {
    transition: background .2s;
}

.admin-table tbody tr:hover {
    background: #fbfdfc;
}

.admin-product-name {
    font-weight: 800;
    color: #173d3d;
    font-size: 14px;
}

.admin-seller {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 150px;
}

.admin-seller-avatar {
    width: 35px;
    height: 35px;
    border-radius: 11px;
    background: #e5f4ef;
    color: #008577;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.admin-seller-name {
    color: #526765;
    font-weight: 600;
}

.admin-category {
    background: #f0f4f3;
    color: #657b77;
    padding: 7px 11px;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 700;
    display: inline-block;
}

.admin-price {
    font-weight: 800;
    color: #173d3d;
    white-space: nowrap;
}

/* Action Buttons */

.admin-actions {
    display: flex;
    gap: 8px;
    white-space: nowrap;
}

.admin-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 13px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
    transition: .25s;
}

.admin-approve {
    background: #e5f7ee;
    color: #07805d;
}

.admin-approve:hover {
    background: #087b5b;
    color: white;
    transform: translateY(-2px);
}

.admin-reject {
    background: #fff0ef;
    color: #cb4949;
}

.admin-reject:hover {
    background: #c94040;
    color: white;
    transform: translateY(-2px);
}

/* Order Status */

.admin-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 30px;
    padding: 7px 12px;
    font-size: 11px;
    font-weight: 800;
    text-transform: capitalize;
    white-space: nowrap;
}

.admin-status::before {
    content: '';
    width: 6px;
    height: 6px;
    background: currentColor;
    border-radius: 50%;
}

.admin-status.pending {
    background: #fff4dc;
    color: #bd8626;
}

.admin-status.completed {
    background: #e1f6eb;
    color: #13815b;
}

.admin-status.delivered {
    background: #e1f6eb;
    color: #13815b;
}

.admin-status.cancelled {
    background: #ffeded;
    color: #c34444;
}

.admin-status.processing {
    background: #e8f1ff;
    color: #4778be;
}

.admin-status.shipped {
    background: #e8f1ff;
    color: #4778be;
}

.admin-status.active {
    background: #e1f6eb;
    color: #13815b;
}

/* Empty State */

.admin-empty {
    padding: 55px 20px;
    text-align: center;
}

.admin-empty-icon {
    width: 65px;
    height: 65px;
    margin: 0 auto 18px;
    background: #e7f7f0;
    color: #008577;
    border-radius: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
}

.admin-empty h4 {
    font-size: 16px;
    font-weight: 800;
    color: #173d3d;
}

.admin-empty p {
    color: #96a3a0;
    font-size: 13px;
}

/* Responsive */

@media (max-width: 768px) {

    .admin-dashboard {
        padding: 25px 0 45px;
    }

    .admin-topbar h1 {
        font-size: 25px;
    }

    .admin-stat-card {
        padding: 22px;
        border-radius: 18px;
    }

    .admin-stat-number {
        font-size: 32px;
    }

    .admin-panel {
        border-radius: 17px;
    }

    .admin-panel-header {
        padding: 20px;
    }

    .admin-section-heading h2 {
        font-size: 19px;
    }

}

@media (max-width: 576px) {

    .admin-topbar {
        align-items: flex-start;
    }

    .admin-welcome {
        gap: 10px;
    }

    .admin-brand-icon {
        width: 45px;
        height: 45px;
        font-size: 19px;
        border-radius: 14px;
    }

    .admin-topbar h1 {
        font-size: 21px;
    }

    .admin-subtitle {
        font-size: 11px;
    }

    .admin-logout {
        padding: 10px 13px;
        font-size: 11px;
    }

    .admin-stat-top {
        margin-bottom: 18px;
    }

    .admin-stat-icon {
        width: 42px;
        height: 42px;
        font-size: 18px;
        border-radius: 13px;
    }

    .admin-stat-label {
        font-size: 12px;
    }

    .admin-stat-number {
        font-size: 29px;
    }

    .admin-table thead th,
    .admin-table tbody td {
        padding: 15px;
    }

}

</style>

<section class="admin-dashboard">

<div class="container">

    <!-- DASHBOARD HEADER -->

    <div class="admin-topbar">

        <div class="admin-welcome">

            <div class="admin-brand-icon">
                <i class="fas fa-layer-group"></i>
            </div>

            <div>

                <div class="admin-eyebrow">
                    Marketplace Control Centre
                </div>

                <h1>Admin Dashboard</h1>

                <div class="admin-subtitle">
                    Manage your marketplace, sellers and orders.
                </div>

            </div>

        </div>

        <a href="<?= e(url('admin/logout.php')) ?>" class="admin-logout">
            <i class="fas fa-right-from-bracket"></i>
            Logout
        </a>

    </div>


    <!-- SHIPPING SHORTCUTS -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-success" href="<?= e(url('admin/shipments.php')) ?>"><i class="fas fa-truck me-2"></i>Manage Shipments</a>
        <a class="btn btn-outline-success" href="<?= e(url('admin/shipping_companies.php')) ?>"><i class="fas fa-building me-2"></i>Shipping Companies</a>
    </div>

    <!-- STATISTICS -->

    <div class="row g-3 admin-stats">

        <!-- MEMBERS -->

        <div class="col-md-4 col-6">

            <div class="admin-stat-card">

                <div class="admin-stat-top">

                    <div class="admin-stat-label">
                        Total Members
                    </div>

                    <div class="admin-stat-icon members">
                        <i class="fas fa-users"></i>
                    </div>

                </div>

                <div class="admin-stat-number">
                    <?= number_format($counts['users']) ?>
                </div>

                <div class="admin-stat-bottom">
                    Registered marketplace users
                </div>

            </div>

        </div>


        <!-- PRODUCTS -->

        <div class="col-md-4 col-6">

            <div class="admin-stat-card">

                <div class="admin-stat-top">

                    <div class="admin-stat-label">
                        Total Products
                    </div>

                    <div class="admin-stat-icon products">
                        <i class="fas fa-box-open"></i>
                    </div>

                </div>

                <div class="admin-stat-number">
                    <?= number_format($counts['products']) ?>
                </div>

                <div class="admin-stat-bottom">
                    Marketplace product listings
                </div>

            </div>

        </div>


        <!-- ORDERS -->

        <div class="col-md-4 col-12">

            <div class="admin-stat-card">

                <div class="admin-stat-top">

                    <div class="admin-stat-label">
                        Total Orders
                    </div>

                    <div class="admin-stat-icon orders">
                        <i class="fas fa-shopping-bag"></i>
                    </div>

                </div>

                <div class="admin-stat-number">
                    <?= number_format($counts['orders']) ?>
                </div>

                <div class="admin-stat-bottom">
                    Customer purchase transactions
                </div>

            </div>

        </div>

    </div>


    <!-- PENDING PRODUCTS -->

    <div class="admin-section">

        <div class="admin-section-heading">

            <div>

                <h2>
                    <i class="fas fa-clipboard-check me-2"
                       style="color:#008577"></i>
                    Product Approval
                </h2>

                <p>
                    Review and approve seller listings before publishing.
                </p>

            </div>

            <div class="admin-count-badge">
                <?= count($pending) ?> Pending Approval
            </div>

        </div>


        <div class="admin-panel">

            <div class="admin-panel-header">

                <i class="fas fa-boxes-stacked"></i>

                <h3>Pending Marketplace Listings</h3>

            </div>

            <div class="admin-panel-body">

                <div class="table-responsive">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>Product</th>
                                <th>Seller</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($pending as $p): ?>

                            <tr>

                                <td>

                                    <div class="admin-product-name">
                                        <?= e($p['name']) ?>
                                    </div>

                                </td>

                                <td>

                                    <div class="admin-seller">

                                        <div class="admin-seller-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>

                                        <div class="admin-seller-name">
                                            <?= e($p['seller_name']) ?>
                                        </div>

                                    </div>

                                </td>

                                <td>

                                    <span class="admin-category">
                                        <?= e($p['category']) ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="admin-price">
                                        <?= money($p['price']) ?>
                                    </div>

                                </td>

                                <td>

                                    <div class="admin-actions">

                                        <a
                                            class="admin-action-btn admin-approve"
                                            href="?approve=<?= (int)$p['id'] ?>"
                                            data-confirm="Approve this product listing?"
                                        >

                                            <i class="fas fa-check"></i>
                                            Approve

                                        </a>

                                        <a
                                            class="admin-action-btn admin-reject"
                                            href="?reject=<?= (int)$p['id'] ?>"
                                            data-confirm="Reject this product listing?"
                                        >

                                            <i class="fas fa-times"></i>
                                            Reject

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$pending): ?>

                            <tr>

                                <td colspan="5">

                                    <div class="admin-empty">

                                        <div class="admin-empty-icon">
                                            <i class="fas fa-circle-check"></i>
                                        </div>

                                        <h4>All caught up!</h4>

                                        <p>
                                            There are no products waiting for approval.
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>


    <!-- RECENT ORDERS -->

    <div class="admin-section">

        <div class="admin-section-heading">

            <div>

                <h2>
                    <i class="fas fa-receipt me-2"
                       style="color:#d68b30"></i>
                    Recent Orders
                </h2>

                <p>
                    Monitor your latest customer purchases and order statuses.
                </p>

            </div>

            <div class="admin-count-badge">
                Latest 30 Orders
            </div>

        </div>


        <div class="admin-panel">

            <div class="admin-panel-header">

                <i class="fas fa-cart-shopping"></i>

                <h3>Marketplace Transactions</h3>

            </div>

            <div class="admin-panel-body">

                <div class="table-responsive">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>Order ID</th>
                                <th>Total Amount</th>
                                <th>Payment Method</th>
                                <th>Order Status</th>
                                <th>Order Date</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($orders as $o): ?>

                            <?php
                            $status = strtolower(trim($o['status']));
                            $statusClass = preg_replace(
                                '/[^a-z0-9_-]/',
                                '',
                                $status
                            );
                            ?>

                            <tr>

                                <td>

                                    <div class="admin-product-name">
                                        #<?= (int)$o['id'] ?>
                                    </div>

                                </td>

                                <td>

                                    <div class="admin-price">
                                        <?= money($o['total']) ?>
                                    </div>

                                </td>

                                <td>

                                    <span class="admin-category">
                                        <?= e($o['payment_method']) ?>
                                    </span>

                                </td>

                                <td>

                                    <span class="admin-status <?= e($statusClass) ?>">
                                        <?= e($o['status']) ?>
                                    </span>

                                </td>

                                <td>

                                    <div style="font-size:12px;color:#7c908c;white-space:nowrap">

                                        <i class="far fa-calendar me-1"></i>

                                        <?= e($o['created_at']) ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$orders): ?>

                            <tr>

                                <td colspan="5">

                                    <div class="admin-empty">

                                        <div class="admin-empty-icon">
                                            <i class="fas fa-bag-shopping"></i>
                                        </div>

                                        <h4>No orders yet</h4>

                                        <p>
                                            Customer orders will appear here.
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>


    <!-- DASHBOARD FOOTER -->

    <div class="text-center mt-5">

        <div style="font-size:12px;color:#9aa8a5">

            <i class="fas fa-shield-halved me-1"
               style="color:#008577"></i>

            Marketplace Administration Panel

            <span class="mx-2">•</span>

            &copy; <?= date('Y') ?>

        </div>

    </div>

</div>

</section>

<?php include __DIR__.'/../includes/footer.php'; ?>
