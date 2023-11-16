<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Support extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        if(isset($this->data['uri_second']) && $this->data['uri_second'] != ''){
            //清除地圖搜尋關鍵字
            if(!strstr($this->data['uri_second'], 'map')){
                unset($_SESSION['MAP_SEARCH']);
            }
        }
        //取得model
        $this->load->model('website_model');
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        $this->data['_support_card'] = '/website/includes/support_card.html';
        $this->data['_support_table'] = '/website/includes/support_table.html';
        $this->data['_support_pic_row'] = '/website/includes/support_pic_row.html';
        $this->data['_support_iframe'] = '/website/includes/support_iframe.html';
        $this->data['_support_video_row'] = '/website/includes/support_video_row.html';
        $this->data['_support_blog'] = '/website/includes/support_blog.html';

        //取得分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM tech_tag as tag 
                LEFT JOIN tech_tag_trans as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_language']),'MULTIPLE');
        $this->data['tech_tags']= $res['result_data'];

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA'";

        $seo = $this->common->get_data($sql, [], 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

	}

    // 預設頁面
    public function index()
    {
        $banner = $this->website_model->get_banner_list('tech');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";

         //定義所選資料id
        $tech_id = $this->common->get_data_f1("id", "tech_list", "status = 1");

        $this->data['tech_id'] = $tech_id;

        //未選定則導流至最小排序,若無tech則導回首頁
        if($tech_id==0){
            $tech_id = $this->website_model->get_tech_default_page();
        }
        if($tech_id==""){
            redirect("/"); exit;
        }

         //定義所選資料id
        $this->data['tech_id'] = $tech_id;


        //取得所有技術支援列表資料
        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search,'MULTIPLE','tech_list',$this->data['_language']);
        $this->data['tech_list'] = $tech_list['result_data'];


        // 定義分頁需要的變數
        $page_variable = array(
            'page' => 1,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                                //每頁顯示筆數
            'uri_segment' => 3,          //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        //取得所有技術區塊資料
        $search = array('category_id' => $tech_id);
        $tech_block = $this->website_model->get_tech_block_data($search,'MULTIPLE','tech_block',$this->data['_language'], $page_variable);
        // muki_printr($tech_block);exit;
        //挑出所選資料
        foreach ($this->data['tech_list'] as $key => $val) {
            if ($tech_id == $val['id']) {
                $this->data['tech_detailed'] = $val;
                $this->data['tech_detailed']['block_data'] = $tech_block['table_list'];
                $this->data['tech_detailed']['block_page']['total_rows'] = $tech_block['total_rows'];
                $this->data['tech_detailed']['block_page']['total_page'] = $tech_block['total_page'];
            }
        }

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];
        // 定義圖片目錄
        $this->data['tech_detailed']['pic_pc_src'] = 
            "{$this->data['_upload_path']}/ori";

        // SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$tech_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $this->data['tech_detailed']['title'],
            'meta_title' => $this->data['tech_detailed']['title'],
            'desc' => $this->data['tech_detailed']['content'], 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;


        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'support', 'name'=> $this->data['website_page']['tech']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);
        // muki_printr($this->data['tech_detailed']);exit;

        $this->load->view('website/tech.html',$this->data);
    }

    public function resources($path_name = '',$page=1, $tag_id = '')
    {
        $banner = $this->website_model->get_banner_list('tech');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$path_name";

         //定義所選資料id
        $tech_id = $this->common->get_data_f1("id", "tech_list", "path_name = ? AND status = 1", $path_name);
        $this->data['tech_id'] = $tech_id;

        //未選定則導流至最小排序,若無tech則導回首頁
        if($tech_id==0){
            $tech_id = $this->website_model->get_tech_default_page();
        }
        if($tech_id==""){
            redirect("/"); exit;
        }

        //取得所有技術支援列表資料
        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search,'MULTIPLE','tech_list',$this->data['_language']);
        $this->data['tech_list'] = $tech_list['result_data'];

        //取得所有技術區塊資料
        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 15,                                //每頁顯示筆數
            'uri_segment' => 4,          //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        $search = array('category_id' => $tech_id, 'tag_id' => $tag_id);
        $tech_block = $this->website_model->get_tech_block_data($search,'MULTIPLE','tech_block',$this->data['_language'], $page_variable);
        // muki_printr($tech_block);exit;

        //挑出所選資料
        foreach ($this->data['tech_list'] as $key => $val) {
            if ($tech_id == $val['id']) {
                $this->data['tech_detailed'] = $val;
                $this->data['tech_detailed']['block_data'] = $tech_block['table_list'];
                $this->data['tech_detailed']['block_page']['total_rows'] = $tech_block['total_rows'];
                $this->data['tech_detailed']['block_page']['total_page'] = $tech_block['total_page'];        
            }
        }





        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];
        // 定義圖片目錄
        $this->data['tech_detailed']['pic_pc_src'] = 
            "{$this->data['_upload_path']}/ori";



        // SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$tech_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $this->data['tech_detailed']['title'],
            'meta_title' => $this->data['tech_detailed']['title'],
            'desc' => $this->data['tech_detailed']['content'], 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        // muki_printr($this->data['tech_detailed']);exit;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'support/resources', 'name'=> $this->data['website_page']['tech']['bread_second']]
            ) 
        );
        $structured_data['Article'] = array(
            "headline"=> $this->data['tech_detailed']['title'],
            "image"=> isset($_SESSION['seo_array']['og_image'])? base_url().'assets/uploads/ori/'.$_SESSION['seo_array']['og_image']: '',
            "author"=> array(
                "name"=> $this->data['connection_info']['company_name'],
                "url"=> base_url()
            )                
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);

        if($path_name=='faq'){
            if(!empty($this->data['tech_detailed']['block_data']) && is_array($this->data['tech_detailed']['block_data'])){
                foreach($this->data['tech_detailed']['block_data'] as $item){
                    $structured_data['FAQPage'][] = [
                        'Question' => $item['title'],
                        'Answer' => $item['content'],
                    ];
                }
                $this->data['structured_data']['FAQPage'] = $this->website_model->generate_structured_data('FAQPage', $structured_data);
            }
        }
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        if($path_name=='faq'){
            $this->load->view('website/faq.html',$this->data);
        } else{
            $this->load->view('website/tech.html',$this->data);
        }
    }

    public function detailed($path_name = '')
    {
        //取得 id
        $tech_id= $this->common->get_data_f1("id", "tech_block", "path_name = ? ", $path_name);

         //定義所選資料分類id
        $category_id= $this->common->get_data_f1("category_id", "tech_block", "id = ? ", $tech_id);

        //取得目前技術支援列表資料
        $search = array('id' => $category_id);
        $tech_list = $this->website_model->get_tech_list_data($search,'MULTIPLE','tech_list',$this->data['_language']);
        $tech_list = $tech_list['result_data'][0];
        $this->data['tech_list'] = $tech_list;

        $banner = $this->website_model->get_banner_list($path_name);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        //未選定則導流至最小排序,若無tech則導回首頁
        if($tech_id==0){
            $tech_id = $this->website_model->get_tech_default_page();
        }
        if($tech_id==""){
            redirect("/"); exit;
        }


        // 定義圖片目錄
        $this->data['pic_pc_src'] = 
            "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['banner_pc']}";



        //取得所有技術支援列表資料
        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search,'MULTIPLE','tech_list',$this->data['_language']);
        $this->data['tech_list_all'] = $tech_list['result_data'];

        
        //取得目前技術區塊資料
        $search = array('id' => $tech_id);
        $tech_block = $this->website_model->get_tech_block_data($search,'SINGLE','tech_block',$this->data['_language']);
        //挑出所選資料

        $this->data['tech_detailed'] = $tech_block['result_data'];
            
        



        //取得分類內的所有區塊內容
        $related_block = $this->db->select('tb_trans.title, tb.path_name')->from('tech_block as tb')
            ->join('tech_block_trans as tb_trans', 'tb.id = tb_trans.tech_id', 'LEFT')
            ->where('language_code', $this->data['_language'])
            ->where('tb.category_id', $category_id)
            ->get()->result_array();
        $this->data['related_block'] = $related_block;

        // muki_printr($this->data['tech_list']);exit;


        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];
        // 定義圖片目錄
        $this->data['tech_detailed']['pic_pc_src'] = 
            "{$this->data['_upload_path']}/ori";

        // SEO
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$tech_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $this->data['tech_detailed']['title'],
            'meta_title' => $this->data['tech_detailed']['title'],
            'desc' => $this->data['tech_detailed']['brief_introduction'], 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'support', 'name'=> $this->data['website_page']['tech']['bread_second']],
                ['position'=> 3,'@id'=> base_url()."support/detailed/{$tech_id}", 'name'=> $this->data['tech_detailed']['title']]
            ) 
        );
        $structured_data['Article'] = array(
            "headline"=> $this->data['tech_detailed']['title'],
            "image"=> !empty($this->data['tech_detailed']['pic_pc'])? base_url().'assets/uploads/ori/'.$this->data['tech_detailed']['pic_pc']: '',
            "author"=> array(
                "name"=> $this->data['connection_info']['company_name'],
                "url"=> base_url()
            )                
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['structured_data']['Article'] = $this->website_model->generate_structured_data('Article',$structured_data);

        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        // muki_printr($this->data['structured_data']['Article']);exit;

        // 以tech_list的path_name判斷載入的頁面
        if(strtolower($path_name)=='inboxble'){
            $this->load->view('website/inboxble_detailed.html',$this->data);
        } else{
            $this->load->view('website/tech_detailed.html',$this->data);
        }

    }

}
