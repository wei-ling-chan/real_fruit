<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Temporary_table_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		// 設定暫存記憶體中臨時表格的最大容量(1G)
		$tmp_table_size = 1024 * 1024 * 1024;
		$sql = "SET tmp_table_size = {$tmp_table_size}";
		$this->db->query($sql);

		// 設定表格最大容量(1G)
		$max_heap_table_size = 1024 * 1024 * 1024;
		$sql = "SET max_heap_table_size = {$max_heap_table_size}";
		$this->db->query($sql);

        // 設定GROUP_CONCAT最大長度(1M)
        $group_concat_max_len = 1024 * 1024;
        $sql = "SET SESSION group_concat_max_len = {$group_concat_max_len}";
        $this->db->query($sql);

		$this->database_encryption_key = $this->config->item('database_encryption_key');
	}
// 會員相關暫存表------------------------------------------------------------------------------------------------------------

/**
 * 建立會員暫存表
 *
 */

    public function create_member_analysis_temporary()
    {
        // 取得資料庫加密KEY
        $database_encryption_key = $this->config->item('database_encryption_key');

        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS member_analysis_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
        **/
        $sql = "CREATE TEMPORARY TABLE member_analysis_temporary (
                    id INT(11) NOT NULL,
                    category_id INT(11) NOT NULL,
                    account VARCHAR(100),
                    password VARCHAR(50),
                    pic VARCHAR(100),
                    member_number VARCHAR(100),
                    member_name VARCHAR(100),
                    gender TINYINT(3),
                    birthday DATE,
                    company VARCHAR(200),
                    phone VARCHAR(30),
                    mobile VARCHAR(30),
                    email VARCHAR(200),
                    zip_code VARCHAR(10),
                    city_name VARCHAR(30),
                    area_name VARCHAR(30),
                    address VARCHAR(200),
                    content TEXT,
                    epaper_subscribe_status TINYINT(3),
                    status TINYINT(3),
                    review_status TINYINT(3),
                    modifier VARCHAR(100),
                    create_time DATETIME,
                    modify_time DATETIME,
                    PRIMARY KEY(id),
                    INDEX(category_id)
                ) ENGINE=INNODB
                SELECT id, category_id, account, password, pic,member_number,
                       CONVERT(AES_DECRYPT(member_name, ?) USING utf8mb4) AS member_name,
                       gender, birthday,
                       CONVERT(AES_DECRYPT(company, ?) USING utf8mb4) AS company,
                       CONVERT(AES_DECRYPT(phone, ?) USING utf8mb4) AS phone,
                       CONVERT(AES_DECRYPT(mobile, ?) USING utf8mb4) AS mobile,
                       CONVERT(AES_DECRYPT(email, ?) USING utf8mb4) AS email,
                       CONVERT(AES_DECRYPT(zip_code, ?) USING utf8mb4) AS zip_code,
                       CONVERT(AES_DECRYPT(city_name, ?) USING utf8mb4) AS city_name,
                       CONVERT(AES_DECRYPT(area_name, ?) USING utf8mb4) AS area_name,
                       CONVERT(AES_DECRYPT(address, ?) USING utf8mb4) AS address,
                       content,epaper_subscribe_status, status, review_status, modifier, create_time, modify_time
                FROM member_list
                WHERE 1 ";

        $filter_data = array(
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key
        );

        $this->db->query($sql,$filter_data);
    }

/**
 * 建立會員收件地址暫存表
 *
 */

    public function create_member_recipient_address_analysis_temporary()
    {
        // 取得資料庫加密KEY
        $database_encryption_key = $this->config->item('database_encryption_key');

        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS member_recipient_address_analysis_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
        **/
        $sql = "CREATE TEMPORARY TABLE member_recipient_address_analysis_temporary (
                    id INT(11) NOT NULL,
                    member_id INT(11) NOT NULL,
                    name VARCHAR(100),
                    mobile VARCHAR(30),
                    email VARCHAR(200),
                    zip_code VARCHAR(10),
                    city_name VARCHAR(30),
                    area_name VARCHAR(30),
                    address VARCHAR(200),
                    sort_id MEDIUMINT(9),
                    status TINYINT(3),
                    modifier VARCHAR(100),
                    create_time DATETIME,
                    modify_time DATETIME,
                    PRIMARY KEY(id),
                    INDEX(member_id)
                ) ENGINE=INNODB
                SELECT id, member_id,
                       CONVERT(AES_DECRYPT(name, ?) USING utf8mb4) AS name,
                       CONVERT(AES_DECRYPT(mobile, ?) USING utf8mb4) AS mobile,
                       CONVERT(AES_DECRYPT(email, ?) USING utf8mb4) AS email,
                       CONVERT(AES_DECRYPT(zip_code, ?) USING utf8mb4) AS zip_code,
                       CONVERT(AES_DECRYPT(city_name, ?) USING utf8mb4) AS city_name,
                       CONVERT(AES_DECRYPT(area_name, ?) USING utf8mb4) AS area_name,
                       CONVERT(AES_DECRYPT(address, ?) USING utf8mb4) AS address,
                       sort_id, status, modifier, create_time, modify_time
                FROM member_recipient_address
                WHERE 1 ";

        $filter_data = array(
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key
        );

        $this->db->query($sql,$filter_data);
    }

