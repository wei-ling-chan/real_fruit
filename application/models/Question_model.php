<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Question_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

/**
 * 取得問卷資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

	public function get_question_data($search_data,$type='MULTIPLE',$page_variable=array())
	{
		// 查詢完成填寫資料
		$is_complete = '';
		$complete_sql = '';
		if(isset($search_data['complete_id']) AND $search_data['complete_id'] != '') {
			$is_complete = ", IF(reply_related.member_id!=0,1,0) AS is_complete, IF(reply_related.is_instead!=0,1,0) AS is_instead";
			$complete_sql = "LEFT JOIN question_reply_related AS reply_related ON reply_related.question_id = main.id AND reply_related.member_id = {$search_data['complete_id']} ";
		}

		// 查詢資料
		$sql = "SELECT main.* {$is_complete}
				FROM question_list AS main
					{$complete_sql}
				WHERE 1 ";

		$filter_data = array();

		// 問卷ID搜尋
		if(isset($search_data['question_id']) AND $search_data['question_id'] != '') {
			$sql.= "AND main.id = ? ";
			$filter_data[] = $search_data['question_id'];
		}

		$sql.= "ORDER BY main.start_date DESC ";

		if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql,$filter_data,$type);
            // 根據取得資料類型作處理
            if($type == 'SINGLE') {
                // 有找到資料才做整理
                if($res['num_rows'] == 1) {
                	$value = $res['result_data'];

                	$value['is_complete'] = isset($value['is_complete'])?$value['is_complete']:0;
                	$value['is_instead'] = isset($value['is_instead'])?$value['is_instead']:0;

                	// 定義圖片
                    $value['pic_src'] = ($value['pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['question_pic']}/{$value['pic']}": '';

                	$value['period_status'] = $this->get_period_status($value['start_date'], $value['end_date']);

                	$value['date_format'] = date('Y/m/d', strtotime($value['start_date'])).' ~ '.date('Y/m/d', strtotime($value['end_date']));

                	$value['public_date'] = date('Y/m/d', strtotime($value['create_time']));
                    $value['year'] = date('Y', strtotime($value['public_date'].' 00:00:00'));

                	$res['result_data'] = $value;
                }
            } else {
                // 整理資料
                foreach ($res['result_data'] as $key => $value) {
                	$value['is_complete'] = isset($value['is_complete'])?$value['is_complete']:0;
                	$value['is_instead'] = isset($value['is_instead'])?$value['is_instead']:0;

                	// 定義圖片
                    $value['pic_src'] = ($value['pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['question_pic']}/{$value['pic']}": '';

                	$value['period_status'] = $this->get_period_status($value['start_date'], $value['end_date']);

                	$value['date_format'] = date('Y/m/d', strtotime($value['start_date'])).' ~ '.date('Y/m/d', strtotime($value['end_date']));

                	$value['public_date'] = date('Y/m/d', strtotime($value['create_time']));
                    $value['year'] = date('Y', strtotime($value['public_date'].' 00:00:00'));

                	$res['result_data'][$key] = $value;
                }
            }
        } else {
            $res = $this->common->select_pages($sql,$filter_data,$page_variable,'website');

            // 整理資料
            foreach ($res['table_list'] as $key => $value) {
            	$value['is_complete'] = isset($value['is_complete'])?$value['is_complete']:0;
            	$value['is_instead'] = isset($value['is_instead'])?$value['is_instead']:0;

            	// 定義圖片
                $value['pic_src'] = ($value['pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['question_pic']}/{$value['pic']}": '';

            	$value['period_status'] = $this->get_period_status($value['start_date'], $value['end_date']);

            	$value['date_format'] = date('Y/m/d', strtotime($value['start_date'])).' ~ '.date('Y/m/d', strtotime($value['end_date']));

            	$value['public_date'] = date('Y/m/d', strtotime($value['create_time']));
                $value['year'] = date('Y', strtotime($value['public_date'].' 00:00:00'));

            	$res['table_list'][$key] = $value;
            }
        }

        return $res;
	}

/**
 * 取得問卷期間狀態
 *
 * @param  datetime $start_date 開始日期
 * @param  datetime $end_date   結束日期
 * @return integer             期間狀態
 */
	public function get_period_status($start_date, $end_date){
		$period_status = 0;
		if(time() >= strtotime($start_date)){
			if(time() < strtotime($end_date)){
				$period_status = 1;
			}
			else{
				$period_status = 2;
			}
		}
		return $period_status;
	}

