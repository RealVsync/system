<?php
header('Content-Type: application/json; charset=utf-8');

$ADMIN_PASS = '000000'; // Mesma senha do painel admin
$DATA_FILE  = __DIR__ . '/dados.json';
$VIEWS_FILE = __DIR__ . '/views.json';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método não permitido']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requisição inválida']);
    exit;
}

$action = $payload['action'] ?? 'save';

// Contador de visualizações sem localStorage
if ($action === 'view') {
    $views = 0;
    if (file_exists($VIEWS_FILE)) {
        $vData = json_decode(file_get_contents($VIEWS_FILE), true);
        $views = isset($vData['views']) ? (int)$vData['views'] : 0;
    }
    $views++;
    file_put_contents($VIEWS_FILE, json_encode(['views' => $views]), LOCK_EX);
    echo json_encode(['ok' => true, 'views' => $views]);
    exit;
}

// Validação de senha no servidor antes de sobrescrever dados.json
if (($payload['password'] ?? '') !== $ADMIN_PASS) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Senha de administrador inválida']);
    exit;
}

$data = $payload['data'] ?? null;
if (!is_array($data) || !isset($data['profiles']) || !is_array($data['profiles'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Estrutura JSON inválida (falta profiles)']);
    exit;
}

$encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($encoded === false || file_put_contents($DATA_FILE, $encoded, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Falha ao gravar dados.json (verifique permissões de escrita)']);
    exit;
}

echo json_encode(['ok' => true]);