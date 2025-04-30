<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Cms_common extends CI_Model {

	public function __construct()
	{
		parent::__construct();
	}

/**
 * 選單生成
 *
 * @return	array
 */
	public function cms_menu($admin_id)
	{
		$menu_data = array();

		// 取得主選單資料
		$sql = "SELECT * FROM menu WHERE status = '1' ORDER BY sort_id";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data);

		if($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
				$icon_prefix = explode('-',$value['icon']);
				$menu_data[$value['id']] = array(
					'm_name' => $value['name'],
					'm_icon' => $icon_prefix[0].' '.$value['icon'],
					'm_topic' => $value['topic']
				);
			}

			//找符合權限的子選單
			$sql = "SELECT b.*
					FROM admin_auth a
						LEFT JOIN menu_sub b ON a.menu_sub_id = b.id
					WHERE a.admin_user_id = ? AND status = '1'
					ORDER BY sort_id";
			$filter_data = array($admin_id);
			$res = $this->common->get_data($sql,$filter_data);

			if($res['num_rows'] > 0) {
				foreach ($res['result_data'] as $key => $value) {
					//子選單必須存在能顯示的主險單中才加入
					if(isset($menu_data[$value['menu_id']])) {
						$menu_data[$value['menu_id']]['menu_sub_list'][] = array(
							'name' => $value['name'],
							'short_name' => strtoupper($value['short_name']),
							'topic' => $value['topic'],
							'short_topic' => $value['short_topic'],
							'url' => $value['url']
						);
					}
				}
			}
		}

		//將選單中沒有子選單的主選單刪除
		foreach ($menu_data as $key => $value) {
			if(!isset($value['menu_sub_list'])) {
				unset($menu_data[$key]);
			}
		}

		return $menu_data;
	}

/**
 * 匯出資料庫表單
 * @
 * @param   string  $table           MySQL資料表(STRING/ARRAY)
 * @param   array   $table_cond      MySQL資料表欄位選擇條件(selected/escape)
 * @param   array   $cond_col        MySQL資料表選擇欄位
 * @param   array   $multi_col       MySQL資料表多值屬性欄位(欄位名稱,組合筆數)
 * @return  
 */

