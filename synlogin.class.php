<?

if (!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

require_once 'functions.inc.php';

if (preg_match('/micromessenger/i', $_SERVER['HTTP_USER_AGENT'])) {
	if (!isset($_COOKIE['myauth_uid'])) {
		if (isset($_GET['code'])) {
			// 获取openid
			$result = file_get_contents("https://api.weixin.qq.com/sns/oauth2/access_token?appid=wxa04c7656484a07d2&secret=66fe85f09de7ce2fac6d11e075886686&code={$_GET['code']}&grant_type=authorization_code");
			$result = json_decode($result, true);
			$openid = json_encode($result['openid']);
			$openid = str_replace('"', '', $openid);
			// 处理绑定/登录
			$user = file_get_contents("http://my.nuaa.edu.cn/sso/?action=getuserbyopenid&openid={$openid}");
			$user = json_decode($user, true);
			$arr = ['uid' => $user['uid']];
			setcookie('myauth_uid', my_encrypt(json_encode($arr)), time() + 3600 * 10000, '/', NULL, NULL, true);
			header('Location: ' . $_SERVER['REQUEST_URI']);
			exit();
		}
		else {
			// 跳到授权页面
			header('Location: https://open.weixin.qq.com/connect/oauth2/authorize?appid=wxa04c7656484a07d2&redirect_uri=' . rawurlencode("http://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}") . '&response_type=code&scope=snsapi_base&state=mynuaa#wechat_redirect');
			exit();
		}
	}
}

// 截获所有带login和register的网址，并作适当例外处理
if (preg_match('/(imnew|register|login)/', $_SERVER['REQUEST_URI']) &&
	!preg_match('/(lostp)/', $_SERVER['REQUEST_URI']) &&
	!preg_match('/(modcp)/', $_SERVER['REQUEST_URI']) &&
	!preg_match('/(primarybegin)/', $_SERVER['REQUEST_URI'])) {
	header('Location: /sso/?page=login&redirect_uri=' . base64_encode($_SERVER['HTTP_REFERER']));
}
// 截获所有带有logout的网址
else if (preg_match('/(logout)/', $_SERVER['REQUEST_URI'])) {
	header('Location: /sso/?action=logout&redirect_uri=' . base64_encode($_SERVER['HTTP_REFERER']));
}

require_once 'functions.inc.php';

// =============================================================
// 【注意，请务必保证本段的代码与logincheck.inc.php中的上半部分完全相同】
// =============================================================
// 检查用户登录状态
require_once libfile('function/member');
require_once libfile('function/forum');
loaducenter();
if (isset($_COOKIE['myauth_uid'])) {
	// 解密uid
	$uid = getuid();
	// 尝试在discuz中通过uid获取用户信息
	$user = getuserbyuid($uid, 1);
	// 从sso系统中通过uid获取学号
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, 'http://localhost/sso/?action=getuser');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('uid' => $uid)));
	$result = json_decode(curl_exec($ch), true);
	$result = $result[0];
	// 根据学号判断用户类型
	switch ($result['auth_ded']) {
	case 'FRESHMAN':
		// 若学号是FRESHMAN，则用户组为南航新生
		$groupid = 46;
		break;
	case 'MALLUSER':
		// 若学号是MALLUSER，则用户组为纸飞机合作商家
		$groupid = 72;
		break;
	}
	// 用户组计算完毕
	if (!$user) {
		// 若之前没有在discuz中注册，则自动注册、更新信息并激活
		$user = uc_get_user($uid, 1);
		C::t('common_member')->insert($uid, $user[1], md5(random(10)), $user[2], $_G['clientip'], $groupid, $init_arr);
		C::t('common_member_profile')->update($uid, array('field1' => $result['auth_ded']));
		$user = getuserbyuid($uid);
	}
	else {
		// 这里是之前有在discuz中注册过的情况
		// 8为未激活用户，46为南航新生，这个在discuz后台“用户组”可以查到
		// 只要通过了教务处验证，这两个用户组需要无条件更新为10（韶华一笑间）
		$groupsNeedUpdate = array(8, 46);
		if (!in_array($result['auth_ded'], array('FRESHMAN', 'MALLUSER'))) {
			if (in_array($GLOBALS['_G']['member']['groupid'], $groupsNeedUpdate)) {
				C::t('common_member')->update($uid, array('groupid' => 10));
				C::t('common_member_profile')->update($uid, array('field1' => $result['auth_ded']));
				$GLOBALS['_G']['member']['groupid'] = 10;
			}
		}
	}
	// 下面是原版discuz的登录函数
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
	// 强行退出
	uc_user_synlogout();
	clearcookies();
}

// 这里不用保证了
function codeInject() {
	$str = <<<EOL
<style>
#lsform{
	display:none;
}
</style>
EOL;
	return $str;
}

class plugin_synlogin {
	function global_cpnav_top() {
		return codeInject();
	}
	function global_login() {
		$redirect_uri = '/plugin.php?id=synlogin:logincheck&redirect_uri=' . base64_encode($_SERVER['REQUEST_URI']);
		$redirect_uri = base64_encode($redirect_uri);
		$str = <<<EOL
<style>
.z.wi{
	position:relative;
}
#sso_link{
    position: absolute;
    top: 152px;
    right: 480px;
    background: #6C5B7B;
    width: 121px;
    height: 60px;
}
#sso_link a{
    display: block;
    width: 100%;
    text-align: center;
    height: 32px;
    line-height: 32px;
    color: white;
    font-size: 1.1em;
}
#sso_link a:hover{
	background:#C06C84;
	text-decoration:none;
}
</style>
<div id="sso_link">
<a href="/sso/?page=login&redirect_uri={$redirect_uri}">快速登录</a>
<a href="javascript:;" onclick="showWindow('login','member.php?mod=logging&action=login&viewlostpw=1')">找回密码</a>
</div>
EOL;
		return isset($_COOKIE['myauth_uid']) ? '' : $str;
	}
	function global_usernav_extra1() {
		return <<<EOL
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
EOL;
	}
	function global_footer() {
		$redirect_uri = '/plugin.php?id=synlogin:logincheck&redirect_uri=' . base64_encode($_SERVER['REQUEST_URI']);
		$redirect_uri = base64_encode($redirect_uri);
		$url = '/sso/?page=login&redirect_uri=' . $redirect_uri;
		return <<<EOL
<script>
var ta=new String(showWindow.toString());
var showWindowFunction=ta.toLocaleString().replace("function showWindow","function showWindow2");
eval(showWindowFunction);
var showWindow=function(){
	if(arguments[0]=='login'&&arguments[1].indexOf('lostp')<0)window.location.href="{$url}";
	else showWindow2(arguments[0],arguments[1],arguments[2],arguments[3]);
}
</script>
EOL;
	}
}

class mobileplugin_synlogin {
	function global_header_mobile() {
		return codeInject();
	}
}
