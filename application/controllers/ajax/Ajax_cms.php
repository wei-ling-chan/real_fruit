<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Ajax_cms extends AJAX_Controller {

	public function __construct()
	{
		parent::__construct();
	}

//驗證碼驗證-----------------------------------------------------------------------------------------------------------

    public function captcha_validate()
    {
        // 紀錄輸入的驗證碼
        $captcha = $this->data['input_data']['captcha'];

        // 比對驗證碼是否相同
        if($captcha == $_SESSION['captcha']) {
            $this->data['response_data']['result'] = 1;
        }

        echo json_encode($this->data['response_data']);
    }

/**
 * 紀錄選取的資料
 * @return
**/

    public function save_check_list()
    {
        $action_page = $this->data['input_data']['action_page'];
        $check_val = $this->data['input_data']['check_val'];
        $action = $this->data['input_data']['action'];

        // 儲存勾選資料
        $this->options_record->save_options_data($action_page,$check_val,$action);

        $this->data['response_data']['result'] = 1;
        echo json_encode($this->data['response_data']);
    }

//順序修改-----------------------------------------------------------------------------------------------------------

    public function sort_change()
    {
        $table = isset($this->data['input_data']['table']) ? $this->data['input_data']['table'] : '';
        $act = isset($this->data['input_data']['act']) ? $this->data['input_data']['act'] : '';
        $id = isset($this->data['input_data']['id']) ? $this->data['input_data']['id'] : '';
        $condition = isset($this->data['input_data']['condition']) ? $this->data['input_data']['condition'] : '';

        if($table != '' && $act != '' && $id > 0) {
            // 取得舊排序
            $filter_data = array($id);
            $old_sort = $this->common->get_data_f1('sort_id',$table,'id = ? ',$filter_data);

            // 舊排序大於0才處理
            if($old_sort > 0) {
                // 排序往前就-1，往後就+1
                if($act == 'up') {
                    $update_sort = $old_sort - 1;
                } else {
                    $update_sort = $old_sort + 1;
                }

                // 排序後須大於0才執行
                if($update_sort > 0) {
                    // 沒有搜尋條件時的排序
                    if($condition == '') {
                        $new_sort = $this->sort->sort_edit($table,3,$old_sort,$update_sort);
                    } else {
                        $new_sort = $this->sort->sort_edit_command($table,$condition,3,$old_sort,$update_sort);
                    }

                    // 更新排序
                    $update_data = array(
                        'filed_data' => array(
                            'sort_id' => $new_sort
                        ),
                        'cond' => array('id' => $id)
                    );
                    $res = $this->common->command('update',$table,$update_data);

                    $this->data['response_data']['result'] = $res['result'];

                }
            }

            echo json_encode($this->data['response_data']);
        }
    }

/**
 * 取得常用回覆內容
 *
 * @return  string
 */
    public function ajax_get_message_common_reply()
    {
        $id = $this->data['input_data']['id'];

        // 取得常用回覆內容
        $filter_data = array($id);
        $this->data['response_data']['result'] = 1;
        $this->data['response_data']['content'] = $this->common->get_data_f1('content','message_common_reply','id = ?',$filter_data);

        echo json_encode($this->data['response_data']);
    }

/**
 * 取得全部會員，依據搜尋資料
 *
 * @return  string
 */
    public function select_member_getall()
    {
        $search_data = $this->data['input_data']['search_data'];

        if($search_data) {
            $search_arrange_data = array();
            foreach ($search_data as $key => $value) {
                $search_arrange_data[$value['name']] = $value['value'];
            }

            $sql = "SELECT id, account, member_name, gender, mobile, email, status
                FROM member_list
                WHERE 1 ";

            $filter_data = array();

            // 定義關鍵字搜尋
            if($search_arrange_data['keyword'] != '') {
                $sql.= 'AND (account LIKE ? OR member_name LIKE ? OR mobile LIKE ? OR email LIKE ?) ';
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
            }

            // 定義性別搜尋
            if($search_arrange_data['gender_sel'] != '') {
                $sql.= 'AND gender = ? ';
                $filter_data[] = $search_arrange_data['gender_sel'];
            }

            // 定義狀態搜尋
            if($search_arrange_data['status_sel'] != '') {
                $sql.= 'AND status = ? ';
                $filter_data[] = $search_arrange_data['status_sel'];
            }
        }

        $res = $this->common->get_data($sql, $filter_data);

        if($res) {
            $this->data['response_data']['num_rows'] = $res['num_rows'];
            $this->data['response_data']['result_data'] = $res['result_data'];
        } else {
            $this->data['response_data']['num_rows'] = 0;
            $this->data['response_data']['result_data'] = array();
        }

        echo json_encode($this->data['response_data']);
    }
}