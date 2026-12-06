<?php
require_once __DIR__ . '/db.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$is_admin_route = (strpos($_SERVER['REQUEST_URI'] ?? '', 'admin/partners') !== false) || (isset($_GET['admin']) && $_GET['admin'] === '1');

if (!$is_admin_route && $method === 'GET') {
    $st = $pdo->query("SELECT value FROM site_settings WHERE key = 'show_partners'")->fetch();
    $show = ($st && $st['value'] === '1');
    $partners = $pdo->query("SELECT id, name, logo_data FROM partners ORDER BY id ASC")->fetchAll();
    json_response([
        'success' => true,
        'show_partners' => $show,
        'partners' => $partners
    ]);
}

$user = authenticate_request();
if (!$user) {
    json_response(['success' => false, 'error' => 'Non autorisé'], 401);
}

if ($method === 'GET') {
    $st = $pdo->query("SELECT value FROM site_settings WHERE key = 'show_partners'")->fetch();
    $show = ($st && $st['value'] === '1');
    $partners = $pdo->query("SELECT id, name, logo_data, created_at FROM partners ORDER BY id ASC")->fetchAll();
    json_response([
        'success' => true,
        'show_partners' => $show,
        'partners' => $partners
    ]);
}

if ($method === 'POST') {
    $data = get_json_input();
    $action = $data['action'] ?? 'add';

    if ($action === 'toggle') {
        $val = !empty($data['show_partners']) ? '1' : '0';
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES ('show_partners', ?)");
        $stmt->execute([$val]);
        json_response(['success' => true, 'show_partners' => ($val === '1')]);
    }

    if ($action === 'delete') {
        $id = (int)($data['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM partners WHERE id = ?");
        $stmt->execute([$id]);
        json_response(['success' => true]);
    }

    $name = trim($data['name'] ?? '');
    $logo_data = trim($data['logo_data'] ?? '');
    if (empty($name) || empty($logo_data)) {
        json_response(['success' => false, 'error' => 'Nom du partenaire et logo requis.'], 400);
    }

    $stmt = $pdo->prepare("INSERT INTO partners (name, logo_data) VALUES (?, ?)");
    $stmt->execute([$name, $logo_data]);
    $new_id = (int)$pdo->lastInsertId();

    json_response([
        'success' => true,
        'partner' => ['id' => $new_id, 'name' => $name, 'logo_data' => $logo_data]
    ]);
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM partners WHERE id = ?");
        $stmt->execute([$id]);
        json_response(['success' => true]);
    }
    json_response(['success' => false, 'error' => 'ID invalide'], 400);
}

json_response(['success' => false, 'error' => 'Méthode non autorisée'], 405);
