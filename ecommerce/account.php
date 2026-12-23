
<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$page_title = "My Account";

$userId = (int) $_SESSION['user']['id'];
$profileError = '';

/*
|--------------------------------------------------------------------------
| SAVE CUSTOMER DELIVERY DETAILS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_delivery_address'])) {

    csrf_check();

    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $state   = trim($_POST['state'] ?? '');
    $city    = trim($_POST['city'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');

    if (
        $phone === '' ||
        $address === '' ||
        $country === '' ||
        $state === '' ||
        $city === '' ||
        $pincode === '' ||
        strlen($pincode) > 12
    ) {
        $profileError = 'Please complete all delivery details and enter a valid postal code.';
    } else {

        $update = $db->prepare("
            UPDATE users
            SET phone = ?,
                address = ?,
                country = ?,
                state = ?,
                city = ?,
                pincode = ?
            WHERE id = ?
        ");

        $update->bind_param(
            'ssssssi',
            $phone,
            $address,
            $country,
            $state,
            $city,
            $pincode,
            $userId
        );

        if ($update->execute()) {
            flash('Your delivery address has been saved.');
            redirect('account.php');
        } else {
            $profileError = 'Could not save your delivery details. Please try again.';
        }

        $update->close();
    }
}

/*
|--------------------------------------------------------------------------
| FETCH CUSTOMER PROFILE
|--------------------------------------------------------------------------
*/

$profileStmt = $db->prepare("
    SELECT name, email, phone, address, country, state, city, pincode
    FROM users
    WHERE id = ?
    LIMIT 1
");

$profileStmt->bind_param('i', $userId);
$profileStmt->execute();

$customer = $profileStmt->get_result()->fetch_assoc() ?: [];

$profileStmt->close();

/*
|--------------------------------------------------------------------------
| FETCH RECENT ORDERS
|--------------------------------------------------------------------------
*/

$orderStmt = $db->prepare("
    SELECT id, status, total, payment_method, created_at
    FROM orders
    WHERE customer_id = ?
    ORDER BY id DESC
    LIMIT 10
");

$orderStmt->bind_param('i', $userId);
$orderStmt->execute();

$orders = $orderStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$orderStmt->close();

$totalOrders = count($orders);
$totalSpent = 0;

foreach ($orders as $order) {
    $totalSpent += (float) $order['total'];
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* =========================================
   ASSAM'S FLAVOURS - CUSTOMER ACCOUNT
========================================= */

.af-account {
    --af-green: #315b43;
    --af-dark: #203d2e;
    --af-muted: #77796f;
    --af-cream: #f7f7f0;

    background: var(--af-cream);
    min-height: 75vh;
    padding: 55px 18px 85px;
    position: relative;
    overflow: hidden;
}

.af-account-container {
    max-width: 1180px;
    margin: auto;
}

/* HERO */

.af-account-hero {
    background:
        linear-gradient(100deg, rgba(25,52,36,.96), rgba(49,91,67,.88)),
        url('<?= e(url('assets/images/login-tea-garden.jpg')) ?>')
        center / cover no-repeat;

    color: #fff;
    border-radius: 7px;
    padding: 42px 45px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    animation: afAccountAppear .65s ease both;
}

.af-account-hero-content {
    position: relative;
    z-index: 2;
}

.af-account-eyebrow {
    color: #d9e6c9;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 12px;
}

.af-account-hero h1 {
    color: #fff;
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: clamp(35px, 4vw, 48px);
    font-weight: 600;
    margin: 0 0 8px;
}

.af-account-hero p {
    color: rgba(255,255,255,.8);
    font-size: 13px;
    margin: 0;
}

.af-account-logo-wrap {
    width: 125px;
    height: 125px;
    flex: 0 0 125px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: afAccountFloat 3.5s ease-in-out infinite;
}

.af-account-logo {
    width: 110px;
    height: 110px;
    object-fit: contain;
    filter: drop-shadow(0 8px 12px rgba(0,0,0,.2));
    animation: afAccountRotate 12s linear infinite;
}

.af-account-logo-wrap:hover .af-account-logo {
    animation-duration: 3s;
}

@keyframes afAccountRotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

@keyframes afAccountFloat {
    0%,100% { transform: translateY(0); }
    50% { transform: translateY(-8px); }
}

@keyframes afAccountAppear {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: translateY(0); }
}

/* STATISTICS */

.af-account-stats {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.af-stat-card {
    background: #fff;
    padding: 23px 25px;
    border-radius: 5px;
    border: 1px solid #edf0e9;
    display: flex;
    align-items: center;
    gap: 17px;
    transition: .3s ease;
}

.af-stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(40,55,40,.07);
}

.af-stat-icon {
    width: 49px;
    height: 49px;
    border-radius: 50%;
    background: #eff4eb;
    color: var(--af-green);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}

.af-stat-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--af-muted);
    margin-bottom: 5px;
}

