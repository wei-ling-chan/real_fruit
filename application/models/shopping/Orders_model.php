<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 訂單資料庫處理
 *
 * @package     CodeIgniter
 * @subpackage  model
 * @category    model
 * @author      沐奇資訊
 */

class Orders_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

// 訂單相關--------------------------------------------------------------------------------------

/**
 * 取得訂單資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_orders_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        /**
         * 資料庫搜尋
         *
         * FROM 說明 :
         *
         * orders_tables: 訂單資料表集合，將orders與orders_detail集合起來的暫存表
         *
        **/
        $sql = "SELECT orders.id, orders.orders_number, orders.member_id, orders.member_account, orders.coupon_id, orders.coupon_code,
                       orders.invoice_type,orders.invoice_title,orders.invoice_number,
                       orders.ori_total, orders.discount_coupon, orders.discount_coin, orders.normal_temperature_freight,
                       orders.refrigerated_freight, orders.frozen_freight, orders.freight_total, orders.orders_total,
                       orders.orders_memo, orders.customer_memo,
                       orders.orders_date, DATE_FORMAT(orders.orders_date, '%Y/%m/%d') AS orders_date_format,
                       orders.orders_time, DATE_FORMAT(orders.orders_time, '%Y/%m/%d %H:%i:%s') AS orders_time_format,
                       orders.delivery_method, orders.payment_method, orders.payment_status, orders.payment_time,
                       DATE_FORMAT(orders.payment_time, '%Y/%m/%d') AS payment_date,
                       orders.orders_status, orders.virtual_acc, orders.credit_code, orders.cash_result,
                       orders.payment_result, COUNT(orders_detail.id) AS orders_detail_num,
                       member_list.member_name
                FROM member_analysis_temporary AS member_list
                    LEFT JOIN orders AS orders ON member_list.id = orders.member_id
                    LEFT JOIN orders_detail AS orders_detail ON orders.id = orders_detail.orders_id
                WHERE member_list.status = 1 ";

        $filter_data = array();

        // 訂單ID搜尋
        if(isset($search_data['orders_id']) AND $search_data['orders_id'] !== '') {
            $sql.= "AND orders.id = ? ";
            $filter_data[] = $search_data['orders_id'];
        }

        // 會員ID搜尋
        if(isset($search_data['member_id']) AND $search_data['member_id'] !== '') {
            $sql.= "AND orders.member_id = ? ";
            $filter_data[] = $search_data['member_id'];
        }

        // 訂單編號搜尋
        if(isset($search_data['orders_number']) AND $search_data['orders_number'] !== '') {
            $sql.= "AND orders.orders_number = ? ";
            $filter_data[] = $search_data['orders_number'];
        }

        // 預計訂單開始日期搜尋
        if(isset($search_data['orders_start_date']) AND $search_data['orders_start_date'] !== '') {
            $sql.= "AND orders.orders_date >= ? ";
            $filter_data[] = $search_data['orders_start_date'];
        }

        // 預計訂單結束日期搜尋
        if(isset($search_data['orders_end_date']) AND $search_data['orders_end_date'] !== '') {
            $sql.= "AND orders.orders_date <= ? ";
            $filter_data[] = $search_data['orders_end_date'];
        }

        // 付款方式搜尋
        if(isset($search_data['payment_method']) AND $search_data['payment_method'] !== '') {
            $sql.= "AND orders.payment_method = ? ";
            $filter_data[] = $search_data['payment_method'];
        }

        // 付款狀態搜尋
        if(isset($search_data['payment_status']) AND $search_data['payment_status'] !== '') {
            $sql.= "AND orders.payment_status = ? ";
            $filter_data[] = $search_data['payment_status'];
        }

        // 訂單狀態搜尋
        if(isset($search_data['orders_status']) AND $search_data['orders_status'] !== '') {
            $sql.= "AND orders.orders_status = ? ";
            $filter_data[] = $search_data['orders_status'];
        }

        $sql.= 'GROUP BY orders.id ORDER BY orders.orders_time DESC ';

        // 根據取得資料類型整理資料
        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql,$filter_data,$type);

            if($type == 'SINGLE') {
                // 有找到資料才整理資料
                if($res['num_rows'] == 1) {
                    /**
                     * 整理金額
                     *
                     * ori_total : 原始總價
                     * discount_coupon : 折扣coupon價錢
                     * discount_coin : 折扣紅利價錢
                     * normal_temperature_freight : 常溫運費
                     * refrigerated_freight : 冷藏運費
                     * frozen_freight : 冷凍運費
                     * freight_total : 運費總計
                     * orders_total : 最終總價
                     *
                    **/
                    $res['result_data']['ori_total']+= 0;
                    $res['result_data']['discount_coupon']+= 0;
                    $res['result_data']['discount_coin']+= 0;
                    $res['result_data']['normal_temperature_freight']+= 0;
                    $res['result_data']['refrigerated_freight']+= 0;
                    $res['result_data']['frozen_freight']+= 0;
                    $res['result_data']['freight_total']+= 0;
                    $res['result_data']['orders_total']+= 0;

                    /**
                     * 格式化金額
                     *
                     * ori_total : 原始總價
                     * discount_coupon : 折扣coupon價錢
                     * discount_coin : 折扣紅利價錢
                     * normal_temperature_freight : 常溫運費
                     * refrigerated_freight : 冷藏運費
                     * frozen_freight : 冷凍運費
                     * freight_total : 運費總計
                     * orders_total : 最終總價
                     *
                    **/
                    $res['result_data']['ori_total_format'] = number_format($res['result_data']['ori_total']);
                    $res['result_data']['discount_coupon_format'] = number_format($res['result_data']['discount_coupon']);
                    $res['result_data']['discount_coin_format'] = number_format($res['result_data']['discount_coin']);
                    $res['result_data']['normal_temperature_freight_format'] = number_format($res['result_data']['normal_temperature_freight']);
                    $res['result_data']['refrigerated_freight_format'] = number_format($res['result_data']['refrigerated_freight']);
                    $res['result_data']['frozen_freight_format'] = number_format($res['result_data']['frozen_freight']);
                    $res['result_data']['freight_total_format'] = number_format($res['result_data']['freight_total']);
                    $res['result_data']['orders_total_format'] = number_format($res['result_data']['orders_total']);
                }
            } else {
                foreach ($res['result_data'] as $key => $value) {
                    /**
                     * 整理金額
                     *
                     * ori_total : 原始總價
                     * discount_coupon : 折扣coupon價錢
                     * discount_coin : 折扣紅利價錢
                     * normal_temperature_freight : 常溫運費
                     * refrigerated_freight : 冷藏運費
                     * frozen_freight : 冷凍運費
                     * freight_total : 運費總計
                     * orders_total : 最終總價
                     *
                    **/
                    $value['ori_total']+= 0;
                    $value['discount_coupon']+= 0;
                    $value['discount_coin']+= 0;
                    $value['normal_temperature_freight']+= 0;
                    $value['refrigerated_freight']+= 0;
                    $value['frozen_freight']+= 0;
                    $value['freight_total']+= 0;
                    $value['orders_total']+= 0;

                    /**
                     * 格式化金額
                     *
                     * ori_total : 原始總價
                     * discount_coupon : 折扣coupon價錢
                     * discount_coin : 折扣紅利價錢
                     * normal_temperature_freight : 常溫運費
                     * refrigerated_freight : 冷藏運費
                     * frozen_freight : 冷凍運費
                     * freight_total : 運費總計
                     * orders_total : 最終總價
                     *
                    **/
                    $value['ori_total_format'] = number_format($value['ori_total']);
                    $value['discount_coupon_format'] = number_format($value['discount_coupon']);
                    $value['discount_coin_format'] = number_format($value['discount_coin']);
                    $value['normal_temperature_freight_format'] = number_format($value['normal_temperature_freight']);
                    $value['refrigerated_freight_format'] = number_format($value['refrigerated_freight']);
                    $value['frozen_freight_format'] = number_format($value['frozen_freight']);
                    $value['freight_total_format'] = number_format($value['freight_total']);
                    $value['orders_total_format'] = number_format($value['orders_total']);

                    $res['result_data'][$key] = $value;
                }
            }
        } else {
            $res = $this->common->select_pages($sql,$filter_data,$page_variable,'website');

            foreach ($res['table_list'] as $key => $value) {
                /**
                 * 整理金額
                 *
                 * ori_total : 原始總價
                 * discount_coupon : 折扣coupon價錢
                 * discount_coin : 折扣紅利價錢
                 * normal_temperature_freight : 常溫運費
                 * refrigerated_freight : 冷藏運費
                 * frozen_freight : 冷凍運費
                 * freight_total : 運費總計
                 * orders_total : 最終總價
                 *
                **/
                $value['ori_total']+= 0;
                $value['discount_coupon']+= 0;
                $value['discount_coin']+= 0;
                $value['normal_temperature_freight']+= 0;
                $value['refrigerated_freight']+= 0;
                $value['frozen_freight']+= 0;
                $value['freight_total']+= 0;
                $value['orders_total']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_total : 原始總價
                 * discount_coupon : 折扣coupon價錢
                 * discount_coin : 折扣紅利價錢
                 * normal_temperature_freight : 常溫運費
                 * refrigerated_freight : 冷藏運費
                 * frozen_freight : 冷凍運費
                 * freight_total : 運費總計
                 * orders_total : 最終總價
                 *
                **/
                $value['ori_total_format'] = number_format($value['ori_total']);
                $value['discount_coupon_format'] = number_format($value['discount_coupon']);
                $value['discount_coin_format'] = number_format($value['discount_coin']);
                $value['normal_temperature_freight_format'] = number_format($value['normal_temperature_freight']);
                $value['refrigerated_freight_format'] = number_format($value['refrigerated_freight']);
                $value['frozen_freight_format'] = number_format($value['frozen_freight']);
                $value['freight_total_format'] = number_format($value['freight_total']);
                $value['orders_total_format'] = number_format($value['orders_total']);

                $res['table_list'][$key] = $value;
            }
        }

        return $res;
    }

