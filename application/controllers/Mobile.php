<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Mobile extends MOBILE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}
	}

    //測試推播
    public function test_notice($mobile_code='',$mobile_type=1)
    {
        //載入通知 library
        $this->load->library('notice');

        $notice_id = 1;

        $info = array(
            'mobile_type'=>$mobile_type,
            'device_list'=>array($mobile_code),
            'title'=>'測試推播',
            'body'=>'推播內容',
            'url_link' => base_url("website/push_url?link=notification_detailed&id={$notice_id}&page_name=page1"),
            'badge'=>1
        );

        $this->notice->push_action($info);
    }

//推播連結-----------------------------------------------------------------------------------------------------------

    public function push_url()
    {
        $url_link = $this->input->get('link');
        $page_name =$this->input->get('page_name');
        $id = $this->input->get('id');

        if(!isset($_SESSION['member_info'])){

            $this->session->set_flashdata('MOBILE_MESSAGE', '請先登入APP');

            redirect("/mobile/login");
            exit;
        }
        else{
            if($id != ''){
                $url_link.="?id={$id}";
            }
            $_SESSION['PUSH_URL'] = $url_link;

            redirect("/mobile/".$page_name);
            exit;
        }
    }

//首頁-----------------------------------------------------------------------------------------------------------
	public function index()
	{ 
		$_SESSION['member_info']['id'] = 1;

		$this->load->view('mobile/index.html',$this->data);
	}
//各式頁面-----------------------------------------------------------------------------------------------------------
	public function f7_start()
	{
		$this->load->view('mobile/f7_start.html',$this->data);
	}
//換頁範例頁面-----------------------------------------------------------------------------------------------------------
    public function f7_page()
    {
        $this->load->view('mobile/f7_page.html',$this->data);
    }
//換頁範例頁面-----------------------------------------------------------------------------------------------------------
    public function f7_test()
    {
        $this->load->view('mobile/f7_test.html',$this->data);
    }
//換頁範例頁面-----------------------------------------------------------------------------------------------------------
    public function page()
    {
        $this->load->view('mobile/page/page.html',$this->data);
    }
    public function page1()
    {
        $this->load->view('mobile/page/page1.html',$this->data);
    }
    public function page1_1()
    {
        $this->load->view('mobile/page/page1_1.html',$this->data);
    }
    public function page1_2()
    {
        $this->load->view('mobile/page/page1_2.html',$this->data);
    }
    public function page1_3()
    {
        $this->load->view('mobile/page/page1_3.html',$this->data);
    }
    public function page2()
    {
        $this->load->view('mobile/page/page2.html',$this->data);
    }
    public function page2_1()
    {
        $this->load->view('mobile/page/page2_1.html',$this->data);
    }
    public function page2_2()
    {
        $this->load->view('mobile/page/page2_2.html',$this->data);
    }
    public function page2_3()
    {
        $this->load->view('mobile/page/page2_3.html',$this->data);
    }

//組件----------------------------------------------------------------------------------------------------------
	public function f7_module()
	{
		$this->load->view('mobile/f7_module.html',$this->data);
	}
	public function popup()
	{
		$this->load->view('mobile/module/popup.html',$this->data);
	}
	public function picker()
	{
		// 取得縣市鄉鎮資料
        list($zip, $city, $area) = $this->get_zip_data();
        $this->data['zip'] = json_encode($zip);
        $this->data['city'] = json_encode($city);
        $this->data['area'] = json_encode($area);

		$this->load->view('mobile/module/picker.html',$this->data);

	}
	public function searchbar()
	{
		$this->load->view('mobile/module/searchbar.html',$this->data);
	}

//常用 API----------------------------------------------------------------------------------------------------------
	public function f7_basic()
	{
		$this->load->view('mobile/f7_basic.html',$this->data);
	}