.af-stat-value {
    font-family: 'Cormorant Garamond', Georgia, serif;
    color: var(--af-dark);
    font-size: 27px;
    font-weight: 600;
    line-height: 1;
}

/* PANELS */

.af-account-info,
.af-orders-panel {
    background: #fff;
    padding: 28px 30px;
    border: 1px solid #edf0e9;
    border-radius: 5px;
    margin-bottom: 28px;
}

.af-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 23px;
}

.af-section-heading h3 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    color: var(--af-dark);
    font-size: 28px;
    font-weight: 600;
    margin: 0;
}

.af-orders-subtitle {
    color: var(--af-muted);
    font-size: 12px;
    margin-top: 5px;
}

.af-account-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.af-info-item {
    padding: 15px 17px;
    background: #fafbf8;
    border: 1px solid #eff1eb;
    border-radius: 3px;
}

.af-info-label {
    color: #898e83;
    text-transform: uppercase;
    font-size: 10px;
    letter-spacing: 1px;
    margin-bottom: 7px;
}

.af-info-value {
    color: var(--af-dark);
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

/* DELIVERY FORM */

.af-delivery-divider {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--af-green);
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 25px;
    font-weight: 600;
    border-top: 1px solid #edf0e9;
    margin-top: 28px;
    padding-top: 25px;
    margin-bottom: 22px;
}

.af-delivery-divider i {
    font-size: 17px;
}

.af-delivery-form .form-label {
    color: #354a3a;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.af-delivery-form .form-control {
    min-height: 47px;
    border: 1px solid #e4e7df;
    border-radius: 3px;
    background: #fbfcf9;
    padding: 11px 14px;
    font-size: 13px;
    box-shadow: none;
    transition: .25s ease;
}

.af-delivery-form textarea.form-control {
    min-height: 95px;
    resize: vertical;
}

.af-delivery-form .form-control:focus {
    border-color: var(--af-green);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(49,91,67,.09);
}

.af-delivery-form select.form-control {
    cursor: pointer;
    appearance: auto;
}

.af-delivery-form select:disabled {
    background: #f0f1ed;
    color: #999;
    cursor: not-allowed;
}

.af-delivery-note {
    padding: 12px 14px;
    background: #f2f6ee;
    color: #667562;
    font-size: 11px;
    line-height: 1.7;
    border-left: 3px solid var(--af-green);
}

/* BUTTONS */

.af-account-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: var(--af-green);
    border: 1px solid var(--af-green);
    color: #fff;
    padding: 11px 19px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    text-decoration: none;
    text-transform: uppercase;
    border-radius: 3px;
    transition: .3s ease;
    cursor: pointer;
}

.af-account-btn:hover {
    background: var(--af-dark);
    color: #fff;
    transform: translateY(-2px);
}

.af-account-btn-outline {
    background: transparent;
    color: var(--af-green);
}

/* ORDERS TABLE */

.af-orders-table {
    margin-bottom: 0;
    vertical-align: middle;
    min-width: 650px;
}

.af-orders-table thead th {
    background: #f5f7f1;
    color: #697467;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    padding: 16px 15px;
    border-bottom: 1px solid #e9ede5;
    white-space: nowrap;
}

.af-orders-table tbody td {
    padding: 17px 15px;
    color: #596257;
    font-size: 12px;
    border-bottom: 1px solid #f0f1ed;
    white-space: nowrap;
}

.af-orders-table tbody tr:last-child td {
    border-bottom: 0;
}

.af-order-number {
    color: var(--af-green);
    font-weight: 700;
}

.af-order-status {
    display: inline-block;
    background: #edf4e9;
    color: #315b43;
    padding: 6px 11px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    text-transform: capitalize;
}

/* EMPTY STATE */

.af-empty-orders {
    text-align: center;
    padding: 55px 20px;
}

