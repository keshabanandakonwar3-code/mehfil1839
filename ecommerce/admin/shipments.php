<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/shipping.php';
if (empty($_SESSION['admin_id'])) redirect('admin/login.php');
$page_title = 'Shipment Management';
$error = '';

function admin_create_shiprocket_order(mysqli $db, int $shipmentId): void {
    $sql = "SELECT sh.*,o.id order_number,o.status order_status,o.shipping_state,o.shipping_country,o.payment_method,o.shipping_name,o.phone,o.address,o.city,o.pincode,u.email customer_email FROM shipments sh JOIN orders o ON o.id=sh.order_id JOIN users u ON u.id=o.customer_id WHERE sh.id=? LIMIT 1";
    $s=$db->prepare($sql); $s->bind_param('i',$shipmentId); $s->execute(); $sh=$s->get_result()->fetch_assoc();
    if(!$sh) throw new RuntimeException('Shipment not found.');
    if(!in_array($sh['order_status'], ['placed','processing','shipped','delivered'], true)) throw new RuntimeException('The order must be confirmed before creating a courier shipment.');
    if((int)$sh['shiprocket_shipment_id']>0) throw new RuntimeException('A Shiprocket shipment has already been created for this seller shipment.');
    if(SHIPROCKET_PICKUP_LOCATION==='') throw new RuntimeException('Set your registered Shiprocket pickup location name in config/shipping.php.');
    $itemsStmt=$db->prepare('SELECT product_name,unit_price,quantity FROM order_items WHERE order_id=? AND seller_id=?');
    $itemsStmt->bind_param('ii',$sh['order_id'],$sh['seller_id']); $itemsStmt->execute(); $items=$itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if(!$items) throw new RuntimeException('No products were found for this seller shipment.');
    $shipItems=[]; $subtotal=0; $units=0;
    foreach($items as $it){$qty=(int)$it['quantity'];$shipItems[]=['name'=>$it['product_name'],'sku'=>'BB-'.$sh['order_id'].'-'.$sh['seller_id'].'-'.$units,'units'=>$qty,'selling_price'=>(float)$it['unit_price']];$subtotal+=(float)$it['unit_price']*$qty;$units+=$qty;}
    $uniqueOrder='BB-'.$sh['order_id'].'-'.$sh['seller_id'].'-'.$sh['id'];
    $payload=[
      'order_id'=>$uniqueOrder,'order_date'=>date('Y-m-d'),'pickup_location'=>SHIPROCKET_PICKUP_LOCATION,
      'billing_customer_name'=>$sh['shipping_name'],'billing_last_name'=>'','billing_address'=>$sh['address'],'billing_address_2'=>'','billing_city'=>$sh['city'],'billing_pincode'=>$sh['pincode'],'billing_state'=>$sh['shipping_state'] ?: 'Assam','billing_country'=>$sh['shipping_country'] ?: 'India','billing_email'=>$sh['customer_email'] ?: SHIP_FROM_EMAIL,'billing_phone'=>$sh['phone'],'shipping_is_billing'=>true,
      'order_items'=>$shipItems,'payment_method'=>$sh['payment_method']==='cod'?'COD':'Prepaid','shipping_charges'=>0,'giftwrap_charges'=>0,'transaction_charges'=>0,'total_discount'=>0,'sub_total'=>round($subtotal,2),
      'length'=>(float)$sh['package_length'],'breadth'=>(float)$sh['package_breadth'],'height'=>(float)$sh['package_height'],'weight'=>(float)$sh['package_weight']
    ];
    $res=shipping_api_request('POST','orders/create/adhoc',$payload);
    $srOrder=(int)($res['order_id']??0); $srShipment=(int)($res['shipment_id']??0);
    if(!$srShipment) throw new RuntimeException('Shiprocket did not return a shipment ID: '.json_encode($res));
    $u=$db->prepare("UPDATE shipments SET shiprocket_order_id=?,shiprocket_shipment_id=?,shipping_company_id=(SELECT id FROM shipping_companies WHERE api_provider='shiprocket' AND status='active' ORDER BY id LIMIT 1),courier_name='Shiprocket',status='ready_to_ship' WHERE id=?");
    $u->bind_param('iii',$srOrder,$srShipment,$shipmentId);$u->execute();
    shipping_add_history($db,$shipmentId,'ready_to_ship','Shipment order created in Shiprocket. Awaiting courier/AWB assignment.','Shiprocket','admin');
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check(); $action=$_POST['action']??''; $id=(int)($_POST['shipment_id']??0);
  try{
    $q=$db->prepare('SELECT id,order_id,status,shiprocket_shipment_id,tracking_number FROM shipments WHERE id=?');$q->bind_param('i',$id);$q->execute();$shipment=$q->get_result()->fetch_assoc();
    if(!$shipment) throw new RuntimeException('Shipment not found.');
    if($action==='manual_update'){
      $company=(int)($_POST['shipping_company_id']??0);$tracking=trim($_POST['tracking_number']??'');$courier=trim($_POST['courier_name']??'');$status=$_POST['status']??'pending';
      $allowed=['pending','ready_to_ship','shipped','in_transit','out_for_delivery','delivered','cancelled','returned'];
      if(!in_array($status,$allowed,true)) throw new RuntimeException('Invalid shipment status.');
      $companyValue=$company?:null;
      $shippingCost=max(0,(float)($_POST['shipping_cost']??0));
      $weight=(float)($_POST['package_weight']??0.5);$length=(float)($_POST['package_length']??20);$breadth=(float)($_POST['package_breadth']??15);$height=(float)($_POST['package_height']??10);
      if($weight<=0 || $length<=0.5 || $breadth<=0.5 || $height<=0.5) throw new RuntimeException('Enter valid parcel weight and dimensions.');
      $u=$db->prepare("UPDATE shipments SET shipping_company_id=?,courier_name=?,tracking_number=?,status=?,shipping_cost=?,package_weight=?,package_length=?,package_breadth=?,package_height=?,shipped_at=IF(? IN ('shipped','in_transit','out_for_delivery','delivered'),COALESCE(shipped_at,NOW()),shipped_at),delivered_at=IF(?='delivered',COALESCE(delivered_at,NOW()),delivered_at) WHERE id=?");
      $u->bind_param('isssdddddssi',$companyValue,$courier,$tracking,$status,$shippingCost,$weight,$length,$breadth,$height,$status,$status,$id);$u->execute();
      shipping_add_history($db,$id,$status,'Shipment status updated by store administrator.');
      shipping_sync_order_status($db,(int)$shipment['order_id']);shipping_notify_customer($db,(int)$shipment['order_id'],shipping_status_label($status),'Your shipment status is now '.shipping_status_label($status).'.');
      flash('Shipment updated successfully.');
    } elseif($action==='shiprocket_create'){
      admin_create_shiprocket_order($db,$id);flash('Shiprocket order created. Generate AWB next.');
    } elseif($action==='shiprocket_awb'){
      if(!(int)$shipment['shiprocket_shipment_id']) throw new RuntimeException('Create the Shiprocket order first.');
      $res=shipping_api_request('POST','courier/assign/awb',['shipment_id'=>(int)$shipment['shiprocket_shipment_id']]);
      $data=$res['response']['data']??$res['data']??$res; $awb=(string)($data['awb_code']??'');$courier=(string)($data['courier_name']??'Shiprocket');
      if($awb==='') throw new RuntimeException('AWB was not returned: '.json_encode($res));
      $u=$db->prepare("UPDATE shipments SET tracking_number=?,courier_name=?,status='ready_to_ship' WHERE id=?");$u->bind_param('ssi',$awb,$courier,$id);$u->execute();
      shipping_add_history($db,$id,'ready_to_ship','AWB assigned: '.$awb.' via '.$courier.'. Waiting for courier pickup.','Shiprocket','admin');
      flash('AWB assigned successfully. You can now request pickup.');
    } elseif($action==='shiprocket_pickup'){
      if(!(int)$shipment['shiprocket_shipment_id'] || empty($shipment['tracking_number'])) throw new RuntimeException('Generate the AWB before requesting pickup.');
      $res=shipping_api_request('POST','courier/generate/pickup',['shipment_id'=>[(int)$shipment['shiprocket_shipment_id']]]);
      $u=$db->prepare('UPDATE shipments SET pickup_requested_at=NOW() WHERE id=?');$u->bind_param('i',$id);$u->execute();
      shipping_add_history($db,$id,'ready_to_ship','Pickup request submitted to Shiprocket; waiting for courier pickup scan.','Shiprocket','admin');
      flash('Pickup request submitted to Shiprocket.');
    } elseif($action==='shiprocket_label'){
      if(!(int)$shipment['shiprocket_shipment_id'] || empty($shipment['tracking_number'])) throw new RuntimeException('Assign an AWB before generating the shipping label.');
      $res=shipping_api_request('POST','courier/generate/label',['shipment_id'=>[(int)$shipment['shiprocket_shipment_id']]]);
      $label=(string)($res['label_url']??$res['response']['label_url']??'');
      if($label==='' || !filter_var($label,FILTER_VALIDATE_URL)) throw new RuntimeException('Shiprocket did not return a valid label URL: '.json_encode($res));
      $u=$db->prepare('UPDATE shipments SET label_url=? WHERE id=?');$u->bind_param('si',$label,$id);$u->execute();
      shipping_add_history($db,$id,'ready_to_ship','Shipping label generated.','Shiprocket','admin');
      flash('Shipping label generated successfully.');
    } elseif($action==='shiprocket_track'){
      if(empty($shipment['tracking_number'])) throw new RuntimeException('No AWB/tracking number is available yet.');
      $res=shipping_api_request('GET','courier/track/awb/'.rawurlencode($shipment['tracking_number']));
      $track=$res['tracking_data']['shipment_track'][0]??$res['tracking_data']['track_url']??null;
      $current=is_array($track)?(string)($track['current_status']??$track['status']??''):(string)($res['tracking_data']['current_status']??'');
      $map=['PICKED UP'=>'shipped','PICKUP'=>'shipped','IN TRANSIT'=>'in_transit','REACHED AT DESTINATION HUB'=>'in_transit','OUT FOR DELIVERY'=>'out_for_delivery','DELIVERED'=>'delivered','CANCELLED'=>'cancelled','CANCELLED BEFORE DISPATCHED'=>'cancelled','RTO'=>'returned','RTO INITIATED'=>'returned','RTO IN INTRANSIT'=>'returned','RETURNED'=>'returned'];
      $normal=strtoupper(trim($current));$status=$map[$normal]??null;
      if($status && $status !== $shipment['status']){$u=$db->prepare('UPDATE shipments SET status=?,shipped_at=IF(? IN (\'shipped\',\'in_transit\',\'out_for_delivery\',\'delivered\'),COALESCE(shipped_at,NOW()),shipped_at),delivered_at=IF(?=\'delivered\',COALESCE(delivered_at,NOW()),delivered_at) WHERE id=?');$u->bind_param('sssi',$status,$status,$status,$id);$u->execute();shipping_add_history($db,$id,$status,'Tracking synced from Shiprocket. Current courier status: '.$current,'Shiprocket','courier');shipping_sync_order_status($db,(int)$shipment['order_id']);shipping_notify_customer($db,(int)$shipment['order_id'],shipping_status_label($status),'Courier tracking update: '.$current);}
      flash($current!==''?'Tracking synced: '.$current:'Shiprocket tracking response received.');
    }
    redirect('admin/shipments.php');
  }catch(Throwable $e){$error=$e->getMessage();}
}