/**
 * 取得問卷內容
 *
 * @param  integer $question_id 問卷ID
 * @return array
 */
	public function get_question_block_list($question_id){
		//區塊
		$block_ids = '';
		$block_list = array();
		$sql = "SELECT * FROM question_block WHERE question_id = '{$question_id}' AND status = '1' ORDER BY sort_id ASC ";
		$res = $this->common->get_data($sql);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
				$value['block_description'] = urlencode(str_replace('\n','', $value['block_description']));

				$value['item_list'] = array();

				$block_list[] = $value;
				$block_ids .= ($block_ids != ''?',':'').$value['id'];
			}
		}

		if($block_ids != ''){
			//選項
			$item_list = array();
			$sql = "SELECT item.*, related.related_list
					FROM question_block_item AS item
						LEFT JOIN question_block_related AS related ON related.block_item_id = item.id
					WHERE item.block_id IN ({$block_ids}) AND item.status = '1'
					GROUP BY item.id ORDER BY item.sort_id ASC ";
			$res = $this->common->get_data($sql);
			if($res['num_rows'] > 0){
				foreach ($res['result_data'] as $key => $value) {
					//關聯題目
					if($value['related_list'] != ''){
						$value['related_list'] = explode(',', $value['related_list']);
					}

					$item_list[$value['block_id']][] = $value;
				}
			}
			foreach ($block_list as $key => $value) {
				if(isset($item_list[$value['id']])){
					$value['item_list'] = $item_list[$value['id']];
				}
				$block_list[$key] = $value;
			}
		}

		return $block_list;
	}

/**
 * 取得問卷表單內容
 *
 * @param   string      $question_id           問卷id
 * @return  array
 */

	public function get_question_form_data($question_id)
	{
		//取得問卷內容
        $question_list = $this->get_question_block_list($question_id);
        $block_list = array();
        $related_list = array();
        foreach ($question_list as $key1 => $val1) {
            $item_list = $val1['item_list'];
            $val1['item_list'] = array();
            $val1['is_related'] = 0; //預設沒有關聯
            $val1['related_list'] = array();
            foreach ($item_list as $key2 => $val2) {
                $val1['item_list'][$val1['sort_id'].'_'.$val2['sort_id']] = $val2;

                //取得關聯題目
                if(isset($val2['related_list']) && is_array($val2['related_list'])){
                    $val1['related_list'][$val2['sort_id']] = $val2['related_list'];
                    $related_list[$val1['sort_id']][$val2['sort_id']] = $val2['related_list'];
                }
            }
            $block_list[$val1['sort_id']] = $val1;
        }
        foreach ($block_list as $key1 => $val1) {
            foreach ($val1['related_list'] as $key2 => $val2) {
                foreach ($val2 as $key3 => $val3) {
                    //存在被關聯
                    if(isset($block_list[($val3 + 1)])){
                        $block_list[($val3 + 1)]['is_related'] = 1;
                    }
                }
            }
        }
        $result_data = array(
        	'block_list' => $block_list,
        	'related_list' => $related_list,
        );
        return $result_data;
	}

