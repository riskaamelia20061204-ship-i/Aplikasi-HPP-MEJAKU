<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect('pages/dashboard.php');
} else {
    redirect('login.php');
}
