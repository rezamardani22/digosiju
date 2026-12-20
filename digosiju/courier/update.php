<?php
/* Endpoint kurir (tanpa login, memakai token rahasia per pesanan).
   action: start | loc | done */
require '../config/database.php';
require '../config/helpers.php';
header('Content-Type: application/json');

$tok = (string)($_POST['t'] ?? '');
$s = $conn->prepare('SELECT * FROM orders WHERE courier_token=? AND courier_token IS NOT NULL AND courier_token<>\'\'');
$s->bind_param('s', $tok); $s->execute();
$o = $s->get_result()->fetch_assoc();
if (!$o) { http_response_code(403); echo json_encode(['ok' => false, 'msg' => 'Tautan kurir tidak valid.']); exit; }
if (in_array($o['status'], ['completed', 'cancelled'], true)) { echo json_encode(['ok' => false, 'msg' => 'Pesanan sudah ' . ($o['status'] === 'completed' ? 'selesai' : 'dibatalkan') . '.', 'closed' => true]); exit; }

$oid = (int)$o['id']; $action = $_POST['action'] ?? 'loc';

if ($action === 'start') {
    if ($o['status'] !== 'shipped') {
        $conn->query("UPDATE orders SET status='shipped' WHERE id=$oid");
        order_log($conn, $oid, 'shipped', 'Kurir ' . $o['courier_name'] . ' mulai mengantar pesanan');
    }
    echo json_encode(['ok' => true]); exit;
}
if ($action === 'done') {
    $conn->query("UPDATE orders SET status='completed' WHERE id=$oid");
    if (is_cod($o) && $o['payment_status'] !== 'paid') mark_paid($conn, $oid, 'Pembayaran tunai diterima kurir');
    order_log($conn, $oid, 'completed', 'Pesanan diterima pelanggan (dikonfirmasi kurir)');
    echo json_encode(['ok' => true, 'closed' => true]); exit;
}

$lat = $_POST['lat'] ?? ''; $lng = $_POST['lng'] ?? '';
if (!is_numeric($lat) || !is_numeric($lng) || abs($lat) > 90 || abs($lng) > 180) { http_response_code(422); echo json_encode(['ok' => false, 'msg' => 'Koordinat tidak valid.']); exit; }
$lat = (float)$lat; $lng = (float)$lng;
$u = $conn->prepare('UPDATE orders SET courier_lat=?, courier_lng=?, courier_updated_at=NOW() WHERE id=?');
$u->bind_param('ddi', $lat, $lng, $oid); $u->execute();
echo json_encode(['ok' => true]);
