<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

// 手動引入 JWT 庫
require_once(APPPATH . 'third_party/php-jwt/JWTAutoload.php');

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;

class Cms extends CMS_Controller
{

	private $jwt_secret = 'your_secret_key'; // 確保這行代碼存在

	public function __construct()
	{
		parent::__construct();

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA'";

        $seo = $this->common->get_data($sql, [], 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);
	}

	public function index()
	{
		// 驗證是否有登入
		$this->is_login('cms/login');

		//不能進入就進入該帳號能進入的第一個頁面
		foreach ($this->data['_menu_list'] as $key => $item) {
			foreach ($item['menu_sub_list'] as $key => $value) {
				$url = $value['url'];
				break;
			}
			break;
		}

		// 如果是admin 且 系統有觸發錯誤訊息則跳出通知
		if($_SESSION['admin_info']['account']=='admin'){

			$count = $this->db->from('error_logs')
			->where('notified', 0)
			->count_all_results();

			// 存在未通知的錯誤記錄則跳出通知
			if($count > 0){
				$_SESSION['CMS_MESSAGE'] = [
					'title' => '系統偵測到錯誤',
					'message' => "您有尚未查看的錯誤訊息，請立即前往查看。"
				];
				//設定一次性SESSION
				$this->session->mark_as_flash('CMS_MESSAGE');
				// 修改狀態為已通報
				$this->db->where('notified', 0)->update('error_logs', ['notified' => 1]);
				//導向到尚未處理的error_logs頁面
				redirect('cms_system/error_logs/0');
			} 
		}

		redirect($url);
	}

//取得驗證碼---------------------------------------------------------------------------------

	public function get_captcha()
	{
	  $config = array('numberOutput' => TRUE);
	  $this->load->library('captcha',$config);
	  $code = $this->captcha->CreateImage();
	}

//登入---------------------------------------------------------------------------------

	public function login()
	{

		$this->load->library('captcha_input_show');

		// 初始化驗證碼紀錄值
		$this->captcha_input_show->init_record_value('cms_login_captcha_input_num');

		// 檢查驗證碼顯示紀錄值是否有大於等於錯誤最大值
		$this->data['captcha_input_show_res'] = $this->captcha_input_show->check_record_value('cms_login_captcha_input_num',3);

		$this->data['captcha_v3_code'] = $_SERVER['HTTP_HOST']==$this->data['_phrase']['captcha_v3_code']['localvhost']? 
			$this->data['_phrase']['captcha_v3_code']['front_end_local']: $this->data['_phrase']['captcha_v3_code']['front_end'];
		$this->data['email_validate_process'] = false;

		// 取得是否啟用白名單驗證
		$system_status = $this->common->get_data_f1('content','system_conf',"code = 'SYSTEM_STATUS'");   
		$system_status = json_decode($system_status,TRUE);
		$this->data['whitelist_status'] = isset($system_status['white_list'])? $system_status['white_list']: 0;

		// 取得LOGO圖
		$this->data['logo'] = $this->common->get_data_f1('content','system_conf',"code = 'LOGO'");
		
		// 取得CSRF資訊
		$this->data['csrf'] = muki_get_csrf();
		$this->load->view('/cms/login.html',$this->data);

	}

