<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Sort extends CI_Model {
	function __construct()
	{
		// 呼叫模型(Model)的建構函數
		parent::__construct();
	}

	// 資料排序 - 新增 (無條件式的)
	public function sort_add($table_name,$sort_radio,$sort_value) {
		if($sort_radio == 1){
			$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1;');
			return 1;
		}else if($sort_radio == 2){
			$res = $this->db->order_by('sort_id DESC')->limit(1,0)->get($table_name);
			if($res->num_rows() > 0){
				foreach($res->result() as $item){
				    return $item->sort_id+1;
				}

			}else{
				return 1;
			}
		}else if($sort_radio == 3){
			$res = $this->db->order_by('sort_id DESC')->limit(1,0)->get($table_name);
			if($res->num_rows() > 0){
				foreach($res->result() as $item){
					$sort_max = $item->sort_id+1;
				}

				$sort_id = intval($sort_value);

				if($sort_id > $sort_max){
					$sort_id = $sort_max;
				}else{
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id >= '.$sort_id);
				}
				return $sort_id;
			}else{
				return 1;
			}
		}
	}

	// 資料排序 - 新增 (有條件式的)
	public function sort_add_cond($table_name,$cond,$value,$sort_radio,$sort_value) {
		if($sort_radio == 1){
			$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE '.$cond.' = '.$value);
			return 1;
		}else if($sort_radio == 2){
			$res = $this->db->where($cond,$value)
							->order_by('sort_id DESC')
							->limit(1,0)
							->get($table_name);
			if($res->num_rows() > 0){
				foreach($res->result() as $item){
				    return $item->sort_id+1;
				}

			}else{
				return 1;
			}
		}else if($sort_radio == 3){
			$res = $this->db->where($cond,$value)
						->order_by('sort_id DESC')
						->limit(1,0)
						->get($table_name);
			if($res->num_rows() > 0){
				foreach($res->result() as $item){
				    $sort_max = $item->sort_id+1;
				}

				$sort_id = intval($sort_value);
				if($sort_id > $sort_max){
					$sort_id = $sort_max;
				}else{
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id >= '.$sort_id.' AND '.$cond.' = '.$value);
				}
				return $sort_id;
			}else{
				return 1;
			}
		}
	}

	// 資料排序 - 新增 (有條件式的，以陣列傳)
	public function sort_add_command($table_name,$cond,$sort_radio,$sort_value) {
		if($sort_radio == 1){
			$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE '.$cond);
			return 1;
		}else if($sort_radio == 2){
			$sql = "select * from ".$table_name." where ".$cond." order by sort_id DESC limit 1";
			$res = $this->db->query($sql);
			if($res->num_rows() > 0){
				foreach($res->result() as $item){
				    return $item->sort_id+1;
				}

			}else{
				return 1;
			}
		}else if($sort_radio == 3){
			$sql = "select * from ".$table_name." where ".$cond." order by sort_id DESC limit 1";
			$res = $this->db->query($sql);
			if($res->num_rows() > 0){
				foreach($res->result() as $item){
				    $sort_max = $item->sort_id+1;
				}

				$sort_id = intval($sort_value);
				if($sort_id > $sort_max){
					$sort_id = $sort_max;
				}else{
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id >= '.$sort_id.' AND '.$cond);
				}
				return $sort_id;
			}else{
				return 1;
			}
		}
	}

	// 資料排序 - 修改 (沒條件式的)
	public function sort_edit($table_name,$sort_radio,$old_sort,$new_sort) {
		if($sort_radio == 1){
			if($old_sort != 1){
				$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id < '.$old_sort);
			}
			$new_sort = 1;
		}else if($sort_radio == 2){
			$res = $this->db->order_by('sort_id DESC')->limit(1,0)->get($table_name);
			foreach($res->result() as $item){
				$new_sort = $item->sort_id;
			}
			if($old_sort != $new_sort){
				$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort);
			}
		}else if($sort_radio == 3){
			$res = $this->db->order_by('sort_id DESC')->limit(1,0)->get($table_name);
			foreach($res->result() as $item){
				$sort_max = $item->sort_id;
			}

			if($new_sort > $sort_max){
				$new_sort = $sort_max;
				if($old_sort != $new_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort);
				}
			}else{
				if($new_sort > $old_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND sort_id <= '.$new_sort);
				}else if($new_sort < $old_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id < '.$old_sort.' AND sort_id >= '.$new_sort);
				}
			}
		}
		return $new_sort;
	}

	// 資料排序 - 修改 (有條件式的)
	public function sort_edit_cond($table_name,$cond,$value,$sort_radio,$old_sort,$new_sort) {
		if($sort_radio == 1){
			if($old_sort != 1){
				$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id < '.$old_sort.' AND '.$cond.' = '.$value);
			}
			$new_sort = 1;
		}else if($sort_radio == 2){
			$res = $this->db->where($cond,$value)
							->order_by('sort_id DESC')
							->limit(1,0)
							->get($table_name);
			foreach($res->result() as $item){
				$new_sort = $item->sort_id;
			}

			if($old_sort != $new_sort){
				$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND '.$cond.' = '.$value);
			}
		}else if($sort_radio == 3){
			$res = $this->db->where($cond,$value)
							->order_by('sort_id DESC')
							->limit(1,0)
							->get($table_name);
			foreach($res->result() as $item){
			    $sort_max = $item->sort_id;
			}

			if($new_sort > $sort_max){
				$new_sort = $sort_max;
				if($old_sort != $new_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND '.$cond.' = '.$value);
				}
			}else{
				if($new_sort > $old_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND sort_id <= '.$new_sort.' AND '.$cond.' = '.$value);
				}else if($new_sort < $old_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id < '.$old_sort.' AND sort_id >= '.$new_sort.' AND '.$cond.' = '.$value);
				}
			}
		}
		return $new_sort;
	}

	// 資料排序 - 修改 (有條件式的)
	public function sort_edit_command($table_name,$cond,$sort_radio,$old_sort,$new_sort) {
		if($sort_radio == 1){
			if($old_sort != 1){
				$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id < '.$old_sort.' AND '.$cond);
			}
			$new_sort = 1;
		}else if($sort_radio == 2){
			$res = $this->db->where($cond)
							->order_by('sort_id DESC')
							->limit(1,0)
							->get($table_name);
			foreach($res->result() as $item){
				$new_sort = $item->sort_id;
			}

			if($old_sort != $new_sort){
				$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND '.$cond);
			}
		}else if($sort_radio == 3){
			$res = $this->db->where($cond)
							->order_by('sort_id DESC')
							->limit(1,0)
							->get($table_name);
			foreach($res->result() as $item){
			    $sort_max = $item->sort_id;
			}

			if($new_sort > $sort_max){
				$new_sort = $sort_max;
				if($old_sort != $new_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND '.$cond);
				}
			}else{
				if($new_sort > $old_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id-1 WHERE sort_id > '.$old_sort.' AND sort_id <= '.$new_sort.' AND '.$cond);
				}else if($new_sort < $old_sort){
					$this->db->query('UPDATE '.$table_name.' SET sort_id = sort_id+1 WHERE sort_id < '.$old_sort.' AND sort_id >= '.$new_sort.' AND '.$cond);
				}
			}
		}
		return $new_sort;
	}

	// 資料排序 (無條件式的)
	public function resort($table_name) {
		$data = array();
		$sort_num = 1;
		$res = $this->db->order_by('sort_id ASC')
					  ->get($table_name);
		$num_rows = $res->num_rows();
		if($num_rows > 0) {
			foreach($res->result() as $item){
				$data[] = array(
					'id' => $item->id,
					'sort_id' => $sort_num
				);
				$sort_num++;
			}

			$this->db->update_batch($table_name, $data, 'id');
		}
	}

	// 資料排序 (有條件式的)
	public function resort_cond($table_name,$cond,$value) {
		$data = array();
		$sort_num = 1;
		$res = $this->db->where($cond,$value)
					  ->order_by('sort_id ASC')
					  ->get($table_name);
		foreach($res->result() as $item){
			$data[] = array(
				'id' => $item->id,
				'sort_id' => $sort_num
			);
			$sort_num++;
		}

		if(count($data) > 0){
			$this->db->update_batch($table_name, $data, 'id');
		}
	}

	// 資料排序 (有條件式的)
	public function resort_command($table_name,$cond) {
		$data = array();
		$sort_num = 1;
		$sql = "select * from ".$table_name." where ".$cond." order by sort_id ASC";
		$res = $this->db->query($sql);
		foreach($res->result() as $item){
			$data[] = array(
				'id' => $item->id,
				'sort_id' => $sort_num
			);
			$sort_num++;
		}

		if(count($data) > 0){
			$this->db->update_batch($table_name, $data, 'id');
		}
	}
}
?>