/**
	// 使用範例

		// 單一資料表==========================================================================
	  $cond_col= array('file_url2','file_url3','d','n','create_time');
	  $multi_col= array('file_url1' => 3);
	  $this->cms_common->export_DB_field_data('product_list', $table_cond, $cond_col, $multi_col);

		// 多資料表============================================================================
		$cond_col= array(
		    'product_category' => array('category_name'),
		    'product_list' => array('file_url2','file_url3','d','n','create_time')
		);

		$multi_col= array(
		    'product_category' => array('category_name' => 5),
		    'product_list' => array('file_url1' => 3)
		);

		$this->cms_common->export_DB_field_data(
		    array('product_category','product_list'),
		    $table_cond, $cond_col,$multi_col);
*/

	public function get_DB_field($table='', $table_cond='', $cond_col='', $multi_col=''){

		// if(is_array($table) AND count($table)>1)
		// {
		// 	$merged_table="";
		// 	foreach($table as $k => $v){
		// 		$merged_table.= $v."_";
		// 	}
		// 	$file_name= $merged_table.date('Y-m-d');
		// 	$Title= "[DB_merge]_".$merged_table."Column";
		// } elseif(is_array($table) AND count($table)==1){
		// 	$table_name=  $table[0];
		// 	$file_name= $table_name."_".date('Y-m-d');
		// 	$Title= "[DB]_".$table_name."_Column";
		// } elseif(!is_array($table) AND $table!=""){
		// 	$table_name=  $table;
		// 	$file_name= $table_name."_".date('Y-m-d');
		// 	$Title= "[DB]_".$table_name."_Column";			
		// } else{
		// 	muki_printr("請帶入資料庫的table_name參數!!");
		// 	exit;
		// }

		if(is_array($table) AND count($table)>1)
		{ // 多資料表
			foreach($table as $key=> $table_name)
			{
				// $sql = "SELECT COLUMN_NAME as name, DATA_TYPE as type, COLUMN_KEY as primary_key, COLUMN_COMMENT as comment, EXTRA 
				// FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'yc' AND TABLE_NAME = '{$table_name}'";

				//取資料表資料
				$res =$this->db->select('COLUMN_NAME as name, DATA_TYPE as type, COLUMN_KEY as primary_key, COLUMN_COMMENT as comment, EXTRA')
					->from('INFORMATION_SCHEMA.COLUMNS')
					->where('TABLE_SCHEMA',$this->db->database)
					->where('TABLE_NAME',$table_name)
					->get()->result_array();

				if(isset($table_cond[$table_name]) AND $table_cond[$table_name]=='selected'){
					//selected, 只留下有選到的的欄位,移除未選到的
					foreach($res as $key => $val){
						if(!in_array($val['name'],$cond_col[$table_name])){
							unset($res[$key]);
						}						
					}					
				} elseif(isset($table_cond[$table_name]) AND $table_cond[$table_name]=='escape'){
					//escape, 移除指定要忽略的欄位
					foreach($res as $key => $val){

						if(in_array($val['name'],$cond_col[$table_name])){
							unset($res[$key]);
						}
					}
				}

				//為多值屬性欄位增加資料行
				if(isset($multi_col[$table_name])){
					$temp_arr=array(); 
					$multi_col_name= array_keys($multi_col[$table_name]);

					foreach($res as $key => $val){

						$multi_num= isset($multi_col[$table_name][$val['name']])? $multi_col[$table_name][$val['name']]: 1;
						
						if(in_array($val['name'],$multi_col_name) AND $multi_num>1){

							for($cnt=1; $cnt<= $multi_num; $cnt++){
								$temp_val= $val;
								$temp_val['name'].= "|".$cnt;								
								$temp_val['comment'].= $cnt;
								array_push($temp_arr, $temp_val);
							}
						} else{
							array_push($temp_arr, $val);
						}
					}
					$res= $temp_arr;
				}

				foreach($res as $k => $v)
				{
					$res[$k]['table_name']= $table_name;
				}

				if(!isset($fields))
				{
					$fields= $res;
				} else{
					$fields= array_merge($fields, $res);
				}
			}
		} else{ // 單一資料表
			//取資料表資料
			$table_name= $table;
			$res =$this->db->select('COLUMN_NAME as name, DATA_TYPE as type, COLUMN_KEY as primary_key, COLUMN_COMMENT as comment, EXTRA')
				->from('INFORMATION_SCHEMA.COLUMNS')
				->where('TABLE_SCHEMA',$this->db->database)
				->where('TABLE_NAME',$table_name)
				->get()->result_array();

				// muki_printr($res);


				if(isset($table_cond) AND $table_cond=='selected'){
					//selected, 只留下有選到的的欄位,移除未選到的
					foreach($res as $key => $val){
						if(!in_array($val['name'],$cond_col)){
							unset($res[$key]);
						}
					}					
				} elseif(isset($table_cond) AND $table_cond=='escape'){
					//escape, 移除指定要忽略的欄位
					foreach($res as $key => $val){

						if(in_array($val['name'],$cond_col)){
							unset($res[$key]);
						}
					}
				}

				//為多值屬性欄位增加資料行
				if(isset($multi_col) AND !empty($multi_col)){
					$temp_arr=array(); 
					$multi_col_name= array_keys($multi_col);

					foreach($res as $key => $val){

						$multi_num= isset($multi_col[$table_name][$val['name']])? $multi_col[$table_name][$val['name']]: 1;
						
						if(in_array($val['name'],$multi_col_name) AND $multi_num>1){

							for($cnt=1; $cnt<= $multi_num; $cnt++){
								$temp_val= $val;
								$temp_val['comment'].= $cnt;
								array_push($temp_arr, $temp_val);
							}
						} else{
							array_push($temp_arr, $val);
						}
					}
					$res= $temp_arr;
				}
				foreach($res as $k => $v)
				{
					$res[$k]['table_name']= $table_name;
				}				
			$fields= $res;
			// muki_printr($fields);exit;
		}
		return $fields;
	}

	public function export_DB_field($fields=array()){

		// EXCEL橫欄編號===========================================================================
		$column_letter= array('A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z',
			'AA','AB','AC','AD','AE','AF','AG','AH','AI','AJ','AK','AL','AM','AN','AO','AP','AQ','AR','AS','AT','AU','AV','AW','AX','AY','AZ',
			'BA','BB','BC','BD','BE','BF','BG','BH','BI','BJ','BK','BL','BM','BN','BO','BP','BQ','BR','BS','BT','BU','BV','BW','BX','BY','BZ',
			'CA','CB','CC','CD','CE','CF','CG','CH','CI','CJ','CK','CL','CM','CN','CO','CP','CQ','CR','CS','CT','CU','CV','CW','CX','CY','CZ');



		// 定義EXCEL初始化
		$config = array(
			'file_name' => 'Export_file',
			'Creator' => "",
			'LastModifiedBy' => '',
			'Title' => '',
			'Subject' => '',
			'Description' => '',
			'Keywords' => '',
			'Category' => ''
		);
	
		$this->load->library('excel',$config);

		$this->excel->setActiveSheetIndex(0);
		$this->excel->getActiveSheet()->setTitle('Upload_Sheet');


		foreach ($fields as $key=> $field)
		{
			// ================ 處理標題列 ===================================
			$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."1", $field['table_name']."||\n".$field['name']);
			$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."2", $field['type']);
			$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."3", $field['comment']);
			// $this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setWidth(30); 

      $this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getAlignment()->setWrapText(true); 
      $this->excel->getActiveSheet()->getStyle($column_letter[$key]."2")->getAlignment()->setWrapText(true); 
      $this->excel->getActiveSheet()->getStyle($column_letter[$key]."3")->getAlignment()->setWrapText(true); 

      $this->excel->getActiveSheet()->getRowDimension(1)->setVisible(false);
      $this->excel->getActiveSheet()->getRowDimension(2)->setVisible(false);

			// 自動增加的欄位則隱藏
			if($field['EXTRA']=='auto_increment'){
				$this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setVisible(false);
			} 
			// PK顯著標示
			if($field['primary_key']=='PRI'){
				$this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');	
			}
			// ================ 處理標題列END ===================================


		}		


		//待補REF==================================================================
		// $this->excel->createSheet();
		// $this->excel->setActiveSheetIndex(1);
		// $this->excel->getActiveSheet()->setCellValue('A1', 'Something');
		// $this->excel->getActiveSheet()->setTitle('Ref_Sheet');
		//========================================================================

		// $this->excel->setActiveSheetIndex(0);
		// $this->excel->create_file('xls');
	}


	public function export_DB_field_data($table='', $table_cond='', $cond_col='', $multi_col='')
	{
		// EXCEL橫欄編號===========================================================================
		$column_letter= array('A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z',
			'AA','AB','AC','AD','AE','AF','AG','AH','AI','AJ','AK','AL','AM','AN','AO','AP','AQ','AR','AS','AT','AU','AV','AW','AX','AY','AZ',
			'BA','BB','BC','BD','BE','BF','BG','BH','BI','BJ','BK','BL','BM','BN','BO','BP','BQ','BR','BS','BT','BU','BV','BW','BX','BY','BZ',
			'CA','CB','CC','CD','CE','CF','CG','CH','CI','CJ','CK','CL','CM','CN','CO','CP','CQ','CR','CS','CT','CU','CV','CW','CX','CY','CZ');



		if(is_array($table) AND count($table)>1)
		{
			$merged_table="";
			foreach($table as $k => $v){
				$merged_table.= $v."_";
			}
			$file_name= $merged_table.date('Y-m-d');
			$Title= "[DB_merge]_".$merged_table."Column";
		} elseif(is_array($table) AND count($table)==1){
			$table_name=  $table[0];
			$file_name= $table_name."_".date('Y-m-d');
			$Title= "[DB]_".$table_name."_Column";
		} elseif(!is_array($table) AND $table!=""){
			$table_name=  $table;
			$file_name= $table_name."_".date('Y-m-d');
			$Title= "[DB]_".$table_name."_Column";			
		} else{
			muki_printr("請帶入資料庫的table_name參數!!");
			exit;
		}
			



		// 定義EXCEL初始化
		$config = array(
			'file_name' => $file_name,
			'Creator' => "TEST",
			'LastModifiedBy' => '',
			'Title' => $Title,
			'Subject' => '',
			'Description' => '',
			'Keywords' => '',
			'Category' => ''
		);
	
		$this->load->library('excel',$config);

		$this->excel->setActiveSheetIndex(0);
		$this->excel->getActiveSheet()->setTitle('Upload_Sheet');

		if(is_array($table) AND count($table)>1)
		{ // 多資料表
			foreach($table as $key=> $table_name)
			{
				// $sql = "SELECT COLUMN_NAME as name, DATA_TYPE as type, COLUMN_KEY as primary_key, COLUMN_COMMENT as comment, EXTRA 
				// FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'yc' AND TABLE_NAME = '{$table_name}'";

				//取資料表資料
				$res =$this->db->select('COLUMN_NAME as name, DATA_TYPE as type, COLUMN_KEY as primary_key, COLUMN_COMMENT as comment, EXTRA')
					->from('INFORMATION_SCHEMA.COLUMNS')
					->where('TABLE_SCHEMA',$this->db->database)
					->where('TABLE_NAME',$table_name)
					->get()->result_array();


				if(isset($table_cond[$table_name]) AND $table_cond[$table_name]=='selected'){
					//selected, 只留下有選到的的欄位,移除未選到的
					foreach($res as $key => $val){
						if(!in_array($val['name'],$cond_col[$table_name])){
							unset($res[$key]);
						}
					}					
				} elseif(isset($table_cond[$table_name]) AND $table_cond[$table_name]=='escape'){
					//escape, 移除指定要忽略的欄位
					foreach($res as $key => $val){
						if(in_array($val['name'],$cond_col[$table_name])){
							unset($res[$key]);
						}
					}
				}

				//為多值屬性欄位增加資料行
				if(isset($multi_col[$table_name])){
					$temp_arr=array(); 
					$multi_col_name= array_keys($multi_col[$table_name]);

					foreach($res as $key => $val){

						$multi_num= isset($multi_col[$table_name][$val['name']])? $multi_col[$table_name][$val['name']]: 1;
						
						if(in_array($val['name'],$multi_col_name) AND $multi_num>1){

							for($cnt=1; $cnt<= $multi_num; $cnt++){
								$temp_val= $val;
								$temp_val['name'].= "|".$cnt;								
								$temp_val['comment'].= $cnt;
								array_push($temp_arr, $temp_val);
							}
						} else{
							array_push($temp_arr, $val);
						}
					}
					$res= $temp_arr;
				}

				foreach($res as $k => $v)
				{
					$res[$k]['table_name']= $table_name;
				}

				if(!isset($fields))
				{
					$fields= $res;
				} else{
					$fields= array_merge($fields, $res);
				}
			}

			// muki_printr($fields);exit;





			foreach ($fields as $key=> $field)
			{
				$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."1", $field['table_name']."||\n".$field['name']);
				$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."2", $field['type']);
				$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."3", $field['comment']);
				// $this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setWidth(30); 

        $this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getAlignment()->setWrapText(true); 
        $this->excel->getActiveSheet()->getStyle($column_letter[$key]."2")->getAlignment()->setWrapText(true); 
        $this->excel->getActiveSheet()->getStyle($column_letter[$key]."3")->getAlignment()->setWrapText(true); 

        $this->excel->getActiveSheet()->getRowDimension(1)->setVisible(false);
        $this->excel->getActiveSheet()->getRowDimension(2)->setVisible(false);



				// 自動增加的欄位則隱藏
				if($field['EXTRA']=='auto_increment'){
					$this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setVisible(false);
				} 
				// PK顯著標示
				if($field['primary_key']=='PRI'){
					$this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');	
				}
			}

		} else{ // 單一資料表
			//取資料表資料
			$res =$this->db->select('COLUMN_NAME as name, DATA_TYPE as type, COLUMN_KEY as primary_key, COLUMN_COMMENT as comment, EXTRA')
				->from('INFORMATION_SCHEMA.COLUMNS')
				->where('TABLE_SCHEMA',$this->db->database)
				->where('TABLE_NAME',$table_name)
				->get()->result_array();


				if(isset($table_cond) AND $table_cond=='selected'){
					//selected, 只留下有選到的的欄位,移除未選到的
					foreach($res as $key => $val){
						if(!in_array($val['name'],$cond_col)){
							unset($res[$key]);
						}
					}					
				} elseif(isset($table_cond) AND $table_cond=='escape'){
					//escape, 移除指定要忽略的欄位
					foreach($res as $key => $val){
						if(in_array($val['name'],$cond_col)){
							unset($res[$key]);
						}
					}
				}

				//為多值屬性欄位增加資料行
				if(isset($multi_col)){
					$temp_arr=array(); 
					$multi_col_name= array_keys($multi_col);

					foreach($res as $key => $val){

						$multi_num= isset($multi_col[$table_name][$val['name']])? $multi_col[$table_name][$val['name']]: 1;
						
						if(in_array($val['name'],$multi_col_name) AND $multi_num>1){

							for($cnt=1; $cnt<= $multi_num; $cnt++){
								$temp_val= $val;
								$temp_val['comment'].= $cnt;
								array_push($temp_arr, $temp_val);
							}
						} else{
							array_push($temp_arr, $val);
						}
					}
					$res= $temp_arr;
				}
			$fields= $res;
			// muki_printr($fields);exit;

			foreach ($fields as $key=> $field)
			{
				$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."1", $table_name."||\n".$field['name']);
				$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."2", $field['type']);
				$this->excel->getActiveSheet()->setCellValue($column_letter[$key]."3", $field['comment']);
				$this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setWidth(30); 

        $this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getAlignment()->setWrapText(true); 
        $this->excel->getActiveSheet()->getStyle($column_letter[$key]."2")->getAlignment()->setWrapText(true); 
        $this->excel->getActiveSheet()->getStyle($column_letter[$key]."3")->getAlignment()->setWrapText(true); 

        // $this->excel->getActiveSheet()->getRowDimension(1)->setVisible(false);
        // $this->excel->getActiveSheet()->getRowDimension(2)->setVisible(false);

				// 自動增加的欄位則隱藏
				if($field['EXTRA']=='auto_increment'){
					$this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setVisible(false);
				} 
				// PK顯著標示
				if($field['primary_key']=='PRI'){
					$this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');	
				}
			}
		}

		//待補REF==================================================================
		// $this->excel->createSheet();
		// $this->excel->setActiveSheetIndex(1);
		// $this->excel->getActiveSheet()->setCellValue('A1', 'Something');
		// $this->excel->getActiveSheet()->setTitle('Ref_Sheet');
		//========================================================================

		$this->excel->setActiveSheetIndex(0);

		$this->excel->create_file('xls');
	}	

