<?php
include '../config.php';
$query = new Database();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$response = ['exists' => false];

$email = strtolower($query->validate($_POST['email'] ?? ''));
if ($email !== '' && $query->select('users', 'id', 'email = ?', [$email], 's')) {
    $response['exists'] = true;
}

$username = strtolower($query->validate($_POST['username'] ?? ''));
if ($username !== '' && $query->select('users', 'id', 'username = ?', [$username], 's')) {
    $response['exists'] = true;
}

echo json_encode($response);
exit;
