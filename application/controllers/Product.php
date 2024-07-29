<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Product extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        //取得model
        $this->load->model('website_model');
        $this->load->model('website_product_model');
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA' AND language_code = ?";

        $seo = $this->common->get_data($sql, array($this->data['_language']), 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);


        //新版 產品側邊選單導覽列
        $product_left_menu_data = $this->generate_product_left_menu(0, $this->data['_language']);
        $product_menu_data['product_left_menu'] = $product_left_menu_data;

        $this->data['product_menu_data'] = $product_left_menu_data;
        // muki_printr($this->data['product_menu_data']);exit;
	}

//搜尋產品
    public function search($search_text='', $page=1){

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $banner = $this->website_model->get_banner_list('product');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
         //定義所選分類id
        $this->data['category_id'] = '';
         /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                                //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得列表資料
        $search_data = array(
            'level'=>1,
        );

        //取所有分類側標(全部展開)
        $category_all= $this->website_product_model->get_product_category_map_all($this->data['_language']);
        $this->data['category_all'] = $category_all;

        //取側標分類
        $res= $this->website_product_model->get_product_category_map(0,$this->data['_language']);
        $this->data['category_list']=$res['category_list'];

        // //定義搜尋條件-------------------------------------------------
        //     $sql = "SELECT DISTINCT pl.id, pl_trans.*, pl.path_name, pp.pic 
            
        //         FROM product_category_map AS pm
        //         LEFT JOIN product_list AS pl ON pl.id = pm.product_id
        //         LEFT JOIN product_list_trans AS pl_trans ON pl.id = pl_trans.product_id AND pl_trans.language_code= ?                 
        //         LEFT JOIN product_picture AS pp ON pp.product_id = pm.product_id AND pp.language_code= ? 
        //         WHERE   pl.status = 1 
        //     AND pp.status = 1 AND pp.list_show = 1 ";  

        //     $filter_data[]=$this->data['_language'];
        //     $filter_data[]=$this->data['_language'];



        //     // 對已編碼的 URL 字符串進行解碼
        //     $search_text= rawurldecode($search_text);
        //     if($search_text!=''){
        //         // $sql.="AND product_list.product_name LIKE '%{$search_text}%' OR product_list.type LIKE '%{$search_text}%'";

        //         // 使用escape_like_str()防止 SQL Injection
        //         $sql.=" AND (pl_trans.product_name LIKE '%" . $this->db->escape_like_str($search_text)."%' ESCAPE '!'"; 
        //         $sql.="OR pl.product_model LIKE '%" . $this->db->escape_like_str($search_text)."%' ESCAPE '!')";

        //     }
        //     if(isset($post_data['keyword']) AND $post_data['keyword']!=''){

        //         // 使用escape_like_str()防止 SQL Injection
        //         $sql.=" AND (pl_trans.product_name LIKE '%" . $this->db->escape_like_str($post_data['keyword'])."%' ESCAPE '!'"; 
        //         $sql.="OR pl.product_model LIKE '%" . $this->db->escape_like_str($post_data['keyword'])."%' ESCAPE '!')";
        //     }

        //     if(isset($post_data['category_id']) AND $post_data['category_id']!=0){
        //         $sql.=" AND (pm.category_id = {$post_data['category_id']} )";                 
        //     }

        //     $sql.="ORDER BY pm.sort_id";
            $search_data = [];
            $search_data = array(
                'search_text' => $search_text
            );   

            $product_list = $this->website_product_model->get_product_list($search_data, $page_variable,$this->data['_language']);

            // $product_list = $this->common->select_pages($sql, $filter_data, $page_variable, 'Website');
            $this->data['product_list'] = $product_list['table_list'];
            $this->data['list_num'] = $product_list['total_rows'];
            $this->data['list_page'] = $product_list['total_page'];

            $search_data = array(
                'level' => 1,
            );    
            $result = $this->website_product_model->get_product_category_level($search_data,'MULTIPLE',array(),$this->data['_language']);
            $result = $result['result_data'];
            $product_category[1] = $result;


            $category_have_product= $this->common->get_data_distinct('category_id','product_category_map');
            // 移除沒有產品的分類
            if($product_category!='' AND $category_have_product!=''){
                foreach($product_category[1] as $key => $value){
                    if(!in_array($value['id'], $category_have_product)){
                        unset($product_category[1][$key]);
                    }
                }
            }
            $this->data['product_category'] = $product_category;
            // muki_printr($product_list);exit;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'product/search', 'name'=> $this->data['website_page']['product_list']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

     $this->load->view('/website/product_list.html',$this->data);
    }