/**
 * 取得資料庫表單data
 * @
 * @param   string  $table_name      要取出資料的資料表名稱
 * @param   string  $table_cond      要取出資料的條件(escape: 排除不要的欄位,selected: 選擇需要的欄位)
 * @param   array   $cond_col        $table_cond條件選擇的欄位名稱
 * @param   string  $foreign_key     資料表外鍵欄位名稱(選填)	 
 * @return
*/
  public function get_table_all_data($table_name='', $table_cond='escape', $cond_col=array(), $foreign_key='')
  {
      if($table_cond=='escape')
      {
          $res= $this->db->select('*')->from($table_name)->order_by('id','ASC')->get()->result_array();
          if(count($res)>0){
		          //資料轉置
		          foreach($res as $row=> $val){
		              foreach($val as $col => $data){
		                  $trans[$col][$row]= $data;
		              }
		          }
		          //移除escape資料
		          $col_array= array_keys($trans);
		          foreach($col_array as $col_name){
		              if(in_array($col_name, $cond_col)){
		                  unset($trans[$col_name]);
		              }                
		          }
		          //資料還原轉置
		          foreach($trans as $row=> $val){
		              foreach($val as $col => $data){
		                  $return_data[$col][$row]= $data;
		              }
		          }  
          }else{
        			$return_data= array();
          }
      } else{
    		$selected_col= implode(",",$cond_col);
        if($foreign_key!=''){
            $selected_col.= ", {$foreign_key}";
        } 
        $res= $this->db->select($selected_col)->from($table_name)->get()->result_array();
        
        if(count($res)>0){
			        foreach($res as $val){
				        	foreach($cond_col as $key => $col_name){
				        			$return_col_name= $table_name."||".$col_name;
				        			if($foreign_key!=''){
							            if(!isset($return_data[$val[$foreign_key]][$return_col_name])){
							                $return_data[$val[$foreign_key]][$return_col_name]= $val[$col_name];
							            } else{
							                $return_data[$val[$foreign_key]][$return_col_name].=";".$val[$col_name];
							            }   	        				
				        			}	else{
							            if(!isset($return_data[$key][$return_col_name])){
							                $return_data[$key][$return_col_name]= $val[$col_name];
							            } else{
							                $return_data[$key][$return_col_name].=";".$val[$col_name];
							            }  
			          			} 
				        	} 
			        }        	
		      } else{
		      		$return_data= array();
		      }
      }
      return $return_data;
  }

