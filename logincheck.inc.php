<?php

if (!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

require_once 'functions.inc.php';

checkLogin();

header('Location: ' . base64_decode($_GET['redirect_uri']));
