<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Facebook_oauth
{
	protected $CI;

	public function __construct($config = array())
    {
	    // 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();
	    /** 定義Facebook 資料
	      *
	      * client_id      Facebook應用程式編號
	      * client_secret  Facebook應用程式密鑰
	      * version        Facebook應用程式版本
	      */

	    /**
	     * 測試站
	     * 應用程式編號：723878374707313
	     * 應用程式密鑰：09a6261906db84c4593d34dd2228402e
	     *
	     * 開發站
	     * 應用程式編號：900402443691914
	     * 應用程式密鑰：b74a849940dbf3bfe9ddbc9dcda34eb7
	     */

		$base_url = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 'https://' : 'http://' ).$_SERVER['SERVER_NAME'];
		if($base_url == 'https://rigotw.com'){
			$this->client_id = '591211155003534';
			$this->client_secret = '26196f3289b0bdb18f502bf947eae290';
			$this->version = '4.0';
		}
		else if($base_url == 'https://rigo.muki001.com'){
			$this->client_id = '2506914952664256';
			$this->client_secret = '0fa390eb445f24616b1635e66e3c48de';
			$this->version = '4.0';
		}
		else{
			$this->client_id = '534548813959252';
			$this->client_secret = 'd6520aa62a975ee0f4ed3dcc0a740768';
			$this->version = '4.0';
		}
    }

/**
 * 取得Facebook驗證碼
 *
 * @param   array   $redirect_uri 		Facebook定義的回傳網址
 * @param   array  	$scope  			Facebook的權限，EX:email,user_about_me(以,區隔)
 * @return  string 						Facebook oauth網址
 */

    public function get_oauth_url($redirect_uri,$scope)
    {
    	$oauth_url = "https://www.facebook.com/dialog/oauth?client_id={$this->client_id}&redirect_uri={$redirect_uri}&scope={$scope}";

    	return $oauth_url;
    }

/**
 * 取得Facebook驗證碼
 *
 * @param   array   $redirect_uri 		Facebook定義的回傳網址
 * @param   array  	$code  				Facebook回傳的code(可用來取得驗證碼)
 * @return  array
 */

    public function get_access_token($redirect_uri,$code)
    {
    	$access_token_url = "https://graph.facebook.com/oauth/access_token?client_id={$this->client_id}&redirect_uri={$redirect_uri}&client_secret={$this->client_secret}&code={$code}";
    	// 建立CURL連線
		$ch = curl_init();

		// 設定擷取的URL網址
		curl_setopt($ch, CURLOPT_URL, $access_token_url);
		curl_setopt($ch, CURLOPT_HEADER, false);

		//將curl_exec()獲取的訊息以文件流的形式返回，而不是直接輸出。
		curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);

		// 執行
		$result = curl_exec($ch);

		// 關閉CURL連線
		curl_close($ch);

		// facebook 傳回方式使用字串
		/*	做字串剖析。
			陣列範例:array('access_token' => XXX,'expires' => 'XXX')
			說明:access_token :驗證碼，expires:存活時間(秒)
		*/
		/*$result = explode('&',$result);
		$access_token_data = array();
		foreach ($result as $key => $value) {
			$tmp_arr = explode('=',$value);
			$access_token_data[$tmp_arr[0]] = $tmp_arr[1];
		}*/

		// facebook 傳回方式使用 json
		$result = json_decode($result);
		$access_token_data = array();
		foreach ($result as $key => $value) {
			$access_token_data[$key] = $value;
		}

		return $access_token_data['access_token'];
    }

/**
 * 取得用戶資料
 *
 * @param   array   $access_token 		Facebook驗證碼
 * @param   array  	$filed  			要回傳的欄位(,區隔)。EX:id,name,email
 * @return  array        				回傳用戶資料
 */

    public function get_user_data($access_token,$filed)
    {
    	$graph_url = "https://graph.facebook.com/v{$this->version}/me?access_token={$access_token}&fields={$filed}";
		// 建立CURL連線
		$ch = curl_init();

		// 設定擷取的URL網址
		curl_setopt($ch, CURLOPT_URL, $graph_url);
		curl_setopt($ch, CURLOPT_HEADER, false);
		//將curl_exec()獲取的訊息以文件流的形式返回，而不是直接輸出。
		curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);

		// 執行
		$result = curl_exec($ch);

		// 關閉CURL連線
		curl_close($ch);

		return json_decode($result);
    }


}