<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class About extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        //取得model
        $this->load->model('website_model');
        $this->load->library('auto_message/email_message', array('display_show' => False));
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA' AND language_code = ?";

        $seo = $this->common->get_data($sql, array($this->data['_language']), 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

    }

// About ------------------------------------------------------------------------------------------------
    public function index($company_id = 1)
    {
        $banner = $this->website_model->get_banner_list('about');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        // 定義圖片目錄
        $this->data['pic_pc_src'] = 
            "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['banner_pc']}";

        //取得所有公司介紹資料
        $search = array();
        $company_list = $this->website_model->get_company_list_data($search,'MULTIPLE',$this->data['_language']);

        $this->data['company_list'] = $company_list;
        // foreach ($company_list as $key => $val) {
        //     $this->data['company_list'][$val['group_code']][] = $val;
        // }

        $this->data['history'] = $this->website_model-> get_company_list_history($this->data['_language']);
        $this->data['history_count'] = count($this->data['history']);


        // 取得聯絡資訊
        $connection_info = $this->common->get_data_f1('content','system_conf',"code = 'CONNECTION_INFO'");
        $connection_info = json_decode($connection_info,TRUE);

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$company_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url,$this->data['_language']);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url'],$this->data['_language']);

        $append = array(
            'title' => isset($this->data['website_page']['about']['bread_second'])? $this->data['website_page']['about']['bread_second']: '',
            'meta_title' => isset($this->data['website_page']['about']['bread_second'])? $this->data['website_page']['about']['bread_second']: '',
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
                ['position'=> 2,'@id'=> base_url().'about', 'name'=> $this->data['website_page']['about']['bread_second']]
            ) 
        );

        $structured_data['Article'] = array(
            "headline"=> "關於我們-".$this->data['_seo_data']['title'],
            "image"=> isset($_SESSION['seo_array']['og_image'])? substr(base_url(),0,-1).$_SESSION['seo_array']['og_image']: '',
            "author"=> array(
                "name"=> $this->data['connection_info']['company_name'],
                "url"=> base_url()
            )                
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['structured_data']['Article'] = $this->website_model->generate_structured_data('Article',$structured_data);
        // muki_printr($this->data['pages_seo']);exit;

        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/about.html',$this->data);
    }
}
