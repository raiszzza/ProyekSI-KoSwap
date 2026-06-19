<?php
// ============================================================
// api/rating.php — Simpan dan ambil rating penjual
// ============================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');

require_once '../db.php';

// Pastikan tabel ratings ada
$pdo->exec("
    CREATE TABLE IF NOT EXISTS ratings (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        penjual_id  INT NOT NULL,
        pemberi_id  INT NOT NULL,
        rating      TINYINT NOT NULL,
        komentar    TEXT,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (penjual_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (pemberi_id) REFERENCES users(id) ON DELETE CASCADE
    )
");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $penjualId = (int)($_GET['penjual_id'] ?? 0);
    if (!$penjualId) { echo json_encode(['success' => false, 'data' => []]); exit; }

    $stmt = $pdo->prepare("
        SELECT r.rating, r.komentar,
               u.nama, u.avatar,
               DATE_FORMAT(r.created_at, '%d %b %Y') AS tgl
        FROM ratings r
        JOIN users u ON r.pemberi_id = u.id
        WHERE r.penjual_id = ?
        ORDER BY r.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$penjualId]);
    $data = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body       = json_decode(file_get_contents('php://input'), true) ?? [];
    $penjualId  = (int)($body['penjual_id']  ?? 0);
    $pemberiId  = (int)($body['pemberi_id']  ?? 0);
    $rating     = (int)($body['rating']      ?? 0);
    $komentar   = trim($body['komentar']     ?? '');

    if (!$penjualId || !$pemberiId || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO ratings (penjual_id, pemberi_id, rating, komentar) VALUES (?, ?, ?, ?)");
    $stmt->execute([$penjualId, $pemberiId, $rating, $komentar]);

    echo json_encode(['success' => true, 'message' => 'Rating berhasil disimpan']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Method tidak didukung']);
