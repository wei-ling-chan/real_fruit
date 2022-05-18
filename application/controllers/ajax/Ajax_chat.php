<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Ajax_chat extends AJAX_Controller {

    public function __construct()
    {
        parent::__construct();

        $this->is_debug = 1;

        $phrase_list = $this->config->item('phrase');
        $this->upload_path = $phrase_list['upload_path'];           // 定義預設上傳路徑
        $this->upload_dir_list = $phrase_list['upload_dir_list'];   // 定義上傳資料夾列表
        $this->pic_size_list = $phrase_list['pic_size_list'];       // 定義圖片尺寸列表
    }

/**
 * 取得聊聊連絡人清單
 */
    public function get_chat_list()
    {
        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        $result = 0;
        $result_data = array();

        if(isset($_SESSION['member_info'])){
            // 載入 model
            $this->load->model('chat_model');

            $member_id = $_SESSION['member_info']['id'];
            $database_id = isset($post_data['database_id'])?$post_data['database_id']:'';
            $database_name = isset($post_data['database_name'])?$post_data['database_name']:'';
            $keyword = isset($post_data['keyword'])?$post_data['keyword']:'';
            $read_status = isset($post_data['read_status'])?$post_data['read_status']:1;
            $read_status = $read_status == 1?'':0; //顯示全部

            //取得會員聊聊資料
            $chat_list = array();
            $search_data = array('member_id' => $member_id, 'database_id' => $database_id, 'database_name' => $database_name, 'keyword' => $keyword, 'read_status' => $read_status);
            $res = $this->chat_model->get_member_chat_data($search_data);
            if($res['num_rows'] > 0){
                foreach ($res['result_data'] as $key => $value) {
                    switch ($value['database_name']) {
                        case 'member_list':
                            if(strstr($value['pic'], 'http')){
                                $value['pic_src'] = $value['pic'];
                            }
                        break;

                        default:
                            $value['pic_src'] = '';
                            break;
                    }

                    $chat_list[$value['database_name']][$value['database_id']] = $value;
                }
            }
            //取出不存在於聊聊資料表內的對象資料
            else{
                //對象: 會員
                if($database_name == 'member_list' && $database_id != '' && $database_id != 0){
                    // 載入 model
                    $this->load->model('website_member_model');

                    $search_data = array('id' => $database_id);
                    $res = $this->website_member_model->get_member_data($search_data);
                    if($res['num_rows'] > 0){
                        $member_data = $res['result_data'];

                        $value = array('id' => 0, 'read_status' => 1, 'last_read_time' => date('Y-m-d H:i:s'), 'database_name' => $database_name, 'chat_name' => '');
                        $value['database_id'] = $member_data['id'];
                        $value['chat_account'] = $member_data['account'];
                        $value['chat_name'] = $member_data['member_name'];
                        $value['pic'] = $member_data['pic'];
                        if(strstr($value['pic'], 'http')){
                            $value['pic_src'] = $value['pic'];
                        }
                        //放入顯示排頭的暫存陣列
                        if(!isset($chat_list[$value['database_name']][$value['database_id']])){
                            $first_chat_info = $value;
                        }
                        else{
                            $first_chat_info = $chat_list[$value['database_name']][$value['database_id']];
                            unset($chat_list[$value['database_name']][$value['database_id']]);
                        }
                    }
                }
            }

            $result = 1;
            //根據最後讀取時間排序
            if(count($chat_list) > 0){
                $chat_data = array();
                foreach ($chat_list as $key1 => $val1) {
                    foreach ($val1 as $key2 => $val2) {
                        $chat_data[strtotime($val2['last_read_time'])][] = $val2;
                    }
                }
                krsort($chat_data);

                foreach ($chat_data as $key1 => $val1) {
                    foreach ($val1 as $key2 => $val2) {
                        $result_data[] = $val2;
                    }
                }
                //插入排頭的陣列
                if(isset($first_chat_info)){
                    array_unshift($result_data, $first_chat_info);
                }
            }
            else if(isset($first_chat_info)){
                $result_data[] = $first_chat_info;
            }
        }

        // 紀錄回應資料
        $this->data['response_data']['result'] = $result;
        $this->data['response_data']['result_data'] = $result_data;

        // 回傳回應資料
        ob_clean();
        echo json_encode($this->data['response_data']);
    }

/**
 * 取得聊聊訊息內容
 */
    public function get_chat_content()
    {
        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        $result = 0;
        $result_data = array();

        if(isset($_SESSION['member_info'])){
            // 載入 model
            $this->load->model('chat_model');

            $member_id = $_SESSION['member_info']['id'];

            $chat_detail = array();
            $search_data = array('chat_id' => $post_data['chat_id']);
            $res = $this->chat_model->get_chat_content_data($search_data);
            $delete_id = array();
            if($res['num_rows'] > 0){
                foreach ($res['result_data'] as $key => $value) {
                    switch ($value['ask_database_name']) {
                        case 'member_list':
                            if(strstr($value['ask_pic'], 'http')){
                                $value['ask_pic_src'] = $value['ask_pic'];
                            }
                            else{
                                $value['ask_pic_src'] = ($value['ask_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['member_pic']}/{$value['ask_pic']}" : '/assets/images-m/profile/headshot.jpg';
                            }
                            break;

                        default:
                            $value['ask_pic_src'] = '';
                            break;
                    }

                    switch ($value['reply_database_name']) {
                        case 'member_list':
                            if(strstr($value['reply_pic'], 'http')){
                                $value['reply_pic_src'] = $value['reply_pic'];
                            }
                            else{
                                $value['reply_pic_src'] = ($value['reply_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['member_pic']}/{$value['reply_pic']}" : '/assets/images-m/profile/headshot.jpg';
                            }
                            break;

                        default:
                            $value['reply_pic_src'] = '';
                            break;
                    }

                    //對話類型為圖片
                    if($value['content_type'] == 2){
                        $value['content'] = ($value['content'] != '') ? "{$this->upload_path}/{$this->pic_size_list['chat_pic']}/{$value['content']}" : '';

                        if($value['content'] != ''){
                            $value['content'] = '<img src="'.$value['content'].'">';
                        }
                    }

                    //定義回應與接收資料
                    $value['send_info'] = array(
                        'chat_account' => $value['ask_account'],
                        'database_id' => $value['ask_database_id'],
                        'chat_name' => $value['ask_name'],
                        'pic' => $value['ask_pic'],
                        'pic_src' => $value['ask_pic_src'],
                    );
                    $value['receive_info'] = array(
                        'chat_account' => $value['reply_account'],
                        'database_id' => $value['reply_database_id'],
                        'chat_name' => $value['reply_name'],
                        'pic' => $value['reply_pic'],
                        'pic_src' => $value['reply_pic_src'],
                    );
                    //目前檢視的為回應方，則反轉顯示方向
                    $is_reverse = 0;
                    if($member_id == $value['reply_database_id'] && $value['reply_database_name'] == 'member_list'){
                        $is_reverse = 1;
                    }
                    if($is_reverse == 1){
                        $value['target_type'] = $value['target_type'] == 1?2:1;

                        $value['send_info'] = array(
                            'chat_account' => $value['reply_account'],
                            'database_id' => $value['reply_database_id'],
                            'chat_name' => $value['reply_name'],
                            'pic' => $value['reply_pic'],
                            'pic_src' => $value['reply_pic_src'],
                        );
                        $value['receive_info'] = array(
                            'chat_account' => $value['ask_account'],
                            'database_id' => $value['ask_database_id'],
                            'chat_name' => $value['ask_name'],
                            'pic' => $value['ask_pic'],
                            'pic_src' => $value['ask_pic_src'],
                        );
                    }
                    $value['is_reverse'] = $is_reverse;

                    //顯示位置
                    $value['position'] = $value['target_type'] == 1?'right':'left';

                    //時間
                    $value['time'] = date('Y.m.d H:i', strtotime($value['create_time']));

                    $chat_detail[] = $value;
                }
            }

            $result = 1;
            $result_data = $chat_detail;
        }

        // 紀錄回應資料
        $this->data['response_data']['result'] = $result;
        $this->data['response_data']['result_data'] = $result_data;

        // 回傳回應資料
        echo json_encode($this->data['response_data']);
    }

/**
 * 儲存聊聊訊息資料
 */
    public function save_chat_detail_data()
    {
        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        $result = 0;
        $result_data = array();

        // 載入 model
        $this->load->model('chat_model');

        if($post_data['chat_id'] == 0){
            $ask_database_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:0;
            $reply_database_id = isset($post_data['chat_data']['database_id'])?$post_data['chat_data']['database_id']:0;
            $reply_database_name = isset($post_data['chat_data']['database_name'])?$post_data['chat_data']['database_name']:'system';

            // 整理輸入資料
            $input_data = array(
                'ask_database_id'      => $ask_database_id,
                'ask_database_name'    => 'member_list',
                'reply_database_id'    => $reply_database_id,
                'reply_database_name'  => $reply_database_name,
                'ask_last_read_time'   => date('Y-m-d H:i:s'),
                'reply_last_read_time' => '0000-00-00 00:00:00',
                'ask_status'           => 1,
                'reply_status'         => 0,
                'status'               => 1,
                'create_time'          => date('Y-m-d H:i:s'),
                'modifier'             => ''
            );
            $res = $this->chat_model->insert_chat_data($input_data);
            if($res['result']){
                $chat_id = $res['value'];
            }
        }
        else{
            $chat_id = $post_data['chat_id'];
        }

        //對話類型為圖片
        if($post_data['content_type'] == 2){
            $thumb_dir = "./{$this->upload_path}/{$this->pic_size_list['chat_pic']}/";
            copy('assets/uploads/ori/'.$post_data['content'], $thumb_dir.$post_data['content']);
        }

        // 整理輸入資料
        $input_data = array(
            'chat_id'      => $chat_id,
            'target_type'  => $post_data['target_type'],
            'content_type' => $post_data['content_type'],
            'content'      => $post_data['content'],
            'status'       => 1,
            'create_time'  => $post_data['create_time'] != ''?$post_data['create_time']:date('Y-m-d H:i:s'),
            'modifier'     => ''
        );
        $res = $this->chat_model->insert_chat_detail_data($input_data);
        if($res['result']){
            $chat_detail_id = $res['value'];

            //取得聊聊資料
            $search_data = array('chat_id' => $chat_id);
            $chat_res = $this->chat_model->get_chat_content_data($search_data, 'SINGLE');
            $chat_info = $chat_res['result_data'];

            // 整理輸入資料
            $input_data = array(
                'ask_status'         => 1,
                'reply_status'       => 0,
                'ask_last_read_time' => date('Y-m-d H:i:s'),
                'modify_time'        => date('Y-m-d H:i:s'),
                'modifier'           => ''
            );
            if($post_data['target_type'] == 2){
                $input_data = array(
                    'ask_status'           => 0,
                    'reply_status'         => 1,
                    'reply_last_read_time' => date('Y-m-d H:i:s'),
                    'modify_time'          => date('Y-m-d H:i:s'),
                    'modifier'             => ''
                );
            }
            $cond = array('id' => $chat_id);
            $res = $this->chat_model->update_chat_data($input_data, $cond);

            //整理發送資訊
            $is_notice = 0;
            $notice_send_id = 0;
            $notice_send_name = '';
            $notice_receive_id = 0;
            $notice_receive_name = '';
            //接收對象不為客服
            if($reply_database_name != 'system'){
                //若原先訊息為已讀狀態
                if($post_data['target_type'] == 1 && $chat_info['reply_status'] == 2){
                    $is_notice = 1;
                    $notice_send_id = $chat_info['ask_database_id'];
                    $notice_send_name = $chat_info['ask_name'];
                    $notice_receive_id = $chat_info['reply_database_id'];
                    $notice_receive_name = $chat_info['reply_name'];
                }
                else if($post_data['target_type'] == 2 && $chat_info['ask_status'] == 2){
                    $is_notice = 1;
                    $notice_send_id = $chat_info['reply_database_id'];
                    $notice_send_name = $chat_info['reply_name'];
                    $notice_receive_id = $chat_info['ask_database_id'];
                    $notice_receive_name = $chat_info['ask_name'];
                }
            }

            /*//發送通知
            if($is_notice == 1){
                $this->load->model('notice_model');

                //新增訊息
                $notice_data = array(
                    'type' => 'chat_unread',
                    'member_id' => $notice_receive_id,
                    'member_name' => $notice_receive_name,
                    'source' => $notice_send_name,
                );
                $this->notice_model->insert_notice_data($notice_data,'未讀通知');
            }*/

            $result = 1;
            $result_data = array(
                'chat_id' => $chat_id,
                'chat_detail_id' => $chat_detail_id
            );
        }

        // 紀錄回應資料
        $this->data['response_data']['result'] = $result;
        $this->data['response_data']['result_data'] = $result_data;

        // 回傳回應資料
        echo json_encode($this->data['response_data']);
    }

/**
 * 設定聊聊已讀狀態
 */
    public function set_chat_read_status()
    {
        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        if(isset($_SESSION['member_info'])){
            // 載入 model
            $this->load->model('chat_model');

            $member_id = $_SESSION['member_info']['id'];

            // 整理輸入資料
            $input_data = array(
                'ask_status'         => 2,
                'ask_last_read_time' => date('Y-m-d H:i:s'),
                'modify_time'        => date('Y-m-d H:i:s'),
                'modifier'           => ''
            );
            if($post_data['is_reverse'] == 1){
                $input_data = array(
                    'reply_status'         => 2,
                    'reply_last_read_time' => date('Y-m-d H:i:s'),
                    'modify_time'          => date('Y-m-d H:i:s'),
                    'modifier'             => ''
                );
            }
            $cond = array('id' => $post_data['chat_id']);
            $res = $this->chat_model->update_chat_data($input_data, $cond);
        }
    }

/**
 * 取得聊聊未讀狀態
 */
    public function get_chat_unread_status()
    {
        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        $result = 0;
        $result_data = array();

        if(isset($_SESSION['member_info'])){
            // 載入 model
            $this->load->model('chat_model');

            $member_id = $_SESSION['member_info']['id'];

            //取得會員聊聊資料
            $unread_list = array();
            $search_data = array('member_id' => $member_id);
            $res = $this->chat_model->get_member_chat_data($search_data);
            if($res['num_rows'] > 0){
                foreach ($res['result_data'] as $key => $value) {
                    if($value['database_name'] != 'system' && $value['database_id'] != 0){
                        if($value['read_status'] == 0){
                            if($value['target_type'] == 1 && $value['reply_status'] == 0){
                                $result++;
                                $unread_list[$value['database_name']][$value['database_id']] = $value;
                            }
                            else if($value['target_type'] == 2 && $value['ask_status'] == 0){
                                $result++;
                                $unread_list[$value['database_name']][$value['database_id']] = $value;
                            }
                        }
                    }
                }
            }
            $result_data = $unread_list;
        }

        // 紀錄回應資料
        $this->data['response_data']['result'] = $result;
        $this->data['response_data']['result_data'] = $result_data;

        // 回傳回應資料
        echo json_encode($this->data['response_data']);
    }

    public function auto_chat_notice()
    {
        //載入通知 library
        $this->load->library('notice');

        // 一次處理100筆訊息發送
        $this->notice->notice_fcm(100);
    }

}