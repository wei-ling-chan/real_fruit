<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_tech extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
         
    }

//技術支援列表-----------------------------------------------------------------------------------------------------------
    public function tech_list($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_list';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/tech_list_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/tech_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "tech_list";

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
        $sql = "SELECT tech_list_trans.*,tech_list.* FROM tech_list
                LEFT JOIN tech_list_trans ON tech_list.id = tech_list_trans.category_id AND language_code = ? 
                WHERE `status` > -2 ";
        $filter_data = array($lang_code);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (tech_list_trans.title LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " ORDER BY tech_list.sort_id ";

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
            $value['edit_url'] = "/{$this->data['uri_first']}/tech_list_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/tech_list_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/tech/tech_list.html',$this->data);
    }

    public function tech_list_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/tech_list_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];

        // 定義列表/內容類型
        $this->data['block_status_type_label'] = $this->data['_phrase']['block_status_type'];
        $this->data['content_status_type_label'] = $this->data['_phrase']['content_status_type'];



        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','tech_list', ' `status` > -2 ');

        $this->data['form_list'] = array(
            'meta_title' => '',
            'meta_description' => '',
            'meta_keyword' => '',
            'head' => '',
        );
        $this->data['seo_page_hint'] = '/support/resources/{path_name}';

        $this->load->view('/cms/tech/tech_list_add.html',$this->data);
    }

    public function tech_list_add_check()
    {
        $table_name = 'tech_list';
        $trans_table = 'tech_list_trans';

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);


        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('tech_list',' `status` > -2 ',$sort_radio,$sort_value);

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';         					// 上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];       // 上傳檔案暫存檔名

        /** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'website_tech_'.date("YmdHis".rand(1,9999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000'
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);



        if($result_data != '') {
            $pic_pc = $result_data['file_name'];
        }

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['tech_pic'];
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

        // 整理輸入資料
        $append_data = array(
            'pic_pc' => isset($pic_pc)? $pic_pc: "",
            'list_show' => 1,
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_list_add = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

        // 如果路徑名稱為空值則補上預設id
        if($post_data['path_name']==''){
            $data = array(
                'filed_data' => [
                    'path_name' => $res['value']
                ],
                'cond' => array('id' => $res['value'])
            );
            $this->common->command('update',$table_name,$data);
        }


        $category_id = $res['value'];
        $input_data_all['category_id']= $category_id;

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        foreach($language_code as $code){

            $input_data_trans['language_code']= $code;
            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array()
            );

            $this->common->command('insert',$trans_table,$data);

        }

        $path_name_final = $this->common->get_data_f1('path_name', $table_name, 'id = ?', array($category_id));
        $seo_url = $this->website_common->seo_canonical_path('support/resources', $path_name_final);
        $seo_status = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        foreach ($language_code as $code) {
            $this->website_common->upsert_seo_page_row(
                $seo_url,
                $code,
                array(
                    'name' => isset($post_data['title']) ? $post_data['title'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_list_add !== false ? $head_raw_list_add : '',
                    'status' => $seo_status,
                ),
                $_SESSION['admin_info']['account']
            );
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function tech_list_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/tech_list_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 顯示資料
        $sql = "SELECT tech_list_trans.*, tech_list.* FROM tech_list 
                LEFT JOIN tech_list_trans ON tech_list.id= tech_list_trans.category_id AND language_code= ? 
        WHERE tech_list.id = ? ";
        $filter_data = array($lang_code, $id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];
        // 定義圖片路徑
        $this->data['form_list']['pic_pc_src'] = 
            ($this->data['form_list']['pic_pc'] != '') ? 
            "{$this->data['_upload_path']}/ori/{$this->data['form_list']['pic_pc']}" : '';

        $this->data['form_list']['lang_code'] = $lang_code;

        $pn_list = isset($result_data['path_name']) ? $result_data['path_name'] : '';
        $seo_url_list = $this->website_common->seo_canonical_path('support/resources', $pn_list);
        $this->data['seo_page_hint'] = $seo_url_list !== '' ? $seo_url_list : '/support/resources/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_list, $lang_code);

        $this->data['block_status_type_label'] = $this->data['_phrase']['block_status_type'];
        $this->data['content_status_type_label'] = $this->data['_phrase']['content_status_type'];
// exit;        


        $this->load->view('/cms/tech/tech_list_edit.html',$this->data);
    }

    public function tech_list_edit_check()
    {
        $table_name = 'tech_list';
        $trans_table = 'tech_list_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id = $post_data['id'];
        $old_path_name_list = $this->common->get_data_f1('path_name', $table_name, 'id = ?', array($id));

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $submitted_path_name = isset($post_data['path_name']) ? trim((string) $post_data['path_name']) : '';
        $unset_data = array('id','sort','old_sort','sort_value');
        if($submitted_path_name === ''){
            array_push($unset_data,'path_name');
        }       
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_list_edit = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('pic_pc',$trans_table,'category_id = ? ',$filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                                       //上傳元素名稱
        $files_tmp_name = isset($_FILES["pic_pc"]["tmp_name"])?$_FILES["pic_pc"]["tmp_name"]:'';                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'tech_list_'.date("YmdHis".rand(1,999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['banner_pc'];
            $pic_data = muki_getPicSize($size_name);

            $input_data_all['pic_pc'] = $result_data['file_name'];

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


        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);
        if ($submitted_path_name === '') {
            $input_data_main['path_name'] = $old_path_name_block;
        } else {
            $input_data_main['path_name'] = $submitted_path_name;
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('category_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table,$data);

        $new_path_name_list = $this->common->get_data_f1('path_name', $table_name, 'id = ?', array($id));
        if ($old_path_name_list !== $new_path_name_list && $old_path_name_list !== '' && $new_path_name_list !== '') {
            $this->website_common->rewrite_seo_canonical_url_changed(
                $this->website_common->seo_canonical_path('support/resources', $old_path_name_list),
                $this->website_common->seo_canonical_path('support/resources', $new_path_name_list)
            );
        }
        $seo_status_list = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_seo_page_row(
            $this->website_common->seo_canonical_path('support/resources', $new_path_name_list),
            $post_data['lang_code'],
            array(
                'name' => isset($post_data['title']) ? $post_data['title'] : '',
                'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                'analysis_code' => $head_raw_list_edit !== false ? $head_raw_list_edit : '',
                'status' => $seo_status_list,
            ),
            $_SESSION['admin_info']['account']
        );

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function tech_list_del($id)
    {
        $table_name = 'tech_list';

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
        $sql         = "SELECT id, path_name FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('support/resources', $value['path_name'])
                );
            }
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $table_name, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function tech_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->tech_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }



//技術支援區塊-----------------------------------------------------------------------------------------------------------
    public function tech_block($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_block';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/tech_block_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/tech_block_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "tech_block";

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

        //取得所有技術支援列表資料
        $this->load->model('website_model');



        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search);
        $this->data['tech_list'] = $tech_list['result_data'];

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
        $this->data["category_id"]= isset($post_data['category_id']) ? $post_data['category_id']: "";

        // 定義資料庫搜尋
        $sql = "SELECT tb_trans.*,tb.*, tl_trans.title as tach_list_name FROM tech_block as tb 
                LEFT JOIN tech_block_trans as tb_trans ON tb.id = tb_trans.tech_id AND tb_trans.language_code = ? 
                LEFT JOIN tech_list_trans as tl_trans ON tb.category_id=tl_trans.category_id AND  tl_trans.language_code = ? 
                LEFT JOIN tech_list as tech_list ON tech_list.id = tl_trans.category_id
                WHERE tb.status > -2 ";
        $filter_data = array($lang_code, $lang_code);


        // 定義分類搜尋
        if(isset($_GET["path_name"]) AND $_GET["path_name"] != "") {
            $sql.= " AND (tech_list.path_name = ? ) ";
            $filter_data[] = $_GET["path_name"];
        }

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (tb_trans.title LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND tb.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }
        // 定義狀態搜尋
        if($this->data["category_id"] != "") {
            $sql.= " AND tb.category_id = ? ";
            $filter_data[] = $this->data["category_id"];
        }        

        $sql.= " ORDER BY tb.sort_id ";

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
            $value['edit_url'] = "/{$this->data['uri_first']}/tech_block_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/tech_block_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];

            // 加上 分類標籤
            $tags = '';
            if($value['topic_tags']!='null'){
                $tags_arr = json_decode($value['topic_tags'],TRUE);

                foreach($tags_arr as $tag){
                    $tag_name = $this->common->get_data_f1('title','tech_tag_trans','tag_id = ? AND language_code = ? ', array($tag,$lang_code));
                    $tags.= $tag_name.',';
                }
            }
            $list[$value['id']]['tag_name']= $tags!=''? $tags: '';

        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/tech/tech_block.html',$this->data);
    }

    public function tech_block_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_block';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/tech_block_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];

        //取得所有技術支援列表資料
        $this->load->model('website_model');

        //取得分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM tech_tag as tag 
                LEFT JOIN tech_tag_trans as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? AND tag.status > 0 ORDER BY tag.sort_id";
        $res = $this->common->get_data($sql, array($this->data['_language']),'MULTIPLE');
        $this->data['tech_tag']= $res['result_data'];

        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search);
        $this->data['tech_list'] = $tech_list['result_data'];

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','tech_block', ' `status` > -2 ');

        $this->data['form_list'] = array(
            'meta_title' => '',
            'meta_description' => '',
            'meta_keyword' => '',
            'head' => '',
        );
        $this->data['seo_page_hint'] = '/support/detailed/{path_name}';

        $this->load->view('/cms/tech/tech_block_add.html',$this->data);
    }

    public function tech_block_add_check()
    {
        $table_name = 'tech_block';
        $trans_table = 'tech_block_trans';

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('tech_block',' `status` > -2 ',$sort_radio,$sort_value);

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';         					// 上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];       // 上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'website_tech_'.date("YmdHis".rand(1,9999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000'
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        if($result_data != '') {
            $pic_pc = $result_data['file_name'];
        }

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['tech_pic'];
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

        $product_file_dir = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
        // 記錄上傳資料
        $files_elem_name = "product_file";                          // 上傳元素名稱
        $files_tmp_name = isset($_FILES['product_file']["tmp_name"])? $_FILES['product_file']["tmp_name"]: '';      // 上傳檔案暫存檔名   

        if (!empty($files_tmp_name))
        {
            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => "pf_catalog_".date('YmdHis'.rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000'
            );

            // 處理檔案上傳
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$product_file_dir,'1');  

            // 處理存檔資訊
            $save_path = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
            $files_name = $_FILES['product_file']["name"];

            $product_files= $result_data['file_name'];
        }

        // 整理輸入資料
        $append_data = array(
            'topic_tags' => json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE),
            'pic_pc' => isset($pic_pc)? $pic_pc: "",
            'file_name' => isset($files_name)? $files_name:'',
            'file_url' => isset($product_files)? $save_path.'/'.$product_files:'',
            'path_name' => isset($post_data['path_name']) && !empty($post_data['path_name']) ? $post_data['path_name']: $this->common->get_data_f1('ifnull(max(id),0) + 1',$table_name,),
            'list_show' => 1,
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_block_add = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        // 如果路徑名稱為空值則補上預設id
        if($post_data['path_name']==''){
            $data = array(
                'filed_data' => [
                    'path_name' => $res['value']
                ],
                'cond' => array('id' => $res['value'])
            );
            $this->common->command('update',$table_name,$data);
        }


        $tech_id = $res['value'];
        $input_data_all['tech_id']= $tech_id;

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        foreach($language_code as $code){

            $input_data_trans['language_code']= $code;
            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array()
            );

            $this->common->command('insert', $trans_table,$data);

        }

        $path_name_final_block = $this->common->get_data_f1('path_name', $table_name, 'id = ?', array($tech_id));
        $seo_url_block_add = $this->website_common->seo_canonical_path('support/detailed', $path_name_final_block);
        $seo_status_block_add = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        foreach ($language_code as $code) {
            $this->website_common->upsert_seo_page_row(
                $seo_url_block_add,
                $code,
                array(
                    'name' => isset($post_data['title']) ? $post_data['title'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_block_add !== false ? $head_raw_block_add : '',
                    'status' => $seo_status_block_add,
                ),
                $_SESSION['admin_info']['account']
            );
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function tech_block_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_block';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/tech_block_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得所有技術支援列表資料
        $this->load->model('website_model');

        //取得分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM tech_tag as tag 
                LEFT JOIN tech_tag_trans as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($lang_code),'MULTIPLE');
        $this->data['tech_tag']= $res['result_data'];

        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search,'MULTIPLE','tech_list',$lang_code);
        $this->data['tech_list'] = $tech_list['result_data'];

        // 顯示資料
        $sql = "SELECT tech_block_trans.*, tech_block.* FROM tech_block
                LEFT JOIN tech_block_trans ON tech_block.id= tech_block_trans.tech_id AND language_code= ?
                WHERE tech_block.id = ? ";
        $filter_data = array($lang_code,$id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];
        // 定義圖片路徑
        $this->data['form_list']['pic_pc_src'] = 
            ($this->data['form_list']['pic_pc'] != '') ? 
            "{$this->data['_upload_path']}/ori/{$this->data['form_list']['pic_pc']}" : '';

        $this->data['form_list']['topic_tags_array'] = json_decode($result_data['topic_tags'],TRUE);
        $this->data['form_list']['lang_code'] = $lang_code;

        $pn_block = isset($result_data['path_name']) ? $result_data['path_name'] : '';
        $seo_url_block = $this->website_common->seo_canonical_path('support/detailed', $pn_block);
        $this->data['seo_page_hint'] = $seo_url_block !== '' ? $seo_url_block : '/support/detailed/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_block, $lang_code);

        $this->load->view('/cms/tech/tech_block_edit.html',$this->data);
    }

    public function tech_block_edit_check()
    {
        $table_name = 'tech_block';
        $trans_table = 'tech_block_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head', 'iframe_code');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id = $post_data['id'];
        $old_path_name_block = $this->common->get_data_f1('path_name', $table_name, 'id = ?', array($id));

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

        $append_data = array(
            'topic_tags' => json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE),            
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        if($post_data['path_name']==''){
            array_push($unset_data,'path_name');
        }       
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_block_edit = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('pic_pc',$trans_table,'tech_id = ? ',$filter_data);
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

            $input_data_all['pic_pc'] = $result_data['file_name'];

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


        $product_file_dir = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
        // 記錄上傳資料
        $files_elem_name = "product_file";                          // 上傳元素名稱
        $files_tmp_name = isset($_FILES['product_file']["tmp_name"])? $_FILES['product_file']["tmp_name"]: '';      // 上傳檔案暫存檔名   

        if (!empty($files_tmp_name))
        {
            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => "pf_catalog_".date('YmdHis'.rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000'
            );

            // 處理檔案上傳
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$product_file_dir,'1');  

            // 處理存檔資訊
            $save_path = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
            $files_name = $_FILES['product_file']["name"];

            $product_files= $result_data['file_name'];

            if(isset($product_files)){
                $input_data_all['file_name']= $files_name;
                $input_data_all['file_url']= $save_path.'/'.$product_files;
            }
        }



        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('tech_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table,$data);

        $new_path_name_block = $submitted_path_name !== '' ? $submitted_path_name : $old_path_name_block;
        if ($new_path_name_block === '') {
            $new_path_name_block = $this->common->get_data_f1('path_name', $table_name, 'id = ?', array($id));
        }
        if ($old_path_name_block !== $new_path_name_block && $old_path_name_block !== '' && $new_path_name_block !== '') {
            $this->website_common->rewrite_seo_canonical_url_changed(
                $this->website_common->seo_canonical_path('support/detailed', $old_path_name_block),
                $this->website_common->seo_canonical_path('support/detailed', $new_path_name_block)
            );
        }
        $seo_status_block = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_seo_page_row(
            $this->website_common->seo_canonical_path('support/detailed', $new_path_name_block),
            $post_data['lang_code'],
            array(
                'name' => isset($post_data['title']) ? $post_data['title'] : '',
                'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                'analysis_code' => $head_raw_block_edit !== false ? $head_raw_block_edit : '',
                'status' => $seo_status_block,
            ),
            $_SESSION['admin_info']['account']
        );

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function tech_block_del($id)
    {
        $table_name = 'tech_block';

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
        $sql         = "SELECT id, path_name FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('support/detailed', $value['path_name'])
                );
            }
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $table_name, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function tech_block_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->tech_block_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//分類標籤-----------------------------------------------------------------------------------------------------------
    public function tech_tag($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_tag';

        $table_name = "tech_tag";
        $trans_table_name = 'tech_tag_trans';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/tech_tag_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/tech_tag_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "tech_tag";
        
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

        //取得所有技術支援列表資料
        $this->load->model('website_model');

        // 定義資料庫搜尋
        $sql = "SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$table_name} AS tag
                LEFT JOIN {$trans_table_name} AS tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? AND tag.status > -2 ";
        $filter_data = array($lang_code);

        $sql.= " ORDER BY sort_id ";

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
        $size_name = $this->data['_phrase']['pic_size_list']['tech_tag_icon'];

        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/tech_tag_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/tech_tag_del/{$value['id']}";

            // 定義圖示連結
            $value['pic_src'] = "{$this->data['_upload_path']}/{$size_name}/{$value['icon']}";


            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;
        $this->data['language_code'] = $lang_code;

        $this->load->view('/cms/tech/tech_tag.html',$this->data);
    }

    public function tech_tag_add()
    {
        $table_name = 'tech_tag';
        $trans_table_name = 'tech_tag_trans';


        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_tag_icon'];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // // 強制移除最後1筆記錄
        // $this->history_page->removeHistoryDesc();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','tech_tag', ' `status` > -2 ');

        // 記錄上傳資料
        $files_elem_name = 'icon';                            // 上傳元素名稱
        $files_tmp_name = $_FILES["icon"]["tmp_name"];       // 上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",            
            'file_name' => 'website_tech_tag'.date("YmdHis".rand(1,9999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000'
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);


        if($result_data != '') {
            $icon = $result_data['file_name'];
        }

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['tech_tag_icon'];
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

        // 整理輸入資料
        $append_data = array(
            // 'icon' =>$icon,
            'sort_id' => $this->data['max_sort'],            
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),            
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data= array("check_all","language_code", "title", "description");
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("tech_tag_ADD","新增技術分類標籤"));
        $tag_id = $res['value'];

        // 同步新增多語系
        foreach($language_code as $code){

            // 新增資料
            // 整理輸入資料
            $append_data = array(
                'tag_id' => $tag_id,
                'language_code' => $code,
                'icon' =>$icon,
                'create_time' => date('Y-m-d H:i:s'),
                'modify_time' => date('Y-m-d H:i:s'),            
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data= array("check_all", "sort_id", "status");
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );
            $this->common->command('insert', $trans_table_name,$data);                
        }
        redirect("/cms_tech/tech_tag");        
    }


    public function tech_tag_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        $table_name = 'tech_tag';
        $trans_table_name = 'tech_tag_trans';

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_tech';
        $_SESSION['left_list_sub_class'] = 'tech_tag';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/tech_tag_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得所有技術支援列表資料
        $this->load->model('website_model');


        // 顯示資料
        $sql = "SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$table_name} AS tag
        LEFT JOIN {$trans_table_name} AS tag_trans ON tag.id = tag_trans.tag_id
        WHERE tag_trans.language_code = ? AND tag.id = ? ";




        $filter_data = array($lang_code,$id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_tag_icon'];
        // 定義圖片路徑
        $this->data['form_list']['icon_src'] = 
            ($this->data['form_list']['icon'] != '') ? 
            "{$this->data['_upload_path']}/{$this->data['pic_size']}/{$this->data['form_list']['icon']}" : '';

        $this->data['form_list']['lang_code'] = $lang_code;

        $this->load->view('/cms/tech/tech_tag_edit.html',$this->data);
    }

    public function tech_tag_edit_check()
    {
        $table_name = 'tech_tag';
        $trans_table_name = 'tech_tag_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('description');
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
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        // 定義舊上傳資料
        $filter_data = array($id,$post_data['lang_code']);
        $old_file = $this->common->get_data_f1('icon',$trans_table_name,'id = ? AND language_code = ? ',$filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'icon';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["icon"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",            
            'file_name' => 'website_tech_tag'.date("YmdHis".rand(1,999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['tech_tag_icon'];
            $pic_data = muki_getPicSize($size_name);

            $input_data_all['icon'] = $result_data['file_name'];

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

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('tag_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        
        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }




    public function tech_tag_del($id)
    {
        $table_name = 'tech_tag';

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

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function tech_tag_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->tech_tag_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


}
