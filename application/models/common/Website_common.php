<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_common extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

/**
 * 取得個別頁面自訂SEO資訊
 *
 * @param	string		$url		頁面網址
 * @return	array
 */

	public function get_custom_seo($url,$lang='')
	{
		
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
 * 取得首頁區塊資料
 *
 * @param	string	$code				區塊代碼
 * @return	array
 */

	public function get_index_block_data($code)
	{
		$info = array();

		$sql = "SELECT index_block.*
				FROM index_block AS index_block
				WHERE index_block.status = 1 ";
		$filter_data = array();

		// 根據區域代碼類型來取資料
		if(!is_array($code)) {
			$sql.= 'AND index_block.code = ?';
			$filter_data[] = $code;

			$res = $this->common->get_data($sql,$filter_data,'SINGLE');
		} else {
			$sql.= 'AND index_block.code IN ?';
			$filter_data[] = $code;

			$res = $this->common->get_data($sql,$filter_data,'MULTIPLE');

			// 整理資料
			$tmp_data = array();
			foreach ($res['result_data'] as $key => $value) {
				$tmp_data[$value['code']] = $value;
			}
			$res['result_data'] = $tmp_data;
		}

		return $res;
	}

/**
 * 取得首頁橫幅
 *
 * @return	array
 */

	public function get_index_banner()
	{
		$code = 'index_banner';

		$sql = "SELECT index_block_picture.id, index_block_picture.pic_pc, index_block_picture.url_link,
					   index_block_picture.is_open_another
				FROM index_block AS index_block
					LEFT JOIN index_block_picture AS index_block_picture ON index_block.id = index_block_picture.index_block_id
				WHERE index_block.code = ? AND index_block.status = 1 AND
					  index_block_picture.status = 1
				ORDER BY index_block_picture.sort_id ";
		$filter_data = array($code);
		$res = $this->common->get_data($sql,$filter_data);

		// 整理資料
		if ($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
				// 定義第一筆資料為預設選中
				$value['default_selected'] = ($key == 0) ? 1 : 0;

				// 定義圖片
				$value['pic_src_pc'] = ($value['pic_pc'] != '') ? "{$this->upload_path}/{$this->pic_size_list['index_banner_pc']}/{$value['pic_pc']}" : '';

				$res['result_data'][$key] = $value;
			}
		}


		return $res;
	}

	/**
	 * 前台 path 與 path_name 組 canonical url（前導 /、無結尾 /）
	 *
	 * @param string $route_prefix 例：product/list、support/detailed
	 */
	public function seo_canonical_path($route_prefix, $path_name)
	{
		$route_prefix = trim((string) $route_prefix, '/');
		$path_name = trim((string) $path_name);
		if ($route_prefix === '' || $path_name === '') {
			return '';
		}
		return '/' . $route_prefix . '/' . $path_name;
	}

	/**
	 * 與 News::detailed 一致的最新消息內頁 path（供後台寫入 seo.url）
	 */
	public function news_detailed_seo_canonical_url($path_name)
	{
		return $this->seo_canonical_path('news/detailed', $path_name);
	}

	/**
	 * 後台表單：若 seo 有資料則覆寫 meta_title 等顯示欄位
	 */
	public function merge_seo_into_form_meta(&$form_list, $canonical_url, $language_code)
	{
		if ($canonical_url === '' || $language_code === '') {
			return;
		}
		$seo_row = $this->get_seo_row_admin($canonical_url, $language_code);
		if (empty($seo_row)) {
			return;
		}
		$form_list['meta_title'] = isset($seo_row['title']) ? $seo_row['title'] : '';
		$form_list['meta_description'] = isset($seo_row['desc']) ? $seo_row['desc'] : '';
		$form_list['meta_keyword'] = isset($seo_row['keyword']) ? $seo_row['keyword'] : '';
		$form_list['head'] = isset($seo_row['analysis_code']) ? $seo_row['analysis_code'] : '';
	}

	/**
	 * 解析 seo.url 可能儲存的多種斜線寫法（與 get_custom_seo 相同規則）
	 *
	 * @return array{variants:string[],url_simple:string}
	 */
	public function resolve_seo_url_variants($url)
	{
		if (! is_string($url) || strlen($url) <= 1) {
			return array('variants' => array(), 'url_simple' => '');
		}
		if ($url[0] === '/' && $url[strlen($url) - 1] === '/') {
			$url_simple = substr($url, 1);
			$url_simple = substr($url_simple, 0, -1);
			$url_start_w_slash = '/' . $url_simple;
			$url_end_w_slash = $url_simple . '/';
			$url_both_w_slash = '/' . $url_simple . '/';
		} elseif ($url[0] === '/' && $url[strlen($url) - 1] != '/') {
			$url_simple = substr($url, 1);
			$url_start_w_slash = '/' . $url_simple;
			$url_end_w_slash = $url_simple . '/';
			$url_both_w_slash = '/' . $url_simple . '/';
		} elseif ($url[0] !== '/' && $url[strlen($url) - 1] === '/') {
			$url_simple = substr($url, 0, -1);
			$url_start_w_slash = '/' . $url_simple;
			$url_end_w_slash = $url_simple . '/';
			$url_both_w_slash = '/' . $url_simple . '/';
		} else {
			$url_simple = $url;
			$url_start_w_slash = '/' . $url_simple;
			$url_end_w_slash = $url_simple . '/';
			$url_both_w_slash = '/' . $url_simple . '/';
		}
		return array(
			'url_simple' => $url_simple,
			'variants' => array($url_simple, $url_start_w_slash, $url_end_w_slash, $url_both_w_slash),
		);
	}

	/**
	 * 後台用：依 url 取 seo 一筆（不過濾 status）
	 */
	public function get_seo_row_admin($url, $language_code = '')
	{
		$parsed = $this->resolve_seo_url_variants($url);
		if (empty($parsed['variants'])) {
			return array();
		}
		$res = $this->db->select('*')->from('seo')->where_in('url', $parsed['variants']);
		if ($language_code !== '') {
			$res = $res->where('language_code', $language_code);
		}
		$row = $res->limit(1)->get()->row_array();
		return $row ? $row : array();
	}

	/**
	 * 刪除與 canonical url 對應之所有語系 seo（url 多寫法一併刪）
	 */
	public function delete_seo_rows_by_canonical_url($canonical_url)
	{
		if ($canonical_url === '') {
			return;
		}
		$parsed = $this->resolve_seo_url_variants($canonical_url);
		if (empty($parsed['variants'])) {
			return;
		}
		$this->db->where_in('url', $parsed['variants'])->delete('seo');
	}

	/**
	 * 刪除與該 path 對應之所有語系 seo（url 多寫法一併刪）
	 */
	public function delete_seo_rows_by_news_detailed_path($path_name)
	{
		$this->delete_seo_rows_by_canonical_url($this->news_detailed_seo_canonical_url($path_name));
	}

	/**
	 * 將已存在之 seo.url 由舊 canonical 改為新 canonical（全語系）
	 */
	public function rewrite_seo_canonical_url_changed($old_canonical_url, $new_canonical_url)
	{
		if ($old_canonical_url === '' || $new_canonical_url === '' || $old_canonical_url === $new_canonical_url) {
			return;
		}
		$parsed = $this->resolve_seo_url_variants($old_canonical_url);
		if (empty($parsed['variants'])) {
			return;
		}
		$this->db->where_in('url', $parsed['variants'])->update('seo', array(
			'url' => $new_canonical_url,
			'type' => $this->seo_page_type_from_canonical_url($new_canonical_url),
		));
	}

	/**
	 * 依 canonical url 對應 seo_batch_editor 分頁（與 phrase.page_type_label、Website_model::get_website_urls 之 type 一致）
	 * product/news/article/album/video/faq 為列表與內頁；其餘為 others
	 */
	public function seo_page_type_from_canonical_url($canonical_url)
	{
		$p = trim((string) $canonical_url);
		if ($p === '') {
			return 'others';
		}
		if (isset($p[0]) && $p[0] !== '/') {
			$p = '/' . $p;
		}
		$p = rtrim($p, '/');
		$map = array(
			array('/product/list', 'product'),
			array('/product/detailed', 'product'),
			array('/news/list', 'news'),
			array('/news/detailed', 'news'),
			array('/article/list', 'article'),
			array('/article/pages', 'article'),
			array('/album/list', 'album'),
			array('/album/detailed', 'album'),
			array('/video/list', 'video'),
			array('/video/detailed', 'video'),
			array('/faq/list', 'faq'),
			array('/faq/detailed', 'faq'),
		);
		foreach ($map as $pair) {
			$prefix = $pair[0];
			if ($p === $prefix || strpos($p, $prefix . '/') === 0) {
				return $pair[1];
			}
		}
		return 'others';
	}

	/**
	 * 新聞 path_name 變更時，將已存在之 seo.url 改為新路徑（全語系）
	 */
	public function rewrite_seo_url_news_detailed_path_changed($old_path_name, $new_path_name)
	{
		$this->rewrite_seo_canonical_url_changed(
			$this->news_detailed_seo_canonical_url($old_path_name),
			$this->news_detailed_seo_canonical_url($new_path_name)
		);
	}

	/**
	 * 新增或更新單一語系 seo（canonical 為前台實際路徑）
	 *
	 * @param array $fields name,title,desc,keyword,analysis_code,body_content?,status?
	 *                       type 由 url 推導寫入 seo.type，供 seo_batch_editor 分類標籤
	 */
	public function upsert_seo_page_row($canonical_url, $language_code, $fields, $modifier_account)
	{
		if ($canonical_url === '' || $language_code === '') {
			return;
		}
		$existing = $this->get_seo_row_admin($canonical_url, $language_code);
		$body_content = '';
		if (isset($fields['body_content'])) {
			$body_content = $fields['body_content'];
		} elseif (isset($existing['body_content'])) {
			$body_content = $existing['body_content'];
		}
		$row = array(
			'name' => isset($fields['name']) ? $fields['name'] : '',
			'title' => isset($fields['title']) ? $fields['title'] : '',
			'desc' => isset($fields['desc']) ? $fields['desc'] : '',
			'keyword' => isset($fields['keyword']) ? $fields['keyword'] : '',
			'analysis_code' => isset($fields['analysis_code']) ? $fields['analysis_code'] : '',
			'body_content' => $body_content,
			'language_code' => $language_code,
			'status' => isset($fields['status']) ? (int) $fields['status'] : 1,
			'modifier' => $modifier_account,
			'type' => $this->seo_page_type_from_canonical_url($canonical_url),
		);
		if (! empty($existing['id'])) {
			$row['modify_time'] = date('Y-m-d H:i:s');
			$this->db->where('id', (int) $existing['id'])->update('seo', $row);
		} else {
			$row['url'] = $canonical_url;
			$row['create_time'] = date('Y-m-d H:i:s');
			$this->db->insert('seo', $row);
		}
	}

	/**
	 * 新增或更新單一語系之最新消息內頁 seo
	 *
	 * @param array $fields name,title,desc,keyword,analysis_code,body_content?,status?
	 */
	public function upsert_news_detailed_seo_row($path_name, $language_code, $fields, $modifier_account)
	{
		$this->upsert_seo_page_row(
			$this->news_detailed_seo_canonical_url($path_name),
			$language_code,
			$fields,
			$modifier_account
		);
	}
}