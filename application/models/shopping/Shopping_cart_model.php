<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 購物車資料庫處理
 *
 * @package     CodeIgniter
 * @subpackage  model
 * @category    model
 * @author      沐奇資訊
 */

class Shopping_cart_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

/**
 * 取得購物車資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_shopping_cart($search_data, $type='MULTIPLE')
    {
        // 建立產品規格資料暫存表
        $this->temporary_table_model->create_product_spec_data_temporary();

        // 建立產品分類地圖資料暫存表
        // $this->temporary_table_model->create_product_category_map_data_temporary();

        /**
         * 資料庫搜尋
         *
         * FROM 說明 :
         *
         * orders_tables: 訂單資料表集合，將orders與orders_detail集合起來的暫存表
         *
        **/
        // 尚未處理完
        $sql = "SELECT shopping_cart.product_category_id, shopping_cart.product_id, shopping_cart.product_spec_id,
                        product_list.product_name, 
                       product_spec_arrange.spec_main_name_1, product_spec_arrange.spec_main_name_2,
                       product_spec_arrange.spec_detail_name_1, product_spec_arrange.spec_detail_name_2,
                       product_spec_arrange.ori_price, product_spec_arrange.sales_price, shopping_cart.amount,
                       (IF(product_spec_arrange.sales_price > 0, product_spec_arrange.sales_price, product_spec_arrange.ori_price) * shopping_cart.amount) AS sub_total,
                       product_spec_arrange.stock
                FROM shopping_cart AS shopping_cart
                    LEFT JOIN product_list AS product_list ON shopping_cart.product_id = product_list.id
                    LEFT JOIN product_spec_data_temporary AS product_spec_arrange ON product_list.id = product_spec_arrange.product_id AND shopping_cart.product_spec_id = product_spec_arrange.product_spec_id
                    LEFT JOIN product_category_map ON product_list.id = product_category_map.product_id AND shopping_cart.product_category_id = product_category_map.category_id
                WHERE product_list.status = 1 "; //product_list.temperature_level,
//                    LEFT JOIN product_category_map_data_temporary AS product_category_map_arrange ON product_list.id = product_category_map_arrange.product_id AND shopping_cart.product_category_id = product_category_map_arrange.category_id

        $filter_data = array();

        // 購物車代碼搜尋
        if(isset($search_data['cart_code']) AND $search_data['cart_code'] !== '') {
            $sql.= "AND shopping_cart.cart_code = ? ";
            $filter_data[] = $search_data['cart_code'];
        }

        $sql.= 'GROUP BY shopping_cart.cart_code, shopping_cart.product_id, shopping_cart.product_spec_id ORDER BY shopping_cart.create_time ASC ';

        // 根據取得資料類型整理資料
        $res = $this->common->get_data($sql,$filter_data,$type);

        if($type == 'SINGLE') {
            // 有找到資料才整理資料
            if($res['num_rows'] == 1) {
                /**
                 * 整理金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 * sub_total : 小計
                 *
                **/
                $res['result_data']['ori_price']+= 0;
                $res['result_data']['sales_price']+= 0;
                $res['result_data']['sub_total']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 * sub_total : 小計
                 *
                **/
                $res['result_data']['ori_price_format'] = number_format($res['result_data']['ori_price']);
                $res['result_data']['sales_price_format'] = number_format($res['result_data']['sales_price']);
                $res['result_data']['sub_total_format'] = number_format($res['result_data']['sub_total']);

                // 格式化庫存
                $res['result_data']['stock_format'] = number_format($res['result_data']['stock']);
            }
        } else {
            foreach ($res['result_data'] as $key => $value) {
                /**
                 * 整理金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 * sub_total : 小計
                 *
                **/
                $value['ori_price']+= 0;
                $value['sales_price']+= 0;
                $value['sub_total']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 * sub_total : 小計
                 *
                **/
                $value['ori_price_format'] = number_format($value['ori_price']);
                $value['sales_price_format'] = number_format($value['sales_price']);
                $value['sub_total_format'] = number_format($value['sub_total']);

                // 格式化庫存
                $value['stock_format'] = number_format($value['stock']);

                $res['result_data'][$key] = $value;
            }
        }

        return $res;
    }

/**
 * 寫入購物車資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function write_shopping_cart($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert_on_duplicate_update', 'shopping_cart', $data);

        return $res;
    }

/**
 * 刪除購物車資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function delete_shopping_cart($cond)
    {
        $data = array(
            'filed_data' => array(),
            'cond' => $cond
        );

        $res = $this->common->command('delete', 'shopping_cart', $data);

        return $res;
    }
}