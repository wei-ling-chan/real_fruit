<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Cms_admin extends CI_Model {

	public function __construct()
	{
		parent::__construct();
	}

	/*
	*获得数组级管理员
	*/
	public function get_admin_list(){
		$sql = "SELECT * FROM admin_user WHERE status = '1' ORDER BY id";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data);
        return array2level($res['result_data']);
	}
	/*
	*录入路径
	*/
	public function path($id){
		$res =$this->db->select('pid,path')
            ->from('admin_user')
            ->where('id',$id)
            ->get()->result_array();
		if ($res[0]["pid"]>0){
			$parent = $this->db->select('pid,path')
            ->from('admin_user')
            ->where('id',$res[0]["pid"])
            ->get()->result_array();
            $path=$parent[0]["path"] . $id . ',';
		}else{
			$path="0,".$id.",";
		}
		$data = array(
            'filed_data' => array('path'=>$path),
            'cond' => array('id' => $id)
        );
        $this->common->command('update','admin_user',$data);
	}
	/*
	*獲取本身及下級管理員列表
	*/
	public function get_sub_list($id){
		$res =$this->db->select('*')
            ->from('admin_user')
            ->like('path',",".$id.",")
            ->get()->result_array();
		return $res;
	}
	/*
	*獲取下級id
	*/
	public function get_sub_id($id){
		$res =$this->db->select('id')
            ->from('admin_user')
            ->like('path',",".$id.",")
            ->get()->result_array();
		if ($res){
			$temp=array();
			foreach($res as $item){
				$temp[]=$item["id"];
			}
		}else{
			$temp=array();
		}
		return $temp;
	}
	public function get_name($id){
		$res =$this->db->select('name')
            ->from('admin_user')
            ->where('id',$id)
            ->get()->result_array();
		return $res[0]["name"];
	}
}