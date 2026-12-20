<?php
/* JSON posisi kurir untuk halaman lacak (dipanggil berkala oleh track.php) */
require '../config/database.php';
require '../config/helpers.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if (!isset($_SESSION['user'])) { http_response_code(401); echo json_encode(['ok' => false]); exit; }
$o = get_order($conn, (int)($_GET['id'] ?? 0));
if (!$o) { http_response_code(404); echo json_encode(['ok' => false]); exit; }

$out = ['ok' => true, 'status' => $o['status'], 'status_label' => status_label($o['status'], is_delivery($o)), 'courier' => null,
        'dest' => ($o['dest_lat'] !== null) ? ['lat' => (float)$o['dest_lat'], 'lng' => (float)$o['dest_lng']] : null];
if ($o['courier_name']) {
    $c = ['name' => $o['courier_name'], 'phone' => $o['courier_phone'], 'lat' => null, 'lng' => null, 'ago' => null, 'km' => null, 'eta' => null];
    if ($o['courier_lat'] !== null) {
        $c['lat'] = (float)$o['courier_lat']; $c['lng'] = (float)$o['courier_lng'];
        $c['ago'] = max(0, time() - strtotime($o['courier_updated_at']));
        $dLat = $o['dest_lat'] !== null ? (float)$o['dest_lat'] : null;
        if ($dLat !== null) {
            $km = haversine_km($c['lat'], $c['lng'], $dLat, (float)$o['dest_lng']);
            $c['km'] = round($km, 2); $c['eta'] = max(1, (int)round($km / 22 * 60)); // asumsi ±22 km/jam
        }
    }
    $out['courier'] = $c;
}
echo json_encode($out);
