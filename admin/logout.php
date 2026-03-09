<?php
/**
 * admin/logout.php
 * Encerra a sessão e redireciona para o login.
 */
session_start();
session_unset();
session_destroy();
header('Location: /admin/login.php');
exit;