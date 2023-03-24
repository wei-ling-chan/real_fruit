<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Mailchimp - 常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      SL LIN
 */
/** Mailchimp root directory */
require_once APPPATH . 'third_party\mailchimp\autoload.php';

class Mailchimp extends CI_Model{

    protected $CI;
    private $mailchimp;

    protected $apiKey         = 'a144813aa8754afc2e99c53fab6d123b-us21';         //API 金鑰
    protected $server         = 'us21';                                          //API 請求的主機名稱
    protected $list_id        = 'daa38f23d6';                                    //觀眾類表ID

    //初始化
    public function __construct()
    {
        
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();

        $this->mailchimp = new \MailchimpMarketing\ApiClient();
        $this->mailchimp->setConfig([
            'apiKey' => $this->apiKey,
            'server' => $this->server
        ]);
    }

    //新增訂閱者
    //$member = ['email_address'=>訂閱郵件,'FNAME'=>訂閱者名,'LNAME'=>訂閱者姓 ]
    public function add_list_member($member){

        try {
            
            //比對既有訂閱者電子信箱, 已訂閱則跳過
            $res = $this->get_list_member();
            $exist_member = isset($res['data'])? $res['data']: '';

            if(is_array($exist_member) ){
                foreach($exist_member as $val){
                    $exist_email[]= $val['email_address'];
                }
                if(in_array($member['email_address'], $exist_email)){
                    $result_data = [
                        'status_code' => 300,
                        'message' => "訂閱信箱已存在: ".$member['email_address'],
                    ];
                    return $result_data;                    
                }
            }

            $response = $this->mailchimp->lists->addListMember($this->list_id, [
                "email_address" => $member['email_address'],
                "status" => "subscribed",
                "merge_fields" => [
                  "FNAME" => $member['FNAME'],
                  "LNAME" => $member['LNAME']
                ]
            ]);
            $result_data = [
                'status_code' => 200,
                'message' => "新增訂閱者資料成功",
            ];
            return $result_data;

        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        } 
    }

    //更新訂閱者
    /* 
        "email_address" => $member['email_address'],
        "status" => "subscribed",
        "merge_fields" => [
            "FNAME" => $FNAME,
            "LNAME" => $LNAME
        ]
    */
    public function update_list_member($member){

        try {            
            $response = $this->mailchimp->lists->updateListMember($this->list_id, 
                md5(strtolower($member['email_address'])), 
                array(
                    'status' =>$member['status'],
                    'merge_fields' => array(
                        'FNAME' => $member['merge_fields']['FNAME'],
                        'LNAME' => $member['merge_fields']['LNAME']
                    )
                )
            );            

            $result_data = [
                'status_code' => 200,
                'message' => "更新訂閱者資料成功!",
            ];
            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        } 
    }

    //刪除訂閱者(會刪除該客戶資料, 若希望保留客戶資料請改用updateListMember將狀態改為unsubscribed)
    public function delete_list_member($mail){

        try {            
            $response = $this->mailchimp->lists->deleteListMember($this->list_id, $mail);
            $result_data = [
                'status_code' => 200,
                'message' => "刪除訂閱者資料成功",
            ];
            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        } 
    }



    //取得已訂閱的電子郵件列表
    public function get_list_member($id='',$status=''){

        try {
            // 列出帳戶中的所有清單
            $response = $this->mailchimp->lists->getListMembersInfo($this->list_id);
            // 解析出物件值
            $members = $this->trans_obj_to_arr($response);
            $members = $members['members'];
            
            $member_list= array();

            // 取出主要資訊
            foreach($members as $member){

                if($status!='' && $status!=$member['status']){
                    continue;
                }
                // 有指定id則跳過不匹配的資料
                if($id!='' && $id!=$member['id']){
                    continue;
                }

                $member_list[] = array(
                    "id" => $member['id'],
                    "email_address" => $member['email_address'],
                    "merge_fields" =>[
                        "FNAME" => $member['merge_fields']['FNAME'],
                        "LNAME" => $member['merge_fields']['LNAME']
                    ],
                    "full_name" => $member['full_name'],
                    "status" => $member['status'],
                    "avg_open_rate" => $member['stats']['avg_open_rate'],
                    "timestamp_opt" => $member['timestamp_opt'],
                    "last_changed" => $member['last_changed']
                );
            }

            $result_data = [
                'status_code' => 200,
                'message' => "成功取得已訂閱的電子郵件列表",
                'data' => $member_list
            ];

            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        } 

    }