.af-empty-icon {
    width: 75px;
    height: 75px;
    margin: 0 auto 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f0f4eb;
    color: var(--af-green);
    font-size: 28px;
}

.af-empty-orders h4 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 27px;
    color: var(--af-dark);
}

.af-empty-orders p {
    font-size: 13px;
    color: var(--af-muted);
    margin-bottom: 20px;
}

/* RESPONSIVE */

@media(max-width:767px) {
    .af-account {
        padding: 30px 14px 55px;
    }

    .af-account-hero {
        padding: 30px 25px;
        min-height: 200px;
    }

    .af-account-logo-wrap {
        width: 85px;
        height: 85px;
        flex-basis: 85px;
    }

    .af-account-logo {
        width: 80px;
        height: 80px;
    }

    .af-account-stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .af-account-info,
    .af-orders-panel {
        padding: 22px 17px;
    }

    .af-account-info-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .af-section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .af-account-hero h1 {
        font-size: 34px;
    }
}

@media(max-width:450px) {
    .af-account-hero {
        padding: 27px 20px;
    }

    .af-account-logo-wrap,
    .af-account-logo {
        width: 65px;
        height: 65px;
    }

    .af-account-logo-wrap {
        flex-basis: 65px;
    }

    .af-account-hero h1 {
        font-size: 29px;
    }

    .af-account-hero p {
        font-size: 11px;
    }
}

@media(prefers-reduced-motion:reduce) {
    .af-account-hero,
    .af-account-logo,
    .af-account-logo-wrap {
        animation: none !important;
    }

    .af-stat-card,
    .af-account-btn {
        transition: none;
    }
}
</style>