// 訂單相關暫存表------------------------------------------------------------------------------------------------------------

/**
 * 建立訂單會員資訊暫存表
 *
 */

    public function create_orders_member_analysis_temporary()
    {
        // 取得資料庫加密KEY
        $database_encryption_key = $this->config->item('database_encryption_key');

        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS orders_member_analysis_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
        **/
        $sql = "CREATE TEMPORARY TABLE orders_member_analysis_temporary (
                    orders_id INT(11) NOT NULL,
                    member_id INT(11) NOT NULL,
                    member_name VARCHAR(100),
                    member_phone VARCHAR(30),
                    member_mobile VARCHAR(30),
                    member_email VARCHAR(200),
                    member_zip_code VARCHAR(10),
                    member_city_name VARCHAR(30),
                    member_area_name VARCHAR(30),
                    member_address VARCHAR(200),
                    recipient_name VARCHAR(100),
                    recipient_phone VARCHAR(30),
                    recipient_mobile VARCHAR(30),
                    recipient_email VARCHAR(200),
                    recipient_zip_code VARCHAR(10),
                    recipient_city_name VARCHAR(30),
                    recipient_area_name VARCHAR(30),
                    recipient_address VARCHAR(200),
                    modifier VARCHAR(100),
                    create_time DATETIME,
                    modify_time DATETIME,
                    PRIMARY KEY(orders_id, member_id),
                    INDEX(member_id)
                ) ENGINE=INNODB
                SELECT orders_id, member_id,
                       CONVERT(AES_DECRYPT(member_name, ?) USING utf8mb4) AS member_name,
                       CONVERT(AES_DECRYPT(member_phone, ?) USING utf8mb4) AS member_phone,
                       CONVERT(AES_DECRYPT(member_mobile, ?) USING utf8mb4) AS member_mobile,
                       CONVERT(AES_DECRYPT(member_email, ?) USING utf8mb4) AS member_email,
                       CONVERT(AES_DECRYPT(member_zip_code, ?) USING utf8mb4) AS member_zip_code,
                       CONVERT(AES_DECRYPT(member_city_name, ?) USING utf8mb4) AS member_city_name,
                       CONVERT(AES_DECRYPT(member_area_name, ?) USING utf8mb4) AS member_area_name,
                       CONVERT(AES_DECRYPT(member_address, ?) USING utf8mb4) AS member_address,
                       CONVERT(AES_DECRYPT(recipient_name, ?) USING utf8mb4) AS recipient_name,
                       CONVERT(AES_DECRYPT(recipient_phone, ?) USING utf8mb4) AS recipient_phone,
                       CONVERT(AES_DECRYPT(recipient_mobile, ?) USING utf8mb4) AS recipient_mobile,
                       CONVERT(AES_DECRYPT(recipient_email, ?) USING utf8mb4) AS recipient_email,
                       CONVERT(AES_DECRYPT(recipient_zip_code, ?) USING utf8mb4) AS recipient_zip_code,
                       CONVERT(AES_DECRYPT(recipient_city_name, ?) USING utf8mb4) AS recipient_city_name,
                       CONVERT(AES_DECRYPT(recipient_area_name, ?) USING utf8mb4) AS recipient_area_name,
                       CONVERT(AES_DECRYPT(recipient_address, ?) USING utf8mb4) AS recipient_address,
                       modifier, create_time, modify_time
                FROM orders_member_info
                WHERE 1 ";

        $filter_data = array(
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key,
            $database_encryption_key
        );

        $this->db->query($sql,$filter_data);
    }

// 產品相關暫存表------------------------------------------------------------------------------------------------------------

