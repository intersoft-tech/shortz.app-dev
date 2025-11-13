<?php
require_once 'includes/auth.php';

logout_user();
$_SESSION['message'] = 'Zostałeś pomyślnie wylogowany.';
redirect('login.php');