/**
 * 由EXCEL匯入資料庫表單
 * @
 * @param   array   $multi_data      設定以分號(;)存入多值屬性的欄位(無順序)
 * @return
 */
	public function import_from_excel($multi_data=array(), $pair_data=array())
	{

		$this->load->library('excel');

		$escape = array(); $field_name = array();		

    // 讀取檔案
    $excel_raw_data = $this->excel->read_file($_FILES['import_file']['tmp_name'], 1,$field_name,$escape);

		$escape_col=array(); $escape_row=array(1,2);
		$input_col=0; $input_row=0;

		//填入資料
		foreach($excel_raw_data as $row => $row_data)
		{
			// 忽略不要上傳的資料列
			if(in_array($row, $escape_row)){
				continue;
			}
			$idx=0;
			foreach($row_data as $column_num => $val)
			{
				//切分資料表資料
				if($row==0){
					$arr= explode("||\n", $val);

					if(isset($arr[1])){
						$ref_table[$column_num]= $arr[0];

						$tmp_arr= explode("|", $arr[1]);
						if(isset($tmp_arr[1])){
							$column_name[$column_num]= $tmp_arr[0];
							$column_key[$column_num]= $tmp_arr[1];

						} else{
							$column_name[$column_num]= $arr[1];
						}


					} else{
						$escape_col[]=$column_num;
						continue;
					}
				}
				// 忽略格式錯誤/不要上傳的欄位
				if(in_array($column_num,$escape_col)){
					continue;
				}

				if($row==0){
					$input_data[$ref_table[$column_num]][$row][]= $column_name[$column_num];
				} else{			
					$input_data[$ref_table[$column_num]][$input_row][]= $val;
				}

			}
			$input_row++;
		}

		//資料轉置(欄列對調), 以陣列存入多值欄位
		foreach($input_data as $table => $table_data){
			foreach($table_data as $row => $row_data){
				foreach($row_data as $col => $col_data){
					$current_column= $input_data[$table][0][$col];
					// if($row==0){
					// 	continue;
					// } else{
					// 	$excel_data[$table][$current_column][$row][]= $col_data;
					// }

					$excel_data[$table][$current_column][$row][]= $col_data;

				}
			}
		}


		//欄位有多數值則編碼為JSON格式
		foreach($excel_data as $table => $table_data){
			foreach($table_data as $col => $col_data){
				foreach($col_data as $row => $row_data){
					if($row==0){
						$column_name= $row_data[0];

						continue;
					} else{
						// 預設有多個同欄位名稱時編碼為JSON
						if(count($row_data)>1){
							//區分不同的多屬性欄位
							if(isset($past_col) AND $past_col!=$col){
								$col_arr=array();
							}

							foreach($row_data as $key => $data){
								$col_arr[$column_name.($key+1)]= $data;
							}
							$excel_data[$table][$col][$row]= json_encode($col_arr,JSON_UNESCAPED_UNICODE);

							$past_col= $col;
						} elseif(isset($multi_data[$table]) AND in_array($col,$multi_data[$table])){
							//若定義為以分號存入多值屬性的欄位, 則將指定欄位編碼為JSON
							$col_arr= array();
							$arr= explode(";", $row_data[0]);

							foreach($arr as $key => $data){
								$col_arr[$column_name.($key+1)]= $data;
							}

							$excel_data[$table][$col][$row]= json_encode($col_arr,JSON_UNESCAPED_UNICODE);
						} 
						else{
							$excel_data[$table][$col][$row]= $row_data[0];
						}
					$return_data[$table][$row][$col]= $excel_data[$table][$col][$row];

					}

				}
			}
		}


		// muki_printr("===============");

		// muki_printr($return_data);
		// exit;

		return $return_data;
	}

	/**
	 * 整理SQL輸入資料
	 * @
	 * @param   string    $data            原始匯入資料
	 * @param   string    $escape          排除不上傳的欄位
	 * @param   string    $modify          修改上傳的欄位內容
	 * @return  array     $filed_data      
	 */

	public function arrange_input($data, $escape=array(), $modify=array())
	{
		$modify_col= array_keys($modify);

		foreach($data as $col => $col_data){
        if(in_array($col, $escape)){
				continue;
			}
			elseif(in_array($col, $modify_col)){
				$filed_data[$col]= $modify[$col];
			} else{
				$filed_data[$col]= $col_data;
			}
    }

    // 如果原本的資料表無modify欄位則插入欄位
    foreach($modify as $modify_col => $col_data){
	    if(!isset($filed_data[$modify_col])){
					$filed_data[$modify_col]= $col_data;    	
	    }    	
    }

    // 移除is_null的欄位
    foreach($filed_data as $key=> $val){
    	if(is_null($val)){
    		unset($filed_data[$key]);
    	}
    }

		return $filed_data;
	}

