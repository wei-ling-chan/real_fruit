<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Contact extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        if(isset($this->data['uri_second']) && $this->data['uri_second'] != ''){
            //清除地圖搜尋關鍵字
            if(!strstr($this->data['uri_second'], 'map')){
                unset($_SESSION['MAP_SEARCH']);
            }
        }
        //取得model
        $this->load->model('website_model');
        $this->load->library('auto_message/email_message', array('display_show' => False));
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default',$this->data['_language']);
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA' AND language_code = ?";

        $seo = $this->common->get_data($sql, array($this->data['_language']), 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

	}



// Contact Us ------------------------------------------------------------------------------------------------
    public function index()
    {
        $banner = $this->website_model->get_banner_list('contact',$this->data['_language']);
        $this->data['banner'] = isset($banner['banner'])?$banner['banner']:'';
        // 定義圖片目錄
        $this->data['pic_pc_src'] = 
            "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['banner_pc']}";

        //表單型態
        $this->data['form_type'] = 2;//1:洽詢車;2:聯絡我們;

        $system_status = $this->common->get_data_f1('content','system_conf',"code = 'SYSTEM_STATUS'");   
        $system_status = json_decode($system_status,TRUE);
        $this->data['mailchimp_status'] = isset($system_status['mailchimp']) ? $system_status['mailchimp']: 0;

        //reCAPTCHA驗證
		$this->data['captcha_v3_code'] = $_SERVER['HTTP_HOST']==$this->data['_phrase']['captcha_v3_code']['localvhost']? 
			$this->data['_phrase']['captcha_v3_code']['front_end_local']: $this->data['_phrase']['captcha_v3_code']['front_end'];

        $this->data['own_pages_url'] = "/contact";

        // 取得自定義頁面SEO
        $own_pages_seo= $this->website_common->get_custom_seo($this->data['own_pages_url'],$this->data['_language']);

        // 設定對應頁面預設資料
        $page_info = [
            'title' => '聯絡我們',
            'meta_title' => "聯絡我們",     
            'desc' => "我們是".$this->data['connection_info']['company_name'].",位於".$this->data['connection_info']['address'].",連絡電話: ". $this->data['connection_info']['connection_tel'] .", 歡迎與我們聯繫", 
        ];

        // 整理頁面SEO
        $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$own_pages_seo,$page_info);
        $this->data['_seo_data'] = $pages_seo;

        $this->load->view('website/contact_us.html',$this->data);
    }

    public function contact_us_check()
    {
        //判斷是否重複提交
        if (isset($_COOKIE['formFlag'])) {
            // muki_printr('請勿重複操作');
            // Redirect  page after 3 sec
            // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/contact'; },3000);</script>";

            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check']['repeat_submit'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/contact");

        }else{
            // muki_printr('設定時間內沒有送交過');
            setcookie('formFlag', time(), time() + 10000);

            $not_xss_clean_data = array();
            $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
            $url='https://www.google.com/recaptcha/api/siteverify';
	        $secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
				$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

            $response=$post_data['recaptcha_token'];
            $remoteip=$_SERVER['REMOTE_ADDR'];

            //取得 google 回傳值
            $request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
            $result_data=json_decode($request,true);

            //google recaptcha result_data格式如下：
            // (
            //     [success] => 1
            //     [challenge_ts] => 2022-04-06T08:31:34Z
            //     [hostname] => www.furuide.com
            //     [score] => 0.9
            //     [action] => verify
            // )

	        if($result_data['success'] && $result_data['score']>0.5 ){

                $this->contact_us_check_send_mail();
            }else{
                // muki_printr('驗證異常');
                // Redirect  page after 3 sec
                // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/ontact'; },3000);</script>";

                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check']['validation_exception'];
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/contact");
            }
        }
        exit;
    }

    public function contact_us_check_send_mail()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 若啟用黑名單則阻擋黑名單
        $system_status = $this->common->get_data_f1('content','system_conf',"code = 'SYSTEM_STATUS'");   
        $system_status = json_decode($system_status,TRUE);

        if(isset($system_status['black_list']) AND $system_status['black_list']==1){
            $black_email= isset($this->data['black_list']['email'])? $this->data['black_list']['email']: array();
            $black_ip= isset($this->data['black_list']['ip'])? $this->data['black_list']['ip']: array();
            if(in_array($post_data['email'],$black_email) OR in_array($this->input->ip_address(),$black_ip)){

                $unset_data = array('recaptcha_token','g-recaptcha-response');
                $input_data = muki_data_arrange($post_data,array(),$unset_data);

                $table_name= 'admin_black_list';
                $res= $this->db->select('id,email,ip')->from($table_name)->where('email =',$post_data['email'])->or_where('ip =',$this->input->ip_address())
                        ->order_by('create_time','ASC')->get()->result_array();
                foreach($res as $key => $black){

                    if($key==0){
                        // 修改最早建立的
                        $data = array(
                            'filed_data' => array(
                                'email' => $post_data['email'],
                                'ip' => $this->input->ip_address(),
                                'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                                'modify_time' => date('Y-m-d H:i:s'),
                                'modifier' => 'system_auto'
                            ),
                            'cond' => array('id' => $black['id'])
                        );
                        $this->common->command('update', $table_name, $data);
                    } elseif($black['email']!='' AND $black['email']!=$post_data['email']){
                        $data = array(
                            'filed_data' => array(
                                'ip' => $this->input->ip_address(),
                                'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                                'modify_time' => date('Y-m-d H:i:s'),
                                'modifier' => 'system_auto'
                            ),
                            'cond' => array('id' => $black['id'])
                        );
                        $this->common->command('update', $table_name, $data);  
                    } elseif($black['ip']!='' AND $black['ip']!=$this->input->ip_address()){
                        $data = array(
                            'filed_data' => array(
                                'email' => $post_data['email'],
                                'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                                'modify_time' => date('Y-m-d H:i:s'),
                                'modifier' => 'system_auto'
                            ),
                            'cond' => array('id' => $black['id'])
                        );
                        $this->common->command('update', $table_name, $data);   
                    } else { 
                        //刪除重複資料
                        $data = array(
                            'filed_data' => array(),
                            'cond'       => array('id' => $black['id']),
                        );

                        // 資料刪除
                        $this->common->command('delete', $table_name, $data);
                    }
                }

                // 跳出驗證異常視窗
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check_send_mail']['contact_failed'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect("/");

            }

        } 

        if(isset($system_status['mailchimp']) AND $system_status['mailchimp']==1){
            $this->load->library('mailchimp');
            $member = [
                "email_address" => $post_data['email'],
                "name" => $post_data['username']
            ];

            $res = $this->mailchimp->add_list_member($member);
            // 如果有錯誤則寫入會員內容
            if($res['status_code']<0){
                $member_content = $res['message'];
            }
        }

        //==================未開啟黑名單或並非黑名單成員執行後續動作===========================

        //會員model
        $this->load->model('website_member_model');
        //找出會員編號，否則建立會員
        $search_data = array(
            'phone' => $post_data['tel'],
            'email' => $post_data['email']
        );
        $res = $this->website_member_model->get_member_data($search_data);
        $member_number = "";
        if ($res['num_rows'] > 0) {
            $member_number = $res['result_data']['member_number'];
        } else {
            //取得目前會員編號最大值
            $max_member_number = $this->common->get_data_f1('max(member_number)', 'member_list');
            $member_number = ($max_member_number == '' ? 1 : $max_member_number + 1);
            //建立會員
            $filed_data = array(
                'member_number' => $member_number,
                'member_name' => $post_data['username'],
                'email' => $post_data['email'],
                'phone' => $post_data['tel'],
                'company' => $post_data['company'],
                'content' => isset($member_content)? $member_content: '',
                'status' => 1,
                'modifier' => '前台註冊',
                'create_time' => date('Y-m-d H:i:s')
            );
            $res = $this->website_member_model->insert_member_data($filed_data);
        }

        //寫入洽詢主表
        $filed_data = array(
            'connection_number' => date("YmdHis" . rand(1, 999)),
            'contact_person_number' => $member_number,
            'connection_item' => '',
            'contact_person_name' => $post_data['username'],
            'contact_person_email' => $post_data['email'],
            'contact_person_phone' => $post_data['tel'],
            'contact_person_fax' => '',
            'company' => $post_data['company'],
            'content'=> $post_data['content'],
            'subject'=> $post_data['subject'],
            'company_url' => '',
            'zip_code' => '',
            'city_name' => '',
            'area_name' => '',
            'addres' => '',
            'industry_id' => '',
            'material' => '',
            'surface_treatment' => '',
            'special_comment' =>'',
            'connection_date' => date('Y-m-d H:i:s'),
            'inquire_status' => 0
        );
        $res = $this->website_model->insert_connection_list_data($filed_data);
        $connection_id = $res['value'];

        $send_data=array(
            'name'=>$post_data['username'],
            'email'=>$post_data['email'],
            'company'=>$post_data['company'],
            'tel'=>$post_data['tel'],
            'create_time'=>date("Y-m-d H:i:s"),
            'subject'=>$post_data['subject']
        );
        $res = $this->email_message->contact_us_notice($send_data, $post_data['content']);
        // 如果有回傳執行錯誤訊息, 則
        if(!empty($res)){
            $errorCode = 'MAIL_SEND_ERROR';
            $errorMessage = $res;
            $relatedInfo = "系統 SMTP 發信失敗，郵件未成功發送。請檢查 SMTP 設定（位於 application\config\common\config.php）或 Email_message 類別（位於 application\libraries\auto_message\Email_message.php）是否配置正確。";
            $this->logError($errorCode, $errorMessage, $relatedInfo);
        }

        // 統一處理輸入資料，防止telegram訊息結構不被破壞
        $processed_data = [
            'subject' => htmlspecialchars($post_data['subject'], ENT_QUOTES, 'UTF-8'),
            'content' => htmlspecialchars($post_data['content'], ENT_QUOTES, 'UTF-8'),
            'username' => htmlspecialchars($post_data['username'], ENT_QUOTES, 'UTF-8'),
            'company' => htmlspecialchars($post_data['company'], ENT_QUOTES, 'UTF-8'),
            'tel' => htmlspecialchars($post_data['tel'], ENT_QUOTES, 'UTF-8'),
            'email' => htmlspecialchars($post_data['email'], ENT_QUOTES, 'UTF-8'),
        ];

        $telegram_notify = $this->config->item('telegram');
        $sys_name = $this->config->item('sys_name');
        $cms_url = base_url().'cms_connection/connection_list_edit/'.$connection_id;
        $notify_message = "
        <b>{$sys_name} 您有新的[聯絡我們]訊息：</b>\n
        信件主旨：{$processed_data['subject']}\n
        信件內容：{$processed_data['content']}\n
        \n
        客戶姓名：{$processed_data['username']}\n
        公司名稱：{$processed_data['company']}\n
        聯絡電話：{$processed_data['tel']}\n
        電子信箱：\n 
        {$processed_data['email']}\n   
        \n 
        您可以<a href='{$cms_url}'>進入後台</a>確認訊息。
        ";

        $res = $this->sendTelegramMessage($telegram_notify['contact_form'],$notify_message);

        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check_send_mail']['contact_successfully'];
        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/");
  
    }

}
