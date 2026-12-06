<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = $payload['csrf_token'] ?? '';
if (!verify_csrf((string) $csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Security token expired. Please refresh the page and try again.']);
    exit;
}

$name = trim((string) ($payload['sender_name'] ?? ''));
$email = trim((string) ($payload['sender_email'] ?? ''));
$purpose = trim((string) ($payload['purpose'] ?? 'Academic / Research'));
$subject = trim((string) ($payload['subject'] ?? ''));
$message = trim((string) ($payload['message'] ?? ''));

if ($name === '' || $email === '' || $message === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please fill in your name, email, and message.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_name, sender_email, purpose, subject, message)
        VALUES (:name, :email, :purpose, :subject, :message)
    ");
    $stmt->execute([
        ':name' => mb_substr($name, 0, 120),
        ':email' => mb_substr($email, 0, 150),
        ':purpose' => mb_substr($purpose, 0, 100),
        ':subject' => mb_substr($subject, 0, 180),
        ':message' => mb_substr($message, 0, 4000),
    ]);

    echo json_encode([
        'ok' => true,
        'message' => 'Thanks for reaching out. Your message has been sent.',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not save your message right now. Please email directly.']);
}
