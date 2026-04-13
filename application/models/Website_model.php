<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

        // 定義現在日期
        /**
         * 定義基本參數
         *
         * now_date : 定義現在日期
         * now_datetime : 定義現在日期時間
         *
        **/
        $this->now_date = date('Y-m-d');
        $this->now_datetime = date('Y-m-d H:i:s');

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}


//sitemap---------------------------------------------------------------------------------------------------
    public function get_product_list_map($status='1',$lang='tw'){

        $res = $this->db->select("product_category.id, product_category.parent_id, product_category.level, path_name, CONCAT('/product/list/', product_category.path_name) as page_url, 'product' as type, trans.category_name as name")
        ->from('product_category')
        ->join('product_category_trans as trans','product_category.id = trans.category_id')        
        ->where('language_code', $lang);

        if ($status != 'all') {
            $res = $res->where('status', $status);
        }

        $res = $res->order_by('sort_id', 'ASC')
        ->get()
        ->result_array();   

        return $res;
    }

    public function get_product_detailed_map($status='1',$lang='tw'){

        $res =$this->db->select("product_list.id, map.category_id as parent_id, (map.level + 1) as level, path_name,CONCAT('/product/detailed/',product_list.path_name) as page_url, 'product' as type, trans.product_name as name")
            ->from('product_list')
            ->join('product_list_trans as trans','product_list.id = trans.product_id')
            ->join('product_category_map as map', 'product_list.id = map.product_id')
            ->join(
                'product_category_map as max_map',
                'map.product_id = max_map.product_id AND map.level < max_map.level',
                'left'
            )
            ->where('max_map.level IS NULL')
            ->where('language_code', $lang);

        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('product_list.sort_id','ASC')
        ->get()->result_array();

        // 未掛分類（無 product_category_map）的產品仍可有內頁與 SEO；若不列入 get_website_urls，
        // Cms_website::seo_batch_editor 會將該 url 視為已下架而把 seo.status 改為 -2
        $this->db->select("product_list.id, 0 as parent_id, 1 as level, product_list.path_name, CONCAT('/product/detailed/', product_list.path_name) as page_url, 'product' as type, trans.product_name as name")
            ->from('product_list')
            ->join('product_list_trans AS trans', 'product_list.id = trans.product_id')
            ->join('product_category_map AS map_any', 'product_list.id = map_any.product_id', 'left')
            ->where('map_any.product_id IS NULL', null, false)
            ->where('trans.language_code', $lang);
        if ($status != 'all') {
            $this->db->where('product_list.status', $status);
        }
        $res2 = $this->db->order_by('product_list.sort_id', 'ASC')->get()->result_array();

        return array_merge($res, $res2);
    }

    public function get_tech_list_map($status='1',$lang='tw'){
        
        $res =$this->db->select("tech_list.id, 0 as parent_id, 1 as level, path_name,CONCAT('/support/resources/',tech_list.path_name) as page_url, 'others' as type, trans.title as name")
            ->from('tech_list')
            ->join('tech_list_trans as trans','tech_list.id = trans.category_id')
            ->where('language_code', $lang);

        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();       

        return $res;
    }

    public function get_news_list_map($status='1',$lang='tw'){

        $res =$this->db->select("news_category.id, 0 as parent_id, 1 as level, path_name,CONCAT('/news/list/',news_category.path_name) as page_url, 'news' as type, trans.category_name as name")
            ->from('news_category')
            ->join('news_category_trans as trans','news_category.id = trans.category_id')
            ->where('language_code', $lang);
        
        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();        

        return $res;
    }

    public function get_news_detailed_map($status='1',$lang='tw'){

        $res =$this->db->select("news.id,news.category_id as parent_id, 2 as level, path_name,CONCAT('/news/detailed/',news.path_name) as page_url, 'news' as type, trans.title as name")
            ->from('news')
            ->join('news_trans as trans','news.id = trans.news_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();       

        return $res;
    }
    public function get_article_list_map($status='1',$lang='tw'){

        $res =$this->db->select("article_category.id, article_category.parent_id, article_category.level, path_name,CONCAT('/article/list/',article_category.path_name) as page_url, 'article' as type, trans.category_name as name")
            ->from('article_category')
            ->join('article_category_trans as trans','article_category.id = trans.category_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();                   

        return $res;
    }
    public function get_article_detailed_map($status='1',$lang='tw'){

        $res =$this->db->select("article_list.id, map.category_id as parent_id, (map.level) + 1 as level, path_name,CONCAT('/article/pages/',article_list.path_name) as page_url, 'article' as type, trans.article_name as name")
            ->from('article_list')
            ->join('article_list_trans as trans','article_list.id = trans.article_id')
            ->join('article_category_map as map', 'article_list.id = map.article_id')
            ->join(
                'article_category_map as max_map',
                'map.article_id = max_map.article_id AND map.level < max_map.level',
                'left'
            )
            ->where('max_map.level IS NULL')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('article_list.sort_id','ASC')
        ->get()->result_array();

        // 未掛 article_category_map 仍可有內頁／SEO，需納入網址清單（同 get_product_detailed_map）
        $this->db->select("article_list.id, 0 as parent_id, 1 as level, article_list.path_name, CONCAT('/article/pages/', article_list.path_name) as page_url, 'article' as type, trans.article_name as name")
            ->from('article_list')
            ->join('article_list_trans as trans', 'article_list.id = trans.article_id')
            ->join('article_category_map as map_any', 'article_list.id = map_any.article_id', 'left')
            ->where('map_any.article_id IS NULL', null, false)
            ->where('trans.language_code', $lang);
        if ($status != 'all') {
            $this->db->where('article_list.status', $status);
        }
        $res2 = $this->db->order_by('article_list.sort_id', 'ASC')->get()->result_array();

        return array_merge($res, $res2);
    }
    public function get_album_list_map($status='1',$lang='tw'){

        $res =$this->db->select("album_category.id, album_category.parent_id, album_category.level, path_name,CONCAT('/album/list/',album_category.path_name) as page_url, 'album' as type, trans.category_name as name")
            ->from('album_category')
            ->join('album_category_trans as trans','album_category.id = trans.category_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();                   

        return $res;
    }
    public function get_album_detailed_map($status='1',$lang='tw'){

        $res =$this->db->select("album_list.id, path_name, map.category_id as parent_id, (map.level) + 1 as level, CONCAT('/album/detailed/',album_list.path_name) as page_url, 'album' as type, trans.title as name")
            ->from('album_list')
            ->join('album_list_trans as trans','album_list.id = trans.album_id')
            ->join('album_category_map as map', 'album_list.id = map.album_id')
            ->join(
                'album_category_map as max_map',
                'map.album_id = max_map.album_id AND map.level < max_map.level',
                'left'
            )
            ->where('max_map.level IS NULL')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('album_list.sort_id','ASC')
        ->get()->result_array();

        // 未掛 album_category_map 仍可有內頁／SEO（同 get_product_detailed_map）
        $this->db->select("album_list.id, album_list.path_name, 0 as parent_id, 1 as level, CONCAT('/album/detailed/', album_list.path_name) as page_url, 'album' as type, trans.title as name")
            ->from('album_list')
            ->join('album_list_trans as trans', 'album_list.id = trans.album_id')
            ->join('album_category_map as map_any', 'album_list.id = map_any.album_id', 'left')
            ->where('map_any.album_id IS NULL', null, false)
            ->where('trans.language_code', $lang);
        if ($status != 'all') {
            $this->db->where('album_list.status', $status);
        }
        $res2 = $this->db->order_by('album_list.sort_id', 'ASC')->get()->result_array();

        return array_merge($res, $res2);
    }
    public function get_video_list_map($status='1',$lang='tw'){

        $res =$this->db->select("video_category.id, 0 as parent_id, 1 as level, path_name,CONCAT('/video/list/',video_category.path_name) as page_url, 'video' as type, trans.category_name as name")
            ->from('video_category')
            ->join('video_category_trans as trans','video_category.id = trans.category_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();       


        return $res;
    }
    public function get_video_detailed_map($status='1',$lang='tw'){

        $res =$this->db->select("video_list.id, video_list.category_id as parent_id, 2 as level, path_name,CONCAT('/video/detailed/',video_list.path_name) as page_url, 'video' as type, 'video' as type, trans.title as name")
            ->from('video_list')
            ->join('video_list_trans as trans','video_list.id = trans.video_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();       

        return $res;
    }
    public function get_faq_list_map($status='1',$lang='tw'){

        $res =$this->db->select("faq_category.id, 0 as parent_id, 1 as level, path_name,CONCAT('/faq/list/',faq_category.path_name) as page_url, 'faq' as type, trans.category_name as name")
            ->from('faq_category')
            ->join('faq_category_trans as trans','faq_category.id = trans.category_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();       


        return $res;
    }
    public function get_faq_detailed_map($status='1',$lang='tw'){

        $res =$this->db->select("faq.id, faq.category_id as parent_id, 2 as level, path_name,CONCAT('/faq/detailed/',faq.path_name) as page_url, 'faq' as type, 'faq' as type, trans.title as name")
            ->from('faq')
            ->join('faq_trans as trans','faq.id = trans.faq_id')
            ->where('language_code', $lang);


        if($status!='all'){
            $res= $res->where('status',$status);
        } 
        $res= $res->order_by('sort_id','ASC')
        ->get()->result_array();       

        return $res;
    }


    /* 取得目前的前台urls
    * @param	string	$status				篩選資料預設狀態, 預設all:全部, 1:只取個別資料表status=1
    * @param	string	$type				整理回傳資料結構, 預設扁平單層結構, tree:槽狀階層結構
    * @return	array   
    */
    public function get_website_urls($status='all',$type=''){

        $product_list_defalut[]= array(
            'id' => 0,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/product/list',
            'type' => 'product',
            'name' => '產品列表'
        );
        $product_list_all= $this->get_product_list_map($status);        
        $product_detailed_all= $this->get_product_detailed_map($status); 

        $news_list_defalut[]= array(
            'id' => 0,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/news/list',
            'type' => 'news',
            'name' => '消息列表'
        );
        $news_list_all= $this->get_news_list_map($status);
        $news_detailed_all= $this->get_news_detailed_map($status);

        $tech_list_all= $this->get_tech_list_map($status);        

        $article_list_defalut[]= array(
            'id' => 0,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/article/list',
            'type' => 'article',
            'name' => '文章列表'
        );
        $article_list_all= $this->get_article_list_map($status);        
        $article_detailed_all= $this->get_article_detailed_map($status);   

        $album_list_defalut[]= array(
            'id' => 0,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/album/list',
            'type' => 'album',
            'name' => '相簿列表'
        );
        $album_list_all= $this->get_album_list_map($status);        
        $album_detailed_all= $this->get_album_detailed_map($status);   

        $video_list_defalut[]= array(
            'id' => 0,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/video/list',
            'type' => 'video',
            'name' => '影片列表'
        );
        $video_list_all= $this->get_video_list_map($status);
        $video_detailed_all= $this->get_video_detailed_map($status);
        $faq_list_defalut[]= array(
            'id' => 0,
            'path_name' => '',
            'page_url' => '/faq/list',
            'type' => 'faq',
            'name' => '常見問題列表'
        );        
        $faq_list_all= $this->website_model->get_faq_list_map($status);
        $faq_detailed_all= $this->website_model->get_faq_detailed_map($status);

        $other_pages[] = array(
            'id' => 0,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/website/index',
            'type' => 'others',
            'name' => '首頁'
        );
        $other_pages[] = array(
            'id' => 1,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/about',
            'type' => 'others',
            'name' => '關於頁面'
        );
        $other_pages[] = array(
            'id' => 2,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/website/cart_list',
            'type' => 'others',
            'name' => '諮詢/詢價 頁面'
        );
        $other_pages[] = array(
            'id' => 3,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/contact',
            'type' => 'others',
            'name' => '聯絡 頁面'
        );
        $other_pages[] = array(
            'id' => 4,
            'parent_id' => '',
            'level' => 0,
            'path_name' => '',
            'page_url' => '/website/privacy_policy',
            'type' => 'others',
            'name' => '隱私權頁面'
        );

        $res = array_merge(
            $product_list_defalut,
            $product_list_all,
            $product_detailed_all,
            $news_list_defalut,
            $news_list_all,
            $news_detailed_all,
            $tech_list_all,
            $article_list_defalut,
            $article_list_all,
            $article_detailed_all,
            $album_list_defalut,
            $album_list_all,
            $album_detailed_all,
            $video_list_defalut,
            $video_list_all,
            $video_detailed_all,

            $faq_list_defalut, 
            $faq_list_all,
            $faq_detailed_all,     

            $other_pages
        );

        // 如果是階層樹形結構, 則整理成階層結構
        if($type=='tree'){
            $return_data = $this->buildTreeByLevel($res);
        } else{
            foreach($res as $page){
                $return_data[$page['page_url']] = $page;
            }
        }
        return $return_data;
    }
    public function buildTreeByLevel($data) {
        // 1. 按 type 分組
        $groupedByType = [];
        foreach ($data as $item) {
            $groupedByType[$item['type']][] = $item;
        }
    
        $result = [];
    
        // 2. 遍歷每個分組，按 type 處理
        foreach ($groupedByType as $type => $items) {
            // 初始化樹狀結構和索引
            $tree = [];
            $indexed = [];
    
            // 3. 遍歷所有節點
            foreach ($items as $node) {
                // 如果節點缺少必要的 id 或 parent_id，跳過
                if (!isset($node['id']) || !isset($node['parent_id'])) {
                    continue;
                }
    
                // 為每個節點生成唯一的 unique_key，包括 type
                $node['unique_key'] = $node['type'] . '_' . $node['id'] . '_' . $node['level'];
    
                // 初始化索引
                $indexed[$node['unique_key']] = $node;
    
                // 如果是最上層節點（parent_id 為空或 level=0），加入樹
                if ($node['level'] == 0) {
                    $tree[] = &$indexed[$node['unique_key']];
                    continue;
                }
                // 為 parent_id 找到對應的 unique_key
                $parentUniqueKey = $node['type'] . '_' . $node['parent_id'] . '_' . ($node['level'] - 1);
    
                // 如果父節點不存在或節點自引用，跳過
                if (!isset($indexed[$parentUniqueKey]) || $node['unique_key'] === $parentUniqueKey) {
                    continue;
                }
                // 將節點加入父節點的 children 中
                if (!isset($indexed[$parentUniqueKey]['children'])) {
                    $indexed[$parentUniqueKey]['children'] = []; // 僅在需要時初始化 children
                }
                $indexed[$parentUniqueKey]['children'][$node['unique_key']] = &$indexed[$node['unique_key']];
            }
    
            // 將整理好的樹狀結構加入結果
            $result[$type] = $tree;
        }
    
        return $result;
    }

    /* 同步pages資料表與前台urls
    * @param	string	$pages_records		    pages表紀錄的url資料
    * @param	string	$all_urls				目前的前台的所有urls
    * @return	array   
    */
    public function sync_pages_with_urls($pages_records=[], $all_urls=[], $always_public_pages=[])
    {        
        $page_list=[]; $page_data=[];
        foreach($pages_records as $url){
            // 如果pages紀錄的url不存在於既有url前台頁則移除
            if(!isset($all_urls[$url['page_url']])){
                $res= $this->db->where('id', $url['id'])->delete('pages');
                continue;
            }
            // 建立頁面索引陣列, 用於比對pages資料表
            $page_list[$url['page_url']] = true;
            $current_page_url = $url['page_url'];
            $current_page_data = $all_urls[$url['page_url']];

            // 強制公開必須公開的頁面
            if (in_array($current_page_url, $always_public_pages)) {
                $url['is_public'] = 1; // 強制公開
            }

            // 整併資料
            $append_data = array(
                'id' => $all_urls[$url['page_url']]['id'], // 建立資料樹型結構的來源資料PK
                'page_id' => $url['id'], // pages 資料表的id
                'parent_id' => $current_page_data['parent_id'],
                'level' => $current_page_data['level'],
                'type' => $current_page_data['type']
            );
            $page_data[$current_page_url]= muki_data_arrange($url,$append_data,[]);
        }

        foreach($all_urls as $url){
            // 如果既有url前台頁不存在於pages紀錄的url則新增
            if (!isset($page_list[$url['page_url']])) {

                $current_page_url = $url['page_url'];

                $input_data = array(
                    'name' => isset($url['name'])? $url['name']: '',
                    'page_url' => $current_page_url,
                    'is_public' => in_array($current_page_url, $always_public_pages) ? 1 : -1, // 預設是否公開 
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s'),
                    'modifier' => $_SESSION['admin_info']['account']
                );
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );

                $res = $this->common->command('insert','pages',$data);

                // 整併資料
                $append_data = array(
                    'id' => $url['id'], // 建立資料樹型結構的來源資料PK
                    'page_id' => $res['value'], // pages 資料表的id
                    'parent_id' => $url['parent_id'],
                    'level' => $url['level'],
                    'type' => $url['type']
                );                
                $page_data[$current_page_url]= muki_data_arrange($input_data, $append_data,[]);
            } 
        }
        return $page_data;
    }

    public function sync_is_public_status($data, $is_backend = false) {
        // 建立 id 索引，使用 type、id 和 level 作為唯一鍵
        $idIndex = [];
        foreach ($data as &$item) {
            $uniqueKey = "{$item['type']}_{$item['id']}_{$item['level']}";
            $idIndex[$uniqueKey] = &$item;
        }
        // 遞迴繼承 is_public
        foreach ($data as &$item) {
            if ($item['is_public'] == -1) {
                $item['is_public'] = $this->inherit_is_public($item, $idIndex);

                // 如果是後台操作，才更新資料庫
                if ($is_backend) {
                    $this->db->where('id', $item['page_id'])
                        ->update('pages', ['is_public' => $item['is_public']]);
                }
            }
        }
        return $data;
    }
    
    function inherit_is_public($node, &$idIndex) {
        // 如果節點的 is_public 已經有值，直接返回
        if ($node['is_public'] != -1) {
            return $node['is_public'];
        }
    
        // 找到父節點
        $parentId = $node['parent_id'];
        $parentLevel = $node['level'] - 1; // 父節點的 level 減 1
        $parentKey = "{$node['type']}_{$parentId}_{$parentLevel}";
    
        if ($parentId != null && isset($idIndex[$parentKey])) {
            $parent = $idIndex[$parentKey];
            // 遞迴繼承父節點的 is_public
            return $this->inherit_is_public($parent, $idIndex);
        }
    
        // 如果沒有父節點，保持 is_public 為 -1
        return -1;
    }    

    // 查詢頁面權限
    public function get_page_permissions($member_category_id = null) {
        // 初始化權限資料陣列
        $permissions = [
            'is_public' => [], // 存放公開頁面的 URL
            'member_access' => [] // 存放會員授權頁面的 URL
        ];
    
        // Step 1: 查詢公開頁面
        $publicPages = $this->db->select('page_url')
            ->from('pages')
            ->where('is_public', 1)
            ->where('status', 1)
            ->get()
            ->result_array();
    
        foreach ($publicPages as $page) {
            $permissions['is_public'][$page['page_url']] = true; // 標記為公開頁面
        }
    
        // Step 2: 如果有登入，查詢該會員分類的授權頁面
        if ($member_category_id !== null) {
            $memberPermissions = $this->db->select('p.page_url')
                ->from('page_permissions pp')
                ->join('pages p', 'pp.page_id = p.id')
                ->where('pp.member_category_id', $member_category_id)
                ->where('p.status', 1)
                ->get()
                ->result_array();
    
            foreach ($memberPermissions as $permission) {
                $url = $permission['page_url'];
    
                // 如果該頁面不在公開頁面列表中，則加入會員授權列表
                if (!isset($permissions['is_public'][$url])) {
                    $permissions['member_access'][$url] = true; // 標記為會員授權頁面
                }
            }
        }

        // 取得權限相關更新資料, 生成版本戳記（使用 md5）
        $pages_last_modify = $this->common->get_data_f1('max(modify_time)','pages');
        $permissions_last_modify = $this->common->get_data_f1('max(modify_time)','page_permissions');
        $members_current_category = $member_category_id;    
        // 將這三個值組合成一個字串
        $version_data = $pages_last_modify . '|' . $permissions_last_modify . '|' . $members_current_category;
        // 生成版本戳記（使用 md5）
        $version_stamp = md5($version_data);

        $permissions['version_stamp'] = $version_stamp;

        return $permissions; // 回傳權限陣列
    }
    
    



//SEO------------------------------------------------------------------------------------------------------

    public function get_seo_list($url='',$lang=''){
		
        // 同步$url規格
        if (strlen($url) > 1){
            // url格式 
            if($url[0] === '/' && $url[strlen($url) - 1] === '/'){
                $url_simple = substr($url, 1);
                $url_simple = substr($url_simple, 0, -1);

                $url_start_w_slash = '/'.$url_simple;
                $url_end_w_slash = $url_simple.'/';
                $url_both_w_slash = '/'.$url_simple.'/';

            } elseif($url[0] === '/' && $url[strlen($url) - 1] != '/'){
                $url_simple = substr($url, 1);

                $url_start_w_slash = '/'.$url_simple;
                $url_end_w_slash = $url_simple.'/';
                $url_both_w_slash = '/'.$url_simple.'/';
            } elseif($url[0] !== '/' && $url[strlen($url) - 1] === '/'){
                $url_simple = substr($url, 0, -1);
                
                $url_start_w_slash = '/'.$url_simple;
                $url_end_w_slash = $url_simple.'/';
                $url_both_w_slash = '/'.$url_simple.'/';
            } else{
                $url_simple = $url;
                
                $url_start_w_slash = '/'.$url_simple;
                $url_end_w_slash = $url_simple.'/';
                $url_both_w_slash = '/'.$url_simple.'/';
            }
        } 
        
        $res= $this->db->select('*')->from('seo');

		if($lang!=''){
			$res= $res->where('language_code', $lang);
		}

		$res= $res->where_in('url', [$url_simple,$url_start_w_slash,$url_end_w_slash,$url_both_w_slash]);
        $res= $res->where('status > 0');
        $res= $res->limit(1)->get()->result_array();

        if(isset($res[0])){
            $res= $res[0];
        } else{
            $res='';
        }
        return $res;
    }

    /**
     * SEO資料整理
     *
     * @param    array     $seo_data        系統全域預設,SEO參數(title,meta_title,description,keyword,og_image)
     * @param    array     $own_pages_seo   本身頁面自定義SEO
     * @param    array     $page_info       個別列表頁/資料頁對應頁面預設資料(title,meta_title,description,keyword)
     * @return   array     $return_data     回傳處理過的SEO陣列
     */
    public function arrange_seo_data($seo_data=array(), $own_pages_seo=array(), $page_info=array())
    {
        // 預設資料為全域SEO
        $return_data = $seo_data;

        // 如果沒有自定義SEO才用全域SEO串接對應頁面預設資料
        foreach($seo_data as $key => $value)
        {
            // 如果有自定義SEO則保留自定義SEO
            if(isset($own_pages_seo[$key]) && !empty($own_pages_seo[$key])){
                $return_data[$key] = strip_tags($own_pages_seo[$key]);
                continue;
            }

            // 如果對應頁面預設資料有內容就用全域SEO串接對應頁面預設資料
            if(isset($page_info[$key]) && !empty($page_info[$key])){
                // key是圖片則用替換的而不串接
                if($key=='og_image'){
                    $return_data[$key] = $page_info[$key];
                } else{
                    $return_data[$key] = strip_tags($page_info[$key]) . '|' . strip_tags($value);
                }
            }
        }
        return $return_data;
    }



    /** 匯入範例資料
        $input_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> 'https://www.google.com.tw/', 'name'=> '首頁'],
                ['position'=> 2, '@id'=> 'https://www.google.com.tw/', 'name'=> '次頁'],
            ) 
        );

        $input_data['LocalBusiness'] = array(
            'address' => '148 W 51st St Suit 42 Unit 7',
            'name' => 'App Store',
            "legalName"=> "XX塑膠",
            'image'=> "https://www.google.com.tw/",
            "description"=> "XX塑膠多年來專注在塑膠射出、射出成型相關技術設計研發及模具製造，在塑膠模具開發、射出成型、塑膠射出成型代工和零組件裝配的領域有豐富經驗，從專業團隊、完整生產線到優質機器設備一應俱全，為您提供塑膠射出成型最高品質的服務及產品，是值得信賴的塑膠成型相關服務製造商。",
            "telephone"=> "886-2-85213611-3",
            "faxNumber"=> "886-2-85215004",
            "email"=> "chenbinfong@yeawen.com.tw"
        );

        $input_data['Organization'] = array(
            "url"=> "https://www.example.com",
            "logo"=> "https://www.example.com/images/logo.png"
        );

        $input_data['Article'] = array(
            "headline"=> "What is Ethernet over Coax? EoC Helps Upgrade CCTV Systems",
            "image"=> "https://global-uploads.webflow.com/635af36ee3bc1b67e4897341/635af36fe3bc1bbcdb898967_0.webp",
            "datePublished"=> "Dec 29, 2022",
            // "dateModified"=> "Dec 23, 2022",
            "author"=> array(
                "name"=> "Smart Cabling & Transmission Corp.",
                "url"=> "https://www.sct.com.tw/"
            )    
        );
    */

    public function generate_structured_data($type='', $data=array()){

        $is_valid = false;
        $status_code = 0;

        switch($type){
            case 'BreadcrumbList':
                // 驗證整體itemListElement的資料
                if(!isset($data['BreadcrumbList']['itemListElement']) OR count($data['BreadcrumbList']['itemListElement'])<1 ){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! Can't find ItemListElement data!";
                    break;                
                }

                // 驗證 ListItem陣列內的資料
                $index= 1; // ListItem Position 數值
                foreach($data['BreadcrumbList']['itemListElement'] as $key => $item){
                    // 輸入的ListItem缺乏必要欄位
                    if(!isset($item['position']) OR !isset($item['@id']) OR !isset($item['name'])){
                        $status_code = -500;
                        $status_str = "Missing data! Unable to find {$type} ListItem properties(position | @id | name).";
                        break;                           
                    }
                    // 輸入的ListItem必要欄位缺乏數值
                    if(empty($item['position']) OR empty($item['@id']) OR empty($item['name'])){
                        $status_code = -500;
                        $status_str = "Missing data! Unable to find the value of {$type} ListItem properties(position | @id | name).";                           
                        break;                           
                    }
                    // 輸入的ListItem Position欄位格式錯誤
                    if(!is_int($item['position']) OR $item['position']!== $index){
                        $status_code = -510;
                        $status_str = "Data format error! Mismatched ListItem position properties. (Integer, 1 to n)";                           
                        break;                           
                    }
                    // 輸入的ListItem @id欄位URL格式錯誤
                    if(filter_var($item['@id'], FILTER_VALIDATE_URL) === false){
                        $status_code = -520;
                        $status_str = "Data format error! Url(@id) format error!";                           
                        break; 
                    }

                    $itemListElement[] = [
                        "@type"=> "ListItem",
                        "position"=> $item['position'],
                        "item"=> [
                            "@id" => $item['@id'],
                            "name" => $item['name']
                        ]                        
                    ]; 
                    $index++;
                }

                $is_valid = $status_code<0 ? false: true;

                if($is_valid){
                    $ori_data = [
                        "@context"=> "https://schema.org",
                        "@type"=> "BreadcrumbList",
                        "itemListElement"=> $itemListElement
                    ];
                    $structured_data = json_encode((object)$ori_data, JSON_UNESCAPED_UNICODE);
                }

                break;

            case 'LocalBusiness':

                // 驗證整體 LocalBusiness 的資料
                if(!isset($data['LocalBusiness'])){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! Can't find LocalBusiness data!";
                    break;                
                }

                // 必填: address, name(商家名稱)
                // 選填: url(地點的完整網址),legalName(公司正式名稱),description,image,telephone,faxNumber,email
                $required_column = array('address','name');
                $optional_column = array('legalName','description','image','telephone','faxNumber','email');

                // 輸入的 LocalBusiness 缺乏必要欄位
                if(!isset($data['LocalBusiness']['address']) OR !isset($data['LocalBusiness']['name']) ){
                    $status_code = -500;
                    $status_str = "Missing data! Unable to find {$type} ListItem required properties(address | name).";                           
                }

                foreach($data['LocalBusiness'] as $key => $item){

                    // 輸入的 LocalBusiness 必要欄位缺乏數值
                    if(in_array($key, $required_column) AND empty($item)){
                        $status_code = -500;
                        $status_str = "Missing data! Unable to find the value of {$type} ListItem properties(address | name).";                           
                        break;                           
                    }

                    // 整理選填欄位, 有值才存入
                    if(in_array($key, $optional_column) AND !empty($item)){
                        // 圖片URL驗證
                        if($key==='image' AND filter_var($item, FILTER_VALIDATE_URL) === false){
                            $status_code = -520;
                            $status_str = "Data format error! Image url format error!";                           
                            break; 
                        }
                        //EMAIL驗證
                        if($key==='email' AND filter_var($item, FILTER_SANITIZE_EMAIL) === false){
                            $status_code = -520;
                            $status_str = "Data format error! EMAIL format error!";                           
                            break; 
                        }
                        $optional_data[$key] = $item;                                                  
                    }                    
                }

                $is_valid = $status_code<0 ? false: true;
                if($is_valid){
                    $ori_data = [
                        "@context"=> "https://schema.org",
                        "@type"=> "Store",
                        "name"=> $data['LocalBusiness']['name'],
                        "address"=> [
                            "@type"=> "PostalAddress",
                            "streetAddress"=> $data['LocalBusiness']['address']
                        ]
                    ];

                    if(!empty($optional_data)){
                        $ori_data = array_merge($ori_data,$optional_data);
                    }

                    $structured_data = json_encode((object)$ori_data, JSON_UNESCAPED_UNICODE);
                }

                break;

            case 'Organization':

                // 驗證整體 Organization 的資料
                if(!isset($data['Organization'])){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! Can't find Organization data!";
                    break;                
                }
                // 輸入的 Organization 缺乏必要欄位
                if(!isset($data['Organization']['url']) OR !isset($data['Organization']['logo']) ){
                    $status_code = -500;
                    $status_str = "Missing data! Unable to find {$type} ListItem required properties(address | name).";                           
                }

                // 必填: url(網站網址), logo(商家圖示標誌url)
                // 選填: url(地點的完整網址),legalName(公司正式名稱),description,


                // "@context": "https://schema.org",
                // "@type": "Organization",
                // "url": "https://www.example.com",
                // "logo": "https://www.example.com/images/logo.png"

                // "logo": {
                //     "@type": "ImageObject",
                //     "url": "https://www.yeawen.com.tw/assets/images/logo.png"
                // },                    
                // "url": "https://www.yeawen.com.tw/",

                foreach($data['Organization'] as $key => $item){
                    if(empty($item)){
                        $status_code = -500;
                        $status_str = "Missing data! Unable to find the value of {$type} ListItem properties(address | name).";                           
                        break;                           
                    }

                    if(filter_var($item, FILTER_VALIDATE_URL) === false){
                        $status_code = -520;
                        $status_str = "Data format error! Organization {$key} url format error!";                           
                        break; 
                    }
                }

                $is_valid = $status_code<0 ? false: true;

                if($is_valid){
                    $ori_data = [
                        "@context"=> "https://schema.org",
                        "@type"=> "Organization",
                        "url"=> $data['Organization']["url"],
                        "logo"=> $data['Organization']["logo"]
                    ];
                    $structured_data = json_encode((object)$ori_data, JSON_UNESCAPED_UNICODE);
                }

                break;

            case 'Article':

                // 驗證整體 Organization 的資料
                if(!isset($data['Article'])){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! Can't find Article data!";
                    break;                
                }

                
                // 選填: author,dateModified,datePublished,headline(文章標題),image(文章圖片陣列)
                $optional_column = array('author','dateModified','datePublished','headline','image');

                foreach($data['Article'] as $key => $item){

                    // 整理選填欄位, 有值才存入
                    if(in_array($key, $optional_column) AND !empty($item)){
                        // 圖片URL驗證
                        if($key==='image'){
                            $img_url_valid = true;

                            if(is_array($item)){
                                foreach($item as $val){
                                    if(filter_var($val, FILTER_VALIDATE_URL) === false){
                                        $img_url_valid = false;
                                    }
                                }
                            } else{
                                if(filter_var($item, FILTER_VALIDATE_URL) === false){
                                    $img_url_valid = false;
                                }
                            }

                            if(!$img_url_valid){
                                $status_code = -520;
                                $status_str = "Data format error! Image url format error!";                           
                                break; 
                            }

                        }

                        if($key==='author'){
                            if(!isset($item['name']) OR !isset($item['url'])){
                                $status_code = -500;
                                $status_str = "Missing data! Unable to find {$type} author properties(url | name).";                           
                                break;      
                            }
                            // 輸入的 author 缺乏欄位值
                            if(empty($item['name']) OR empty($item['url']) ){
                                $status_code = -500;
                                $status_str = "Missing data! Unable to find the value of {$type}  properties(url | name).";                           
                                break;                           
                            }

                            if(filter_var($item['url'], FILTER_VALIDATE_URL) === false){
                                $status_code = -520;
                                $status_str = "Data format error! Url format error!";                           
                                break; 
                            }
                            $item['@type'] = "Organization";
                        }


                        $optional_data[$key] = $item;                                                  
                    }                    
                }

                $is_valid = $status_code<0 ? false: true;

                if($is_valid){
                    $ori_data = [
                        "@context"=> "https://schema.org",
                        "@type"=> "Article"                      
                    ];

                    if(!empty($optional_data)){
                        $ori_data = array_merge($ori_data,$optional_data);
                    }

                    $structured_data = json_encode((object)$ori_data, JSON_UNESCAPED_UNICODE);
                }

                break;

            case 'FAQPage':

                // 驗證整體 FAQPage 的資料
                if(!isset($data['FAQPage']) || empty($data['FAQPage']) || !is_array($data['FAQPage'])){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! Can't find {$type} data!";
                    break;                
                }

                foreach($data['FAQPage'] as $key => $item ){
                    if(!isset($item['Question']) || empty($item['Question']) || !isset($item['Answer']) || empty($item['Answer']) ){
                        continue;
                    }
                    $faq_list[] = [
                        "@type"=> "Question",
                        "name"=> $item['Question'],
                        "acceptedAnswer"=> [
                            "@type"=> "Answer",
                            "text"=> $item['Answer']
                        ]
                    ];
                }
                if(!isset($faq_list)){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! The {$type} data structure error!";
                    break;                
                }

                $is_valid = $status_code<0 ? false: true;

                if($is_valid){
                    $ori_data = [
                        "@context"=> "https://schema.org",
                        "@type"=> "FAQPage",
                        "mainEntity"=> $faq_list
                    ];
                    $structured_data = json_encode((object)$ori_data, JSON_UNESCAPED_UNICODE);
                }
                break;

            case 'VideoObject':
                // 驗證整體 FAQPage 的資料
                if(!isset($data) || empty($data) || !is_array($data)){
                    $status_code = -400;
                    $status_str = "The {$type} data imported failed! Can't find {$type} data!";
                    break;                
                }

                foreach($data as $key => $item ){
                    if(empty($item['name']) || empty($item['thumbnailUrl']) || empty($item['uploadDate']) ){
                        continue;
                    }
                    $optional_column = array('description','embedUrl');

                    foreach($item as $col => $val){
                        if(in_array($col, $optional_column) AND !empty($val)){
                            $optional_data[$col] = $val;
                        }
                    }






                    $ori_data = [
                        "@context"=> "https://schema.org",
                        "@type"=> "VideoObject",
                        "name"=> $item['name'],
                        "uploadDate"=> $item['uploadDate'],
                        "thumbnailUrl"=> $item['thumbnailUrl']
                    ];
                    if(!empty($optional_data)){
                        $ori_data = array_merge($ori_data,$optional_data);
                    }

                    $structured_data_array[] = json_encode((object)$ori_data, JSON_UNESCAPED_UNICODE);

                }
                $structured_data='';
                foreach($structured_data_array as $data2){
                    if($structured_data==''){
                        $structured_data.= $data2;
                    } else{
                        $structured_data.= ','.$data2;
                    }
                }
                $structured_data = "<script type='application/ld+json'>[".$structured_data.']</script>';

                $is_valid = $status_code<0 ? false: true;
                break;


            default:
                $result_data['status_code'] = -400;
                $result_data['status_str'] = 'The data type was not imported!';
                $result_data['structured_data'] = array();

                return $result_data;
        }

        if($is_valid){
            $result_data['status_code'] = 200;
            $result_data['status_str'] = "The {$type} data imported successfully!";
            $result_data['structured_data'] = $structured_data;                    
        } else{
            $result_data['status_code'] = $status_code;
            $result_data['status_str'] = $status_str;
            $result_data['structured_data'] = array();  
        }

        return $result_data;
    }

    public function arrange_structured_data($data=array()){
        $result_data = "";
        foreach($data as $key => $item){
            if($item['status_code']>0 AND !empty($item['structured_data'])){
                if($result_data==""){
                    $result_data= $item['structured_data'];
                } else{
                    $result_data.= ",".$item['structured_data'];
                }
            }
        }
        return $result_data;
    }



//banner---------------------------------------------------------------------------------------------------
    //新聞分類
    //新聞分類
    public function get_banner_list($type='all', $language_code='')
    {
        //取得banner類型
        $result_data=array();
        $filter_data = array(1);


        // 查詢是否有指定頁面banner
        $uri_encode = $_SERVER['REQUEST_URI'];
        $uri_decode = urldecode($_SERVER['REQUEST_URI']);

        $sql = "SELECT * FROM inbanner_list WHERE `status` > 0 AND ( page_url = ? OR page_url = ? ) ";
        $filter_data = array($uri_encode,$uri_decode);
        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');

        // 有指定頁面banner則使用指定的
        if($res['num_rows']>0){
            $result_data['banner'] = $res['result_data'];
            return $result_data;
        }

        //首頁輪播圖
        if($type=='home'){
            //圖片橫幅
            $sql = "SELECT * FROM banner_list WHERE `status` > 0 AND language_code = '{$language_code}' ";
            // 加上 type
            $sql .= " AND `type`='{$type}'";
            $sql .= " ORDER BY sort_id ASC ";

            $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');

            if ($res['num_rows'] > 0) {
                $result_data['banner'] = $res['result_data'];
            }
            else{
                // 取得type=all 所有頁面皆適用的banner
                $sql = "SELECT * FROM banner_list WHERE `status` > 0 AND language_code = '{$language_code}' ";
                $sql .= "ORDER BY sort_id ASC ";
                $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');
                            // muki_printr($sql);
            // muki_printr($res);exit;
                if ($res['num_rows'] > 0) {
                    $result_data['banner'] = $res['result_data'];
                }
            }
        }else{
                        //圖片橫幅
            $sql = "SELECT * FROM banner_list WHERE `status` > 0 AND language_code = '{$language_code}' ";
            // 加上 type
            $sql .= " AND `type`='{$type}'";
            $sql .= " ORDER BY sort_id ASC ";
                      
            $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');


            if ($res['num_rows'] > 0) {
                $result_data['banner'] = $res['result_data'];
            }else{
                // 取得type=default 的預設所有頁面皆適用banner
                $sql = "SELECT * FROM banner_list WHERE `status` > 0 ";
                 $sql .= " AND `type`='default'";
                $sql .= "ORDER BY sort_id ASC ";
                $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');
                            // muki_printr($sql);
            // muki_printr($res);exit;
                if ($res['num_rows'] > 0) {
                    $result_data['banner'] = $res['result_data'];
                }
            }
        }



        // else if($banner_type == 2){
        //     //圖片橫幅
        //     $sql = "SELECT * FROM banner_video WHERE banner_type = 2 AND id = 1 ";
        //     $filter_data = array();
        //     $res = $this->common->get_data($sql, $filter_data, 'SINGLE');


        //     if ($res['num_rows'] > 0) {
        //         $result_data['banner'] = $res['result_data'];
        //     }
        // }
        return $result_data;
    }

//上/下方選單導覽列------------------------------------------------------------------------------------------

    public function get_navbar_list($language_code='tw', $type='')
    {

        $table_name="navbar_list";
          
        //選單列
        $sql = "SELECT * FROM {$table_name} WHERE `status` > 0 AND language_code = ? ";
        if($type!=''){
             $sql.=" AND type = ? ";
            $filter_data = array($language_code, $type);
        }else{
            $filter_data = array($language_code);
        }
        $sql .= "ORDER BY sort_id ASC ";        

        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');

        // 如果沒有資料就跳出
        if ($res['num_rows'] <1) {
            $result_data='';
            return $result_data;
        } else{
            $res = $res['result_data'];
            $result_data= $res;

        }



        foreach($res as $key => $val){
            // 子選單選項為 無/自訂, 或是選單頁面類型為單一頁面 則跳出
            if($val['sub_nav_type']==0 || $val['nav_page_type']=='user_defined' || $val['nav_page_type']=='about' || $val['nav_page_type']=='news' 
                || $val['nav_page_type']=='product' || $val['nav_page_type']=='tech_block' || $val['nav_page_type']=='contact'){

                continue;
            } 
            $filter_data = array();
            $filter_data[] = $language_code;

            // 選單頁面類型
            if($val['nav_page_type']=='news_category'){

                $sql = "SELECT nc.id, CONCAT('/news/list/',nc.path_name) as path_name, nct.category_name FROM news_category as nc
                LEFT JOIN news_category_trans as nct ON nc.id= nct.category_id
                WHERE nct.language_code = ? AND nc.status > 0 ";

                if($val['root_category_id']!=0){
                    $sql .= " AND id = ?";
                    $filter_data[] = $val['root_category_id'];
                }

                $temp_data = $this->common->get_data($sql, $filter_data);


                $result_data[$key]['sub_nav'][1] = $temp_data['result_data'];


            } elseif($val['nav_page_type']=='product_category'){
                if($val['sub_nav_type']==1){
                    // 單層
                    $sql = "SELECT pc.id, CONCAT('/product/list/',pc.path_name) as path_name, pct.category_name FROM product_category as pc
                    LEFT JOIN product_category_trans as pct ON pc.id= pct.category_id
                    WHERE pct.language_code = ? AND pc.parent_id = ? AND pc.status > 0 ";

                    $filter_data[] = $val['root_category_id'];
                    $temp_data = $this->common->get_data($sql, $filter_data);
                    if($temp_data['result_data']!=''){
                        $result_data[$key]['sub_nav'][1] = $temp_data['result_data'];
                    }

                } elseif($val['sub_nav_type']==9){
                    // 多層
                    $pro_nav_list = $this->get_product_navbar_list($language_code);

                    if($val['root_category_id']==0){

                        foreach($pro_nav_list['map_data'] as $level => $item){

                            if($level==1){
                                $result_data[$key]['sub_nav'][$level][$val['root_category_id']] = $item;
                            } else{
                                $result_data[$key]['sub_nav'][$level] = $item;

                            }

                        }


                    } else{
                        $root_level = $this->common->get_data_f1('level','product_category','id= ? ',$val['root_category_id']);

                        foreach($pro_nav_list['map_data'] as $level => $item){
                            if($level>$root_level){

                                $sub_nav_level = $level-$root_level;
                                $result_data[$key]['sub_nav'][$sub_nav_level] = $item;

                            }
                        }
                    }
                }




            } elseif($val['nav_page_type']=='tech_list'){
                $sql = "SELECT tag.id, CONCAT('/support/resources/', tag.id) as path_name, tag_trans.title as category_name FROM tech_tag as tag
                LEFT JOIN tech_tag_trans as tag_trans ON tag.id= tag_trans.tag_id
                WHERE tag_trans.language_code = ? AND tag.status > 0 ";

                $temp_data = $this->common->get_data($sql, $filter_data);



                if($temp_data['result_data']!=''){
                    // 確認該分類標籤有頁面才顯示
                    $count = 0;
                    foreach($temp_data['result_data'] as $key2 => $val2){
                        $temp_filter = array("%\"".$val2['id']."\"%");
                        $count = $this->common->get_data_f1('count(id)', 'tech_block', 'topic_tags LIKE ? ', $temp_filter);

                        if($count>0){
                            $result_data[$key]['sub_nav'][1][] = $val2;
                        }
                    }
                }


            }

        }





        return $result_data;
    }
    
    public function get_product_navbar_list($language_code='tw')
    {

        // 取得最大分類階層
        $max_level = $this->common->get_data_f1('max(level)', 'product_category', "status>0");

        for($level=1; $level<= $max_level; $level++){
            //取得主分類
            if($level==1){
                $sql = "SELECT DISTINCT pc.id, CONCAT('/product/list/',pc.path_name) as path_name, pc.level, pct.category_name, count(pcm.id) as count_product FROM product_category as pc 
                        LEFT JOIN product_category_trans as pct ON pc.id = pct.category_id AND pct.language_code = ? 
                        LEFT JOIN product_category_map as pcm ON pcm.category_id = pc.id
                        WHERE pc.level = 1 AND pc.status>0 
                        GROUP BY pcm.category_id ORDER BY pc.sort_id";  
                $filter_data = array($language_code);
                $res = $this->common->get_data($sql,$filter_data,"MULTIPLE");
                $res = $res['result_data'];

                foreach($res as $val){
                    //判斷下一層有沒有產品
                    $count_child = $this->common->get_data_f1('count(category_id)','product_category_map','parent_id= ? ', $val['id']);
                    $val['has_child'] = $count_child>0 ? 1: 0;


                    $product_navbar_list['level_group'][$level][]= $val['id'];
                    $product_navbar_list['map_data'][$level][$val['id']]= $val;
                }

            } else{
                $parent_level = $level-1;
                //取得關聯子分類
                foreach($product_navbar_list['level_group'][$parent_level] as $parent_id){
                    $sql = "SELECT DISTINCT pc.id, CONCAT('/product/list/',pc.path_name) as path_name, pc.level, pct.category_name, count(pcm.id) as count_product FROM product_category as pc 
                            LEFT JOIN product_category_trans as pct ON pc.id = pct.category_id AND pct.language_code = ? 
                            LEFT JOIN product_category_map as pcm ON pcm.category_id = pc.id
                            WHERE pc.level = ? AND pc.parent_id = ? AND pc.status>0 
                            GROUP BY pcm.category_id ORDER BY pc.sort_id";  
                    $filter_data = array($language_code, $level, $parent_id);
                    $res = $this->common->get_data($sql,$filter_data,"MULTIPLE");
                    $res = $res['result_data'];     

                    foreach($res as $key => $val){

                        $count_child = $this->common->get_data_f1('count(category_id)','product_category_map','parent_id= ? ', $val['id']);
                        $res[$key]['has_child'] = $count_child>0 ? 1: 0;

                        $product_navbar_list['level_group'][$level][]= $val['id'];
                    }
                    if(!empty($res)){
                        $product_navbar_list['map_data'][$level][$parent_id]= $res;
                    }

                }
            }
        }

        return $product_navbar_list;
    }


    public function get_navbar_menu_items($parent_id = 0, $language_code='tw') {
        $this->db->select('c.id, ct.title, c.level, c.position, c.source_type, c.is_open_another, c.page_url');
        $this->db->from('navbar_category as c');
        $this->db->join('navbar_category_trans as ct', 'c.id = ct.category_id', 'left');
        $this->db->where('c.parent_id', $parent_id);
        $this->db->where('ct.language_code', $language_code);
        $this->db->where('c.status > 0');
        $this->db->order_by('c.sort_id', 'ASC');
        $query = $this->db->get();

        $menu_items = $query->result_array();

        foreach ($menu_items as &$item) {
            $this->db->from('navbar_category');
            $this->db->where('parent_id', $item['id']);
            $this->db->where('status > 0');
            $sub_query = $this->db->get();
    
            $item['has_child'] = $sub_query->num_rows() > 0;
        }
    
        return $menu_items;
    }

    public function get_product_menu_items($parent_id = 0, $language_code='tw') {

        $this->db->select('c.id, c.path_name, c.level, ct.category_name as title');
        $this->db->select("IF(c.path_name IS NULL OR c.path_name = '', '/product/list', CONCAT('/product/list/', c.path_name)) AS page_url", FALSE);
        $this->db->from('product_category as c');
        $this->db->join('product_category_trans as ct', 'c.id = ct.category_id', 'left');
        $this->db->where('c.parent_id', $parent_id);
        $this->db->where('ct.language_code', $language_code);
        $this->db->where('c.status > 0');
        $this->db->order_by('c.sort_id', 'ASC');
        $query = $this->db->get();

        $menu_items = $query->result_array();

        foreach ($menu_items as &$item) {
            $this->db->from('product_category');
            $this->db->where('parent_id', $item['id']);
            $this->db->where('status > 0');
            $sub_query = $this->db->get();
    
            $item['has_child'] = $sub_query->num_rows() > 0;
        }
    
        return $menu_items;
    }
    public function get_product_menu_detailed($category_id = 0, $language_code='tw') {

        $this->db->select("CONCAT('pl_', p.id) AS id, p.path_name, pt.product_name AS title, 0 AS has_child");
        $this->db->select("IF(p.path_name IS NULL OR p.path_name = '', '/product/list', CONCAT('/product/detailed/', p.path_name)) AS page_url", FALSE);

        $this->db->from('product_category_map as pcm');
        $this->db->join('product_list as p', 'pcm.product_id = p.id', 'left');
        $this->db->join('product_list_trans as pt', 'p.id = pt.product_id', 'left');

        $this->db->where('pcm.category_id', $category_id);
        $this->db->where('pt.language_code', $language_code);
        $this->db->where('p.status > 0');
        $this->db->order_by('p.sort_id', 'ASC');
        $query = $this->db->get();
        $menu_items = $query->result_array();
    
        return $menu_items;
    }
    
//首頁推薦---------------------------------------------------------------------------------------------------
    //首頁推薦
    public function get_recommend_list()
    {
        //圖片橫幅
        $sql = "SELECT * FROM recommend_list WHERE `status` > 0 ";
        $filter_data = array();
        $sql .= "ORDER BY sort_id ASC ";
        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');
        if ($res['num_rows'] > 0) {
            $result_data = $res['result_data'];
        }else{
            $result_data='';
        }

        return $result_data;
    }


//公司型錄---------------------------------------------------------------------------------------------------
    /**
     * 取得型錄資料
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
     * @return  array
     */

    public function get_catalog_list_data($search_data, $type = 'MULTIPLE')
    {
        $sql = "SELECT * FROM catalog_list WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== '') {
            $sql .= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }
        $sql.= "ORDER BY catalog_list.sort_id ASC";

        $res = $this->common->get_data($sql, $filter_data, $type);

        //整理資料
        foreach($res['result_data'] as $key => $val){
            // 定義型錄圖片
            $res['result_data'][$key]['pic_src'] = ($val['pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['catalog_pic']}/{$val['pic']}" : '';
        }

        return $res;
    }

//新聞列表---------------------------------------------------------------------------------------------------
    //新聞分類
    public function get_news_category($language_code='tw')
    {
        $table_name="news_category";
        $trans_table="news_category_trans";

        // 顯示資料
        $sql = "SELECT {$table_name}.*, {$trans_table}.category_name FROM {$table_name} 
                    LEFT JOIN {$trans_table} ON {$table_name}.id = {$trans_table}.category_id AND {$trans_table}.language_code = ?
                    WHERE `status` > 0 ";
        $filter_data = array($language_code);
        $sql .= "ORDER BY sort_id ASC ";
        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');

        if ($res['num_rows'] > 0) {
            $result_data = $res['result_data'];
        } else {
            $result_data = '';
        }
        return $result_data;
    }

    //新聞列表
    public function get_news($category_id, $page_variable = array(),$language_code='tw')
    {
        $table_name="news";
        $trans_table="news_trans";
        $category_trans_table="news_category_trans";   
    
        // 顯示資料
        $sql = "SELECT {$trans_table}.*, {$table_name}.*,{$category_trans_table}.category_name
                FROM {$table_name}
                LEFT JOIN {$trans_table} ON {$trans_table}.news_id= {$table_name}.id AND {$trans_table}.language_code= ?
                LEFT JOIN {$category_trans_table} on {$table_name}.category_id = {$category_trans_table}.category_id AND {$category_trans_table}.language_code= ? 
                WHERE {$table_name}.status > 0 AND {$table_name}.category_id = ? ";
        $filter_data = array($language_code, $language_code, $category_id);
        $sql .= "ORDER BY {$table_name}.sort_id ASC ";
        $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        // muki_printr($res);exit;

        return $res;
    }
    //所有新聞列表
    public function get_all_news($page_variable = array(),$language_code= 'tw')
    {
        $table_name="news";
        $trans_table="news_trans";
        $category_trans_table="news_category_trans";   

        // 顯示資料
        $sql = "SELECT {$trans_table}.*,{$table_name}.*,{$category_trans_table}.category_name
                FROM {$table_name}
                LEFT JOIN {$trans_table} ON {$trans_table}.news_id= {$table_name}.id AND {$trans_table}.language_code= ?                
                LEFT JOIN {$category_trans_table} on {$table_name}.category_id = {$category_trans_table}.category_id AND {$category_trans_table}.language_code= ? 
                WHERE {$table_name}.status > 0 ";
        $sql .= "ORDER BY {$table_name}.sort_id ASC ";
        $filter_data = array($language_code, $language_code);        
        $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        // muki_printr($res);exit;

        return $res;
    }
    //新聞列表(首頁)
    public function get_news_index($language_code= 'tw')
    {
        $table_name="news";
        $trans_table="news_trans";
        $category_table="news_category";            
        $category_trans_table="news_category_trans";            

        
        // 顯示資料
        $sql = "SELECT {$trans_table}.*, {$table_name}.*, {$category_trans_table}.category_name
                FROM {$table_name}
                LEFT JOIN {$trans_table} ON {$table_name}.id= {$trans_table}.news_id AND {$trans_table}.language_code= ?
                LEFT JOIN {$category_trans_table} on {$table_name}.category_id = {$category_trans_table}.category_id AND {$category_trans_table}.language_code= ?
                WHERE {$table_name}.status > 0 AND {$table_name}.hot =1 ";
        $filter_data = array($language_code,$language_code);
        $sql .= "ORDER BY {$table_name}.sort_id ASC";
        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');
        // muki_printr($res);exit;

        return $res;
    }

    //新聞列表(詳細資料)
    public function get_news_detailed($search_data,$language_code= 'tw')
    {
        $table_name="news";
        $trans_table="news_trans";
        $category_table="news_category";            
        $category_trans_table="news_category_trans";   

        // 顯示資料
        $sql = "SELECT {$trans_table}.*, {$table_name}.*,{$category_trans_table}.category_name
                FROM {$table_name}
                LEFT JOIN {$trans_table} ON {$trans_table}.news_id= {$table_name}.id AND {$trans_table}.language_code= ?
                LEFT JOIN {$category_trans_table} on {$table_name}.category_id = {$category_trans_table}.category_id AND {$trans_table}.language_code= ?                 
                LEFT JOIN {$category_table} on {$table_name}.category_id = {$category_table}.id
                WHERE {$table_name}.status > 0 ";
        $filter_data = array($language_code,$language_code);

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== ''
        ) {
            $sql .= "AND {$table_name}.id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $sql .= "ORDER BY {$table_name}.sort_id ASC LIMIT 4";
        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');
        // muki_printr($res);exit;

        return $res;
    }

    // 生活 上一筆 下一筆 id
    public function get_news_bedore_after($news_id, $type = 'SINGLE')
    {

        if (isset($news_id)) {
            //上一筆
            $sql = "SELECT news.*,news_category.category_name FROM news LEFT JOIN news_category on news.category_id = news_category.id WHERE news.status = 1 AND news_category.status = 1 AND news.id > ? ORDER BY news.sort_id ASC LIMIT 1";
            $filter_data = array($news_id);

            $before = $this->common->get_data($sql, $filter_data, $type);

            //下一筆
            $sql = "SELECT news.*,news_category.category_name FROM news LEFT JOIN news_category on news.category_id = news_category.id WHERE news.status = 1 AND news_category.status = 1 AND news.id < ? ORDER BY news.sort_id DESC LIMIT 1";
            $filter_data = array($news_id);

            $after = $this->common->get_data($sql, $filter_data, $type);

            $res = array(
                "before" => $before['num_rows'] == 0 ? '' : $before['result_data']['id'],
                "after" => $after['num_rows'] == 0 ? '' : $after['result_data']['id'],
            );
        } else {
            $res = array(
                "before" => '',
                "after" => '',
            );
        }


        return $res;
    }

//公司介紹------------------------------------------------------------------------------------------
    //公司介紹
    public function get_company_list_data($search_data=array(), $type = 'MULTIPLE', $language_code= 'tw')
    {

        $table_name="company_list";
        $trans_table="company_list_trans";

        $sql = "SELECT {$trans_table}.*, {$table_name}.* FROM {$table_name} 
                LEFT JOIN {$trans_table} ON {$table_name}.id= {$trans_table}.company_id AND {$trans_table}.language_code= ?
                WHERE `status` > 0 ";

        $filter_data[] = $language_code;

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== ''
        ) {
            $sql .= "AND {$table_name}.id = ? ";
            $filter_data[] = $search_data['id'];
        }
        // 群組代碼搜尋
        if (isset($search_data['group_code']) and $search_data['group_code'] !== ''
        ) {
            // 篩選json格式內的tags id
            $sql .= "AND {$table_name}.group_code = ? ";
            $filter_data[] = $search_data['group_code'];
        }
        // 分類標籤搜尋
        if (isset($search_data['tag_id']) and $search_data['tag_id'] !== ''
        ) {
            // 篩選json格式內的tags id
            $sql .= "AND {$table_name}.topic_tags LIKE ? ";
            $filter_data[] = "%\"".$search_data['tag_id']."\"%";
        }        
        $sql .= "ORDER BY sort_id ASC";

        $res = $this->common->get_data($sql, $filter_data, $type);
        $group_data = [];

        if ($res['num_rows'] > 0) {
            $res= $res['result_data'];
            if($type=='MULTIPLE'){
                foreach($res as $val){                
                    // 類型視同片列表則撈取列表資料
                    if(!empty($val['type']) && $val['type']=='pic_list'){
                        $sql = "SELECT * FROM company_picture WHERE foreign_id = ? AND language_code = '{$language_code}' AND `status` > 0 
                                ORDER BY company_picture.sort_id ";
                        $filter_data = array($val['id']);
                        $res2 = $this->common->get_data($sql, $filter_data, 'MULTIPLE');

                        $val['pic_list'] = $res2['result_data'];
                    }
                    $result_data[$val['group_code']][$val['code']] = $val;
                }
            } else{
                
                $result_data= $res;
            }

        } else{
            $result_data= [];
        }

        return $result_data;
    }
    public function get_company_list_history($language_code= 'tw')
    {

        $table_name="company_list_history";
        

        $all_tables= $this->db->list_tables();
        if(!in_array($table_name, $all_tables)){
            return array();
        }

        $sql = "SELECT * FROM {$table_name} WHERE status = 1 AND language_code = ? ";

        $filter_data = array($language_code);

        $sql .= "ORDER BY sort_id ASC";

        $res = $this->common->get_data($sql,$filter_data);

        return $res['result_data'];
    }

    public function get_company_list_location($language= 'tw')
    {

        $table_name="company_list_location";
                 
        $sql = "SELECT * FROM {$table_name} WHERE status = 1 AND language_code = ? ";

        $filter_data = array($language_code);

        $sql .= "ORDER BY sort_id ASC";

        $res = $this->common->get_data($sql,$filter_data);

        $final=array();

        foreach ($res['result_data'] as $key =>$val){
            $final[$val['type']][$val['id']]=$val;
        }

        return $final;
    }

    public function get_tech_default_page($type = 'SINGLE',$table_name="tech_list")
    {
        $sql = "SELECT id FROM {$table_name} WHERE status = 1 ";

        $filter_data = array();

        $res = $this->common->get_data($sql, $filter_data, $type);

        if(isset($res['result_data']))
        {
            $res= $res['result_data']['id'];
        } else{
            $res= "";
        }

        return $res;
    }



    public function get_tech_list_data($search_data, $type = 'MULTIPLE',$table_name="tech_list", $language_code='tw')
    {
        $table_name="tech_list";
        $trans_table="tech_list_trans";

        $sql = "SELECT {$trans_table}.*,{$table_name}.* FROM {$table_name} 
                LEFT JOIN {$trans_table} ON {$trans_table}.category_id= {$table_name}.id AND {$trans_table}.language_code = ? 
                WHERE status = 1 ";

        $filter_data = array($language_code);

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== ''
        ) {
            $sql .= "AND {$table_name}.id = ? ";
            $filter_data[] = $search_data['id'];
        }
        $sql .= "ORDER BY {$table_name}.sort_id ASC";

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

    public function get_tech_block_data($search_data, $type = 'MULTIPLE',$table_name="tech_block", $language_code='tw',$page_variable=array())
    {
        $table_name="tech_block";
        $trans_table="tech_block_trans";

        $sql = "SELECT {$trans_table}.*,{$table_name}.* FROM {$table_name} 
                LEFT JOIN {$trans_table} ON {$trans_table}.tech_id = {$table_name}.id AND {$trans_table}.language_code = ? 
                WHERE status = 1 ";

        $filter_data = array($language_code);

        // category_id 搜尋
        if (isset($search_data['category_id']) and $search_data['category_id'] !== '') {
            $sql .= "AND {$table_name}.category_id = ? ";
            $filter_data[] = $search_data['category_id'];
        } elseif(isset($search_data['id']) and $search_data['id'] !== ''){
        // ID 搜尋
            $sql .= "AND {$table_name}.id = ? ";
            $filter_data[] = $search_data['id'];
        }
        
        // 分類標籤搜尋,選填
        if(isset($search_data['tag_id']) and $search_data['tag_id'] != ''){
            // 篩選json閣室內的tags id
            $sql .= "AND {$table_name}.topic_tags LIKE ? ";
            $filter_data[] = "%\"".$search_data['tag_id']."\"%";
        }
        $sql .= "ORDER BY {$table_name}.sort_id ASC";

        if($type=='MULTIPLE'){
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'Website');
        } else{
            $res = $this->common->get_data($sql, $filter_data, $type);
        }

        return $res;
    }
//工業與品質列表------------------------------------------------------------------------------------------
    //工業與品質列表
    public function get_quality_list_data($search_data, $type = 'MULTIPLE')
    {
        $sql = "SELECT * FROM quality_list WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if (
            isset($search_data['id']) and $search_data['id'] !== ''
        ) {
            $sql .= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }
        $sql .= "ORDER BY quality_list.sort_id ASC";

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

//聯絡管理----------------------------------------------------------------------------------------------
    /**
     * 取得行業分類資料
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
     * @return  array
     */

    public function get_industry_category_data($search_data, $type = 'MULTIPLE')
    {
        /**
         * 查詢資料
         *
         * 特殊SELECT欄位說明 :
         *
         * discount_percent_by_calculation : 折扣%數 - 已換算成可直接計算用
         *
         **/
        $sql = "SELECT *
                FROM industry_category
                WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== '') {
            $sql .= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

    /**
     * 取得洽詢分類資料
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
     * @return  array
     */

    public function get_connection_category_data($search_data, $type = 'MULTIPLE')
    {
        /**
         * 查詢資料
         *
         * 特殊SELECT欄位說明 :
         *
         * discount_percent_by_calculation : 折扣%數 - 已換算成可直接計算用
         *
         **/
        $sql = "SELECT *
                FROM connection_category
                WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== '') {
            $sql .= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

    /**
     * 新增聯絡主表
     *
     * @param   array       $filed_data     要寫入的欄位資料
     * @return  array
     */

    public function insert_connection_list_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'connection_list', $data);

        return $res;
    }

    /**
     * 新增聯絡檔案
     *
     * @param   array       $filed_data     要寫入的欄位資料
     * @return  array
     */

    public function insert_connection_file_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'connection_file', $data);

        return $res;
    }

//詢價----------------------------------------------------------------------------------------------------
    public function insert_cart_list_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );
        $res[0] = $this->common->command('insert', 'inquire_list', $data);
        $inquire_id=$res[0]['value'];
        
        if($res[0]['error_code']!=0){
            $res['failed']= $res[0]['error_message'];
        }


        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array'])>0) {
            $product_list=$_SESSION['buy_array'];

            foreach ($product_list as $key =>$val){

                $data = array(
                    'filed_data' => array(
                        'inquire_id'=>$inquire_id,
                        'product_id'=>$val['product_id'],
                        'amount'=>$val['amount'],
                        'pickup_datetime'=>date('Y-m-d H:i:s')
                    ),
                    'cond' => array()
                );
                $res[1] = $this->common->command('insert', 'inquire_product', $data); 
            }
        }

        if($res[0]['error_code']!=0){
            if(!isset($res['failed'])){
                $res['failed']= $res[1]['error_message'];
            }else{
                $res['failed'].= ", ".$res[1]['error_message'];
            }
        }

        return $res;
    }    

