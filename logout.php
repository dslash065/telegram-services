<?php
require_once __DIR__ . '/includes/functions.php';
initSession();
logoutUser();
header('Location: /login.php');
exit;
