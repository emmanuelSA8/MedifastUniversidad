<?php
// csrf.php
if (session_status() === PHP_SESSION_NONE) session_start();

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void {
    $t = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    echo '<input type="hidden" name="csrf_token" value="'.$t.'">';
}

/** Llama esto al inicio de todo POST que quieras proteger */
function verify_csrf_or_die(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf_token'] ?? '';
        $good = $_SESSION['csrf_token'] ?? '';
        if (!$sent || !$good || !hash_equals($good, $sent)) {
            http_response_code(400);
            exit('Solicitud inválida (CSRF).');
        }
    }
}
