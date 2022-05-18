<?php if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Notice_model extends CI_Model
{
    public function __construct()
    {
        // 呼叫模型(Model)的建構函數
        parent::__construct();

        // 取得片語集資料
        $this->phrase_list = $this->config->item('phrase');
        $this->upload_path     = $this->phrase_list['upload_path']; // 定義預設上傳路徑
        $this->upload_dir_list = $this->phrase_list['upload_dir_list']; // 定義上傳資料夾列表
        $this->pic_size_list   = $this->phrase_list['pic_size_list']; // 定義圖片尺寸列表

        // 基本資料定義
        $this->now_date = date('Y-m-d');
        $this->now_time = date('Y-m-d H:i:s');
        $this->data     = array('res' => 1, 'message' => '');
    }

/**
 * 取得要送的會員資料
 *
 * @param    array        $member_id_list            會員id列表
 * @return    array
 */

    public function get_send_member_data($search_data = array())
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        $member_list = array();

        // 取得可送電子報的會員資料
        $filter_data = array();
        $sql = "SELECT id, member_name
                FROM member_analysis_temporary
                WHERE status >= 0 ";
        if (isset($search_data['category_id'])) {
            $sql .= " AND `category_id` = ? ";
            $filter_data[] = $search_data['category_id'];
        }

        if (isset($search_data['member_list'])) {
            $sql .= "AND id in ? ";
            $filter_data[] = $search_data['member_list'];
        }

        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

    //讀取訊息列表
    public function get_notice_website_list($member_id)
    {
        $sql = "SELECT *, notice_id AS id, DATE_FORMAT(public_time,'%Y-%m-%d') AS date
                FROM notice_website
                WHERE status = 1 AND member_id = ?
                ORDER BY public_time DESC ";
        $filter_data = array($member_id);
        $res         = $this->common->get_data($sql, $filter_data);

        return $res;
    }

    //讀取訊息內容
    public function get_notice_website_data($notice_id, $member_id)
    {
        $sql = "SELECT *, notice_id AS id, DATE_FORMAT(public_time,'%Y-%m-%d') AS date
                FROM notice_website
                WHERE status = 1 AND notice_id = ? AND member_id = ?
                ORDER BY public_time DESC ";
        $filter_data = array($notice_id, $member_id);
        $res         = $this->common->get_data($sql, $filter_data, 'SINGLE');

        return $res;
    }

    //將訊息設為已讀
    public function set_notice_read($notice_id)
    {
        $data = array(
            'filed_data' => array(
                'is_read' => 1,
                'read_time' => date('Y-m-d H:i:s')
            ),
            'cond' => array('notice_id' => $notice_id),
        );

        $res = $this->common->command('update', 'notice_website', $data);

        return $res;
    }

    //將訊息設為封存
    public function set_notice_rchive($notice_id)
    {
        $update = array();
        foreach ($notice_id as $key => $value) {
            $update['filed_data'][] = array(
                'notice_id'   => $value,
                'status'      => '-1',
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier'    => ''
            );
        }
        if(count($update) > 0){
            $update['cond'] = 'notice_id';
            $this->common->command('update_batch', 'notice_website', $update);
        }
    }

    // 新增訊息
    public function insert_notice_data($input_data, $notice_topic)
    {
        $topic = $content = '';
        switch ($input_data['type']) {
            //聊聊未讀提示
            case 'chat_unread':
                $topic = "您有一則新訊息（{$input_data['source']}）";
                $content = $input_data['content'];
                break;

            //通知賣家訂單成立
            case 'orders_create':
                $topic = "您有一筆來自 {$input_data['source']} 的訂單";
                $content = "訂單號碼：{$input_data['orders_number']}";
                break;

            //賣家可出貨
            case 'shipping_orders':
                $topic = "您有一筆訂單待出貨";
                $content = "您有一筆訂單號碼：{$input_data['orders_number']} 待出貨";
                break;

            //賣家已出貨
            case 'orders_shipping':
                $topic = "您有一筆訂單已出貨";
                $content = "您有一筆訂單號碼：{$input_data['orders_number']} 訂單已出貨";
                break;

            //買家申請退貨
            case 'seller_refund':
                $topic = "您有一筆訂單申請退貨";
                $content = "您有一筆訂單號碼：{$input_data['orders_number']} 訂單已申請退貨";
                break;

            default:
                break;
        }

        $notice_type = array(
            //'website' => 'website', //站內信
            'fcm'     => 'fcm', //推播
        );
        $notice_type_json = json_encode($notice_type);

        $filed_data = array(
            'source_type'         => 1,
            'source_id'           => 0,
            'topic'               => $notice_topic,
            'send_type'           => 'custom_member',
            'notice_type_json'    => $notice_type_json,
            'website_topic'       => $topic,
            'website_content'     => $content,
            'website_public_time' => date('Y-m-d H:i:s'),
            'fcm_topic'           => $topic,
            'fcm_content'         => $content,
            'fcm_public_time'     => date('Y-m-d H:i:s'),
            'status'              => 1,
            'create_time'         => date('Y-m-d H:i:s'),
        );
        $data = array(
            'filed_data' => $filed_data,
            'cond'       => array(),
        );
        $res       = $this->common->command('insert', 'notice', $data);
        $notice_id = $res['value'];

        $filed_data = array(
            'notice_id'   => $notice_id,
            'member_id'   => $input_data['member_id'],
            'member_name' => $input_data['member_name'],
            'status'      => 1,
            'create_time' => date('Y-m-d H:i:s'),
        );
        $data = array(
            'filed_data' => $filed_data,
            'cond'       => array(),
        );
        $res = $this->common->command('insert', 'notice_member', $data);

        /*$filed_data = array(
            'notice_id'   => $notice_id,
            'member_id'   => $input_data['member_id'],
            'source_type' => 1,
            'source_id'   => 0,
            'topic'       => $topic,
            'content'     => $content,
            'public_time' => date('Y-m-d H:i:s'),
            'status'      => 1,
            'create_time' => date('Y-m-d H:i:s'),
        );
        $data = array(
            'filed_data' => $filed_data,
            'cond'       => array(),
        );
        $res = $this->common->command('insert', 'notice_website', $data);*/

        $filed_data = array(
            'notice_id'   => $notice_id,
            'member_id'   => $input_data['member_id'],
            'topic'       => $topic,
            'content'     => $content,
            'public_time' => date('Y-m-d H:i:s'),
            'status'      => 1,
            'create_time' => date('Y-m-d H:i:s'),
        );
        $data = array(
            'filed_data' => $filed_data,
            'cond'       => array(),
        );
        $res = $this->common->command('insert', 'notice_fcm', $data);
    }

}
