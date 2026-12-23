<?php
require_once __DIR__ . '/../config/shipping.php';

function shipping_api_request(string $method, string $endpoint, ?array $payload = null): array
{
    static $token = null;
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is required for Shiprocket integration.');
    }

    if ($token === null) {
        if (SHIPROCKET_EMAIL === '' || SHIPROCKET_PASSWORD === '') {
            throw new RuntimeException('Shiprocket API credentials are not configured in config/shipping.php.');
        }
        $ch = curl_init('https://apiv2.shiprocket.in/v1/external/auth/login');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['email' => SHIPROCKET_EMAIL, 'password' => SHIPROCKET_PASSWORD]),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 30,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $auth = json_decode((string)$raw, true);
        if ($raw === false || $code < 200 || $code >= 300 || empty($auth['token'])) {
            throw new RuntimeException('Shiprocket authentication failed. ' . ($err ?: ($auth['message'] ?? 'Check API user credentials.')));
        }
        $token = $auth['token'];
    }

    $url = 'https://apiv2.shiprocket.in/v1/external/' . ltrim($endpoint, '/');
    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token],
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 45,
    ];
    if ($payload !== null) $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
    curl_setopt_array($ch, $options);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $data = json_decode((string)$raw, true);
    if ($raw === false || $code < 200 || $code >= 300 || !is_array($data)) {
        $message = is_array($data) ? ($data['message'] ?? $data['errors'] ?? '') : '';
        if (is_array($message)) $message = json_encode($message);
        throw new RuntimeException('Shiprocket API request failed (' . $code . '). ' . ($err ?: $message ?: 'Please check your Shiprocket account and shipment details.'));
    }
    return $data;
}

function shipping_add_history(mysqli $db, int $shipmentId, string $status, string $description, string $location = '', string $by = 'system'): void
{
    $allowed = ['admin', 'seller', 'courier', 'system'];
    if (!in_array($by, $allowed, true)) $by = 'system';
    $s = $db->prepare('INSERT INTO shipment_tracking_history(shipment_id,status,location,description,updated_by) VALUES(?,?,?,?,?)');
    $s->bind_param('issss', $shipmentId, $status, $location, $description, $by);
    $s->execute();
}

function shipping_sync_order_status(mysqli $db, int $orderId): void
{
    $s = $db->prepare("SELECT COUNT(*) total, SUM(status IN ('shipped','in_transit','out_for_delivery','delivered')) moving, SUM(status='delivered') delivered FROM shipments WHERE order_id=?");
    $s->bind_param('i', $orderId);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    if (!$r || (int)$r['total'] === 0) return;
    $newStatus = null;
    if ((int)$r['delivered'] === (int)$r['total']) $newStatus = 'delivered';
    elseif ((int)$r['moving'] === (int)$r['total']) $newStatus = 'shipped';
    elseif ((int)$r['moving'] > 0) $newStatus = 'processing';
    if ($newStatus !== null) {
        $u = $db->prepare("UPDATE orders SET status=? WHERE id=? AND status NOT IN ('cancelled','awaiting_payment')");
        $u->bind_param('si', $newStatus, $orderId);
        $u->execute();
    }
}

function shipping_notify_customer(mysqli $db, int $orderId, string $status, string $description): void
{
    if ((string)SHIPPING_EMAIL_NOTIFICATIONS !== '1') return;
    $s = $db->prepare('SELECT u.email,o.shipping_name FROM orders o JOIN users u ON u.id=o.customer_id WHERE o.id=? LIMIT 1');
    $s->bind_param('i', $orderId);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row || !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) return;
    $subject = 'Brew & Brine order #' . $orderId . ' shipping update';
    $body = "Hello {$row['shipping_name']},\n\nYour order #{$orderId} has a shipping update.\nStatus: {$status}\nDetails: {$description}\n\nThank you for shopping with Brew & Brine.";
    $host = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    @mail($row['email'], $subject, $body, "From: Brew & Brine <no-reply@{$host}>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
}

function shipping_status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}
