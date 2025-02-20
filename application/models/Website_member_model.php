<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_member_model extends CI_Model {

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

// 會員分類相關------------------------------------------------------------------------------------------------------------------

/**
 * 取得會員分類資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_member_category_data($search_data, $type='MULTIPLE')
    {
        /**
         * 查詢資料
         *
         * 特殊SELECT欄位說明 :
         *
         * discount_percent_by_calculation : 折扣%數 - 已換算成可直接計算用
         *
        **/
        $sql = "SELECT id, category_name, discount_percent, (discount_percent / 100) AS discount_percent_by_calculation
                FROM member_category
                WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 帳號搜尋
        if(isset($search_data['default_status']) AND $search_data['default_status'] !== '') {
            $sql.= "AND default_status = ? ";
            $filter_data[] = $search_data['default_status'];
        }

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 取得會員分類具頁面權限的ids
 *
 * @param   array       $member_category_id    會員分類id
 * @param   string      $type                  傳回格式，array(預設):id陣列，hash:單一筆
 * @return  array
 */

    public function get_member_permission_ids($member_category_id, $type = 'array')
    {
        $current_permissions = $this->db->select('page_id')
                                        ->from('page_permissions')
                                        ->where('member_category_id', $member_category_id)
                                        ->get()
                                        ->result_array();
    
        switch ($type) {
            case 'array':
                return array_column($current_permissions, 'page_id');
            case 'map':
                return array_fill_keys(array_column($current_permissions, 'page_id'), true);
            default:
                throw new InvalidArgumentException("Invalid type '$type' provided.");
        }
    }
 


// 會員主資料相關------------------------------------------------------------------------------------------------------------------

/**
 * 檢查會員帳號
 * @param   string      $account        帳號
 * @return  boolen
 */
    public function check_member_account($account)
    {
        // 預設回傳結果為FALSE
        $result = FALSE;

        // 查詢會員帳號
        $filter_data = array($account);
        $find_account = $this->common->get_data_f1('id', 'member_list', 'account = ?', $filter_data);

        // 有找到會員帳號的話，就將回傳結果設為TRUE
        if($find_account != '') {
            $result = TRUE;
        }

        // 回傳結果
        return $result;
    }

/**
 * 取得會員資料
 *
 * @param   array       $search_data    搜尋資料
 * @return  array
 */

    public function get_member_data($search_data)
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        /**
         * 查詢資料
         *
         * 特殊SELECT欄位說明 :
         *
         * discount_percent_by_calculation : 折扣%數 - 已換算成可直接計算用
         *
        **/
        $sql = "SELECT member_list.id, member_list.category_id, member_category.category_name, member_list.account,
                       member_list.password, member_list.member_name, member_list.member_number, member_list.pic, member_list.gender, member_list.birthday,
                       member_list.phone, member_list.mobile, member_list.email, member_list.zip_code, member_list.city_name,
                       member_list.area_name, member_list.address,
                       CONCAT(member_list.zip_code, member_list.city_name, member_list.area_name, member_list.address) AS full_address,
                       member_category.discount_percent, (member_category.discount_percent / 100) AS discount_percent_by_calculation,
                       member_list.epaper_subscribe_status, member_list.create_time
                FROM member_category AS member_category
                    LEFT JOIN member_analysis_temporary AS member_list ON member_category.id = member_list.category_id
                WHERE member_list.status = 1 ";

        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND member_list.id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 帳號搜尋
        if(isset($search_data['account']) AND $search_data['account'] !== '') {
            $sql.= "AND member_list.account = ? ";
            $filter_data[] = $search_data['account'];
        }

        // 密碼搜尋
        if(isset($search_data['password']) AND $search_data['password'] !== '') {
            $sql.= "AND member_list.password = ? ";
            $filter_data[] = $search_data['password'];
        }

        // 電話搜尋
        if (isset($search_data['phone']) and $search_data['phone'] !== '') {
            $sql .= "AND member_list.phone = ? ";
            $filter_data[] = $search_data['phone'];
        }

        // email搜尋
        if (isset($search_data['email']) and $search_data['email'] !== '') {
            $sql .= "AND member_list.email = ? ";
            $filter_data[] = $search_data['email'];
        }

        // 訂閱電子報狀態搜尋
        if(isset($search_data['epaper_subscribe_status']) AND $search_data['epaper_subscribe_status'] !== '') {
            $sql.= "AND member_list.epaper_subscribe_status = ? ";
            $filter_data[] = $search_data['epaper_subscribe_status'];
        }

        // 訂閱電子報狀態搜尋
        if(isset($search_data['remember_encryption_key']) AND $search_data['remember_encryption_key'] !== '') {
            $sql.= "AND MD5(CONCAT(member_list.id, '###gap###', member_list.account)) = ? ";
            $filter_data[] = $search_data['remember_encryption_key'];
        }

        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');

        // // 定義會員圖片
        // $res['result_data']['pic_src'] = ($res['result_data']['pic'] != '') ? "{$this->upload_path}/{$this->pic_size_list['member_pic']}/{$res['result_data']['pic']}" : '/asstes/images/ace_backstage/avatar.png';


        return $res;
    }