	public function get_email_captcha(){

		if(isset($_COOKIE['emailFlag'])){
             $_SESSION['CMS_MESSAGE'] = array(
                'message' => "若要再次獲得驗證碼，請間隔3分鐘再操作，謝謝。",
                'title' => "系統已發送信件"
            );
            $this->session->mark_as_flash('CMS_MESSAGE');	
			redirect('cms/login');
		} else{
			// 輸入資料做XSS處理
	        $not_xss_clean_data = array();
	        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

	        $res= $this->db->select('count(id) as is_white')->from('admin_white_list')->where('email',$post_data['email'])->where('status',1)->get()->result_array();
	        $is_white= $res[0]['is_white'];

			//在白名單有找到則發email給驗證碼,否則退回login跳出聯絡管理員ALERT
	        if($is_white>0){
				$_SESSION['email_validate_process'] = true;
				$_SESSION['whitelist_email'] = $post_data['email'];

	            $send_data = array(
	            	 'name' => '登入者',
	            	 'create_time' => date('Y-m-d H:i:s'),	            	
	                'email' => $post_data['email'],
	                'subject' => "請回到登入頁輸入驗證碼"
	            );

	            //產生隨機6碼
		        $this->load->model('common/cms_common');
	        	$token= $this->cms_common->generate_rand_string(6,FALSE);
				$_SESSION['email_captcha'] = $token;





	            // 寄送信件類別
	            $this->load->library('auto_message/email_message');
	            $this->email_message->login_validate_notice($send_data, $_SESSION['email_captcha'], 0);   

	            // 寄信間隔3分鐘才可重新寄信
		        setcookie('emailFlag', time(), time() + 180);

	        } else{
	             $_SESSION['CMS_MESSAGE'] = array(
	                'message' => "您輸入的信箱目前尚無登入權限,請洽系統管理員,謝謝",
	                'title' => "權限不足"
	            );
	            $this->session->mark_as_flash('CMS_MESSAGE');


				$_SESSION['email_validate_process'] = false;
	        }
	        // muki_printr($res);exit;

			redirect('cms/login');
		}
	}
	public function email_validate()
	{
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        if(isset($_SESSION['email_captcha']) AND $_SESSION['email_captcha']==$post_data['email_captcha']){

	        $this->load->model('common/cms_common');
        	$token= $this->cms_common->generate_rand_string(10,TRUE);
		    $cookie_value= json_encode(array($_SESSION['whitelist_email'] => $token));

	        $data = array(
	            'filed_data' => array(
	                'token' => $token,
	                'modify_time' => date('Y-m-d H:i:s'),
	                'modifier' => "front_end"
	            ),
	            'cond' => array('email'=>$_SESSION['whitelist_email'])
	        );
	        $res= $this->common->command('update','admin_white_list',$data);

	        setcookie('LoginFlag', $cookie_value, time() +(86400*30),'/cms');

	        //清除登入驗證的SESSION
	        unset($_SESSION['email_validate_process']);
	        unset($_SESSION['whitelist_email']);
	        unset($_SESSION['email_captcha']);

        } else{
			// 未通過,驗證過期
             $_SESSION['CMS_MESSAGE'] = array(
                'message' => "驗證碼輸入錯誤,請重新確認",
                'title' => "驗證碼錯誤"
            );
            $this->session->mark_as_flash('CMS_MESSAGE');
        }

		redirect('cms/login');
	}

	public function login_recaptcha()
	{
	    //判斷是否重複提交
	    if (isset($_COOKIE['formFlag'])) {
	        // muki_printr('請勿重複操作');
	        // Redirect  page after 3 sec
	        // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/cms/login'; },3000);</script>";
				$_SESSION['CMS_MESSAGE'] = '請稍後再試,勿重複操作!';
				//設定一次性SESSION
				$this->session->mark_as_flash('CMS_MESSAGE');
				redirect('cms/login');  	        
	    }
	    else{
	        // muki_printr('設定時間內沒有送交過');
	        setcookie('formFlag', time(), time() + 10);

	        // muki_printr($this->input->post());
	        $not_xss_clean_data = array();
	        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
	        $url='https://www.google.com/recaptcha/api/siteverify';
	        $secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
				$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

			$response=$post_data['recaptcha_token'];
	        $remoteip=$_SERVER['REMOTE_ADDR'];
	        // muki_printr($response);
	        // muki_printr($remoteip);

	        //取得 google 回傳值
	        $request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
	        $result_data=json_decode($request,true);
	        // muki_printr($result_data);

	        //google recaptcha result_data格式如下：
	        // (
	        //     [success] => 1
	        //     [challenge_ts] => 2022-04-06T08:31:34Z
	        //     [hostname] => www.furuide.com
	        //     [score] => 0.9
	        //     [action] => verify
	        // )


	        if($result_data['success'] && $result_data['score']>0.5 ){

	            $this->login_check();
	        }else{
	            // muki_printr('驗證異常');
		        // Redirect  page after 3 sec
		        // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/cms/login.html'; },3000);</script>";
					$_SESSION['CMS_MESSAGE'] = '驗證異常,請稍後再試!';
					//設定一次性SESSION
					$this->session->mark_as_flash('CMS_MESSAGE');
					redirect('cms/login');	 	        	
	        }
	    }
    exit;
	}


	


	public function login_check()
	{
		// 輸入資料做XSS處理
		$not_xss_clean_data = array();
		$post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);