<section class="af-account">
<div class="af-account-container">

    <!-- WELCOME BANNER -->
    <div class="af-account-hero">

        <div class="af-account-hero-content">
            <div class="af-account-eyebrow">Your Personal Space</div>

            <h1>
                Welcome, <?= e($customer['name'] ?? $_SESSION['user']['name'] ?? 'Customer') ?>!
            </h1>

            <p><?= e($customer['email'] ?? '') ?></p>
        </div>

        <div class="af-account-logo-wrap">
            <img
                src="https://static.vecteezy.com/system/resources/thumbnails/059/363/526/small_2x/green-ceramic-cup-and-plate-of-milk-tea-splash-with-tea-leaf-isolated-on-transparent-background-free-png.png"
                class="af-account-logo"
                alt="Assam's flavours"
            >
        </div>

    </div>

    <!-- ACCOUNT STATISTICS -->
    <div class="af-account-stats">

        <div class="af-stat-card">
            <div class="af-stat-icon">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <div>
                <div class="af-stat-label">Recent Orders</div>
                <div class="af-stat-value"><?= $totalOrders ?></div>
            </div>
        </div>

        <div class="af-stat-card">
            <div class="af-stat-icon">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div>
                <div class="af-stat-label">Recent Order Value</div>
                <div class="af-stat-value"><?= money($totalSpent) ?></div>
            </div>
        </div>

        <div class="af-stat-card">
            <div class="af-stat-icon">
                <i class="fa-solid fa-leaf"></i>
            </div>
            <div>
                <div class="af-stat-label">Account Type</div>
                <div class="af-stat-value" style="font-size:24px">Customer</div>
            </div>
        </div>

    </div>

    <!-- ACCOUNT INFORMATION -->
    <div class="af-account-info">

        <div class="af-section-heading">
            <div>
                <h3>Account Information</h3>
                <div class="af-orders-subtitle">
                    Manage your personal and delivery information.
                </div>
            </div>
        </div>

        <div class="af-account-info-grid">

            <div class="af-info-item">
                <div class="af-info-label">Full Name</div>
                <div class="af-info-value">
                    <?= e($customer['name'] ?? '') ?>
                </div>
            </div>

            <div class="af-info-item">
                <div class="af-info-label">Email Address</div>
                <div class="af-info-value">
                    <?= e($customer['email'] ?? '') ?>
                </div>
            </div>

        </div>

        <div class="af-delivery-divider">
            <i class="fa-solid fa-location-dot"></i>
            Delivery Address
        </div>

        <?php if ($profileError): ?>
            <div class="alert alert-danger rounded-1 small">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <?= e($profileError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="af-delivery-form">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="mb-3">
                <label class="form-label">Contact Phone Number</label>

                <input
                    type="tel"
                    name="phone"
                    class="form-control"
                    placeholder="Enter your phone number"
                    value="<?= e($customer['phone'] ?? '') ?>"
                    autocomplete="tel"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">
                    House No., Street, Locality and Landmark
                </label>

                <textarea
                    name="address"
                    class="form-control"
                    rows="3"
                    placeholder="Enter your complete delivery address"
                    autocomplete="street-address"
                    required
                ><?= e($customer['address'] ?? '') ?></textarea>
            </div>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Country</label>

                    <select
                        name="country"
                        id="countrySelect"
                        class="form-control"
                        required
                        disabled
                    >
                        <option value="">Loading countries...</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">State / Province</label>

                    <select
                        name="state"
                        id="stateSelect"
                        class="form-control"
                        required
                        disabled
                    >
                        <option value="">Select country first</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">District / City</label>

                    <select
                        name="city"
                        id="districtSelect"
                        class="form-control"
                        required
                        disabled
                    >
                        <option value="">Select state first</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">PIN Code / Postal Code</label>

                    <input
                        type="text"
                        name="pincode"
                        class="form-control"
                        placeholder="Enter postal code"
                        value="<?= e($customer['pincode'] ?? '') ?>"
                        maxlength="12"
                        autocomplete="postal-code"
                        required
                    >
                </div>

            </div>

            <div class="af-delivery-note mt-3">
                <i class="fa-solid fa-circle-info me-2"></i>
                Your saved delivery address can be used automatically when placing an order.
            </div>

            <div
                id="locationApiMessage"
                class="small mt-3"
                aria-live="polite"
            ></div>

            <button
                type="submit"
                name="save_delivery_address"
                value="1"
                class="af-account-btn mt-4"
            >
                <i class="fa-solid fa-floppy-disk"></i>
                Save Delivery Details
            </button>

        </form>

    </div>

    <!-- RECENT ORDERS -->
    <div class="af-orders-panel">

        <div class="af-section-heading">

            <div>
                <h3>Recent Orders</h3>
                <div class="af-orders-subtitle">
                    A look at your latest purchases.
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('track_order.php')) ?>" class="af-account-btn">
                    <i class="fa-solid fa-truck-fast"></i>
                    Track Orders
                </a>
                <a href="<?= e(url('shop.php')) ?>" class="af-account-btn">
                    <i class="fa-solid fa-bag-shopping"></i>
                    Continue Shopping
                </a>
            </div>

        </div>

        <?php if ($orders): ?>

            <div class="table-responsive">

                <table class="table af-orders-table">

                    <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($orders as $o): ?>
                        <tr>

                            <td>
                                <span class="af-order-number">
                                    #<?= (int) $o['id'] ?>
                                </span>
                            </td>

                            <td><?= e($o['created_at']) ?></td>

                            <td>
                                <strong><?= money($o['total']) ?></strong>
                            </td>

                            <td><?= e($o['payment_method']) ?></td>

                            <td>
                                <span class="af-order-status">
                                    <?= e($o['status']) ?>
                                </span>
                            </td>

                        </tr>
                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="af-empty-orders">

                <div class="af-empty-icon">
                    <i class="fa-solid fa-basket-shopping"></i>
                </div>

                <h4>Your journey starts here!</h4>

                <p>
                    You haven't placed any orders yet.
                    Explore our collection of authentic Assam flavours.
                </p>

                <a href="<?= e(url('shop.php')) ?>" class="af-account-btn">
                    Explore Our Shop
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        <?php endif; ?>

    </div>

</div>
</section>

<!-- =========================================
     COUNTRY / STATE / DISTRICT API
