<?php
require_once __DIR__ . '/config/config.php';

logout_user();
session_start();
set_flash('info', 'Anda telah berhasil keluar dari aplikasi HPP MEJAKU.');
redirect('login.php');