/**
 * 取得訂單明細資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */
    public function get_orders_detail_data($search_data, $type='MULTIPLE')
    {
        /**
         * 定義回傳資料
         *
         * num_rows : 查詢筆數
         * ori_data : 原始資料
         * product_type_data : 依據產品類型紀錄資料
         *
        **/
        $return_data = array('num_rows' => 0, 'ori_data' => array(), 'product_type_data' => array());

        $sql = "SELECT orders_detail.id AS orders_detail_id, orders_detail.orders_id, orders_detail.product_category_id,
                       orders_detail.product_id, orders_detail.product_spec_id,
                       orders_detail.product_name, orders_detail.product_spec_main_name_1, orders_detail.product_spec_main_name_2,
                       orders_detail.product_spec_detail_name_1, orders_detail.product_spec_detail_name_2,
                       orders_detail.ori_price, orders_detail.sales_price,
                       orders_detail.real_price, orders_detail.amount, orders_detail.total_price,
                       orders_detail.product_type
                FROM orders AS orders
                    LEFT JOIN orders_detail AS orders_detail ON orders.id = orders_detail.orders_id
                WHERE 1 ";
        $filter_data = array();

        // 訂單ID搜尋
        if(isset($search_data['orders_id']) AND $search_data['orders_id'] !== '') {
            $sql.= "AND orders.id = ? ";
            $filter_data[] = $search_data['orders_id'];
        }

        // 會員ID搜尋
        if(isset($search_data['member_id']) AND $search_data['member_id'] !== '') {
            $sql.= "AND orders.member_id = ? ";
            $filter_data[] = $search_data['member_id'];
        }

        // 訂單編號搜尋
        if(isset($search_data['orders_number']) AND $search_data['orders_number'] !== '') {
            $sql.= "AND orders.orders_number = ? ";
            $filter_data[] = $search_data['orders_number'];
        }

        $sql.= "ORDER BY orders_detail.id ASC ";

        $res = $this->common->get_data($sql, $filter_data, $type);

        // 根據取得資料類型來整理資料
        if($type == 'SINGLE') {
            // 有找到資料才整理資料
            if($res['num_rows'] == 1) {
                /**
                 * 整理金額
                 *
                 * ori_total : 原始總價
                 * sales_price : 銷售價
                 * real_price : 確定價錢
                 * total_price : 總價錢
                 *
                **/
                $res['result_data']['ori_price']+= 0;
                $res['result_data']['sales_price']+= 0;
                $res['result_data']['real_price']+= 0;
                $res['result_data']['total_price']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_price_format : 原始總價
                 * sales_pric_formate : 銷售價
                 * real_price_format : 確定價錢
                 * total_price_format : 總價錢
                 *
                **/
                $res['result_data']['ori_price_format'] = number_format($res['result_data']['ori_price']);
                $res['result_data']['sales_price_format'] = number_format($res['result_data']['sales_price']);
                $res['result_data']['real_price_format'] = number_format($res['result_data']['real_price']);
                $res['result_data']['total_price_format'] = number_format($res['result_data']['total_price']);

                // 紀錄回傳資料
                $return_data = array(
                    'num_rows' => $res['num_rows'],
                    'ori_data' => $res['result_data'],
                    'product_type_data' => $res['result_data']
                );
            }
        } else {
            foreach ($res['result_data'] as $key => $value) {
                /**
                 * 整理金額
                 *
                 * ori_total : 原始總價
                 * sales_price : 銷售價
                 * real_price : 確定價錢
                 * total_price : 總價錢
                 *
                **/
                $value['ori_price']+= 0;
                $value['sales_price']+= 0;
                $value['real_price']+= 0;
                $value['total_price']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_price_format : 原始總價
                 * sales_price_format : 銷售價
                 * real_price_format : 確定價錢
                 * total_price_format : 總價錢
                 *
                **/
                $value['ori_price_format'] = number_format($value['ori_price']);
                $value['sales_price_format'] = number_format($value['sales_price']);
                $value['real_price_format'] = number_format($value['real_price']);
                $value['total_price_format'] = number_format($value['total_price']);

                $res['result_data'][$key] = $value;
            }

            // 依據產品類型整理資料
            $product_type_data = array();
            foreach ($res['result_data'] as $key => $value) {
                $product_type_data[$value['product_type']][] = $value;
            }

            // 重新排序產品類型資料
            ksort($product_type_data);

            // 紀錄回傳資料
            $data = array(
                'num_rows' => $res['num_rows'],
                'ori_data' => $res['result_data'],
                'product_type_data' => $product_type_data
            );
        }

        return $data;
    }