//圖片相關----------------------------------------------------------------------------------------------------------
	public function f7_picture()
	{
		$this->load->view('mobile/f7_picture.html',$this->data);
	}
	public function upload_picture()
	{
		$this->load->view('mobile/picture/upload_picture.html',$this->data);
	}
	public function crop_picture()
	{
		//處理圖片
	    $ori_dir = './assets/uploads/ori/';

	    if (isset($post_data['pic'])) {
	        //存檔路徑
	        $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
	        $save_path = ".{$this->data['_upload_path']}/{$size_name}";
	        if (!is_dir($save_path)) {
	            mkdir($save_path, 0777);
	        }

	        $pic_name = $post_data['pic'];
	        copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
	    }
	    else{
	        $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
	    }

	    $this->data['pic'] = $post_data['pic'];
		$this->load->view('mobile/picture/crop_picture.html',$this->data);
	}
	public function multi_upload_picture()
	{
		// 圖片資料
	    $pic_json = array();
	    $this->data['pic_json'] = json_encode($pic_json, true);

	    if(isset($post_data['pic'])){
	        // 定義存檔路徑
	        $size_name = $this->phrase_list['pic_size_list']['member_pic'];
	        $save_path = ".{$this->phrase_list['upload_path']}/{$size_name}";
	        if (!is_dir($save_path)) {
	            mkdir($save_path, 0777);
	        }

	        $insert = array();
	        foreach($post_data['pic'] as $key => $value){
	            $pic_name = '';
	            if($value['name'] != ''){
	                $pic_name = $value['name'];
	                copy($value['url'], "{$save_path}/{$pic_name}");
	            }

	            if($pic_name == '') continue;

	            $insert['filed_data'][] = array(
	                'pic'         => $pic_name,
	                'sort_id'     => $value['sort_id'],
	                'status'      => 1,
	                'create_time' => date('Y-m-d H:i:s')
	            );
	        }
	        if (isset($insert['filed_data'])){
	            $this->common->command('insert_batch',$table_name,$insert);
	        }
	    }

		$this->load->view('mobile/picture/multi_upload_picture.html',$this->data);
	}
	public function recode()
	{
		$this->load->view('mobile/picture/recode.html',$this->data);
	}

//其他 API----------------------------------------------------------------------------------------------------------
	public function f7_other()
	{
		$this->load->view('mobile/f7_other.html',$this->data);
	}

//其他 API----------------------------------------------------------------------------------------------------------
	public function talk_room()
	{
        $this->load->view('mobile/talk_room.html',$this->data);
	}

//地圖相關----------------------------------------------------------------------------------------------------------
	public function f7_map()
    {
        $this->load->view('mobile/f7_map.html',$this->data);

    }
//地圖相關----------------------------------------------------------------------------------------------------------
    public function map($category_sel=0)
    {
    	$member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        $this->data['category_sel'] = $category_sel = $category_sel != 0?$category_sel:'';
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $keyword = '';
        if($this->input->get('map_search')){
            $keyword = $this->input->get('map_search');
        }
        $this->data['keyword'] = $keyword;

        // 取得地圖分類
        $this->load->model('select_data');
        $this->data['category_data'] = $category_data = $this->select_data->get_class_data('coordinate_category', 'category_name', $category_sel);

        // 讀取model
        $this->load->model('website_example_model');

        //取得座標資料
        $update = array();
        $coordinate_list = array();
        $search_data = array('category_id' => $category_sel, 'favorite_id' => $member_id, 'keyword' => $keyword);
        $res = $this->website_example_model->get_coordinate_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                if($value['latitude'] == '' && $value['longitude'] == ''){
                    $latitude = $longitude = 0;
                    if($post_data['full_address'] != ''){
                        $coordinates = muki_get_coordinates($post_data['full_address']);
                        if(isset($coordinates['lat'])){
                            $latitude = $coordinates['lat'];
                        }
                        if(isset($coordinates['lng'])){
                            $longitude = $coordinates['lng'];
                        }
                    }
                    // 紀錄座標資訊
                    $update['filed_data'][] = array(
                        'id' => $value['id'],
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'modifier' => '',
                        'modify_time' => date('Y-m-d H:i:s'),
                    );

                    $value['latitude'] = $latitude;
                    $value['longitude'] = $longitude;
                }

                $coordinate_list[$value['id']] = $value;
            }
        }
        if(count($update) > 0){
            $update['cond'] = 'id';
            $this->common->command('update_batch', 'coordinate_list', $update);
        }
        $this->data['coordinate_list'] = $coordinate_list;
        $this->data['coordinate_json'] = json_encode($coordinate_list);

		$this->load->view('mobile/map/map.html',$this->data);
	}

