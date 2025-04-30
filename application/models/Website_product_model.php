<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 *
 * 定義產品model
 *
 */

class website_product_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

/**
 * 取得產品分類選單
 *
 * @param   int         $selected_category_id    選中分類ID
 * @param   string      $url_link                連結
 * @return  array
 */

    public function get_product_category_menu($selected_category_id, $url_link)
    {
        /**
         * 預設資料
         *
         * menu_data : 選單資料
         * return_data : 回傳資料
         * now_date : 定義現在日期
        **/
        $menu_data = array();
        $return_data = array(
            'num_rows' => 0,
            'result_data' => array()
        );
        $now_date = date('Y-m-d');

        /**
         * 取得產品分類選單資料
         *
         * 特別SELECT欄位說明 :
         *
         * is_folder : 根據get_product_category_child(取得產品分類 - 各分類孩子)預存程序，判斷該分類是資料夾還是節點
         * product_num : 判斷該分類下的產品數量
         *
         * HAVING說明 : 只取出有設定產品的分類
         *
         * ORDER說明: 根據get_product_category_priority(取得產品類別優先級別)預存程序，來定義各分類下的真實順序
         *
        **/
        $sql = "SELECT product_category.id, IFNULL(product_category_map.category_id, 0) AS map_category_id, product_category.parent_id,
                       product_category.level, product_category.category_name, product_category.status,
                       product_category.sort_id, product_category.status, IF(locate(',',get_product_category_child(product_category.id)) > 0, 1, 0) AS is_folder,
                       COUNT(product_category_map.product_id) AS product_num
                FROM product_category AS product_category
                    LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
                    LEFT JOIN product_list AS product_list ON product_category_map.product_id = product_list.id
                WHERE (? BETWEEN product_list.start_date AND product_list.end_date) AND product_list.is_finish = 1 AND
                      product_list.status = 1
                GROUP BY product_category.id HAVING product_num > 0
                ORDER BY get_product_category_priority(product_category.id) ";
        $filter_data = array($now_date);
        $res = $this->common->get_data($sql, $filter_data);

        // 整理選單資料
        foreach ($res['result_data'] as $key => $value) {
            // 分類狀態為0(關閉)時，就跳過不記錄
            if ($value['status'] == 0) {
                continue;
            }

            $menu_content = array(
                'id' => $value['id'],
                'category_name' => $value['category_name'],
                'url_link' => "{$url_link}/{$value['id']}",
                'selected' => ($selected_category_id > 0 AND $value['id'] == $selected_category_id) ? 1 : 0
            );

            // 根據不同層級塞入資料
            if($value['level'] == 1) {
                $first_parent_id = $value['id'];
                $menu_data[$value['id']] = $menu_content;
            } else if($value['level'] == 2) {
                // 存在上層分類資料才放入
                if(isset($menu_data[$value['parent_id']])) {
                    $menu_data[$value['parent_id']]['url_link'] = 'javascript:;';
                    $menu_data[$value['parent_id']]['sub_data'][$value['id']] = $menu_content;
                }
            } else {
                // 存在上層分類資料才放入
                if(isset($menu_data[$first_parent_id]['sub_data'][$value['parent_id']])) {
                    $menu_data[$first_parent_id]['sub_data'][$value['parent_id']]['url_link'] = 'javascript:;';
                    $menu_data[$first_parent_id]['sub_data'][$value['parent_id']]['sub_data'][$value['id']] = $menu_content;
                }
            }
        }

        // 紀錄回傳資料
        $return_data = array(
            'num_rows' => count($menu_data),
            'result_data' => $menu_data
        );

        // 回傳結果
        return $return_data;
    }

/**
 * 取得產品分類麵包屑
 *
 * @param   int         $selected_category_id    選中分類ID
 * @param   string      $url_link                連結
 * @return  array
 */

    public function get_product_category_bread($product_category_id, $url_link)
    {
        /**
         * 預設資料
         *
         * product_category_bread : 產品分類麵包屑資料
         * end_url : 最後的連結
         * now_date : 定義現在日期
        **/
        $product_category_bread = array();
        $end_url = '';
        $now_date = date('Y-m-d');

        /**
         * 取得產品分類選單資料
         *
         * 特別SELECT欄位說明 :
         *
         * is_folder : 根據get_product_category_child(取得產品分類 - 各分類孩子)預存程序，判斷該分類是資料夾還是節點
         * product_num : 判斷該分類下的產品數量
         *
         * HAVING說明 : 只取出有設定產品的分類
         *
         * ORDER說明: 根據get_product_category_priority(取得產品類別優先級別)預存程序，來定義各分類下的真實順序
         *
        **/
        $sql = "SELECT product_category.id, IFNULL(product_category_map.category_id, 0) AS map_category_id, product_category.parent_id,
                       product_category.level, product_category.category_name, product_category.status,
                       product_category.sort_id, product_category.status, IF(locate(',',get_product_category_child(product_category.id)) > 0, 1, 0) AS is_folder,
                       COUNT(product_category_map.product_id) AS product_num
                FROM product_category AS product_category
                    LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
                    LEFT JOIN product_list AS product_list ON product_category_map.product_id = product_list.id
                WHERE (? BETWEEN product_list.start_date AND product_list.end_date) AND product_list.is_finish = 1 AND
                      product_list.status = 1
                GROUP BY product_category.id HAVING product_num > 0
                ORDER BY get_product_category_priority(product_category.id) ";
        $filter_data = array($now_date);
        $res = $this->common->get_data($sql, $filter_data);

        // print_r($sql);exit;

        // 取得樹資料
        $tree_data = muki_get_tree_data($res['result_data'], $product_category_id, 'parent_id');

        // 整理產品麵包屑資料
        foreach ($tree_data as $key => $value) {
            $product_category_bread[$value['id']] = array(
                'topic' => $value["category_name"],
                'url_link' => "{$url_link}/{$value['id']}",
            );

            $end_url = "{$url_link}/{$value['id']}";
        }

        // 因分類只可進入最後一層，故將其他分類連結設定為最後一筆
        foreach ($product_category_bread as $key => $value) {
            $value['url_link'] = $end_url;

            $product_category_bread[$key] = $value;
        }

        return $product_category_bread;
    }

/**
 * 取得產品資料(精簡版)
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */
    public function get_product_data_simple($search_data, $language_code='tw')
    {

        $table_name="product_list";
        $trans_table="product_list_trans";

        $sql = "SELECT pl_trans.*, pl.*, pl_trans.product_name, pcm.category_id as category_node_id 
                FROM {$table_name} as pl
                LEFT JOIN {$trans_table} as pl_trans ON pl.id= pl_trans.product_id AND pl_trans.language_code= ? 
                LEFT JOIN product_category_map as pcm ON pl.id= pcm.product_id AND pcm.node_type='node'                     
                WHERE pl.id = ? AND pl.status= 1 ";
        
        $filter_data = array($language_code, $search_data['product_id']);
        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');
        $return_data = $res['result_data'];

        // 商品照片
        $sql_pic = "SELECT * FROM product_picture WHERE language_code=? AND product_id = ? AND status = 1 ORDER BY list_show DESC,sort_id ASC";
        $res = $this->common->get_data($sql_pic, $filter_data, 'MULTIPLE');
        $product_picture= $res['result_data'];

        $folder_src= "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/";

        if(!isset($product_picture[0]))
        {
            $product_picture= array();
            $product_picture[0]['pic']="no_photo.png";
        } 

        foreach($product_picture as $key=> $pic_data){
            $product_picture[$key]['pic_src']=$folder_src.$pic_data['pic'];
        }
        $return_data['default_pic_src']=$folder_src.$product_picture[0]['pic'];
        $return_data['product_picture_data'] = $product_picture;        

        return $return_data;
    }


