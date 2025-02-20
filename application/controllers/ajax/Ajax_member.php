<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * 會員相關ajax定義於此
 *
 */

class Ajax_member extends AJAX_Controller {

	public function __construct()
	{
		parent::__construct();
	}

/**
 * 新增會員收件地址
 *
 * @return  JSON
 */
    public function ajax_add_member_recipient_address()
    {
        // 載入會員model
        $this->load->model('website_member_model');

        // 判斷需必填的欄位
        if (!isset($this->data['input_data']['name'], $this->data['input_data']['mobile'], $this->data['input_data']['email'], $this->data['input_data']['zip_code'], $this->data['input_data']['city_name'], $this->data['input_data']['area_name'], $this->data['input_data']['address'])) {
            $this->data['response_data']['result'] = -1;
            $this->data['response_data']['message'] = '傳入資料必須包含「name」、「mobile」、「email」、「zip_code」、「city_name」、「area_name」、「address」';

            echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if(!isset($_SESSION['member_info'])) {
            $this->data['response_data']['result'] = -2;
            $this->data['response_data']['message'] = '必須登入會員';

            echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        /**
         * 預設變數
         *
         * name : 姓名
         * mobile : 手機
         * email : E-mail
         * zip_code : 郵遞區號
         * city_name : 城市名稱
         * area_name : 區域名稱
         * address : 地址
         *
        **/
        $name = '';
        $mobile = '';
        $email = '';
        $zip_code = '';
        $city_name = '';
        $area_name = '';
        $address = '';

        // 將輸入的變數帶進各個預設變數中
        foreach ($this->data['input_data'] as $key => $value) {
            ${$key} = $value;
        }

        // 資料排序
        $sort_radio = 2;                // 排序類型
        $sort_value = 0;                // 排序值
        $sort_id = $this->sort->sort_add_cond('member_recipient_address', 'member_id', $_SESSION['member_info']['id'], $sort_radio, $sort_value);

        // 新增會員收件地址資料
        $filed_data = array(
            'member_id' => $_SESSION['member_info']['id'],
            'name' => $name,
            'mobile' => $mobile,
            'email' => $email,
            'zip_code' => $zip_code,
            'city_name' => $city_name,
            'area_name' => $area_name,
            'address' => $address,
            'sort_id' => $sort_id,
            'status' => 1,
            'modifier' => $_SESSION['member_info']['account'],
            'create_time' => date('Y-m-d H:i:s')
        );
        $res = $this->website_member_model->insert_member_recipient_address_data($filed_data);

        // 紀錄回應資料
        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['data_id'] = $res['value'];
        $this->data['response_data']['message'] = '新增會員收件地址成功';

        // 回傳回應資料
        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }

    public function update_member_permission()
    {
        // 從請求中取得輸入資料
        $table = 'member_list'; // 固定操作的資料表
        $field = 'review_status'; // 欲更新的欄位
        $value = $this->data['input_data']['value']; // 欲更新的值 (1: 核准, -2: 停權)
        $id = $this->data['input_data']['id']; // 會員 ID
    
        // 驗證輸入參數
        if (empty($id) || !in_array($value, [1, 0, -2])) {
            $this->data['response_data']['result'] = false;
            $this->data['response_data']['message'] = '無效的參數';
            echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
            return;
        }
    
        // 取得通過審核後預設轉換的會員分類
        $category_table = 'member_category';
        $default_permission_cid = $this->common->get_data_f1('id','member_category',"permission_default = 1");
        if(!$default_permission_cid){
            $this->data['response_data']['result'] = false;
            $this->data['response_data']['message'] = '尚未設置會員權限, 請聯繫後台管理員';
            echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
            return;
        }

        // 更新審核狀態
        $filed_data = array(
            $field => $value
        );
        
        // 如果是通過審核的, 則更新會員分類為通過審核後預設轉換的會員分類
        if ($value == 1) {
            $filed_data['category_id'] = $default_permission_cid;
        }
        
        // 更新審核狀態
        $update_data = array(
            'filed_data' => $filed_data,
            'cond' => array('id' => $id)
        );
    
        // 執行更新操作
        $res = $this->common->command('update', $table, $update_data);

        // 準備回應資料
        $this->data['response_data']['data'] = [
            'table' => $table,
            'field' => $field,
            'value' => $value,
            'id' => $id
        ];
    
        // 如果更新成功
        if ($res['result']) {
            $this->data['response_data']['result'] = true;
            $this->data['response_data']['message'] = '會員權限更新成功';
        } else {
            // 如果更新失敗
            $this->data['response_data']['result'] = false;
            $this->data['response_data']['message'] = '會員權限更新失敗';
        }
        // 回傳 JSON 格式的回應
        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }
}