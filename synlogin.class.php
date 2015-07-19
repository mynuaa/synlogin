<?php

if (!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

if (
	preg_match('/(imnew|register|login)/', $_SERVER['REQUEST_URI']) &&
	!preg_match('/(lostp)/', $_SERVER['REQUEST_URI']) &&
	!preg_match('/(modcp)/', $_SERVER['REQUEST_URI']) &&
	!preg_match('/(primarybegin)/', $_SERVER['REQUEST_URI'])
) {
	header('Location: /sso/?page=login&redirect_uri=' . base64_encode($_SERVER['HTTP_REFERER']));
}
else if (preg_match('/(logout)/', $_SERVER['REQUEST_URI'])) {
	header('Location: /sso/?action=logout&redirect_uri=' . base64_encode($_SERVER['HTTP_REFERER']));
}

function checkLogin() {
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
			if (preg_match('/^..15...../', $result['auth_ded']))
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
	else {
		uc_user_synlogout();
		clearcookies();
	}
}

function codeInject() {
	$str = <<<EOF
<style>
#lsform{
	display:none;
}
</style>
EOF;
	return $str;
}

class plugin_synlogin {
	function global_cpnav_top() {
		checkLogin();
		return codeInject();
	}
	function global_cpnav_extra2() {
		$redirect_uri = (preg_match('/localhost/', $_SERVER['HTTP_HOST']) ? '/zfj/discuz' : '') . '/plugin.php?id=synlogin:logincheck&redirect_uri=' . base64_encode($_SERVER['REQUEST_URI']);
		$redirect_uri = base64_encode($redirect_uri);
		$str = <<<EOF
<style>
.z.wi{
	position:relative;
}
#sso_link{
	position:absolute;
	top:58px;
	right:0;
	background:#007EFF;
	width:100px;
}
#sso_link a{
	display:block;
	width:100%;
	text-align:center;
}
#sso_link a:hover{
	background:#0057B0;
	text-decoration:none;
}
</style>
<div id="sso_link">
<a href="/sso/?page=login&redirect_uri={$redirect_uri}">快速登录</a>
<a href="javascript:;" onclick="showWindow('login','member.php?mod=logging&action=login&viewlostpw=1')">找回密码</a>
</div>
EOF;
		return isset($_COOKIE['myauth_uid']) ? '' : $str;
	}
	function global_usernav_extra1() {
		return <<<EOF
<script>
function showmyrepeats(){
	if(!$("myrepeats_menu")){
		menu=document.createElement("div");
		menu.id="myrepeats_menu";
		menu.style.display="none";
		menu.className="p_pop";
		$("append_parent").appendChild(menu);
		ajaxget("plugin.php?id=synlogin:getrepeats","myrepeats_menu","ajaxwaitid");
	}
	showMenu({"ctrlid":"myrepeats","duration":2});
}
function switchTo(uid){
	var xhr=new XMLHttpRequest();
	xhr.open("GET","/sso/?action=switchuser&id="+uid,true);
	xhr.withCredentials=true;
	xhr.onreadystatechange=function(){
		if(xhr.readyState==4&&xhr.status==200)window.location.reload();
	}
	xhr.send(null);
}
</script>
<a id="myrepeats" class="myrepeats" href="javascript:;" onmouseover="delayShow(this,showmyrepeats)"></a>
EOF;
	}
	function global_footer() {
		$redirect_uri = (preg_match('/localhost/', $_SERVER['HTTP_HOST']) ? '/zfj/discuz' : '') . '/plugin.php?id=synlogin:logincheck&redirect_uri=' . base64_encode($_SERVER['REQUEST_URI']);
		$redirect_uri = base64_encode($redirect_uri);
		$url = '/sso/?page=login&redirect_uri=' . $redirect_uri;
		return <<<EOF
<script>
var ta=new String(showWindow.toString());
var showWindowFunction=ta.toLocaleString().replace("function showWindow","function showWindow2");
eval(showWindowFunction);
var showWindow=function(){
	if(arguments[0]=='login'&&arguments[1].indexOf('lostp')<0)window.location.href="{$url}";
	else showWindow2(arguments[0],arguments[1],arguments[2],arguments[3]);
}
</script>
EOF;
	}
}

class mobileplugin_synlogin {
	function global_header_mobile() {
		checkLogin();
		return codeInject();
	}
}
