<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Faq extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        //取得model
        $this->load->model('website_model');
        $this->load->model('Website_faq_model');

        // 定義各表格名稱 
        $this->category_table= "faq_category";
        $this->category_trans_table= "faq_category_trans";
        $this->list_table= "faq";
        $this->list_trans_table= "faq_trans";

        $this->tag_table= "faq_tag";
        $this->tag_trans_table= "faq_tag_trans";

        //定義外鍵FK
        $this->category_foreign_id= "category_id";
        $this->list_foreign_id= "faq_id";

        //定義後臺資料夾名稱
        $this->function_folder= "faq";

        //取得所有分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$this->tag_table} as tag 
                LEFT JOIN {$this->tag_trans_table} as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_default_lang']),'MULTIPLE');
        $this->data['category_tags'] = $res['result_data'];

        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default',$this->data['_language']);
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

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
        $banner = $this->website_model->get_banner_list($this->function_folder,$this->data['_language']);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$path_name}/";

        //未選定則顯示所有
        if(!empty($path_name)){
            $category_id = $this->Website_faq_model->get_id($this->category_table,$path_name);
        } else{
            $category_id = 0;
            $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/0/";

        }

        // 如果path_name找不到對應資料則導回
        if(!empty($path_name) && empty($category_id)){

            $_SESSION['WEBSITE_TYPE'] = 'danger';
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['list']['no_data'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_TYPE');
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->function_folder}/list/"); 
        }

        $this->data['category_id'] = $category_id;
        $this->data['tag_id'] = $tag_id;

        //取得所有未分階層的分類資料
        $search = array();
        $category_list = $this->Website_faq_model->get_category_list($search,$this->function_folder,$this->data['_language']);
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

        $list_data = $this->Website_faq_model->get_list_data($search,$this->function_folder,$this->data['_language'], $page_variable);

        if($category_id==0){
            // 列出所有資料
            $this->data['selected_category'] = [
                'category_name' => $this->data['website_page']['faq']['title'],
                'title' => $this->data['website_page']['faq']['title'],
                'content' => '',
                'category_url' => '/faq/list/0'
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

        foreach($this->data['selected_category']['list_data'] as $key => $value){
            // 加上 分類標籤
            $tags = [];
            if($value['topic_tags']!='null' && !empty($value['topic_tags'])){
                $tags_arr = json_decode($value['topic_tags'],TRUE);

                foreach($tags_arr as $tag){
                    $tag_name = $this->common->get_data_f1('title',$this->tag_trans_table,'tag_id = ? AND language_code = ? ', array($tag,$this->data['_language']));
                    $tags[$tag]= $tag_name;
                }
            }
            $this->data['selected_category']['list_data'][$key]['tag_name_arr']= $tags!=''? $tags: [];            
        }
        // muki_printr($this->data['selected_category']);exit;
        // SEO
        // 取得自定義頁面SEO
        $own_pages_seo= $this->website_common->get_custom_seo($this->data['own_pages_url'],$this->data['_language']);

        // 設定對應頁面預設資料
        $page_info = [
            'title' => $this->data['selected_category']['category_name'],
            'meta_title' => $this->data['selected_category']['category_name'],
            'desc' => ($this->data['selected_category']['content'])
        ];

        // 整理頁面SEO
        $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$own_pages_seo,$page_info);
        $this->data['_seo_data'] = $pages_seo;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> substr(base_url(),0,-1).$this->data['selected_category']['category_url'], 'name'=> $this->data['selected_category']['category_name']]
            ) 
        );
        $structured_data['FAQPage'] = [];

        foreach($this->data['selected_category']['list_data'] as $key => $val){
            $structured_data['FAQPage'][$key]['Question'] = $val['title'];
            $structured_data['FAQPage'][$key]['Answer'] = strip_tags($val['list_intro']);
        }


        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['structured_data']['FAQPage'] = $this->website_model->generate_structured_data('FAQPage',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/faq.html',$this->data);
        
    }

    public function detailed($path_name = '')
    {
        //取得 id 未選定則會導流至最小排序
        $list_id = $this->Website_faq_model->get_id($this->list_table,$path_name);

        //若無則導回首頁
        if($list_id==''){
            redirect("/"); 
        }

        $banner = $this->website_model->get_banner_list($this->function_folder,$this->data['_language']);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

         //定義所選資料分類id
        $category_id= $this->common->get_data_f1("category_id", $this->list_table, "id = ? ", $list_id);

        //取得選擇的分層資料
        $search = array('id'=> $category_id);
        $selected_category = $this->Website_faq_model->get_category_list($search,$this->function_folder,$this->data['_language']);
        $this->data['selected_category'] = $selected_category[0];

        //取得該頁面資料
        $search = array('id'=>$list_id);
        $page_detailed = $this->Website_faq_model->get_list_data($search,$this->function_folder,$this->data['_language']);
        $this->data['page_detailed'] = $page_detailed['result_data'][0];

        //取得同分類內的相關資料
        $search = array('category_id'=>$category_id);
        $page_related = $this->Website_faq_model->get_list_data($search,$this->function_folder,$this->data['_language']);
        $this->data['page_related'] = $page_related['result_data'];

        // muki_printr($this->data['selected_category']);
        // muki_printr($this->data['page_detailed']);
        // exit;

        // SEO
        // 取得自定義頁面SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$path_name}";
        $own_pages_seo= $this->website_common->get_custom_seo($this->data['own_pages_url'],$this->data['_language']);

        // 設定對應頁面預設資料
        $page_info = [
            'title' => $this->data['page_detailed']['title'],
            'meta_title' => $this->data['page_detailed']['title'],
            'desc' => ($this->data['page_detailed']['list_intro']),
            'og_image' => isset($this->data['page_detailed']['pic_pc'])? $this->data['page_detailed']['pic_pc']: ''
        ];

        // 整理頁面SEO
        $pages_seo= $this->website_model->arrange_seo_data($this->data['_seo_data'],$own_pages_seo,$page_info);
        $this->data['_seo_data'] = $pages_seo;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> substr(base_url(),0,-1).$this->data['selected_category']['category_url'], 'name'=> $this->data['selected_category']['category_name']],
                ['position'=> 3,'@id'=> substr(base_url(),0,-1).$this->data['page_detailed']['page_url'], 'name'=> $this->data['page_detailed']['title']]
            ) 
        );

        $structured_data['FAQPage'][] = array(
            'Question' => $this->data['page_detailed']['title'],
            'Answer' => strip_tags($this->data['page_detailed']['list_intro'])
        );




        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['structured_data']['FAQPage'] = $this->website_model->generate_structured_data('FAQPage',$structured_data);

        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);



        $this->load->view("website/faq_detailed.html",$this->data);
        

    }

}