//產品列表-----------------------------------------------------------------------------------------------------------

    public function list($path_name='', $page=1){
        $banner = $this->website_model->get_banner_list('product');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        
        $res= $this->common->get_data_f1('id', 'product_category',"path_name= ? ", $path_name);

        if(empty($res) AND !empty($path_name)){
            $_SESSION['WEBSITE_TYPE'] = 'danger';
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['list']['no_data'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_TYPE');
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect('/product/list');
        } else{
            $category_id= $res!= ''? $res: 0;
        }

        // 取得分類介紹
        $res= $this->db->select('pct.*, pc.*')->from('product_category as pc')->
                join('product_category_trans as pct', 'pc.id=pct.category_id','LEFT')->
                where('pc.id',$category_id)->where('pct.language_code',$this->data['_language'])->get()->result_array();
        $this->data['category_info'] = isset($res[0])?$res[0]:'';
         //定義所選分類id
        $this->data['category_id'] = $category_id;

         /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$path_name/";

        $res= $this->common->get_data_f1('level', 'product_category',"id={$category_id}");
        $level= !empty($res)? $res: 0;
        $this->data['product_category_level']= $level;

        $max_level= $this->common->get_data_f1('max(level)', 'product_category');
    


        //取側標分類(只展開所選分類)
        $res= $this->website_product_model->get_product_category_map($category_id,$this->data['_language']);

        //取所有分類側標(全部展開)
        // $category_all= $this->website_product_model->get_product_category_map_all($this->data['_language']);
        // $this->data['category_all'] = $category_all;

        // 紀錄列表資料
        // $this->data['list_num'] = $res['total_rows'];
         // $this->data['product_category_list'] = $res['table_list'];
        $this->data['category_list']=$res['category_list'];

        $search_data = array(
            'parent_id'=>$category_id,
        );     

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => $path_name==''? 999: 15,                                //每頁顯示筆數
            'uri_segment' => 4,          //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );


        // 判斷下一層還有沒有分類
        $res = $this->common->get_data_f1('count(id)', 'product_category',"parent_id={$category_id}");
        $has_sub= $res>0? true: false;

        $folder_mode =1; //資料夾顯示模式切換, 保留功能

        if($has_sub && $folder_mode){
            $res = $this->website_product_model->get_product_category_child($search_data, $page_variable,$this->data['_language']);
        } else{
            $res = $this->website_product_model->get_product_list($search_data, $page_variable,$this->data['_language']);
        }

        // muki_printr($res);exit;



        $this->data['pic_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        // 紀錄列表資料
        $this->data['product_list'] = $res['table_list'];        
        $this->data['list_num'] = $res['total_rows'];

        $category_have_product= $this->common->get_data_distinct('category_id','product_category_map');
        for($i=0; $i<=$level; $i++){
            $next_level= $i+1;

            // 未選取產品分類
            if($i==0){
                $search_data = array(
                    'level' => $next_level,
                );    
            } else{
                $parent_id = $this->data['category_list']['category'.$i];
                $search_data = array(
                    'level' => $next_level,
                    'parent_id' => $parent_id,    
                );                
            }

            // 當SQL product_category沒有下一層
            if($next_level>$max_level AND $i!=0){
                break;
            }

            $result = $this->website_product_model->get_product_category_level($search_data,'MULTIPLE',array(),$this->data['_language']);
            $result = $result['result_data'];

            // 移除沒有產品的分類
            if($result!='' AND $category_have_product!=''){
                foreach($result as $key => $value){
                    if(!in_array($value['id'], $category_have_product)){
                        unset($result[$key]);
                    }
                }
            }
            $product_category[$i+1] = $result;
        }

        $this->data['product_category'] = $product_category;
        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        // SEO設定
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $default_seo= $this->website_model->get_seo_list($seo_pages_url,$this->data['_language']);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url'],$this->data['_language']);

        $append = array(
            'title' => isset($this->data['category_info']['category_name'])? strip_tags($this->data['category_info']['category_name']): '', 
            'meta_title' => isset($this->data['category_info']['category_name'])? strip_tags($this->data['category_info']['category_name']): '',           
            'desc' => isset($this->data['category_info']['content'])? strip_tags($this->data['category_info']['content']): '', 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append,$this->data['_language']);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append,$this->data['_language']);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$append,$this->data['_language']); 
        }
        $this->data['pages_seo']= $pages_seo;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'product/list', 'name'=> $this->data['website_page']['product_list']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        // muki_printr($this->data['category_list']);exit;


     $this->load->view('/website/product_list.html',$this->data);
    }


