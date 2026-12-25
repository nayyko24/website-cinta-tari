<?php
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && me() && csrf_ok()) {
    q('UPDATE users SET last_seen = NOW() - INTERVAL 61 SECOND WHERE id=?', [me()['id']]);
    $_SESSION = [];
    session_destroy();
}
header('Location: index.php');
