<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (empty($_SESSION['admin_id'])) redirect('admin/login.php');
$page_title = 'Shipping Companies';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $tracking = trim($_POST['tracking_url'] ?? '');
            $provider = ($_POST['api_provider'] ?? 'manual') === 'shiprocket' ? 'shiprocket' : 'manual';
            if ($name === '') throw new RuntimeException('Enter a shipping company name.');
            if ($tracking !== '' && !filter_var($tracking, FILTER_VALIDATE_URL)) throw new RuntimeException('Enter a valid tracking URL.');
            $s = $db->prepare("INSERT INTO shipping_companies(name,tracking_url,api_provider,status) VALUES(?,?,?,'active')");
            $s->bind_param('sss', $name, $tracking, $provider);
            $s->execute();
            flash('Shipping company added.');
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $s = $db->prepare("UPDATE shipping_companies SET status=IF(status='active','inactive','active') WHERE id=?");
            $s->bind_param('i', $id); $s->execute();
            flash('Shipping company status updated.');
        }
        redirect('admin/shipping_companies.php');
    } catch (Throwable $e) { $error = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to save. Company name may already exist.'; }
}
$companies = $db->query('SELECT * FROM shipping_companies ORDER BY name')->fetch_all(MYSQLI_ASSOC);
include __DIR__ . '/../includes/header.php';
?>
<style>
.ship-admin{background:#f7f9f7;min-height:75vh;padding:42px 0 65px;color:#29433b}.ship-admin .hero{display:flex;justify-content:space-between;gap:15px;align-items:center;flex-wrap:wrap;margin-bottom:28px}.ship-admin h1{font-weight:800;font-size:30px;margin:0}.ship-admin .muted{color:#82918a;font-size:13px}.ship-card{background:#fff;border:1px solid #e8efeb;border-radius:18px;padding:24px;box-shadow:0 8px 25px #173d3d08}.ship-table{width:100%;border-collapse:collapse}.ship-table th,.ship-table td{padding:15px;border-bottom:1px solid #edf1ee;text-align:left;font-size:13px}.ship-table th{font-size:10px;letter-spacing:1px;text-transform:uppercase;color:#8b9992}.ship-pill{padding:6px 10px;border-radius:20px;background:#e8f6ef;color:#08765c;font-size:11px;font-weight:700}.ship-pill.off{background:#fff0ee;color:#b64b43}.ship-btn{border:0;border-radius:10px;padding:10px 15px;background:#075e58;color:#fff;font-weight:700;font-size:12px}.ship-btn:hover{background:#064743}.ship-input{width:100%;padding:12px;border:1px solid #dfe8e3;border-radius:10px;margin:6px 0 15px}.ship-label{font-size:12px;font-weight:700;color:#49645a}@media(max-width:600px){.ship-admin h1{font-size:24px}.ship-card{padding:17px}}
</style>
<section class="ship-admin"><div class="container">
<div class="hero"><div><div class="text-uppercase small fw-bold" style="letter-spacing:2px;color:#078477">Logistics settings</div><h1>Shipping Companies</h1><div class="muted mt-1">Manage the courier partners available for order dispatch.</div></div><a class="btn btn-outline-success" href="<?= e(url('admin/shipments.php')) ?>">Manage Shipments</a></div>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-4"><div class="ship-card"><h5 class="fw-bold mb-3">Add Shipping Company</h5><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><label class="ship-label">Company name</label><input class="ship-input" name="name" placeholder="e.g. Delhivery" required><label class="ship-label">Tracking URL (optional)</label><input class="ship-input" type="url" name="tracking_url" placeholder="https://.../{tracking}"><label class="ship-label">Integration type</label><select class="ship-input" name="api_provider"><option value="manual">Manual tracking</option><option value="shiprocket">Shiprocket API</option></select><button class="ship-btn w-100">Add Company</button></form><p class="muted mt-3 mb-0">Shiprocket API credentials are configured separately in <code>config/shipping.php</code>.</p></div></div>
<div class="col-lg-8"><div class="ship-card"><h5 class="fw-bold mb-3">Available Courier Partners</h5><div class="table-responsive"><table class="ship-table"><thead><tr><th>Company</th><th>Integration</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($companies as $c): ?><tr><td class="fw-bold"><?= e($c['name']) ?></td><td><?= e(ucfirst($c['api_provider'])) ?></td><td><span class="ship-pill <?= $c['status']==='active'?'':'off' ?>"><?= e($c['status']) ?></span></td><td><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $c['status']==='active'?'Deactivate':'Activate' ?></button></form></td></tr><?php endforeach; ?><?php if(!$companies): ?><tr><td colspan="4">No shipping companies added.</td></tr><?php endif; ?></tbody></table></div></div></div></div>
</div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