//產品明細頁-----------------------------------------------------------------------------------------------------------

    public function detailed($path_name)
    {        
        $product_id= $this->common->get_data_f1('id','product_list','path_name= ?',rawurldecode($path_name));

        // 如果產品狀態是關閉的則導回列表頁
        $pro_status= $this->common->get_data_f1('status','product_list','id= ?', $product_id);
        if($pro_status<1 || $pro_status==''){

            $_SESSION['WEBSITE_MESSAGE'] = '產品連結錯誤, 找不到產品! 如有問題請直接與我們聯繫。';
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect('/product/list');
        }

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面
         * search_url : 定義搜尋頁面連結
         * seo_pages_url : 定義SEO頁面群組連結                  
         **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$path_name";
        $this->data['search_url'] = "/{$this->data['uri_first']}/product_list_search";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        // 取產品Banner資訊
        $banner = $this->website_model->get_banner_list('product');

        $this->data['banner'] = isset($banner['banner'])? $banner: '';
        $search_data = array(
            'product_id' => $product_id,
        );
        // $res = $this->website_product_model->get_product_data($search_data, 'SINGLE');
        $res = $this->website_product_model->get_product_data_simple($search_data, $this->data['_language']);

        $product_detailed=$res;

        //整理JSON格式欄位資料
        $json_col= array('inner_pic','spec','digital_spec','binary_switch','youtube_url','youtube_pos','file_url');
        foreach($product_detailed as $col => $data){
            if(in_array($col,$json_col) AND $data!=''){
                $decode_data= json_decode($data,true);
                $product_detailed[$col.'_array']= $decode_data;
                if(is_array($decode_data) AND count($decode_data)>0){
                    foreach($decode_data as $d_col => $d_data){
                        $product_detailed[$d_col]= $d_data;
                    }
                    
                }
                unset($product_detailed[$col]);
            }
        }

        $this->data['product_detailed'] = $product_detailed;


        //將產品內容json轉成陣列
        $this->data['product_detailed']['product_content'] = isset($this->data['product_detailed']['product_content'])? json_decode($this->data['product_detailed']['product_content'],true): "";
        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";


        $this->data['file_src']= "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

        $product_category_id=$product_detailed['category_node_id'];
        $product_hot = $this->website_product_model->get_product_hot($this->data['_language']);
        $this->data['product_hot'] = $product_hot;

        $res= $this->db->select('category_id')->from('product_category_map')->where('product_id',$product_id)->where('node_type','node')->get()->result_array();

        $product_category_id= array();
        foreach($res as $data){
            $product_category_id[]= $data['category_id'];
        }

        if(!empty($product_category_id)){
            $product_related= $this->website_product_model->get_product_related($product_category_id[0],$this->data['_language']);
            $this->data['product_related'] = $product_related;    
        } else{
            $this->data['product_related'] = [];    
        }





        //取有產品的所有分類
        $category_all =$this->db->select('pct.category_name, pct.category_id')
            ->from('product_category_map as pcm')
            ->join('product_category as pc', 'pcm.category_id= pc.id','LEFT')
            ->join('product_category_trans as pct', 'pct.category_id= pc.id','LEFT')
            ->where('pc.status',1)
            ->where('pct.language_code', $this->data['_language'])
            ->order_by('pc.id','ASC')
            ->order_by('pc.level','ASC')
            ->distinct()
            ->get()->result_array();
        $this->data['category_all'] = $category_all;
        // muki_printr($this->data['category_all']);exit;

        $max_level= $this->common->get_data_f1('max(level)', 'product_category');


        if(!empty($product_category_id)){

            $level= $this->common->get_data_f1('level', 'product_category',"id={$product_category_id[0]}");
            //取側標分類(主分類)
            $res= $this->website_product_model->get_product_category_map($product_category_id[0],$this->data['_language']);
            $this->data['category_list']=$res['category_list'];
    
            $category_have_product= $this->common->get_data_distinct('category_id','product_category_map');
            for($i=0; $i<=$level; $i++){
                $next_level= $i+1;
    
                // 未選取產品分類
                if($i==0){
                    $search_data = array(
                        'level' => $next_level,
                    );    
                } else{
                    $parent_id = $this->data['category_list']['category'.$i];
                    $search_data = array(
                        'level' => $next_level,
                        'parent_id' => $parent_id,    
                    );                
                }
    
                // 當SQL product_category沒有下一層
                if($next_level>$max_level AND $i!=0){
                    break;
                }
    
                $result = $this->website_product_model->get_product_category_level($search_data,'MULTIPLE',array(),$this->data['_language']);
                $result = $result['result_data'];
    
                // 移除沒有產品的分類
                if($result!='' AND $category_have_product!=''){
                    foreach($result as $key => $value){
                        if(!in_array($value['id'], $category_have_product)){
                            unset($result[$key]);
                        }
                    }
                }
                $product_category[$i+1] = $result;
            }
    
            // 產品分類側標
            $this->data['product_category'] = $product_category;
        } else{
            $this->data['category_list']= [];
            $this->data['product_category'] = [];
        }



        // 取出附件
        // $this->data['product_detailed']['product_file'] = $this->common->get_data_f1('files', 'product_files',"product_id = ? ", $product_id);
        // muki_printr($this->data['product_detailed']);exit;
        // 取得檔案資訊
        if($this->data['_language']!='tw'){
            $res= $this->db->select('file_type,name,file_url')->from('product_files')
                ->where('product_id', $product_id)
                ->where('language_code',$this->data['_language'])                    
                ->get()->result_array();                
        } else{
            $res= $this->db->select('file_type,name,file_url')->from('product_files')
                ->where('product_id', $product_id)
                ->get()->result_array();                        
        }

        foreach($res as $file_type => $value){
            $this->data['product_detailed']['product_files'][$value['file_type']]= $value;
        }
        //取產品檔案類型
        $product_files_type = $this->data['_phrase']['product_files_type'];
        $this->data['product_files_type'] = $product_files_type;




        // SEO設定
        $this->data['_seo_data']['title']=$product_detailed['product_name'].'|'.$this->data['_seo_data']['title'];
        $this->data['_seo_data']['meta_title']=$product_detailed['product_name'].'|'.$this->data['_seo_data']['title'];
        $this->data['_seo_data']['desc']= $this->data['_seo_data']['title'].$product_detailed['brief_description'].'|'.$this->data['_seo_data']['desc'];

        $default_seo= $this->website_model->get_seo_list($seo_pages_url,$this->data['_language']);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url'],$this->data['_language']);

        if($product_detailed['default_pic_src']!='' AND $default_seo!=''){
            $default_seo['og_image']= isset($product_detailed['product_picture_data'][0]['pic'])? $product_detailed['product_picture_data'][0]['pic']: '';
        }
        $append = array(
            'title' => $product_detailed['product_model']."-".$product_detailed['product_name'],
            'meta_title' => $product_detailed['product_model']."-".$product_detailed['product_name'],       
            'desc' => $product_detailed['product_name']."| ".strip_tags($product_detailed['brief_description']), 
            'og_image' => isset($product_detailed['product_picture_data'][0]['pic'])? $product_detailed['product_picture_data'][0]['pic']: ''
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append,$this->data['_language']);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append,$this->data['_language']);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$append,$this->data['_language']); 
        }


        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'product/list', 'name'=> $this->data['website_page']['product_list']['bread_second']],
                ['position'=> 3,'@id'=> base_url()."product/detailed/{$path_name}", 'name'=> $product_detailed['product_name']]      
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->data['pages_seo']= $pages_seo;
        $this->load->view('/website/product_detailed.html',$this->data);
    }

    private function generate_product_left_menu($parent_id, $language_code='tw') {
        $menu_items = $this->website_model->get_product_menu_items($parent_id, $language_code);

        $menu_data = array();

        foreach ($menu_items as $item) {
            $item['submenu'] = $this->generate_product_left_menu($item['id'], $language_code);
            $menu_data[] = $item;
        }

        return $menu_data;
    }

}