/**
 * 處理問卷內容與項目
 *
 * @param integer $question_id 問卷ID
 * @param array $block_list   題目資料列
 * @param array $item_list    項目資料列
 * @param array $related_list 關聯資料列
 */
	public function set_block_list($question_id, $block_list, $item_list, $related_list)
	{
        $data = array(
            'filed_data' => array('status'=>'-2'),
            'cond' => array('question_id' => $question_id)
        );
        $this->common->command('update','question_block',$data);

        $data = array(
            'filed_data' => array('status'=>'-2'),
            'cond' => array('question_id' => $question_id)
        );
        $this->common->command('update','question_block_item',$data);

        $data = array(
            'filed_data' => array('status'=>'-2'),
            'cond' => array('question_id' => $question_id)
        );
        $this->common->command('delete','question_block_related',$data);

        $block_item_list = array();
        foreach ($item_list as $key => $value) {
        	$tmp = explode('_', $key);
        	if($tmp[1] != 'subIdx'){
        		//跳題
        		if(isset($related_list['jump'][$key])){
        			$value['related_list'] = $related_list['jump'][$key];
        		}
        		$block_item_list[$tmp[0]][$tmp[1]] = $value;
        	}
        }

        $sort_id = 0;
        $insert_data = array();
        $update_data = array();
        $insert_related_data = array();
        foreach ($block_list as $key => $value) {
        	if($value['is_del'] == 0){
        		$sort_id++;
        		$value['sort_id'] = $sort_id;

		        $data = array(
		            'filed_data' => array(
						'question_id'       => $question_id,
						'block_type'        => $value['block_type'],
						'block_name'        => (isset($value['block_name'])?$value['block_name']:''),
						'block_description' => (isset($value['block_description'])?$value['block_description']:''),
						'block_set'         => (isset($value['block_set'])?$value['block_set']:''),
						'is_required'       => $value['is_required'],
						'sort_id'           => $value['sort_id'],
						'status'            => 1,
						'modifier'          => (isset($_SESSION['admin_info'])?$_SESSION['admin_info']['account']:''),
		            ),
		            'cond' => array()
		        );

		        $block_id = 0;
		        //新增資料
		        if(!isset($value['id'])){
		        	$data['filed_data']['create_time'] = date('Y-m-d H:i:s');
			        $res = $this->common->command('insert','question_block',$data);

			        if($res['result']){
			        	$block_id = $res['value'];
			        }
		        }
		        //修改資料
		        else{
		        	$block_id = $data['cond']['id'] = $value['id'];
		        	$data['filed_data']['modify_time'] = date('Y-m-d H:i:s');
		        	$this->common->command('update','question_block',$data);
			    }

			    //處理選項
			    if($block_id != 0){
			    	if(isset($block_item_list[$key])){
			    		$sort_idx = 0;
			    		foreach ($block_item_list[$key] as $key1 => $val1) {
			    			if($val1['is_del'] == 0){
			    				$sort_idx++;

			    				if(isset($val1['related_list'])){
			    					$block_item_id = 0;
			    					if(!isset($val1['id'])){
			    						$data = array(
								            'filed_data' => array(
												'question_id'  => $question_id,
												'block_id'     => $block_id,
												'item_content' => (isset($val1['item_content'])?$val1['item_content']:''),
												'item_min'     => (isset($val1['item_min'])?$val1['item_min']:''),
												'item_max'     => (isset($val1['item_max'])?$val1['item_max']:''),
												'item_unit'    => (isset($val1['item_unit'])?$val1['item_unit']:''),
												'is_other'     => (isset($val1['is_other'])?$val1['is_other']:''),
												'sort_id'      => $sort_idx,
												'status'       => 1,
												'modifier'     => (isset($_SESSION['admin_info'])?$_SESSION['admin_info']['account']:''),
												'create_time'  => date('Y-m-d H:i:s')
								            ),
								            'cond' => array()
								        );
								        $res = $this->common->command('insert','question_block_item',$data);

								        if($res['result']){
								        	$block_item_id = $res['value'];
								        }
			    					}
			    					else{
			    						// 修改資料
						        		$update_data['filed_data'][] = array(
											'id'           => $val1['id'],
											'question_id'  => $question_id,
											'block_id'     => $block_id,
											'item_content' => (isset($val1['item_content'])?$val1['item_content']:''),
											'item_min'     => (isset($val1['item_min'])?$val1['item_min']:''),
											'item_max'     => (isset($val1['item_max'])?$val1['item_max']:''),
											'item_unit'    => (isset($val1['item_unit'])?$val1['item_unit']:''),
											'is_other'     => (isset($val1['is_other'])?$val1['is_other']:''),
											'sort_id'      => $sort_idx,
											'status'       => 1,
											'modifier'     => (isset($_SESSION['admin_info'])?$_SESSION['admin_info']['account']:''),
											'modify_time'  => date('Y-m-d H:i:s')
										);

										$block_item_id = $val1['id'];
			    					}

			    					//處理隱藏設定
			    					if($block_item_id != 0){
				    					// 新增資料
						        		$insert_related_data['filed_data'][] = array(
											'question_id'   => $question_id,
											'block_id'      => $block_id,
											'block_item_id' => $block_item_id,
											'related_list'  => $val1['related_list']
										);
						        	}
			    				}
			    				else{
				    				if(!isset($val1['id'])){
				    					// 新增資料
						        		$insert_data['filed_data'][] = array(
											'question_id'  => $question_id,
											'block_id'     => $block_id,
											'item_content' => (isset($val1['item_content'])?$val1['item_content']:''),
											'item_min'     => (isset($val1['item_min'])?$val1['item_min']:''),
											'item_max'     => (isset($val1['item_max'])?$val1['item_max']:''),
											'item_unit'    => (isset($val1['item_unit'])?$val1['item_unit']:''),
											'is_other'     => (isset($val1['is_other'])?$val1['is_other']:''),
											'sort_id'      => $sort_idx,
											'status'       => 1,
											'modifier'     => (isset($_SESSION['admin_info'])?$_SESSION['admin_info']['account']:''),
											'create_time'  => date('Y-m-d H:i:s')
										);
						        	}
						        	else{
						        		// 修改資料
						        		$update_data['filed_data'][] = array(
											'id'           => $val1['id'],
											'question_id'  => $question_id,
											'block_id'     => $block_id,
											'item_content' => (isset($val1['item_content'])?$val1['item_content']:''),
											'item_min'     => (isset($val1['item_min'])?$val1['item_min']:''),
											'item_max'     => (isset($val1['item_max'])?$val1['item_max']:''),
											'item_unit'    => (isset($val1['item_unit'])?$val1['item_unit']:''),
											'is_other'     => (isset($val1['is_other'])?$val1['is_other']:''),
											'sort_id'      => $sort_idx,
											'status'       => 1,
											'modifier'     => (isset($_SESSION['admin_info'])?$_SESSION['admin_info']['account']:''),
											'modify_time'  => date('Y-m-d H:i:s')
										);
						        	}
						        }
			    			}
			    		}
			    	}
			    }
        	}
        }

        if(count($insert_data) > 0){
			$insert_data['cond'] = array();
            $this->common->command('insert_batch','question_block_item',$insert_data);
		}
		if(count($update_data) > 0){
			$update_data['cond'] = 'id';
            $this->common->command('update_batch','question_block_item',$update_data);
		}
		if(count($insert_related_data) > 0){
			$insert_related_data['cond'] = array();
            $this->common->command('insert_batch','question_block_related',$insert_related_data);
		}
    }

