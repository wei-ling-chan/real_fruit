<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Ajax_common extends AJAX_Controller {

	public function __construct()
	{
		parent::__construct();
	}

//任意欄位重複驗證-----------------------------------------------------------------------------------------------------------

    public function field_validate()
    {
        $table = $this->data['input_data']['table'];
        $field = $this->data['input_data']['field'];
        $value = $this->data['input_data']['value'];
        $lang = isset($this->data['input_data']['lang'])? $this->data['input_data']['lang']: '';

        $id = isset($this->data['input_data']['id']) ? $this->data['input_data']['id'] : '';

        // 取得資料
        $sql = "select id from {$table} where {$field} = ? ";
        $filter_data = array($value);

        // id不為空值就不搜尋該ID資料
        if($id != "") {
            $sql.= "and id != ? ";
            $filter_data[] = $id;
        }
        // 需要語系搜尋則加入搜尋條件
        if($lang != "") {
            $sql.= "and language_code = ? ";
            $filter_data[] = $lang;
        }

        $res = $this->common->get_data($sql,$filter_data);

        // 紀錄搜尋筆數
        $this->data['response_data']['num_rows'] = $res['num_rows'];

        echo json_encode($this->data['response_data']);
    }

//資料庫資料更新-----------------------------------------------------------------------------------------------------------

    public function database_data_update()
    {
        $table = $this->data['input_data']['table'];
        $field = $this->data['input_data']['field'];
        $value = $this->data['input_data']['value'];
        $id = $this->data['input_data']['id'];

        // 更新資料
        $update_data = array(
            'filed_data' => array(
                $field => $value
            ),
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update',$table,$update_data);

        $this->data['response_data']['result'] = $res['result'];

        echo json_encode($this->data['response_data']);
    }

//資料庫TEXT資料更新-----------------------------------------------------------------------------------------------------------

public function database_textdata_update()
{


    $table = $this->data['input_data']['table'];
    $field = $this->data['input_data']['field'];
    $value = $this->data['input_data']['value'];
    $id = $this->data['input_data']['id'];

    // 更新資料
    $update_data = array(
        'filed_data' => array(
            $field => $value
        ),
        'cond' => array('id' => $id)
    );

    $res = $this->common->command('update',$table,$update_data);

    $this->data['response_data']['data']= [
        'table' => $table,
        'field' => $field,
        'value' => $value,
    ];

    $this->data['response_data']['result'] = $res['result'];

    echo json_encode($this->data['response_data']);
}  


//異動收藏資料

    public function ajax_favorite()
    {
        if(isset($_SESSION['member_info'])){
            $table_name = 'member_favorite';
            $favorite_type = $this->data['input_data']['favorite_type'];
            $favorite_id = $this->data['input_data']['favorite_id'];
            $is_favorite = $this->data['input_data']['is_favorite'];
            $member_id = $_SESSION['member_info']['id'];

            switch ($favorite_type) {
                //地圖資料
                case 'map':
                    $favorite_type_val = 1;
                    break;
                
                default:
                    $favorite_type_val = '';
                    break;
            }

            if($favorite_type_val != '' && $is_favorite != 1){
                $data = array(
                    'filed_data' => array(),
                    'cond' => array('member_id' => $member_id, 'favorite_type' => $favorite_type_val, 'favorite_id' => $favorite_id)
                );
                // 資料刪除
                $this->common->command('delete',$table_name,$data);
            }
            else{
                $data = array(
                    'filed_data' => array(
                        'member_id' => $member_id,
                        'favorite_type' => $favorite_type_val,
                        'favorite_id' => $favorite_id,
                    ),
                    'cond' => array()
                );
                // 資料新增
                $this->common->command('insert',$table_name,$data);
            }
        }

        echo json_encode($this->data['response_data']);
    }

//blob 圖片上傳-----------------------------------------------------------------------------------------------------------

    public function upload_picture()
    {
        ini_set('memory_limit', '1024M');

        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        if (!is_dir('./assets/uploads/ori')) mkdir('./assets/uploads/ori', 0777);

        $list = array();
        foreach ( $_FILES as $key => $value ) {
            $fn = $value['name'];
            $type = $value['type'];
            $size = $value['size'];

            $ft = strrpos($fn, '.', 0);
            $fm = substr($fn, 0, $ft);
            $fe = substr($fn, $ft); //副檔名
            $file_path = './assets/uploads/ori/';
            $file_name = date("YmdHis".rand(1,999999)).$fe;
            $fp = $file_path.$file_name;

            move_uploaded_file($value['tmp_name'], $fp);

            if(filesize($fp) > 0){
                $list[$key] = array(
                    'name' => $file_name,
                    'url'  => $fp,
                    'type' => $type,
                    'size' => $size
                );
            }
        }

        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $json = json_encode($list,JSON_UNESCAPED_UNICODE);
        } else {
            $json = json_encode($list);
        }

        ob_clean();

        echo $json;
    }
}