/**
 * 建立產品圖片暫存表
 *
 */

    public function create_product_picture_temporary()
    {
        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS product_picture_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
         * SELECT 說明:
         *
         *
        **/
        $sql = "CREATE TEMPORARY TABLE product_picture_temporary (
                    product_id INT(11) NOT NULL,
                    product_picture_group TEXT,
                    PRIMARY KEY(product_id)
                ) ENGINE=MyISAM
                SELECT product_picture.product_id, GROUP_CONCAT(
                            product_picture.pic
                            ORDER BY product_picture.sort_id
                            SEPARATOR '###interval###'
                       ) AS product_picture_group
                FROM product_list AS product_list
                    LEFT JOIN product_picture AS product_picture ON product_list.id = product_picture.product_id
                WHERE product_list.status = 1 AND product_picture.status = 1
                GROUP BY product_picture.product_id ";

        $filter_data = array();

        $this->db->query($sql,$filter_data);
    }

/**
 * 建立產品規格暫存表
 *
 * @param   array       $search_data    搜尋資料
 *
 */

    public function create_product_spec_temporary($search_data=array())
    {
        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS product_spec_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
         * SELECT 說明:
         *
         *
        **/
        $sql = "CREATE TEMPORARY TABLE product_spec_temporary (
                    product_id INT(11) NOT NULL,
                    product_spec_group TEXT,
                    PRIMARY KEY(product_id)
                ) ENGINE=MyISAM
                SELECT product_spec.product_id, GROUP_CONCAT(
                            CONCAT(
                                product_spec.id, '###gap###',
                                product_spec.spec_main_id_1, '###gap###',
                                product_spec.spec_main_id_2, '###gap###',
                                product_spec.spec_detail_id_1, '###gap###',
                                product_spec.spec_detail_id_2, '###gap###',
                                product_spec.spec_detail_name_1, '###gap###',
                                product_spec.spec_detail_name_2, '###gap###',
                                product_spec.ori_price, '###gap###',
                                product_spec.sales_price, '###gap###',
                                product_spec.stock
                            )
                            ORDER BY product_spec.sort_id
                            SEPARATOR '###interval###'
                       ) AS product_spec_group
                FROM product_list AS product_list
                    LEFT JOIN product_spec AS product_spec ON product_list.id = product_spec.product_id
                WHERE product_list.status >= 0 AND product_spec.status >= 0 ";

        $filter_data = array();

        // 產品狀態搜尋
        if(isset($search_data['product_status']) AND $search_data['product_status'] !== '') {
            $sql.= "AND product_list.status = ? ";
            $filter_data[] = $search_data['product_status'];
        }

        // 產品規格狀態搜尋
        if(isset($search_data['product_spec_status']) AND $search_data['product_spec_status'] !== '') {
            $sql.= "AND product_spec.status = ? ";
            $filter_data[] = $search_data['product_spec_status'];
        }

        $sql.= 'GROUP BY product_spec.product_id ';

        $this->db->query($sql,$filter_data);
    }

/**
 * 建立產品規格資料暫存表
 *
 * @param   array       $search_data    搜尋資料
 *
 */

    public function create_product_spec_data_temporary($search_data=array())
    {
        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS product_spec_data_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
         * SELECT 說明:
         *
        **/
        $sql = "CREATE TEMPORARY TABLE product_spec_data_temporary (
                    product_spec_id INT(11) NOT NULL,
                    product_id INT(11) NOT NULL,
                    spec_code VARCHAR(50),
                    spec_main_id_1 INT(11) NOT NULL,
                    spec_main_id_2 INT(11) NOT NULL,
                    spec_detail_id_1 INT(11) NOT NULL,
                    spec_detail_id_2 INT(11) NOT NULL,
                    spec_detail_name_1 VARCHAR(100),
                    spec_detail_name_2 VARCHAR(100),
                    ori_price DECIMAL(19,4),
                    sales_price DECIMAL(19,4),
                    stock MEDIUMINT(9),
                    PRIMARY KEY(product_spec_id),
                    INDEX(product_id),
                    INDEX(spec_main_id_1),
                    INDEX(spec_main_id_2),
                    INDEX(spec_detail_id_1),
                    INDEX(spec_detail_id_2)
                ) ENGINE=MEMORY
                SELECT product_spec.id AS product_spec_id, product_spec.product_id, product_spec.spec_code,
                       product_spec.spec_main_id_1, product_spec.spec_main_id_2, product_spec.spec_detail_id_1, product_spec.spec_detail_id_2,
                       product_spec_main_1.topic AS spec_main_name_1, product_spec_main_2.topic AS spec_main_name_2,
                       product_spec.spec_detail_name_1, product_spec.spec_detail_name_2, product_spec.ori_price, product_spec.sales_price,
                       product_spec.stock
                FROM product_list AS product_list
                    LEFT JOIN product_spec AS product_spec ON product_list.id = product_spec.product_id
                    LEFT JOIN product_spec_main AS product_spec_main_1 ON product_spec.spec_main_id_1 = product_spec_main_1.id
                    LEFT JOIN product_spec_main AS product_spec_main_2 ON product_spec.spec_main_id_2 = product_spec_main_2.id
                WHERE product_list.status = 1 AND product_spec.status = 1
                GROUP BY  product_spec.id
                ORDER BY product_list.id, product_spec.sort_id ";

        $filter_data = array();

        $this->db->query($sql,$filter_data);
    }

