<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

if (is_admin()) {
    redirect('/freelancer-marketplace/admin/dashboard.php');
} else {
    redirect('/freelancer-marketplace/user/dashboard.php');
}
