<?php
spl_autoload_register(fn($c) => require __DIR__ . "/classes/$c.php");
Auth::start();
Auth::logout();
header('Location: login.php');
exit;