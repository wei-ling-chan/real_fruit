<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Location extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        //取得model
        $this->load->model('website_model');
        $this->load->model('Website_location_model');

        // 定義各表格名稱 

        $this->list_table= "company_list_location";

        //定義後臺資料夾名稱
        $this->function_folder= "location";

        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        $this->data['_support_card'] = '/website/includes/support_card.html';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA' AND language_code = ?";

        $seo = $this->common->get_data($sql, array($this->data['_language']), 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

	}

    public function index()
    {
        // 預設導到列表頁
        redirect("/{$this->function_folder}/list/"); 
    }

    public function list($category_id=0,$page=1)
    {
        $banner = $this->website_model->get_banner_list($this->function_folder);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$category_id}";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                                //每頁顯示筆數
            'uri_segment' => 4,          //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        $search = [];


        if(isset($category_id) && !empty($category_id)){
            $search['category_id'] = $category_id;
            $this->data['selected_item']['district'] = $category_id;
        } 

        if($category_id==0){
            unset($search['category_id']);
            unset($this->data['selected_item']);
        } 

        $list_data = $this->Website_location_model->get_list_data($search,$this->function_folder,$this->data['_language'], $page_variable);
        $this->data['list_data'] = $list_data;

        // 取得據點區域
        $sql = "SELECT id,district FROM location_category where status>0 order by sort_id";
        $res = $this->common->get_data($sql);
        $this->data['location_category']['district'] = $res['result_data'];


        // SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url,$this->data['_language']);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url'],$this->data['_language']);

        $append = array(
            'title' => '',
            'meta_title' => '',
            'desc' => '', 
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
                ['position'=> 2,'@id'=> base_url()."{$this->function_folder}/list/", 'name'=> '服務據點']
            ) 
        );

        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/location_list.html',$this->data);
        
    }

    public function detailed($path_name = '')
    {
        //取得 id 未選定則會導流至最小排序
        $list_id = $this->Website_location_model->get_id($this->list_table,$path_name);

        //若無則導回首頁
        if($list_id==''){
            redirect("/"); 
        }

        $banner = $this->website_model->get_banner_list($this->function_folder);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';


        //取得該頁面資料
        $search = array('id'=>$list_id);
        $page_detailed = $this->Website_location_model->get_list_data($search,$this->function_folder,$this->data['_language']);
        $this->data['page_detailed'] = $page_detailed['result_data'][0];

        // muki_printr($this->data['selected_category']);
        // muki_printr($this->data['page_detailed']);
        // exit;

        // SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$path_name}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url,$this->data['_language']);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url'],$this->data['_language']);

        $append = array(
            'title' => $this->data['page_detailed']['title'],
            'meta_title' => $this->data['page_detailed']['title'],
            'desc' => $this->data['page_detailed']['content'], 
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
                ['position'=> 2,'@id'=> base_url().'location/list' , 'name'=> '服務據點'],
                ['position'=> 3,'@id'=> substr(base_url(),0,-1).$this->data['page_detailed']['page_url'], 'name'=> $this->data['page_detailed']['title']]
            ) 
        );

        
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);

        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);



        $this->load->view("website/location_detailed.html",$this->data);
        

    }

}