/**
 * 新增會員資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_member_data($filed_data)
    {
        // 沒有設定分類時取得預設分類
        if(!isset($filed_data['category_id']) OR $filed_data['category_id'] == 0) {
            $search_data = array('default_status' => 1);
            $res = $this->get_member_category_data($search_data, 'SINGLE');
            $member_category_data = $res['result_data'];

            $filed_data['category_id'] = $member_category_data['id'];
        }

        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert','member_list',$data);

        return $res;
    }

/**
 * 修改會員資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @param   array       $cond           條件資料
 * @return  array
 */
    public function update_member_data($filed_data, $cond)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        $res = $this->common->command('update', 'member_list', $data);

        return $res;
    }

// 會員收件地址相關------------------------------------------------------------------------------------------------------------------

/**
 * 取得會員收件地址資料
 *
 * @param   array       $search_data    搜尋資料
 * @return  array
 */

    public function get_member_recipient_address_data($search_data)
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 建立會員收件地址暫存表
        $this->temporary_table_model->create_member_recipient_address_analysis_temporary();

        /**
         * 查詢資料
         *
         * 特殊SELECT欄位說明 :
         *
         * discount_percent_by_calculation : 折扣%數 - 已換算成可直接計算用
         *
        **/
        $sql = "SELECT member_recipient_address.id, member_recipient_address.member_id, member_recipient_address.name,
                       member_recipient_address.mobile, member_recipient_address.email, member_recipient_address.zip_code,
                       member_recipient_address.city_name, member_recipient_address.area_name, member_recipient_address.address,
                       CONCAT(member_recipient_address.zip_code, member_recipient_address.city_name, member_recipient_address.area_name, member_recipient_address.address) AS full_address
                FROM member_analysis_temporary AS member_list
                    LEFT JOIN member_recipient_address_analysis_temporary AS member_recipient_address ON member_list.id = member_recipient_address.member_id
                WHERE member_list.status = 1 AND member_recipient_address.status = 1
                ORDER BY member_recipient_address.sort_id ";

        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND member_recipient_address.id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 會員ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND member_recipient_address.member_id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

/**
 * 新增會員收件地址資料
 *
 * @param   array       $filed_data     要寫入的欄位資料
 * @return  array
 */
    public function insert_member_recipient_address_data($filed_data)
    {
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        $res = $this->common->command('insert','member_recipient_address',$data);

        return $res;
    }

// 其他------------------------------------------------------------------------------------------------------------------