		// 若啟用白名單才執行以下驗證
		$system_status = $this->common->get_data_f1('content','system_conf',"code = 'SYSTEM_STATUS'");   
		$system_status = json_decode($system_status,TRUE);

		if(isset($system_status['white_list']) AND $system_status['white_list']==1){
			// 白名單驗證
			if(isset($_COOKIE['LoginFlag'])){

				$cookie_value= json_decode($_COOKIE['LoginFlag']);
				// 檢查cookie內容格式
				if(is_object($cookie_value)){

					$cookie_value= (array)$cookie_value;
					if(is_array($cookie_value)){
						$cookie_key= array_keys($cookie_value);
						$email= $cookie_key[0];
						$token= $cookie_value[$email];    
						$res= $this->db->select('count(id) as is_valid')->from('admin_white_list')->where('email',$email)->where('token',$token)->get()->result_array();
						$is_valid= $res[0]['is_valid']; 

						if($is_valid<=0){
							// 未通過,驗證過期
				             $_SESSION['CMS_MESSAGE'] = array(
				                'message' => "請協助再次驗證身份,謝謝",
				                'title' => "驗證過期"
				            );
				            $this->session->mark_as_flash('CMS_MESSAGE');

								setcookie('LoginFlag', NULL);
								setcookie('emailFlag', NULL);

							redirect('cms/login');
						}
					}else{
				          $_SESSION['CMS_MESSAGE'] = array(
				             'message' => "請洽系統管理員,謝謝",
				             'title' => "驗證發生錯誤"
				         );
				         $this->session->mark_as_flash('CMS_MESSAGE');

							setcookie('LoginFlag', NULL);
							setcookie('emailFlag', NULL);

						redirect('cms/login');						
					}
				} else{
			       $_SESSION['CMS_MESSAGE'] = array(
			          'message' => "請洽系統管理員,謝謝",
			          'title' => "驗證發生錯誤"
			      );
			      $this->session->mark_as_flash('CMS_MESSAGE');

					setcookie('LoginFlag', NULL);
					setcookie('emailFlag', NULL);
							            
				redirect('cms/login');				
				}

			} else{
			   //無Cookie, 導回
			    $_SESSION['CMS_MESSAGE'] = array(
			       'message' => "請協助再次驗證身份,謝謝",
			       'title' => "驗證過期"
			   );
			   $this->session->mark_as_flash('CMS_MESSAGE');   

				setcookie('LoginFlag', NULL);
				setcookie('emailFlag', NULL);

				redirect('cms/login');
			}
		}













		// 讀取驗證碼輸入顯示library
		$this->load->library('captcha_input_show');

		// 檢查驗證碼顯示紀錄值是否有大於等於錯誤最大值
		$captcha_input_show_res = $this->captcha_input_show->check_record_value('cms_login_captcha_input_num',3);

