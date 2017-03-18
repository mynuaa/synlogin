<?

if (!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

define('MYAUTH_CERT_PATH', __DIR__ . '/cert');

if (!function_exists('my_encrypt')) {
	function my_encrypt($str, $appid = '') {
		if ($appid) $appid .= '_';
		$public_key = openssl_pkey_get_public(file_get_contents(MYAUTH_CERT_PATH . "/{$appid}public_key.pem"));
		if (!openssl_public_encrypt($str, $encrypted, $public_key)) return false;
		return base64_encode($encrypted);
	}
	function my_decrypt($str, $appid = '') {
		if ($appid) $appid .= '_';
		$encrypted = base64_decode($str);
		$private_key = openssl_pkey_get_private(file_get_contents(MYAUTH_CERT_PATH . "/{$appid}private_key.pem"));
		if (!openssl_private_decrypt($encrypted, $str, $private_key)) return false;
		return $str;
	}
	function get_pubkey_for_js() {
		return trim(file_get_contents(MYAUTH_CERT_PATH . "/js_public_key.dat"));
	}
	function getuid() {
		if (!($uid = my_decrypt($_COOKIE['myauth_uid']))) {
			setcookie('myauth_uid', '', time() - 3600);
			return false;
		}
		if (!$uid) return false;
		$uid = json_decode($uid, true);
		$uid = intval($uid['uid']);
		return $uid;
	}
}

function checkWechatLogin() {
	if (!preg_match('/micromessenger/i', $_SERVER['HTTP_USER_AGENT'])) return;
	if (isset($_COOKIE['myauth_uid']) || isset($_GET['final'])) return;
	if (isset($_GET['code'])) {
		// 获取openid
		$result = file_get_contents("https://api.weixin.qq.com/sns/oauth2/access_token?appid=wxa04c7656484a07d2&secret=66fe85f09de7ce2fac6d11e075886686&code={$_GET['code']}&grant_type=authorization_code");
		$result = json_decode($result, true);
		$openid = json_encode($result['openid']);
		$openid = str_replace('"', '', $openid);
		// 处理绑定/登录
		$user = file_get_contents("http://my.nuaa.edu.cn/sso/?action=getuserbyopenid&openid={$openid}&appid=synlogin");
		$user = json_decode($user, true);
		$arr = ['uid' => $user['uid']];
		setcookie('myauth_uid', my_encrypt(json_encode($arr), 'sso'), time() + 3600 * 10000, '/', NULL, NULL, true);
		header('Location: ' . $_SERVER['REQUEST_URI'] . '&final=1');
		exit();
	}
	else {
		// 跳到授权页面
		header('Location: https://open.weixin.qq.com/connect/oauth2/authorize?appid=wxa04c7656484a07d2&redirect_uri=' . rawurlencode("http://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}") . '&response_type=code&scope=snsapi_base&state=mynuaa#wechat_redirect');
		exit();
	}
}

function checkLogin() {
	require_once libfile('function/member');
	require_once libfile('function/forum');
	loaducenter();
	if (isset($_COOKIE['myauth_uid']) && $uid = getuid()) {
		// 尝试在discuz中通过uid获取用户信息
		$user = getuserbyuid($uid, 1);
		// 从sso系统中通过uid获取学号
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, "http://{$_SERVER['HTTP_HOST']}:{$_SERVER['SERVER_PORT']}/sso/?action=getuser");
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
}
