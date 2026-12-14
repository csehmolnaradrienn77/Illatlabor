<?php
// d:\wamp\www\Illatlabor\logout.php
session_start();
session_destroy();
header("Location: login.php");
exit;