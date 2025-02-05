<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_banner extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}


        //首頁區塊管理-----------------------------------------------------------------------------------------------------------

    //BANNER列表-----------------------------------------------------------------------------------------------------------
    //首頁橫幅管理入口
    public function banner_portal($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class']   = 'cms_banner';
        $_SESSION['left_list_sub_class']    = 'banner_portal';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/banner_list_add/";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_list_multiple_del/{$this->data['uri_second']}";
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
        $search_data = array('keyword' => '','status_sel' => '' , 'start_time' =>'', 'end_time' => '' );

        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        $sql = "SELECT COUNT(*) AS totle FROM banner_list WHERE status = 1 ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, "SINGLE");
        $banner_totle = $res['result_data']['totle'];

        $this->data['table_list'] = array(

            'img' => array(
                'name' => '多圖輪播',
                'banner_type' => 1,
                'btn_str' => '編輯('. $banner_totle.')',
                'edit_url' => '/cms_banner/banner_list'
            ),
            'mp4' => array(
                'name' => '影片',
                'banner_type' => 2,
                'btn_str' => '編輯',
                'edit_url' => '/cms_banner/banner_file_edit'
            )
        );

        // $this->data['SystemSetting'] = SystemSetting::find(1);
        $filter_data = array(1);
        $this->data['banner_type'] = $this->common->get_data_f1('banner_type', 'banner_video', 'id = ?', $filter_data);

        $this->load->view('/cms/index/banner_portal.html',$this->data);
    }

    public function banner_list($lang_code='', $page=1)
    {

        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;
        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'banner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/banner_add/{$lang_code}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "banner_list";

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
        $search_data = array('keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM banner_list
                WHERE `status` >-2 AND language_code = ? ";
        $filter_data = array();
        $filter_data[] = $lang_code;

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (url_link LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/banner_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/banner_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/banner_del/{$value['id']}";

            // 定義圖片路徑
            $value['pic_pc_src'] = ($value['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$value['pic_pc']}" : '';

            $this->data['table_list'][$key] = $value;
            //頁面分類
            $this->data['table_list'][$key]['type_name']= $this->data['_phrase']['banner_type'][$value['type']];

        }

        $this->load->view('/cms/index/banner_list.html',$this->data);
    }

    public function banner_add($lang_code='')
    {

        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;
        $this->data['language_code'] = $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'banner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                             //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/banner_add_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','banner_list', ' `status` > -2');

        // 取得頁面類別
        $this->data['banner_type'] =  $this->data['_phrase']['banner_type']; 
// muki_printr($this->data['banner_type'] );exit;

        $this->load->view('/cms/index/banner_add.html',$this->data);
    }

    public function banner_add_check()
    {
        $table_name = 'banner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        if (isset($_FILES["pic_pc"]["tmp_name"])){

            // 記錄上傳資料
            $files_elem_name = 'pic_pc';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                if($_FILES['pic_pc']['type']=='image/webp'){

                    $upload_config = array(
                        'upload_path' => $save_path,
                        'file_name' => $result_data['file_name'],
                        'allowed_types' => '*',
                        'max_size' => '102400000',
                    );
        
                    $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
                } else{
                    // 做縮圖
                    muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
                }

            }
        }

        if (isset($_FILES["pic_pc2"]["tmp_name"])){

            // 記錄上傳資料
            $files_elem_name = 'pic_pc2';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc2"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data2 = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data2 != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                if($_FILES['pic_pc2']['type']=='image/webp'){

                    $upload_config = array(
                        'upload_path' => $save_path,
                        'file_name' => $result_data2['file_name'],
                        'allowed_types' => '*',
                        'max_size' => '102400000',
                    );
        
                    $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
                } else{
                    // 做縮圖
                    muki_ImageResize("{$ori_path}/{$result_data2['file_name']}", "{$save_path}/{$result_data2['file_name']}", $pic_data['width'], $pic_data['height'], 80);
                }
            }
        }

        // 記錄上傳資料  (手機版)
        if (isset($_FILES["pic_mobile"])){
            $files_elem_name = 'pic_mobile';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data_mobile = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data_mobile != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                if($_FILES['pic_mobile']['type']=='image/webp'){

                    $upload_config = array(
                        'upload_path' => $save_path,
                        'file_name' => $result_data_mobile['file_name'],
                        'allowed_types' => '*',
                        'max_size' => '102400000',
                    );
        
                    $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
                } else{
                    // 做縮圖
                    muki_ImageResize("{$ori_path}/{$result_data_mobile['file_name']}", "{$save_path}/{$result_data_mobile['file_name']}", $pic_data['width'], $pic_data['height'], 80);
                }
            }
        }

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('banner_list',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'language_code' => $post_data['language_code'],
            'sort_id' => $sort_id,
            'pic_pc' => isset($result_data['file_name']) ? $result_data['file_name'] : '',
            'pic_pc2' => isset($result_data2['file_name']) ? $result_data2['file_name'] : '',            
            'pic_mobile' => (isset($result_data_mobile['file_name']) ? $result_data_mobile['file_name'] : ''),
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);


        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array('BANNER_ADD','新增橫幅區塊'));        

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function banner_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'banner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/banner_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 顯示資料
        $sql = "SELECT * FROM banner_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義圖片路徑
        $this->data['form_list']['pic_pc_src'] = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$this->data['form_list']['pic_pc']}" : '';
        $this->data['form_list']['pic_pc2_src'] = ($this->data['form_list']['pic_pc2'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$this->data['form_list']['pic_pc2']}" : '';        
        $this->data['form_list']['pic_mobile_src'] = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_mobile']}/{$this->data['form_list']['pic_mobile']}" : '';

        // 取得頁面類別
        $this->data['banner_type'] =  $this->data['_phrase']['banner_type'];         

        $this->load->view('/cms/index/banner_edit.html',$this->data);
    }

    public function banner_edit_check()
    {
        $table_name = 'banner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        if (isset($_FILES["pic_pc"]["tmp_name"])){

            // 定義舊上傳資料
            $filter_data = array($id);
            $old_file = $this->common->get_data_f1('pic_pc',$table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

            // 記錄上傳資料
            $files_elem_name = 'pic_pc';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                $input_data['pic_pc'] = $result_data['file_name'];

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                if($_FILES['pic_pc']['type']=='image/webp'){

                    $upload_config = array(
                        'upload_path' => $save_path,
                        'file_name' => $result_data['file_name'],
                        'allowed_types' => '*',
                        'max_size' => '102400000',
                    );
        
                    muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$save_path,1);

                } else{
                    if (!is_dir($save_path)) {
                        mkdir($save_path, 0777);
                    }
                    // 刪除舊縮圖
                    muki_file_del("{$save_path}/{$old_file}");
    
                    // 做縮圖
                    muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
                }

            }
        }

        if (isset($_FILES["pic_pc2"]["tmp_name"])){

            // 定義舊上傳資料
            $filter_data = array($id);
            $old_file = $this->common->get_data_f1('pic_pc2',$table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

            // 記錄上傳資料
            $files_elem_name = 'pic_pc2';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc2"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                $input_data['pic_pc2'] = $result_data['file_name'];

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                if($_FILES['pic_pc2']['type']=='image/webp'){

                    $upload_config = array(
                        'upload_path' => $save_path,
                        'file_name' => $result_data['file_name'],
                        'allowed_types' => '*',
                        'max_size' => '102400000',
                    );
        
                    muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$save_path,1);

                } else{
                    if (!is_dir($save_path)) {
                        mkdir($save_path, 0777);
                    }
                    // 刪除舊縮圖
                    muki_file_del("{$save_path}/{$old_file}");
    
                    // 做縮圖
                    muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
                }


            }
        }

        if (isset($_FILES["pic_mobile"])){
            // 定義舊上傳資料 （手機版圖片）
            $filter_data = array($id);
            $old_file = $this->common->get_data_f1('pic_mobile',$table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

            // 記錄上傳資料
            $files_elem_name = 'pic_mobile';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                $pic_data = muki_getPicSize($size_name);

                $input_data['pic_mobile'] = $result_data['file_name'];

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                if($_FILES['pic_mobile']['type']=='image/webp'){

                    $upload_config = array(
                        'upload_path' => $save_path,
                        'file_name' => $result_data['file_name'],
                        'allowed_types' => '*',
                        'max_size' => '102400000',
                    );
        
                    muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$save_path,1);

                } else{
                    // 刪除舊縮圖
                    muki_file_del("{$save_path}/{$old_file}");

                    // 做縮圖
                    muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
                }

            }
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);
    }


    public function banner_del($id)
    {
        $table_name = 'banner_list';
        $table_sub_name = 'banner_list';

        if($id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array('status'=>'-2'),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']} ID: ({$value})");
            $this->common->command('update',$table_name,$data,'cms_delete_after',$send_value);
        }
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function banner_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->banner_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function banner_file_edit()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'banner_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改影片";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/banner_file_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM banner_video WHERE 1 ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, "SINGLE");
        $this->data['form_list'] = $res['result_data'];

        $this->load->view('/cms/index/banner_file_edit.html', $this->data);
    }

    public function banner_file_edit_check()
    {
        $table_name = 'banner_video';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id = $post_data['id'];

        // 記錄上傳資料
        $files_elem_name = 'banner_file';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["banner_file"]["tmp_name"];                   //上傳檔案暫存檔名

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
                $file_name = 'banner_file' . date("YmdHis" . rand(1, 999));
            }

            $upload_config = array(
                'upload_path' => $save_path,
                'file_name' => $file_name,
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $filter_data = array(1);
            $video_name = $this->common->get_data_f1('video_file', 'banner_video', 'id = ?', $filter_data);
            $video_name = isset($video_name)?$save_path.'/'. $video_name:'';
            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $video_name, '1');
        }
        // 修改資料
        $data = array(
            'filed_data' => array(
                "video_file"=>isset($result_data)? $result_data['file_name']:'',
                "video_file_topic" => $post_data['banner_file_topic'],
                'modifier' => $_SESSION['admin_info']['account'],
                'modify_time' => date('Y-m-d H:i:s')
            ),
            'cond' => array('id' => 1)
        );

        $this->common->command('update', $table_name, $data);


        redirect($_SESSION['go_back_page']['url']);
    }

    public function inbanner_list($lang_code='', $page=1)
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;
        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'inbanner_list';


        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/inbanner_add/{$lang_code}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/inbanner_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "inbanner_list";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        // 定義頁面
        $this->data['banner_type'] = $this->data['_phrase']['banner_type'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword'=>'', 'status_sel' => '','type'=>'');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM inbanner_list
                WHERE `status` >-2 AND language_code = ? ";
        $filter_data = array();
        $filter_data[] = $lang_code;

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (url_link LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

                // 定義狀態搜尋
        if($this->data["type"] != "") {
            $sql.= "AND type = ? ";
            $filter_data[] = $this->data["type"];
        }

        $sql.= "ORDER BY sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/inbanner_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/inbanner_del/{$value['id']}";

            // 定義圖片路徑
            $value['pic_pc_src'] = ($value['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$value['pic_pc']}" : '';

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/index/inbanner_list.html',$this->data);
    }

    public function inbanner_add($lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;
        $this->data['language_code'] = $lang_code;
        
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'inbanner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 定義頁面
        $this->data['banner_type'] = $this->data['_phrase']['banner_type'];

        // muki_printr($this->data['banner_type']);exit;

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                             //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/inbanner_add_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','inbanner_list', ' `status` > -2');

        $this->load->view('/cms/index/inbanner_add.html',$this->data);
    }

    public function inbanner_add_check()
    {
        $table_name = 'inbanner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'inbanner_list_'.date("YmdHis".rand(1,999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
            $pic_data = muki_getPicSize($size_name);

            // 定議原檔路徑
            $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            // 做縮圖
            muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
        }

        // 記錄上傳資料  (手機版)
        if (isset($_FILES["pic_mobile"])){
            $files_elem_name = 'pic_mobile';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'inbanner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data_mobile = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data_mobile != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 做縮圖
                muki_ImageResize("{$ori_path}/{$result_data_mobile['file_name']}", "{$save_path}/{$result_data_mobile['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }
        }

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('inbanner_list',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'pic_pc' => $result_data['file_name'],
            'pic_mobile' => (isset($result_data_mobile['file_name']) ? $result_data_mobile['file_name'] : ''),
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function inbanner_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_banner';
        $_SESSION['left_list_sub_class'] = 'inbanner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

                // 定義頁面
        $this->data['banner_type'] = $this->data['_phrase']['banner_type'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/inbanner_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 顯示資料
        $sql = "SELECT * FROM inbanner_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義圖片路徑
        $this->data['form_list']['pic_pc_src'] = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$this->data['form_list']['pic_pc']}" : '';

        $this->data['form_list']['pic_mobile_src'] = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_mobile']}/{$this->data['form_list']['pic_mobile']}" : '';

        $this->load->view('/cms/index/inbanner_edit.html',$this->data);
    }

    public function inbanner_edit_check()
    {
        $table_name = 'inbanner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('pic_pc',$table_name,'id = ? ',$filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'inbanner_'.date("YmdHis".rand(1,999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['banner_pc'];
            $pic_data = muki_getPicSize($size_name);

            $input_data['pic_pc'] = $result_data['file_name'];

            // 定議原檔路徑
            $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";

            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }
            // 刪除舊縮圖
            muki_file_del("{$save_path}/{$old_file}");

            // 做縮圖
            muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
        }


        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);

    }

    public function inbanner_del($id)
    {
        $table_name = 'inbanner_list';

        if($id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array('status'=>'-2'),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']} ID: ({$value})");
            $this->common->command('update',$table_name,$data,'cms_delete_after',$send_value);
        }
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function inbanner_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->inbanner_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
}