/**
 * 取得已存在SQL資料表的分類資料
 * @
 * @param   string    $table_name                 分類資料表
 * @return  array     $exist_category_data        已存在的各層分類資料
 */

	public function get_category_data($table_name, $lang_code='tw')
	{
    $max_level= $this->common->get_data_f1('max(level)', $table_name);

    $trans_table= $table_name."_trans";

    for($level=1; $level<= $max_level; $level++){
      if($level==1){
          $res[$level]= $this->db->select("{$table_name}.id, {$table_name}.parent_id, {$trans_table}.category_name, {$table_name}.status")
          ->from($table_name)
          ->join($trans_table, "{$table_name}.id= {$trans_table}.category_id", "LEFT")
          ->where('level', $level)
      		->where("{$trans_table}.language_code", $lang_code)				      		          
          ->order_by("{$trans_table}.id", 'ASC')
          ->get()->result_array();
      } else{
          $res[$level]= $this->db->select("{$table_name}.id, {$table_name}.parent_id, p_{$trans_table}.category_name as parent_name, {$trans_table}.category_name, {$table_name}.status")
          ->from($table_name)
          ->join($trans_table, "{$table_name}.id= {$trans_table}.category_id", "LEFT")          
          ->join("{$trans_table} as p_{$trans_table}", "{$table_name}.parent_id= p_{$trans_table}.category_id", "LEFT")
          ->where("{$table_name}.level", $level)
      		->where("{$trans_table}.language_code", $lang_code)				      		                    
          ->order_by("{$table_name}.id", 'ASC')
          ->get()->result_array();                
      }
	    foreach($res[$level] as $key => $val){
	        $exist_category_data[$level][$val['category_name']]= $val;
	    }
    }
    return $exist_category_data;
	}

/**
 * 取得已存在SQL資料表的分類MAP
 * @
 * @param   string    $table_name                 分類資料表
 * @return  array     $exist_category_map         已存在的各層分類資料(id/name)
*/

	public function get_category_map($table_name, $cond=array(), $lang_code='tw')
	{
		$trans_table= $table_name."_trans";
			$max_level= $this->common->get_data_f1('max(level)', $table_name);
			for($level=1; $level<= $max_level; $level++){
				if($level==1){
					$res[$level]= $this->db->select("{$table_name}.id, parent_id, {$trans_table}.category_name")
					->from($table_name)
				->join($trans_table, "{$table_name}.id= {$trans_table}.category_id", "LEFT")
					->where('level', $level)
					->where('status', 1)
					->where("{$trans_table}.language_code", $lang_code)				      		          
					->order_by("{$table_name}.id", 'ASC')
					->get()->result_array();			      		
				} else{
					$res[$level]= $this->db->select("{$table_name}.id, {$table_name}.parent_id, {$trans_table}.category_name")
					->from($table_name)
					->join("{$table_name} as p_{$table_name}", "{$table_name}.parent_id= p_{$table_name}.id", "LEFT")
				->join($trans_table, "{$table_name}.id= {$trans_table}.category_id", "LEFT")			        
					->where("{$table_name}.level", $level)
					->where("{$table_name}.status", 1)  
					->where("{$trans_table}.language_code", $lang_code)				      		          
					->order_by("{$table_name}.id", 'ASC')
					->get()->result_array();  			        					                     
				}
				foreach($res[$level] as $key => $val){
					$exist_category_data[$level][$val['id']]= $val;
				}
			}

			// 用來排除已存在map的id
			$exist_id= array();
			$category_map=array();			
			for($level= $max_level; $level>0; $level--){

				foreach($exist_category_data[$level] as $key => $val){
						//最大階層的節點
						$c_id_node= $val['id'];			    		
					if(!in_array($c_id_node,$exist_id)){

						$category_id= $c_id_node; 
						$parent_id="";
						for($level_now=$level; $level_now>0; $level_now--){

							if(!isset($exist_category_data[$level_now][$category_id]['category_name'])){
								continue;
							}
							
							$category_map[$c_id_node][$level_now]['category_id']= $category_id;
							$category_map[$c_id_node][$level_now]['category_name']= $exist_category_data[$level_now][$category_id]['category_name'];

							$parent_id= $exist_category_data[$level_now][$category_id]['parent_id'];
							$category_id= $parent_id;

							if(!in_array($parent_id,$exist_id)){
								array_push($exist_id,$parent_id);
							}
						} 
						//列入已建立的陣列
						array_push($exist_id,$c_id_node);

				$category_map[$c_id_node]['category_id_map']="";
				$category_map[$c_id_node]['category_name_map']="";
				for($level_now=1; $level_now<=$level; $level_now++){

					if(!isset($category_map[$c_id_node][$level_now]['category_id'])){
						continue;
					}

						if($level_now<$level){
							$category_map[$c_id_node]['category_id_map'].= $category_map[$c_id_node][$level_now]['category_id']."||";
							$category_map[$c_id_node]['category_name_map'].= $category_map[$c_id_node][$level_now]['category_name']."-";
						}else{
							$category_map[$c_id_node]['category_id_map'].= $category_map[$c_id_node][$level_now]['category_id'];
							$category_map[$c_id_node]['category_name_map'].= $category_map[$c_id_node][$level_now]['category_name'];
						}
				}
					}
				}
			} 
			return $category_map;
	}