    //取得訂閱者的設定及內容
    public function get_subscribe_info($mail){
        try {
            $subscriber_hash = md5(strtolower($mail));
            $return_data = $this->trans_obj_to_arr($this->mailchimp->lists->getListMember($this->list_id, $subscriber_hash));        


            // echo '<pre>', print_r($return_data , true), '</pre>';exit;


            return $return_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }
    }
    

    // 整理由Mailchimp取得的subscribe_info(member)的值
    public function arrange_subscribe_info($subscribe_info){
        if(empty($subscribe_info)){
            return;
        }

        foreach($subscribe_info as $value){

            // 調整日期時間格式
            $timestamp_opt = $this->datetime_formatting($value['timestamp_opt']);
            $last_changed = $this->datetime_formatting($value['last_changed']);

            $table_list[]= [
                "id" => $value['id'],
                "email_address" => $value['email_address'],
                "full_name" => $value['full_name'],
                "merge_fields" => [
                    'FNAME' => $value['merge_fields']['FNAME'],
                    'LNAME' => $value['merge_fields']['LNAME'],
                ],
                'status'=> $this->get_status_phrase('subscribe', $value['status']),
                'avg_open_rate'=>isset($value['avg_open_rate'])? intval($value['avg_open_rate'] * 100).' %' : '-',
                "timestamp_opt" => $timestamp_opt,
                "last_changed" => $last_changed
            ];
        }
        return $table_list;

    }


    //取得電子報設定及內容
    public function get_campaign_info($campaign_id){
        try {
            $settings = $this->trans_obj_to_arr($this->mailchimp->campaigns->get($campaign_id));
            $content = $this->trans_obj_to_arr($this->mailchimp->campaigns->getContent($campaign_id));
        
            $return_data = array_merge($settings, array('content'=>$content['html']));

            return $return_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }
    }
    
    // 整理由Mailchimp取得的campaign_info的值
    public function arrange_campaign_info($campaign_info){
        if(empty($campaign_info)){
            return;
        }

        foreach($campaign_info as $value){

            // 調整日期時間格式
            $create_time = $this->datetime_formatting($value['create_time']);
            $send_time = $this->datetime_formatting($value['send_time']);

            $table_list[]= [
                'id'=>$value['id'],
                'web_id'=>$value['web_id'],
                'create_time'=>$create_time,
                'send_time'=>$send_time,

                'archive_url'=>$value['archive_url'],
                'status'=> $this->get_status_phrase('campaign', $value['status']),
                'emails_sent'=> isset($value['emails_sent'])? $value['emails_sent']: 0,
                'success_sent' => (isset($value['report_summary']['open_rate']) 
                    && isset($value['report_summary']['unique_opens']) 
                    && intval($value['report_summary']['open_rate'])>0)? 
                    round($value['report_summary']['unique_opens'] / $value['report_summary']['open_rate'],0) : 0,
                'subject_line'=>isset($value['settings']['subject_line'])? $value['settings']['subject_line']: '',
                'title'=>isset($value['settings']['title'])? $value['settings']['title']: '',
                'from_name'=>isset($value['settings']['from_name'])? $value['settings']['from_name']: '',
                'reply_to'=>isset($value['settings']['reply_to'])? $value['settings']['reply_to']: '',

                'unique_opens'=>isset($value['report_summary']['unique_opens'])? $value['report_summary']['unique_opens']: '-',
                'open_rate'=>isset($value['report_summary']['open_rate'])? intval($value['report_summary']['open_rate'] * 100).' %' : '-',
                'content'=>isset($value['content'])? $value['content']: ''
            ];
        }
        return $table_list;

    }

    //初始化campaign_info
    public function init_campaign_info(){
        return [
            'id'=>'',
            'web_id'=>'',
            'create_time'=>'',
            'send_time'=>'',
            'archive_url'=>'',
            'status'=> '',
            'emails_sent'=> '',
            'success_sent' => '',
            'subject_line'=> '',
            'title'=> '',
            'from_name'=> '',
            'reply_to'=> '',
            'unique_opens'=> '',
            'open_rate'=> '',
            'content'=> ''
        ];
    }

