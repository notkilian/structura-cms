<?php
declare(strict_types=1);

define('STRUCTURA_AUTH_PUBLIC', true);

require __DIR__ . '/_init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(current_admin() !== null ? 'administrator/' : 'administrator/login.php');
}

verify_csrf();
logout_admin();
redirect('administrator/login.php?logged_out=1');
