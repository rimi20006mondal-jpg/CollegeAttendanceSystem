<?php
require_once __DIR__ . '/includes/bootstrap.php';
go(current_user() ? 'dashboard.php' : 'login.php');