//問卷----------------------------------------------------------------------------------------------------------
	public function question_permission($question_id=0)
	{
		// 取得csrf資料
        $csrf_data = muki_get_csrf();

		// 紀錄回應資料
        $this->data = array(
			'response_data' => array('result' => 0, 'csrf_data' => $csrf_data)
		);

		//檢查登入
        $member_id = '';
        if(!isset($_SESSION['member_info'])){
            $this->data['response_data']['result'] = -1;
            $this->data['response_data']['message'] = '請先登入會員';

            ob_clean();

	        // 回傳回應資料
	        echo json_encode($this->data['response_data']);

	        exit;
        }
        else{
            $member_id = $_SESSION['member_info']['id'];
        }

        //檢查問卷
        if($question_id == 0){
            $this->data['response_data']['result'] = -2;
            $this->data['response_data']['message'] = '查無此問卷';

            ob_clean();

	        // 回傳回應資料
	        echo json_encode($this->data['response_data']);

	        exit;
        }
        else{
            // 讀取問卷model
            $this->load->model('question_model');

            //取得問卷資料
            $question_data = array();
            $search_data = array('question_id' => $question_id, 'complete_id' => $member_id);
            $res = $this->question_model->get_question_data($search_data,'SINGLE');
            if($res['num_rows'] == 0){
                $this->data['response_data']['result'] = -2;
	            $this->data['response_data']['message'] = '查無此問卷';

	            ob_clean();

		        // 回傳回應資料
		        echo json_encode($this->data['response_data']);

		        exit;
            }
            else{
                $value = $res['result_data'];

                $value['period_status'] = 0;
                if(time() >= strtotime($value['start_date'])){
                    if(time() <= strtotime($value['end_date'])){
                        $value['period_status'] = 1;
                    }
                    else{
                        $value['period_status'] = 2;
                    }
                }

                //檢查問卷填寫時間是否過期
                switch ($value['period_status']) {
                    case 0:
                    	$this->data['response_data']['result'] = -3;
			            $this->data['response_data']['message'] = '問卷尚未開放填寫';

			            ob_clean();

				        // 回傳回應資料
				        echo json_encode($this->data['response_data']);

				        exit;
                        break;

                    case 1:
                        //是否填寫
                        if($value['is_complete'] == 1){
                        	$this->data['response_data']['result'] = -4;
				            $this->data['response_data']['message'] = '已經填寫過此份問卷';

				            ob_clean();

					        // 回傳回應資料
					        echo json_encode($this->data['response_data']);

					        exit;
                        }
                        //是否被代填
                        if($value['is_instead'] == 1){
                        	$this->data['response_data']['result'] = -5;
				            $this->data['response_data']['message'] = '已經有人代替您填寫過此份問卷';

				            ob_clean();

					        // 回傳回應資料
					        echo json_encode($this->data['response_data']);

					        exit;
                        }
                        break;

                    case 2:
                    	$this->data['response_data']['result'] = -6;
				        $this->data['response_data']['message'] = '問卷填寫時間已經截止';

				        ob_clean();

				        // 回傳回應資料
				        echo json_encode($this->data['response_data']);

				        exit;
                        break;

                    default:
                        break;
                }

                $question_data = $value;
            }
        }

        $this->data['response_data']['result'] = 1;
		$this->data['response_data']['result_data'] = $question_data;

        ob_clean();

        // 回傳回應資料
        echo json_encode($this->data['response_data']);
	}
	public function f7_question()
	{
		$member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        // 讀取問卷model
        $this->load->model('question_model');

        //取得問卷資料
        $question_list = array();
        $search_data = array('complete_id' => $member_id);
        $res = $this->question_model->get_question_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                $question_list[$value['id']] = $value;
            }
        }
        $idx = 0;
        foreach($question_list as $key => $value) {
            $idx++;
            $value['idx'] = sprintf('%02d', $idx);
            $question_list[$key] = $value;
        }
        $this->data['question_list'] = $question_list;

		$this->load->view('mobile/f7_question.html',$this->data);
	}
	public function question_detailed($question_id)
	{
		$this->data['question_id'] = $question_id;
		$this->data['permission_pages_url'] = "/{$this->data['uri_first']}/question_permission/{$question_id}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/question_check";

        // 讀取問卷model
        $this->load->model('question_model');

        //取得問卷資料
        $question_data = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_data($search_data, 'SINGLE');
        if($res['num_rows'] > 0){
        	$question_data = $res['result_data'];
        }
        $this->data['question_data'] = $question_data;

        //是否顯示題號
        $this->data['is_serial_number'] = $question_data['is_serial_number'];

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        $this->data['block_list'] = $block_list = $question_form_data['block_list'];
        $related_list = $question_form_data['related_list'];
        $this->data['related_json'] = $related_json = json_encode($related_list);

		$this->load->view('mobile/question/question_detailed.html',$this->data);
	}
	public function question_check()
    {
        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 讀取問卷model
        $this->load->model('question_model');

        //取得問卷資料
        $question_data = array();
        $search_data = array('question_id' => $post_data['question_id']);
        $res = $this->question_model->get_question_data($search_data, 'SINGLE');
        if($res['num_rows'] > 0){
        	$question_data = $res['result_data'];
        }

        //問卷 ID
        $question_id = $post_data['question_id'];

        //填寫人 ID
        $member_id = $_SESSION['member_info']['id'];

        //整理填寫資訊
        $sort_id = 0;
        $member_data = array();
        foreach ($post_data['member_info'] as $key => $value) {
            $sort_id++;
            $member_data[$sort_id] = $value;
        }

        //整理回應內容
        $sort_id = 0;
        $reply_data = array();
        foreach ($post_data as $key => $value) {
            if(strstr($key, 'block_')){
                $idx = str_replace('block_', '', $key);
                $sort_id++;
                if(isset($post_data['answer_'.$idx])){
                    $value['answer'] = $post_data['answer_'.$idx];
                }
                $reply_data[$sort_id] = $value;
            }
        }

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        //處理問卷回應
        foreach ($reply_data as $key => $value) {
            // 代填人 ID
            $instead_id = (isset($member_data[$key]['member_id']) && $member_data[$key]['member_id'] != $member_id)?$member_data[$key]['member_id']:0;
            // 紀錄填寫資訊
            $data = array(
                'filed_data' => array(
                    'member_id' => $member_id,
                    'question_id' => $question_id,
                    'is_instead' => ($instead_id == 0?0:1),
                    'instead_id' => $instead_id,
                    'member_name' => $member_data[$key]['member_name'],
                    'email' => $member_data[$key]['email'],
                    'status' => 1,
                    'modifier' => '',
                    'create_time' => date('Y-m-d H:i:s'),
                ),
                'cond' => array()
            );
            $related_res = $this->common->command('insert','question_reply_related',$data);
            if($related_res['result'] > 0){
                $related_id = $related_res['value'];
            }

            //新增問卷回應
            $this->question_model->question_reply_add($question_id, $question_form_data['block_list'], $related_id, $value);
        }

        // 取得csrf資料
        $csrf_data = muki_get_csrf();

        // 紀錄回應資料
        $this->data = array(
			'response_data' => array('result' => 1, 'csrf_data' => $csrf_data, 'message' => '填寫完成')
		);

		ob_clean();

        // 回傳回應資料
        echo json_encode($this->data['response_data']);
    }
    public function question_modify($question_id)
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        $this->data['question_id'] = $question_id;
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/question_modify_check";

        // 讀取問卷model
        $this->load->model('question_model');

        //取得問卷資料
        $question_data = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_data($search_data,'SINGLE');
        if($res['num_rows'] > 0){
            $question_data = $res['result_data'];
        }
        $this->data['question_data'] = $question_data;

        //是否顯示題號
        $this->data['is_serial_number'] = $question_data['is_serial_number'];

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        $this->data['block_list'] = $block_list = $question_form_data['block_list'];
        $related_list = $question_form_data['related_list'];
        $this->data['related_json'] = $related_json = json_encode($related_list);

        // 問卷內容------------------------------------------------------------

        $reply_list = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_reply_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                $member_info = array(
                    'reply_id' => $value['reply_id'],
                    'related_id' => $value['related_id'],
                    'is_instead' => $value['is_instead'],
                    'instead_id' => $value['instead_id'],
                    'serial_number' => $value['serial_number'],
                    'member_id' => $value['member_id'],
                    'member_name' => $value['member_name'],
                    'email' => $value['email'],
                    'create_time' => $value['create_time']
                );

                if($value['block_type'] == 'textarea'){
                    $value['answer'] = urlencode(str_replace('\n','', $value['answer']));
                }
                else if($value['block_type'] == 'checkbox'){
                    $value['answer'] = json_decode($value['answer'], true);
                }
                else if($value['block_type'] == 'address'){
                    $value['answer'] = json_decode($value['answer'], true);
                }

                $block_list[$value['question_block_id']] = $value;

                $reply_list[$value['related_id']] = array(
                    'member_info' => $member_info,
                    'block_list' => $block_list
                );
            }
        }
        $this->data['reply_list'] = $reply_list;
        $this->data['reply_json'] = $reply_json = json_encode($reply_list);

        $this->load->view('mobile/question/question_modify.html',$this->data);
    }
    public function question_modify_check()
    {
        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 讀取問卷model
        $this->load->model('question_model');

        //問卷 ID
        $question_id = $post_data['question_id'];

        //整理填寫資訊
        $sort_id = 0;
        $member_data = array();
        foreach ($post_data['member_info'] as $key => $value) {
            $sort_id++;
            $member_data[$sort_id] = $value;
        }

        //整理回應內容
        $sort_id = 0;
        $reply_data = array();
        foreach ($post_data as $key => $value) {
            if(strstr($key, 'block_')){
                $idx = str_replace('block_', '', $key);
                $sort_id++;
                if(isset($post_data['answer_'.$idx])){
                    $value['answer'] = $post_data['answer_'.$idx];
                }
                $reply_data[$sort_id] = $value;
            }
        }

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        //處理問卷回應
        $update = array();
        foreach ($reply_data as $key => $value) {
            $value['member_id'] = $member_data[$key]['related_id'];
            // 紀錄填寫資訊
            $update['filed_data'][] = array(
                'id' => $value['member_id'],
                'member_name' => $member_data[$key]['member_name'],
                'email' => $member_data[$key]['email'],
                'modifier' => '',
                'modify_time' => date('Y-m-d H:i:s'),
            );
            $reply_data[$key] = $value;
        }

        //修改問卷回應
        $this->question_model->question_reply_edit($question_id, $question_form_data['block_list'], $reply_data);

        if(count($update) > 0){
            $update['cond'] = 'id';
            $this->common->command('update_batch', 'question_reply_related', $update);
        }

        // 取得csrf資料
        $csrf_data = muki_get_csrf();

        // 紀錄回應資料
        $this->data = array(
			'response_data' => array('result' => 1, 'csrf_data' => $csrf_data, 'message' => '修改完成')
		);

		ob_clean();

        // 回傳回應資料
        echo json_encode($this->data['response_data']);
    }

}







