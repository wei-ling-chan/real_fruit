<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Ajax_cms extends AJAX_Controller {

	public function __construct()
	{
		parent::__construct();




	}

    // google第三方登入驗證
	public function login_google_oauth() {
		
		// create Client Request to access Google API
		require_once APPPATH . 'third_party/google_api/autoload.php';


        $this->oauthClientID = '921773598826-rekd5aas36on6q6b6qr5ej55c01pob09.apps.googleusercontent.com';
		$this->oauthClientSecret = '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';
		$this->redirectUrl = 'https://demo-website.ycseo.tw/cms/login';

        $client = new Google_Client(['client_id' => $this->oauthClientID]);  // Specify the CLIENT_ID of the app that accesses the backend
        $payload = $client->verifyIdToken($this->data['input_data']['token']);
        if ($payload) {
            $userid = $payload['sub'];

            $google_oauth= [
                'email' => $payload['email'],
                'name' => $payload['name'],
                'user_id' => $payload['sub'],
                'client_id' => $payload['aud'],
                'token' => $this->data['input_data']['token']
            ];

            $_SESSION['google_oauth'] = json_encode($google_oauth,TRUE);

            $this->data['response_data']['result'] = 1;
            $this->data['response_data']['title'] = '成功登入';
            $this->data['response_data']['content'] = '';
            $this->data['response_data']['data'] = $payload;


        } else {
            // Invalid ID token
            $this->data['response_data']['result'] = 0;
            $this->data['response_data']['title'] = '驗證失敗';
            $this->data['response_data']['content'] = '系統驗證失敗, 請聯繫管理員或以其他方式登入, 謝謝';
            $this->data['response_data']['data'] = '';


        }
        echo json_encode($this->data['response_data']);
	}



//驗證碼驗證-----------------------------------------------------------------------------------------------------------

    public function captcha_validate()
    {
        // 紀錄輸入的驗證碼
        $captcha = $this->data['input_data']['captcha'];

        // 比對驗證碼是否相同
        if($captcha == $_SESSION['captcha']) {
            $this->data['response_data']['result'] = 1;
        }

        echo json_encode($this->data['response_data']);
    }

/**
 * 紀錄選取的資料
 * @return
**/

    public function save_check_list()
    {
        $action_page = $this->data['input_data']['action_page'];
        $check_val = $this->data['input_data']['check_val'];
        $action = $this->data['input_data']['action'];

        // 儲存勾選資料
        $this->options_record->save_options_data($action_page,$check_val,$action);

        $this->data['response_data']['result'] = 1;
        echo json_encode($this->data['response_data']);
    }

//順序修改-----------------------------------------------------------------------------------------------------------

    public function sort_change()
    {
        $table = isset($this->data['input_data']['table']) ? $this->data['input_data']['table'] : '';
        $act = isset($this->data['input_data']['act']) ? $this->data['input_data']['act'] : '';
        $id = isset($this->data['input_data']['id']) ? $this->data['input_data']['id'] : '';
        $condition = isset($this->data['input_data']['condition']) ? $this->data['input_data']['condition'] : '';

        if($table != '' && $act != '' && $id > 0) {
            // 取得舊排序
            $filter_data = array($id);
            $old_sort = $this->common->get_data_f1('sort_id',$table,'id = ? ',$filter_data);

            // 舊排序大於0才處理
            if($old_sort > 0) {
                // 排序往前就-1，往後就+1
                if($act == 'up') {
                    $update_sort = $old_sort - 1;
                } else {
                    $update_sort = $old_sort + 1;
                }

                // 排序後須大於0才執行
                if($update_sort > 0) {
                    // 沒有搜尋條件時的排序
                    if($condition == '') {
                        $new_sort = $this->sort->sort_edit($table,3,$old_sort,$update_sort);
                    } else {
                        $new_sort = $this->sort->sort_edit_command($table,$condition,3,$old_sort,$update_sort);
                    }

                    // 更新排序
                    $update_data = array(
                        'filed_data' => array(
                            'sort_id' => $new_sort
                        ),
                        'cond' => array('id' => $id)
                    );
                    $res = $this->common->command('update',$table,$update_data);

                    $this->data['response_data']['result'] = $res['result'];

                } 
                    
                // 取得目前資料的排序進行比對, 如果該排序有多筆則對其他筆相同資料以及大於的排序+1
                $current_sort = $this->common->get_data_f1('sort_id',$table,'id = ? ',$filter_data);
                $count = $this->common->get_data_f1('count(id)',$table,'sort_id = ? ',$old_sort);

                // 若有重複的排序, 則更新相同的排序
                if($count>1){
                    // 取得相同排序的所有資料id
                    if($condition==''){
                        $res = $this->db->select('id')->from($table)->where('sort_id',$old_sort)->where('id!= ', $id)
                        ->get()->result_array();

                        $index=0;
                        $id_arr = array_column($res, 'id');
                        foreach($id_arr as $val){
                            $res = $this->db->set('sort_id', $old_sort + $index, FALSE)->where('id= ', $val)->update($table);                    
                            $index++;
                        }

                        // 對原本大於的排序加上對應排序階層(例如, 原本1,1,1,2 則對排序2 +2)
                    //     $res = $this->db->set('sort_id', $old_sort + $count-1, FALSE)->where('sort_id >', $old_sort)->where_not_in('id', $id_arr)
                    //    ->update($table);    

                    } elseif($condition!=''){
                        $res = $this->db->select('id')->from($table)->where('sort_id',$old_sort)->where('id!= ', $id)
                        ->where($condition)->get()->result_array();
                        // 對相同排序的資料逐一增加排序
                        $index=0;
                        $id_arr = array_column($res, 'id');
                        foreach($id_arr as $val){
                            $res = $this->db->set('sort_id', $old_sort + $index, FALSE)->where('id= ', $val)->update($table);                    
                            $index++;
                        }

                        // 對原本大於的排序加上對應排序階層(例如, 原本1,1,1,2 則對排序2 +2)
                        // $res = $this->db->set('sort_id', $old_sort + $count-1, FALSE)->where('sort_id >', $old_sort)->where_not_in('id', $id_arr)
                        // ->where($condition)->update($table);    
                    }

                    
                
                }

            }

            echo json_encode($this->data['response_data']);
        }
    }

//順序修改(拖拉)-----------------------------------------------------------------------------------------------------------
    public function process_sortable() {
        $table_name = $this->input->post('table_name'); // 從請求中獲取表格名稱
        $order = $this->input->post('order'); // 獲取排序順序

        if (!$table_name) {
            echo json_encode(['status' => 'error', 'message' => 'Table name is required']);
            return;
        }

        // 如果提供了排序順序，則使用它更新資料庫
        if ($order) {
            foreach ($order as $sort_id => $id) {
                $this->db->where('id', $id);
                $this->db->update($table_name, ['sort_id' => $sort_id + 1]);
            }
        }

        // 獲取排序後的資料
        $this->db->order_by('sort_id', 'ASC');
        $query = $this->db->get($table_name);
        $sorted_data = $query->result();

        // 返回 JSON 格式的排序資料
        echo json_encode(['status' => 'success', 'data' => $sorted_data]);
    }


    

    
/**
 * 取得常用回覆內容
 *
 * @return  string
 */
    public function ajax_get_message_common_reply()
    {
        $id = $this->data['input_data']['id'];

        // 取得常用回覆內容
        $filter_data = array($id);
        $this->data['response_data']['result'] = 1;
        $this->data['response_data']['content'] = $this->common->get_data_f1('content','message_common_reply','id = ?',$filter_data);

        echo json_encode($this->data['response_data']);
    }

/**
 * 取得全部會員，依據搜尋資料
 *
 * @return  string
 */
    public function select_member_getall()
    {
        $search_data = $this->data['input_data']['search_data'];

        if($search_data) {
            $search_arrange_data = array();
            foreach ($search_data as $key => $value) {
                $search_arrange_data[$value['name']] = $value['value'];
            }

            $sql = "SELECT id, account, member_name, gender, mobile, email, status
                FROM member_list
                WHERE 1 ";

            $filter_data = array();

            // 定義關鍵字搜尋
            if($search_arrange_data['keyword'] != '') {
                $sql.= 'AND (account LIKE ? OR member_name LIKE ? OR mobile LIKE ? OR email LIKE ?) ';
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
                $filter_data[] = "%{$search_arrange_data["keyword"]}%";
            }

            // 定義性別搜尋
            if($search_arrange_data['gender_sel'] != '') {
                $sql.= 'AND gender = ? ';
                $filter_data[] = $search_arrange_data['gender_sel'];
            }

            // 定義狀態搜尋
            if($search_arrange_data['status_sel'] != '') {
                $sql.= 'AND status = ? ';
                $filter_data[] = $search_arrange_data['status_sel'];
            }
        }

        $res = $this->common->get_data($sql, $filter_data);

        if($res) {
            $this->data['response_data']['num_rows'] = $res['num_rows'];
            $this->data['response_data']['result_data'] = $res['result_data'];
        } else {
            $this->data['response_data']['num_rows'] = 0;
            $this->data['response_data']['result_data'] = array();
        }

        echo json_encode($this->data['response_data']);
    }

/**
 * 取得列表選單，依據列表選項
 *
 * @return  JSON
 */

    public function ajax_select_navlist()
    {
        $nav_page_type = $this->data['input_data']['nav_page_type'];
        $default_lang = $this->data['input_data']['default_lang'];
        $filter_data[] = $default_lang;

        if($nav_page_type=='news_category'){

            $sql = "SELECT nc.id, nc.path_name, nct.category_name FROM news_category as nc
                    LEFT JOIN news_category_trans as nct ON nc.id= nct.category_id
                    WHERE nct.language_code = ? AND nc.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);

        } elseif($nav_page_type=='article_category'){

            $sql = "SELECT ac.id, ac.path_name , ac.level, act.category_name FROM article_category as ac
                    LEFT JOIN article_category_trans as act ON ac.id= act.category_id
                    WHERE act.language_code = ? AND ac.status > 0 ORDER BY level";
            $res = $this->common->get_data($sql, $filter_data);

            foreach($res['result_data'] as $key => $val){
                $res['result_data'][$key]['category_name'] = '階層'.$val['level'].': '.$val['category_name'];
            }

        } elseif($nav_page_type=='album_category'){

            $sql = "SELECT ac.id, ac.path_name , ac.level, act.category_name FROM album_category as ac
                    LEFT JOIN album_category_trans as act ON ac.id= act.category_id
                    WHERE act.language_code = ? AND ac.status > 0 ORDER BY level";
            $res = $this->common->get_data($sql, $filter_data);

            foreach($res['result_data'] as $key => $val){
                $res['result_data'][$key]['category_name'] = '階層'.$val['level'].': '.$val['category_name'];
            }

        } elseif($nav_page_type=='tech_list'){

            $sql = "SELECT tl.id, tl.path_name ,tlt.title as category_name FROM tech_list as tl
                    LEFT JOIN tech_list_trans as tlt ON tl.id= tlt.category_id
                    WHERE tlt.language_code = ? AND tl.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);

        } elseif($nav_page_type=='product_category'){

            $sql = "SELECT pc.id, pc.path_name , pc.level, pct.category_name FROM product_category as pc
                    LEFT JOIN product_category_trans as pct ON pc.id= pct.category_id
                    WHERE pct.language_code = ? AND pc.status > 0 ORDER BY level";
            $res = $this->common->get_data($sql, $filter_data);

            foreach($res['result_data'] as $key => $val){
                $res['result_data'][$key]['category_name'] = '階層'.$val['level'].': '.$val['category_name'];
            }

        } elseif($nav_page_type=='news'){

            $sql = "SELECT n.id, CONCAT('/news/detailed/',n.path_name) as path_name, nt.title as page_name FROM news as n
                    LEFT JOIN news_trans as nt ON n.id= nt.news_id
                    WHERE nt.language_code = ? AND n.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);

        } elseif($nav_page_type=='product'){

            $sql = "SELECT pl.id, CONCAT('/product/detailed/', pl.path_name) as path_name, plt.product_name as page_name FROM product_list as pl
                    LEFT JOIN product_list_trans as plt ON pl.id= plt.product_id
                    WHERE plt.language_code = ? AND pl.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);

        } elseif($nav_page_type=='article'){

            $sql = "SELECT al.id, CONCAT('/article/pages/', al.path_name) as path_name, alt.article_name as page_name FROM article_list as al
                    LEFT JOIN article_list_trans as alt ON al.id= alt.article_id
                    WHERE alt.language_code = ? AND al.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);

        } elseif($nav_page_type=='album'){

            $sql = "SELECT al.id, CONCAT('/album/detailed/', al.path_name) as path_name, alt.album_name as page_name FROM album_list as al
                    LEFT JOIN album_list_trans as alt ON al.id= alt.article_id
                    WHERE alt.language_code = ? AND al.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);

        } elseif($nav_page_type=='tech_block'){
         
            $sql = "SELECT tb.id, CONCAT('/support/detailed/', tb.path_name) as path_name, tbt.title as page_name FROM tech_block as tb
                    LEFT JOIN tech_block_trans as tbt ON tb.id= tbt.tech_id
                    WHERE tbt.language_code = ? AND tb.status > 0 ";
            $res = $this->common->get_data($sql, $filter_data);            

        }

        $this->data['response_data']['result_data'] = $res['result_data'];

        echo json_encode($this->data['response_data']);
    }

/**
 * 取得圖片列表資料
 * table: 圖片資料表
 * id: 資料id
 * offset: 跳過前面幾筆資料
 * 
 * @return  JSON
 */
    public function ajax_get_more_images()
    {
        $table = $this->data['input_data']['table'];
        $id = $this->data['input_data']['id'];
        $offset = $this->data['input_data']['offset'];


        if($table=='album_picture'){

            $res = $this->db->select('pic')->from('album_picture')
            ->where('album_id', $id)
            ->where('status > 0')
            ->order_by('sort_id', 'ASC');

            // 跳過前N張圖片
            if($offset>0){
                $res= $res->offset($offset); 
            }
            $res= $res->limit(3)
            ->get()->result_array();
        }

        $this->data['response_data']['result_data'] = $res;

        echo json_encode($this->data['response_data']);
    }
 
}