$companies=$db->query("SELECT id,name,api_provider FROM shipping_companies WHERE status='active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$filter=$_GET['status']??'';$allowedFilters=['pending','ready_to_ship','shipped','in_transit','out_for_delivery','delivered','cancelled','returned'];
$sql="SELECT sh.*,o.payment_method,o.status order_status,o.shipping_name,o.city,o.pincode,u.name seller_name,sc.name company_name FROM shipments sh JOIN orders o ON o.id=sh.order_id JOIN users u ON u.id=sh.seller_id LEFT JOIN shipping_companies sc ON sc.id=sh.shipping_company_id";
if(in_array($filter,$allowedFilters,true)){$sql.=" WHERE sh.status='".$db->real_escape_string($filter)."'";}
$sql.=' ORDER BY sh.id DESC LIMIT 150';$shipments=$db->query($sql)->fetch_all(MYSQLI_ASSOC);
include __DIR__ . '/../includes/header.php';
?>
<style>
.ship-admin{background:#f6f9f7;min-height:80vh;padding:38px 0 60px;color:#23443b}.ship-admin h1{font-weight:800;font-size:30px}.ship-admin .sub{color:#82928b;font-size:13px}.ship-panel{background:#fff;border:1px solid #e7efeb;border-radius:18px;padding:22px;box-shadow:0 8px 25px #173d3d08}.ship-row{border-bottom:1px solid #edf2ef;padding:19px 0}.ship-row:last-child{border:0}.ship-title{font-weight:800;color:#23443b}.ship-muted{font-size:12px;color:#87958e}.ship-tag{display:inline-block;padding:6px 10px;border-radius:30px;background:#eaf5ef;color:#147253;font-size:11px;font-weight:800}.ship-tag.pending{background:#fff4df;color:#9a7024}.ship-tag.cancelled,.ship-tag.returned{background:#fff0ee;color:#b94c43}.ship-form{display:grid;grid-template-columns:repeat(5,minmax(120px,1fr));gap:8px;margin-top:13px}.ship-form input,.ship-form select{min-width:0;border:1px solid #e1e9e5;border-radius:8px;padding:9px;font-size:12px}.ship-btn{border:0;border-radius:9px;padding:9px 12px;background:#075e58;color:white;font-size:11px;font-weight:800}.ship-btn.alt{background:#e8f3ed;color:#17634d}.ship-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}.ship-actions form{display:inline-flex}.ship-filter{padding:9px 12px;border:1px solid #dfe8e3;border-radius:9px}@media(max-width:850px){.ship-form{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:520px){.ship-admin h1{font-size:24px}.ship-panel{padding:15px}.ship-form{grid-template-columns:1fr}}
</style>
<section class="ship-admin"><div class="container">
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"><div><div class="small fw-bold text-uppercase" style="letter-spacing:2px;color:#078477">Dispatch centre</div><h1 class="mb-1">Shipment Management</h1><div class="sub">Assign couriers, create Shiprocket shipments and update delivery progress.</div></div><a class="btn btn-outline-success" href="<?= e(url('admin/shipping_companies.php')) ?>">Shipping Companies</a></div>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="ship-panel mb-4"><form method="get" class="d-flex gap-2 align-items-center flex-wrap"><label class="small fw-bold">Filter shipments</label><select class="ship-filter" name="status"><option value="">All statuses</option><?php foreach($allowedFilters as $st): ?><option value="<?= e($st) ?>" <?= $filter===$st?'selected':'' ?>><?= e(shipping_status_label($st)) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-success">Apply</button><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/shipments.php')) ?>">Reset</a></form></div>
<div class="ship-panel"><div class="fw-bold mb-2">Recent shipments <span class="ship-muted">(latest 150)</span></div>
<?php foreach($shipments as $sh): ?><div class="ship-row"><div class="d-flex justify-content-between align-items-start flex-wrap gap-2"><div><div class="ship-title">Order #<?= (int)$sh['order_id'] ?> · Shipment #<?= (int)$sh['id'] ?></div><div class="ship-muted mt-1">Seller: <?= e($sh['seller_name']) ?> · Customer: <?= e($sh['shipping_name']) ?> · <?= e($sh['city']) ?>, <?= e($sh['pincode']) ?></div><div class="ship-muted">Payment: <?= e(strtoupper($sh['payment_method'])) ?> · Courier: <?= e($sh['company_name'] ?: $sh['courier_name'] ?: 'Not assigned') ?></div><?php if($sh['tracking_number']): ?><div class="small mt-2"><b>Tracking/AWB:</b> <?= e($sh['tracking_number']) ?></div><?php endif; ?></div><span class="ship-tag <?= e($sh['status']) ?>"><?= e(shipping_status_label($sh['status'])) ?></span></div>
<form method="post" class="ship-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="manual_update"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><select name="shipping_company_id"><option value="0">Select courier</option><?php foreach($companies as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$sh['shipping_company_id']===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><input name="courier_name" placeholder="Courier name" value="<?= e($sh['courier_name']??'') ?>"><input name="tracking_number" placeholder="Tracking / AWB" value="<?= e($sh['tracking_number']??'') ?>"><input name="shipping_cost" type="number" min="0" step="0.01" placeholder="Courier cost ₹" value="<?= e($sh['shipping_cost']) ?>"><input name="package_weight" type="number" min="0.001" step="0.001" placeholder="Weight kg" value="<?= e($sh['package_weight']) ?>"><input name="package_length" type="number" min="0.6" step="0.1" placeholder="Length cm" value="<?= e($sh['package_length']) ?>"><input name="package_breadth" type="number" min="0.6" step="0.1" placeholder="Breadth cm" value="<?= e($sh['package_breadth']) ?>"><input name="package_height" type="number" min="0.6" step="0.1" placeholder="Height cm" value="<?= e($sh['package_height']) ?>"><select name="status"><?php foreach($allowedFilters as $st): ?><option value="<?= e($st) ?>" <?= $sh['status']===$st?'selected':'' ?>><?= e(shipping_status_label($st)) ?></option><?php endforeach; ?></select><button class="ship-btn">Save Manual Update</button></form>
<div class="ship-actions">
<?php if(!(int)$sh['shiprocket_shipment_id']): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="shiprocket_create"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><button class="ship-btn alt">Create Shiprocket Order</button></form><?php else: ?><span class="ship-muted align-self-center">Shiprocket shipment ID: <?= (int)$sh['shiprocket_shipment_id'] ?></span><?php endif; ?>
<?php if((int)$sh['shiprocket_shipment_id'] && !$sh['tracking_number']): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="shiprocket_awb"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><button class="ship-btn">Generate AWB</button></form><?php endif; ?>
<?php if((int)$sh['shiprocket_shipment_id'] && $sh['tracking_number'] && !$sh['pickup_requested_at']): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="shiprocket_pickup"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><button class="ship-btn">Request Pickup</button></form><?php endif; ?>
<?php if((int)$sh['shiprocket_shipment_id'] && $sh['tracking_number'] && !$sh['label_url']): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="shiprocket_label"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><button class="ship-btn alt">Generate Label</button></form><?php endif; ?>
<?php if((int)$sh['shiprocket_shipment_id'] && $sh['tracking_number']): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="shiprocket_track"><input type="hidden" name="shipment_id" value="<?= (int)$sh['id'] ?>"><button class="ship-btn alt">Sync Tracking</button></form><?php endif; ?>
<?php if($sh['label_url']): ?><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= e($sh['label_url']) ?>">Shipping Label</a><?php endif; ?></div></div><?php endforeach; ?>
<?php if(!$shipments): ?><div class="text-center py-5"><i class="fa-solid fa-box-open fa-2x mb-3" style="color:#91aa9d"></i><h5>No shipments found</h5><p class="ship-muted">Shipments are automatically created when customers place orders.</p></div><?php endif; ?></div>
</div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