/**
 * 處理問卷匯出內容與項目
 *
 * @param  integer $question_id 問卷ID
 * @param  string $member_ids  會員ID群
 * @return  array
 */
    public function get_question_reply_export_data($question_id, $member_ids)
    {
    	$block_list = array();
    	$sql = "SELECT * FROM question_block WHERE question_id = '{$question_id}' AND block_type != 'topic' AND block_type != 'hr' AND status = 1 ";
    	$res = $this->common->get_data($sql);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
				$block_list[$value['id']] = $value;
			}
		}

    	$answer_list = array();
    	if($member_ids != ''){
			$sql = "SELECT * FROM question_reply WHERE question_id = '{$question_id}' AND member_id IN ({$member_ids}) ";
			$res = $this->common->get_data($sql);
			if($res['num_rows'] > 0){
				foreach ($res['result_data'] as $key => $value) {
					if($value['block_type'] == 'checkbox'){
						$value['answer'] = implode(', ', json_decode($value['answer'], true));
					}
					else if($value['block_type'] == 'address'){
						$value['answer'] = implode('', json_decode($value['answer'], true));
					}

					$answer_list[$value['member_id']][$value['question_block_id']] = $value['answer'];
				}
			}
		}
		$list = array();
		foreach ($answer_list as $key1 => $val1) {
			foreach ($block_list as $key2 => $val2) {
				$list[$key1][$key2] = isset($answer_list[$key1][$val2['id']])?$answer_list[$key1][$val2['id']]:'';
			}
		}

		return $list;
    }

