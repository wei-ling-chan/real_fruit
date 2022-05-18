<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_inquire_model extends CI_Model {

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

    //取得行業分類-------------------------------------------------

    /**
     * 取得行業分類資料
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
     * @return  array
     */

    public function get_trade_category_data($search_data, $type = 'MULTIPLE')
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
                FROM trade_category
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

    public function get_inquire_category_data($search_data, $type = 'MULTIPLE')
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
                FROM inquire_category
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
     * 新增洽詢主表
     *
     * @param   array       $filed_data     要寫入的欄位資料
     * @return  array
     */

    public function insert_inquire_list_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'inquire_list', $data);

        return $res;
    }

    /**
     * 新增洽詢商品
     *
     * @param   array       $filed_data     要寫入的欄位資料
     * @return  array
     */

    public function insert_inquire_product_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'inquire_product', $data);

        return $res;
    }

    /**
     * 新增洽詢檔案
     *
     * @param   array       $filed_data     要寫入的欄位資料
     * @return  array
     */

    public function insert_inquire_file_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert', 'inquire_file', $data);

        return $res;
    }
}