/**
 * 取得會員coupon資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */
    public function get_member_coupon_data($search_data,$type='MULTIPLE',$page_variable=array())
    {
        /**
         * SQL說明
         *
         * 特殊SELECT說明 :
         *
         * use_status: 根據各項條件定義出新的狀態，2: 已逾期
         *
        **/
        $sql = "SELECT member_coupon.id AS member_coupon_id, member_coupon.member_id,
                       member_coupon.coupon_id, member_coupon.orders_id,
                       member_coupon.topic, member_coupon.full_code, member_coupon.achieve_price,
                       member_coupon.discount_price,
                       (
                            CASE
                                WHEN member_coupon.end_date <= CURDATE() THEN 2
                                ELSE member_coupon.use_status
                            END
                       ) AS use_status,
                       IF(DATE_SUB(member_coupon.end_date, INTERVAL 3 DAY) = CURDATE(), 1, 0) AS soon_status,
                       member_coupon.discount_type, member_coupon.use_date,
                       IF(member_coupon.start_date != '0000-00-00', DATE_FORMAT(member_coupon.start_date, '%Y/%m/%d'), '') AS start_date_format,
                       IF(member_coupon.end_date != '0000-00-00', DATE_FORMAT(member_coupon.end_date, '%Y/%m/%d'), '') AS end_date_format,
                       IF(member_coupon.use_date != '0000-00-00', DATE_FORMAT(member_coupon.use_date, '%Y/%m/%d'), '') AS use_date_format
                FROM member_list AS member_list
                    LEFT JOIN member_coupon AS member_coupon ON member_list.id = member_coupon.member_id
                WHERE member_coupon.coupon_type = 2 AND member_coupon.status = 1 AND member_list.status = 1 ";

        $filter_data = array();

        // 會員ID搜尋
        if(isset($search_data['member_id']) AND $search_data['member_id'] != '') {
            $sql.= "AND member_coupon.member_id = ? ";
            $filter_data[] = $search_data['member_id'];
        }

        // coupon ID搜尋
        if(isset($search_data['coupon_id']) AND $search_data['coupon_id'] != '') {
            $sql.= "AND member_coupon.id = ? ";
            $filter_data[] = $search_data['coupon_id'];
        }

        // 訂單ID搜尋
        if(isset($search_data['orders_id']) AND $search_data['orders_id'] != '') {
            $sql.= "AND member_coupon.orders_id = ? ";
            $filter_data[] = $search_data['orders_id'];
        }

        // 有效開始日期搜尋
        if(isset($search_data['start_date']) AND $search_data['start_date'] != '') {
            $sql.= "AND member_coupon.start_date >= ? ";
            $filter_data[] = $search_data['start_date'];
        }

        // 有效結束日期搜尋
        if(isset($search_data['end_date']) AND $search_data['end_date'] != '') {
            $sql.= "AND member_coupon.end_date <= ? ";
            $filter_data[] = $search_data['end_date'];
        }

        // 使用狀態搜尋
        if(isset($search_data['use_status']) AND $search_data['use_status'] != '') {
            $sql.= "AND member_coupon.use_status = ? ";
            $filter_data[] = $search_data['use_status'];
        }

        $sql.= 'ORDER BY member_coupon.end_date DESC ';

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql,$filter_data,$type);

            // 整理資料
            if($type == 'SINGLE') {
                // 整理門檻金額與折扣
                $res['result_data']['achieve_price']+= 0;
                $res['result_data']['discount_price']+= 0;

                // 格式化門檻金額
                $res['result_data']['achieve_price_format'] = number_format($res['result_data']['achieve_price']);

                // 格式化折扣，固定金額直接顯示金額，折扣就以折數顯示
                if($res['result_data']['discount_type'] == 1) {
                    $res['result_data']['discount_price_format'] = (100 - $res['result_data']['discount_price']).'% off';
                } else {
                    $res['result_data']['discount_price_format'] = number_format($res['result_data']['achieve_price']);
                }
            } else {
                foreach ($res['result_data'] as $key => $value) {
                    // 整理門檻金額與折扣
                    $value['achieve_price']+= 0;
                    $value['discount_price']+= 0;

                    // 格式化門檻金額
                    $value['achieve_price_format'] = number_format($value['achieve_price']);

                    // 格式化折扣，固定金額直接顯示金額，折扣就以折數顯示
                    if($value['discount_type'] == 1) {
                        $value['discount_price_format'] = (100 - $value['discount_price']).'% off';
                    } else {
                        $value['discount_price_format'] = number_format($value['achieve_price']);
                    }

                    $res['result_data'][$key] = $value;
                }
            }

        } else {
            $res = $this->common->select_pages($sql,$filter_data,$page_variable,'website');

            foreach ($res['table_list'] as $key => $value) {
                // 整理門檻金額與折扣
                $value['achieve_price']+= 0;
                $value['discount_price']+= 0;

                // 格式化門檻金額
                $value['achieve_price_format'] = number_format($value['achieve_price']);

                // 格式化折扣，固定金額直接顯示金額，折扣就以折數顯示
                if($value['discount_type'] == 1) {
                    $value['discount_price_format'] = (100 - $value['discount_price']).'% off';
                } else {
                    $value['discount_price_format'] = number_format($value['achieve_price']);
                }

                $res['table_list'][$key] = $value;
            }
        }

        return $res;
    }