		if($captcha_input_show_res AND !isset($_SESSION['captcha'])){
			redirect('cms/login');
		} else if($captcha_input_show_res AND $_SESSION['captcha'] != $post_data['captcha']){
			// 寫入驗證碼顯示紀錄值(寫入錯誤次數)
			$this->captcha_input_show->write_record_value('cms_login_captcha_input_num');

			//設定一次性SESSION
			$this->session->set_flashdata('SYSTEM_MESSAGE', '驗證碼錯誤');
			redirect('cms/login');
		} else {
			// 非透過帳號或google oauth驗證的就導回錯誤
			if((isset($post_data['account']) && $post_data['account']=='' ) && !isset($_SESSION['google_oauth']) ){

				$this->session->set_flashdata('SYSTEM_MESSAGE', '登入驗證失敗');
				redirect('cms/login');
			}

			if(isset($post_data['account']) && $post_data['account'] != ''){
				// 帳號驗證
				$account = $post_data['account'];
				$password = md5($post_data['password']);

				//取得管理員資料
				$sql = "SELECT * FROM admin_user WHERE account = ? AND password = ? AND status = '1'";
				$filter_data = array($account,$password);
				$res = $this->common->get_data($sql,$filter_data,'single');
				$num_rows = $res['num_rows'];
			} else if(isset($_SESSION['google_oauth'])){
				// google oauth驗證
				$google_oauth = json_decode($_SESSION['google_oauth'],TRUE);

				$sql = "SELECT user.*, email_list.id as list_id ,email_list.email FROM admin_user as user 
						LEFT JOIN admin_white_list as email_list ON user.id = email_list.admin_user_id
						WHERE email_list.email = ? AND (email_list.oauth_id IS NULL OR email_list.oauth_id = ? ) AND user.status = '1'";
				$filter_data = array($google_oauth['email'],$google_oauth['user_id']);
				$res = $this->common->get_data($sql,$filter_data,'single');

				// 更新登入資訊
				if($res['num_rows'] == 1){
					$data = array(
						'filed_data' => array(
							'ip' => $_SERVER['REMOTE_ADDR'],
							'token' => $google_oauth['token'],
							'oauth_id' => $google_oauth['user_id'],
							'latest_record_time' => date('Y-m-d H:i:s'),
							'modifier' => "front_end"
						),
						'cond' => array('id'=>$res['result_data']['list_id'])
					);
					$this->common->command('update','admin_white_list',$data);
				} else{
					$_SESSION['CMS_MESSAGE'] = '該帳號尚未設定權限，登入失敗!<br>請聯繫管理員。';

					//設定一次性SESSION
					$this->session->mark_as_flash('CMS_MESSAGE');
					redirect('cms/login');
				}

			}


			

			if($res['num_rows'] == 1) {
				$admin_data = $res['result_data'];

				$_SESSION['admin_info'] = array(
					'id' => $admin_data['id'],
					'name' => $admin_data['name'],
					'account' => $admin_data['account'],
					'competence' => $admin_data['competence'],
					'is_company' => $admin_data['is_company']
				);

				$_SESSION['SYSTEM_CODE'] = '1';
				$_SESSION['SYSTEM_MESSAGE'] = '登入成功';
				//增加登陸後的COOKIE供ckfinder後台使用驗證，防止非權限上傳。
				$this->input->set_cookie("admin_name",$admin_data['name'],86500);

				//設定一次性SESSION
				$this->session->mark_as_flash('SYSTEM_MESSAGE');

				// 寫入驗證碼顯示紀錄值(初始化)
				$this->captcha_input_show->write_record_value('cms_login_captcha_input_num','initial');

				// 選單生成
				$this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
				$menu_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);

				if(count($menu_list) == 0) {
					$_SESSION['SYSTEM_CODE'] = '1';
					$_SESSION['SYSTEM_MESSAGE'] = '該帳號尚未設定權限，登入失敗!';
					$this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));		//設定一次性SESSION

					// 寫後台logs
					muki_logs('admin_logs',0,'LOGIN_ERROR',"登入失敗! ({$account})");

					if(isset($_SESSION['admin_info'])) {
						//定義要刪除的SESSION
						$unset_session_item = array('admin_info','past_page');

						//一次刪除多個SESSION
						$this->session->unset_userdata($unset_session_item);
					}