/**
 * 取得分類MAP的完整階層id陣列
 * @
 * @param   string    $table_name                 分類資料表
 * @param   string    $table_name                 分類資料表
 * 
 * @return  array     $exist_category_map         已存在的各層分類資料(id/name)
*/	
	public function get_category_map_data($target_node_id, $lang_code='tw', $category_type="product")
	{
		$table_name= $category_type.'_category_map';

		// 取所有分類最大階層的結點
		$res = $this->db->select("cm.id, cm.{$category_type}_id, plt.{$category_type}_name, cm.category_id, cm.parent_id , cm.level, IF(cm.category_id={$target_node_id},'selected','') AS selected")
		->from("{$table_name} AS cm")
		->join("{$category_type}_list_trans as plt", "plt.{$category_type}_id = cm.{$category_type}_id")
		->where('cm.node_type', 'node')
		->where('language_code', $lang_code)
		->order_by("cm.id", "ASC")->get()->result_array();
		
		// 沒有分類結點資料則跳出
		if(empty($res)){
			return;
		}

		$map_data = [];
		foreach($res as $key => $item){
			if($item['selected']!='selected' && isset($map_data[$item["{$category_type}_id"]])){
				continue;
			} 
			$map_data[$item["{$category_type}_id"]] = $item;
		}

		// 輪詢所有結點資料, 處理目標結點分類的產品
		foreach($map_data as $key => $item){			
			if($item['selected']!='selected'){
				$map_data[$key]['concat_map_id']="";
				$map_data[$key]['concat_category_id']="";
				continue;
			}
			// 由結點往父層查詢各階層分類的產品map id
			$concat_map_id = $item['id'];
			// 由結點往父層查詢各階層分類的category id
			$concat_category_id = $item['category_id'];

			for($level = $item['level']; $level>1; $level--){

				//在 where 子句中使用 null，將會在生成的 SQL 語句中去掉參數化處理，從而使運算式 cm.level - 1 可以正確地被 MySQL 處理。此外，我們使用了 ABS() 函數來計算距離的絕對值。
				$res2 = $this->db->select("parent_cm.id as parent_map_id, cm.parent_id, ABS(parent_cm.id - cm.id) AS distance")->from("{$table_name} AS cm")
				->join("{$table_name} AS parent_cm", "cm.parent_id = parent_cm.category_id", "LEFT")
				->where("cm.level", $level)
				->where("parent_cm.level = cm.level - 1", null, false)
				->where("cm.{$category_type}_id",$item["{$category_type}_id"])
				->order_by("distance", "ASC")
				->LIMIT(1)
				->get()->result_array();

				if(!isset($res2[0]['parent_map_id'])){
					break;
				}
				$current_parent_id = $res2[0]['parent_map_id'];
				$concat_map_id = $current_parent_id.'||'.$concat_map_id;

				$current_parent_category = $res2[0]['parent_id'];
				$concat_category_id = $current_parent_category.'||'.$concat_category_id;

			}

			$map_data[$key]['concat_map_id'] = $concat_map_id;
			$map_data[$key]['concat_category_id'] = $concat_category_id;
		}
		$has_map_product_ids = array_keys($map_data);

		// 補上無分類的產品
		$temp = $this->db->select("pl.id as {$category_type}_id, plt.{$category_type}_name")->from("{$category_type}_list as pl")
		->join("{$category_type}_list_trans AS plt", "pl.id = plt.{$category_type}_id", "LEFT")
		->where("plt.language_code", $lang_code)
		->order_by("sort_id", "ASC")
		->get()->result_array();

		//整理所有產品
		foreach($temp as $val){
			$all_products[$val["{$category_type}_id"]]= $val;
		}

		foreach($all_products as $p_id => $val){
			if(in_array($p_id, $has_map_product_ids)){
				continue;
			}
			$map_data[$p_id] = [
				'id' => 0,
				"{$category_type}_id" => $p_id,
				"{$category_type}_name" => $val["{$category_type}_name"],
				'category_id' => 0,
				'parent_id' => 0,
				'level' => 1,
				'selected' => '',
				'concat_map_id' => '',
				'concat_category_id' => ''
			];
		}

		return $map_data;
	}

/**
 * 更新排序
 * @
 * @param   string    $table_name                 分類資料表
 * @param   string    $sort                       待新增/更新排序
 * 
 * @return  array     $return_data                回傳結果
*/	
	public function arrange_db_sort($table='', $sort=1)
	{
		// 沒有指定表格則跳出
		if($table==''){
			return;
		}

		// 取得既有排序
		$res = $this->db->select('sort_id')->from($table)->get()->result_array();
		$exist_sort=[];
		foreach($res as $val){
			$exist_sort[]= $val['sort_id'];
		}

		// 有重複排序則將大於等於的排序+1
		if(in_array($sort,$exist_sort)){
			$is_update = $this->db->set('sort_id', 'sort_id+1', FALSE)->where('sort_id >=', $sort)->update($table);			
		}

		if(empty($is_update)){
			$return_data = [
				'message' => '沒有重複排序, 不須更新'
			];
		} else{
			$return_data = [
				'message' => '已將重複排序+1'
			];
		}
		return $return_data;
	}



/**
 * 整理已存在SQL資料表的分類MAP
 * @
 * @param   string    $type                 分類資料表類別
 * @param   array     $cond                       篩選條件 
 * @return  array     $exist_category_map         已存在的各層分類資料(id/name)
 */

	public function arrange_category_map($type="product", $cond=array(), $lang_code='tw')
	{
		$table_name= $type."_category";
		$map_table= $type."_category_map";
		$trans_table= $type."_category_trans";
		$list_foreign_id= $type."_id";

		if(isset($cond[$list_foreign_id])){
				$max_level= $this->common->get_data_f1('max(level)', $map_table, "{$list_foreign_id}= ? ", $cond[$list_foreign_id]);
			// 取得分類MAP
			for($level=1; $level<= $max_level; $level++){

					$res[$level]= $this->db->select("cm.category_id, {$trans_table}.category_name, c.parent_id")
						->from("{$map_table} as cm")
						->join("{$table_name} as c","cm.category_id = c.id")
						->join($trans_table, "c.id= {$trans_table}.category_id", "LEFT")
						->where("cm.{$list_foreign_id}", $cond[$list_foreign_id])
						->where("cm.level", $level)
						->where("{$trans_table}.language_code", $lang_code)
						->order_by("cm.level", "ASC")->get()->result_array();
						foreach($res[$level] as $key => $val){
							$exist_category_data[$level][$val['category_id']]= $val;
						}		
			}
		} else{
				$max_level= $this->common->get_data_f1('max(level)', $map_table);
		// 取得分類MAP
			for($level=1; $level<= $max_level; $level++){
					$res[$level]= $this->db->select("cm.category_id, {$trans_table}.category_name, c.parent_id")
						->from("{$map_table} as cm")
						->join("{$table_name} as c","cm.category_id = c.id")
						->join($trans_table, "c.id= {$trans_table}.category_id", "LEFT")				      		
						->where("cm.level", $level)
						->where("{$trans_table}.language_code", $lang_code)				      		
						->order_by("cm.level", "ASC")->get()->result_array();  

						foreach($res[$level] as $key => $val){
							$exist_category_data[$level][$val['category_id']]= $val;
						}
			}
		}		


		// 用來排除已存在map的id
		$exist_id= array();
		$category_map=array();			
		for($level= $max_level; $level>0; $level--){

			foreach($exist_category_data[$level] as $key => $val){
					//最大階層的節點
					$c_id_node= $val['category_id'];			    		
				if(!in_array($c_id_node,$exist_id)){

					$category_id= $c_id_node; 
					$parent_id="";
					for($level_now=$level; $level_now>0; $level_now--){

						// 排除已不存在的舊分類資料
						if (!isset($exist_category_data[$level_now][$category_id])) { continue; }

						$category_map[$c_id_node][$level_now]['category_id']= $category_id;
						$category_map[$c_id_node][$level_now]['category_name']= $exist_category_data[$level_now][$category_id]['category_name'];

						$parent_id= $exist_category_data[$level_now][$category_id]['parent_id'];
						$category_id= $parent_id;

						if(!in_array($parent_id,$exist_id)){
							array_push($exist_id,$parent_id);
						}						
					}
					//列入已建立的陣列
					array_push($exist_id,$c_id_node);

					$category_map[$c_id_node]['category_id_map']="";
					$category_map[$c_id_node]['category_name_map']="";
					for($level_now=1; $level_now<=$level; $level_now++){

						// 排除已不存在的舊分類資料
						if (!isset($category_map[$c_id_node][$level_now])) { continue; }

						if($level_now<$level){
								$category_map[$c_id_node]['category_id_map'].= $category_map[$c_id_node][$level_now]['category_id']."||";
								$category_map[$c_id_node]['category_name_map'].= $category_map[$c_id_node][$level_now]['category_name']."-";
						}else{
								$category_map[$c_id_node]['category_id_map'].= $category_map[$c_id_node][$level_now]['category_id'];
								$category_map[$c_id_node]['category_name_map'].= $category_map[$c_id_node][$level_now]['category_name'];
						}
					}
				}
			}
		} 
		return $category_map;			
	}




