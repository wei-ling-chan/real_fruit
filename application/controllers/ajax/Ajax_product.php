<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * 產品相關ajax定義於此
 *
 */

class Ajax_product extends AJAX_Controller {

	public function __construct()
	{
		parent::__construct();

        // 載入購物車library
        $this->load->model('website_product_model');
	}

/**
 * 取得產品分類
 *
 * @return  JSON
 */
    public function ajax_get_product_category_child()
    {
        /**
         * 預設變數
         *
         * parent_id : 上層ID，0代表自身為第一層
         *
        **/
        $parent_id = 0;

        // 將輸入的變數帶進各個預設變數中
        foreach ($this->data['input_data'] as $key => $value) {
            ${$key} = $value;
        }

        // 取得產品分類資料
        $sql = "SELECT id, category_name
                FROM product_category
                WHERE parent_id = ? AND status = 1
                ORDER BY sort_id";
        $filter_data = array($parent_id);
        $res = $this->common->get_data($sql, $filter_data);

        // 紀錄回應資料
        $this->data['response_data']['result'] = $res['num_rows'];
        $this->data['response_data']['result_data'] = $res['result_data'];

        // 回傳回應資料
        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }

/**
 * 取得產品規格明細2選單
 *
 * @return  JSON
 */
    public function ajax_get_product_spec_data()
    {
        /**
         * 預設變數
         *
         * product_id : 產品ID
         * spec_detail_id_1 : 規格明細表ID1
         * spec_detail_id_2 : 規格明細表ID2
         *
        **/
        $product_id = 0;
        $spec_detail_id_1 = 0;
        $spec_detail_id_2 = 0;

        // 將輸入的變數帶進各個預設變數中
        foreach ($this->data['input_data'] as $key => $value) {
            ${$key} = $value;
        }

        // 取得規格資料 --- 當前選中的資料
        $search_data = array(
            'product_id' => $product_id,
            'spec_detail_id_1' => $spec_detail_id_1,
            'spec_detail_id_2' => $spec_detail_id_2
        );
        $res = $this->website_product_model->get_product_spec_data($search_data, 'SINGLE');
        $current_spec_num = $res['num_rows'];
        $current_spec_data = $res['result_data'];

        // 整理規格2下拉選單資料
        $spec2_option_data = array();
        if($spec_detail_id_2 > 0) {
            // 當前選取規格存在就回傳當前資料，反之回傳第一筆有效規格資料
            if($current_spec_num == 1) {
                // 取得規格資料
                $search_data = array(
                    'product_id' => $current_spec_data['product_id'],
                    'spec_main_id_1' => $current_spec_data['spec_main_id_1'],
                    'spec_main_id_2' => $current_spec_data['spec_main_id_2'],
                );
                if($current_spec_data['spec_main_id_2'] > 0) {
                    $search_data['spec_detail_id_1'] = $current_spec_data['spec_detail_id_1'];
                }
                $res = $this->website_product_model->get_product_spec_data($search_data);

                // 整理規格資料
                foreach ($res['result_data'] as $key => $value) {
                    $spec2_option_data[] = $value;
                }
            } else {
                // 取得所有規格資料
                $search_data = array(
                    'product_id' => $product_id,
                    'spec_detail_id_1' => $spec_detail_id_1,
                );
                $res = $this->website_product_model->get_product_spec_data($search_data);
                $current_spec_num = $res['num_rows'];

                // 有取得資料再作處理
                if($current_spec_num > 0) {
                    // 紀錄第一筆規格資料
                    $current_spec_data = $res['result_data'][0];

                    // 取得規格資料
                    $search_data = array(
                        'product_id' => $current_spec_data['product_id'],
                        'spec_main_id_1' => $current_spec_data['spec_main_id_1'],
                        'spec_main_id_2' => $current_spec_data['spec_main_id_2'],
                    );
                    if($current_spec_data['spec_main_id_2'] > 0) {
                        $search_data['spec_detail_id_1'] = $current_spec_data['spec_detail_id_1'];
                    }
                    $res = $this->website_product_model->get_product_spec_data($search_data);

                    // 整理規格資料
                    foreach ($res['result_data'] as $key => $value) {
                        $spec2_option_data[] = $value;
                    }
                }
            }
        }

        $result_data = array(
            'current_spec_data' => $current_spec_data,
            'spec2_option_data' => $spec2_option_data
        );

        // 紀錄回應資料
        $this->data['response_data']['result'] = 1;
        $this->data['response_data']['result_data'] = $result_data;

        // 回傳回應資料
        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }

/**
 * 紀錄選取的推薦產品資料
 * @return
**/

    public function ajax_save_recommend_product()
    {
        $product_id = $this->data['input_data']['product_id'];
        $recommend_product_id = $this->data['input_data']['recommend_product_id'];
        $recommend_category_id = $this->data['input_data']['recommend_category_id'];
        $action = $this->data['input_data']['action'];

        // 儲存勾選資料
        if(!isset($_SESSION['recommend_product_data'][$product_id])) {
             $_SESSION['recommend_product_data'][$product_id] = array();
        }

        // 根據是否選取，決定要儲存資料還是移除資料
        if($action == 'true') {
            $_SESSION['recommend_product_data'][$product_id][$recommend_product_id] = array(
                'recommend_product_id' => $recommend_product_id,
                'recommend_category_id' => $recommend_category_id
            );
        } else {
            if(isset($_SESSION['recommend_product_data'][$product_id][$recommend_product_id])) {
                unset($_SESSION['recommend_product_data'][$product_id][$recommend_product_id]);
            }
        }

        $this->data['response_data']['result'] = 1;

        echo json_encode($this->data['response_data']);
    }

/**
 * 將商品加入比較表
 * @return
 **/

    public function ajax_save_compare()
    {
        $product_id = $this->data['input_data']['product_id'];

        $CI = &get_instance();
        $CI->load->helper('cookie');
        $product_id_array = get_cookie('compare_product_id', TRUE) != null ? get_cookie('compare_product_id', TRUE) : array();
        array_unshift($product_id_array, $product_id);
        foreach ($product_id_array as $key => $val) {
            $compare_product_id = 'compare_product_id[' . $key . ']';
            set_cookie($compare_product_id, $val, 86400, '', '/', '', NULL, TRUE);
        }

        $this->data['response_data']['result'] = 1;

        echo json_encode($this->data['response_data']);
    }

    /**
     * 將商品重比較表刪除
     * @return
     **/

    public function ajax_delete_compare()
    {
        $product_id = $this->data['input_data']['product_id'];

        //將product_id改成array()
        $product_id = array($product_id);
        $CI = &get_instance();
        $CI->load->helper('cookie');
        $product_id_array = get_cookie('compare_product_id', TRUE) != null ? get_cookie('compare_product_id', TRUE) : array();
        foreach ($product_id_array as $key => $val) {
            $compare_product_id = 'compare_product_id[' . $key . ']';
            set_cookie($compare_product_id, '', 86400, '', '/', '', NULL, TRUE);
        }
        $product_id_array = array_diff($product_id_array, $product_id);
        foreach ($product_id_array as $key => $val) {
            $compare_product_id = 'compare_product_id[' . $key . ']';
            set_cookie($compare_product_id, $val, 86400, '', '/', '', NULL, TRUE);
        }

        $this->data['response_data']['result'] = 1;

        echo json_encode($this->data['response_data']);
    }
}