/**
 * 處理問卷匯出問題
 *
 * @param  integer $question_id 問卷ID
 * @return  array
 */
    public function get_question_column_label($question_id)
    {
    	$block_list = array();
    	$sql = "SELECT id, block_name FROM question_block WHERE question_id = '{$question_id}' AND block_type != 'topic' AND block_type != 'hr' AND status = 1 ";
    	$res = $this->common->get_data($sql);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
				$block_list[$value['id']] = array(
					'topic' => $value['block_name'],
					'width' => 30
				);
			}
		}

		return $block_list;
    }

/**
 * 新增問卷回應
 *
 * @param   integer     $question_id           問卷ID
 * @param   string      $question_info         問卷資訊
 * @param   string      $member_ids            會員ID群
 * @param   string      $reply_data            回應內容
 * @return  array
 */

	public function question_reply_add($question_id, $question_info, $member_id, $reply_data)
	{
		$table_name = 'question_reply';

		//取得目前最大單號
		$serial_number = '';
		$prefix_code = 'Q';
		$pre_code = $prefix_code.date('Ymd');
		$now_serial_number = $this->common->get_data_f1('serial_number', $table_name, " `serial_number` LIKE '{$pre_code}%' ORDER BY id DESC");
		if ($now_serial_number == ''){
			$serial_number = $pre_code.'00001';
		}
		else{
			$now_serial_number = substr($now_serial_number, strlen($pre_code));
			$now_serial_number = intval($now_serial_number)+1;
			$serial_number = $pre_code.sprintf('%05d', $now_serial_number);
		}

		$insert = array();
		foreach ($question_info as $key1 => $val1) {
			if(isset($reply_data[$val1['id']])){
				$reply_info = $reply_data[$val1['id']];
				//開始處理回應
				if(is_array($reply_info)){
					//地址
					if($val1['block_type'] == 'address'){
						if($reply_info['address'] != ''){
							if (version_compare(phpversion(), '5.4.0', '>=')) {
					            $answer = json_encode($reply_info,JSON_UNESCAPED_UNICODE);
					        } else {
					            $answer = json_encode($reply_info);
					        }

					        $insert['filed_data'][] = array(
								'serial_number'          => $serial_number,
								'member_id'              => $member_id,
								'question_id'            => $question_id,
								'question_block_id'      => $val1['id'],
								'question_block_item_id' => 0,
								'block_type'             => $val1['block_type'],
								'question'               => $val1['block_name'],
								'answer'                 => $answer,
								'status'                 => 1,
								'create_time'            => date('Y-m-d H:i:s'),
								'modifier'               => '',
							);
					    }
					}
					//多選題, 項目排序
					else if($val1['block_type'] == 'checkbox' || $val1['block_type'] == 'itemsort'){
						$answer_list = array();
						foreach ($reply_info as $key2 => $val2) {
							$item_id = $val2;

							$reply = $val1['item_list'][$item_id]['item_content'];
							//若為其它，讓使用者填寫
							if(isset($reply_data['answer'][$item_id])){
								$reply = $reply_data['answer'][$item_id];
							}
							$answer_list[$item_id] = $reply;
						}
						if (version_compare(phpversion(), '5.4.0', '>=')) {
				            $answer = json_encode($answer_list,JSON_UNESCAPED_UNICODE);
				        } else {
				            $answer = json_encode($answer_list);
				        }

						$insert['filed_data'][] = array(
							'serial_number'          => $serial_number,
							'member_id'              => $member_id,
							'question_id'            => $question_id,
							'question_block_id'      => $val1['id'],
							'question_block_item_id' => 0,
							'block_type'             => $val1['block_type'],
							'question'               => $val1['block_name'],
							'answer'                 => $answer,
							'status'                 => 1,
							'create_time'            => date('Y-m-d H:i:s'),
							'modifier'               => '',
						);
					}
				}
				else{
					$answer = $reply_info;

					if($answer != ''){
						//單選題, 下拉選單
						if($val1['block_type'] == 'radio' || $val1['block_type'] == 'select'){
							$item_id = $reply_info;

							$answer = isset($val1['item_list'][$item_id])?$val1['item_list'][$item_id]['item_content']:'';
							//若為其它，讓使用者填寫
							if(isset($reply_data['answer'][$item_id])){
								$answer = $reply_data['answer'][$item_id];
							}

							$insert['filed_data'][] = array(
								'serial_number'          => $serial_number,
								'member_id'              => $member_id,
								'question_id'            => $question_id,
								'question_block_id'      => $val1['id'],
								'question_block_item_id' => $item_id,
								'block_type'             => $val1['block_type'],
								'question'               => $val1['block_name'],
								'answer'                 => $answer,
								'status'                 => 1,
								'create_time'            => date('Y-m-d H:i:s'),
								'modifier'               => '',
							);
						}
						//日期
						else if($val1['block_type'] == 'date'){
							$answer = date('Y/m/d', strtotime($answer));

							$insert['filed_data'][] = array(
								'serial_number'          => $serial_number,
								'member_id'              => $member_id,
								'question_id'            => $question_id,
								'question_block_id'      => $val1['id'],
								'question_block_item_id' => 0,
								'block_type'             => $val1['block_type'],
								'question'               => $val1['block_name'],
								'answer'                 => $answer,
								'status'                 => 1,
								'create_time'            => date('Y-m-d H:i:s'),
								'modifier'               => '',
							);
						}
						//文字欄位
						else{
							$insert['filed_data'][] = array(
								'serial_number'          => $serial_number,
								'member_id'              => $member_id,
								'question_id'            => $question_id,
								'question_block_id'      => $val1['id'],
								'question_block_item_id' => 0,
								'block_type'             => $val1['block_type'],
								'question'               => $val1['block_name'],
								'answer'                 => $answer,
								'status'                 => 1,
								'create_time'            => date('Y-m-d H:i:s'),
								'modifier'               => '',
							);
						}
					}
				}
			}
		}
		if(count($insert) > 0){
			$insert['cond'] = array();
            $this->common->command('insert_batch',$table_name,$insert);
		}
	}