/**
 * 設定分類
 * @
 * @param   string    $table_name                 分類資料表
 * @param   array     $category_name              分類名稱
 * @param   string    $exist_category_data        已存在的分類名稱
 * @param   string    $row                        目前輸入的資料列 
 * @return  array     $category_id, exist_category_data   回傳處理完既有/新增的分類id與分類資料
 */
	public function set_category($table_name,$category_name=array(),$exist_category_data=array(),$row=0)
	{

		//$row_data['category_name']

    $temp_arr= json_decode($category_name, TRUE);
		$trans_table= $table_name."_trans";




    $category_arr= array(); $category_id= array();
    $error_message="";

    //取出各階層已存在的分類名稱
    foreach($exist_category_data as $level => $category_name){
      $exist_category_name[$level]= array_keys($category_name);
    }

    //將key值改為分類階層
    foreach($temp_arr as $key => $val){
        if(!empty($temp_arr[$key])){
            $category_arr[$key]= $val;
        } 
    }





		//取得分類最大階層, 並輪詢階層
    $max_level= count($category_arr);
    for($level=1; $level<= $max_level; $level++){

      if(!isset($category_arr[$level])){
          $category_arr[$level]="";
      }

      if($level==1){

          $parent_id=0;
          $sort_id= 1 + ($this->common->get_data_f1('count(*)',"{$table_name}","level= ?", $level));

          if(isset($exist_category_name[$level]) AND in_array($category_arr[$level], $exist_category_name[$level])){

            $category_id[$level]= $exist_category_data[$level][$category_arr[$level]]['id'];

            $upper_data= array(
                'parent_id' => $exist_category_data[$level][$category_arr[$level]]['id'],
                'parent_name' => $category_arr[$level]
            );


          }elseif($category_arr[$level]!="" ){

            $input_data_all = array(
                'parent_id' => $parent_id,
                'level' => $level,
                'category_name' => $category_arr[$level],
                'path_name' => $this->common->get_data_f1('max(id)',$table_name) + 1,
                'sort_id' => $sort_id,
                'status' => 1,
                'modifier' => $_SESSION['admin_info']['account'],
                'create_time' => date('Y-m-d H:i:s'),
                'modify_time' => date('Y-m-d H:i:s') 
            );



						$input_data_main= $this->unset_unused_postcolumn($table_name, $input_data_all);

						// 新增主資料
						$data = array(
							'filed_data' => $input_data_main,
							'cond' => array()
						);

						$result= $this->common->command('insert',$table_name,$data);
            $category_id[$level] = $result['value']; //取出匯入的分類id  


						// 新增翻譯資料
						$input_data_trans= $this->unset_unused_postcolumn($trans_table, $input_data_all);
						$input_data_trans['category_id']= $result['value']; //取出匯入的分類id  


		        $lang_code= $this->db->select("code")->from("web_language")->where("status",1)->get()->result_array();
		        if(isset($lang_code[0]['code']) AND !empty($lang_code[0]['code'])){
			        foreach($lang_code as $val){
			        	$input_data_trans['language_code'] = $val['code'];
								$data = array(
								    'filed_data' => $input_data_trans,
								    'cond' => array()
								);

								$this->common->command('insert',$trans_table,$data);		

			        }
		        }














            $upper_data= array(
                'parent_id' => $category_id[$level],
                'parent_name' => $category_arr[$level]
            );

            $exist_category_data[$level][$category_arr[$level]]= array(
                'id' => $category_id[$level],
                'parent_id' => $parent_id,
                'category_name' => $category_arr[$level],
                'status' => 1,
            );

            if(isset($exist_category_name[$level])){
                array_push($exist_category_name[$level],$category_arr[$level]);

            }else{
                $exist_category_name[$level]= array($category_arr[$level]);
            }

          }else{
              // 未分類
             $error_message.= "資料列[{$row}]: 分類{$level}_未完成分類; <br>";    
          }

      } else{
              $parent_name = isset($upper_data['parent_name'])?$upper_data['parent_name']:""; 

          $parent_id = isset($upper_data['parent_id'])?$upper_data['parent_id']:"";

          //比對已存在分類名稱的parent是否有建過
          $sql = "SELECT {$table_name}.id from {$table_name} LEFT JOIN {$trans_table} ON {$table_name}.id= {$trans_table}.category_id WHERE parent_id= ? AND {$trans_table}.category_name= ?";
          $res = $this->common->get_data($sql , array($parent_id, $category_arr[$level]),"SINGLE");
          $check_parent = $res['result_data'];

          $sort_id= 1 + ($this->common->get_data_f1('count(*)',"{$table_name}"," parent_id= ? AND level= ?", array($parent_id,$level)));


          //該分類已存在於product_category, 不處理
          if(isset($exist_category_name[$level]) AND in_array($category_arr[$level], $exist_category_name[$level]) AND isset($check_parent['id'])){

              $category_id[$level]= $exist_category_data[$level][$category_arr[$level]]['id'];
              $upper_data= array(
                  'parent_id' => $exist_category_data[$level][$category_arr[$level]]['id'],
                  'parent_name' => $category_arr[$level]
              );


          //該分類有值但不存在於product_category,新增
          }elseif($category_arr[$level]!="" ){

              $input_data_all = array(
                  'parent_id' => $parent_id,
                  'level' => $level,
                  'category_name' => $category_arr[$level],
	                'path_name' => $this->common->get_data_f1('max(id)',$table_name) + 1,
                  'sort_id' => $sort_id,
                  'status' => 1,
                  'modifier' => $_SESSION['admin_info']['account'],
                  'create_time' => date('Y-m-d H:i:s'),
                  'modify_time' => date('Y-m-d H:i:s') 
              );

							$input_data_main= $this->unset_unused_postcolumn($table_name, $input_data_all);

							// 新增主資料
							$data = array(
								'filed_data' => $input_data_main,
								'cond' => array()
							);

							$result= $this->common->command('insert',$table_name,$data);
	            $category_id[$level] = $result['value']; //取出匯入的分類id  


							// 新增翻譯資料
							$input_data_trans= $this->unset_unused_postcolumn($trans_table, $input_data_all);
							$input_data_trans['category_id']= $result['value']; //取出匯入的分類id  


			        $lang_code= $this->db->select("code")->from("web_language")->where("status",1)->get()->result_array();
			        if(isset($lang_code[0]['code']) AND !empty($lang_code[0]['code'])){
				        foreach($lang_code as $val){
				        	$input_data_trans['language_code'] = $val['code'];
									$data = array(
									    'filed_data' => $input_data_trans,
									    'cond' => array()
									);

									$this->common->command('insert',$trans_table,$data);		

				        }
			        }












              $upper_data= array(
                  'parent_id' => $category_id[$level],
                  'parent_name' => $category_arr[$level]
              );

              $exist_category_data[$level][$category_arr[$level]]= array(
                  'id' => $category_id[$level],
                  'parent_id' => $parent_id,
                  'parent_name' => $parent_name,
                  'category_name' => $category_arr[$level],
                  'status' => 1,
              );

              if(isset($exist_category_name[$level])){
                  array_push($exist_category_name[$level],$category_arr[$level]);

              }else{
                  $exist_category_name[$level]= array($category_arr[$level]);
              }

          }else{
              // 未分類
              $error_message.= "資料列[{$row}]: 分類{$level}_未完成分類; <br>";    
          }
      }

    }
    $processed_data= array(
    	'category_id' => $category_id,
    	'exist_category_data' => $exist_category_data,
    	'error_message' => $error_message
    );

    return $processed_data;
	}