/**
 * 建立產品分類地圖暫存表
 *
 * @param   array       $search_data    搜尋資料
 *
 */

	public function create_product_category_map_temporary($search_data=array())
	{
		// 先判斷該暫存表是否存在，存在就刪除
		$sql = "DROP TEMPORARY TABLE IF EXISTS product_category_map_temporary;";
		$this->db->query($sql);

		/**
		 * 把SELECT出來的資料存到暫存表
		 *
		 * SELECT 說明:
		 *
		 *
		**/
		$sql = "CREATE TEMPORARY TABLE product_category_map_temporary (
					product_id INT(11) NOT NULL,
                    product_category_map_group TEXT,
        			PRIMARY KEY(product_id)
				) ENGINE=MyISAM
				SELECT product_category_map.product_id, GROUP_CONCAT(
                            CONCAT(
                                product_category_map.product_id, '###gap###',
                                product_category_map.node_type, '###gap###',
                                product_category_map.parent_id, '###gap###',
                                product_category_map.category_id, '###gap###',
                                product_category_map.level, '###gap###',
                                product_category.category_name
                            )
                            ORDER BY get_product_category_map_priority(product_category_map.product_id, product_category_map.category_id)
                            SEPARATOR '###interval###'
                       ) AS product_category_map_group
                FROM product_list AS product_list
                    LEFT JOIN product_category_map AS product_category_map ON product_list.id = product_category_map.product_id
                    LEFT JOIN product_category AS product_category ON product_category_map.category_id = product_category.id
				WHERE product_list.status >= 0 AND product_category.status >= 0 ";

		$filter_data = array();

        // 產品狀態搜尋
        if(isset($search_data['product_status']) AND $search_data['product_status'] !== '') {
            $sql.= "AND product_list.status = ? ";
            $filter_data[] = $search_data['product_status'];
        }

        // 產品分類狀態搜尋
        if(isset($search_data['product_category_status']) AND $search_data['product_category_status'] !== '') {
            $sql.= "AND product_category.status = ? ";
            $filter_data[] = $search_data['product_category_status'];
        }

        $sql.= 'GROUP BY product_category_map.product_id ';

		$this->db->query($sql,$filter_data);
	}

/**
 * 建立產品分類地圖資料暫存表
 *
 * @param   array       $search_data    搜尋資料
 *
 */

    public function create_product_category_map_data_temporary($search_data=array())
    {
        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS product_category_map_data_temporary;";
        $this->db->query($sql);

        /**
         * 把SELECT出來的資料存到暫存表
         *
         * SELECT 說明:
         *
        **/
        $sql = "CREATE TEMPORARY TABLE product_category_map_data_temporary (
                    product_id INT(11) NOT NULL,
                    node_type VARCHAR(10),
                    parent_id INT(11) NOT NULL,
                    category_id INT(11) NOT NULL,
                    level TINYINT(3),
                    category_name VARCHAR(100),
                    sort_id VARCHAR(255),
                    PRIMARY KEY(product_id, category_id),
                    INDEX(node_type),
                    INDEX(parent_id),
                    INDEX(level)
                ) ENGINE=MEMORY
                SELECT product_category_map.product_id, product_category_map.node_type, product_category_map.parent_id,
                       product_category_map.category_id, product_category_map.level, product_category.category_name,
                       get_product_category_map_priority(product_id, category_id) AS sort_id
                FROM product_list AS product_list
                    LEFT JOIN product_category_map AS product_category_map ON product_list.id = product_category_map.product_id
                    LEFT JOIN product_category AS product_category ON product_category_map.category_id = product_category.id
                WHERE product_list.status = 1 AND product_category.status = 1
                GROUP BY product_category_map.product_id, product_category_map.category_id ";

        $filter_data = array();

        $this->db->query($sql,$filter_data);
    }
}