========================================= -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const API = 'https://countriesnow.space/api/v0.1';

    const countrySelect = document.getElementById('countrySelect');
    const stateSelect = document.getElementById('stateSelect');
    const districtSelect = document.getElementById('districtSelect');
    const message = document.getElementById('locationApiMessage');

    const savedCountry = <?= json_encode($customer['country'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const savedState = <?= json_encode($customer['state'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const savedDistrict = <?= json_encode($customer['city'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    function setMessage(text, isError = false) {
        message.textContent = text;
        message.style.color = isError ? '#b42318' : '#667562';
    }

    function resetSelect(select, text) {
        select.innerHTML = '';

        const option = document.createElement('option');
        option.value = '';
        option.textContent = text;

        select.appendChild(option);
    }

    function addOptions(select, items, placeholder, selectedValue = '') {

        resetSelect(select, placeholder);

        let matched = false;

        items.forEach(function (item) {

            const name = typeof item === 'string'
                ? item
                : (item.name || item.country || '');

            if (!name) return;

            const option = document.createElement('option');

            option.value = name;
            option.textContent = name;

            if (
                selectedValue &&
                name.toLowerCase() === String(selectedValue).toLowerCase()
            ) {
                option.selected = true;
                matched = true;
            }

            select.appendChild(option);
        });

        return matched;
    }

    async function apiRequest(endpoint, body = null) {

        const options = {
            method: body ? 'POST' : 'GET',
            headers: {
                'Accept': 'application/json'
            }
        };

        if (body) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(API + endpoint, options);

        if (!response.ok) {
            throw new Error('Location service returned an error. Please try again.');
        }

        const result = await response.json();

        if (result.error) {
            throw new Error(result.msg || 'Unable to retrieve location information.');
        }

        return result.data;
    }

    // LOAD COUNTRIES
    async function loadCountries() {

        countrySelect.disabled = true;
        setMessage('Loading countries...');

        try {

            const data = await apiRequest('/countries/iso');

            const countries = Array.isArray(data) ? data : [];

            const matched = addOptions(
                countrySelect,
                countries,
                'Select country',
                savedCountry
            );

            countrySelect.disabled = false;

            if (matched) {
                await loadStates(savedState);
            } else if (savedCountry) {
                setMessage('Your saved country was not found. Please select it again.', true);
            } else {
                setMessage('Please select your country.');
            }

        } catch (error) {

            resetSelect(countrySelect, 'Could not load countries');
            setMessage(error.message, true);
        }
    }

    // LOAD STATES FOR SELECTED COUNTRY
    async function loadStates(selectedState = '') {

        const country = countrySelect.value;

        resetSelect(stateSelect, 'Loading states...');
        resetSelect(districtSelect, 'Select state first');

        stateSelect.disabled = true;
        districtSelect.disabled = true;

        if (!country) {
            resetSelect(stateSelect, 'Select country first');
            return;
        }

        try {

            const data = await apiRequest('/countries/states', {
                country: country
            });

            const states = Array.isArray(data.states)
                ? data.states
                : [];

            const matched = addOptions(
                stateSelect,
                states,
                'Select state',
                selectedState
            );

            stateSelect.disabled = false;

            if (matched) {
                await loadDistricts(savedDistrict);
            } else if (selectedState) {
                setMessage('Your saved state was not found. Please select it again.', true);
            }

        } catch (error) {

            resetSelect(stateSelect, 'Could not load states');
            setMessage(error.message, true);
        }
    }

    // LOAD CITIES / DISTRICTS FOR SELECTED STATE
    
async function loadDistricts(selectedDistrict = '') {

    const country = countrySelect.value;
    const state = stateSelect.value;

    resetSelect(districtSelect, 'Loading districts...');
    districtSelect.disabled = true;

    if (!country || !state) {
        resetSelect(districtSelect, 'Select state first');
        return;
    }

    try {

        const data = await apiRequest('/countries/state/cities', {
            country: country,
            state: state
        });

        const districts = Array.isArray(data)
            ? data
            : (Array.isArray(data.cities) ? data.cities : []);

        if (districts.length === 0) {
            resetSelect(districtSelect, 'No districts available');
            setMessage('No districts were returned for this state.', true);
            return;
        }

        addOptions(
            districtSelect,
            districts,
            'Select district / city',
            selectedDistrict
        );

        districtSelect.disabled = false;

        if (selectedDistrict && !districtSelect.value) {
            setMessage(
                'Your saved district is not in the API list. Please select another.',
                true
            );
        } else {
            setMessage('Districts loaded successfully.');
        }

    } catch (error) {

        resetSelect(districtSelect, 'Unable to load districts');
        setMessage(error.message, true);

        console.error('District API error:', error);
    }
}


    // COUNTRY CHANGED
    countrySelect.addEventListener('change', function () {
        loadStates();
    });

    // STATE CHANGED
    stateSelect.addEventListener('change', function () {
        loadDistricts();
    });

    // INITIAL LOAD
    loadCountries();

});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
