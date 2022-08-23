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
                WHERE code = 'SEO_DATA'";

        $seo = $this->common->get_data($sql, [], 'SINGLE');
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

         //定義所選資料id
        $this->data['company_id'] = $company_id;

        //取得所有公司介紹資料
        $search = array();
        $company_list = $this->website_model->get_company_list_data($search,'MULTIPLE',$this->data['_language']);

        $this->data['company_list'] = $company_list['result_data'];
        //挑出所選資料
        foreach ($this->data['company_list'] as $key => $val) {
            if ($company_id == $val['id']) {
                $this->data['company_detailed'] = $val;
            }
        }
        // muki_printr($this->data['company_list']);exit;
        $this->data['history'] = $this->website_model-> get_company_list_history($this->data['_language']);
        $this->data['history_count'] = count($this->data['history']);


        // 取得聯絡資訊
        $connection_info = $this->common->get_data_f1('content','system_conf',"code = 'CONNECTION_INFO'");
        $connection_info = json_decode($connection_info,TRUE);

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$company_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $connection_info['company_name'],
            'meta_title' => $connection_info['company_name'],
            'desc' => "我們是".$connection_info['company_name'].",位於".$connection_info['address'].",歡迎與我們聯繫", 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        $this->load->view('website/about.html',$this->data);
    }
}
