<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class News extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        //取得model
        $this->load->model('website_model');
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA' AND language_code = ?";

        $seo = $this->common->get_data($sql, array($this->data['_language']), 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

	}

// News ------------------------------------------------------------------------------------------------
    public function list($path_name='', $page = 1)
    {
        $category_id= $this->common->get_data_f1('id','news_category','path_name= ?',rawurldecode($path_name));

        $banner = $this->website_model->get_banner_list('news');

        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        //定義所選分類id
        $this->data['category_id'] = $category_id;
        //取得分類
        $news_category = $this->website_model->get_news_category($this->data['_language']);
        $this->data['news_category']= $news_category;

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$path_name}";


        // 定義分頁需要的變數
        $page_variable = array(
                'page' => $page,                                //當前頁數
                'base_url' => $this->data['own_pages_url'],     //分頁URL
                'per_page' => 9,                               //每頁顯示筆數
                'uri_segment' => 4,                             //URI哪一段為頁數
                'num_links' => 3,                               //頁碼前後連結頁數
            );
        if($category_id!=''){
            $res = $this->website_model->get_news($category_id, $page_variable, $this->data['_language']);
        } else{
            $res = $this->website_model->get_all_news($page_variable, $this->data['_language']);            
        }

        foreach($res['table_list'] as $key=> $val){
            if(mb_strlen($val['content'],"utf-8")>20){
                $res['table_list'][$key]['content']= mb_substr($val['content'],0,0,"utf-8")."...";
            } 
        }
        
        $this->data['news'] = $res['table_list'];
        //定義圖片路近
        $this->data['pic_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/";

        //SEO-----------------------------------------------------------
        // 取得自定義頁面SEO
        $own_pages_seo= $this->website_common->get_custom_seo($this->data['own_pages_url'],$this->data['_language']);

        // 設定對應頁面預設資料
        $news_title=""; $news_desc=""; $cnt=0;
        foreach($this->data['news'] as $value){
            if($cnt==0){
                $news_title= strip_tags($value['title']);
            } else{
                $news_title.= "|".strip_tags($value['title']);
            }
            $cnt++;
        }

        $page_info = [
            'title' => "最新消息",
            'meta_title' => "最新消息",
            'desc' =>  '',
        ];

        // 整理頁面SEO
        $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$own_pages_seo,$page_info);
        $this->data['_seo_data'] = $pages_seo;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'news/list', 'name'=> $this->data['website_page']['news_list']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/news_list.html',$this->data);
    }

    public function detailed($path_name)
    {
        $news_id= $this->common->get_data_f1('id','news','path_name= ?',rawurldecode($path_name));

        $banner = $this->website_model->get_banner_list('news');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        $search_data = array(
            'id' => $news_id
        );
        $res = $this->website_model->get_news_detailed($search_data, $this->data['_language']);
        $this->data['news_detailed']=$res['result_data'];
        // 定義圖片路徑
        $this->data['news_detailed']['pic_src']=
         ($this->data['news_detailed']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/{$this->data['news_detailed']['pic']}" : '';

        //取得分類
        $news_category = $this->website_model->get_news_category();
        $this->data['news_category']= $news_category;

        // $res = $this->website_model->get_news_bedore_after($news_id);
        // $this->data['before_after'] = $res;


        //SEO-----------------------------------------------------------
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$path_name}";

        // 取得自定義頁面SEO
        $own_pages_seo= $this->website_common->get_custom_seo($this->data['own_pages_url'],$this->data['_language']);

        // 設定對應頁面預設資料
        $page_info = [
            'title' => "最新消息|". $this->data['news_detailed']['title'],
            'meta_title' => "最新消息|". $this->data['news_detailed']['title'],
            'desc' =>  htmlspecialchars($this->data['news_detailed']['content']),
            'og_image' => $this->data['news_detailed']['pic']
        ];

        // 整理頁面SEO
        $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$own_pages_seo,$page_info);
        $this->data['_seo_data'] = $pages_seo;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'news/list', 'name'=> $this->data['website_page']['news_list']['bread_second']],
                ['position'=> 3,'@id'=> base_url()."news/detailed/{$path_name}", 'name'=> $this->data['news_detailed']['title']]

            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/news_detailed.html',$this->data);
    }


}
