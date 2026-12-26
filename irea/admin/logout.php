<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    logout();
}
redirect('admin/login.php');
