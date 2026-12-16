<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    logout_admin();
    set_flash('success', 'You have been signed out.');
}

redirect('admin/login.php');
