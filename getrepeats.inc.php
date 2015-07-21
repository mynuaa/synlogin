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
		// curl获取数据
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'http://localhost/sso/?action=getusercount');
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_COOKIE, 'myauth_uid=' . rawurlencode($_COOKIE['myauth_uid']));
		$result = curl_exec($ch);
		if ($result == '') $count = 0;
		else {
			$result = explode("\t", $result);
			$count = count($result);
			$t = '';
			for ($i = 0; $i < $count; $i++) {
				if ($result[$i] != $uid) {
					$user = uc_get_user($result[$i], 1);
					$t .= '<li><a onclick="switchTo(' . $result[$i] . ')" href="javascript:;">' . $user[1] . '</a></li>';
				}
			}
		}
		if ($count < 2) $t .= '<li><b><a href="/sso/?page=newrepeat">创建新马甲</a></b></li>';
		$t .= '<li><b><a href="javascript:;" onclick="window.open(\'/sso/?page=wechatbind\',\'_blank\',\'toolbar=no,location=no,directories=no,status=no,menubar=no,copyhistory=no,width=640,height=640\')">微信绑定</a></b></li>';
		return $t;
	}
	else {
		die();
	}
}

echo '<?xml version="1.0" encoding="utf-8"?><root><![CDATA[<ul>';
echo getUserList();
echo '</ul>]]></root>';

?>