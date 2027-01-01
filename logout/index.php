<?php
include '../config.php';
$query = new Database();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Logout is a POST with a CSRF token, so another site cannot sign the user out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    redirect('../');
}

$query->logout();

redirect('../login/');
