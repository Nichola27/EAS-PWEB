<?php
require __DIR__ . '/inc/init.php';
session_unset();
session_destroy();
redirect('login.php');