    //初始化subscribe_info
    public function init_subscribe_info(){
        return [
            'id'=>'',
            'email_address'=>'',
            'status'=> '',
            'merge_fields' =>[
                'FNAME'=>'',
                'LNAME'=>'',
            ],
            'avg_open_rate' => '',
            'timestamp_opt'=> '',
            'last_changed'=> '',
        ];
    }


    //建立電子報內容
    public function create_campaign($input_data=''){
        try {

            if(empty($input_data)){
                $result_data = [
                    'status_code' => -400,
                    'message' => "缺乏建立電子報的內容!"
                ];
                return $result_data;
            }

            $settings= array('subject_line','title','from_name','reply_to');

            // 目前版本似乎只能先創活動再編輯內容
            $response = $this->mailchimp->campaigns->create(['type'=>'regular']);

            // 解析出建立的物件值
            $campaign = get_object_vars($response);


            $email_footer = $this->mail_footer();
            $full_content = $input_data['content'].$email_footer;
            $input_data['content'] = $full_content;

            // 將建立的內容以更新的方式帶入
            $result_data = $this->update_campaign($campaign['id'],$input_data);
            // echo '<pre>', print_r($result_data , true), '</pre>';
            return $result_data;            
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }        
    }

    // 更新電子報活動內容
    public function update_campaign($campaign_id, $input_data=''){
        try {

            if(empty($input_data)){
                $result_data = [
                    'status_code' => -400,
                    'message' => "缺乏更新內容!"
                ];
                return $result_data;
            }

            // 主題(subject_line)、活動名稱(title)、寄件人名稱(from_name)、寄件人信箱(reply_to)
            $settings= array('subject_line','title','from_name','reply_to');

            // 填入要修改Campaign的廣告活動設定值
            foreach($settings as $val){
                if(isset($input_data[$val]) && !empty($input_data[$val])){
                    $campaign_data['settings'][$val] = $input_data[$val];
                }
            }

            // 更新Campaign設定
            $response = $this->mailchimp->campaigns->update($campaign_id, $campaign_data);
            $message = '已完成更新Campaign設定';

            if(isset($input_data['content']) && !empty($input_data['content'])){
                // 處理內容中的URL
                // 使用正則表達式來搜尋img的src屬性及網址
                $pattern = '/(src=")(\/[a-zA-Z0-9\/_\-\.]+)(")/';
                // 將其中的URI替換成包含base_url的URL
                $base_url = substr(base_url(),0,-1);
                $replace = 'src="'.$base_url.'$2"';
                $new_content = preg_replace($pattern, $replace, $input_data['content']);

                $response = $this->mailchimp->campaigns->setContent($campaign_id, [
                    "html" => $new_content
                ]);
                $message = $message."、Campaign內容";
            }

            $result_data = [
                'status_code' => 200,
                'message' => $message,
            ];
            // echo '<pre>', print_r($response , true), '</pre>';
            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }
    }

    // 刪除電子報活動內容
    public function delete_campaign($campaign_id){
        try {
            if(empty($campaign_id)){
                $result_data = [
                    'status_code' => -400,
                    'message' => "尚未選擇待刪的電子報活動!"
                ];
                return $result_data;
            }
            // 不論是單筆/多筆都轉換為陣列
            if(!is_array($campaign_id)){
                $delete_arr[] = $campaign_id;
            } else{
                $delete_arr = $campaign_id;
            }

            foreach($delete_arr as $item){
                $this->mailchimp->campaigns->remove($item);
            }

            $result_data = [
                'status_code' => 200,
                'message' => "成功刪除電子報活動",
            ];
            // echo '<pre>', print_r($response , true), '</pre>';
            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }        
    }


    //取得已建立的電子報
    public function get_all_campaigns(){
        try {

            // 列出所有活動
            $campaigns = $this->mailchimp->campaigns->list();
            // 物件格式轉換為陣列
            $campaign_data = $this->trans_obj_to_arr($campaigns);

            $result_data = [
                'status_code' => 200,
                'message' => "成功取得電子報資訊",
                'data' => $campaign_data['campaigns']
            ];

            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }        
    }

