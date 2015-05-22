<?php

if (!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

function getUserList() {
	require_once libfile('function/member');
	require_once libfile('function/forum');
	loaducenter();
	if (isset($_COOKIE['myauth_uid'])) {
		$uid = explode("\t", uc_authcode($_COOKIE['myauth_uid'], 'DECODE', 'myauth'));
		$guest = (isset($uid[2]) && $uid[2] == 'guest');
		$uid = intval($uid[1]);
		return '<li><a href="javascript:;">新马甲系统即将上线，敬请期待^_^</a></li>';
	}
	else {
		die();
	}
}

echo '<?xml version="1.0" encoding="utf-8"?><root><![CDATA[<ul>';
echo getUserList();
echo '</ul>]]></root>';

?>