/**
 * 修改問卷回應
 *
 * @param  integer $question_id 問卷ID
 * @param  array $question_info     題目內容
 * @param  array $update_reply_data 修改內容
 * @return array
 */

	public function question_reply_edit($question_id, $question_info, $update_reply_data)
	{
		$table_name = 'question_reply';

		//取得對應資料
		$question_block_list = array();
		$serial_number_list = array();
		$member_ids = '';
		foreach ($update_reply_data as $key => $value) {
			$member_ids.=($member_ids != ''?',':'').$value['member_id'];
		}
		if($member_ids != ''){
			$sql = "SELECT id, member_id, question_block_id, serial_number FROM `{$table_name}` WHERE question_id = '{$question_id}' AND member_id IN ({$member_ids}) ORDER BY id DESC ";
			$res = $this->common->get_data($sql);
			if($res['num_rows'] > 0){
				foreach ($res['result_data'] as $key => $value) {
					$question_block_list[$value['member_id']][$value['question_block_id']] = $value['id'];
					$serial_number_list[$value['member_id']] = $value['serial_number'];
				}
			}
		}

		if(count($serial_number_list) == 0){
			//取得目前最大單號
			$serial_number = '';
			$prefix_code = 'Q';
			$pre_code = $prefix_code.date('Ymd');
			$now_serial_number = $this->common->get_data_f1('serial_number', $table_name, " `serial_number` LIKE '{$pre_code}%' ORDER BY id DESC");
			if ($now_serial_number == ''){
				$serial_number = $pre_code.'00001';
			}
			else{
				$now_serial_number = substr($now_serial_number, strlen($pre_code));
				$now_serial_number = intval($now_serial_number)+1;
				$serial_number = $pre_code.sprintf('%05d', $now_serial_number);
			}
		}

		$insert = array();
		$update = array();
		$delete = array();
		foreach ($update_reply_data as $key => $value) {
			$reply_data = $value;
			foreach ($question_info as $key1 => $val1) {
				if(isset($reply_data[$val1['id']])){
					$reply_info = $reply_data[$val1['id']];

					$id = isset($question_block_list[$value['member_id']][$val1['id']])?$question_block_list[$value['member_id']][$val1['id']]:0;
					$serial_number = isset($serial_number_list[$value['member_id']])?$serial_number_list[$value['member_id']]:$serial_number;

					//開始處理回應
					if(is_array($reply_info)){
						//地址
						if($val1['block_type'] == 'address'){
							if($reply_info['address'] != ''){
								if (version_compare(phpversion(), '5.4.0', '>=')) {
						            $answer = json_encode($reply_info,JSON_UNESCAPED_UNICODE);
						        } else {
						            $answer = json_encode($reply_info);
						        }

						        if($id != 0){
							        $update['filed_data'][] = array(
										'id'          => $id,
										'question'    => $val1['block_name'],
										'answer'      => $answer,
										'modify_time' => date('Y-m-d H:i:s'),
										'modifier'    => '',
									);
							    }
							    else{
							    	$insert['filed_data'][] = array(
										'serial_number'          => $serial_number,
										'member_id'              => $value['member_id'],
										'question_id'            => $question_id,
										'question_block_id'      => $val1['id'],
										'question_block_item_id' => 0,
										'block_type'             => $val1['block_type'],
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'status'                 => 1,
										'create_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
							    }
						    }
						}
						//多選題, 項目排序
						else if($val1['block_type'] == 'checkbox' || $val1['block_type'] == 'itemsort'){
							$answer_list = array();
							foreach ($reply_info as $key2 => $val2) {
								$item_id = $val2;

								$reply = $val1['item_list'][$item_id]['item_content'];
								//若為其它，讓使用者填寫
								if(isset($reply_data['answer'][$item_id])){
									$reply = $reply_data['answer'][$item_id];
								}
								$answer_list[$item_id] = $reply;
							}
							if (version_compare(phpversion(), '5.4.0', '>=')) {
					            $answer = json_encode($answer_list,JSON_UNESCAPED_UNICODE);
					        } else {
					            $answer = json_encode($answer_list);
					        }

					        if($id != 0){
								$update['filed_data'][] = array(
									'id'          => $id,
									'question'    => $val1['block_name'],
									'answer'      => $answer,
									'modify_time' => date('Y-m-d H:i:s'),
									'modifier'    => '',
								);
							}
							else{
								$insert['filed_data'][] = array(
									'serial_number'          => $serial_number,
									'member_id'              => $value['member_id'],
									'question_id'            => $question_id,
									'question_block_id'      => $val1['id'],
									'question_block_item_id' => 0,
									'block_type'             => $val1['block_type'],
									'question'               => $val1['block_name'],
									'answer'                 => $answer,
									'status'                 => 1,
									'create_time'            => date('Y-m-d H:i:s'),
									'modifier'               => '',
								);
							}
						}
					}
					else{
						$answer = $reply_info;

						if($answer != ''){
							//單選題, 下拉選單
							if($val1['block_type'] == 'radio' || $val1['block_type'] == 'select'){
								$item_id = $reply_info;

								$answer = isset($val1['item_list'][$item_id])?$val1['item_list'][$item_id]['item_content']:'';
								//若為其它，讓使用者填寫
								if(isset($reply_data['answer'][$item_id])){
									$answer = $reply_data['answer'][$item_id];
								}

								if($id != 0){
									$update['filed_data'][] = array(
										'id'                     => $id,
										'question_block_item_id' => $item_id,
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'modify_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
								}
								else{
									$insert['filed_data'][] = array(
										'serial_number'          => $serial_number,
										'member_id'              => $value['member_id'],
										'question_id'            => $question_id,
										'question_block_id'      => $val1['id'],
										'question_block_item_id' => $item_id,
										'block_type'             => $val1['block_type'],
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'status'                 => 1,
										'create_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
								}
							}
							//日期
							else if($val1['block_type'] == 'date'){
								$answer = date('Y/m/d', strtotime($answer));

								if($id != 0){
									$update['filed_data'][] = array(
										'id'                     => $id,
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'modify_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
								}
								else{
									$insert['filed_data'][] = array(
										'serial_number'          => $serial_number,
										'member_id'              => $value['member_id'],
										'question_id'            => $question_id,
										'question_block_id'      => $val1['id'],
										'question_block_item_id' => 0,
										'block_type'             => $val1['block_type'],
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'status'                 => 1,
										'create_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
								}
							}
							//文字欄位
							else{
								if($id != 0){
									$update['filed_data'][] = array(
										'id'                     => $id,
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'modify_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
								}
								else{
									$insert['filed_data'][] = array(
										'serial_number'          => $serial_number,
										'member_id'              => $value['member_id'],
										'question_id'            => $question_id,
										'question_block_id'      => $val1['id'],
										'question_block_item_id' => 0,
										'block_type'             => $val1['block_type'],
										'question'               => $val1['block_name'],
										'answer'                 => $answer,
										'status'                 => 1,
										'create_time'            => date('Y-m-d H:i:s'),
										'modifier'               => '',
									);
								}
							}
						}
					}
				}
				else{
					$id = isset($question_block_list[$value['member_id']][$val1['id']])?$question_block_list[$value['member_id']][$val1['id']]:0;
					if($id != 0){
						$delete[$id] = $id;
					}
				}
			}
		}
		if(count($insert) > 0){
			$insert['cond'] = array();
            $this->common->command('insert_batch',$table_name,$insert);
		}
		if(count($update) > 0){
			$update['cond'] = 'id';
            $this->common->command('update_batch',$table_name,$update);
		}
		if(count($delete) > 0){
			foreach ($delete as $key => $value) {
				$data = array(
	                'filed_data' => array(),
	                'cond' => array(
	                	'id' => $value
	                )
	            );
	            $this->common->command('delete',$table_name,$data);
			}
		}
	}

/**
 * 取得問卷回應內容
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

	public function get_question_reply_data($search_data,$type='MULTIPLE',$page_variable=array())
	{
		$sql = "SELECT reply.*, reply.id AS reply_id, reply.member_id AS related_id,
		               related.member_id, related.is_instead, related.instead_id, related.member_name, related.email
				FROM question_reply_related AS related
					LEFT JOIN question_reply AS reply ON reply.member_id = related.id
				WHERE related.status = 1 ";

		$filter_data = array();

		if(isset($search_data['question_id']) AND $search_data['question_id'] != '') {
			$sql.= "AND related.question_id = ? ";
			$filter_data[] = $search_data['question_id'];
		}

		if(isset($search_data['complete_id']) AND $search_data['complete_id'] != '') {
			$sql.= "AND related.member_id = ? ";
			$filter_data[] = $search_data['complete_id'];
		}

		if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql,$filter_data,$type);
        } else {
            $res = $this->common->select_pages($sql,$filter_data,$page_variable,'website');
        }

        return $res;
	}

}