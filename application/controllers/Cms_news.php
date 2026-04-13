<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_news extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

    //最新消息(無分類)-----------------------------------------------------------------------------------------------------------
    public function news_category($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_news';
        $_SESSION['left_list_sub_class'] = 'news_category';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/news_category_add/";
        $this->data['go_back_page'] = "/{$this->data['uri_first']}/news_single/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/news_category_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "news_category";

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
        $sql = "SELECT news_category.id, news_category.status, news_category.path_name,
                       news_category.sort_id, news_category_trans.category_name, ifnull(count(news.id),0) as num
                FROM news_category AS news_category
                    LEFT JOIN news_category_trans ON news_category.id= news_category_trans.category_id AND language_code= ?
                    LEFT JOIN news AS news ON news_category.id = news.category_id AND `news`.`status` > -2
                WHERE `news_category`.`status` > -2 ";
        $filter_data = array($lang_code);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (news_category_trans.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND news_category.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " GROUP BY news_category.id ORDER BY news_category.sort_id ";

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
        $category_ids = '';
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }
            // 定義每筆資料的管理連結 & 文字
            $value['sub_url_title'] = "消息列表({$value['num']})";
            $value['edit_url'] = "/{$this->data['uri_first']}/news_category_edit/{$value['id']}";
            $value['sub_url'] = "/{$this->data['uri_first']}/news_single/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/news_category_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $category_ids .= ($category_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/news/news_category.html',$this->data);
    }

    public function news_category_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_news';
        $_SESSION['left_list_sub_class'] = 'news_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/news_category_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','news_category', ' `status` > -2 ');

        $this->data['form_list'] = array(
            'meta_title' => '',
            'meta_description' => '',
            'meta_keyword' => '',
            'head' => '',
        );
        $this->data['seo_page_hint'] = '/news/list/{path_name}';

        $this->load->view('/cms/news/news_category_add.html',$this->data);
    }

    public function news_category_add_check()
    {
        $table_name = 'news_category';
        $trans_table = 'news_category_trans';

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('news_category',' `status` > -2 ',$sort_radio,$sort_value);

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

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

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

        $path_name_final = $this->common->get_data_f1('path_name', 'news_category', 'id = ?', array($category_id));
        $seo_url = $this->website_common->seo_canonical_path('news/list', $path_name_final);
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

        redirect($_SESSION['go_back_page']['url']);
    }

    public function news_category_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_news';
        $_SESSION['left_list_sub_class'] = 'news_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/news_category_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT news_category.*, news_category_trans.category_name FROM news_category 
                LEFT JOIN news_category_trans ON news_category.id= news_category_trans.category_id AND language_code= ? 
                WHERE news_category.id = ? ";
        $filter_data = array($lang_code, $id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['lang_code'] = $lang_code;

        $pn_cat = isset($result_data['path_name']) ? $result_data['path_name'] : '';
        $seo_url_cat = $this->website_common->seo_canonical_path('news/list', $pn_cat);
        $this->data['seo_page_hint'] = $seo_url_cat !== '' ? $seo_url_cat : '/news/list/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_cat, $lang_code);

        $this->load->view('/cms/news/news_category_edit.html',$this->data);
    }

    public function news_category_edit_check()
    {
        $table_name = 'news_category';
        $trans_table = 'news_category_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $old_path_name_cat = $this->common->get_data_f1('path_name', 'news_category', 'id = ?', array($post_data['id']));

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
        if($post_data['path_name']==''){
            array_push($unset_data,'path_name');
        }              
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_cat_edit = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        if($post_data['lang_code']!=$this->data['_default_lang']){
            unset($input_data_main['category_name']);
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

        $new_path_name_cat = isset($input_data_main['path_name']) ? $input_data_main['path_name'] : $old_path_name_cat;
        if ($old_path_name_cat !== $new_path_name_cat && $old_path_name_cat !== '' && $new_path_name_cat !== '') {
            $this->website_common->rewrite_seo_canonical_url_changed(
                $this->website_common->seo_canonical_path('news/list', $old_path_name_cat),
                $this->website_common->seo_canonical_path('news/list', $new_path_name_cat)
            );
        }
        $seo_status_cat = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_seo_page_row(
            $this->website_common->seo_canonical_path('news/list', $new_path_name_cat),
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
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function news_category_del($id)
    {
        $table_name = 'news_category';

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
        $sql = "SELECT news_category.id, news_category.path_name
                FROM news_category AS news_category
                WHERE news_category.id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);
        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('news/list', $value['path_name'])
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
            $this->common->command('update','news',$delete_data);
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');
        $this->sort->resort_command('news', ' `status` >-2');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function news_category_multiple_del($page_name)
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


            $this->news_category_del($delete_data);


        }

        redirect($_SESSION['go_back_page']['url']);
    }


    public function news_single($category_id = 0,$page = 1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_news';
        $_SESSION['left_list_sub_class']  = 'news_single';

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

        // 取得分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('news_category', 'category_name');

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
         **/
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$category_id}";
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/news_single_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/news_single_multiple_del/{$this->data['uri_second']}";
        $this->data['category_pages_url'] = "/{$this->data['uri_first']}/news_category/";
        $this->data['ajax_table_name']        = "news";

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
        $search_data = array('keyword' => '', 'category_sel'=>'', 'start_date' => '', 'end_date' => '', 'status_sel' => '');
        $this->data  = $this->search_session->initSearch($search_data, $this->data, $post_data);

        //定義搜尋分類
        if ($category_id > 0) {
            $this->data["category_sel"] = $category_id;
        }

        // 定義資料庫搜尋
        $sql = "SELECT a.*,b.`category_name`, 
                IF(a.`modify_time` != '0000-00-00 00:00:00', a.`modify_time`, a.`create_time`) AS modify_time,
                news_trans.pic, news_trans.pic_title, news_trans.title, news_trans.brief_introduction, news_trans.content
                FROM news as a
                LEFT JOIN `news_category_trans` as b ON  a.`category_id` = b.`category_id` AND b.language_code= ?
                LEFT JOIN news_trans ON a.id= news_trans.news_id AND news_trans.language_code= ?
                WHERE a.`status` > -2 ";

        $filter_data = array($lang_code, $lang_code);

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= "AND (news_trans.title like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義開始公佈日期搜尋
        if ($this->data["start_date"] != "") {
            $sql .= "AND a.public_date >= ? ";
            $filter_data[] = $this->data["start_date"];
        }
         // 定義分類搜尋
         if($this->data["category_sel"] != "") {
            $sql.= " AND a.category_id = ? ";
            $filter_data[] = $this->data["category_sel"];
        }

        // 定義結束公佈日期搜尋
        if ($this->data["end_date"] != "") {
            $sql .= "AND a.public_date <= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義狀態搜尋
        if ($this->data["status_sel"] != "") {
            $sql .= "AND a.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql .= "ORDER BY a.sort_id ASC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page'        => $page, //當前頁數
            'base_url'    => $this->data['own_pages_url'], //分頁URL
            'per_page'    => 30, //每頁顯示筆數
            'uri_segment' => 4, //URI哪一段為頁數
            'num_links'   => 3, //頁碼前後連結頁數
        );

        // 取得資料
        $return_data              = $this->common->select_pages($sql, $filter_data, $page_variable);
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

            // 定義圖片位置
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/{$value['pic']}" : '';

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/news_single_edit/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/news_single_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }
// muki_printr($this->data['table_list']);exit;
        $this->load->view('/cms/news/news_single.html', $this->data);
    }

    public function news_single_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_news';
        $_SESSION['left_list_sub_class']  = 'news_single';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/news_single_add_check";

        // 取得分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('news_category', 'category_name');

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'news', ' `status` > -2 ');

        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
        $this->data['pic_size']      = $this->data['_pic_size_list']['news_pic'];
        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['form_list'] = array(
            'meta_title' => '',
            'meta_description' => '',
            'meta_keyword' => '',
            'head' => '',
        );
        $this->data['seo_page_hint'] = '/news/detailed/{path_name}';

        $this->load->view('/cms/news/news_single_add.html', $this->data);
    }

    public function news_single_add_check()
    {
        $table_name = 'news';
        $trans_table = 'news_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array("content", "head");
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('news', ' `status` > -2 ', $sort_radio, $sort_value);

        // 整理輸入資料
        $append_data = array(
            'category_id' => isset($post_data['category_id'])? $post_data['category_id']: $this->common->get_data_f1('id', 'news_category', ' `status` > -2 '),
            'sort_id'     => $sort_id,
            'status'      => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier'    => $_SESSION['admin_info']['account'],
        );
        $unset_data = array('id', 'sort', 'sort_value');
        $input_data_all = muki_data_arrange($post_data, $append_data, $unset_data);

        $head_raw_add = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        //更新排序
        $res= $this->cms_common->arrange_db_sort('news',$input_data_all['sort_id']);
     
        if(isset($_FILES["pic"]["tmp_name"])){

            // 取得圖片寬高設定與路徑
            $pic_size_pic             = $this->data['_phrase']['pic_size_list']['news_pic'];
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
                'file_name'     => 'news_' . date("YmdHis" . rand(1, 999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size'      => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);

            // 有上傳圖片才做圖片處理
            if ($result_data != '') {
                $input_data_all['pic'] = $result_data['file_name'];

                // 判斷縮圖資料夾是否存在，不存在就建立
                $thumb_dir = "assets/uploads/{$pic_size_pic}/";
                $this->load->helper('file');
                muki_produced_dir($thumb_dir);

                muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], $thumb_dir.$result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
            }

        }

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


        $news_id = $res['value'];
        $input_data_all['news_id']= $news_id;
        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();          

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

        $path_name_final = $this->common->get_data_f1('path_name', 'news', 'id = ?', array($news_id));
        $seo_status = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        foreach ($language_code as $code) {
            $this->website_common->upsert_news_detailed_seo_row(
                $path_name_final,
                $code,
                array(
                    'name' => isset($post_data['title']) ? $post_data['title'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_add !== false ? $head_raw_add : '',
                    'status' => $seo_status,
                ),
                $_SESSION['admin_info']['account']
            );
        }

        $this->redirect_news_single_after_save();
    }

    public function news_single_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_news';
        $_SESSION['left_list_sub_class']  = 'news_single';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/news_single_edit_check";



        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
        $this->data['pic_size']      = $this->data['_pic_size_list']['news_pic'];
        // $this->data['pic_list_size'] = $this->data['_pic_size_list']['news_single_pic'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql                     = "SELECT news_trans.*, news.* FROM news 
                                        LEFT JOIN news_trans ON news.id= news_trans.news_id AND language_code= ?
                                        WHERE news.id = ? ";
        $filter_data             = array($lang_code, $id);
        $result_data             = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;

        // 取得分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('news_category', 'category_name' ,$result_data['category_id']);

        // 定義圖片路徑
        $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/{$this->data['form_list']['pic']}" : '';
        $this->data['form_list']['lang_code'] = $lang_code;

        $path_name = isset($result_data['path_name']) ? $result_data['path_name'] : '';
        $news_seo_url = $this->website_common->news_detailed_seo_canonical_url($path_name);
        $this->data['seo_page_hint'] = $news_seo_url !== '' ? $news_seo_url : '/news/detailed/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $news_seo_url, $lang_code);

        $this->load->view('/cms/news/news_single_edit.html', $this->data);
    }

    public function news_single_edit_check()
    {
        $table_name = 'news';
        $trans_table = 'news_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array("content", "head");
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $old_path_name = $this->common->get_data_f1('path_name', 'news', 'id = ?', array($post_data['id']));

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ', $sort_radio, $old_sort, $new_sort);

        // 整理輸入資料
        $id          = $post_data['id'];
        $append_data = array(
            'content'     => $this->input->post('content',FALSE),
            'sort_id'     => $sort_id,
            'status'      => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier'    => $_SESSION['admin_info']['account'],
        );      
        $unset_data = array('id', 'sort', 'old_sort', 'sort_value');
        if($post_data['path_name']==''){
            array_push($unset_data,'path_name');
        }          
        $input_data_all = muki_data_arrange($post_data, $append_data, $unset_data);

        $head_raw_edit = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        //更新排序
        $res= $this->cms_common->arrange_db_sort('news',$input_data_all['sort_id']);
     

        // 取得圖片寬高設定與路徑
        $pic_size_pic             = $this->data['_phrase']['pic_size_list']['news_pic'];
        $pic_size_pic_detail      = muki_getPicSize($pic_size_pic);

        // 定義舊上傳資料
        $filter_data   = array($id,$post_data['lang_code']);
        $old_file      = $this->common->get_data_f1('pic', $trans_table, 'id = ? AND language_code = ? ', $filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";


        if(isset($_FILES["pic"]["tmp_name"])){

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
                'file_name'     => 'news_' . date("YmdHis" . rand(1, 999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size'      => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $ori_file_path, 1);

            // 有上傳圖片才做圖片處理
            if ($result_data != '') {
                $input_data_all['pic'] = $result_data['file_name'];

                // 刪除舊縮圖
                muki_file_del('./assets/uploads/' . $pic_size_pic . '/' . $old_file);

                // 做縮圖
                muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], 'assets/uploads/' . $pic_size_pic . '/' . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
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
            'cond' => array('news_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table,$data);

        $new_path_name = isset($input_data_main['path_name']) ? $input_data_main['path_name'] : $old_path_name;
        if ($old_path_name !== $new_path_name && $old_path_name !== '' && $new_path_name !== '') {
            $this->website_common->rewrite_seo_url_news_detailed_path_changed($old_path_name, $new_path_name);
        }
        $seo_status_edit = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_news_detailed_seo_row(
            $new_path_name,
            $post_data['lang_code'],
            array(
                'name' => isset($post_data['title']) ? $post_data['title'] : '',
                'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                'analysis_code' => $head_raw_edit !== false ? $head_raw_edit : '',
                'status' => $seo_status_edit,
            ),
            $_SESSION['admin_info']['account']
        );

        $this->redirect_news_single_after_save();
    }

    public function news_single_del($id)
    {
        $table_name = 'news';
        $trans_table = 'news_trans';

        if ($id == '') {
            $this->redirect_news_single_or_session();
            return;
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案（含 path_name 以刪除對應 seo）
        $sql         = "SELECT {$table_name}.id, {$table_name}.path_name, {$trans_table}.pic FROM {$table_name} 
                        LEFT JOIN {$trans_table} ON {$table_name}.id = {$trans_table}.news_id 
                        WHERE {$table_name}.id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_news_detailed_path($value['path_name']);
            }
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['pic']}",
                ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/{$value['pic']}",
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $this->common->command('delete', $table_name, $data, 'cms_delete_after', $send_value);
        }
        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        $this->redirect_news_single_or_session();
    }

    // 多選刪除處理
    public function news_single_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->news_single_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        $this->redirect_news_single_or_session();
    }

    /**
     * 送出新增／修改新聞後導向：有上一頁則用 session，否則回新聞列表（無 category_id，與 news_category 設定的 go_back 一致）。
     */
    private function redirect_news_single_after_save()
    {
        $url = '';
        if (is_array($_SESSION['go_back_page'] ?? null) && isset($_SESSION['go_back_page']['url'])) {
            $url = trim((string) $_SESSION['go_back_page']['url']);
        }
        if ($url !== '') {
            redirect($url);
            return;
        }
        redirect("/{$this->data['uri_first']}/news_single/");
    }

    /**
     * 依 session 上一頁導向；無則回 CMS 後台根（避免空字串導到前台首頁）。
     */
    private function redirect_news_single_or_session()
    {
        $url = '';
        if (is_array($_SESSION['go_back_page'] ?? null) && isset($_SESSION['go_back_page']['url'])) {
            $url = trim((string) $_SESSION['go_back_page']['url']);
        }
        if ($url !== '') {
            redirect($url);
            return;
        }
        redirect('/' . $this->data['uri_first']);
    }
}
