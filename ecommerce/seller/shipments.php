<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/shipping.php';
require_seller();
$page_title='Seller Dispatch';
$sellerId=(int)$_SESSION['user']['id'];
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();
    $id=(int)($_POST['shipment_id']??0);
    $q=$db->prepare("SELECT sh.id,sh.order_id,sh.status,o.status order_status FROM shipments sh JOIN orders o ON o.id=sh.order_id WHERE sh.id=? AND sh.seller_id=? LIMIT 1");
    $q->bind_param('ii',$id,$sellerId);$q->execute();$row=$q->get_result()->fetch_assoc();
    if(!$row){$error='Shipment not found.';}
    elseif($row['order_status']!=='placed' && $row['order_status']!=='processing'){$error='This order is not ready for seller dispatch yet.';}
    elseif(!in_array($row['status'],['pending','ready_to_ship'],true)){$error='This shipment has already been handed to the courier or is closed.';}
    else{
        $u=$db->prepare("UPDATE shipments SET status='ready_to_ship' WHERE id=? AND seller_id=?");$u->bind_param('ii',$id,$sellerId);$u->execute();
        shipping_add_history($db,$id,'ready_to_ship','Seller marked this seller parcel as packed and ready for courier pickup.','','seller');
        flash('Shipment marked ready for dispatch. The store admin can now assign a courier.');
        redirect('seller/shipments.php');
    }
}
$s=$db->prepare("SELECT sh.*,o.status order_status,o.created_at order_date,o.shipping_name,o.city,o.pincode FROM shipments sh JOIN orders o ON o.id=sh.order_id WHERE sh.seller_id=? ORDER BY sh.id DESC LIMIT 100");
$s->bind_param('i',$sellerId);$s->execute();$shipments=$s->get_result()->fetch_all(MYSQLI_ASSOC);
include __DIR__ . '/../includes/header.php';
?>
<style>
.seller-ship{background:#f7f9f7;min-height:75vh;padding:40px 0 60px;color:#29443a}.seller-ship h1{font-size:30px;font-weight:800}.seller-ship .muted{font-size:13px;color:#87958e}.seller-ship .parcel{background:#fff;border:1px solid #e8efeb;border-radius:17px;padding:22px;margin-top:15px}.seller-ship .status{display:inline-block;border-radius:30px;padding:7px 12px;background:#eaf5ef;color:#147253;font-size:11px;font-weight:800}.seller-ship .status.pending{background:#fff4df;color:#9a7024}.seller-ship .btn-ready{background:#075e58;color:#fff;border:0;border-radius:9px;padding:10px 15px;font-weight:700;font-size:12px}@media(max-width:600px){.seller-ship h1{font-size:24px}.seller-ship .parcel{padding:16px}}
</style>
<section class="seller-ship"><div class="container"><div class="d-flex justify-content-between align-items-center flex-wrap gap-3"><div><div class="small text-uppercase fw-bold" style="letter-spacing:2px;color:#078477">Seller fulfilment</div><h1 class="mb-1">Your Shipments</h1><div class="muted">Pack your products and mark each parcel ready for courier pickup.</div></div><a href="<?= e(url('seller/dashboard.php')) ?>" class="btn btn-outline-secondary">Back to Seller Studio</a></div>
<?php if($error): ?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif; ?>
<?php foreach($shipments as $sh): ?><div class="parcel"><div class="d-flex justify-content-between flex-wrap gap-2"><div><div class="fw-bold">Order #<?= (int)$sh['order_id'] ?> · Parcel #<?= (int)$sh['id'] ?></div><div class="muted mt-1">Customer: <?= e($sh['shipping_name']) ?> · <?= e($sh['city']) ?>, <?= e($sh['pincode']) ?></div><div class="muted">Order date: <?= e($sh['order_date']) ?> · Order status: <?= e(shipping_status_label($sh['order_status'])) ?></div></div><span class="status <?= e($sh['status']) ?>"><?= e(shipping_status_label($sh['status'])) ?></span></div>
<?php $it=$db->prepare('SELECT product_name,quantity,unit_price FROM order_items WHERE order_id=? AND seller_id=?');$it->bind_param('ii',$sh['order_id'],$sellerId);$it->execute();$items=$it->get_result()->fetch_all(MYSQLI_ASSOC); ?><div class="mt-3 small"><?php foreach($items as $item): ?><div class="d-flex justify-content-between border-top py-2"><span><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?></span><b><?= money((float)$item['unit_price']*(int)$item['quantity']) ?></b></div><?php endforeach; ?></div>
<?php if(in_array($sh['status'],['pending','ready_to_ship'],true) && in_array($sh['order_status'],['placed','processing'],true)): ?><form method="post" class="mt-3"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><button class="btn-ready" <?= $sh['status']==='ready_to_ship'?'disabled':'' ?>><?= $sh['status']==='ready_to_ship'?'Marked Ready':'Mark Parcel Ready for Dispatch' ?></button></form><?php elseif($sh['status']==='pending' && $sh['order_status']==='awaiting_payment'): ?><div class="muted mt-3">Dispatch will be enabled after payment confirmation.</div><?php endif; ?></div><?php endforeach; ?>
<?php if(!$shipments): ?><div class="parcel text-center py-5"><i class="fa-solid fa-box-open fa-2x mb-3" style="color:#90aa9c"></i><h5>No shipments assigned yet</h5><p class="muted">Your customer order parcels will appear here.</p></div><?php endif; ?></div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
