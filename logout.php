<?php
session_start();
session_destroy();
header('Location: /abarrotes/login.php');
exit;