/**
 * 取得已存在SQL資料表的項目
 * @
 * @param   string    $table_name                 資料表
 * @return  array     $selected_column            搜尋已存在的欄位
 */
	public function get_exist_item($table_name,$item)
	{
		$exist_item= array();
    $res= $this->db->select("{$item}")
                    ->from("{$table_name}")
                    ->order_by("{$item}", 'ASC')
                    ->get()->result_array();

    foreach($res as $val){
        $exist_item[]= $val["{$item}"];
    }
    return $exist_item;
	}

/**
 * 移除未使用的POST欄位(在資料表無該欄位名稱)
 * @
 * @param   string    $table_name                 資料表
 * @param   array     $input_data                 要input到資料表的資料來源
 * @return  array     $input_data                 要input到資料表的資料
 */
	public function unset_unused_postcolumn($table_name,$input_data)
	{
      $res =$this->db->select('COLUMN_NAME as col_name')
      ->from('INFORMATION_SCHEMA.COLUMNS')
      ->where('TABLE_SCHEMA',$this->db->database)
      ->where('TABLE_NAME',$table_name)
      ->get()->result_array();
      foreach($res as $val){
          $table_col[]= $val['col_name'];
      }

      //移除未用到的欄位
      $input_col =array_keys($input_data);
      foreach($input_col as $col){
          if(!in_array($col,$table_col)){
              unset($input_data[$col]);
          }
      }
      return $input_data;
	}

/**
 * 將指定POST欄位轉換為JSON格式
 * @
 * @param   string    $post_data                  POST資料
 * @param   array     $formatting_data            JSON格式條件
 * @return  array     $return_data                回傳
 */
	public function JSON_column_formatting($post_data, $formatting_data=array())
	{
		if(!empty($formatting_data)){
			foreach($formatting_data as $column_name => $num){
				$transfer_data = array();
				//取得欄位群組值
				for($i=1; $i<= $num; $i++){
					$current_column = $column_name.$i;
					if(isset($post_data[$current_column])){
						$transfer_data[$column_name][$current_column] = $post_data[$current_column];
						unset($post_data[$current_column]);
					}
				}
				//將欄位群組轉換為JSON格式
				if(isset($transfer_data[$column_name])){
					$post_data[$column_name] = json_encode($transfer_data[$column_name],JSON_UNESCAPED_UNICODE);
				}
			}			
		}
    return $post_data;
	}


/**
 * 產生隨機字串
 * @
 * @param   int       $length                     隨機字串的長度
 * @param   bool      $encryption                 是否要加密(false:不加密, true:加密)
 * @return  string    $outputstr                  回傳隨機字串
 */
	public function generate_rand_string($length=6,$encryption=FALSE)
	{
    //
		$chars_array = array( 
		"0", "1", "2", "3", "4", "5", "6", "7", "8", "9",
		"a", "b", "c", "d", "e", "f", "g", "h", "i", "j", "k", 
		"l", "m", "n", "o", "p", "q", "r", "s", "t", "u", "v", 
		"w", "x", "y", "z", "A", "B", "C", "D", "E", "F", "G", 
		"H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", 
		"S", "T", "U", "V", "W", "X", "Y", "Z", 
		); 
		$charsLen = count($chars_array) - 1; 
		$outputstr = ""; 
		for ($i=0; $i<$length; $i++) 
		{ 
			$outputstr .= $chars_array[mt_rand(0, $charsLen)]; 
		}
		if($encryption==TRUE){
			$outputstr= md5($outputstr);
		}

		return $outputstr; 
	}



}