					redirect('cms/login');
				}

				// 寫後台logs
				muki_logs('admin_logs',$_SESSION['admin_info']['id'],'LOGIN_SUCCESS',"登入成功! ({$account})");

				redirect('/cms/index');
			} else {
				// 寫入驗證碼顯示紀錄值(寫入錯誤次數)
				$this->captcha_input_show->write_record_value('cms_login_captcha_input_num');

				$_SESSION['CMS_MESSAGE'] = '帳號或密碼錯誤!';

				//設定一次性SESSION
				$this->session->mark_as_flash('CMS_MESSAGE');


				redirect('cms/login');
			}

			
		}
	}

	public function sso_login_check(){
		// 輸入資料做XSS處理
		$not_xss_clean_data = array();
		$get_data = muki_data_xssclean($this->input->get(), $not_xss_clean_data);

        if(isset($get_data['token'])){
			$jwt = $get_data['token'];

			// 解碼 JWT
			try {
				$jwt_decode = JWT::decode($jwt, new Key($this->jwt_secret, 'HS256'));

				// 使用 SHA-256 對 IP 地址進行哈希處理 用於比對jwt的ip
				$ipAddress = $this->input->ip_address();
				$hashedIp = hash('sha256', $ipAddress);

				if($hashedIp != $jwt_decode->ip){
					$_SESSION['CMS_MESSAGE'] = '驗證異常，請確認使用相同裝置登入!';
					//設定一次性SESSION
					$this->session->mark_as_flash('CMS_MESSAGE');
					redirect('cms/login');  	
				}
				if($jwt_decode->exp< time()){
					$_SESSION['CMS_MESSAGE'] = '驗證狀態已過期，請重新登入。';
					// 設定一次性SESSION
					$this->session->mark_as_flash('CMS_MESSAGE');
					redirect('cms/login');
				}

				//取得管理員資料
				$sql = "SELECT * FROM admin_user WHERE account = ? AND status = '1'";
				$filter_data = array($jwt_decode->account);
				$res = $this->common->get_data($sql,$filter_data,'single');

				if($res['num_rows'] == 1) {
					$admin_data = $res['result_data'];
	
					$_SESSION['admin_info'] = array(
						'id' => $admin_data['id'],
						'name' => $admin_data['name'],
						'account' => $admin_data['account'],
						'competence' => $admin_data['competence'],
						'is_company' => $admin_data['is_company']
					);
	
					$_SESSION['SYSTEM_CODE'] = '1';
					$_SESSION['SYSTEM_MESSAGE'] = '登入成功';
					//增加登陸後的COOKIE供ckfinder後台使用驗證，防止非權限上傳。
					$this->input->set_cookie("admin_name",$admin_data['name'],86500);
	
					//設定一次性SESSION
					$this->session->mark_as_flash('SYSTEM_MESSAGE');
	
					// 選單生成
					$this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
					$menu_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);
	
					if(count($menu_list) == 0) {
						$_SESSION['SYSTEM_CODE'] = '1';
						$_SESSION['SYSTEM_MESSAGE'] = '該帳號尚未設定權限，登入失敗!';
						$this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));		//設定一次性SESSION
	
						// 寫後台logs
						muki_logs('admin_logs',0,'LOGIN_ERROR',"登入失敗! ({$account})");
	
						if(isset($_SESSION['admin_info'])) {
							//定義要刪除的SESSION
							$unset_session_item = array('admin_info','past_page');
	
							//一次刪除多個SESSION
							$this->session->unset_userdata($unset_session_item);
						}
	
						redirect('cms/login');
					}
	
					// 寫後台logs
					muki_logs('admin_logs',$_SESSION['admin_info']['id'],'LOGIN_SUCCESS',"登入成功! ({$account})");
	
					redirect('/cms/index');
				} else {
					// 寫入驗證碼顯示紀錄值(寫入錯誤次數)
					$this->captcha_input_show->write_record_value('cms_login_captcha_input_num');
	
					$_SESSION['CMS_MESSAGE'] = '該帳號尚未設定快捷登入權限，登入失敗!';

					//設定一次性SESSION
					$this->session->mark_as_flash('CMS_MESSAGE');
	
	
					redirect('cms/login');
				}

			} catch (Exception $e) {

				$_SESSION['CMS_MESSAGE'] = '登入驗證異常，請聯繫系統人員!';
				//設定一次性SESSION
				$this->session->mark_as_flash('CMS_MESSAGE');
				redirect('cms/login');  	
			}


			 exit;

		}


		
	}


//登出---------------------------------------------------------------------------------

	public function logout()
	{
		if(isset($_SESSION['admin_info'])) {
			//定義要刪除的SESSION
			$unset_session_item = array('admin_info','search_data');

			if(isset($_SESSION['google_oauth'])){
				$unset_session_item[] = 'google_oauth';
			}

			//一次刪除多個SESSION
			$this->session->unset_userdata($unset_session_item);
		}

		redirect('cms/login');
	}

//忘記密碼---------------------------------------------------------------------------------

	public function password_check()
	{
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 輸入資料定義
		$account = $_SESSION['admin_info']['account'];
		$password = $post_data['c_password'];

		if($password == ''){
			$_SESSION['SYSTEM_MESSAGE'] = '密碼不能空白!';

			//設定一次性SESSION
			$this->session->mark_as_flash('SYSTEM_MESSAGE');
		}else{
			// 修改資料
			$this->data = array(
				'filed_data' => array('password'=>md5($password)),
				'cond' => array('id' => $_SESSION['admin_info']['id'])
			);

			$bool = $this->common->command('update','admin_user',$this->data,'cms_update_after',array('PASSWORD_EDIT_SUCCESS','密碼修改成功!'.' ('.$account.')'));
		}

		redirect($_SERVER['HTTP_REFERER']);
	}

//自訂404頁面---------------------------------------------------------------------------------

	public function error_404()
	{
		$this->load->view('errors/custom/error_404',$this->data);
	}
}