    // 發送郵件給所有訂閱者
    public function send_edm($campaign_id){
        try {

            $message = '';
            $status_code = 0;

            $response = $this->mailchimp->campaigns->get($campaign_id);
            $campaign = get_object_vars($response);
            $campaign_set = get_object_vars($campaign['settings']);

            // 缺信件設定內容
            if(empty($campaign_set['subject_line']) || empty($campaign_set['from_name']) || empty($campaign_set['reply_to'])){

                $status_code= -400;
                $error_message = [
                    "subject_line"=> '缺乏信件標題',
                    "from_name"=> '缺乏寄件者名稱',
                    "reply_to"=> '缺乏寄件者郵件信箱',                    
                ];

                foreach($error_message as $key => $val){
                    if(empty($campaign_set[$key])){
                        $message = $message==''? $val: $message.', '.$val;
                    }
                }                
            } else{
                $response = $this->mailchimp->campaigns->send($campaign_id);
                $status_code= 200;
                $message= "發送郵件成功!";
            }

            $result_data = [
                'status_code' => $status_code,
                'message' => $message
            ];

            return $result_data;
        } catch (GuzzleHttp\Exception\ClientException $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        }
    }


    // =======================================================================

    private function mail_footer(){

		$content = '＊ 此信件為系統發出信件，請勿直接回覆，感謝您的配合！＊';

		$data = array(
			'content' => $content,
		);

		return $this->load->view("email/edm_footer.html", $data, true);
    }


    // 將物件格式的回傳資料轉回陣列
    private function trans_obj_to_arr($data){
        // 將物件轉換成JSON格式
        $json = json_encode($data);
        // 將JSON格式轉換成array
        $result_data = json_decode($json, true);

        return $result_data;       
    }

    /*
    campaign
    save：此為活動的預設狀態，表示該活動已儲存為草稿，但尚未發佈。
    paused：此表示已經發佈的活動被暫停。
    schedule：此表示已經發佈的活動已經被排程，但是尚未寄送。
    sent：此表示活動已經成功寄送。
    sending：此表示活動正在寄送中。

    subscribe
    subscribed：成员已成功订阅该列表并接收您发送的电子邮件。
    unsubscribed：成员已从该列表中取消订阅，不会再接收您发送的电子邮件。
    cleaned：此状态表示邮件已发送失败，多次尝试后，您的邮件被退回并且成员已被删除。
    pending：该成员正在等待确认其电子邮件地址。这通常是由于他们在订阅后需要单击确认链接或填写其他信息。
    transactional：表示这个成员是为某些Transactional Emails而注册的，而不是由订阅表单或导入添加的。
    */
    //取得狀態的片語
    private function get_status_phrase($type, $status){
        $status_code = [ 
            'campaign' => [
                'save' => '已儲存為草稿 (未發佈)',
                'paused' => '暫停中 (已發佈)',
                'schedule' => '已經排程 (尚未寄送)',
                'sent' => '已經成功寄送',
                'sending' => '正在寄送中'
            ],
            'subscribe' => [
                'subscribed' => '訂閱中',
                'unsubscribed' => '已取消訂閱',
                'cleaned' => '已系統消除(多次郵寄失敗)',
                'pending' => '認證郵件中',
                'transactional' => '營銷郵件'
            ],
        ]
        
        
        ;
        return isset($status_code[$type][$status]) ? $status_code[$type][$status]: '未知';
    }

    // 處理錯誤訊息
    private function return_error(GuzzleHttp\Exception\ClientException $e){
        $result_data = [
            'status_code' => -500,
            'message' => "電子報處理發生錯誤, 請聯繫管理員, 錯誤訊息：". $e->getResponse()->getBody()->getContents()
        ];

        // 開發偵錯用, 將錯誤直接印在HTML畫面
        // echo '<pre>' . var_export($e->getResponse()->getBody()->getContents()).'</pre>';
        // $errors[] = $e->getMessage();

        return $result_data;        
    }

    // 設定日期時間格式
    private function datetime_formatting($dateString){
        if($dateString==''){
            return '';
        }

        // 原格式為 '2023-03-09T02:33:59+00:00', +00:00時區, 變更時區為台北+08:00
        $dateTime = new DateTime($dateString);
        $dateTime->setTimezone(new DateTimeZone('Asia/Taipei'));

        return $dateTime->format('Y-m-d H:i:s');
    }

}


