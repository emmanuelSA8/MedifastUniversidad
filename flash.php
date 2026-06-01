<?php
// flash.php
if (session_status() === PHP_SESSION_NONE) session_start();

function flash_set(string $key, string $msg): void {
    $_SESSION['_flash'][$key] = $msg;
}
function flash_get(?string $key=null): ?string {
    if ($key === null) return null;
    $msg = $_SESSION['_flash'][$key] ?? null;
    if ($msg !== null) unset($_SESSION['_flash'][$key]);
    return $msg;
}
function flash_render(): void {
    $map = ['success' => 'success', 'error' => 'danger', 'info' => 'info'];
    foreach ($map as $k => $bs) {
        if ($m = flash_get($k)) {
            echo '<div class="container mt-3"><div class="alert alert-'.$bs.' text-center" role="alert">'.htmlspecialchars($m).'</div></div>';
        }
    }
}
