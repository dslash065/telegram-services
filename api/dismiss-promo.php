<?php
require_once __DIR__ . '/../includes/functions.php';
initSession();
$_SESSION['promo_popup_dismissed'] = true;
jsonResponse(['success' => true]);
