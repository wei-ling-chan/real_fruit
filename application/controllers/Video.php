<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Video extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        //取得model
        $this->load->model('website_model');
        $this->load->model('Website_video_model');

        // 定義各表格名稱 
        $this->category_table= "video_category";
        $this->category_trans_table= "video_category_trans";
        $this->list_table= "video_list";
        $this->list_trans_table= "video_list_trans";

        $this->tag_table= "video_tag";
        $this->tag_trans_table= "video_tag_trans";

        //定義外鍵FK
        $this->category_foreign_id= "category_id";
        $this->list_foreign_id= "video_id";

        //定義後臺資料夾名稱
        $this->function_folder= "video";

        //取得所有分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$this->tag_table} as tag 
                LEFT JOIN {$this->tag_trans_table} as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_default_lang']),'MULTIPLE');
        $this->data['category_tags'] = $res['result_data'];

        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        $this->data['_support_card'] = '/website/includes/support_card.html';
        $this->data['_support_table'] = '/website/includes/support_table.html';
        $this->data['_support_pic_row'] = '/website/includes/support_pic_row.html';
        $this->data['_support_iframe'] = '/website/includes/support_iframe.html';
        $this->data['_support_video_row'] = '/website/includes/support_video_row.html';
        $this->data['_support_blog'] = '/website/includes/support_blog.html';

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

    public function list($path_name = '',$page=1, $tag_id = '')
    {
        $banner = $this->website_model->get_banner_list($this->function_folder);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$path_name";

        //未選定則顯示所有
        if($path_name!=''){
            $category_id = $this->Website_video_model->get_id($this->category_table,$path_name);
        } else{
            $category_id = 0;
        }

        // 如果path_name找不到對應資料則導回
        if($path_name!='' && empty($category_id)){

            $_SESSION['WEBSITE_TYPE'] = 'danger';
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['list']['no_data'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_TYPE');
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->function_folder}/list/"); 
        }

        $this->data['category_id'] = $category_id;

        //取得所有未分階層的分類資料
        $search = array();
        $category_list = $this->Website_video_model->get_category_list($search,$this->function_folder,$this->data['_language']);
        $this->data['category_list'] = $category_list;

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 15,                                //每頁顯示筆數
            'uri_segment' => 4,          //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );


        $search['tag_id'] = $tag_id;
        if($category_id!=0){
            $search['category_id'] = $category_id;
        }

        $list_data = $this->Website_video_model->get_list_data($search,$this->function_folder,$this->data['_language'], $page_variable);

        if($category_id==0){
            // 列出所有資料
            $this->data['selected_category'] = [
                'title' => $this->data['website_page']['video']['default_title'],
                'content' => '',
                'category_url' => '/video/list'
            ];
            $this->data['selected_category']['list_data'] = $list_data['table_list'];
            $this->data['selected_category']['list_page']['total_rows'] = $list_data['total_rows'];
            $this->data['selected_category']['list_page']['total_page'] = $list_data['total_page'];   

        } else{
            //挑出所選資料
            foreach ($this->data['category_list'] as $key => $val) {

                if (isset($val['id']) && $category_id == $val['id']) {
                    $this->data['selected_category'] = $val;
                    $this->data['selected_category']['list_data'] = $list_data['table_list'];
                    $this->data['selected_category']['list_page']['total_rows'] = $list_data['total_rows'];
                    $this->data['selected_category']['list_page']['total_page'] = $list_data['total_page'];                        
                }
            }
        }

        // SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$category_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url,$this->data['_language']);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url'],$this->data['_language']);

        $append = array(
            'title' => $this->data['selected_category']['title'],
            'meta_title' => $this->data['selected_category']['title'],
            'desc' => !empty($this->data['selected_category']['content'])? strip_tags($this->data['selected_category']['content']): '', 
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
                ['position'=> 2,'@id'=> substr(base_url(),0,-1).$this->data['selected_category']['category_url'], 'name'=> $this->data['selected_category']['title']]
            ) 
        );
        $structured_data['Video'] = array(
            "headline"=> $this->data['selected_category']['title'],
            "image"=> !empty($this->data['selected_category']['pic_pc'])? substr(base_url(),0,-1).$this->data['selected_category']['pic_pc'] :
                substr(base_url(),0,-1).$_SESSION['seo_array']['og_image'],
            "author"=> array(
                "name"=> $this->data['connection_info']['company_name'],
                "url"=> base_url()
            )                
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/video.html',$this->data);
        
    }

    public function detailed($path_name = '')
    {
        //取得 id 未選定則會導流至最小排序
        $list_id = $this->Website_video_model->get_id($this->list_table,$path_name);

        //若無則導回首頁
        if($list_id==''){
            redirect("/"); 
        }

        $banner = $this->website_model->get_banner_list($this->function_folder);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

         //定義所選資料分類id
        $category_id= $this->common->get_data_f1("category_id", $this->list_table, "id = ? ", $list_id);

        //取得選擇的分層資料
        $search = array('id'=> $category_id);
        $selected_category = $this->Website_video_model->get_category_list($search,$this->function_folder,$this->data['_language']);
        $this->data['selected_category'] = $selected_category[0];

        //取得該頁面資料
        $search = array('id'=>$list_id);
        $page_detailed = $this->Website_video_model->get_list_data($search,$this->function_folder,$this->data['_language']);
        $this->data['page_detailed'] = $page_detailed['result_data'][0];

        //取得同分類內的相關資料
        $search = array('category_id'=>$category_id);
        $page_related = $this->Website_video_model->get_list_data($search,$this->function_folder,$this->data['_language']);
        $this->data['page_related'] = $page_related['result_data'];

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
            'desc' => !empty($this->data['page_detailed']['brief_introduction'])? strip_tags($this->data['page_detailed']['brief_introduction']): '',  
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
                ['position'=> 2,'@id'=> substr(base_url(),0,-1).$this->data['selected_category']['category_url'], 'name'=> $this->data['selected_category']['category_name']],
                ['position'=> 3,'@id'=> substr(base_url(),0,-1).$this->data['page_detailed']['page_url'], 'name'=> $this->data['page_detailed']['title']]
            ) 
        );
        $structured_data['Video'] = array(
            "headline"=> $this->data['page_detailed']['title'],
            "image"=> !empty($this->data['page_detailed']['pic_pc'])? substr(base_url(),0,-1).$this->data['page_detailed']['pic_pc']: '',
            "author"=> array(
                "name"=> $this->data['connection_info']['company_name'],
                "url"=> base_url()
            )                
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['structured_data']['Video'] = $this->website_model->generate_structured_data('Video',$structured_data);

        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);



        $this->load->view("website/video_detailed.html",$this->data);
        

    }

}