//關鍵字------------------------------------------------------------------------------------------
    public function get_keyword_data($search_data, $type = 'MULTIPLE')
    {
        $sql = "SELECT * FROM keyword WHERE status = 1 ";

        $filter_data = array();
        $sql .= "ORDER BY keyword.sort_id ASC";

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

//隱私權、使用條款------------------------------------------------------------------------------------------
    public function get_index_block($search_data, $type = 'SINGLE')
    {
        $sql = "SELECT * FROM index_block WHERE status = 1 ";

        $filter_data = array();

        // code搜尋
        if (isset($search_data['code']) and $search_data['code'] !== '') {
            $sql .= "AND code = ? ";
            $filter_data[] = $search_data['code'];
        }
        if (isset($search_data['language_code']) and $search_data['language_code'] !== '') {
            $sql .= "AND language_code = ? ";
            $filter_data[] = $search_data['language_code'];
        }
        
        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

    // 取得首頁區塊
    public function get_home_block($search_data, $type = 'SINGLE')
    {
        $sql = "SELECT * FROM home_block WHERE status = 1 ";

        $filter_data = array();

        // code搜尋
        if (isset($search_data['code']) and $search_data['code'] !== '') {
            $sql .= "AND code = ? ";
            $filter_data[] = $search_data['code'];
        }

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

    //banner---------------------------------------------------------------------------------------------------
    //
    public function get_home_block_list($language_code='tw')
    {

        //首頁區塊圖文
        $sql = "SELECT * FROM home_block WHERE language_code = ? AND `status` > 0 ";
        $filter_data = array($language_code);
        $sql .= "ORDER BY sort_id ASC ";
        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');
        if ($res['num_rows'] > 0) {
            $res= $res['result_data'];
            foreach($res as $val){                
                // 類型視同片列表則撈取列表資料
                if($val['type']=='pic_list'){
                    $sql = "SELECT *, 
                             IF(home_block_picture.pic_pc != '', CONCAT('/assets/uploads/home_block/', home_block_picture.pic_pc), '') as pic_pc_url, 
                             IF(home_block_picture.pic_mobile != '', CONCAT('/assets/uploads/home_block/', home_block_picture.pic_mobile), '') as pic_mobile_url
                             FROM home_block_picture WHERE home_block_id = ? AND language_code = '{$language_code}' AND `status` > 0 
                             ORDER BY home_block_picture.sort_id ";
                    $filter_data = array($val['id']);
                    $res2 = $this->common->get_data($sql, $filter_data, 'MULTIPLE');

                    $val['pic_list'] = $res2['result_data'];
                }
                $result_data[$val['group_code']][$val['code']] = $val;
            }
        }
        return $result_data??[];    
    }

    public function get_index_block_pic_list($search_data){
        $sql = "SELECT pic_list.* FROM index_block 
        LEFT JOIN index_block_picture as pic_list ON index_block.id = pic_list.index_block_id
        WHERE index_block.status = 1 AND pic_list.status = 1 AND index_block.code = ? 
        ORDER BY pic_list.sort_id ";

        $filter_data = array();

        // code搜尋
        if (!isset($search_data['code']) OR $search_data['code'] == '') {
            return '';            
        }
        if (is_array($search_data['code'])) {
            foreach($search_data['code'] as $val){

                $filter_data = $val;

                $res = $this->common->get_data($sql, $filter_data);
                
                $return_data[$val] = $res['result_data'];
            }
        } else{
            $filter_data = $search_data['code'];
            $res = $this->common->get_data($sql, $filter_data);
            $return_data[$search_data['code']] = $res['result_data'];
        }
        return $return_data;
    }

    public function get_home_block_pic_list($search_data){
        $sql = "SELECT pic_list.* FROM home_block 
        LEFT JOIN home_block_picture as pic_list ON home_block.id = pic_list.home_block_id
        WHERE home_block.status = 1 AND pic_list.status = 1 AND home_block.code = ? 
        ORDER BY pic_list.sort_id ";

        $filter_data = array();

        // code搜尋
        if (!isset($search_data['code']) OR $search_data['code'] == '') {
            return '';            
        }
        if (is_array($search_data['code'])) {
            foreach($search_data['code'] as $val){

                $filter_data = $val;

                $res = $this->common->get_data($sql, $filter_data);
                
                $return_data[$val] = $res['result_data'];
            }
        } else{
            $filter_data = $search_data['code'];
            $res = $this->common->get_data($sql, $filter_data);
            $return_data[$search_data['code']] = $res['result_data'];
        }
        return $return_data;
    }    
}