/**
 * 取得訂單會員資訊資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */
    public function get_orders_member_info_data($search_data, $type='MULTIPLE')
    {
        // 建立訂單會員資訊暫存表
        $this->temporary_table_model->create_orders_member_analysis_temporary();

        $sql = "SELECT orders_member_info.orders_id, orders_member_info.member_id,
                       orders_member_info.member_name, orders_member_info.member_phone, orders_member_info.member_mobile,
                       orders_member_info.member_email, orders_member_info.member_zip_code, orders_member_info.member_city_name,
                       orders_member_info.member_area_name, orders_member_info.member_address,
                       CONCAT(orders_member_info.member_zip_code, orders_member_info.member_city_name, orders_member_info.member_area_name, orders_member_info.member_address) AS member_full_address,
                       orders_member_info.recipient_name, orders_member_info.recipient_phone, orders_member_info.recipient_mobile,
                       orders_member_info.recipient_email, orders_member_info.recipient_zip_code, orders_member_info.recipient_city_name,
                       orders_member_info.recipient_area_name, orders_member_info.recipient_address,
                       CONCAT(orders_member_info.recipient_zip_code, orders_member_info.recipient_city_name, orders_member_info.recipient_area_name, orders_member_info.recipient_address) AS recipient_full_address
                FROM orders AS orders
                    LEFT JOIN orders_member_analysis_temporary AS orders_member_info ON orders.id = orders_member_info.orders_id
                WHERE 1 ";
        $filter_data = array();

        // 訂單ID搜尋
        if(isset($search_data['orders_id']) AND $search_data['orders_id'] !== '') {
            $sql.= "AND orders.id = ? ";
            $filter_data[] = $search_data['orders_id'];
        }

        // 會員ID搜尋
        if(isset($search_data['member_id']) AND $search_data['member_id'] !== '') {
            $sql.= "AND orders.member_id = ? ";
            $filter_data[] = $search_data['member_id'];
        }

        $sql.= "ORDER BY orders.id ASC";

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 取得訂單全資料 - 寫訂單紀錄時使用
 *
 * @return  array
 */

    public function get_orders_all_data($orders_id)
    {
        // 資料庫搜尋
        $sql = "SELECT *
                FROM orders
                WHERE id = ? ";

        $filter_data = array($orders_id);

        $sql.= 'ORDER BY orders.orders_time DESC ';

        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');

        return $res;
    }

/**
 * 取得訂單明細全資料 - 寫訂單紀錄時使用
 *
 * @return  array
 */

    public function get_orders_detail_all_data($orders_id)
    {
        // 資料庫搜尋
        $sql = "SELECT orders_detail.*
                FROM orders AS orders
                    LEFT JOIN orders_detail AS orders_detail ON orders.id = orders_detail.orders_id
                WHERE orders.id = ? ";

        $filter_data = array($orders_id);

        $sql.= 'ORDER BY orders.orders_time DESC, orders_detail.id ';

        $res = $this->common->get_data($sql,$filter_data);

        return $res;
    }

/**
 * 取得訂單會員資訊資料 - 寫訂單紀錄時使用
 *
 * @return  array
 */

    public function get_orders_member_info_all_data($orders_id)
    {
        // 建立訂單會員資訊暫存表
        $this->temporary_table_model->create_orders_member_analysis_temporary();

        // 資料庫搜尋
        $sql = "SELECT orders_member_info.*
                FROM orders AS orders
                    LEFT JOIN orders_member_analysis_temporary AS orders_member_info ON orders.id = orders_member_info.orders_id
                WHERE orders.id = ? ";

        $filter_data = array($orders_id);

        $sql.= 'ORDER BY orders.orders_time DESC ';

        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');

        return $res;
    }

/**
 * 取得訂單紀錄資料
 *
 * @return  array
 */

    public function get_orders_logs_data($orders_logs_id)
    {
        // 定義回傳資料
        $return_data = array(
            'num_rows' => 0,
            'orders_data' => array(),
            'orders_detail_data' => array(),
            'orders_member_info_data' => array()
        );

        // 資料庫搜尋
        $sql = "SELECT orders_logs.id, orders_logs.orders_id, orders_logs.update_data, orders_logs.different_data
                FROM orders AS orders
                    LEFT JOIN orders_logs AS orders_logs ON orders.id = orders_logs.orders_id
                WHERE orders_logs.id = ? ";

        $filter_data = array($orders_logs_id);

        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');
        $num_rows = $res['num_rows'];
        $result_data = $res['result_data'];

        // 解析資料
        $result_data['update_data_analysis'] = json_decode($result_data['update_data'], TRUE);
        $result_data['different_data_analysis'] = json_decode($result_data['different_data'], TRUE);

        // 紀錄訂單各項資料
        $orders_data = $result_data['update_data_analysis']['orders_data'];
        $orders_detail_data = $result_data['update_data_analysis']['orders_detail_data'];
        $orders_member_info_data = $result_data['update_data_analysis']['orders_member_info'];
        $orders_detail_product_type_data = array();

        ### 開始處理訂單資料整理 ###

        /**
         * 整理金額
         *
         * ori_total : 原始總價
         * discount_coupon : 折扣coupon價錢
         * discount_coin : 折扣紅利價錢
         * orders_total : 最終總價
         *
        **/
        $orders_data['ori_total']+= 0;
        $orders_data['discount_coupon']+= 0;
        $orders_data['discount_coin']+= 0;
        $orders_data['orders_total']+= 0;

        /**
         * 格式化金額
         *
         * ori_total : 原始總價
         * discount_coupon : 折扣coupon價錢
         * discount_coin : 折扣紅利價錢
         * orders_total : 最終總價
         *
        **/
        $orders_data['ori_total_format'] = number_format($orders_data['ori_total']);
        $orders_data['discount_coupon_format'] = number_format($orders_data['discount_coupon']);
        $orders_data['discount_coin_format'] = number_format($orders_data['discount_coin']);
        $orders_data['orders_total_format'] = number_format($orders_data['orders_total']);

        // 整理訂單欄位資料，判斷是否有修改
        foreach ($orders_data as $key => $value) {
            $orders_data[$key] = array(
                'value' => $value,
                'is_modify' => (isset($result_data['different_data_analysis']['orders_data'][$key])) ? 1 : 0
            );
        }

        ### 結束處理訂單資料整理 ###

        ### 開始處理訂單明細資料整理 ###

        // 整理訂單明細，以產品類型整理
        foreach ($orders_detail_data as $key => $value) {
            /**
             * 整理金額
             *
             * ori_total : 原始總價
             * sales_price : 銷售價
             * real_price : 確定價錢
             * total_price : 總價錢
             *
            **/
            $value['ori_price']+= 0;
            $value['sales_price']+= 0;
            $value['real_price']+= 0;
            $value['total_price']+= 0;

            /**
             * 格式化金額
             *
             * ori_price_format : 原始總價
             * sales_price_format : 銷售價
             * real_price_format : 確定價錢
             * total_price_format : 總價錢
             *
            **/
            $value['ori_price_format'] = number_format($value['ori_price']);
            $value['sales_price_format'] = number_format($value['sales_price']);
            $value['real_price_format'] = number_format($value['real_price']);
            $value['total_price_format'] = number_format($value['total_price']);

            $orders_detail_product_type_data[$value['product_type']][] = $value;
        }

        // 整理訂單明細欄位資料，判斷是否有修改
        foreach ($orders_detail_product_type_data as $product_type => $product_data) {
            foreach ($product_data as $product_key => $product_value) {
                foreach ($product_value as $key => $value) {
                    $orders_detail_product_type_data[$product_type][$product_key][$key] = array(
                        'value' => $value,
                        'is_modify' => (isset($result_data['different_data_analysis']['orders_member_info'][$key])) ? 1 : 0
                    );
                }

            }
        }

        // 重新排序訂單明細產品類型資料
        ksort($orders_detail_product_type_data);

        ### 開始處理訂單明細資料整理 ###

        ### 開始處理訂單會員資訊整理 ###

        $orders_member_info_data['member_full_address'] = $orders_member_info_data['member_zip_code'].$orders_member_info_data['member_city_name'].$orders_member_info_data['member_area_name'].$orders_member_info_data['member_address'];

        // 整理訂單會員資訊欄位資料，判斷是否有修改
        foreach ($orders_member_info_data as $key => $value) {
            $orders_member_info_data[$key] = array(
                'value' => $value,
                'is_modify' => (isset($result_data['different_data_analysis']['orders_member_info'][$key])) ? 1 : 0
            );
        }

        ### 結束處理訂單會員資訊整理 ###

        // 紀錄回傳資料
        $return_data = array(
            'num_rows' => $num_rows,
            'orders_data' => $orders_data,
            'orders_detail_data' => $orders_detail_product_type_data,
            'orders_member_info_data' => $orders_member_info_data
        );

        return $return_data;
    }

/**
 * 取得訂單各項金額資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_orders_various_price($search_data, $type='MULTIPLE')
    {
        // 資料庫搜尋
        $sql = "SELECT id, variable_name, topic, operator
                FROM orders_various_price
                WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 變數名稱搜尋
        if(isset($search_data['variable_name']) AND $search_data['variable_name'] !== '') {
            $sql.= "AND variable_name = ? ";
            $filter_data[] = $search_data['variable_name'];
        }

        $sql.= 'ORDER BY sort_id ';

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 取得訂單運費折扣優先資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_orders_freight_discount_priority($search_data, $type='MULTIPLE')
    {
        // 資料庫搜尋
        $sql = "SELECT id, temperature_level
                FROM orders_freight_discount_priority
                WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 溫層搜尋
        if(isset($search_data['temperature_level']) AND $search_data['temperature_level'] !== '') {
            $sql.= "AND temperature_level = ? ";
            $filter_data[] = $search_data['temperature_level'];
        }

        $sql.= 'ORDER BY sort_id ';

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 新增訂單資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_orders_data($filed_data)
    {
        // 取得訂單編號
        $orders_number = $this->_get_max_order_number();

        // 將資料合併
        $append_data = array(
            'orders_number' => $orders_number
        );
        $filed_data = array_merge($filed_data,$append_data);

        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'orders', $data);

        // 紀錄訂單ID
        $orders_id = $res['value'];

        // 紀錄欄位資料
        $orders_all_res = $this->get_orders_all_data($orders_id);
        $res['filed_data'] = $orders_all_res['result_data'];

        return $res;
    }

/**
 * 修改訂單資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @param   array       $cond           條件資料
 * @return  array
 */
    public function update_orders_data($filed_data, $cond)
    {
        $update_data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        $res = $this->common->command('update', 'orders', $update_data);

        return $res;
    }

/**
 * 新增訂單明細資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_orders_detail_data($filed_data)
    {
        // 讀取陣列輔助函數
        $this->load->helper('array');

        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        // 判斷陣列層次，一層直接更新，二層批次更新
        if(muki_array_depth($filed_data) == 1) {
            $res = $this->common->command('insert', 'orders_detail', $data);
        } else {
            $res = $this->common->command('insert_batch', 'orders_detail', $data);
        }

        return $res;
    }

/**
 * 新增訂單會員資訊
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_orders_member_info_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'orders_member_info', $data);

        return $res;
    }

/**
 * 修改訂單會員資訊
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function update_orders_member_info_data($filed_data, $cond)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        $res = $this->common->command('update', 'orders_member_info', $data);

        return $res;
    }

// 共用function--------------------------------------------------------------------------------------

/**
 * 取得最大訂單編號
 *
 * @param   string  prefix_code     前綴代碼
 * @return  string
 */
    public function _get_max_order_number($prefix_code='O')
    {
        $start_time = date('Y-m-d 00:00:00');
        $end_time = date('Y-m-d 23:59:59');

        // 取得最大訂單編號
        $sql = "SELECT COUNT(id)+1 AS max_orders_number FROM orders WHERE create_time BETWEEN ? AND ? ";
        $filter_data = array($start_time,$end_time);
        $res = $this->common->get_data($sql,$filter_data,'SINGEL');

        $orders_number = $prefix_code.date('Ymd').str_pad($res['result_data']['max_orders_number'], 5, 0, STR_PAD_LEFT);

        return $orders_number;
    }
}