/**
 * 取得產品資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_product_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        // 建立產品圖片暫存表
        $this->temporary_table_model->create_product_picture_temporary();

        // // 建立產品規格暫存表
        $product_spec_search_data = array(
            'product_status' => 1,
            'product_spec_status' => 1
        );
        $this->temporary_table_model->create_product_spec_temporary($product_spec_search_data);

        // // 建立產品規格資料暫存表
        // $this->temporary_table_model->create_product_spec_data_temporary();

        // // 建立產品分類地圖暫存表
        // $product_category_map_search_data = array(
        //     'product_status' => 1,
        //     'product_spec_status' => 1
        // );
        // $this->temporary_table_model->create_product_category_map_temporary($product_category_map_search_data);

        // // 建立產品分類地圖資料暫存表
        // $this->temporary_table_model->create_product_category_map_data_temporary();

        // 定義現在日期
        $now_date = date('Y-m-d');

        /**
         * 取得產品資料
         *
         * 特別SELECT欄位說明 :
         *
         * category_node_id : 根據get_product_category_child(取得產品分類-各分類孩子)預存程序，設定為節點時紀錄其分類ID，不是則預設為0
         * product_picture_group : 產品圖片群組
         * product_spec_group :產品規格群組
         * product_category_map_group :產品分類地圖群組
         *
         * FROM說明 :
         *
         * product_picture_temporary : 產品圖片暫存表
         * product_spec_temporary : 產品規格暫存表
         * product_category_map_temporary : 產品分類地圖暫存表
         * product_category_map_data_temporary : 產品分類地圖資料暫存表
         *
         * WHERE說明 :
         *
         * (? BETWEEN product_list.start_date AND product_list.end_date) : 產品上架日期符合當前日期
         * product_list.is_finish : 產品需要完整新增完成
         * product_spec.product_spec_group != '' : 產品規格必須有設定
         * product_list.status = 1 : 產品狀態必須開啟
        **/
        // $sql = "SELECT product_list.*, IF(locate(',',get_product_category_child(product_category_map_arrange.category_id)) = 0, product_category_map_arrange.category_id, 0) AS category_node_id,
        //                product_picture_by_list.pic AS default_pic,
        //                product_picture.product_picture_group, product_spec.product_spec_group, product_category_map.product_category_map_group
        //         FROM product_list AS product_list
        //             LEFT JOIN product_picture AS product_picture_by_list ON product_list.id = product_picture_by_list.product_id AND product_picture_by_list.list_show = 1
        //             LEFT JOIN product_picture_temporary AS product_picture ON product_list.id = product_picture.product_id
        //             LEFT JOIN product_spec_temporary AS product_spec ON product_list.id = product_spec.product_id
        //             LEFT JOIN product_spec_data_temporary AS product_spec_arrange ON product_list.id = product_spec_arrange.product_id
        //             LEFT JOIN product_category_map_temporary AS product_category_map ON product_list.id = product_category_map.product_id
        //             LEFT JOIN product_category_map_data_temporary AS product_category_map_arrange ON product_list.id = product_category_map_arrange.product_id
        //         WHERE product_spec.product_spec_group != '' AND product_category_map.product_category_map_group != '' AND
        //               product_list.status = 1 ";

        // $sql = "SELECT  product_list.*, IF(locate(',',get_product_category_child(product_category_map_arrange.category_id)) = 0, product_category_map_arrange.category_id, 0) AS category_node_id,
        //                product_picture_by_list.pic AS default_pic,
        //                product_picture.product_picture_group,  product_category_map.product_category_map_group
        //         FROM product_list AS product_list
        //             LEFT JOIN product_picture AS product_picture_by_list ON product_list.id = product_picture_by_list.product_id AND product_picture_by_list.list_show = 1
        //             LEFT JOIN product_picture_temporary AS product_picture ON product_list.id = product_picture.product_id

        //             LEFT JOIN product_category_map_temporary AS product_category_map ON product_list.id = product_category_map.product_id
        //             LEFT JOIN product_category_map_data_temporary AS product_category_map_arrange ON product_list.id = product_category_map_arrange.product_id
        //         WHERE   product_category_map.product_category_map_group != '' AND
        //               product_list.status = 1 ";
    
        $sql = "SELECT  product_list.*,
                       product_picture_by_list.pic AS default_pic,
                       product_picture.product_picture_group,  product_category_map.category_id as category_node_id
                FROM product_list AS product_list
                    LEFT JOIN product_picture AS product_picture_by_list ON product_list.id = product_picture_by_list.product_id AND product_picture_by_list.list_show = 1
                    LEFT JOIN product_picture_temporary AS product_picture ON product_list.id = product_picture.product_id
                    LEFT JOIN product_category_map ON product_list.id = product_category_map.product_id AND product_category_map.node_type='node'
                WHERE product_list.status = 1 ";

        $filter_data = array();

        // 產品ID搜尋
        if(isset($search_data['product_id']) AND $search_data['product_id']) {
            if(is_array($search_data['product_id'])) {
                $sql.= "AND product_list.id IN ? ";
            } else {
                $sql.= "AND product_list.id = ? ";
            }

            $filter_data[] = $search_data['product_id'];
        }

        // 產品熱門
        if(isset($search_data['hot']) ) {
                $sql.= "AND product_list.hot =1 ";
                $filter_data[] = $search_data['hot'];
        }

        // 產品關鍵字搜尋(SL No.碩隆編號, Standard各國規範, Series各國牌號, 產品名稱)
        if (isset($search_data['keyword']) and $search_data['keyword'] !== '') {

            $sql .= "AND (product_list.product_name LIKE ? OR product_list.slno LIKE ? OR product_list.standard LIKE ? OR product_list.series LIKE ? ) ";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
        }

        
        // 產品分類ID搜尋
        if(isset($search_data['product_category_id']) AND $search_data['product_category_id'] !== '') {
            // $sql.= "AND product_category_map_arrange.category_id = ? ";
            if(is_array($search_data['product_category_id']) AND count($search_data['product_category_id'])>0){
                $sql.= "AND (";
                for($num=1; $num<=count($search_data['product_category_id']); $num++){
                    $sql.= "product_category_map.category_id = ? ";
                    $filter_data[] = $search_data['product_category_id'][$num-1];
                    if($num<count($search_data['product_category_id'])){
                        $sql.= " OR ";
                    }
                }

                $sql.= ")";                
            }else{
                $sql.= "AND product_category_map.category_id = ? ";
                $filter_data[] = $search_data['product_category_id'];
            }
        }

        $sql.= "GROUP BY product_list.id ORDER BY product_category_map.sort_id ";

        // muki_printr($sql);exit;

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);

            // 根據取得資料類型作處理
            if($type == 'SINGLE') {
                // 有找到資料才做整理
                if($res['num_rows'] == 1) {
                    // 定義產品描述格式
                    $res['result_data']['description_format'] = nl2br($res['result_data']['brief_description']);

                    // 定義預設圖片，列表用
                    $res['result_data']['default_pic_src'] = ($res['result_data']['default_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$res['result_data']['default_pic']}": '';

                    // 解析產品圖片群組
                    $res['result_data']['product_picture_data'] = array();
                    $product_picture_data = array();
                    if($res['result_data']['product_picture_group']) {
                        $product_picture_analysis = explode('###interval###', $res['result_data']['product_picture_group']);

                        foreach ($product_picture_analysis as $product_picture_key => $product_picture_value) {
                            $product_picture_data[] = array(
                                'pic' => $product_picture_value,
                                'pic_src' => ($product_picture_value != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$product_picture_value}": ''
                            );
                        }

                        $res['result_data']['product_picture_data'] = $product_picture_data;
                    }

                    // 解析產品規格群組
                    $res['result_data']['product_spec_data'] = array();
                    $res['result_data']['product_spec_arrange_data'] = array();
                    $product_spec_data = array();
                    $product_spec_arrange_data = array();
                    

                    // 解析產品所屬分類
                    // $res['result_data']['product_category_map_data'] = array();
                    // $product_category_map_data = array();
                    // if($res['result_data']['product_category_map_group']) {
                    //     $product_belong_category_analysis = explode('###interval###', $res['result_data']['product_category_map_group']);

                    //     foreach ($product_belong_category_analysis as $belong_category_key => $belong_category_value) {
                    //         $product_category_map_expload = explode('###gap###', $belong_category_value);

                    //         $product_category_map_data[] = array(
                    //             'product_id' => $product_category_map_expload[0],
                    //             'node_type' => $product_category_map_expload[1],
                    //             'parent_id' => $product_category_map_expload[2],
                    //             'category_id' => $product_category_map_expload[3],
                    //             'level' => $product_category_map_expload[4],
                    //             'category_name' => $product_category_map_expload[5],
                    //         );
                    //     }

                    //     // 產品分類節點ID為0，紀錄第一筆產品分類節點ID
                    //     if($res['result_data']['category_node_id'] == 0) {
                    //         foreach ($product_category_map_data as $product_category_map_key => $product_category_map_value) {
                    //             if($product_category_map_value['node_type'] == 'node') {
                    //                 $res['result_data']['category_node_id'] = $product_category_map_value['category_id'];
                    //                 break;
                    //             }
                    //         }
                    //     }
                    // }
                }
            } else {
                // 整理資料
                foreach ($res['result_data'] as $key => $value) {
                    // 定義產品描述格式
                    $value['description_format'] = nl2br($value['brief_description']);

                    // 定義預設圖片，列表用
                    $value['default_pic_src'] = ($value['default_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$value['default_pic']}": '';

                    // 解析產品圖片群組
                    $value['product_picture_data'] = array();
                    $product_picture_data = array();
                    if($value['product_picture_group']) {
                        $product_picture_analysis = explode('###interval###', $value['product_picture_group']);

                        foreach ($product_picture_analysis as $product_picture_key => $product_picture_value) {
                            $product_picture_data[] = array(
                                'pic' => $product_picture_value,
                                'pic_src' => ($product_picture_value != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$product_picture_value}": ''
                            );
                        }

                        $value['product_picture_data'] = $product_picture_data;
                    }

                    // 解析產品規格群組
                    $value['product_spec_data'] = array();
                    $value['product_spec_arrange_data'] = array();
                    $product_spec_data = array();
                    $product_spec_arrange_data = array();
                    // if($value['product_spec_group']) {
                    //     $product_spec_analysis = explode('###interval###', $value['product_spec_group']);

                    //     foreach ($product_spec_analysis as $product_spec_key => $product_spec_value) {
                    //         $product_spec_expload = explode('###gap###', $product_spec_value);

                    //         $product_spec_data[$product_spec_expload[0]] = array(
                    //             'id' => $product_spec_expload[0],
                    //             'spec_main_id_1' => $product_spec_expload[1],
                    //             'spec_main_id_2' => $product_spec_expload[2],
                    //             'spec_detail_id_1' => $product_spec_expload[3],
                    //             'spec_detail_id_2' => $product_spec_expload[4],
                    //             'spec_detail_name_1' => $product_spec_expload[5],
                    //             'spec_detail_name_2' => $product_spec_expload[6],
                    //             'ori_price' => $product_spec_expload[7] + 0,
                    //             'ori_price_format' => number_format($product_spec_expload[7]),
                    //             'sales_price' => $product_spec_expload[8] + 0,
                    //             'sales_price_format' => number_format($product_spec_expload[8]),
                    //             'stock' => $product_spec_expload[9],
                    //             'stock_format' => number_format($product_spec_expload[9])
                    //         );

                    //         $product_spec_arrange_data[$product_spec_expload[1]][$product_spec_expload[3]][$product_spec_expload[2]][$product_spec_expload[4]] = 1;
                    //     }

                    //     $value['product_spec_data'] = $product_spec_data;
                    //     $value['product_spec_arrange_data'] = $product_spec_arrange_data;

                    //     // 不存在預設顯示的優惠價格時處理
                    //     if(!isset($value['default_spec_id'])) {
                    //         // 取得第一筆規格資料
                    //         $first_product_spec_data = current($product_spec_data);

                    //         // 紀錄第一筆規格各ID
                    //         $value['default_spec_id'] = $first_product_spec_data['id'];
                    //         $value['default_spec_main_id_1'] = $first_product_spec_data['spec_main_id_1'];
                    //         $value['default_spec_main_id_2'] = $first_product_spec_data['spec_main_id_2'];
                    //         $value['default_spec_detail_id_1'] = $first_product_spec_data['spec_detail_id_1'];
                    //         $value['default_spec_detail_id_2'] = $first_product_spec_data['spec_detail_id_2'];

                    //         // 紀錄第一筆規格的原始價格
                    //         $value['default_ori_price'] = $first_product_spec_data['ori_price'];
                    //         $value['default_ori_price_format'] = $first_product_spec_data['ori_price'];

                    //         // 紀錄第一筆規格的優惠價格
                    //         $value['default_sales_price'] = $first_product_spec_data['sales_price'];
                    //         $value['default_sales_price_format'] = $first_product_spec_data['sales_price_format'];

                    //         // 紀錄第一筆規格的庫存
                    //         $value['default_stock'] = $first_product_spec_data['stock'];
                    //         $value['default_stock_format'] = $first_product_spec_data['stock_format'];
                    //     }
                    // }

                    // 解析產品所屬分類
                    // $value['product_category_map_data'] = array();
                    // $product_category_map_data = array();
                    // if($value['product_category_map_group']) {
                    //     $product_belong_category_analysis = explode('###interval###', $value['product_category_map_group']);

                    //     foreach ($product_belong_category_analysis as $belong_category_key => $belong_category_value) {
                    //         $product_category_map_expload = explode('###gap###', $belong_category_value);

                    //         $product_category_map_data[] = array(
                    //             'product_id' => $product_category_map_expload[0],
                    //             'node_type' => $product_category_map_expload[1],
                    //             'parent_id' => $product_category_map_expload[2],
                    //             'category_id' => $product_category_map_expload[3],
                    //             'level' => $product_category_map_expload[4],
                    //             'category_name' => $product_category_map_expload[5],
                    //         );
                    //     }

                    //     // 產品分類節點ID為0，紀錄第一筆產品分類節點ID
                    //     if($value['category_node_id'] == 0) {
                    //         foreach ($product_category_map_data as $product_category_map_key => $product_category_map_value) {
                    //             if($product_category_map_value['node_type'] == 'node') {
                    //                 $value['category_node_id'] = $product_category_map_value['category_id'];
                    //                 break;
                    //             }
                    //         }
                    //     }
                    // }

                    $res['result_data'][$key] = $value;
                }
            }
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');

            // 整理資料
            foreach ($res['table_list'] as $key => $value) {
                // 定義產品描述格式
                $value['description_format'] = nl2br($value['brief_description']);

                // 定義預設圖片，列表用
                $value['default_pic_src'] = ($value['default_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$value['default_pic']}": '';

                // 解析產品圖片群組
                $value['product_picture_data'] = array();
                $product_picture_data = array();
                if($value['product_picture_group']) {
                    $product_picture_analysis = explode('###interval###', $value['product_picture_group']);

                    foreach ($product_picture_analysis as $product_picture_key => $product_picture_value) {
                        $product_picture_data[] = array(
                            'pic' => $product_picture_value,
                            'pic_src' => ($product_picture_value != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$product_picture_value}": ''
                        );
                    }

                    $value['product_picture_data'] = $product_picture_data;
                }

                // 解析產品規格群組
                $value['product_spec_data'] = array();
                $product_spec_data = array();
                if($value['product_spec_group']) {
                    $product_spec_analysis = explode('###interval###', $value['product_spec_group']);

                    foreach ($product_spec_analysis as $product_spec_key => $product_spec_value) {
                        $product_spec_expload = explode('###gap###', $product_spec_value);

                        $product_spec_data[$product_spec_expload[0]] = array(
                            'id' => $product_spec_expload[0],
                            'spec_main_id_1' => $product_spec_expload[1],
                            'spec_main_id_2' => $product_spec_expload[2],
                            'spec_detail_id_1' => $product_spec_expload[3],
                            'spec_detail_id_2' => $product_spec_expload[4],
                            'spec_detail_name_1' => $product_spec_expload[5],
                            'spec_detail_name_2' => $product_spec_expload[6],
                            'ori_price' => $product_spec_expload[7] + 0,
                            'ori_price_format' => number_format($product_spec_expload[7]),
                            'sales_price' => $product_spec_expload[8] + 0,
                            'sales_price_format' => number_format($product_spec_expload[8]),
                            'stock' => $product_spec_expload[9],
                            'stock_format' => number_format($product_spec_expload[9])
                        );

                        $product_spec_arrange_data[$product_spec_expload[1]][$product_spec_expload[3]][$product_spec_expload[2]][$product_spec_expload[4]] = 1;
                    }

                    $value['product_spec_data'] = $product_spec_data;
                    $value['product_spec_arrange_data'] = $product_spec_arrange_data;

                    // 不存在預設顯示的優惠價格時處理
                    if(!isset($value['default_sales_price'])) {
                        // 取得第一筆規格資料
                        $first_product_spec_data = current($product_spec_data);

                        // 紀錄第一筆規格各ID
                        $value['default_spec_id'] = $first_product_spec_data['id'];
                        $value['default_spec_main_id_1'] = $first_product_spec_data['spec_main_id_1'];
                        $value['default_spec_main_id_2'] = $first_product_spec_data['spec_main_id_2'];
                        $value['default_spec_detail_id_1'] = $first_product_spec_data['spec_detail_id_1'];
                        $value['default_spec_detail_id_2'] = $first_product_spec_data['spec_detail_id_2'];

                        // 紀錄第一筆規格的原始價格
                        $value['default_ori_price'] = $first_product_spec_data['ori_price'];
                        $value['default_ori_price_format'] = $first_product_spec_data['ori_price'];

                        // 紀錄第一筆規格的優惠價格
                        $value['default_sales_price'] = $first_product_spec_data['sales_price'];
                        $value['default_sales_price_format'] = $first_product_spec_data['sales_price_format'];

                        // 紀錄第一筆規格的庫存
                        $value['default_stock'] = $first_product_spec_data['stock'];
                        $value['default_stock_format'] = $first_product_spec_data['stock_format'];
                    }
                }

                // 解析產品所屬分類
                // $value['product_category_map_data'] = array();
                // $product_category_map_data = array();
                // if($value['product_category_map_group']) {
                //     $product_belong_category_analysis = explode('###interval###', $value['product_category_map_group']);

                //     foreach ($product_belong_category_analysis as $belong_category_key => $belong_category_value) {
                //         $product_category_map_expload = explode('###gap###', $belong_category_value);

                //         $product_category_map_data[] = array(
                //             'product_id' => $product_category_map_expload[0],
                //             'node_type' => $product_category_map_expload[1],
                //             'parent_id' => $product_category_map_expload[2],
                //             'category_id' => $product_category_map_expload[3],
                //             'level' => $product_category_map_expload[4],
                //             'category_name' => $product_category_map_expload[5],
                //         );
                //     }

                //     // 產品分類節點ID為0，紀錄第一筆產品分類節點ID
                //     if($value['category_node_id'] == 0) {
                //         foreach ($product_category_map_data as $product_category_map_key => $product_category_map_value) {
                //             if($product_category_map_value['node_type'] == 'node') {
                //                 $value['category_node_id'] = $product_category_map_value['category_id'];
                //                 break;
                //             }
                //         }
                //     }
                // }

                $res['table_list'][$key] = $value;
            }
        }

        return $res;
    }

/**
 * 取得產品描述資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_product_description_data($search_data, $type='MULTIPLE')
    {
        $sql = "SELECT product_description.id, product_description.product_id, product_description.topic, product_description.content
                FROM product_list AS product_list
                    LEFT JOIN product_description AS product_description ON product_list.id = product_description.product_id
                WHERE product_list.status = 1 AND product_description.status = 1 ";

        $filter_data = array();

        // 產品描述ID搜尋
        if(isset($search_data['product_description_id']) AND $search_data['product_description_id'] !== '') {
            $sql.= "AND product_description.id = ? ";
            $filter_data[] = $search_data['product_description_id'];
        }

        // 產品ID搜尋
        if(isset($search_data['product_id']) AND $search_data['product_id'] !== '') {
            $sql.= "AND product_list.id = ? ";
            $filter_data[] = $search_data['product_id'];
        }

        $sql.= 'ORDER BY product_description.sort_id';

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 取得產品規格主要資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_product_spec_main_data($search_data, $type='MULTIPLE')
    {
        $sql = "SELECT product_spec_main.id AS spec_main_id, product_spec_detail.id AS spec_detail_id, product_list.id AS product_id,
                       product_spec_main.topic AS spec_main_topic, product_spec_detail.topic AS spec_detail_topic
                FROM product_list AS product_list

                    LEFT JOIN product_spec_main AS product_spec_main ON product_list.id = product_spec_main.product_id
                    LEFT JOIN product_spec_detail AS product_spec_detail ON product_spec_main.id = product_spec_detail.spec_main_id
                WHERE product_list.status = 1 AND product_spec_main.status = 1 AND product_spec_detail.status = 1 ";

        $filter_data = array();

        // 產品規格主要ID搜尋
        if(isset($search_data['product_spec_main_id']) AND $search_data['product_spec_main_id'] !== '') {
            $sql.= "AND product_spec_main.id = ? ";
            $filter_data[] = $search_data['product_spec_main_id'];
        }

        // 產品規格明細ID搜尋
        if(isset($search_data['product_spec_detail_id']) AND $search_data['product_spec_detail_id'] !== '') {
            $sql.= "AND product_spec_detail.id = ? ";
            $filter_data[] = $search_data['product_spec_detail_id'];
        }

        // 產品ID搜尋
        if(isset($search_data['product_id']) AND $search_data['product_id'] !== '') {
            $sql.= "AND product_list.id = ? ";
            $filter_data[] = $search_data['product_id'];
        }

        $sql.= 'ORDER BY product_spec_main.sort_id, product_spec_detail.sort_id ';

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 取得產品規格資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_product_spec_data($search_data, $type='MULTIPLE')
    {
        $sql = "SELECT product_spec.id AS product_spec_id, product_spec.product_id, product_spec.spec_code,
                       product_spec.spec_main_id_1, product_spec.spec_main_id_2, product_spec.spec_detail_id_1, product_spec.spec_detail_id_2,
                       product_spec.spec_detail_name_1, product_spec.spec_detail_name_2, product_spec.ori_price, product_spec.sales_price,
                       product_spec.stock
                FROM product_list AS product_list
                    LEFT JOIN product_spec AS product_spec ON product_list.id = product_spec.product_id
                WHERE product_list.status = 1 AND product_spec.status = 1 ";

        $filter_data = array();

        // 產品ID搜尋
        if(isset($search_data['product_id']) AND $search_data['product_id'] !== '') {
            $sql.= "AND product_list.id = ? ";
            $filter_data[] = $search_data['product_id'];
        }

        // 規格主表ID1搜尋
        if(isset($search_data['spec_main_id_1']) AND $search_data['spec_main_id_1'] !== '') {
            $sql.= "AND product_spec.spec_main_id_1 = ? ";
            $filter_data[] = $search_data['spec_main_id_1'];
        }

        // 規格主表ID2搜尋
        if(isset($search_data['spec_main_id_2']) AND $search_data['spec_main_id_2'] !== '') {
            $sql.= "AND product_spec.spec_main_id_2 = ? ";
            $filter_data[] = $search_data['spec_main_id_2'];
        }

        // 規格明細表ID1搜尋
        if(isset($search_data['spec_detail_id_1']) AND $search_data['spec_detail_id_1'] !== '') {
            $sql.= "AND product_spec.spec_detail_id_1 = ? ";
            $filter_data[] = $search_data['spec_detail_id_1'];
        }

        // 規格明細表ID2搜尋
        if(isset($search_data['spec_detail_id_2']) AND $search_data['spec_detail_id_2'] !== '') {
            $sql.= "AND product_spec.spec_detail_id_2 = ? ";
            $filter_data[] = $search_data['spec_detail_id_2'];
        }

        $sql.= 'ORDER BY product_spec.sort_id ';

        // 根據取得資料類型整理資料
        $res = $this->common->get_data($sql, $filter_data, $type);

        if($type == 'SINGLE') {
            // 有找到資料才整理資料
            if($res['num_rows'] == 1) {
                /**
                 * 整理金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 *
                **/
                $res['result_data']['ori_price']+= 0;
                $res['result_data']['sales_price']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 *
                **/
                $res['result_data']['ori_price_format'] = number_format($res['result_data']['ori_price']);
                $res['result_data']['sales_price_format'] = number_format($res['result_data']['sales_price']);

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
                 *
                **/
                $value['ori_price']+= 0;
                $value['sales_price']+= 0;

                /**
                 * 格式化金額
                 *
                 * ori_price : 原價
                 * sales_price : 銷售價
                 *
                **/
                $value['ori_price_format'] = number_format($value['ori_price']);
                $value['sales_price_format'] = number_format($value['sales_price']);

                // 格式化庫存
                $value['stock_format'] = number_format($value['stock']);

                $res['result_data'][$key] = $value;
            }
        }

        return $res;
    }

/**
 * 修改產品規格資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @param   array       $cond           條件資料
 * @return  array
 */
    public function update_product_spec_data($filed_data, $cond)
    {
        // 讀取陣列輔助函數
        $this->load->helper('array');

        $data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        // 判斷陣列層次，一層直接更新，二層批次更新
        if(muki_array_depth($filed_data) == 1) {
            $res = $this->common->command('update', 'product_spec', $data, $cond);
        } else {
            $res = $this->common->command('update_batch', 'product_spec', $data, $cond);
        }

        return $res;
    }

/**
 * 寫入產品規格庫存異動資料表
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function write_product_spec_stock_logs($filed_data)
    {
        // 讀取陣列輔助函數
        $this->load->helper('array');

        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        // 判斷陣列層次，一層直接更新，二層批次更新
        if(muki_array_depth($filed_data) == 1) {
            $res = $this->common->command('insert', 'product_spec_stock_logs', $data);
        } else {
            $res = $this->common->command('insert_batch', 'product_spec_stock_logs', $data);
        }

        return $res;
    }

/**
 * 取得推薦產品資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_product_recommend_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        // 建立產品規格暫存表
        $product_spec_search_data = array(
            'product_status' => 1,
            'product_spec_status' => 1
        );
        $this->temporary_table_model->create_product_spec_temporary($product_spec_search_data);

        // 建立產品分類地圖資料暫存表
        $this->temporary_table_model->create_product_category_map_data_temporary();

        // 定義現在日期
        $now_date = date('Y-m-d');

        /**
         * 取得產品資料
         *
         * 特別SELECT欄位說明 :
         *
         * product_spec_group :產品規格群組
         *
         * FROM說明 :
         *
         * product_spec_temporary : 產品規格暫存表
         * product_category_map_data_temporary : 產品分類地圖資料暫存表
         *
         * WHERE說明 :
         *
         * (? BETWEEN product_list.start_date AND product_list.end_date) : 產品上架日期符合當前日期
         * product_list.is_finish : 產品需要完整新增完成
         * product_spec.product_spec_group != '' : 產品規格必須有設定
         * product_list.status = 1 : 產品狀態必須開啟
        **/
        $sql = "SELECT recommend_product_list.id, product_recommend.recommend_category_id,
                       recommend_product_list.product_name, recommend_product_list.description, recommend_product_picture.pic AS default_pic,
                       recommend_product_spec.product_spec_group, recommend_product_list.status
                FROM product_list AS product_list
                    LEFT JOIN product_recommend AS product_recommend ON product_list.id = product_recommend.product_id
                    LEFT JOIN product_list AS recommend_product_list ON product_recommend.recommend_product_id = recommend_product_list.id
                    LEFT JOIN product_spec_temporary AS recommend_product_spec ON recommend_product_list.id = recommend_product_spec.product_id
                    LEFT JOIN product_picture AS recommend_product_picture ON recommend_product_list.id = recommend_product_picture.product_id AND recommend_product_picture.list_show = 1
                    LEFT JOIN product_category_map_data_temporary AS recommend_product_category_map_arrange ON recommend_product_list.id = recommend_product_category_map_arrange.product_id AND product_recommend.recommend_category_id = recommend_product_category_map_arrange.category_id
                WHERE (? BETWEEN recommend_product_list.start_date AND recommend_product_list.end_date) AND recommend_product_list.is_finish = 1 AND
                      recommend_product_spec.product_spec_group != '' AND product_list.status = 1 ";
        $filter_data = array($now_date);

        // 產品ID搜尋
        if(isset($search_data['product_id']) AND $search_data['product_id']) {
            if(is_array($search_data['product_id'])) {
                $sql.= "AND product_list.id IN ? ";
            } else {
                $sql.= "AND product_list.id = ? ";
            }

            $filter_data[] = $search_data['product_id'];
        }

        // 推薦產品分類ID搜尋
        if(isset($search_data['product_category_id']) AND $search_data['product_category_id'] !== '') {
            $sql.= "AND recommend_product_category_map_arrange.category_id = ? ";
            $filter_data[] = $search_data['product_category_id'];
        }

        $sql.= "GROUP BY product_recommend.id ORDER BY product_recommend.sort_id ";

        if($type == 'MULTIPLE') {//$type == 'MULTIPLE' OR 
            $res = $this->common->get_data($sql, $filter_data, $type);

            // 根據取得資料類型作處理
            if($type == 'SINGLE') {
                // 有找到資料才做整理
                if($res['num_rows'] == 1) {
                    // 解析產品規格群組
                    $res['result_data']['product_spec_data'] = array();
                    $product_spec_data = array();
                    if($res['result_data']['product_spec_group']) {
                        $product_spec_analysis = explode('###interval###', $res['result_data']['product_spec_group']);

                        foreach ($product_spec_analysis as $product_spec_key => $product_spec_value) {
                            $product_spec_expload = explode('###gap###', $product_spec_value);

                            $product_spec_data[$product_spec_expload[0]] = array(
                                'id' => $product_spec_expload[0],
                                'spec_main_id_1' => $product_spec_expload[1],
                                'spec_main_id_2' => $product_spec_expload[2],
                                'spec_detail_id_1' => $product_spec_expload[3],
                                'spec_detail_id_2' => $product_spec_expload[4],
                                'spec_detail_name_1' => $product_spec_expload[5],
                                'spec_detail_name_2' => $product_spec_expload[6],
                                'ori_price' => $product_spec_expload[7] + 0,
                                'ori_price_format' => number_format($product_spec_expload[7]),
                                'sales_price' => $product_spec_expload[8] + 0,
                                'sales_price_format' => number_format($product_spec_expload[8]),
                                'stock' => $product_spec_expload[9],
                                'stock_format' => number_format($product_spec_expload[9])
                            );
                        }

                        $res['result_data']['product_spec_data'] = $product_spec_data;

                        // 不存在預設顯示的優惠價格時處理
                        if(!isset($res['result_data']['default_sales_price'])) {
                            // 取得第一筆規格資料
                            $first_product_spec_data = current($product_spec_data);

                            // 紀錄第一筆規格ID
                            $res['result_data']['default_spec_id'] = $first_product_spec_data['id'];

                            // 紀錄第一筆規格的原始價格
                            $res['result_data']['default_ori_price'] = $first_product_spec_data['ori_price'];
                            $res['result_data']['default_ori_price_format'] = $first_product_spec_data['ori_price'];

                            // 紀錄第一筆規格的優惠價格
                            $res['result_data']['default_sales_price'] = $first_product_spec_data['sales_price'];
                            $res['result_data']['default_sales_price_format'] = $first_product_spec_data['sales_price_format'];

                            // 紀錄第一筆規格的庫存
                            $res['result_data']['default_stock'] = $first_product_spec_data['stock'];
                            $res['result_data']['default_stock_format'] = $first_product_spec_data['stock_format'];
                        }
                    }

                    // 定義產品描述格式
                    $res['result_data']['description_format'] = nl2br($res['result_data']['brief_description']);

                    // 定義預設圖片，列表用
                    $res['result_data']['default_pic_src'] = ($res['result_data']['default_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$res['result_data']['default_pic']}": '';
                }
            } else {
                // 整理資料
                foreach ($res['result_data'] as $key => $value) {
                    // 解析產品規格群組
                    $value['product_spec_data'] = array();
                    $product_spec_data = array();
                    if($value['product_spec_group']) {
                        $product_spec_analysis = explode('###interval###', $value['product_spec_group']);

                        foreach ($product_spec_analysis as $product_spec_key => $product_spec_value) {
                            $product_spec_expload = explode('###gap###', $product_spec_value);

                            $product_spec_data[$product_spec_expload[0]] = array(
                                'id' => $product_spec_expload[0],
                                'spec_main_id_1' => $product_spec_expload[1],
                                'spec_main_id_2' => $product_spec_expload[2],
                                'spec_detail_id_1' => $product_spec_expload[3],
                                'spec_detail_id_2' => $product_spec_expload[4],
                                'spec_detail_name_1' => $product_spec_expload[5],
                                'spec_detail_name_2' => $product_spec_expload[6],
                                'ori_price' => $product_spec_expload[7] + 0,
                                'ori_price_format' => number_format($product_spec_expload[7]),
                                'sales_price' => $product_spec_expload[8] + 0,
                                'sales_price_format' => number_format($product_spec_expload[8]),
                                'stock' => $product_spec_expload[9],
                                'stock_format' => number_format($product_spec_expload[9])
                            );
                        }

                        $value['product_spec_data'] = $product_spec_data;

                        // 不存在預設顯示的優惠價格時處理
                        if(!isset($value['default_spec_id'])) {
                            // 取得第一筆規格資料
                            $first_product_spec_data = current($product_spec_data);

                            // 紀錄第一筆規格ID
                            $value['default_spec_id'] = $first_product_spec_data['id'];

                            // 紀錄第一筆規格的原始價格
                            $value['default_ori_price'] = $first_product_spec_data['ori_price'];
                            $value['default_ori_price_format'] = $first_product_spec_data['ori_price'];

                            // 紀錄第一筆規格的優惠價格
                            $value['default_sales_price'] = $first_product_spec_data['sales_price'];
                            $value['default_sales_price_format'] = $first_product_spec_data['sales_price_format'];

                            // 紀錄第一筆規格的庫存
                            $value['default_stock'] = $first_product_spec_data['stock'];
                            $value['default_stock_format'] = $first_product_spec_data['stock_format'];
                        }
                    }

                    // 定義產品描述格式
                    $value['description_format'] = nl2br($value['description']);

                    // 定義預設圖片，列表用
                    $value['default_pic_src'] = ($value['default_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$value['default_pic']}": '';

                    $res['result_data'][$key] = $value;
                }
            }
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');

            // 整理資料
            foreach ($res['table_list'] as $key => $value) {
                // 解析產品規格群組
                $value['product_spec_data'] = array();
                $product_spec_data = array();
                if($value['product_spec_group']) {
                    $product_spec_analysis = explode('###interval###', $value['product_spec_group']);

                    foreach ($product_spec_analysis as $product_spec_key => $product_spec_value) {
                        $product_spec_expload = explode('###gap###', $product_spec_value);

                        $product_spec_data[$product_spec_expload[0]] = array(
                            'id' => $product_spec_expload[0],
                            'spec_main_id_1' => $product_spec_expload[1],
                            'spec_main_id_2' => $product_spec_expload[2],
                            'spec_detail_id_1' => $product_spec_expload[3],
                            'spec_detail_id_2' => $product_spec_expload[4],
                            'spec_detail_name_1' => $product_spec_expload[5],
                            'spec_detail_name_2' => $product_spec_expload[6],
                            'ori_price' => $product_spec_expload[7] + 0,
                            'ori_price_format' => number_format($product_spec_expload[7]),
                            'sales_price' => $product_spec_expload[8] + 0,
                            'sales_price_format' => number_format($product_spec_expload[8]),
                            'stock' => $product_spec_expload[9],
                            'stock_format' => number_format($product_spec_expload[9])
                        );
                    }

                    $value['product_spec_data'] = $product_spec_data;

                    // 不存在預設顯示的優惠價格時處理
                    if(!isset($value['default_spec_id'])) {
                        // 取得第一筆規格資料
                        $first_product_spec_data = current($product_spec_data);

                        // 紀錄第一筆規格ID
                        $value['default_spec_id'] = $first_product_spec_data['id'];

                        // 紀錄第一筆規格的原始價格
                        $value['default_ori_price'] = $first_product_spec_data['ori_price'];
                        $value['default_ori_price_format'] = $first_product_spec_data['ori_price'];

                        // 紀錄第一筆規格的優惠價格
                        $value['default_sales_price'] = $first_product_spec_data['sales_price'];
                        $value['default_sales_price_format'] = $first_product_spec_data['sales_price_format'];

                        // 紀錄第一筆規格的庫存
                        $value['default_stock'] = $first_product_spec_data['stock'];
                        $value['default_stock_format'] = $first_product_spec_data['stock_format'];
                    }
                }

                // 定義產品描述格式
                $value['description_format'] = nl2br($value['description']);

                // 定義預設圖片，列表用
                $value['default_pic_src'] = ($value['default_pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/{$value['default_pic']}": '';

                $res['table_list'][$key] = $value;
            }
        }

        return $res;
    }

    /**
     * 取得產品列表圖片
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
     * @return  array
     */

    public function get_product_picture_list($search_data, $type = 'MULTIPLE')
    {
        $sql = "SELECT * FROM product_picture WHERE status = 1 AND list_show = 1 ";

        $filter_data = array();

        // 產品ID搜尋
        if (isset($search_data['product_id']) and $search_data['product_id'] !== '') {
            $sql .= "AND product_picture.product_id IN ? ";
            $filter_data[] = $search_data['product_id'];
        }

        $sql .= 'ORDER BY product_picture.sort_id';

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

    /**
     * 取得產品分類(分層抓取)
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，website
     * @return  array
     */

    public function get_product_category_level($search_data, $type ='MULTIPLE', $page_variable = array(),$language_code='tw')
    {

        $table_name="product_category";
        $trans_table="product_category_trans";    

        $sql = "SELECT {$trans_table}.*, {$table_name}.* FROM {$table_name} 
                LEFT JOIN {$trans_table} ON {$table_name}.id= {$trans_table}.category_id AND {$trans_table}.language_code= ? 
                WHERE status = 1  ";

        $filter_data = array($language_code);

        // 產品分類ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== '') {

            $sql .= "AND {$table_name}.id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 產品分類層級搜尋
        if (isset($search_data['level']) and $search_data['level'] !== '') {

            $sql .= "AND level = ? ";
            $filter_data[] = $search_data['level'];
        }

        // 產品分類層級搜尋
        if (isset($search_data['parent_id']) and $search_data['parent_id'] !== '') {

            $sql .= "AND parent_id = ? ";
            $filter_data[] = $search_data['parent_id'];
        }

        $sql .= 'ORDER BY sort_id ASC';

        if ($type == 'MULTIPLE' or $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        }else{
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }
        return $res;
    }

    /**
     * 取得產品分類列表()
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，website
     * @return  array
     */

    public function get_product_category_list($search_data, $page_variable = array())
    {

        $sql = "SELECT pc.* FROM product_category AS pc
                LEFT JOIN product_category_map AS pcm ON pcm.category_id = pc.id AND pcm.node_type = 'node'
                LEFT JOIN product_list AS pl ON pcm.product_id = pl.id AND pcm.node_type = 'node' WHERE pc.status = 1 ";

        $filter_data = array();

        // 產品分類層級搜尋
        if (isset($search_data['level']) and $search_data['level'] !== '') {

            $sql .= "AND pc.level = ? ";
            $filter_data[] = $search_data['level'];
        }

        // 產品分類關鍵字搜尋(SL No.碩隆編號, Standard各國規範, Series各國牌號, 產品名稱)
        if (isset($search_data['keyword']) and $search_data['keyword'] !== '') {

            $sql .= "AND (pl.product_name LIKE ? OR pl.slno LIKE ? OR pl.standard LIKE ? OR pl.series LIKE ? ) ";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
            $filter_data[] = "%{$search_data["keyword"]}%";
        }

        // 產品分類層級搜尋
        if (isset($search_data['parent_id']) and $search_data['parent_id'] !== '') {
            $sql .= "AND pc.parent_id = ? ";
            $filter_data[] = $search_data['parent_id'];
        }

        //定義搜尋單位
        $ring_type = (isset($search_data['ring_type'])? $search_data['ring_type']:1);
        // od搜尋
        if (isset($search_data['od_min']) and $search_data['od_min'] !== '') {
            if ($ring_type==1) {
                $sql .= "AND pl.od_inch >= ? ";
            }else if($ring_type == 2){
                $sql .= "AND pl.od_metric >= ? ";
            }
            $filter_data[] = $search_data['od_min'];
        }
        if (isset($search_data['od_max']) and $search_data['od_max'] !== '') {
            if ($ring_type == 1) {
                $sql .= "AND pl.od_inch <= ? ";
            } else if ($ring_type == 2) {
                $sql .= "AND pl.od_metric <= ? ";
            }
            $filter_data[] = $search_data['od_max'];
        }

        // id搜尋
        if (isset($search_data['id_min']) and $search_data['id_min'] !== '') {
            if ($ring_type == 1) {
                $sql .= "AND pl.id_inch >= ? ";
            } else if ($ring_type == 2) {
                $sql .= "AND pl.id_metric >= ? ";
            }
            $filter_data[] = $search_data['id_min'];
        }
        if (isset($search_data['id_max']) and $search_data['id_max'] !== '') {
            if ($ring_type == 1) {
                $sql .= "AND pl.id_inch <= ? ";
            } else if ($ring_type == 2) {
                $sql .= "AND pl.id_metric <= ? ";
            }
            $filter_data[] = $search_data['id_max'];
        }

        // bt搜尋
        if (isset($search_data['bt_min']) and $search_data['bt_min'] !== '') {
            if ($ring_type == 1) {
                $sql .= "AND pl.bt_inch >= ? ";
            } else if ($ring_type == 2) {
                $sql .= "AND pl.bt_metric >= ? ";
            }
            $filter_data[] = $search_data['bt_min'];
        }
        if (isset($search_data['bt_max']) and $search_data['bt_max'] !== '') {
            if ($ring_type == 1) {
                $sql .= "AND pl.bt_inch <= ? ";
            } else if ($ring_type == 2) {
                $sql .= "AND pl.bt_metric <= ? ";
            }
            $filter_data[] = $search_data['bt_max'];
        }

        $sql .= 'GROUP BY pc.id ORDER BY pc.sort_id ASC';



        $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        $category_list['category1']=0;
        $category_list['category2']=0;
        $category_list['category3']=0;
        $category_list['category_name1']='';
        $category_list['category_name2']='';
        $category_list['category_name3']='';

        // 產品分類層級搜尋
        if (isset($search_data['parent_id']) and $search_data['parent_id'] !== '') {
            $sql .= "AND pc.parent_id = ? ";
            $filter_data[] = $search_data['parent_id'];
            $parent_id=$search_data['parent_id'];

            $level_now=$this->common->get_data_f1('level','product_category','id='.$parent_id);

            
            $res['level_now']=$level_now;
            if($level_now==1){
                $category_list['category1']=$parent_id;
             }elseif($level_now==2){
                $category_list['category1']=$this->common->get_data_f1('parent_id','product_category','id='.$parent_id);
                $category_list['category2']=$parent_id;
            }elseif($level_now==3){
                $category_list['category3']=$parent_id;
                $category_list['category2']=$this->common->get_data_f1('parent_id','product_category','id='.$parent_id);
                $category_list['category1']=$this->common->get_data_f1('parent_id','product_category','id='.$category_list['category2']);
            }

            $category_list['category_name1']=$this->common->get_data_f1('category_name','product_category','id='.$category_list['category1']);
            $category_list['category_name2']=$this->common->get_data_f1('category_name','product_category','id='.$category_list['category2']);
            $category_list['category_name3']=$this->common->get_data_f1('category_name','product_category','id='.$category_list['category3']);
        }
        $res['category_list']= $category_list;
        return $res;
    }

    public function get_product_list($search_data, $page_variable = array(), $language_code='tw')
    {
        $filter_data= [];
        $sql = "SELECT DISTINCT pl.id, pl_trans.product_name as title, pl_trans.brief_description
                , CONCAT('/product/detailed/', pl.path_name) as page_url
                , CASE
                    WHEN pp.pic IS NULL 
                    THEN '/assets/images/no_product.png'
                    ELSE CONCAT('/assets/uploads/ori/', pp.pic)    
                END AS pic_src
        
                FROM product_category_map AS pm 
                LEFT JOIN product_list AS pl ON pl.id = pm.product_id 
                LEFT JOIN product_list_trans as pl_trans ON pl.id= pl_trans.product_id AND pl_trans.language_code = '{$language_code}'
                LEFT JOIN product_picture AS pp ON pp.product_id = pm.product_id AND pp.language_code = '{$language_code}' ";

        if (isset($search_data['level']) and $search_data['level'] !== '') {
            $sql.=" LEFT JOIN  product_category_map AS pm2 ON pm.product_id=pm2.product_id AND pm2.level= " .($search_data['level']+1) ;
        }
        $sql.=" WHERE pl.status = 1 AND (pp.pic IS NULL OR (pp.status = 1 AND pp.list_show = 1)) ";


        // $filter_data= array($language_code);
        // 產品分類層級搜尋
        if (isset($search_data['parent_id']) and $search_data['parent_id'] !== '') {
            $sql .= "AND pm.category_id = ? ";
            $filter_data[] = $search_data['parent_id'];
        }

        // 產品分類層級，篩選掉還有下一層的
        if (isset($search_data['level']) and $search_data['level'] !== '') {
            $sql .= "AND pm.level = ? AND ISNULL(pm2.product_id) ";
            $filter_data[] = $search_data['level'];
        }

        // 產品文字搜尋
        if (isset($search_data['search_text']) and $search_data['search_text'] !== '') {
            // 使用escape_like_str()防止 SQL Injection
            $search_text= rawurldecode($search_data['search_text']);

            $sql.=" AND (pl_trans.product_name LIKE '%" . $this->db->escape_like_str($search_text)."%' ESCAPE '!'"; 
            $sql.="OR pl.product_model LIKE '%" . $this->db->escape_like_str($search_text)."%' ESCAPE '!')";
        }


        $sql .= ' ORDER BY pl.sort_id ';

        // muki_printr($sql);exit;

        $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'Website');

        //         // 產品分類層級搜尋
        // $category_list['category1']=0;
        // $category_list['category2']=0;
        // $category_list['category3']=0;
        // $category_list['category_name1']='';
        // $category_list['category_name2']='';
        // $category_list['category_name3']='';

        // // 產品分類層級搜尋
        // if (isset($search_data['parent_id']) and $search_data['parent_id'] !== '') {
        //     $sql .= "AND pc.parent_id = ? ";
        //     $filter_data[] = $search_data['parent_id'];
        //     $parent_id=$search_data['parent_id'];

        //     $level_now=$this->common->get_data_f1('level','product_category','id='.$parent_id);

            
        //     $res['level_now']=$level_now;
        //     if($level_now==1){
        //         $category_list['category1']=$parent_id;
        //      }elseif($level_now==2){
        //         $category_list['category1']=$this->common->get_data_f1('parent_id','product_category','id='.$parent_id);
        //         $category_list['category2']=$parent_id;
        //     }elseif($level_now==3){
        //         $category_list['category3']=$parent_id;
        //         $category_list['category2']=$this->common->get_data_f1('parent_id','product_category','id='.$parent_id);
        //         $category_list['category1']=$this->common->get_data_f1('parent_id','product_category','id='.$category_list['category2']);
        //     }

        //     $category_list['category_name1']=$this->common->get_data_f1('category_name','product_category_trans','category_id= ? AND language_code= ? ', array($category_list['category1'], $language_code));
        //     $category_list['category_name2']=$this->common->get_data_f1('category_name','product_category_trans','category_id= ? AND language_code= ? ', array($category_list['category2'], $language_code));
        //     $category_list['category_name3']=$this->common->get_data_f1('category_name','product_category_trans','category_id= ? AND language_code= ? ', array($category_list['category3'], $language_code));                
            
        // }
        // $res['category_list']= $category_list;
        return $res;


    }

    // 取得子分類的列表
    public function get_product_category_child($search_data, $page_variable = array(), $language_code='tw')
    {
        $filter_data= [];
        $sql = "SELECT category_name as title, `description` as brief_description
                , CONCAT('/product/list/', pc.path_name) as page_url
                , CASE
                    WHEN COALESCE(pc_trans.pic, '') = '' 
                    THEN '/assets/images/no_product.png'
                    ELSE CONCAT('/assets/uploads/ori/', pc_trans.pic)    
                END AS pic_src
                , COUNT(DISTINCT pcm.product_id) AS count
                FROM product_category AS pc 
                LEFT JOIN product_category_trans AS pc_trans ON pc.id = pc_trans.category_id AND pc_trans.language_code = '{$language_code}' 
                LEFT JOIN product_category_map AS pcm ON pcm.category_id = pc.id 
                LEFT JOIN product_list AS pl ON pl.id = pcm.product_id 

                WHERE pc.status = 1 AND pc.parent_id = ? AND pl.status>0
                GROUP BY pc.id";


        $filter_data[] = $search_data['parent_id'];
        $sql .= ' ORDER BY pc.sort_id ';

        $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'Website');




        return $res;

    }


    public function get_product_related($product_category_id, $language='tw')
    {

        if(!empty($product_category_id)){
            $product_related=array();

            $res =$this->db->select('pl.*, plt.product_name')
                ->from("product_list as pl")
                ->join('product_list_trans as plt', 'pl.id = plt.product_id')
                ->join('product_category_map as pcm', 'pcm.product_id= pl.id')
                ->where('pcm.node_type','node')
                ->where('pl.status', 1)
                ->where('pcm.category_id',$product_category_id)
                ->where('plt.language_code', $language)
                ->get()->result_array();
                
            
            $product_related= $res;

            // 商品照片
            $folder_src= "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/";
            foreach($product_related as $key => $related){
                $res= $this->db->select('pic')->from('product_picture')
                    ->where('product_id',$related['id'])
                    ->where('list_show',1)
                    ->where('status',1)
                    ->where('language_code',$language)
                    ->order_by('sort_id','ASC')
                    ->limit(1)->get()->result_array();
                if(isset($res[0]['pic'])){
                    $product_related[$key]['default_pic_src']= $folder_src.$res[0]['pic'];
                } else{
                    $product_related[$key]['default_pic_src']= $folder_src.'no_photo.png';
                }
            }
        } else{
            $product_related= array();
        }

        return $product_related;        
    }



    public function get_product_hot($search_data,$language_code='tw')
    {

        $product_hot=array();
        
        $folder_src= "{$this->upload_path}/{$this->pic_size_list['product_picture_pic']}/";

        $query =$this->db->select("pl.id as product_id, pl_trans.product_name, pp.pic, 
                IF(pl.path_name = '' OR pl.path_name IS NULL, '', CONCAT('/product/detailed/', pl.path_name)) as page_url, 
                IF(pp.pic = '' OR pp.pic IS NULL, 'no_photo.png', CONCAT('{$folder_src}', pp.pic)) as default_pic_src")
            ->from("product_list as pl")
            ->join('product_picture as pp', 'pp.product_id= pl.id')
            ->join('product_category_map as pcm', 'pcm.product_id = pl.id')
            ->join('product_list_trans as pl_trans', 'pl.id= pl_trans.product_id');

        if (!empty($search_data['category_node_id'])) {
            $query = $query->where('pcm.category_id', $search_data['category_node_id']);
        }

        $res = $query                  
            ->where('pl.hot',1)
            ->where('pl.status',1)
            ->where('pp.language_code', $language_code)
            ->where('pp.list_show',1)
            ->where('pp.status',1)
            ->where('pl_trans.language_code', $language_code)
            ->group_by('pl.id')
            ->order_by('pp.sort_id')
            ->get()->result_array();


        return $res;        
    }

    public function get_product_category_map($category_id,$language_code='tw')
    {

        $table_name="product_category";
        $trans_table= "product_category_trans";

        $search_data['parent_id']= $category_id;
        $max_level= $this->common->get_data_f1('max(level)', "{$table_name}");

        $sql = "SELECT pc.* FROM {$table_name} AS pc
                LEFT JOIN product_category_map AS pcm ON pcm.category_id = pc.id AND pcm.node_type = 'node'
                LEFT JOIN product_list AS pl ON pcm.product_id = pl.id AND pcm.node_type = 'node' WHERE pc.status = 1 ";

        $filter_data = array();

        $sql .= 'GROUP BY pc.id ORDER BY pc.sort_id ASC';

        $res = $this->common->get_data($sql, $filter_data);

        // 給予預設值
        for($lv=1; $lv<= $max_level; $lv++){
            $category_list['category'.$lv]=0;
            $category_list['category_name'.$lv]='';
            $category_list['category_path'.$lv]='';            
        }


        // 產品分類層級搜尋
        if (isset($search_data['parent_id']) and $search_data['parent_id'] !== '') {
            $sql .= "AND pc.parent_id = ? ";
            $filter_data[] = $search_data['parent_id'];
            $parent_id=$search_data['parent_id'];

            $level_now=$this->common->get_data_f1('level',"{$table_name}",'id='.$parent_id);

            
            $res['level_now']=$level_now;

            //由最大分類階層回推上層的分類
            for($lv=$level_now; $lv>0 ; $lv--){
                if($lv==$level_now){
                    $category_list['category'.$lv]=$parent_id;
                    $category_list['category_path'.$lv]=$this->common->get_data_f1('path_name','product_category','id='.$parent_id);                   
                } else{
                    $category_list['category'.$lv]=$this->common->get_data_f1('parent_id','product_category','id='.$parent_id);
                    $category_list['category_path'.$lv]= $this->common->get_data_f1('path_name','product_category','id= ? ',$category_list['category'.$lv]);                  
                    $parent_id= $category_list['category'.$lv];
                }





                $category_list['category_name'.$lv]=$this->common->get_data_f1('category_name',"{$trans_table}",'category_id= ? AND language_code= ? ', array($category_list['category'.$lv],$language_code));

            }

        }
        $res['category_list']= $category_list;
        return $res;        
    }
    public function get_product_category_map_all($language_code='tw')
    {

        $table_name="product_category";
        $trans_table= "product_category_trans";

        $max_level= $this->common->get_data_f1('max(level)', "{$table_name}");

        $sql = "SELECT DISTINCT pc.*, {$trans_table}.category_name FROM `product_category` AS pc 
                LEFT JOIN {$trans_table} ON {$trans_table}.category_id = pc.id AND {$trans_table}.language_code = ?
                LEFT JOIN product_category_map AS pcm ON pc.id = pcm.category_id 
                LEFT JOIN product_list AS pl ON pcm.product_id = pl.id 
                WHERE pcm.product_id IS NOT NULL AND pc.status=1 AND pl.status>0
                order by pc.sort_id";
            
        $filter_data = array($language_code);


        $res = $this->common->get_data($sql, $filter_data);
        $res = $res['result_data'];
        
        $category_list= array();
        
        foreach($res as $val){
            $category_list[$val['level']][]= $val;
        }
        ksort($category_list);
        
        return $category_list;        
    }
}
