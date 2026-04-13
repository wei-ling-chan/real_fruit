<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_video extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 定義各表格名稱 
        // *** 注意: 多階層分類需在資料庫端設定預存程序
        $this->category_table= "video_category";
        $this->category_trans_table= "video_category_trans";
        $this->list_table= "video_list";
        $this->list_trans_table= "video_list_trans";
        $this->tag_table= "video_tag";
        $this->tag_trans_table= "video_tag_trans";

        // 定義各表格名稱(傳入View用)
        $this->data['table'] = array(
            "category_table" => $this->category_table,
            "category_trans_table" => $this->category_trans_table,
            "list_table" => $this->list_table,
            "list_trans_table" => $this->list_trans_table,
            "tag_table" => $this->tag_table,
            "tag_trans_table"=> $this->tag_trans_table
        );

        //定義外鍵FK
        $this->category_foreign_id= "category_id";
        $this->list_foreign_id= "video_id";

        //定義主選單
        $_SESSION['left_list_main_class'] = 'cms_video';

        // 定義列表頁類型
        $this->data['list_show_type_label'] = $this->data['_phrase']['list_show_type'];
        $this->data['list_style_type_label'] = $this->data['_phrase']['block_status_type'];
        
        // 定義單一頁面類型
        $this->data['page_style_type_label'] = $this->data['_phrase']['page_style_type'];
        // 定義單一區塊類型
        $this->data['block_style_type_label'] = $this->data['_phrase']['block_style_type'];
        $this->data['source_type_label'] = [
            'code'=> 'Youtube代碼(預設)',
            'file'=> '影片檔案'
        ];

        
        //定義後臺資料夾名稱
        $this->function_folder= "video";

        //取得所有分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$this->tag_table} as tag 
                LEFT JOIN {$this->tag_trans_table} as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_default_lang']),'MULTIPLE');
        $this->data['topic_tags'] = $res['result_data'];


        // 驗證是否有登入
        $this->is_login('cms/login');
    }

    //最新影片(無分類)-----------------------------------------------------------------------------------------------------------
    public function video_category($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->category_table;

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_info/";
        $this->data['go_back_page'] = "/{$this->data['uri_first']}/{$this->category_table}/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = $this->category_table;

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
        $sql = "SELECT {$this->category_table}.id, {$this->category_table}.status, {$this->category_table}.path_name,
                       {$this->category_table}.sort_id, {$this->category_table}_trans.category_name, {$this->category_table}_trans.pic_pc, 
                       ifnull(count(list.id),0) as num
                FROM {$this->category_table} AS {$this->category_table}
                    LEFT JOIN {$this->category_table}_trans ON {$this->category_table}.id= {$this->category_table}_trans.category_id AND language_code= ?
                    LEFT JOIN {$this->list_table} AS list ON {$this->category_table}.id = list.category_id AND `list`.`status` > -2
                WHERE `{$this->category_table}`.`status` > -2 ";
        $filter_data = array($lang_code);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND ({$this->category_table}_trans.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND {$this->category_table}.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " GROUP BY {$this->category_table}.id ORDER BY {$this->category_table}.sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }
            // 定義每筆資料的管理連結 & 文字
            $value['sub_url_title'] = "影片列表({$value['num']})";
            $value['edit_url'] = "/{$this->data['uri_first']}/{$this->category_table}_info/{$value['id']}";
            $value['sub_url'] = "/{$this->data['uri_first']}/{$this->list_table}/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/{$this->category_table}_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;
        }

        $this->data['table_list'] = $list;

        $this->load->view("/cms/{$this->function_folder}/{$this->category_table}.html",$this->data);
    }

    public function video_category_info($id='', $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->category_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        $this->data['lang_code'] = $lang_code;
        // 定義頁面參數
        $this->data['own_pages_title'] = (empty($id)? '新增' :'修改') . "{$menu_topic}分類";                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->category_table}_info_check";                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;


        if(empty($id)){
            // 新增

            // 設定預設欄位值
            $this->data['form_list']= [
                'path_name'=> '',
                'status'=> 1,
                'sort_id'=> $this->common->get_data_f1('ifnull(max(id),0) + 1',$this->category_table, ' `status` > -2 '),
                'meta_title' => '',
                'meta_description' => '',
                'meta_keyword' => '',
                'head' => '',
            ];

            // 取得多語系資料表欄位
            $fields= $this->cms_common->get_DB_field($this->category_trans_table,'escape', array('id'));
            foreach($fields as $val){
                $this->data['form_list'][$val['name']]= '';
            }

            // 取得最大排序
            $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1',$this->category_table, ' `status` > -2 ');
            $this->data['seo_page_hint'] = '/video/list/{path_name}';
        } else{
            // 修改
            // 顯示資料
            $sql = "SELECT category_trans.*, category.id, category.path_name, 
                    category.status, category.sort_id
                    FROM {$this->category_table} as category
                    LEFT JOIN {$this->category_table}_trans AS category_trans ON category.id= category_trans.category_id AND language_code= ? 
                    WHERE category.id = ? ";
            $filter_data = array($lang_code, $id);
            $result_data = $this->common->select_edit($sql,$filter_data);
            $this->data['form_list'] = $result_data;
            $this->data['form_list']['lang_code'] = $lang_code;

            $pn_cat = isset($result_data['path_name']) ? $result_data['path_name'] : '';
            $seo_url_cat = $this->website_common->seo_canonical_path('video/list', $pn_cat);
            $this->data['seo_page_hint'] = $seo_url_cat !== '' ? $seo_url_cat : '/video/list/{path_name}';
            $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_cat, $lang_code);
        }
        $this->load->view("/cms/{$this->function_folder}/{$this->category_table}_info.html",$this->data);

    }

    public function video_category_info_check()
    {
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

        $old_path_name_cat = '';
        if ($post_data['id'] != '') {
            $old_path_name_cat = $this->common->get_data_f1('path_name', $this->category_table, 'id = ?', array($post_data['id']));
        }

        if($post_data['id']==''){
            // 新增
            // 資料排序
            $sort_radio = $post_data['sort'];               // 排序類型
            $sort_value = $post_data['sort_value'];         // 排序值
            $sort_id = $this->sort->sort_add_command($this->category_table,' `status` > -2 ',$sort_radio,$sort_value);

            // 整理輸入資料
            $append_data = array(
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $unset_data = array('id','sort','sort_value');
            $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $head_raw_cat_add = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            $input_data_main= $this->cms_common->unset_unused_postcolumn($this->category_table, $input_data_all);

            // 新增資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );

            $res = $this->common->command('insert',$this->category_table,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

            // 如果路徑名稱為空值則補上預設id
            if($post_data['path_name']==''){
                $data = array(
                    'filed_data' => [
                        'path_name' => $res['value']
                    ],
                    'cond' => array('id' => $res['value'])
                );
                $this->common->command('update',$this->category_table,$data);
            }

            $category_id = $res['value'];
            $input_data_all['category_id']= $category_id;

            $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->category_trans_table, $input_data_all);

            foreach($language_code as $code){

                $input_data_trans['language_code']= $code;
                
                // 新增資料
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );

                $res = $this->common->command('insert',$this->category_trans_table,$data);

            }

            $path_name_final = $this->common->get_data_f1('path_name', $this->category_table, 'id = ?', array($category_id));
            $seo_url = $this->website_common->seo_canonical_path('video/list', $path_name_final);
            $seo_status = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            foreach ($language_code as $code) {
                $this->website_common->upsert_seo_page_row(
                    $seo_url,
                    $code,
                    array(
                        'name' => isset($post_data['category_name']) ? $post_data['category_name'] : '',
                        'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                        'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                        'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                        'analysis_code' => $head_raw_cat_add !== false ? $head_raw_cat_add : '',
                        'status' => $seo_status,
                    ),
                    $_SESSION['admin_info']['account']
                );
            }

        }else{


            // 顯示順序處理
            $sort_radio = $post_data['sort'];
            $old_sort = $post_data['old_sort'];
            $new_sort = intval($post_data['sort_value']);
            $sort_id = $this->sort->sort_edit_command($this->category_table, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

            // 整理輸入資料
            $id = $post_data['id'];
            $append_data = array(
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

            $head_raw_cat_edit = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            $input_data_main= $this->cms_common->unset_unused_postcolumn($this->category_table, $input_data_all);

            if($post_data['lang_code']!= $this->data['_default_lang']){
                unset($input_data_main['category_name']);
            }

            // 修改資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array('id' => $id)
            );

            $this->common->command('update',$this->category_table,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

            $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->category_trans_table, $input_data_all);

            // 修改資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array('category_id' => $id, 'language_code' => $post_data['lang_code'])
            );

            $this->common->command('update',$this->category_trans_table,$data);

            $new_path_name_cat = $this->common->get_data_f1('path_name', $this->category_table, 'id = ?', array($id));
            if ($old_path_name_cat !== $new_path_name_cat && $old_path_name_cat !== '' && $new_path_name_cat !== '') {
                $this->website_common->rewrite_seo_canonical_url_changed(
                    $this->website_common->seo_canonical_path('video/list', $old_path_name_cat),
                    $this->website_common->seo_canonical_path('video/list', $new_path_name_cat)
                );
            }
            $seo_status_cat = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            $this->website_common->upsert_seo_page_row(
                $this->website_common->seo_canonical_path('video/list', $new_path_name_cat),
                $post_data['lang_code'],
                array(
                    'name' => isset($post_data['category_name']) ? $post_data['category_name'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_cat_edit !== false ? $head_raw_cat_edit : '',
                    'status' => $seo_status_cat,
                ),
                $_SESSION['admin_info']['account']
            );

            //整理順序
            $this->sort->resort_command($this->category_table, ' `status` >-2 ');
        }
        redirect($_SESSION['go_back_page']['url']);
    }

    public function video_category_del($id)
    {
        $table_name = $this->category_table;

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

        // 取得要刪除的檔案
        $sql = "SELECT {$this->category_table}.id, {$this->category_table}.path_name
                FROM {$this->category_table} AS {$this->category_table}
                WHERE {$this->category_table}.id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);
        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('video/list', $value['path_name'])
                );
            }
            $delete_data = array(
                'filed_data' => array('status'=>-2),
                'cond' => array('id' => $value['id'])
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']}分類 ID: ({$value['id']})");
            $this->common->command('update',$table_name,$delete_data,'cms_delete_after',$send_value);
            $delete_data = array(
                'filed_data' => array('status'=>-2),
                'cond' => array('category_id' => $value['id'])
            );
            $this->common->command('update',$this->list_table,$delete_data);
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');
        $this->sort->resort_command($this->list_table, ' `status` >-2');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function video_category_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }
            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);

            $this->video_category_del($delete_data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


    public function video_list($category_id = 0,$page = 1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class']  = $this->list_table;

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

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
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/{$this->list_table}_info";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->list_table}_multiple_del/{$this->data['uri_second']}";
        $this->data['category_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}/";
        $this->data['ajax_table_name']        = $this->list_table;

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
        $sql = "SELECT list_trans.*, list.source_type, list.topic_tags, list.hot, list.id, 
                        list.category_id, list.path_name, list.status, list.sort_id, category_trans.category_name 
                FROM {$this->list_table} AS list
                    LEFT JOIN {$this->list_trans_table} as list_trans ON list.id= list_trans.{$this->list_foreign_id} AND list_trans.language_code='{$lang_code}'
                    LEFT JOIN {$this->category_trans_table} as category_trans ON list.category_id= category_trans.category_id AND category_trans.language_code='tw'
                WHERE 1=1 ";

        $filter_data=[];
        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (list_trans.{$this->function_folder}_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " ORDER BY list.sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/{$this->list_table}_info/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/{$this->list_table}_del/{$value['id']}";

            $value['block_url'] = "/{$this->data['uri_first']}/{$this->function_folder}_block/{$value['id']}";


            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            // 加上 分類標籤
            $tags = '';
            if($value['topic_tags']!='null' && !empty($value['topic_tags'])){
                $tags_arr = json_decode($value['topic_tags'],TRUE);

                foreach($tags_arr as $tag){
                    $tag_name = $this->common->get_data_f1('title',$this->tag_trans_table,'tag_id = ? AND language_code = ? ', array($tag,$lang_code));
                    $tags.= $tag_name.',';
                }
            }
            $list[$value['id']]['tag_name']= $tags!=''? $tags: '';

        }

        $this->data['table_list'] = $list;

        $this->load->view("/cms/{$this->function_folder}/{$this->list_table}.html", $this->data);
    }

    public function video_list_info($id='', $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->list_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        $this->data['lang_code'] = $lang_code;
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->list_table}_pic"])? $this->data['_pic_size_list']["{$this->list_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->list_table}_pic"])? $this->data['_pic_size_list']["{$this->list_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;

        // 定義頁面參數
        $this->data['own_pages_title'] = ($id==''?"新增":"修改") . $menu_topic;                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->list_table}_info_check";                   //定義處理頁面連結
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1',$this->list_table, ' `status` > -2 ');

        // 取得分類資料
        $sql = "SELECT category_id, category_name 
                FROM {$this->category_trans_table}
                LEFT JOIN {$this->category_table} ON {$this->category_table}.id = {$this->category_trans_table}.{$this->category_foreign_id}
                WHERE language_code = 'tw' AND {$this->category_table}.status>0 ";
        $res = $this->common->get_data($sql);
        $this->data['category_data'] = $res['result_data'];
        
        if($id==''){ // 新增

            // 設定預設欄位值
            $this->data['form_list']= [
                'video_id' => '',
                'category_id'=> $this->common->get_data_f1('id',$this->category_table),
                'path_name'=> '',
                'source_type'=> '',
                'public_date'=> date('Y-m-d'),
                'hot'=> 0,
                'topic_tags'=> '',
                'topic_tags_array'=>'',
                'status'=> 1,
                'sort_id'=> '',
                'meta_title' => '',
                'meta_description' => '',
                'meta_keyword' => '',
                'head' => '',
            ];

            // 取得多語系資料表欄位
            $fields= $this->cms_common->get_DB_field($this->list_trans_table,'escape', array('id'));
            foreach($fields as $val){
                $this->data['form_list'][$val['name']]= '';
            }
            $this->data['seo_page_hint'] = '/video/detailed/{path_name}';
        } else{ //編輯

            $sql = "SELECT list_trans.*, list.category_id, list.path_name, list.source_type, list.public_date, list.hot,   
            list.status, list.sort_id, list.topic_tags
                        FROM {$this->list_table} AS list 
                        LEFT JOIN {$this->list_trans_table} as list_trans ON list.id= list_trans.{$this->list_foreign_id} AND language_code= ? WHERE list.id = ?  ";

            $filter_data = array($lang_code, $id);
            $result_data = $this->common->select_edit($sql,$filter_data);

            $this->data['form_list'] = $result_data;

            $this->data['form_list']['topic_tags_array'] = json_decode($result_data['topic_tags'],TRUE);

            $pn_list = isset($result_data['path_name']) ? $result_data['path_name'] : '';
            $seo_url_list = $this->website_common->seo_canonical_path('video/detailed', $pn_list);
            $this->data['seo_page_hint'] = $seo_url_list !== '' ? $seo_url_list : '/video/detailed/{path_name}';
            $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_list, $lang_code);

        }
        $this->load->view("/cms/{$this->function_folder}/{$this->list_table}_info.html",$this->data);
    }

    public function video_list_info_check()
    {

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

        $old_path_name_list = '';
        if ($post_data[$this->list_foreign_id] != '') {
            $old_path_name_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($post_data[$this->list_foreign_id]));
        }

        if(isset($_FILES["file_name"]) && !empty($_FILES["file_name"]['name'])){
            // 使用 pathinfo 取得檔案資訊
            $file_info = pathinfo($_FILES["file_name"]['name']);
            // 取得不包含副檔名的檔案名稱
            $files_ori_name = $file_info['filename'];

            $upload_files['file_name'] = [
                'files_elem_name' => 'file_name',
                'files_ori_name' => $files_ori_name,
                'files_tmp_name' => $_FILES["file_name"]["tmp_name"],
                'upload_folder' => $this->function_folder,
                'filename_prefix' => '',
                'ori_file' => ''
            ]; 

            // 檔案上傳
            $res= $this->_upload_file_process($upload_files,'file');
            if(!empty($res)){
                $post_data = array_merge($post_data, $res);
            }            
        }

        if($post_data[$this->list_foreign_id]==''){ // 新增

            // 資料排序
            $sort_radio = $post_data['sort'];               // 排序類型
            $sort_value = $post_data['sort_value'];         // 排序值
            $sort_id = $this->sort->sort_add_command($this->list_table,' `status` > -2 ',$sort_radio,$sort_value);

            // 整理輸入資料
            $append_data = array(
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',
                'path_name' => $post_data['path_name']!=''? $post_data['path_name'] :$this->common->get_data_f1('ifnull(max(id),0) + 1',$this->list_table),
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $unset_data = array('id','sort','sort_value');
            $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $head_raw_list_add = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            $input_data_main= $this->cms_common->unset_unused_postcolumn($this->list_table, $input_data_all);

            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );

            $res = $this->common->command('insert',$this->list_table,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

            // 如果路徑名稱為空值則補上預設id
            if($post_data['path_name']==''){
                $data = array(
                    'filed_data' => [
                        'path_name' => $res['value']
                    ],
                    'cond' => array('id' => $res['value'])
                );
                $this->common->command('update',$this->list_table,$data);
            }

            $list_id = $res['value'];
            $input_data_all[$this->list_foreign_id]= $list_id;

            $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->list_trans_table, $input_data_all);

            foreach($language_code as $code){

                $input_data_trans['language_code']= $code;
                // 新增資料
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );
                $res = $this->common->command('insert',$this->list_trans_table,$data);
            }

            $path_name_final_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($list_id));
            $seo_url_list_add = $this->website_common->seo_canonical_path('video/detailed', $path_name_final_list);
            $seo_status_list_add = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            foreach ($language_code as $code) {
                $this->website_common->upsert_seo_page_row(
                    $seo_url_list_add,
                    $code,
                    array(
                        'name' => isset($post_data['title']) ? $post_data['title'] : '',
                        'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                        'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                        'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                        'analysis_code' => $head_raw_list_add !== false ? $head_raw_list_add : '',
                        'status' => $seo_status_list_add,
                    ),
                    $_SESSION['admin_info']['account']
                );
            }

            //整理順序
            $this->sort->resort_command($this->list_table, ' `status` > -2 ');

        } else{ // 編輯

            // 顯示順序處理
            $sort_radio = $post_data['sort'];
            $old_sort = $post_data['old_sort'];
            $new_sort = intval($post_data['sort_value']);
            $sort_id = $this->sort->sort_edit_command($this->list_table, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

            $list_id = $post_data[$this->list_foreign_id];

            $append_data = array(
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',            
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $submitted_path_name = isset($post_data['path_name']) ? trim((string) $post_data['path_name']) : '';
	        $unset_data = array($this->list_foreign_id,'sort', 'old_sort' ,'sort_value','lang_code','path_edit','category_map');
            if($submitted_path_name === ''){
                array_push($unset_data,'path_name');
            }
	        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $head_raw_list_edit = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            //更新排序
            $res= $this->cms_common->arrange_db_sort($this->list_table,$input_data_all['sort_id']);

            $input_data_main = $this->cms_common->unset_unused_postcolumn($this->list_table,$input_data_all);


            if($post_data['lang_code']== $this->data['_default_lang']){
                if ($submitted_path_name === '') {
                    $input_data_main['path_name'] = $old_path_name_list;
                } else {
                    $input_data_main['path_name'] = $submitted_path_name;
                }
                // 修改資料
                $data = array(
                    'filed_data' => $input_data_main,
                    'cond' => array('id' => $post_data[$this->list_foreign_id])
                );
                $res = $this->common->command('update',$this->list_table,$data,'cms_update_after',array("{$menu_data['short_name']}_INFO_EDIT","修改{$menu_data['short_topic']} - ID: ({$post_data[$this->list_foreign_id]})"));
            }


            $input_data_trans = $this->cms_common->unset_unused_postcolumn($this->list_trans_table,$input_data_all);

            // 修改資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array($this->list_foreign_id => $post_data[$this->list_foreign_id], 'language_code' => $post_data['lang_code'])
            );
            $res = $this->common->command('update',$this->list_trans_table,$data);

            $new_path_name_list = $submitted_path_name !== '' ? $submitted_path_name : $old_path_name_list;
            if ($new_path_name_list === '') {
                $new_path_name_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($post_data[$this->list_foreign_id]));
            }
            if ($old_path_name_list !== $new_path_name_list && $old_path_name_list !== '' && $new_path_name_list !== '') {
                $this->website_common->rewrite_seo_canonical_url_changed(
                    $this->website_common->seo_canonical_path('video/detailed', $old_path_name_list),
                    $this->website_common->seo_canonical_path('video/detailed', $new_path_name_list)
                );
            }
            $seo_status_list_edit = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            $this->website_common->upsert_seo_page_row(
                $this->website_common->seo_canonical_path('video/detailed', $new_path_name_list),
                $post_data['lang_code'],
                array(
                    'name' => isset($post_data['title']) ? $post_data['title'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_list_edit !== false ? $head_raw_list_edit : '',
                    'status' => $seo_status_list_edit,
                ),
                $_SESSION['admin_info']['account']
            );

        }
        redirect($_SESSION['go_back_page']['url']);
    }

    public function video_list_del($id)
    {
        $table_name = $this->list_table;
        $trans_table = $this->list_trans_table;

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
        $sql         = "SELECT {$table_name}.id, {$table_name}.path_name, {$trans_table}.file_name FROM {$table_name} 
                        LEFT JOIN {$trans_table} ON {$table_name}.id = {$trans_table}.video_id 
                        WHERE {$table_name}.id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('video/detailed', $value['path_name'])
                );
            }
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->function_folder}/{$value['file_name']}"
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $this->common->command('delete', $table_name, $data, 'cms_delete_after', $send_value);
        }
        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function video_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->video_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


    //分類標籤-----------------------------------------------------------------------------------------------------------
    public function video_tag($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->tag_table;

        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = $this->tag_table;
        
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
        $size_name = $this->data['_phrase']['pic_size_list']['default_icon'];

        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_del/{$value['id']}";

            // 定義圖示連結
            $value['pic_src'] = "{$this->data['_upload_path']}/{$this->function_folder}/{$value['icon']}";


            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

        }

        $this->data['table_list'] = $list;
        $this->data['language_code'] = $lang_code;

        $this->load->view("/cms/{$this->function_folder}/{$this->tag_table}.html",$this->data);
    }

    public function video_tag_add()
    {
        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;


        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['default_icon'];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // // 強制移除最後1筆記錄
        // $this->history_page->removeHistoryDesc();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1',$this->tag_table, ' `status` > -2 ');

        $old_file_pic_icon='';
        $upload_files['icon'] = [
            'files_elem_name' => 'icon',
            'files_tmp_name' => $_FILES["icon"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["{$this->tag_table}_icon"])? $this->data['_pic_size_list']["{$this->tag_table}_icon"] : $this->data['_pic_size_list']["default_icon"],
            'upload_folder' => $this->function_folder,
            'filename_prefix' => $this->list_table,
            'ori_file' => $old_file_pic_icon
        ]; 

        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $icon = $res['icon'];
        }

        // 整理輸入資料
        $append_data = array(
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

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$this->tag_table}_ADD","新增技術分類標籤"));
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
        redirect("/cms_{$this->function_folder}/{$this->tag_table}");        
    }


    public function video_tag_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->tag_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->tag_table}_edit_check";                  //定義處理頁面連結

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
        $this->data['pic_size'] = $this->data['_pic_size_list']['default_icon'];
        // 定義圖片路徑
        $this->data['form_list']['icon_src'] = 
            ($this->data['form_list']['icon'] != '') ? 
            "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['icon']}" : '';

        $this->data['form_list']['lang_code'] = $lang_code;

        $this->load->view("/cms/{$this->function_folder}/{$this->tag_table}_edit.html",$this->data);
    }

    public function video_tag_edit_check()
    {
        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;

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



        $filter_data = array($id,$post_data['lang_code']);
        $old_file_pic_icon= $this->common->get_data_f1('icon',$trans_table_name,'id = ? AND language_code = ? ',$filter_data);
        $upload_files['icon'] = [
            'files_elem_name' => 'icon',
            'files_tmp_name' => $_FILES["icon"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["{$this->tag_table}_icon"])? $this->data['_pic_size_list']["{$this->tag_table}_icon"] : $this->data['_pic_size_list']["default_icon"],
            'upload_folder' => $this->function_folder,
            'filename_prefix' => $this->list_table,
            'ori_file' => $old_file_pic_icon
        ]; 

        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $icon = $res;
            $input_data_all['icon'] = $res['icon'];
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

    public function video_tag_del($id)
    {
        $table_name = $this->tag_table;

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
    public function video_tag_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->video_tag_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }






/** ============================= 共用方法 ========================================== */
        /**
     * 檔案上傳
     *
     * @param	int		$upload_files	    上傳檔案資訊
     * @param	string	$type			    檔案類型(pic:圖片、file:檔案)
     * @param	string	$lang_code			語系
     *
     */
    private function _upload_file_process($upload_files=[], $type="pic", $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        if(empty($upload_files)){
            return [];
        }

        $return_data= [];
        if($type=='pic'){

            // 圖檔上傳
            foreach($upload_files as $key => $file){
                $pic_size_pic_detail      = muki_getPicSize($file['pic_size']);

                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 **/
                $upload_config = array(
                    'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name'     => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => '*',
                    'max_size'      => '102400000',
                );
                if(isset($file['ori_file']) && $file['ori_file']!=''){
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config, 
                                    ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}" . $file['ori_file'], 1);
                } else{
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config);
                }

                // 有上傳圖片才做圖片處理
                if ($result_data != '') {
                    $return_data[$file['files_elem_name']] = $result_data['file_name'];

                    // 判斷縮圖資料夾是否存在，不存在就建立
                    $thumb_dir = "assets/uploads/{$file['upload_folder']}/";
                    $this->load->helper('file');
                    muki_produced_dir($thumb_dir);

                    // 有就刪除舊縮圖
                    if(isset($file['ori_file']) && $file['ori_file']!=''){
                        muki_file_del('./assets/uploads/' . $file['upload_folder'] . '/' . $file['ori_file']);
                    }

                    // 排除不能壓縮的圖檔類型
                    $parts = explode('.', $result_data['file_name']);
                    $file_type = end($parts);

                    // 由於GIF縮圖會有問題, 直接轉存原檔
                    if($file_type=='gif' || $file_type=='webp'){
                        $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";
                        $save_path = './assets/uploads/' . $file['upload_folder'];
                        copy("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}");
                    } else {
                        muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
                    }

                } 

            }


        } elseif($type=='file'){

            foreach($upload_files as $key => $file){
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$file['upload_folder']}",
                    'file_name' => (!empty($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_ori_name'].'_'.date('YmdHis'.rand(1,999999)),
                    'allowed_types' => '*',
                    'max_size' => '102400000'
                );
    
                // 處理檔案上傳
                $product_file_dir = "{$this->data['_upload_path']}/{$file['upload_folder']}";
    
                $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'],$upload_config,$product_file_dir,'1');  
    
                // 處理存檔資訊
                $return_data[$file['files_elem_name']] = $result_data['file_name'];

            }
        } 
        return $return_data;
    }
}
