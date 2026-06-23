<?php
require_once __DIR__ . '/../includes/bootstrap.php';

unset($_SESSION['admin_id']);
set_flash('success', 'Admin session ended.');
redirect('admin/login.php');