/**
 * 取得會員紅利資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */
    public function get_member_coin_data($search_data,$type='MULTIPLE',$page_variable=array())
    {
        /**
         * 資料庫搜尋
         *
         * SELECT 說明 :
         *
         * produce_status: 產生狀態(0:訂單產生，1:手動調整、2:自動紅利產生)
         * effective_str: 生效說明，產生狀態為1、2為立即生效，產生狀態為3，需要訂單狀態為3(已出貨)、付款狀態為1(已付款)才生效，
         *                生效時間必須小於等於現在時間
        **/
        $sql = "SELECT member_coin.id AS member_coin_id, member_coin.member_id, member_coin.orders_id,
                       member_coin.orders_number, member_coin.topic, member_coin.get_coin, member_coin.use_coin,
                       member_coin.produce_status, orders.orders_status, orders.payment_status,
                       (
                           CASE
                               WHEN member_coin.produce_status = 1 OR
                                    member_coin.produce_status = 2 OR
                                    (member_coin.produce_status = 0 AND orders.orders_status = 1 AND orders.payment_status = 1) AND
                                    member_coin.effective_date <= '{$this->now_date}'
                                   THEN ''
                               ELSE '(未生效)'
                           END
                       ) AS effective_str,
                       IF(member_coin.effective_date != '0000-00-00', DATE_FORMAT(member_coin.effective_date, '%Y/%m/%d'), '') AS effective_date_format,
                       IF(member_coin.failure_date != '0000-00-00', DATE_FORMAT(member_coin.failure_date, '%Y/%m/%d'), '') AS failure_date_format,
                       IF(member_coin.create_time != '0000-00-00', DATE_FORMAT(member_coin.create_time, '%Y/%m/%d'), '') AS create_time_format
                FROM member_list AS member_list
                    LEFT JOIN member_coin AS member_coin ON member_list.id = member_coin.member_id
                    LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                WHERE member_list.status = 1 ";

        $filter_data = array();

        // 會員ID搜尋
        if(isset($search_data['member_id']) AND $search_data['member_id'] != '') {
            $sql.= "AND member_coin.member_id = ? ";
            $filter_data[] = $search_data['member_id'];
        }

        // 訂單ID搜尋
        if(isset($search_data['orders_id']) AND $search_data['orders_id'] != '') {
            $sql.= "AND member_coin.orders_id = ? ";
            $filter_data[] = $search_data['orders_id'];
        }

        // 生效開始日期搜尋
        if(isset($search_data['effective_start_date']) AND $search_data['effective_start_date'] != '') {
            $sql.= "AND member_coin.effective_date >= ? ";
            $filter_data[] = $search_data['effective_start_date'];
        }

        // 生效結束日期搜尋
        if(isset($search_data['effective_end_date']) AND $search_data['effective_end_date'] != '') {
            $sql.= "AND member_coin.effective_date <= ? ";
            $filter_data[] = $search_data['effective_end_date'];
        }

        // 失效開始日期搜尋
        if(isset($search_data['failure_start_date']) AND $search_data['failure_start_date'] != '') {
            $sql.= "AND member_coin.failure_date >= ? ";
            $filter_data[] = $search_data['failure_start_date'];
        }

        // 失效結束日期搜尋
        if(isset($search_data['failure_end_date']) AND $search_data['failure_end_date'] != '') {
            $sql.= "AND member_coin.failure_date <= ? ";
            $filter_data[] = $search_data['failure_end_date'];
        }

        // 產生狀態搜尋
        if(isset($search_data['produce_status']) AND $search_data['produce_status'] != '') {
            $sql.= "AND member_coin.produce_status = ? ";
            $filter_data[] = $search_data['produce_status'];
        }

        // 是否失效搜尋
        if(isset($search_data['is_overdue']) AND $search_data['is_overdue'] != '') {
            if($search_data['is_overdue'] == 1) {
                $sql.= "AND member_coin.failure_date >= ? ";
            } else {
                $sql.= "AND member_coin.failure_date <= ? ";
            }
            $filter_data[] = $this->now_date;
        }

        $sql.= 'ORDER BY member_coin.effective_date DESC, member_coin.create_time DESC ';

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql,$filter_data,$type);

            // 整理資料
            if($type == 'SINGLE') {
                // 整理取得紅利與使用紅利
                $res['result_data']['get_coin']+= 0;
                $res['result_data']['use_coin']+= 0;

                // 格式化取得紅利與使用紅利
                $res['result_data']['get_coin_format'] = number_format($res['result_data']['get_coin']);
                $res['result_data']['use_coin_format'] = number_format($res['result_data']['use_coin']);
            } else {
                foreach ($res['result_data'] as $key => $value) {
                    // 整理取得紅利與使用紅利
                    $value['get_coin']+= 0;
                    $value['use_coin']+= 0;

                    // 格式化取得紅利與使用紅利
                    $value['get_coin_format'] = number_format($value['get_coin']);
                    $value['use_coin_format'] = number_format($res['result_data']['use_coin']);

                    $res['result_data'][$key] = $value;
                }
            }

        } else {
            $res = $this->common->select_pages($sql,$filter_data,$page_variable,'website');

            foreach ($res['table_list'] as $key => $value) {
                // 整理取得紅利與使用紅利
                $value['get_coin']+= 0;
                $value['use_coin']+= 0;

                // 格式化取得紅利與使用紅利
                $value['get_coin_format'] = number_format($value['get_coin']);
                $value['use_coin_format'] = number_format($value['use_coin']);

                $res['table_list'][$key] = $value;
            }
        }

        return $res;
    }

}
