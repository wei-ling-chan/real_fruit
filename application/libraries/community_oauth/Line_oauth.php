<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Line_oauth
{
	protected $CI;

	public function __construct($config = array())
    {
	    // 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();
	    /** 定義 Line 資料
	      *
	      * client_id   Channel ID
	      * client_secret  Channel Secret
	      */

	    /**
	     * 測試站
	     * Channel ID：1614131330
	     * Channel secret：157bf8618f5b51d9f3f0ba98a2097bb7
	     *
	     * 開發站
	     * Channel ID：1614131788
	     * Channel secret：cb6281de9fb0485e6c9b88214f78b1ab
	     */

        $base_url = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 'https://' : 'http://' ).$_SERVER['SERVER_NAME'];
        if($base_url == 'https://rigotw.com'){
			$this->client_id = '1653728362';
        	$this->client_secret = 'e0d3a7c1732b2d2e6c7ac5905cfc6824';
		}
		else if($base_url == 'https://rigo.muki001.com'){
			$this->client_id = '1627556198';
        	$this->client_secret = 'c27f03f3611f237d63c7825853422261';
		}
		else{
			$this->client_id = '1627555855';
        	$this->client_secret = '0351d49f952c3dccaaba10c083ee2b1b';
		}
    }

/**
 * 取得LINE驗證碼
 *
 * @param   string   $redirect_uri 		Line定義的回傳網址
 * @param   string   $state  			Line用於防止跨站點請求偽造的唯一值
 * @return  string 						Line oauth網址
 */

    public function get_oauth_url($redirect_uri,$state)
    {
    	$oauth_url = "https://access.line.me/dialog/oauth/weblogin?response_type=code&client_id={$this->client_id}&redirect_uri={$redirect_uri}&state={$state}";

    	return $oauth_url;
    }

/**
 * 取得Line驗證碼
 *
 * @param   array   $redirect_uri 		Line定義的回傳網址
 * @param   array  	$code  				Line回傳的code(可用來取得驗證碼)
 * @return  array
 */

    public function get_access_token($redirect_uri,$code)
    {
    	$access_token_url = "https://api.line.me/v2/oauth/accessToken";

    	$this->data = array(
			'grant_type'    => 'authorization_code',
			'client_id'     => $this->client_id,
			'client_secret' => $this->client_secret,
			'code'          => $code,
			'redirect_uri'  => $redirect_uri
    	);

    	$data = '';
        foreach ($this->data as $key1 => $val1){
			$data .= ($data == "" ? "" : "&").$key1.'='.$val1;
		}

    	// 建立CURL連線
        $ch = curl_init();

        // 設定擷取的URL網址
        curl_setopt($ch, CURLOPT_URL, $access_token_url);
        curl_setopt($ch, CURLOPT_HEADER, false);

        // 將curl_exec()獲取的訊息以文件流的形式返回，而不是直接輸出。
        curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);

        // 設定CURLOPT_POST 為 1或true，表示要用POST方式傳遞
        curl_setopt($ch, CURLOPT_POST, 1);

        // CURLOPT_POSTFIELDS 後面則是要傳接的POST資料。
        curl_setopt($ch, CURLOPT_POSTFIELDS,  $data);

		curl_setopt($ch, CURLOPT_TIMEOUT_MS, 15000);

		// 執行
		$result = curl_exec($ch);

		// 關閉CURL連線
		curl_close($ch);

		// line 傳回方式使用 json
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
 * @param   array   $access_token 		line驗證碼
 * @return  array        				回傳用戶資料
 */

    public function get_user_data($access_token)
    {

    	$graph_url = "https://api.line.me/v2/profile?access_token={$access_token}";

    	// 建立CURL連線
		$ch = curl_init();

		// 設定擷取的URL網址
		curl_setopt($ch, CURLOPT_URL, $graph_url);
		curl_setopt($ch, CURLOPT_HEADER, false);
		//將curl_exec()獲取的訊息以文件流的形式返回，而不是直接輸出。
		curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);

		$headr = array();
		$headr[] = 'Content-length: 0';
		$headr[] = 'Content-type: application/json';
		$headr[] = 'Authorization: Bearer '.$access_token;

		curl_setopt($ch, CURLOPT_HTTPHEADER,$headr);
		curl_setopt($ch, CURLOPT_POST,true);

		// 執行
		$result = curl_exec($ch);

		// 關閉CURL連線
		curl_close($ch);

		return get_object_vars(json_decode($result));
    }



}