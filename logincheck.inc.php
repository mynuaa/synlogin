<?php

require_once libfile('function/member');
require_once libfile('function/forum');
loaducenter();
if (isset($_COOKIE['myauth_uid'])) {
	$uid = explode("\t", uc_authcode($_COOKIE['myauth_uid'], 'DECODE', 'myauth'));
	$role = isset($uid[2]) ? $uid[2] : 'NORMAL';
	$uid = intval($uid[1]);
}
else {
	$uid = -1;
}
if ($uid > 0) {
	$user = getuserbyuid($uid, 1);
	// 获取学号
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, 'http://localhost/sso/?action=getuser');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('uid' => $uid)));
	$result = json_decode(curl_exec($ch), true);
	$result = $result[0];
	switch ($result['auth_ded']) {
	case 'FRESHMAN':
		$groupid = 46;
		break;
	case 'MALLUSER':
		$groupid = 72;
		break;
	default:
		$groupid = 10;
		break;
	}
	if (!$user) {
		// 自动激活
		$user = uc_get_user($uid, 1);
		C::t('common_member')->insert($uid, $user[1], md5(random(10)), $user[2], $_G['clientip'], $groupid, $init_arr);
		C::t('common_member_profile')->update($uid, array('field1' => $result['auth_ded']));
		$user = getuserbyuid($uid);
	}
	else {
		if (preg_match('/^..14...../', $result['auth_ded']))
			C::t('common_member')->update($uid, array('groupid' => $groupid));
	}
	uc_user_synlogin($uid);
	setloginstatus($user, 1296000);
	setglobal('uid', getglobal('uid', 'member'));
	setglobal('username', getglobal('username', 'member'));
	setglobal('adminid', getglobal('adminid', 'member'));
	setglobal('groupid', getglobal('groupid', 'member'));
	if($GLOBALS['_G']['member']['newprompt']) {
		$GLOBALS['_G']['member']['newprompt_num'] = C::t('common_member_newprompt')->fetch($GLOBALS['_G']['member']['uid']);
		$GLOBALS['_G']['member']['newprompt_num'] = unserialize($GLOBALS['_G']['member']['newprompt_num']['data']);
		$GLOBALS['_G']['member']['category_num'] = helper_notification::get_categorynum($GLOBALS['_G']['member']['newprompt_num']);
	}
}

header('Location: ' . base64_decode($_GET['redirect_uri']));
