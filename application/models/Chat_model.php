<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Chat_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

/**
 * 取得會員聊聊資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_member_chat_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        $member_id = $search_data['member_id'];

        // 定義資料庫搜尋
        $sql = "SELECT chat_list.id, chat_list.create_time, chat_detail.target_type, chat_list.ask_status, chat_list.reply_status,
                       IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_id, chat_list.reply_database_id) AS database_id,
                       IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_name, chat_list.reply_database_name) AS database_name,
                       IF(chat_list.ask_last_read_time > chat_list.reply_last_read_time, chat_list.ask_last_read_time, chat_list.reply_last_read_time) AS last_read_time,
                       member_list.account AS chat_account, member_list.member_name AS chat_name, member_list.pic,
                       IF(chat_list.ask_database_id != {$member_id}, chat_list.reply_status, chat_list.ask_status) AS read_status
                FROM chat_list AS chat_list
                    INNER JOIN (
                        SELECT chat_id, MAX(chat_detail.id) AS max_id
                        FROM chat_detail
                        WHERE status = 1
                        GROUP BY chat_id
                    ) AS chat_max ON chat_max.chat_id = chat_list.id
                    INNER JOIN chat_detail AS chat_detail ON chat_detail.chat_id = chat_list.id AND chat_max.max_id = chat_detail.id AND chat_detail.status = 1
                    LEFT JOIN member_analysis_temporary AS member_list ON member_list.id = IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_id, chat_list.reply_database_id) AND IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_name, chat_list.reply_database_name) = 'member_list'
                WHERE ((chat_list.ask_database_id = ? AND chat_list.ask_database_name = 'member_list') OR (chat_list.reply_database_id = ? AND chat_list.reply_database_name = 'member_list')) ";

        $filter_data = array($member_id, $member_id);

        // 定義關鍵字搜尋
        if(isset($search_data['keyword']) AND $search_data['keyword'] !== ''){
            $sql.= "AND (member_list.account LIKE ? OR member_list.member_name LIKE ? ) ";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
        }

        // 定義查詢對象搜尋
        if(isset($search_data['database_name']) AND $search_data['database_name'] !== ''){
            //客服
            if($search_data['database_name'] == 'system'){
                $sql.= "AND chat_list.reply_database_name = 'system' ";
            }
            //會員
            else{
                if(isset($search_data['database_id']) AND $search_data['database_id'] !== ''){
                    $sql.= "AND (IF(chat_list.ask_database_id != {$search_data['member_id']}, chat_list.ask_database_id, chat_list.reply_database_id) = ? ) ";
                    $filter_data[] = $search_data["database_id"];
                }
            }
        }

        // 定義狀態搜尋
        if(isset($search_data['read_status']) AND $search_data['read_status'] !== ''){
            $sql.= "AND (IF(chat_list.ask_database_id != {$search_data['member_id']}, chat_list.reply_status, chat_list.ask_status) = ? ) ";
            $filter_data[] = $search_data["read_status"];
        }

        $sql.= "GROUP BY chat_list.id ORDER BY chat_list.id ";

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }

        return $res;
    }

/**
 * 取得聊聊內容資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_chat_content_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        $sql = "CREATE TEMPORARY TABLE member_analysis_temporary2
                SELECT * FROM member_analysis_temporary ";
        $this->db->query($sql);

        $sql = "SELECT main.ask_database_id, main.reply_database_id, main.ask_database_name, main.reply_database_name,
                       main.ask_status, main.reply_status, sub.*,
                       ask_list.account AS ask_account, ask_list.member_name AS ask_name, ask_list.pic AS ask_pic,
                       reply_list.account AS reply_account, reply_list.member_name AS reply_name, reply_list.pic AS reply_pic
                FROM chat_list AS main
                    LEFT JOIN member_analysis_temporary AS ask_list ON ask_list.id = main.ask_database_id AND main.ask_database_name = 'member_list'
                    LEFT JOIN member_analysis_temporary2 AS reply_list ON reply_list.id = main.reply_database_id AND main.reply_database_name = 'member_list'
                    INNER JOIN chat_detail AS sub ON sub.chat_id = main.id
                WHERE 1 ";

        $filter_data = array();

        // 定義聊聊搜尋
        if(isset($search_data['chat_id']) AND $search_data['chat_id'] !== ''){
            $sql.= "AND (main.id = ? ) ";
            $filter_data[] = $search_data["chat_id"];
        }

        $sql.= "ORDER BY sub.create_time ";

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }

        return $res;
    }

/**
 * 取得聊聊資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_chat_detail_data($search_data=array(), $type='MULTIPLE', $page_variable=array())
    {
        $sql = "SELECT id, content_type, content
                FROM chat_detail
                WHERE status = 1 ";
        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            if(is_array($search_data['id'])) {
                $sql.= "AND id IN ? ";
            } else {
                $sql.= "AND id = ? ";
            }

            $filter_data[] = $search_data['id'];
        }

        $sql.= 'ORDER BY create_time DESC ';

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }

        return $res;
    }

/**
 * 新增聊天資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_chat_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert','chat_list',$data);

        return $res;
    }

/**
 * 修改聊天資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @param   array       $cond           條件資料
 * @return  array
 */
    public function update_chat_data($filed_data, $cond)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        $res = $this->common->command('update', 'chat_list', $data);

        return $res;
    }

/**
 * 新增聊天內容資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_chat_detail_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert','chat_detail',$data);

        return $res;
    }

/**
 * 修改聊天內容資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @param   array       $cond           條件資料
 * @return  array
 */
    public function update_chat_detail_data($filed_data, $cond)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        $res = $this->common->command('update', 'chat_detail', $data);

        return $res;
    }

}