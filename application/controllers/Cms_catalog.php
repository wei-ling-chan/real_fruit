<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_catalog extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

//型錄列表-----------------------------------------------------------------------------------------------------------
    public function catalog_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_catalog';
        $_SESSION['left_list_sub_class'] = 'catalog_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/catalog_list_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/catalog_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "catalog_list";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM catalog_list
                WHERE `status` > -2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (title LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " ORDER BY catalog_list.sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);

        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        $list = array();
        $list_ids = '';
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/catalog_list_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/catalog_list_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/catalog/catalog_list.html',$this->data);
    }

    public function catalog_list_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_catalog';
        $_SESSION['left_list_sub_class'] = 'catalog_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/catalog_list_add_check';                   //定義處理頁面連結

        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
        $this->data['pic_size']      = $this->data['_pic_size_list']['catalog_pic'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','catalog_list', ' `status` > -2 ');

        $this->load->view('/cms/catalog/catalog_list_add.html',$this->data);
    }

    public function catalog_list_add_check()
    {
        $table_name = 'catalog_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

    // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('catalog_list',' `status` > -2 ',$sort_radio,$sort_value);

        // 記錄上傳資料
        $files_elem_name = 'pdf_file';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pdf_file"]["tmp_name"];                   //上傳檔案暫存檔名
        $files_name = $_FILES["pdf_file"]["name"];                          //上傳檔案名稱

        //有上傳檔案
        if (!empty($files_tmp_name)) {

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
             **/

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {

                $file_name = $post_data['file_name'];
            } else {
                $file_name = 'pdf_file' . date("YmdHis" . rand(1, 999));
            }

            $upload_config = array(
                'upload_path' => $save_path,
                'file_name' => $file_name,
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);
        }

        // 整理輸入資料
        $append_data = array(
            "pdf_file" => isset($result_data) ? $result_data['file_name'] : '',
            "files_name" => $files_name,
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取得圖片寬高設定與路徑
        $pic_size_pic             = $this->data['_phrase']['pic_size_list']['catalog_pic'];
        $pic_size_pic_detail      = muki_getPicSize($pic_size_pic);

        // 記錄上傳資料
        $files_elem_name = 'pic'; //上傳元素名稱
        $files_tmp_name  = $_FILES["pic"]["tmp_name"]; //上傳檔案暫存檔名
        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
         **/
        $upload_config = array(
            'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name'     => 'catalog_' . date("YmdHis" . rand(1, 999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size'      => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);

        // 有上傳圖片才做圖片處理
        if ($result_data != '') {
            $input_data['pic'] = $result_data['file_name'];

            // 判斷縮圖資料夾是否存在，不存在就建立
            $thumb_dir = "assets/uploads/{$pic_size_pic}/";
            $this->load->helper('file');
            muki_produced_dir($thumb_dir);


            muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
        }

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function catalog_list_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_catalog';
        $_SESSION['left_list_sub_class'] = 'catalog_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/catalog_list_edit_check';                  //定義處理頁面連結

        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
        $this->data['pic_size']      = $this->data['_pic_size_list']['catalog_pic'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 定義存檔路徑
        $this->data['save_path']= "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM catalog_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義圖片路徑
        $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['catalog_pic']}/{$this->data['form_list']['pic']}" : '';

        $this->load->view('/cms/catalog/catalog_list_edit.html',$this->data);
    }

    public function catalog_list_edit_check()
    {
        $table_name = 'catalog_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 記錄上傳資料
        $files_elem_name = 'pdf_file';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pdf_file"]["tmp_name"];                   //上傳檔案暫存檔名
        $files_name = $_FILES["pdf_file"]["name"];                          //上傳檔案名稱

        //有上傳檔案
        if (!empty($files_tmp_name)) {

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
             **/

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {

                $file_name = $post_data['file_name'];
            } else {
                $file_name = 'pdf_file' . date("YmdHis" . rand(1, 999));
            }

            $upload_config = array(
                'upload_path' => $save_path,
                'file_name' => $file_name,
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $filter_data = array(1);
            $video_name = $this->common->get_data_f1('pdf_file', 'catalog_list', 'id = ?', $filter_data);
            $video_name = isset($video_name) ? $save_path . '/' . $video_name : '';
            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $video_name, '1');
        }

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            "pdf_file" => isset($result_data) ? $result_data['file_name'] : '',
            "files_name" => $files_name,
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取得圖片寬高設定與路徑
        $pic_size_pic             = $this->data['_phrase']['pic_size_list']['catalog_pic'];
        $pic_size_pic_detail      = muki_getPicSize($pic_size_pic);

        // 定義舊上傳資料
        $filter_data   = array($id);
        $old_file      = $this->common->get_data_f1('pic', $table_name, 'id = ? ', $filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic'; //上傳元素名稱
        $files_tmp_name  = $_FILES["pic"]["tmp_name"]; //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
         **/
        $upload_config = array(
            'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name'     => 'catalog_' . date("YmdHis" . rand(1, 999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size'      => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $ori_file_path, 1);

        // 有上傳圖片才做圖片處理
        if ($result_data != '') {
            $input_data['pic'] = $result_data['file_name'];

            // 刪除舊縮圖
            muki_file_del('./assets/uploads/' . $pic_size_pic . '/' . $old_file);

            // 做縮圖
            muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], 'assets/uploads/' . $pic_size_pic . '/' . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
        }


        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function catalog_list_del($id)
    {
        $table_name = 'catalog_list';

        if ($id == '') {
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql         = "SELECT id FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $table_name, $data);
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function catalog_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->catalog_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
}
