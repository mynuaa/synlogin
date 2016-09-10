<?

if (!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

require_once 'functions.inc.php';

checkWechatLogin();
checkLogin();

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

function tips()
{
	$ch = curl_init ();
	$url = 'http://localhost/sso/?action=getuser';
	$uid = getuid();
	$data = array('uid'=>$uid);
	curl_setopt($ch,CURLOPT_URL,$url);
	curl_setopt($ch,CURLOPT_POST,1);
	curl_setopt($ch,CURLOPT_HEADER,0);
	curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
	curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($data));
	$return = curl_exec($ch);
	curl_close($ch);
	$result = json_decode($return, true);

	if($result[0]['auth_ded'] == "FRESHMAN"){
		return true;
	}else{
		return false;
	}
}


class plugin_synlogin {
	function global_cpnav_top() {
		return codeInject();
	}
	function global_login() {
		$redirect_uri = '/plugin.php?id=synlogin:logincheck&redirect_uri=' . base64_encode($_SERVER['REQUEST_URI']);
		$redirect_uri = base64_encode($redirect_uri);
		$str = <<<EOL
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
		$str = <<<EOL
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
	if (tips()) {
		$tip = <<<EOL
<div id='tip'>
<div id='bord'>提醒
<input type="button" id='close' onclick='close()'>
</div>
<a href='http://localhost/sso/?page=update&redirect_uri=L3BsdWdpbi5waHA/aWQ9c3lubG9naW46bG9naW5jaGVjayZyZWRpcmVjdF91cmk9TDNwbWFpOW1iM0oxYlM1d2FIQT0=' style='color:red;'>&nbsp;&nbsp;绑定学号</a>即可获取全部版块的发帖权限，之后更可以通过学号直接登录纸飞机.
</div>
<style>
#tip{
	width: 200px;
    height: 240px;
    border: 1px #007EFF solid;
    float:right;
    font-size:1.5em;
    font-family:"微软雅黑";
    padding:15px;
    margin-right:45px;
    position:relative;
    top:-300px;
    z-index:100;
}
#bord{
	position:relative;
	top:-15px;
	left:-15px;
	margin:0;
	background-color:#74B8FF;
	border:3px #007EFF solid;
	width:216px;
	height:45px;
	color:white;
	padding-left:10px;
	line-height:45px;
}
#close{
	width:10px;
	height:10px;
	float:right;
	border:1px #000 solid;
}
</style>
<script>
function close() {
	document.getElementById('tip').style.display = 'none';
}
</script>
EOL;
	$str = $str . $tip;
	}
	return $str . $_G['uid'];
	}
}

class mobileplugin_synlogin {
	function global_header_mobile() {
		return codeInject();
	}

	function global_footer_mobile()
	{
		return tips();
	}
}
