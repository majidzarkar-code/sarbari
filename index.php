<?php
require_once __DIR__ . '/init.php';
if (isLoggedIn()) redirect('/dashboard.php');
redirect('/incloads/login.php');

	if (!empty($_SERVER['HTTPS']) && ('on' == $_SERVER['HTTPS'])) {
		$uri = 'https://';
	} else {
		$uri = 'http://';
	}
	$uri .= $_SERVER['HTTP_HOST'];
	header('Location: '.$uri.'/dashboard.php/');
	exit;
	?>
	
