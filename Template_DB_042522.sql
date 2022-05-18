-- phpMyAdmin SQL Dump
-- version 4.9.7
-- https://www.phpmyadmin.net/
--
-- 主機： localhost:3306
-- 產生時間： 2022 年 04 月 25 日 10:03
-- 伺服器版本： 5.6.51-cll-lve
-- PHP 版本： 7.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 資料庫： `hdjewcom_ycseo`
--

DELIMITER $$
--
-- 函式
--
CREATE FUNCTION `get_product_category_child` (`find_id` INT(11)) RETURNS TEXT CHARSET utf8mb4 BEGIN 
      DECLARE temp VARCHAR(1000); 
      DECLARE temp_child VARCHAR(1000); 
     
       SET temp = ''; 
       SET temp_child =cast(find_id as CHAR); 
     
       WHILE temp_child is not null DO 
       	 IF temp = '' THEN SET temp = temp_child;
    	 ELSE SET temp = concat(temp,',',temp_child); 
    	 END IF;
         SELECT group_concat(id) INTO temp_child 
         FROM product_category 
         WHERE FIND_IN_SET(parent_id,temp_child)>0; 
       END WHILE; 
       RETURN temp; 
END$$

CREATE FUNCTION `get_product_category_father` (`find_id` INT(11)) RETURNS TEXT CHARSET utf8mb4 NO SQL
    COMMENT '取得產品分類 - 各分類父親'
BEGIN 
      DECLARE temp VARCHAR(1000); 
      DECLARE temp_father VARCHAR(1000); 
     
       SET temp = ''; 
       SET temp_father = cast(find_id as CHAR); 
     
       WHILE temp_father is not null DO 
         IF (temp_father != find_id AND temp = '') 
         	THEN SET temp = temp_father;
         ELSEIF temp_father != find_id 
         	THEN SET temp = concat(temp_father,',',temp); 
         END IF;
         SELECT group_concat(parent_id) INTO temp_father 
         FROM product_category 
         WHERE FIND_IN_SET(id,temp_father)>0 AND parent_id > 0; 
       END WHILE; 
       RETURN temp; 
END$$

CREATE FUNCTION `get_product_category_map_priority` (`inProductID` INT(11), `inCategoryID` INT(11)) RETURNS FLOAT NO SQL
    COMMENT '取得產品分類地圖優先級'
BEGIN
    DECLARE gParentID INT DEFAULT 0;
    DECLARE gCategoryID INT DEFAULT 0;
    DECLARE gOderID INT DEFAULT 0;
    DECLARE gPriority FLOAT DEFAULT '';
    DECLARE gOldsort FLOAT DEFAULT 0;
    
    
    SELECT product_category_map.parent_id, product_category_map.category_id, CONCAT(product_category.sort_id, product_category_map.sort_id) INTO gParentID, gCategoryID, gOderID 
    FROM product_category AS product_category 
        LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
    WHERE product_category.status >= 0 AND product_category_map.product_id = inProductID AND product_category_map.category_id = inCategoryID;  
    
    
    SELECT IF(product_category_map.parent_id = 0, product_category_map.sort_id, CONCAT(product_category.sort_id, product_category_map.sort_id)) INTO gOldsort 
    FROM product_category AS product_category 
        LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
        WHERE product_category.status >= 0 AND product_category_map.product_id = inProductID AND product_category_map.category_id = gParentID; 
    
    
    SET gPriority = gOderID;  
    
    
    myloop:WHILE gParentID >= 0 DO
      SELECT product_category_map.parent_id,product_category_map.category_id, CONCAT(product_category.sort_id, product_category_map.sort_id) INTO gParentID,gCategoryID,gOldsort  
      FROM product_category AS product_category 
        LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
      WHERE product_category.status >= 0 AND product_category_map.product_id = inProductID AND product_category_map.category_id = gParentID;  
      
      
      IF gOldsort > 0 AND LOCATE('.', gPriority) = 0 THEN 
      SET gPriority = CONCAT(gOldsort, '.', gPriority);
      ELSEIF gOldsort > 0 AND LOCATE('.', gPriority) != 0 THEN
      SET gPriority = CONCAT(gOldsort, gPriority);
      END IF; 
      
      
      IF gParentID = 0 THEN
        LEAVE myloop;
      END IF; 
      
    END WHILE myloop;  
    
    RETURN gPriority;  
END$$

CREATE FUNCTION `get_product_category_priority` (`inID` INT(11)) RETURNS FLOAT NO SQL
    COMMENT '取得產品類別優先級別'
BEGIN
    DECLARE gParentID INT DEFAULT 0;
    DECLARE gOderID INT DEFAULT 0;
    DECLARE gPriority FLOAT DEFAULT 0;
    DECLARE gOldsort FLOAT DEFAULT 0;
    
    
    SELECT parent_id, sort_id INTO gParentID, gOderID FROM product_category WHERE id = inID;  
    
    
    SELECT sort_id INTO gOldsort FROM product_category WHERE id = gParentID; 
    
    
    SET gPriority = gOderID;  
    
    
    myloop:WHILE gParentID >= 0 DO
      SELECT parent_id,sort_id INTO gParentID,gOldsort  FROM product_category WHERE id = gParentID;  
      
      
      IF gOldsort > 0 AND LOCATE('.', gPriority) = 0 THEN 
      SET gPriority = CONCAT(gOldsort, '.', gPriority);
      ELSEIF gOldsort > 0 AND LOCATE('.', gPriority) != 0 THEN
      SET gPriority = CONCAT(gOldsort, gPriority);
      END IF; 
      
      
      IF gParentID = 0 THEN
      	LEAVE myloop;
      END IF; 
      
    END WHILE myloop;  
    
    RETURN gPriority;  
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- 資料表結構 `admin_auth`
--

CREATE TABLE `admin_auth` (
  `admin_user_id` int(11) NOT NULL COMMENT '管理員ID',
  `menu_sub_id` int(11) NOT NULL COMMENT '子選單ID'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理員權限';

--
-- 傾印資料表的資料 `admin_auth`
--

INSERT INTO `admin_auth` (`admin_user_id`, `menu_sub_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(2, 2),
(1, 3),
(2, 3),
(3, 3),
(1, 7),
(2, 7),
(3, 7),
(1, 9),
(2, 9),
(3, 9),
(1, 10),
(2, 10),
(3, 10),
(1, 22),
(2, 22),
(3, 22),
(1, 25),
(2, 25),
(3, 25),
(1, 26),
(2, 26),
(3, 26),
(1, 27),
(2, 27),
(3, 27),
(2, 28),
(2, 29),
(1, 38),
(1, 45),
(2, 45),
(3, 45),
(2, 49),
(2, 50),
(2, 51),
(2, 52),
(1, 59),
(2, 59),
(3, 59),
(3, 60),
(1, 61),
(2, 61),
(3, 61),
(1, 62),
(2, 62),
(3, 62),
(1, 63),
(2, 63),
(3, 63),
(1, 64),
(2, 64),
(3, 64),
(1, 65),
(2, 65),
(3, 65),
(1, 66),
(2, 66),
(3, 66),
(1, 67),
(2, 67),
(3, 67),
(1, 68),
(2, 68),
(3, 68),
(1, 69),
(2, 69),
(3, 69),
(1, 70),
(2, 70),
(3, 70),
(1, 71),
(2, 71),
(3, 71),
(1, 72),
(2, 72),
(3, 72),
(1, 73),
(2, 73),
(3, 73),
(2, 74),
(3, 74),
(1, 75),
(2, 75),
(3, 75),
(1, 76),
(1, 80),
(1, 81),
(1, 82);

-- --------------------------------------------------------

--
-- 資料表結構 `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT '管理員ID',
  `op_code` varchar(30) NOT NULL COMMENT '操作代碼',
  `op_content` varchar(50) NOT NULL COMMENT '操作內容',
  `op_ip` char(15) NOT NULL COMMENT '操作IP',
  `status` tinyint(3) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `user_id`, `op_code`, `op_content`, `op_ip`, `status`, `create_time`) VALUES
(1, 2, 'SEO_SET', 'SEO設定', '127.0.0.1', 1, '2018-08-22 11:03:42'),
(2, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-08-31 12:57:41'),
(3, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-04 15:16:18'),
(4, 2, 'MENU_ADD', '新增選單 ID: (17)', '127.0.0.1', 1, '2018-09-04 15:16:59'),
(5, 2, 'MENU_SUB_ADD', '新增子選單 ID: (25)', '127.0.0.1', 1, '2018-09-04 15:17:27'),
(6, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2018-09-04 15:17:31'),
(7, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2018-09-04 15:17:38'),
(8, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2018-09-04 15:17:54'),
(9, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-05 08:38:25'),
(10, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2018-09-05 08:39:02'),
(11, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2018-09-05 08:39:12'),
(12, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2018-09-05 08:39:15'),
(13, 2, 'MENU_ADD', '新增選單 ID: (18)', '127.0.0.1', 1, '2018-09-05 11:53:26'),
(14, 2, 'MENU_SUB_ADD', '新增子選單 ID: (26)', '127.0.0.1', 1, '2018-09-05 11:55:06'),
(15, 2, 'MENU_SUB_ADD', '新增子選單 ID: (27)', '127.0.0.1', 1, '2018-09-05 11:55:43'),
(16, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2018-09-05 11:55:53'),
(17, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2018-09-05 11:56:20'),
(18, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (1)', '127.0.0.1', 1, '2018-09-05 12:22:23'),
(19, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2018-09-05 12:25:36'),
(20, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2018-09-05 12:25:40'),
(21, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2018-09-05 12:25:43'),
(22, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (2)', '127.0.0.1', 1, '2018-09-05 12:25:49'),
(23, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (3)', '127.0.0.1', 1, '2018-09-05 12:25:54'),
(24, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (3)', '127.0.0.1', 1, '2018-09-05 12:26:03'),
(25, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (2)', '127.0.0.1', 1, '2018-09-05 12:26:33'),
(26, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (3)', '127.0.0.1', 1, '2018-09-05 12:26:50'),
(27, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (3)', '127.0.0.1', 1, '2018-09-05 12:26:55'),
(28, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (4)', '127.0.0.1', 1, '2018-09-05 12:29:01'),
(29, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (4)', '127.0.0.1', 1, '2018-09-05 12:36:53'),
(30, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (5)', '127.0.0.1', 1, '2018-09-05 15:34:39'),
(31, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (6)', '127.0.0.1', 1, '2018-09-05 15:34:45'),
(32, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (7)', '127.0.0.1', 1, '2018-09-05 15:34:49'),
(33, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (8)', '127.0.0.1', 1, '2018-09-05 16:34:39'),
(34, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (8)', '127.0.0.1', 1, '2018-09-05 16:34:52'),
(35, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-06 09:44:16'),
(36, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (8)', '127.0.0.1', 1, '2018-09-06 10:59:37'),
(37, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (9)', '127.0.0.1', 1, '2018-09-06 11:01:04'),
(38, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (10)', '127.0.0.1', 1, '2018-09-06 11:01:07'),
(39, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (11)', '127.0.0.1', 1, '2018-09-06 11:01:09'),
(40, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:12:34'),
(41, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:12:34'),
(42, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:12:34'),
(43, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:12:34'),
(44, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (12)', '127.0.0.1', 1, '2018-09-06 11:13:58'),
(45, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (13)', '127.0.0.1', 1, '2018-09-06 11:14:02'),
(46, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (14)', '127.0.0.1', 1, '2018-09-06 11:14:04'),
(47, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:15:15'),
(48, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:15:15'),
(49, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:15:15'),
(50, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (15)', '127.0.0.1', 1, '2018-09-06 11:15:51'),
(51, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (16)', '127.0.0.1', 1, '2018-09-06 11:15:55'),
(52, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (17)', '127.0.0.1', 1, '2018-09-06 11:15:58'),
(53, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (18)', '127.0.0.1', 1, '2018-09-06 11:16:32'),
(54, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (19)', '127.0.0.1', 1, '2018-09-06 11:16:35'),
(55, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:16:47'),
(56, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:16:47'),
(57, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (Array)', '127.0.0.1', 1, '2018-09-06 11:16:47'),
(58, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (2)', '127.0.0.1', 1, '2018-09-06 11:33:04'),
(59, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (2)', '127.0.0.1', 1, '2018-09-06 11:33:52'),
(60, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (2)', '127.0.0.1', 1, '2018-09-06 11:33:56'),
(61, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2018-09-06 11:37:00'),
(62, 2, 'MENU_SUB_ADD', '新增子選單 ID: (28)', '127.0.0.1', 1, '2018-09-06 11:39:30'),
(63, 2, 'MENU_SUB_ADD', '新增子選單 ID: (29)', '127.0.0.1', 1, '2018-09-06 11:40:18'),
(64, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2018-09-06 11:40:23'),
(65, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (28)', '127.0.0.1', 1, '2018-09-06 11:56:16'),
(66, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (29)', '127.0.0.1', 1, '2018-09-06 11:56:21'),
(67, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:17:22'),
(68, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:17:24'),
(69, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:17:26'),
(70, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:17:28'),
(71, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:19:41'),
(72, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (20)', '127.0.0.1', 1, '2018-09-06 12:19:59'),
(73, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (21)', '127.0.0.1', 1, '2018-09-06 12:20:03'),
(74, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (22)', '127.0.0.1', 1, '2018-09-06 12:20:07'),
(75, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:20:18'),
(76, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2018-09-06 12:20:24'),
(77, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (1)', '127.0.0.1', 1, '2018-09-06 12:29:41'),
(94, 2, 'PRODUCT_CATEGORY_ADD', '新增產品 ID: (17)', '127.0.0.1', 1, '2018-09-06 16:43:25'),
(95, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-07 09:41:24'),
(118, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:17:22'),
(119, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:18:06'),
(120, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:28:09'),
(121, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:28:38'),
(122, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:29:12'),
(123, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:29:27'),
(124, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:29:27'),
(125, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:34:37'),
(126, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:34:37'),
(127, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:34:37'),
(128, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:40:48'),
(129, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:45:02'),
(130, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 10:46:28'),
(131, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:01:26'),
(132, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:07:36'),
(133, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:11:19'),
(134, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:14:26'),
(135, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:14:57'),
(136, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:18:26'),
(137, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:18:53'),
(138, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:19:11'),
(139, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:19:25'),
(140, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:19:37'),
(141, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:19:55'),
(142, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:20:23'),
(143, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:20:47'),
(144, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:21:38'),
(145, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:22:20'),
(146, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:57:09'),
(147, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:58:29'),
(148, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 11:59:22'),
(149, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 12:05:45'),
(150, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 12:08:24'),
(151, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 12:10:07'),
(152, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 12:10:12'),
(153, 2, 'PRODUCT_DEL', '刪除產品 ID: (6)', '127.0.0.1', 1, '2018-09-07 12:19:40'),
(154, 2, 'PRODUCT_DEL', '刪除產品 ID: (11)', '127.0.0.1', 1, '2018-09-07 12:25:10'),
(155, 2, 'PRODUCT_DEL', '刪除產品 ID: (10)', '127.0.0.1', 1, '2018-09-07 12:25:12'),
(156, 2, 'PRODUCT_PICTURE_ADD_BY_PRODUCT', '修改新增 - 圖片列表顯示狀態', '127.0.0.1', 1, '2018-09-07 12:46:44'),
(157, 2, 'PRODUCT_PICTURE_ADD_BY_PRODUCT', '修改產品新增 - 圖片列表顯示狀態', '127.0.0.1', 1, '2018-09-07 12:47:35'),
(158, 2, 'PRODUCT_PICTURE_ADD_BY_PRODUCT', '修改產品新增 - 圖片列表顯示狀態', '127.0.0.1', 1, '2018-09-07 12:47:50'),
(159, 2, 'PRODUCT_PICTURE_ADD_BY_PRODUCT', '修改產品新增 - 圖片列表顯示狀態', '127.0.0.1', 1, '2018-09-07 12:47:54'),
(160, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 12:55:45'),
(162, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 14:15:09'),
(163, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 14:15:19'),
(164, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 14:15:34'),
(165, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 14:16:15'),
(166, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 14:17:22'),
(167, 2, 'PRODUCT_ADD', '新增產品 ID: (0)', '127.0.0.1', 1, '2018-09-07 15:00:42'),
(168, 2, 'PRODUCT_ADD', '新增產品 ID: (2)', '127.0.0.1', 1, '2018-09-07 15:02:24'),
(169, 2, 'PRODUCT_ADD', '新增產品 ID: (3)', '127.0.0.1', 1, '2018-09-07 15:02:31'),
(170, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 15:11:02'),
(171, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 15:11:08'),
(172, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 15:11:14'),
(173, 2, 'PRODUCT_DEL', '刪除產品 ID: (3)', '127.0.0.1', 1, '2018-09-07 15:12:46'),
(174, 2, 'PRODUCT_DEL', '刪除產品 ID: (2)', '127.0.0.1', 1, '2018-09-07 15:13:09'),
(175, 2, 'PRODUCT_ADD', '新增產品 ID: (4)', '127.0.0.1', 1, '2018-09-07 15:14:41'),
(176, 2, 'PRODUCT_DEL', '刪除產品 ID: (4)', '127.0.0.1', 1, '2018-09-07 15:14:44'),
(177, 2, 'PRODUCT_ADD', '新增產品 ID: (5)', '127.0.0.1', 1, '2018-09-07 15:15:15'),
(178, 2, 'PRODUCT_DEL', '刪除產品 ID: (5)', '127.0.0.1', 1, '2018-09-07 15:15:19'),
(179, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 15:16:46'),
(180, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2018-09-07 15:17:27'),
(181, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (1)', '127.0.0.1', 1, '2018-09-07 17:06:11'),
(182, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (2)', '127.0.0.1', 1, '2018-09-07 17:36:28'),
(183, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (3)', '127.0.0.1', 1, '2018-09-07 17:36:35'),
(184, 2, 'PRODUCT_SPEC_MODIFY_ADD', '新增產品 - 修改規格17', '127.0.0.1', 1, '2018-09-07 17:50:05'),
(185, 2, 'PRODUCT_SPEC_MODIFY_ADD', '新增產品 - 修改規格17', '127.0.0.1', 1, '2018-09-07 17:50:08'),
(186, 2, 'PRODUCT_SPEC_MODIFY_ADD', '新增產品 - 修改規格17', '127.0.0.1', 1, '2018-09-07 17:50:14'),
(187, 2, 'PRODUCT_SPEC_MODIFY_ADD', '新增產品 - 修改規格17', '127.0.0.1', 1, '2018-09-07 17:50:56'),
(188, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:54:41'),
(189, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:54:55'),
(190, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:55:07'),
(191, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:55:23'),
(192, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:55:40'),
(193, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:57:16'),
(194, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-07 17:57:22'),
(195, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (4)', '127.0.0.1', 1, '2018-09-07 18:04:19'),
(196, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (5)', '127.0.0.1', 1, '2018-09-07 18:07:14'),
(197, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (6)', '127.0.0.1', 1, '2018-09-07 18:07:28'),
(198, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (7)', '127.0.0.1', 1, '2018-09-07 18:07:40'),
(199, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (8)', '127.0.0.1', 1, '2018-09-07 18:07:55'),
(200, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (9)', '127.0.0.1', 1, '2018-09-07 18:08:05'),
(201, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (10)', '127.0.0.1', 1, '2018-09-07 18:08:57'),
(202, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (11)', '127.0.0.1', 1, '2018-09-07 18:11:17'),
(203, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (12)', '127.0.0.1', 1, '2018-09-07 18:12:27'),
(204, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (13)', '127.0.0.1', 1, '2018-09-07 18:12:30'),
(205, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (14)', '127.0.0.1', 1, '2018-09-07 18:12:38'),
(206, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (15)', '127.0.0.1', 1, '2018-09-07 18:12:54'),
(207, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (16)', '127.0.0.1', 1, '2018-09-07 18:15:59'),
(208, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (17)', '127.0.0.1', 1, '2018-09-07 18:16:21'),
(209, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-10 09:25:31'),
(211, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 10:41:50'),
(212, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-10 11:29:38'),
(213, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:40:46'),
(214, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:40:46'),
(215, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:42:02'),
(216, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2018-09-10 11:42:19'),
(219, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:47:29'),
(220, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:47:29'),
(221, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:48:22'),
(222, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 11:48:22'),
(231, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 12:03:23'),
(232, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 12:03:23'),
(233, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 12:33:10'),
(234, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (79)', '127.0.0.1', 1, '2018-09-10 15:24:57'),
(235, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 15:26:51'),
(236, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2018-09-10 15:37:46'),
(237, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-21 11:12:00'),
(238, 2, 'MENU_ADD', '新增選單 ID: (19)', '127.0.0.1', 1, '2018-09-21 16:55:07'),
(239, 2, 'MENU_ADD', '新增選單 ID: (20)', '127.0.0.1', 1, '2018-09-21 16:55:54'),
(240, 2, 'MENU_ADD', '修改選單 ID: (19)', '127.0.0.1', 1, '2018-09-21 16:56:01'),
(241, 2, 'MENU_ADD', '修改選單 ID: (20)', '127.0.0.1', 1, '2018-09-21 16:56:05'),
(242, 2, 'MENU_SUB_ADD', '新增子選單 ID: (30)', '127.0.0.1', 1, '2018-09-21 17:00:46'),
(243, 2, 'MENU_SUB_ADD', '新增子選單 ID: (31)', '127.0.0.1', 1, '2018-09-21 17:01:20'),
(244, 2, 'MENU_SUB_ADD', '新增子選單 ID: (32)', '127.0.0.1', 1, '2018-09-21 17:01:55'),
(245, 2, 'MENU_SUB_ADD', '新增子選單 ID: (33)', '127.0.0.1', 1, '2018-09-21 17:08:27'),
(246, 2, 'MENU_SUB_ADD', '新增子選單 ID: (34)', '127.0.0.1', 1, '2018-09-21 17:09:29'),
(247, 2, 'MENU_SUB_ADD', '新增子選單 ID: (35)', '127.0.0.1', 1, '2018-09-21 17:10:21'),
(248, 2, 'MENU_SUB_ADD', '新增子選單 ID: (36)', '127.0.0.1', 1, '2018-09-21 17:10:42'),
(249, 2, 'MENU_SUB_ADD', '新增子選單 ID: (37)', '127.0.0.1', 1, '2018-09-21 17:11:13'),
(250, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2018-09-21 17:11:20'),
(251, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2018-09-21 17:11:23'),
(252, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (30)', '127.0.0.1', 1, '2018-09-21 17:26:38'),
(253, 2, 'COIN_INFO_SET', '紅利資訊設定', '127.0.0.1', 1, '2018-09-21 17:29:16'),
(254, 2, 'COIN_INFO_SET', '紅利資訊設定', '127.0.0.1', 1, '2018-09-21 17:29:18'),
(255, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (31)', '127.0.0.1', 1, '2018-09-21 17:49:45'),
(256, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-25 09:09:12'),
(257, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:46:23'),
(258, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:46:27'),
(259, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:46:31'),
(260, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:46:35'),
(261, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:46:38'),
(262, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:48:54'),
(263, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:48:59'),
(264, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '127.0.0.1', 1, '2018-09-25 10:49:44'),
(265, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-25 11:30:42'),
(266, 2, 'COIN_RULES_ADD', '新增紅利自訂規則 ID: (2)', '127.0.0.1', 1, '2018-09-25 11:55:46'),
(267, 2, 'COIN_RULES_ADD', '新增紅利自訂規則 ID: (3)', '127.0.0.1', 1, '2018-09-25 11:57:04'),
(268, 2, 'COIN_RULES_EDIT', '修改紅利自訂規則 ID: (3)', '127.0.0.1', 1, '2018-09-25 12:03:55'),
(269, 2, 'COIN_RULES_EDIT', '修改紅利自訂規則 ID: (3)', '127.0.0.1', 1, '2018-09-25 12:04:05'),
(270, 2, 'COIN_RULES_EDIT', '修改紅利自訂規則 ID: (3)', '127.0.0.1', 1, '2018-09-25 12:04:14'),
(271, 2, 'COIN_RULES_ADD', '新增紅利自訂規則 ID: (4)', '127.0.0.1', 1, '2018-09-25 12:04:40'),
(272, 2, 'COIN_RULES_DEL', '刪除紅利自訂規則 ID: (4)', '127.0.0.1', 1, '2018-09-25 12:05:19'),
(273, 2, 'COIN_RULES_ADD', '新增紅利自訂規則 ID: (5)', '127.0.0.1', 1, '2018-09-25 12:06:02'),
(274, 2, 'COIN_RULES_DEL', '刪除紅利自訂規則 ID: (5)', '127.0.0.1', 1, '2018-09-25 12:06:05'),
(275, 2, 'COIN_RULES_EDIT', '修改紅利自訂規則 ID: (3)', '127.0.0.1', 1, '2018-09-25 14:39:04'),
(276, 2, 'MANUAL_COIN_ADD', '新增手動紅利 ID: (1)', '127.0.0.1', 1, '2018-09-25 16:26:31'),
(277, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-26 09:01:09'),
(278, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-09-27 09:00:59'),
(279, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (3)', '127.0.0.1', 1, '2018-09-27 09:17:36'),
(280, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-09-27 09:18:00'),
(281, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-09-27 09:20:19'),
(282, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (37)', '127.0.0.1', 1, '2018-09-27 11:19:35'),
(283, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (3)', '127.0.0.1', 1, '2018-09-27 12:44:26'),
(284, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-09-27 12:45:08'),
(285, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-09-27 12:45:24'),
(286, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-09-27 12:45:40'),
(287, 2, 'COMMON_COUPON_ADD', '新增通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 12:46:12'),
(288, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:02:31'),
(289, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:02:41'),
(290, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:08:40'),
(291, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:08:44'),
(292, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:10:16'),
(293, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:10:19'),
(294, 2, 'COMMON_COUPON_EDIT', '修改通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:10:24'),
(295, 2, 'COMMON_COUPON_DEL', '刪除通用coupon ID: (4)', '127.0.0.1', 1, '2018-09-27 14:19:21'),
(296, 2, 'COMMON_COUPON_ADD', '新增通用coupon ID: (5)', '127.0.0.1', 1, '2018-09-27 14:20:07'),
(297, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-10-01 11:26:40'),
(298, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-10-02 09:08:10'),
(299, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2018-10-02 09:59:42'),
(300, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-10-02 10:00:06'),
(301, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (2)', '127.0.0.1', 1, '2018-10-02 10:00:15'),
(302, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (3)', '127.0.0.1', 1, '2018-10-02 10:00:21'),
(303, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (1)', '127.0.0.1', 1, '2018-10-02 10:00:25'),
(304, 2, 'AUTO_COUPON_EDIT', '修改自動coupon ID: (1)', '127.0.0.1', 1, '2018-10-02 10:02:40'),
(306, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (7)', '127.0.0.1', 1, '2018-10-02 12:08:46'),
(307, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (8)', '127.0.0.1', 1, '2018-10-02 14:17:14'),
(308, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (9)', '127.0.0.1', 1, '2018-10-02 14:29:00'),
(309, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-10-12 15:47:42'),
(310, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-10-24 10:39:15'),
(311, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2018-10-24 10:39:21'),
(312, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-10-25 11:27:14'),
(313, 2, 'PRODUCT_CATEGORY_ADD', '新增產品 ID: (18)', '127.0.0.1', 1, '2018-10-25 11:27:34'),
(314, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-11-07 16:55:06'),
(315, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-11-08 09:19:40'),
(316, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-11-21 11:25:47'),
(317, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-11-23 10:46:07'),
(318, 2, 'MENU_ADD', '新增選單 ID: (21)', '127.0.0.1', 1, '2018-11-23 13:01:19'),
(319, 2, 'MENU_SUB_ADD', '新增子選單 ID: (38)', '127.0.0.1', 1, '2018-11-23 13:01:45'),
(320, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2018-11-23 13:01:49'),
(321, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2018-11-28 09:27:08'),
(322, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 11:48:37'),
(323, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 11:52:09'),
(324, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 11:57:38'),
(325, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 11:57:42'),
(326, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 12:01:18'),
(327, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 12:54:38'),
(328, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 12:54:52'),
(329, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 12:56:15'),
(330, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:09:20'),
(331, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:09:34'),
(332, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:10:47'),
(333, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:11:09'),
(334, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:12:42'),
(335, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:12:53'),
(336, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 14:13:02'),
(337, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 15:46:23'),
(338, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2018-11-28 15:52:47'),
(339, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-02-13 16:55:37'),
(340, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-04-16 11:35:12'),
(341, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-06-24 11:05:58'),
(342, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 12:35:51'),
(343, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 12:37:55'),
(344, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (92)', '127.0.0.1', 1, '2019-06-24 12:38:12'),
(345, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 12:38:45'),
(346, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2019-06-24 12:38:58'),
(347, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2019-06-24 12:39:11'),
(348, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (98)', '127.0.0.1', 1, '2019-06-24 12:39:31'),
(349, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2019-06-24 12:39:43'),
(350, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 12:40:18'),
(351, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2019-06-24 12:41:39'),
(352, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (115)', '127.0.0.1', 1, '2019-06-24 12:41:51'),
(353, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17', '127.0.0.1', 1, '2019-06-24 12:42:10'),
(354, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 12:44:47'),
(355, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 12:47:13'),
(356, 2, 'MENU_ADD', '修改選單 ID: (8)', '127.0.0.1', 1, '2019-06-24 12:54:18'),
(357, 2, 'MENU_ADD', '新增選單 ID: (22)', '127.0.0.1', 1, '2019-06-24 12:54:30'),
(358, 2, 'MENU_SUB_ADD', '新增子選單 ID: (39)', '127.0.0.1', 1, '2019-06-24 12:54:53'),
(359, 2, 'MENU_SUB_ADD', '新增子選單 ID: (40)', '127.0.0.1', 1, '2019-06-24 12:55:07'),
(360, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2019-06-24 12:55:13'),
(361, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2019-06-24 12:55:16'),
(362, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2019-06-24 18:02:44'),
(363, 2, 'PRODUCT_SET', '產品設定', '127.0.0.1', 1, '2019-06-24 18:03:12'),
(364, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2019-06-24 18:03:42'),
(365, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 18:04:08'),
(366, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-24 18:06:38'),
(367, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-06-25 09:11:31'),
(368, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-25 09:24:01'),
(369, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '127.0.0.1', 1, '2019-06-25 12:42:24'),
(370, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '127.0.0.1', 1, '2019-06-25 12:42:34'),
(371, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '127.0.0.1', 1, '2019-06-25 12:42:41'),
(372, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '127.0.0.1', 1, '2019-06-25 12:42:44'),
(373, 2, 'PRODUCT_ADD', '新增產品 ID: (1)', '127.0.0.1', 1, '2019-06-25 14:20:25'),
(374, 2, 'PRODUCT_ADD', '新增產品 ID: (1)', '127.0.0.1', 1, '2019-06-25 14:21:08'),
(375, 2, 'PRODUCT_CATEGORY_ADD', '新增產品 ID: (19)', '127.0.0.1', 1, '2019-06-25 14:23:05'),
(376, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-25 14:23:10'),
(377, 2, 'PRODUCT_ADD', '新增產品 ID: (2)', '127.0.0.1', 1, '2019-06-25 14:23:16'),
(378, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-25 14:23:19'),
(379, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-06-26 12:23:10'),
(380, 2, '1', 'PRODUCT_SPEC_MODIFY_ADD', '127.0.0.1', 1, '2019-06-26 15:05:59'),
(381, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-06-27 09:01:57'),
(382, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-06-28 09:10:53'),
(383, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:40:30'),
(384, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:42:26'),
(385, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:43:17'),
(386, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:44:03'),
(387, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:44:52'),
(388, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:45:32'),
(389, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 10:45:38'),
(390, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 11:38:25'),
(391, 2, 'PRODUCT_DEL', '刪除產品 ID: (10)', '127.0.0.1', 1, '2019-06-28 11:38:46'),
(392, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 11:47:33'),
(393, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 11:53:30'),
(394, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 11:53:56'),
(395, 2, 'PRODUCT_ADD', '新增產品', '127.0.0.1', 1, '2019-06-28 11:54:23'),
(396, 2, 'PRODUCT_INFO_EDIT', '修改產品 -  ID: (17)', '127.0.0.1', 1, '2019-06-28 11:55:48'),
(397, 2, 'PRODUCT_INFO_EDIT', '修改產品 -  ID: (17)', '127.0.0.1', 1, '2019-06-28 11:56:23'),
(398, 2, 'PRODUCT_INFO_EDIT', '修改產品 -  ID: (17)', '127.0.0.1', 1, '2019-06-28 11:56:52'),
(399, 2, 'PRODUCT_INFO_EDIT', '修改產品 -  ID: (17)', '127.0.0.1', 1, '2019-06-28 11:58:16'),
(400, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:03:02'),
(401, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品 ID:  - 列表顯示狀態 ID: 9', '127.0.0.1', 1, '2019-06-28 12:10:37'),
(402, 2, 'PRODUCT_INFO_EDIT', '修改產品 ID: (17) - 圖片', '127.0.0.1', 1, '2019-06-28 12:10:48'),
(403, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品 ID:  - 圖片列表顯示狀態 ID: 3', '127.0.0.1', 1, '2019-06-28 12:12:35'),
(404, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品 ID:  - 圖片列表顯示狀態 ID: 9', '127.0.0.1', 1, '2019-06-28 12:12:54'),
(405, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品 ID:  - 圖片列表顯示狀態 ID: 3', '127.0.0.1', 1, '2019-06-28 12:13:20'),
(406, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品 ID: 17 - 圖片列表顯示狀態 ID: 9', '127.0.0.1', 1, '2019-06-28 12:13:52'),
(407, 2, 'PRODUCT_PICTURE_ADD', '新增產品 ID: 17 - 圖片', '127.0.0.1', 1, '2019-06-28 12:14:52'),
(408, 2, 'PRODUCT_DEL', '刪除產品 產品ID: 17 圖片ID: (11)', '127.0.0.1', 1, '2019-06-28 12:18:43'),
(409, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: 17', '127.0.0.1', 1, '2019-06-28 12:19:19'),
(410, 2, 'OPERATION_LOGS_PICTURE_BY_LIST', '修改系統操作紀錄圖片列表顯示狀態 產品ID: 17 圖片ID: 12', '127.0.0.1', 1, '2019-06-28 12:19:28'),
(411, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: 17 圖片ID: 3', '127.0.0.1', 1, '2019-06-28 12:19:44'),
(412, 2, 'PRODUCT_DEL', '刪除產品圖片 產品ID: 17 圖片ID: (12)', '127.0.0.1', 1, '2019-06-28 12:19:59'),
(413, 2, 'OPERATION_LOGS_PICTURE_EDIT', '修改系統操作紀錄 - 圖片', '127.0.0.1', 1, '2019-06-28 12:21:46'),
(414, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:22:54'),
(415, 2, 'OPERATION_LOGS_DESCRIPTION_ADD', '新增系統操作紀錄產品描述 ID: (17) ID: (3)', '127.0.0.1', 1, '2019-06-28 12:26:35'),
(416, 2, 'PRODUCT_DESCRIPTION_ADD', '新增產品產品描述 ID: (17) ID: (4)', '127.0.0.1', 1, '2019-06-28 12:26:59'),
(417, 2, 'PRODUCT_DESCRIPTION_DEL', '刪除產品描述 產品ID: (17) 產品描述 (4)', '127.0.0.1', 1, '2019-06-28 12:29:25'),
(418, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 產品ID: (17) 產品描述 ID: (1)', '127.0.0.1', 1, '2019-06-28 12:31:42'),
(419, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品圖片 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:33:37'),
(420, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品產品描述 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:33:51'),
(421, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:34:31'),
(425, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品17 - 修改規格', '127.0.0.1', 1, '2019-06-28 12:40:02'),
(426, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品產品描述 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-06-28 12:41:39'),
(427, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-06-28 12:42:02'),
(428, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:46:23'),
(429, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:46:50'),
(430, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品圖片 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:47:06'),
(431, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (17)', '127.0.0.1', 1, '2019-06-28 12:47:45'),
(432, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (18)', '127.0.0.1', 1, '2019-06-28 12:48:07'),
(433, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (18)', '127.0.0.1', 1, '2019-06-28 12:48:10'),
(434, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (18)', '127.0.0.1', 1, '2019-06-28 12:48:12'),
(435, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (125)', '127.0.0.1', 1, '2019-06-28 12:48:14'),
(436, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (18) - 修改規格', '127.0.0.1', 1, '2019-06-28 12:48:22'),
(437, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (18) - 修改規格', '127.0.0.1', 1, '2019-06-28 12:48:36'),
(438, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-06-28 12:48:41'),
(439, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格19 ID: (126)', '127.0.0.1', 1, '2019-06-28 12:55:42'),
(440, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (19) - 修改規格', '127.0.0.1', 1, '2019-06-28 12:55:48'),
(441, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '127.0.0.1', 1, '2019-06-28 12:57:34'),
(442, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (19)', '127.0.0.1', 1, '2019-06-28 12:58:16'),
(443, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (19)', '127.0.0.1', 1, '2019-06-28 12:58:38'),
(444, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (19)', '127.0.0.1', 1, '2019-06-28 12:59:31'),
(445, 2, 'PRODUCT_DEL', '刪除產品 ID: (19)', '127.0.0.1', 1, '2019-06-28 14:02:46'),
(446, 2, 'PRODUCT_DEL', '刪除產品 ID: (19)', '127.0.0.1', 1, '2019-06-28 14:03:44'),
(447, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (20)', '127.0.0.1', 1, '2019-06-28 14:04:31'),
(448, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (20)', '127.0.0.1', 1, '2019-06-28 14:04:34'),
(449, 2, 'PRODUCT_DEL', '刪除產品 ID: (20)', '127.0.0.1', 1, '2019-06-28 14:05:05'),
(450, 2, 'MENU_ADD', '新增選單 ID: (23)', '127.0.0.1', 1, '2019-06-28 14:08:18'),
(451, 2, 'MENU_SUB_ADD', '新增子選單 ID: (41)', '127.0.0.1', 1, '2019-06-28 14:09:03'),
(452, 2, 'MENU_SUB_ADD', '新增子選單 ID: (42)', '127.0.0.1', 1, '2019-06-28 14:09:26'),
(453, 2, 'MENU_SUB_ADD', '新增子選單 ID: (43)', '127.0.0.1', 1, '2019-06-28 14:09:46'),
(454, 2, 'MENU_SUB_ADD', '新增子選單 ID: (44)', '127.0.0.1', 1, '2019-06-28 14:10:07'),
(455, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2019-06-28 14:10:12'),
(456, 2, 'MENU_ADD', '修改選單 ID: (23)', '127.0.0.1', 1, '2019-06-28 14:11:37'),
(457, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (21)', '127.0.0.1', 1, '2019-06-28 18:11:40'),
(458, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (21)', '127.0.0.1', 1, '2019-06-28 18:11:42'),
(459, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (21)', '127.0.0.1', 1, '2019-06-28 18:13:08'),
(460, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (21)', '127.0.0.1', 1, '2019-06-28 18:13:16'),
(461, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格21 ID: (127)', '127.0.0.1', 1, '2019-06-28 18:13:23'),
(462, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (21) - 修改規格', '127.0.0.1', 1, '2019-06-28 18:13:27'),
(463, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (21) - 修改規格', '127.0.0.1', 1, '2019-06-28 18:15:04'),
(464, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (22)', '127.0.0.1', 1, '2019-06-28 18:15:54'),
(465, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (23)', '127.0.0.1', 1, '2019-06-28 18:16:45'),
(466, 2, 'PRODUCT_DEL', '刪除產品 ID: (21)', '127.0.0.1', 1, '2019-06-28 18:16:56'),
(467, 2, 'PRODUCT_DEL', '刪除產品 ID: (22)', '127.0.0.1', 1, '2019-06-28 18:16:59'),
(468, 2, 'PRODUCT_DEL', '刪除產品 ID: (23)', '127.0.0.1', 1, '2019-06-28 18:17:00'),
(469, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-01 08:03:37'),
(470, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格17 ID: (144)', '127.0.0.1', 1, '2019-07-01 12:36:05'),
(471, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-07-01 12:36:09'),
(472, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-07-01 12:37:42'),
(473, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-02 08:13:53'),
(474, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-02 16:29:25'),
(475, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-04 10:07:54'),
(476, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-08 09:22:07'),
(477, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:29:40'),
(478, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:29:50'),
(479, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:30:00'),
(480, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:30:44'),
(481, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:31:00'),
(482, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:31:09'),
(483, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:31:42'),
(484, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:32:02'),
(485, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:32:26'),
(486, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (18)', '127.0.0.1', 1, '2019-07-08 10:45:14'),
(487, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (3)', '127.0.0.1', 1, '2019-07-08 14:08:47'),
(488, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (9)', '127.0.0.1', 1, '2019-07-08 14:08:49'),
(489, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (4)', '127.0.0.1', 1, '2019-07-08 14:08:52'),
(490, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (5)', '127.0.0.1', 1, '2019-07-08 14:08:54'),
(491, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (8)', '127.0.0.1', 1, '2019-07-08 14:08:56'),
(492, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (7)', '127.0.0.1', 1, '2019-07-08 14:08:59'),
(493, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (17)', '127.0.0.1', 1, '2019-07-08 14:09:08'),
(494, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (17) 圖片ID: 19', '127.0.0.1', 1, '2019-07-08 14:09:14'),
(495, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (15)', '127.0.0.1', 1, '2019-07-08 14:10:46'),
(496, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (16)', '127.0.0.1', 1, '2019-07-08 14:10:51'),
(497, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (17)', '127.0.0.1', 1, '2019-07-08 14:10:53'),
(498, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (18)', '127.0.0.1', 1, '2019-07-08 14:10:56'),
(499, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (19)', '127.0.0.1', 1, '2019-07-08 14:10:58'),
(500, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (20)', '127.0.0.1', 1, '2019-07-08 14:11:00'),
(501, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (17)', '127.0.0.1', 1, '2019-07-08 14:11:07'),
(502, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (17) 圖片ID: 25', '127.0.0.1', 1, '2019-07-08 14:11:12'),
(503, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (17)', '127.0.0.1', 1, '2019-07-08 14:18:28'),
(504, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (17) 圖片ID: (27)', '127.0.0.1', 1, '2019-07-08 14:18:34'),
(505, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-08 17:06:21'),
(506, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (18) - 修改規格', '127.0.0.1', 1, '2019-07-08 17:06:42'),
(507, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-09 08:27:49'),
(508, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:35:00'),
(509, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:35:00'),
(510, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (179)', '127.0.0.1', 1, '2019-07-09 08:36:30'),
(511, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:37:47'),
(512, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (192)', '127.0.0.1', 1, '2019-07-09 08:38:22'),
(513, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:39:09'),
(516, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:41:44'),
(517, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:41:44'),
(518, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (223)', '127.0.0.1', 1, '2019-07-09 08:41:54'),
(519, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:42:04'),
(520, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (254)', '127.0.0.1', 1, '2019-07-09 08:47:44'),
(521, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:50:45'),
(522, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (267)', '127.0.0.1', 1, '2019-07-09 08:53:04'),
(523, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:53:13'),
(524, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:53:30'),
(525, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 08:53:30'),
(526, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (289)', '127.0.0.1', 1, '2019-07-09 08:56:31'),
(527, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (290)', '127.0.0.1', 1, '2019-07-09 08:57:03'),
(530, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:04:57'),
(531, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:05:05'),
(532, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (297)', '127.0.0.1', 1, '2019-07-09 09:05:09'),
(533, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:05:17'),
(534, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:05:23'),
(535, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (303)', '127.0.0.1', 1, '2019-07-09 09:06:14'),
(536, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:06:48'),
(537, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:06:48'),
(538, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (322)', '127.0.0.1', 1, '2019-07-09 09:07:10'),
(539, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:17:15'),
(540, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:17:15'),
(541, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (335)', '127.0.0.1', 1, '2019-07-09 09:17:20'),
(542, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:17:28'),
(543, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:17:34'),
(544, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (344)', '127.0.0.1', 1, '2019-07-09 09:17:46'),
(545, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:17:52'),
(546, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:17:56'),
(547, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:18:04'),
(548, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:18:10'),
(549, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18 ID: (353)', '127.0.0.1', 1, '2019-07-09 09:18:16'),
(550, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:18:24'),
(551, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:18:28'),
(552, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (356)', '127.0.0.1', 1, '2019-07-09 09:31:39'),
(553, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:32:44'),
(554, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:34:07'),
(555, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:34:45'),
(556, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:34:52'),
(557, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:35:11'),
(558, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:38:07'),
(559, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:38:07'),
(560, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (362)', '127.0.0.1', 1, '2019-07-09 09:50:42'),
(561, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:50:50'),
(562, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:51:12'),
(563, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 09:52:28'),
(564, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:52:28'),
(565, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:54:40'),
(566, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:54:48'),
(567, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:54:55'),
(568, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:55:05'),
(569, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:55:09'),
(570, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:56:08'),
(571, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:56:47'),
(572, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 09:56:52'),
(573, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 10:04:37'),
(574, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (386)', '127.0.0.1', 1, '2019-07-09 10:06:19'),
(575, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 10:06:27'),
(576, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (393)', '127.0.0.1', 1, '2019-07-09 10:08:38'),
(577, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 10:08:46'),
(578, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (400)', '127.0.0.1', 1, '2019-07-09 10:09:53'),
(579, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 10:10:06'),
(580, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (407)', '127.0.0.1', 1, '2019-07-09 10:15:08'),
(581, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 10:15:33'),
(582, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 10:15:33'),
(583, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (413)', '127.0.0.1', 1, '2019-07-09 10:15:36'),
(584, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 10:16:46'),
(585, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (420)', '127.0.0.1', 1, '2019-07-09 10:19:41'),
(586, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 10:19:47'),
(587, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:18:57'),
(588, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:18:57'),
(589, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 11:20:06'),
(590, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 11:20:06'),
(591, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18) ID: (445)', '127.0.0.1', 1, '2019-07-09 11:21:02'),
(592, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格18', '127.0.0.1', 1, '2019-07-09 11:21:19'),
(593, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:24:13'),
(594, 2, 'PRODUCT_SPEC_CREATE', '產品產品描述 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:24:13'),
(595, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:24:53'),
(596, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:24:53'),
(597, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (18) - 修改規格', '127.0.0.1', 1, '2019-07-09 11:25:28'),
(598, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (18) 圖片ID: (14)', '127.0.0.1', 1, '2019-07-09 11:25:46'),
(599, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (18) 圖片ID: (13)', '127.0.0.1', 1, '2019-07-09 11:25:48'),
(600, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (18)', '127.0.0.1', 1, '2019-07-09 11:25:52'),
(601, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '192.168.0.16', 1, '2019-07-09 11:32:51'),
(602, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (17) 圖片ID: 23', '192.168.0.16', 1, '2019-07-09 11:35:10'),
(603, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (17) 圖片ID: 25', '192.168.0.16', 1, '2019-07-09 11:35:23'),
(604, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (1)', '127.0.0.1', 1, '2019-07-09 11:43:42'),
(605, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-10 08:18:13'),
(606, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '192.168.0.16', 1, '2019-07-10 08:23:47'),
(607, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (23)', '192.168.0.16', 1, '2019-07-10 08:24:58'),
(608, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (24)', '192.168.0.16', 1, '2019-07-10 08:25:02'),
(609, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (25)', '192.168.0.16', 1, '2019-07-10 08:25:10'),
(610, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (26)', '192.168.0.16', 1, '2019-07-10 08:25:20'),
(611, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (27)', '192.168.0.16', 1, '2019-07-10 08:25:37'),
(612, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (27)', '192.168.0.16', 1, '2019-07-10 08:25:47'),
(613, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (28)', '192.168.0.16', 1, '2019-07-10 08:25:55'),
(614, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (29)', '192.168.0.16', 1, '2019-07-10 08:26:08'),
(615, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (30)', '192.168.0.16', 1, '2019-07-10 08:26:15'),
(616, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (31)', '192.168.0.16', 1, '2019-07-10 08:26:24'),
(617, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (32)', '192.168.0.16', 1, '2019-07-10 08:26:29'),
(618, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (32)', '192.168.0.16', 1, '2019-07-10 08:26:36'),
(619, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:31:12'),
(620, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:31:29'),
(621, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:31:34'),
(622, 2, 'PRODUCT_DESCRIPTION_ADD', '新增產品描述 產品ID: (19) 產品描述 ID: (4)', '192.168.0.16', 1, '2019-07-10 08:37:13'),
(623, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:37:46'),
(624, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (19) - 修改規格', '192.168.0.16', 1, '2019-07-10 08:39:16'),
(625, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:39:31');
INSERT INTO `admin_logs` (`id`, `user_id`, `op_code`, `op_content`, `op_ip`, `status`, `create_time`) VALUES
(626, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:39:52'),
(627, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '192.168.0.16', 1, '2019-07-10 08:40:08'),
(628, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 產品ID: (19) 產品描述 ID: (4)', '192.168.0.16', 1, '2019-07-10 08:40:32'),
(629, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '127.0.0.1', 1, '2019-07-10 09:00:18'),
(630, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '127.0.0.1', 1, '2019-07-10 09:10:11'),
(631, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '127.0.0.1', 1, '2019-07-10 09:15:25'),
(632, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '127.0.0.1', 1, '2019-07-10 09:15:42'),
(633, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (2)', '192.168.0.16', 1, '2019-07-10 09:27:30'),
(634, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (23)', '192.168.0.16', 1, '2019-07-10 09:27:56'),
(635, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (24)', '192.168.0.16', 1, '2019-07-10 09:29:36'),
(636, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (25)', '192.168.0.16', 1, '2019-07-10 09:30:22'),
(637, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (26)', '192.168.0.16', 1, '2019-07-10 09:30:48'),
(638, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (27)', '192.168.0.16', 1, '2019-07-10 09:31:14'),
(639, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (28)', '192.168.0.16', 1, '2019-07-10 09:31:25'),
(640, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (31)', '192.168.0.16', 1, '2019-07-10 09:32:01'),
(641, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (32)', '192.168.0.16', 1, '2019-07-10 09:32:19'),
(642, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (29)', '192.168.0.16', 1, '2019-07-10 09:33:05'),
(643, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (30)', '192.168.0.16', 1, '2019-07-10 09:33:20'),
(644, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (33)', '192.168.0.16', 1, '2019-07-10 09:33:33'),
(645, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '192.168.0.16', 1, '2019-07-10 09:33:49'),
(646, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (19)', '192.168.0.16', 1, '2019-07-10 09:34:08'),
(647, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (20)', '192.168.0.16', 1, '2019-07-10 09:40:33'),
(648, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (20)', '192.168.0.16', 1, '2019-07-10 09:40:37'),
(649, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (20)', '192.168.0.16', 1, '2019-07-10 09:41:33'),
(650, 2, 'PRODUCT_DESCRIPTION_ADD', '新增產品描述 產品ID: (20) 產品描述 ID: (5)', '192.168.0.16', 1, '2019-07-10 09:41:54'),
(651, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (20)', '192.168.0.16', 1, '2019-07-10 09:41:58'),
(652, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格20', '192.168.0.16', 1, '2019-07-10 09:42:47'),
(653, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (20)', '192.168.0.16', 1, '2019-07-10 09:42:47'),
(654, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 產品ID: (20) 產品描述 ID: (5)', '192.168.0.16', 1, '2019-07-10 09:43:33'),
(655, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (20) - 修改規格', '192.168.0.16', 1, '2019-07-10 09:44:24'),
(656, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (20)', '192.168.0.16', 1, '2019-07-10 09:44:42'),
(657, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (5)', '192.168.0.16', 1, '2019-07-10 09:45:14'),
(658, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (5)', '192.168.0.16', 1, '2019-07-10 09:45:26'),
(659, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (5)', '192.168.0.16', 1, '2019-07-10 09:45:33'),
(660, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (5)', '192.168.0.16', 1, '2019-07-10 09:45:48'),
(661, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '192.168.0.16', 1, '2019-07-10 09:45:53'),
(662, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '192.168.0.16', 1, '2019-07-10 09:46:04'),
(663, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '192.168.0.16', 1, '2019-07-10 09:46:07'),
(664, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (2)', '192.168.0.16', 1, '2019-07-10 09:46:12'),
(665, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (21)', '192.168.0.16', 1, '2019-07-10 09:49:12'),
(666, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (21)', '192.168.0.16', 1, '2019-07-10 09:49:17'),
(667, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (21)', '192.168.0.16', 1, '2019-07-10 09:49:23'),
(668, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (21)', '192.168.0.16', 1, '2019-07-10 09:49:34'),
(669, 2, 'PRODUCT_DESCRIPTION_ADD', '新增產品描述 產品ID: (21) 產品描述 ID: (6)', '192.168.0.16', 1, '2019-07-10 09:50:38'),
(670, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (21)', '192.168.0.16', 1, '2019-07-10 09:50:42'),
(671, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (21) - 修改規格', '192.168.0.16', 1, '2019-07-10 09:51:13'),
(672, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (3)', '192.168.0.16', 1, '2019-07-10 09:52:02'),
(673, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (16)', '192.168.0.16', 1, '2019-07-10 09:52:13'),
(674, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (17)', '192.168.0.16', 1, '2019-07-10 09:52:22'),
(675, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:53:43'),
(676, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:53:46'),
(677, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:53:50'),
(678, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:53:55'),
(679, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:53:57'),
(680, 2, 'PRODUCT_DESCRIPTION_ADD', '新增產品描述 產品ID: (22) 產品描述 ID: (7)', '192.168.0.16', 1, '2019-07-10 09:55:33'),
(681, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:55:37'),
(682, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (22)', '192.168.0.16', 1, '2019-07-10 09:55:41'),
(683, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (22) - 修改規格', '192.168.0.16', 1, '2019-07-10 09:56:26'),
(684, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (18)', '192.168.0.16', 1, '2019-07-10 09:59:02'),
(685, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (18) - 修改規格', '192.168.0.16', 1, '2019-07-10 09:59:07'),
(686, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (2)', '192.168.0.16', 1, '2019-07-10 09:59:54'),
(687, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (2)', '192.168.0.16', 1, '2019-07-10 10:00:14'),
(688, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (10)', '127.0.0.1', 1, '2019-07-10 12:20:34'),
(689, 2, 'MANUAL_COUPON_DEL', '刪除手動coupon ID: (10)', '127.0.0.1', 1, '2019-07-10 12:22:17'),
(690, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (11)', '127.0.0.1', 1, '2019-07-10 12:22:37'),
(691, 2, 'MANUAL_COUPON_DEL', '刪除手動coupon ID: (11)', '127.0.0.1', 1, '2019-07-10 12:22:48'),
(692, 2, 'PRODUCT_STEP_EDIT', '修改產品步驟設定 ID: (5)', '192.168.0.16', 1, '2019-07-10 14:26:35'),
(693, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (12)', '127.0.0.1', 1, '2019-07-10 14:31:21'),
(694, 2, 'MANUAL_COUPON_DEL', '刪除手動coupon ID: (12)', '127.0.0.1', 1, '2019-07-10 14:31:32'),
(695, 2, 'MANUAL_COIN_ADD', '新增手動紅利 ID: (2)', '127.0.0.1', 1, '2019-07-10 14:41:54'),
(696, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '192.168.0.106', 1, '2019-07-11 15:43:31'),
(697, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '192.168.0.6', 1, '2019-07-12 09:05:13'),
(698, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-12 10:38:21'),
(699, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (10)', '127.0.0.1', 1, '2019-07-12 10:39:00'),
(700, 2, 'MANUAL_COUPON_DEL', '刪除手動coupon ID: (10)', '127.0.0.1', 1, '2019-07-12 10:39:08'),
(701, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (11)', '127.0.0.1', 1, '2019-07-12 10:39:52'),
(702, 2, 'MANUAL_COUPON_DEL', '刪除手動coupon ID: (11)', '127.0.0.1', 1, '2019-07-12 10:41:12'),
(703, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-16 08:22:48'),
(704, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-17 10:18:43'),
(705, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (18)', '127.0.0.1', 1, '2019-07-17 10:18:52'),
(706, 2, 'MESSAGE_ADD', '新增訊息 ID: (11)', '127.0.0.1', 1, '2019-07-17 11:10:56'),
(707, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-18 09:09:37'),
(708, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '192.168.0.6', 1, '2019-07-19 12:23:05'),
(709, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-19 14:26:42'),
(710, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (10)', '127.0.0.1', 1, '2019-07-19 14:56:34'),
(711, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-23 15:47:11'),
(712, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-26 12:35:36'),
(713, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-07-26 14:51:21'),
(714, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-07-26 14:55:43'),
(715, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (22) - 修改規格', '127.0.0.1', 1, '2019-07-26 14:59:31'),
(716, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-07-26 15:11:03'),
(717, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-26 17:29:06'),
(718, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-26 17:32:21'),
(719, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '127.0.0.1', 1, '2019-07-26 17:33:18'),
(720, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (22) - 修改規格', '127.0.0.1', 1, '2019-07-26 17:33:34'),
(721, 2, 'PRODUCT_EDIT', '修改產品 ID: ()', '127.0.0.1', 1, '2019-07-26 17:33:37'),
(722, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-29 09:27:44'),
(723, 2, 'MENU_SUB_ADD', '新增子選單 ID: (45)', '127.0.0.1', 1, '2019-07-29 09:44:36'),
(724, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2019-07-29 09:45:17'),
(725, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2019-07-29 09:45:20'),
(726, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-30 08:25:01'),
(727, 2, 'MEMBER_CATEGORY_CATEGORY_ADD', '新增會員分類分類 ID: (2)', '127.0.0.1', 1, '2019-07-30 10:10:29'),
(728, 2, 'MEMBER_CATEGORY_CATEGORY_EDIT', '修改會員分類分類 ID: (1)', '127.0.0.1', 1, '2019-07-30 10:11:46'),
(729, 2, 'MEMBER_CATEGORY_CATEGORY_EDIT', '修改會員分類分類 ID: (2)', '127.0.0.1', 1, '2019-07-30 10:14:26'),
(730, 2, 'MEMBER_CATEGORY_CATEGORY_EDIT', '修改會員分類分類 ID: (1)', '127.0.0.1', 1, '2019-07-30 10:14:30'),
(731, 2, 'MEMBER_CATEGORY_CATEGORY_DEL', '刪除會員分類分類 ID: (2)', '127.0.0.1', 1, '2019-07-30 10:18:33'),
(732, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2019-07-30 10:35:58'),
(733, 2, 'MEMBER_CATEGORY_CATEGORY_ADD', '新增會員分類分類 ID: (3)', '127.0.0.1', 1, '2019-07-30 10:40:58'),
(734, 2, 'MEMBER_CATEGORY_CATEGORY_DEL', '刪除會員分類分類 ID: (3)', '127.0.0.1', 1, '2019-07-30 10:41:09'),
(735, 2, 'MEMBER_CATEGORY_CATEGORY_ADD', '新增會員分類分類 ID: (4)', '127.0.0.1', 1, '2019-07-30 10:43:32'),
(736, 2, 'MEMBER_CATEGORY_CATEGORY_DEL', '刪除會員分類分類 ID: (4)', '127.0.0.1', 1, '2019-07-30 10:43:34'),
(737, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 14:58:15'),
(738, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 14:58:47'),
(739, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:03:14'),
(740, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:10:47'),
(741, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:11:03'),
(742, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:12:30'),
(743, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:14:23'),
(744, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:14:36'),
(745, 2, 'PRODUCT_DEL', '刪除產品 ID: (53)', '127.0.0.1', 1, '2019-07-30 15:16:43'),
(746, 2, 'PRODUCT_COPY', '產品複製 ID: (17)', '127.0.0.1', 1, '2019-07-30 15:17:03'),
(747, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (18) - 修改規格', '127.0.0.1', 1, '2019-07-30 15:27:44'),
(748, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-07-31 11:05:07'),
(749, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2019-07-31 11:35:48'),
(750, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2019-07-31 12:27:59'),
(751, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '127.0.0.1', 1, '2019-07-31 12:28:57'),
(752, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-31 15:10:37'),
(753, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-31 15:48:55'),
(754, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-31 15:51:09'),
(755, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-31 15:51:15'),
(756, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-31 15:51:23'),
(757, 2, 'ORDERS_EDIT', '修改訂單 ID: ()', '127.0.0.1', 1, '2019-07-31 15:51:49'),
(758, 2, 'PRODUCT_DEL', '刪除產品 ID: (54)', '127.0.0.1', 1, '2019-07-31 17:03:59'),
(759, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (17)', '127.0.0.1', 1, '2019-07-31 17:05:56'),
(760, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (17)', '127.0.0.1', 1, '2019-07-31 17:06:06'),
(761, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2019-08-01 08:40:56'),
(762, 2, 'MENU_SUB_ADD', '新增子選單 ID: (46)', '127.0.0.1', 1, '2019-08-01 08:52:44'),
(763, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2019-08-01 08:52:59'),
(764, 2, 'ORDERS_INFO_SET', '訂單資訊設定設定', '127.0.0.1', 1, '2019-08-01 08:56:13'),
(765, 2, 'ORDERS_INFO_SET', '訂單資訊設定設定', '127.0.0.1', 1, '2019-08-01 08:57:18'),
(766, 2, 'ORDERS_INFO_SET', '訂單資訊設定設定', '127.0.0.1', 1, '2019-08-01 08:57:20'),
(767, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2019-08-01 08:59:45'),
(768, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2019-08-01 08:59:46'),
(769, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2019-08-01 09:00:05'),
(770, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2019-08-01 09:00:07'),
(771, 2, 'MENU_SUB_DEL', '刪除子選單 ID: (46)', '127.0.0.1', 1, '2019-08-01 09:00:39'),
(772, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-01 09:20:04'),
(773, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '60.249.22.124', 1, '2019-08-01 09:20:11'),
(774, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-01 11:07:57'),
(775, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (17) 圖片ID: 21', '60.249.22.124', 1, '2019-08-01 11:15:33'),
(776, 2, 'MESSAGE_ADD', '新增訊息 ID: (12)', '60.249.22.124', 1, '2019-08-01 12:17:58'),
(777, 2, 'MESSAGE_DEL', '刪除訊息 ID: (12)', '60.249.22.124', 1, '2019-08-01 12:19:46'),
(778, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-02 17:21:04'),
(779, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-02 17:24:43'),
(780, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-02 17:24:45'),
(781, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-02 17:24:51'),
(782, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-02 17:24:52'),
(783, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-02 17:24:54'),
(784, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-02 17:24:55'),
(785, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-04 20:10:30'),
(786, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-05 13:24:21'),
(787, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-07 11:35:59'),
(788, 2, 'MENU_ADD', '新增選單 ID: (24)', '60.249.22.124', 1, '2019-08-07 11:36:17'),
(789, 2, 'MENU_SUB_ADD', '新增子選單 ID: (47)', '60.249.22.124', 1, '2019-08-07 11:36:40'),
(790, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2019-08-07 11:36:43'),
(791, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.124', 1, '2019-08-07 11:36:47'),
(792, 2, 'FREIGHT_LOCATION_ADD', '新增運費地點', '60.249.22.124', 1, '2019-08-07 11:37:06'),
(793, 2, 'FREIGHT_LOCATION_ADD', '新增運費地點', '60.249.22.124', 1, '2019-08-07 11:37:10'),
(794, 2, 'FREIGHT_LOCATION_EDIT', '修改運費地點 ID: (2)', '60.249.22.124', 1, '2019-08-07 11:37:14'),
(795, 2, 'FREIGHT_LOCATION_EDIT', '修改運費地點 ID: (2)', '60.249.22.124', 1, '2019-08-07 11:37:20'),
(796, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-08 12:28:53'),
(797, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-08 12:31:23'),
(798, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-08 12:47:42'),
(799, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '60.249.22.124', 1, '2019-08-08 12:48:30'),
(800, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-09 17:43:07'),
(801, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-12 10:38:42'),
(802, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-12 12:51:50'),
(803, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-13 12:52:52'),
(804, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-14 08:43:03'),
(805, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-14 16:03:17'),
(806, 2, 'MENU_SUB_ADD', '新增子選單 ID: (48)', '60.249.22.124', 1, '2019-08-14 16:03:58'),
(807, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2019-08-14 16:04:06'),
(808, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.124', 1, '2019-08-14 16:04:09'),
(809, 2, 'AUTO_COIN_EDIT', '修改自動紅利 ID: (1)', '60.249.22.124', 1, '2019-08-14 16:04:15'),
(810, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-15 15:52:39'),
(811, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (23)', '60.249.22.124', 1, '2019-08-15 15:52:51'),
(812, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (23)', '60.249.22.124', 1, '2019-08-15 15:52:57'),
(813, 1, 'PRODUCT_DEL', '刪除產品 ID: (23)', '60.249.22.124', 1, '2019-08-15 15:53:01'),
(814, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-15 17:07:07'),
(815, 2, 'FREIGHT_LOCATION_EDIT', '修改運費地點 ID: (1)', '60.249.22.124', 1, '2019-08-15 17:08:00'),
(816, 2, 'FREIGHT_LOCATION_EDIT', '修改運費地點 ID: (2)', '60.249.22.124', 1, '2019-08-15 17:08:36'),
(817, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-19 11:32:23'),
(818, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (17)', '60.249.22.124', 1, '2019-08-19 11:32:39'),
(819, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (17)', '60.249.22.124', 1, '2019-08-19 11:32:51'),
(820, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-22 09:39:11'),
(821, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-22 10:17:30'),
(822, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-22 12:27:17'),
(823, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-22 12:27:29'),
(824, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-22 12:27:43'),
(825, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-22 12:27:56'),
(826, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-22 12:32:12'),
(827, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-08-22 12:32:54'),
(828, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-22 16:38:32'),
(829, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-23 16:03:52'),
(830, 1, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (17) 圖片ID: 22', '60.249.22.124', 1, '2019-08-23 16:45:16'),
(831, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-26 11:35:55'),
(832, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-08-30 08:38:05'),
(833, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-08-30 09:16:39'),
(834, 1, 'PRODUCT_COPY', '產品複製 ID: (17)', '60.249.22.124', 1, '2019-08-30 09:17:19'),
(835, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-09-01 11:28:01'),
(836, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-09-02 08:45:41'),
(837, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (24)', '60.249.22.124', 1, '2019-09-02 08:46:38'),
(838, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (24)', '60.249.22.124', 1, '2019-09-02 08:47:24'),
(839, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-09-08 15:56:35'),
(840, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-10-28 11:23:05'),
(841, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-10-30 09:30:13'),
(842, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-10-30 10:48:52'),
(843, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-10-31 08:40:32'),
(844, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-11-01 08:35:25'),
(845, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-11-01 16:11:57'),
(846, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-11-18 09:44:25'),
(847, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-11-25 14:18:51'),
(848, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-11-29 10:32:53'),
(849, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2019-12-02 12:28:57'),
(850, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2019-12-31 11:33:45'),
(851, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-12-31 11:34:04'),
(852, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-12-31 11:34:12'),
(853, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2019-12-31 11:34:25'),
(854, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-01-02 15:27:28'),
(855, 2, 'MENU_SUB_ADD', '新增子選單 ID: (49)', '60.249.22.124', 1, '2020-01-02 15:28:25'),
(856, 2, 'MENU_SUB_EDIT', '修改子選單 ID: (49)', '60.249.22.124', 1, '2020-01-02 15:28:30'),
(857, 2, 'MENU_SUB_ADD', '新增子選單 ID: (50)', '60.249.22.124', 1, '2020-01-02 15:28:48'),
(858, 2, 'MENU_SUB_ADD', '新增子選單 ID: (51)', '60.249.22.124', 1, '2020-01-02 15:29:03'),
(859, 2, 'MENU_SUB_ADD', '新增子選單 ID: (52)', '60.249.22.124', 1, '2020-01-02 15:29:24'),
(860, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2020-01-02 15:29:29'),
(861, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-01-06 11:05:32'),
(862, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-01-08 14:43:46'),
(863, 2, 'COIN_INFO_SET', '紅利資訊設定', '60.249.22.124', 1, '2020-01-08 14:43:57'),
(864, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-01-13 12:35:59'),
(865, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (17) - 修改規格', '60.249.22.124', 1, '2020-01-13 12:39:46'),
(866, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-01-13 12:43:05'),
(867, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-01-15 10:00:28'),
(868, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-01-16 15:31:38'),
(869, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-01-17 08:56:39'),
(870, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (25)', '60.249.22.124', 1, '2020-01-17 08:56:48'),
(871, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (25)', '60.249.22.124', 1, '2020-01-17 08:56:50'),
(872, 2, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (25)', '60.249.22.124', 1, '2020-01-17 08:56:52'),
(873, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (25)', '60.249.22.124', 1, '2020-01-17 08:56:53'),
(874, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (25)', '60.249.22.124', 1, '2020-01-17 08:56:54'),
(875, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (25) - 修改規格', '60.249.22.124', 1, '2020-01-17 08:56:58'),
(876, 2, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (25)', '60.249.22.124', 1, '2020-01-17 08:56:59'),
(877, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-01-21 17:32:13'),
(878, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-02-04 12:20:43'),
(879, 1, 'MANUAL_COIN_ADD', '新增手動紅利 ID: (3)', '60.249.22.124', 1, '2020-02-04 12:41:45'),
(880, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-02-04 12:45:23'),
(881, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (11)', '60.249.22.124', 1, '2020-02-04 12:55:17'),
(882, 2, 'COIN_DEFAULT_RULES_SET', '紅利預設規則設定', '60.249.22.124', 1, '2020-02-04 14:19:44'),
(883, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-02-04 16:11:01'),
(884, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-02-13 14:13:24'),
(885, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-02-17 16:06:17'),
(886, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-03-05 11:24:24'),
(887, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-03-10 11:08:30'),
(888, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-04-23 12:53:36'),
(889, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-04-29 16:21:58'),
(890, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-04-29 16:22:20'),
(891, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-04-29 16:22:31'),
(892, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-04-29 16:29:46'),
(893, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-04-29 16:30:36'),
(894, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2020-04-29 16:30:49'),
(895, 2, 'QUESTION_ADD', '新增問卷 ID: (1)', '60.249.22.124', 1, '2020-04-29 16:56:56'),
(896, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-06 10:22:37'),
(897, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2020-05-06 10:23:51'),
(898, 2, 'MENU_DEL', '刪除選單 ID: (22)', '60.249.22.124', 1, '2020-05-06 10:24:17'),
(899, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-07 18:27:34'),
(900, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-05-07 18:27:40'),
(901, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-05-08 09:12:27'),
(902, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-08 09:16:15'),
(903, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-05-08 11:30:34'),
(904, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-08 16:14:37'),
(905, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-13 09:54:18'),
(906, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-05-13 09:54:59'),
(907, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '111.82.24.107', 1, '2020-05-13 10:02:20'),
(908, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-05-14 09:03:30'),
(909, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-14 09:03:42'),
(910, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-05-14 11:19:36'),
(911, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-14 11:19:43'),
(912, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-15 08:26:26'),
(913, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-05-21 14:38:07'),
(914, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-06-05 15:22:26'),
(915, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-05 15:22:38'),
(916, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-06-08 17:23:04'),
(917, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:23:17'),
(918, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:27:21'),
(919, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:28:47'),
(920, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:29:33'),
(921, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:29:45'),
(922, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:30:14'),
(923, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-08 17:30:28'),
(924, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-06-08 18:01:29'),
(925, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-06-09 14:42:36'),
(926, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-09 14:42:47'),
(927, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-06-15 15:12:00'),
(928, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-06-19 16:19:52'),
(929, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-19 16:20:14'),
(930, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-06-19 16:36:31'),
(931, 2, 'QUESTION_EDIT', '修改問卷 ID: (1)', '60.249.22.124', 1, '2020-06-19 16:37:01'),
(932, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-06-23 09:28:00'),
(933, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-07-02 10:05:45'),
(934, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-07-10 09:10:41'),
(935, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-07-20 15:16:20'),
(936, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-07-31 13:00:32'),
(937, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-07-31 14:42:04'),
(938, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-08-03 12:55:27'),
(939, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-08-05 11:14:23'),
(940, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-08-06 10:33:05'),
(941, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-08-06 16:34:20'),
(942, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-08-10 11:28:46'),
(943, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-08-12 11:03:40'),
(944, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-08-14 17:36:37'),
(945, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-08-21 16:11:58'),
(946, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-09-28 17:46:25'),
(947, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-09-29 09:23:38'),
(948, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-08 15:23:22'),
(949, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-16 10:21:46'),
(950, 1, 'INDEX_YOUTUBE_ADD', '新增首頁橫幅 ID: (1)', '60.249.22.124', 1, '2020-10-16 16:11:25'),
(951, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-19 14:22:50'),
(952, 1, 'SEO_ADD', '新增SEO ID: (4)', '60.249.22.124', 1, '2020-10-19 15:29:36'),
(953, 1, 'SEO_EDIT', '修改SEO ID: (4)', '60.249.22.124', 1, '2020-10-19 15:30:20'),
(954, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-21 12:38:06'),
(955, 1, 'ADMIN_ADD', '新增管理員 ID: (3)', '60.249.22.124', 1, '2020-10-21 12:38:31'),
(956, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-22 09:51:05'),
(957, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-10-22 09:51:31'),
(958, 2, 'QUESTION_ADD', '新增問卷 ID: (2)', '60.249.22.124', 1, '2020-10-22 09:52:51'),
(959, 2, 'NOTICE_ADD', '新增訊息 ID: (1)', '60.249.22.124', 1, '2020-10-22 09:57:55'),
(960, 2, 'NOTICE_ADD', '新增訊息 ID: (2)', '60.249.22.124', 1, '2020-10-22 09:58:57'),
(961, 2, 'PRODUCT_CATEGORY_MAP_SORT_EDIT', '修改產品順序 ID: ()', '60.249.22.124', 1, '2020-10-22 10:03:39'),
(962, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (25)', '60.249.22.124', 1, '2020-10-22 10:19:16'),
(963, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (25)', '60.249.22.124', 1, '2020-10-22 10:19:24'),
(964, 2, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (25)', '60.249.22.124', 1, '2020-10-22 10:19:29'),
(965, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (25)', '60.249.22.124', 1, '2020-10-22 10:19:34'),
(966, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (25) - 修改規格', '60.249.22.124', 1, '2020-10-22 10:19:44'),
(967, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (26)', '60.249.22.124', 1, '2020-10-22 10:20:11'),
(968, 2, 'COIN_RULES_ADD', '新增紅利自訂規則 ID: (4)', '60.249.22.124', 1, '2020-10-22 10:23:29'),
(969, 2, 'MANUAL_COIN_ADD', '新增手動紅利 ID: (4)', '60.249.22.124', 1, '2020-10-22 10:25:33'),
(970, 2, 'MANUAL_COUPON_ADD', '新增手動coupon ID: (12)', '60.249.22.124', 1, '2020-10-22 10:30:33'),
(971, 2, 'COMMON_COUPON_ADD', '新增通用coupon ID: (13)', '60.249.22.124', 1, '2020-10-22 10:31:27'),
(972, 2, 'MEMBER_ADD', '新增會員 ID: (5)', '60.249.22.124', 1, '2020-10-22 10:37:27'),
(973, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (27)', '60.249.22.124', 1, '2020-10-22 11:02:20'),
(974, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (27)', '60.249.22.124', 1, '2020-10-22 11:02:25'),
(975, 2, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (27) 檔案 ID: (1)', '60.249.22.124', 1, '2020-10-22 11:02:39'),
(976, 2, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (27)', '60.249.22.124', 1, '2020-10-22 11:02:53'),
(977, 2, 'PRODUCT_DESCRIPTION_ADD', '新增產品描述 產品ID: (27) ID: (10)', '60.249.22.124', 1, '2020-10-22 11:03:04'),
(978, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (27)', '60.249.22.124', 1, '2020-10-22 11:03:19'),
(979, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (27)', '60.249.22.124', 1, '2020-10-22 11:03:27'),
(980, 2, 'INDEX_BANNER_ADD', '新增首頁橫幅 ID: (1)', '60.249.22.124', 1, '2020-10-22 12:15:20'),
(981, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-10-23 10:01:03'),
(982, 2, 'COMMON_COUPON_ADD', '新增通用coupon ID: (14)', '60.249.22.124', 1, '2020-10-23 17:56:00'),
(983, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-26 09:47:35'),
(984, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-10-26 09:47:55'),
(985, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-10-27 09:39:15'),
(986, 2, 'CONTACT_ADD', '新增問題 ID: (1)', '60.249.22.124', 1, '2020-10-27 11:36:53'),
(987, 2, 'CONTACT_CATEGORY_EDIT', '修改問題分類 ID: (1)', '60.249.22.124', 1, '2020-10-27 11:36:56'),
(988, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (28)', '60.249.22.124', 1, '2020-10-27 14:50:19'),
(989, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (28)', '60.249.22.124', 1, '2020-10-27 15:03:56'),
(990, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (28)', '60.249.22.124', 1, '2020-10-27 15:21:01'),
(991, 2, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (28)', '60.249.22.124', 1, '2020-10-27 15:44:33'),
(992, 2, 'PRODUCT_DESCRIPTION_EDIT', '修改產品描述 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:08:58'),
(993, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:20:08'),
(994, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:20:12'),
(995, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:44:54'),
(996, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:45:03'),
(997, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:45:06'),
(998, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:45:15'),
(999, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:45:19'),
(1000, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:51:42'),
(1001, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:51:43'),
(1002, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:51:49'),
(1003, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:52:07'),
(1004, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格28', '60.249.22.124', 1, '2020-10-27 16:52:18'),
(1005, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:52:18'),
(1006, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 16:52:25'),
(1007, 2, 'PRODUCT_SPEC_CREATE_ADD', '新增產品 - 建立規格28', '60.249.22.124', 1, '2020-10-27 17:05:59'),
(1008, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 17:05:59'),
(1009, 2, 'PRODUCT_SPEC_CREATE', '產品規格價錢 ID: (28)', '60.249.22.124', 1, '2020-10-27 17:06:14'),
(1010, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (28) - 修改規格', '60.249.22.124', 1, '2020-10-27 17:09:26'),
(1011, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '60.249.22.124', 1, '2020-10-27 17:29:26'),
(1012, 2, 'LOGO_SET', '後台LOGO設定', '60.249.22.124', 1, '2020-10-27 17:30:08'),
(1013, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.155', 1, '2020-10-27 18:03:03'),
(1014, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-27 18:23:21'),
(1015, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-10-28 08:37:17'),
(1016, 1, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '60.249.22.124', 1, '2020-10-28 08:38:52'),
(1017, 1, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (2)', '60.249.22.124', 1, '2020-10-28 08:39:00'),
(1018, 1, 'INDEX_BANNER_ADD', '新增首頁橫幅 ID: (2)', '60.249.22.124', 1, '2020-10-28 08:58:08'),
(1019, 1, 'INDEX_BANNER_EDIT', '修改首頁橫幅 ID: (1)', '60.249.22.124', 1, '2020-10-28 09:09:38'),
(1020, 1, 'INDEX_BANNER_EDIT', '修改首頁橫幅 ID: (1)', '60.249.22.124', 1, '2020-10-28 09:10:56'),
(1021, 1, 'INDEX_INDEX_BANNER_DEL', '刪除首頁橫幅 ID: (2)', '60.249.22.124', 1, '2020-10-28 09:11:26'),
(1022, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-11-02 11:25:03'),
(1023, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-11-05 09:50:52'),
(1024, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-11-05 09:50:55'),
(1025, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-11-13 14:24:28'),
(1026, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2020-11-17 14:14:59'),
(1027, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-12-08 14:23:30'),
(1028, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2020-12-15 17:17:42'),
(1029, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-01-05 11:33:50'),
(1030, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-01-05 11:33:52'),
(1031, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-01-06 10:27:33'),
(1032, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-01-06 16:36:36'),
(1033, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-06 16:36:54'),
(1034, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-07 11:23:08'),
(1035, 2, 'PRODUCT_SPEC_MODIFY_EDIT', '修改產品規格價錢 ID: (27) - 修改規格', '60.249.22.124', 1, '2021-01-07 11:40:06'),
(1036, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-07 17:41:17'),
(1037, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-11 09:53:16'),
(1038, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-11 14:22:43'),
(1039, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-14 13:35:32'),
(1040, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-14 17:11:31'),
(1041, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-01-27 09:27:48'),
(1042, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-02-05 12:17:39'),
(1043, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-02-08 15:15:02'),
(1044, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-02-19 12:43:29'),
(1045, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-02-22 16:41:39'),
(1046, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-03-03 14:55:31'),
(1047, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-03-03 14:57:23'),
(1048, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-03-03 15:10:39'),
(1049, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-03-05 10:31:28'),
(1050, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-03-08 17:29:35'),
(1051, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-03-10 16:55:51'),
(1052, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-03-10 16:56:13'),
(1053, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-03-10 16:56:36'),
(1054, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-03-12 15:57:52'),
(1055, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-03-23 11:08:58'),
(1056, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-05-03 10:36:33'),
(1057, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-05-07 11:50:37'),
(1058, 1, 'PRODUCT_BELONG_CATEGORY_EDIT', '修改產品所在分類 ID: (27)', '60.249.22.124', 1, '2021-05-07 11:50:55'),
(1059, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-16 15:28:08'),
(1060, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-06-18 09:13:07'),
(1061, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-06-21 17:05:23'),
(1062, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-06-21 17:05:56'),
(1063, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-22 08:12:37'),
(1064, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-22 08:41:35'),
(1065, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-06-22 09:54:25'),
(1066, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.124', 1, '2021-06-22 09:55:57'),
(1067, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2021-06-22 09:56:06'),
(1068, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-06-22 09:56:59'),
(1069, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.124', 1, '2021-06-22 09:57:10'),
(1070, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-06-22 12:01:58'),
(1071, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.124', 1, '2021-06-22 12:17:01'),
(1072, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-22 12:17:26'),
(1073, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-22 12:18:51'),
(1074, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-22 12:48:48'),
(1075, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.124', 1, '2021-06-22 12:49:35'),
(1076, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-22 14:02:22'),
(1077, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-24 14:41:10'),
(1078, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-06-24 16:05:41'),
(1079, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-07-01 15:01:09'),
(1080, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-07-05 12:08:17'),
(1081, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.124', 1, '2021-07-07 10:04:32'),
(1082, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-07-07 10:30:58'),
(1083, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-07-07 10:48:22'),
(1084, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-07-07 11:00:45'),
(1085, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-04 10:09:45'),
(1086, 2, 'MENU_ADD', '修改選單 ID: (8)', '127.0.0.1', 1, '2021-10-04 10:20:19'),
(1087, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:12:15'),
(1088, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:12:15'),
(1089, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:12:15'),
(1090, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:12:15'),
(1091, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:12:15'),
(1092, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:10'),
(1093, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:10'),
(1094, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:10'),
(1095, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:10'),
(1096, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:10'),
(1097, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:37'),
(1098, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:37'),
(1099, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:37'),
(1100, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:37'),
(1101, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:13:37'),
(1102, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:21'),
(1103, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:21'),
(1104, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:21'),
(1105, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:21'),
(1106, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:21'),
(1107, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:36'),
(1108, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:36'),
(1109, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:36'),
(1110, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:36'),
(1111, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 11:15:36'),
(1112, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-04 12:10:12'),
(1113, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-04 12:12:18'),
(1114, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 12:12:34'),
(1115, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 12:12:34'),
(1116, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 12:12:34'),
(1117, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 12:12:34'),
(1118, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-04 12:12:34'),
(1119, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (0)', '127.0.0.1', 1, '2021-10-04 12:35:02'),
(1120, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (0)', '127.0.0.1', 1, '2021-10-04 12:43:42'),
(1121, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (0)', '127.0.0.1', 1, '2021-10-04 12:43:58'),
(1122, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (0)', '127.0.0.1', 1, '2021-10-04 12:47:26'),
(1123, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (0)', '127.0.0.1', 1, '2021-10-04 12:48:45'),
(1124, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (0)', '127.0.0.1', 1, '2021-10-04 12:50:12'),
(1125, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (2)', '127.0.0.1', 1, '2021-10-04 12:51:43'),
(1126, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (2)', '127.0.0.1', 1, '2021-10-04 12:52:49'),
(1127, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (2)', '127.0.0.1', 1, '2021-10-04 12:52:56'),
(1128, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-04 12:53:00'),
(1129, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-04 12:53:09'),
(1130, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (3)', '127.0.0.1', 1, '2021-10-04 14:04:43'),
(1131, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:14:11'),
(1132, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:23:33'),
(1133, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-04 14:27:46'),
(1134, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:28:04'),
(1135, 2, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:28:17'),
(1136, 2, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:28:21'),
(1137, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:29:01'),
(1138, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:29:04'),
(1139, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:30:05'),
(1140, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (3)', '127.0.0.1', 1, '2021-10-04 14:30:17'),
(1141, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:39:59'),
(1142, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:43:18'),
(1143, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:56:41'),
(1144, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:57:00'),
(1145, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:57:17'),
(1146, 2, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (1)', '127.0.0.1', 1, '2021-10-04 14:58:38'),
(1147, 2, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (2)', '127.0.0.1', 1, '2021-10-04 14:58:38'),
(1148, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (3)', '127.0.0.1', 1, '2021-10-04 14:59:11'),
(1149, 2, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (3)', '127.0.0.1', 1, '2021-10-04 15:00:17'),
(1150, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (4)', '127.0.0.1', 1, '2021-10-04 15:00:44'),
(1151, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-04 15:39:23'),
(1152, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-04 15:41:37'),
(1153, 2, 'MENU_ADD', '修改選單 ID: (8)', '127.0.0.1', 1, '2021-10-04 15:42:00'),
(1154, 2, 'MENU_ADD', '修改選單 ID: (16)', '127.0.0.1', 1, '2021-10-04 15:42:16'),
(1155, 2, 'MENU_SUB_EDIT', '修改子選單 ID: ()', '127.0.0.1', 1, '2021-10-04 15:42:46'),
(1156, 2, 'MENU_SUB_EDIT', '修改子選單 ID: ()', '127.0.0.1', 1, '2021-10-04 15:42:58'),
(1157, 2, 'MENU_SUB_EDIT', '修改子選單 ID: ()', '127.0.0.1', 1, '2021-10-04 15:43:04'),
(1158, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-10-04 15:56:39'),
(1159, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-10-04 15:56:45'),
(1160, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 09:02:42'),
(1161, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 09:10:16'),
(1162, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 09:10:45'),
(1163, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 11:46:12'),
(1164, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 16:10:49'),
(1165, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 16:13:32'),
(1166, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (1)', '127.0.0.1', 1, '2021-10-05 16:54:03'),
(1167, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-05 16:54:10'),
(1168, 2, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (1)', '127.0.0.1', 1, '2021-10-05 16:58:28'),
(1169, 2, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (1)', '127.0.0.1', 1, '2021-10-05 16:58:34'),
(1170, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-06 09:00:41'),
(1171, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 09:23:48'),
(1172, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-06 09:26:16'),
(1173, 2, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-10-06 10:01:02'),
(1174, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 10:02:01'),
(1175, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 10:19:14'),
(1176, 2, 'RECEIVING_INFO_SET', '收信管理設定', '127.0.0.1', 1, '2021-10-06 10:22:27'),
(1177, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (4)', '127.0.0.1', 1, '2021-10-06 10:33:16'),
(1178, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (3)', '127.0.0.1', 1, '2021-10-06 10:33:19'),
(1179, 2, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (4)', '127.0.0.1', 1, '2021-10-06 10:33:24'),
(1180, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 11:09:28'),
(1181, 2, 'CONNECTION_CATEGORY_CATEGORY_A', '新增聯絡分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 11:11:41'),
(1182, 2, 'CONNECTION_CATEGORY_CATEGORY_E', '修改聯絡分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 11:12:10'),
(1183, 2, 'CONNECTION_CATEGORY_CATEGORY_E', '修改聯絡分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 11:12:14'),
(1184, 2, 'CONNECTION_CATEGORY_CATEGORY_D', '刪除聯絡分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 11:21:05'),
(1185, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 12:00:52'),
(1186, 2, 'INDUSTRY_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 12:02:18'),
(1187, 2, 'INDUSTRY_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 12:08:54'),
(1188, 2, 'INDUSTRY_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-06 12:08:58'),
(1189, 2, 'INDUSTRY_CATEGORY_CATEGORY_EDI', '修改行業分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-06 12:09:03'),
(1190, 2, 'INDUSTRY_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (3)', '127.0.0.1', 1, '2021-10-06 12:09:07'),
(1191, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 12:22:40');
INSERT INTO `admin_logs` (`id`, `user_id`, `op_code`, `op_content`, `op_ip`, `status`, `create_time`) VALUES
(1192, 2, 'CONNECTION_LIST_EDIT', '修改聯絡列表 ID: (1)', '127.0.0.1', 1, '2021-10-06 16:29:35'),
(1193, 2, 'CONNECTION_LIST_EDIT', '修改聯絡列表 ID: (1)', '127.0.0.1', 1, '2021-10-06 16:29:46'),
(1194, 2, 'CONNECTION_LIST_EDIT', '修改聯絡列表 ID: (1)', '127.0.0.1', 1, '2021-10-06 16:30:08'),
(1195, 2, 'CONNECTION_LIST_EDIT', '修改聯絡列表 ID: (1)', '127.0.0.1', 1, '2021-10-06 17:01:23'),
(1196, 2, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-10-06 17:06:11'),
(1197, 2, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-10-06 17:06:16'),
(1198, 2, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-10-06 17:06:22'),
(1199, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-06 17:30:41'),
(1200, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 18:01:12'),
(1201, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 18:03:32'),
(1202, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 18:03:59'),
(1203, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-06 18:04:15'),
(1204, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (2)', '127.0.0.1', 1, '2021-10-06 18:10:19'),
(1205, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (3)', '127.0.0.1', 1, '2021-10-06 18:12:01'),
(1206, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 09:01:44'),
(1207, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (4)', '127.0.0.1', 1, '2021-10-07 10:26:25'),
(1208, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (2)', '127.0.0.1', 1, '2021-10-07 10:29:06'),
(1209, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-07 10:29:19'),
(1210, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (8)', '127.0.0.1', 1, '2021-10-07 11:08:31'),
(1211, 2, 'PRODUCT_INFO_SET', '產品資訊設定設定', '127.0.0.1', 1, '2021-10-07 12:01:13'),
(1212, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (3)', '127.0.0.1', 1, '2021-10-07 12:17:01'),
(1213, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (16)', '127.0.0.1', 1, '2021-10-07 12:17:01'),
(1214, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (17)', '127.0.0.1', 1, '2021-10-07 12:17:01'),
(1215, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (2)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1216, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (23)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1217, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (24)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1218, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (25)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1219, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (26)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1220, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (27)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1221, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (28)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1222, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (29)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1223, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (30)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1224, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (33)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1225, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (31)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1226, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (32)', '127.0.0.1', 1, '2021-10-07 12:17:03'),
(1227, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (34)', '127.0.0.1', 1, '2021-10-07 14:19:44'),
(1228, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (35)', '127.0.0.1', 1, '2021-10-07 14:23:11'),
(1229, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (35)', '127.0.0.1', 1, '2021-10-07 14:30:35'),
(1230, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (36)', '127.0.0.1', 1, '2021-10-07 14:30:44'),
(1231, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (4)', '127.0.0.1', 1, '2021-10-07 14:39:12'),
(1232, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (4)', '127.0.0.1', 1, '2021-10-07 14:39:24'),
(1233, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (36)', '127.0.0.1', 1, '2021-10-07 15:02:58'),
(1234, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (37)', '127.0.0.1', 1, '2021-10-07 15:27:06'),
(1235, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 15:55:36'),
(1236, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 16:02:37'),
(1237, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 16:21:27'),
(1238, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 16:28:28'),
(1239, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 16:30:03'),
(1240, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-07 17:04:30'),
(1241, 2, 'QUALITY_LIST_CATEGORY_ADD', '新增工業與品質列表分類 ID: (1)', '127.0.0.1', 1, '2021-10-07 17:04:43'),
(1242, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 17:10:29'),
(1243, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-07 18:19:46'),
(1244, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-08 16:34:51'),
(1245, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-12 09:06:42'),
(1246, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-12 10:25:25'),
(1247, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (38)', '127.0.0.1', 1, '2021-10-12 11:10:48'),
(1248, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (39)', '127.0.0.1', 1, '2021-10-12 11:11:46'),
(1249, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (39)', '127.0.0.1', 1, '2021-10-12 11:11:49'),
(1250, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (38)', '127.0.0.1', 1, '2021-10-12 11:30:31'),
(1251, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-12 11:42:32'),
(1252, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (1)', '127.0.0.1', 1, '2021-10-12 14:40:39'),
(1253, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (1)', '127.0.0.1', 1, '2021-10-12 14:40:46'),
(1254, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (2)', '127.0.0.1', 1, '2021-10-12 14:41:46'),
(1255, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (3)', '127.0.0.1', 1, '2021-10-12 14:42:06'),
(1256, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (29)', '127.0.0.1', 1, '2021-10-12 14:56:53'),
(1257, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (29)', '127.0.0.1', 1, '2021-10-12 14:56:56'),
(1258, 2, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (29) 檔案 ID: (2)', '127.0.0.1', 1, '2021-10-12 14:57:26'),
(1259, 2, 'PRODUCT_DEL', '刪除產品 ID: (29)', '127.0.0.1', 1, '2021-10-12 14:59:27'),
(1260, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (5)', '127.0.0.1', 1, '2021-10-12 16:10:05'),
(1261, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (6)', '127.0.0.1', 1, '2021-10-12 16:10:17'),
(1262, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (7)', '127.0.0.1', 1, '2021-10-12 16:14:49'),
(1263, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (5)', '127.0.0.1', 1, '2021-10-12 16:23:42'),
(1264, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (3)', '127.0.0.1', 1, '2021-10-12 16:37:05'),
(1265, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (3)', '127.0.0.1', 1, '2021-10-12 16:49:01'),
(1266, 2, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-10-12 17:14:55'),
(1267, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-10-12 17:15:09'),
(1268, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-10-12 17:19:33'),
(1269, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (2)', '127.0.0.1', 1, '2021-10-12 17:20:01'),
(1270, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-12 17:21:02'),
(1271, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-13 08:59:57'),
(1272, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (5)', '127.0.0.1', 1, '2021-10-13 09:40:48'),
(1273, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (6)', '127.0.0.1', 1, '2021-10-13 09:43:21'),
(1274, 2, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (6)', '127.0.0.1', 1, '2021-10-13 09:43:27'),
(1275, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (7)', '127.0.0.1', 1, '2021-10-13 09:44:33'),
(1276, 2, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (7)', '127.0.0.1', 1, '2021-10-13 09:44:38'),
(1277, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (6)', '127.0.0.1', 1, '2021-10-13 09:45:07'),
(1278, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-13 09:50:59'),
(1279, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (30)', '127.0.0.1', 1, '2021-10-13 10:20:44'),
(1280, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (30)', '127.0.0.1', 1, '2021-10-13 10:20:59'),
(1281, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (4)', '127.0.0.1', 1, '2021-10-13 10:52:58'),
(1282, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (5)', '127.0.0.1', 1, '2021-10-13 10:53:12'),
(1283, 2, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (30) 檔案 ID: (3)', '127.0.0.1', 1, '2021-10-13 11:36:01'),
(1284, 2, 'PRODUCT_FILE_DEL', '刪除檔案 產品ID: (30) 檔案ID: (3)', '127.0.0.1', 1, '2021-10-13 11:38:57'),
(1285, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (31)', '127.0.0.1', 1, '2021-10-13 14:46:04'),
(1286, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (32)', '127.0.0.1', 1, '2021-10-13 14:50:22'),
(1287, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (32)', '127.0.0.1', 1, '2021-10-13 14:50:44'),
(1288, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (32)', '127.0.0.1', 1, '2021-10-13 14:51:06'),
(1289, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (32)', '127.0.0.1', 1, '2021-10-13 14:51:15'),
(1290, 2, 'PRODUCT_DEL', '刪除產品 ID: (31)', '127.0.0.1', 1, '2021-10-13 14:51:26'),
(1291, 2, 'PRODUCT_DEL', '刪除產品 ID: (30)', '127.0.0.1', 1, '2021-10-13 14:51:32'),
(1292, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (33)', '127.0.0.1', 1, '2021-10-13 14:51:57'),
(1293, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (33)', '127.0.0.1', 1, '2021-10-13 14:52:02'),
(1294, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (33)', '127.0.0.1', 1, '2021-10-13 14:52:07'),
(1295, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (33)', '127.0.0.1', 1, '2021-10-13 14:52:11'),
(1296, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (34)', '127.0.0.1', 1, '2021-10-13 14:55:39'),
(1297, 2, 'PRODUCT_DEL', '刪除產品 ID: (34)', '127.0.0.1', 1, '2021-10-13 14:56:54'),
(1298, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (35)', '127.0.0.1', 1, '2021-10-13 14:58:31'),
(1299, 2, 'PRODUCT_DEL', '刪除產品 ID: (35)', '127.0.0.1', 1, '2021-10-13 14:59:09'),
(1300, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:03:27'),
(1301, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:03:31'),
(1302, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:03:34'),
(1303, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (5)', '127.0.0.1', 1, '2021-10-13 15:19:28'),
(1304, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (5)', '127.0.0.1', 1, '2021-10-13 15:20:55'),
(1305, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:24:12'),
(1306, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:31:02'),
(1307, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:31:27'),
(1308, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (36)', '127.0.0.1', 1, '2021-10-13 15:32:07'),
(1309, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (2)', '127.0.0.1', 1, '2021-10-13 15:53:18'),
(1310, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (3)', '127.0.0.1', 1, '2021-10-13 15:53:18'),
(1311, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (33)', '127.0.0.1', 1, '2021-10-13 15:53:47'),
(1312, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (33)', '127.0.0.1', 1, '2021-10-13 15:53:49'),
(1313, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-13 16:41:04'),
(1314, 2, 'TRADE_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-13 16:42:19'),
(1315, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '127.0.0.1', 1, '2021-10-13 16:45:54'),
(1316, 2, 'INQUIRE_CATEGORY_CATEGORY_ADD', '新增洽詢分類分類 ID: (1)', '127.0.0.1', 1, '2021-10-13 16:46:54'),
(1317, 2, 'MEMBER_CATEGORY_CATEGORY_ADD', '新增會員分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-13 17:50:28'),
(1318, 2, 'MEMBER_CATEGORY_CATEGORY_EDIT', '修改會員分類分類 ID: (2)', '127.0.0.1', 1, '2021-10-13 17:50:54'),
(1319, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-14 09:00:05'),
(1320, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '127.0.0.1', 1, '2021-10-15 08:59:22'),
(1321, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2021-10-15 14:43:57'),
(1322, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-10-15 14:47:19'),
(1323, 2, 'LOGO_SET', '後台LOGO設定', '60.249.22.124', 1, '2021-10-15 14:47:29'),
(1324, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '60.249.22.124', 1, '2021-10-15 14:48:11'),
(1325, 2, 'MENU_ADD', '修改選單 ID: (34)', '60.249.22.124', 1, '2021-10-15 14:49:29'),
(1326, 2, 'MENU_ADD', '修改選單 ID: (1)', '60.249.22.124', 1, '2021-10-15 14:49:36'),
(1327, 2, 'MENU_ADD', '修改選單 ID: (32)', '60.249.22.124', 1, '2021-10-15 14:50:21'),
(1328, 2, 'MENU_ADD', '修改選單 ID: (33)', '60.249.22.124', 1, '2021-10-15 14:50:32'),
(1329, 2, 'MENU_ADD', '修改選單 ID: (31)', '60.249.22.124', 1, '2021-10-15 14:50:54'),
(1330, 2, 'MENU_ADD', '修改選單 ID: (30)', '60.249.22.124', 1, '2021-10-15 14:51:09'),
(1331, 2, 'MENU_ADD', '修改選單 ID: (29)', '60.249.22.124', 1, '2021-10-15 14:51:25'),
(1332, 2, 'TRADE_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (2)', '60.249.22.124', 1, '2021-10-15 14:53:04'),
(1333, 2, 'INQUIRE_CATEGORY_CATEGORY_ADD', '新增洽詢分類分類 ID: (2)', '60.249.22.124', 1, '2021-10-15 15:19:47'),
(1334, 2, 'TRADE_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (3)', '60.249.22.124', 1, '2021-10-15 15:19:52'),
(1335, 2, 'QUALITY_LIST_CATEGORY_ADD', '新增工業與品質列表分類 ID: (2)', '60.249.22.124', 1, '2021-10-15 15:20:36'),
(1336, 2, 'QUALITY_LIST_CATEGORY_EDIT', '修改工業與品質列表分類 ID: (2)', '60.249.22.124', 1, '2021-10-15 15:20:43'),
(1337, 2, 'MEMBER_CATEGORY_CATEGORY_ADD', '新增會員分類分類 ID: (3)', '60.249.22.124', 1, '2021-10-15 15:21:05'),
(1338, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (6)', '60.249.22.124', 1, '2021-10-15 15:23:22'),
(1339, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '60.249.22.124', 1, '2021-10-15 15:23:27'),
(1340, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '60.249.22.124', 1, '2021-10-15 15:23:36'),
(1341, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '60.249.22.124', 1, '2021-10-15 15:27:23'),
(1342, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '60.249.22.124', 1, '2021-10-15 15:27:34'),
(1343, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (2)', '60.249.22.124', 1, '2021-10-15 15:27:58'),
(1344, 2, 'BANNER_PORTAL_CATEGORY_DEL', '刪除橫幅設定 ID: (1)', '60.249.22.124', 1, '2021-10-15 15:28:06'),
(1345, 2, 'BANNER_PORTAL_CATEGORY_DEL', '刪除橫幅設定 ID: (2)', '60.249.22.124', 1, '2021-10-15 15:28:06'),
(1346, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (3)', '60.249.22.124', 1, '2021-10-15 15:28:20'),
(1347, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-10-15 15:30:15'),
(1348, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (2)', '60.249.22.124', 1, '2021-10-15 15:30:25'),
(1349, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (8)', '60.249.22.124', 1, '2021-10-15 15:30:54'),
(1350, 2, 'CATALOG_LIST_CATEGORY_EDIT', '修改型錄列表分類 ID: (5)', '60.249.22.124', 1, '2021-10-15 15:33:43'),
(1351, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-10-15 17:03:00'),
(1352, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-10-15 17:06:54'),
(1353, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '60.249.22.124', 1, '2021-10-15 18:41:46'),
(1354, 2, 'MEMBER_CATEGORY_CATEGORY_DEL', '刪除會員分類分類 ID: (3)', '60.249.22.124', 1, '2021-10-15 18:41:51'),
(1355, 2, 'MEMBER_EDIT', '修改會員 ID: (1)', '60.249.22.124', 1, '2021-10-15 18:42:02'),
(1356, 2, 'INQUIRE_CATEGORY_CATEGORY_DEL', '刪除洽詢分類分類 ID: (2)', '60.249.22.124', 1, '2021-10-15 18:43:41'),
(1357, 2, 'TRADE_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (3)', '60.249.22.124', 1, '2021-10-15 19:06:50'),
(1358, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '125.230.52.147', 1, '2021-10-15 19:22:33'),
(1359, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (9)', '125.230.52.147', 1, '2021-10-15 19:23:18'),
(1360, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (4)', '125.230.52.147', 1, '2021-10-15 19:24:04'),
(1361, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (5)', '125.230.52.147', 1, '2021-10-15 19:25:04'),
(1362, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (32)', '125.230.52.147', 1, '2021-10-15 19:26:36'),
(1363, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (32)', '125.230.52.147', 1, '2021-10-15 19:26:39'),
(1364, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (32) 圖片ID: 47', '60.249.22.124', 1, '2021-10-15 19:28:05'),
(1365, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (37)', '125.230.52.147', 1, '2021-10-15 19:33:12'),
(1366, 2, 'MEMBER_CATEGORY_CATEGORY_DEL', '刪除會員分類分類 ID: (2)', '125.230.52.147', 1, '2021-10-15 19:36:44'),
(1367, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (4)', '125.230.52.147', 1, '2021-10-15 19:37:34'),
(1368, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (5)', '125.230.52.147', 1, '2021-10-15 19:37:34'),
(1369, 2, 'TRADE_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (4)', '125.230.52.147', 1, '2021-10-15 19:41:09'),
(1370, 2, 'TRADE_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (4)', '125.230.52.147', 1, '2021-10-15 19:41:13'),
(1371, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (8)', '125.230.52.147', 1, '2021-10-15 19:44:18'),
(1372, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (8)', '60.249.22.124', 1, '2021-10-15 19:44:39'),
(1373, 2, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (9)', '60.249.22.124', 1, '2021-10-15 19:44:45'),
(1374, 2, 'RECEIVING_INFO_SET', '收信管理設定', '125.230.52.147', 1, '2021-10-15 19:45:10'),
(1375, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (6)', '125.230.52.147', 1, '2021-10-15 19:51:40'),
(1376, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (5)', '60.249.22.124', 1, '2021-10-15 19:55:30'),
(1377, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (6)', '60.249.22.124', 1, '2021-10-15 19:55:32'),
(1378, 2, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (4)', '60.249.22.124', 1, '2021-10-15 19:57:03'),
(1379, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (7)', '60.249.22.124', 1, '2021-10-15 19:57:41'),
(1380, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (38)', '60.249.22.124', 1, '2021-10-15 19:58:15'),
(1381, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (38)', '60.249.22.124', 1, '2021-10-15 19:58:26'),
(1382, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (38)', '60.249.22.124', 1, '2021-10-15 19:58:31'),
(1383, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (7)', '60.249.22.124', 1, '2021-10-15 19:59:03'),
(1384, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '60.249.22.155', 1, '2021-10-15 20:09:44'),
(1385, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '60.249.22.155', 1, '2021-10-15 20:09:59'),
(1386, 2, 'MEMBER_CATEGORY_CATEGORY_ADD', '新增會員分類分類 ID: (4)', '125.230.51.202', 1, '2021-10-15 20:25:34'),
(1387, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (6)', '125.230.51.202', 1, '2021-10-15 20:25:48'),
(1388, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (7)', '125.230.51.202', 1, '2021-10-15 20:26:09'),
(1389, 2, 'PRODUCT_DEL', '刪除產品 ID: (32)', '125.230.51.202', 1, '2021-10-15 20:26:17'),
(1390, 2, 'PRODUCT_DEL', '刪除產品 ID: (33)', '125.230.51.202', 1, '2021-10-15 20:26:20'),
(1391, 2, 'PRODUCT_DEL', '刪除產品 ID: (36)', '125.230.51.202', 1, '2021-10-15 20:26:21'),
(1392, 2, 'PRODUCT_DEL', '刪除產品 ID: (37)', '125.230.51.202', 1, '2021-10-15 20:26:24'),
(1393, 2, 'PRODUCT_DEL', '刪除產品 ID: (38)', '125.230.51.202', 1, '2021-10-15 20:26:26'),
(1394, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (4)', '125.230.51.202', 1, '2021-10-15 20:27:04'),
(1395, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (7)', '125.230.51.202', 1, '2021-10-15 20:27:04'),
(1396, 2, 'INDUSTRY_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (2)', '125.230.51.202', 1, '2021-10-15 20:27:09'),
(1397, 2, 'INDUSTRY_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (3)', '125.230.51.202', 1, '2021-10-15 20:27:09'),
(1398, 2, 'CONNECTION_CATEGORY_CATEGORY_D', '刪除聯絡分類分類 ID: (1)', '125.230.51.202', 1, '2021-10-15 20:27:15'),
(1399, 2, 'TRADE_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (1)', '125.230.51.202', 1, '2021-10-15 20:27:34'),
(1400, 2, 'TRADE_CATEGORY_CATEGORY_DEL', '刪除行業分類分類 ID: (2)', '125.230.51.202', 1, '2021-10-15 20:27:34'),
(1401, 2, 'INQUIRE_CATEGORY_CATEGORY_DEL', '刪除洽詢分類分類 ID: (1)', '125.230.51.202', 1, '2021-10-15 20:27:38'),
(1402, 2, 'ADMIN_ADD', '修改管理員 ID: (1)', '125.230.51.202', 1, '2021-10-15 20:27:53'),
(1403, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (10)', '60.249.22.124', 1, '2021-10-15 20:29:47'),
(1404, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (8)', '60.249.22.124', 1, '2021-10-15 20:30:18'),
(1405, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (9)', '60.249.22.124', 1, '2021-10-15 20:30:37'),
(1406, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (10)', '60.249.22.124', 1, '2021-10-15 20:30:43'),
(1407, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (8)', '60.249.22.124', 1, '2021-10-15 20:31:58'),
(1408, 2, 'INDUSTRY_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (4)', '60.249.22.124', 1, '2021-10-15 20:32:08'),
(1409, 2, 'CONNECTION_CATEGORY_CATEGORY_A', '新增聯絡分類分類 ID: (2)', '60.249.22.124', 1, '2021-10-15 20:32:16'),
(1410, 2, 'TRADE_CATEGORY_CATEGORY_ADD', '新增行業分類分類 ID: (5)', '60.249.22.124', 1, '2021-10-15 20:33:03'),
(1411, 2, 'INQUIRE_CATEGORY_CATEGORY_ADD', '新增洽詢分類分類 ID: (3)', '60.249.22.124', 1, '2021-10-15 20:33:13'),
(1412, 2, 'INQUIRE_CATEGORY_CATEGORY_ADD', '新增洽詢分類分類 ID: (4)', '60.249.22.124', 1, '2021-10-15 20:33:19'),
(1413, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2021-10-15 20:39:48'),
(1414, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '39.8.227.45', 1, '2021-10-16 03:50:07'),
(1415, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-10-18 09:25:59'),
(1416, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-10-21 11:12:40'),
(1417, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2021-10-21 11:12:49'),
(1418, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-11-12 17:01:46'),
(1419, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-11-12 17:04:26'),
(1420, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-11-12 17:07:05'),
(1421, 2, 'BANNER_PORTAL_CATEGORY_DEL', '刪除橫幅設定 ID: (4)', '60.249.22.124', 1, '2021-11-12 17:07:19'),
(1422, 2, 'BANNER_PORTAL_CATEGORY_DEL', '刪除橫幅設定 ID: (3)', '60.249.22.124', 1, '2021-11-12 17:07:22'),
(1423, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (5)', '60.249.22.124', 1, '2021-11-12 17:14:50'),
(1424, 2, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (5)', '60.249.22.124', 1, '2021-11-12 17:15:07'),
(1425, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (1)', '60.249.22.124', 1, '2021-11-12 17:16:10'),
(1426, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (2)', '60.249.22.124', 1, '2021-11-12 17:16:12'),
(1427, 2, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (3)', '60.249.22.124', 1, '2021-11-12 17:16:14'),
(1428, 2, 'ADMIN_ADD', '修改管理員 ID: (2)', '60.249.22.124', 1, '2021-11-12 17:18:35'),
(1429, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (6)', '60.249.22.124', 1, '2021-11-12 17:23:55'),
(1430, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (6)', '60.249.22.124', 1, '2021-11-12 17:24:07'),
(1431, 2, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (7)', '60.249.22.124', 1, '2021-11-12 17:24:07'),
(1432, 2, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (5)', '60.249.22.124', 1, '2021-11-12 17:25:02'),
(1433, 2, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '60.249.22.124', 1, '2021-11-12 17:25:46'),
(1434, 2, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (7)', '60.249.22.124', 1, '2021-11-12 17:27:35'),
(1435, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-11-12 17:52:13'),
(1436, 2, 'LOGO_SET', '後台LOGO設定', '60.249.22.124', 1, '2021-11-12 17:52:38'),
(1437, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '60.249.22.124', 1, '2021-11-12 17:53:14'),
(1438, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '60.249.22.124', 1, '2021-11-12 17:53:31'),
(1439, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (8)', '60.249.22.124', 1, '2021-11-12 17:54:38'),
(1440, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (9)', '60.249.22.124', 1, '2021-11-12 17:55:35'),
(1441, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (10)', '60.249.22.124', 1, '2021-11-12 17:55:49'),
(1442, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (11)', '60.249.22.124', 1, '2021-11-12 17:56:03'),
(1443, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '60.249.22.124', 1, '2021-11-12 17:56:15'),
(1444, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '60.249.22.124', 1, '2021-11-12 17:58:44'),
(1445, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (12)', '60.249.22.124', 1, '2021-11-12 18:04:12'),
(1446, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (12)', '60.249.22.124', 1, '2021-11-12 18:04:41'),
(1447, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (13)', '60.249.22.124', 1, '2021-11-12 18:05:45'),
(1448, 2, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (13)', '60.249.22.124', 1, '2021-11-12 18:06:06'),
(1449, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (14)', '60.249.22.124', 1, '2021-11-12 18:07:00'),
(1450, 2, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (15)', '60.249.22.124', 1, '2021-11-12 18:07:50'),
(1451, 2, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (39)', '60.249.22.124', 1, '2021-11-12 18:08:41'),
(1452, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (39)', '60.249.22.124', 1, '2021-11-12 18:09:00'),
(1453, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (39)', '60.249.22.124', 1, '2021-11-12 18:09:09'),
(1454, 2, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (39) 圖片ID: (49)', '60.249.22.124', 1, '2021-11-12 18:09:15'),
(1455, 2, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (39)', '60.249.22.124', 1, '2021-11-12 18:09:58'),
(1456, 2, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (39)', '60.249.22.124', 1, '2021-11-12 18:10:01'),
(1457, 2, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (39)', '60.249.22.124', 1, '2021-11-12 18:10:36'),
(1458, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (11)', '60.249.22.124', 1, '2021-11-12 18:21:37'),
(1459, 2, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (12)', '60.249.22.124', 1, '2021-11-12 18:21:43'),
(1460, 2, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (11)', '60.249.22.124', 1, '2021-11-12 18:21:50'),
(1461, 2, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (12)', '60.249.22.124', 1, '2021-11-12 18:21:54'),
(1462, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (9)', '60.249.22.124', 1, '2021-11-12 18:22:30'),
(1463, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (9)', '60.249.22.124', 1, '2021-11-12 18:22:57'),
(1464, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (9)', '60.249.22.124', 1, '2021-11-12 18:23:14'),
(1465, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (11)', '60.249.22.124', 1, '2021-11-12 18:23:46'),
(1466, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (10)', '60.249.22.124', 1, '2021-11-12 18:24:14'),
(1467, 2, 'COMPANY_LIST_CATEGORY_ADD', '新增介紹列表分類 ID: (12)', '60.249.22.124', 1, '2021-11-12 18:24:47'),
(1468, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (11)', '60.249.22.124', 1, '2021-11-12 18:26:01'),
(1469, 2, 'QUALITY_LIST_CATEGORY_ADD', '新增工業與品質列表分類 ID: (3)', '60.249.22.124', 1, '2021-11-12 18:28:16'),
(1470, 2, 'QUALITY_LIST_CATEGORY_ADD', '新增工業與品質列表分類 ID: (4)', '60.249.22.124', 1, '2021-11-12 18:28:41'),
(1471, 2, 'CATALOG_LIST_CATEGORY_ADD', '新增型錄列表分類 ID: (7)', '60.249.22.124', 1, '2021-11-12 18:29:36'),
(1472, 2, 'PRODUCT_PICTURE_BY_LIST_SHOW_E', '修改產品圖片列表顯示狀態 產品ID: (39) 圖片ID: 50', '60.249.22.124', 1, '2021-11-12 18:31:03'),
(1473, 2, 'LOGIN_SUCCESS', '登入成功! (mukidev)', '60.249.22.124', 1, '2021-11-12 18:33:23'),
(1474, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '60.249.22.124', 1, '2021-11-12 18:34:43'),
(1475, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '60.249.22.124', 1, '2021-11-12 18:34:53'),
(1476, 2, 'NEWS_SINGLE_CATEGORY_ADD', '新增消息列表分類 ID: (8)', '60.249.22.124', 1, '2021-11-12 18:34:54'),
(1477, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (10)', '60.249.22.124', 1, '2021-11-12 18:35:02'),
(1478, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (10)', '60.249.22.124', 1, '2021-11-12 18:35:06'),
(1479, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (10)', '60.249.22.124', 1, '2021-11-12 18:35:20'),
(1480, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (10)', '60.249.22.124', 1, '2021-11-12 18:35:39'),
(1481, 2, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (11)', '60.249.22.124', 1, '2021-11-12 18:36:14'),
(1482, 2, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (11)', '60.249.22.124', 1, '2021-11-12 18:37:04'),
(1483, 2, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '60.249.22.124', 1, '2021-11-12 18:37:50'),
(1484, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2021-11-13 10:28:17'),
(1485, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.216.135.155', 1, '2021-11-13 16:55:30'),
(1486, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-08 00:00:42'),
(1487, 1, 'ADMIN_ADD', '修改管理員 ID: (3)', '127.0.0.1', 1, '2021-12-08 00:01:36'),
(1488, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-08 00:01:48'),
(1489, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-08 00:02:03'),
(1490, 1, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2021-12-08 00:03:28'),
(1491, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-08 11:48:24'),
(1492, 1, 'WEBSITE_INFO_SET', '網站資訊設定', '127.0.0.1', 1, '2021-12-08 11:50:46'),
(1493, 1, 'WEBSITE_INFO_SET', '網站資訊設定', '127.0.0.1', 1, '2021-12-08 11:50:58'),
(1494, 1, 'WEBSITE_INFO_SET', '網站資訊設定', '127.0.0.1', 1, '2021-12-08 11:51:12'),
(1495, 1, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-12-08 11:52:11'),
(1496, 1, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-12-08 11:52:16'),
(1497, 1, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '127.0.0.1', 1, '2021-12-08 11:53:33'),
(1498, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-08 11:55:35'),
(1499, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-08 11:55:53'),
(1500, 1, 'INDEX_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-12-08 11:56:52'),
(1501, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 16:29:20'),
(1502, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 17:04:07'),
(1503, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 17:20:11'),
(1504, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 17:20:42'),
(1505, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 17:21:33'),
(1506, 1, 'BANNER_PORTAL_CATEGORY_DEL', '刪除橫幅設定 ID: (5)', '127.0.0.1', 1, '2021-12-08 17:24:54'),
(1507, 1, 'BANNER_PORTAL_CATEGORY_DEL', '刪除橫幅設定 ID: (7)', '127.0.0.1', 1, '2021-12-08 17:24:57'),
(1508, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 17:25:18'),
(1509, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-08 20:29:53'),
(1510, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-10 10:53:39'),
(1511, 1, 'SEO_SET', 'SEO設定', '127.0.0.1', 1, '2021-12-10 10:54:15'),
(1512, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-10 11:21:07'),
(1513, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-10 11:29:17'),
(1514, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-10 11:29:44'),
(1515, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-10 11:30:03'),
(1516, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-12-10 12:17:50'),
(1517, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (2)', '127.0.0.1', 1, '2021-12-10 12:20:07'),
(1518, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '127.0.0.1', 1, '2021-12-10 12:22:00'),
(1519, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-11 12:33:01'),
(1520, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (6)', '127.0.0.1', 1, '2021-12-11 21:48:20'),
(1521, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (8)', '127.0.0.1', 1, '2021-12-11 21:49:53'),
(1522, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (9)', '127.0.0.1', 1, '2021-12-11 21:50:17'),
(1523, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (10)', '127.0.0.1', 1, '2021-12-11 21:50:47'),
(1524, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (11)', '127.0.0.1', 1, '2021-12-11 21:50:55'),
(1525, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '127.0.0.1', 1, '2021-12-11 22:56:38'),
(1526, 1, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (10)', '127.0.0.1', 1, '2021-12-11 22:56:45'),
(1527, 1, 'NEWS_SINGLE_DEL', '刪除消息列表 ID: (11)', '127.0.0.1', 1, '2021-12-11 22:56:47'),
(1528, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-12 23:55:04'),
(1529, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '127.0.0.1', 1, '2021-12-13 00:01:23'),
(1530, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (12)', '127.0.0.1', 1, '2021-12-13 00:08:36'),
(1531, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (13)', '127.0.0.1', 1, '2021-12-13 00:09:01'),
(1532, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-15 16:58:59'),
(1533, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-18 14:08:20'),
(1534, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 14:09:26'),
(1535, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 14:09:28'),
(1536, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 14:09:42'),
(1537, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 14:09:44'),
(1538, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 14:14:50'),
(1539, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (40)', '127.0.0.1', 1, '2021-12-18 14:33:35'),
(1540, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (40)', '127.0.0.1', 1, '2021-12-18 14:33:39'),
(1541, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 14:42:49'),
(1542, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (40)', '127.0.0.1', 1, '2021-12-18 14:44:47'),
(1543, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (40)', '127.0.0.1', 1, '2021-12-18 14:44:52'),
(1544, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 15:10:07'),
(1545, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (39)', '127.0.0.1', 1, '2021-12-18 15:10:08'),
(1546, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (41)', '127.0.0.1', 1, '2021-12-18 15:10:50'),
(1547, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (41)', '127.0.0.1', 1, '2021-12-18 15:10:59'),
(1548, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (41)', '127.0.0.1', 1, '2021-12-18 15:11:05'),
(1549, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-19 19:23:08'),
(1550, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-23 20:13:16'),
(1551, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:15:44'),
(1552, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:15:58'),
(1553, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:16:13'),
(1554, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:16:38'),
(1555, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:19:06'),
(1556, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:29:00'),
(1557, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (1)', '127.0.0.1', 1, '2021-12-23 20:37:53'),
(1558, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (16)', '127.0.0.1', 1, '2021-12-23 20:38:03'),
(1559, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '127.0.0.1', 1, '2021-12-23 20:38:15'),
(1560, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (9)', '127.0.0.1', 1, '2021-12-23 20:38:19'),
(1561, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (14)', '127.0.0.1', 1, '2021-12-23 20:38:19'),
(1562, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (10)', '127.0.0.1', 1, '2021-12-23 20:38:21'),
(1563, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (15)', '127.0.0.1', 1, '2021-12-23 20:38:21'),
(1564, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (11)', '127.0.0.1', 1, '2021-12-23 20:38:23'),
(1565, 1, 'PRODUCT_DEL', '刪除產品 ID: (39)', '127.0.0.1', 1, '2021-12-24 00:17:41'),
(1566, 1, 'PRODUCT_DEL', '刪除產品 ID: (40)', '127.0.0.1', 1, '2021-12-24 00:17:44'),
(1567, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-24 10:15:44'),
(1568, 1, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (41) 圖片ID: (52)', '127.0.0.1', 1, '2021-12-24 10:17:15'),
(1569, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 10:17:19'),
(1570, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 10:17:23'),
(1571, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (12)', '127.0.0.1', 1, '2021-12-24 12:36:23'),
(1572, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (12)', '127.0.0.1', 1, '2021-12-24 12:45:06'),
(1573, 1, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (8)', '127.0.0.1', 1, '2021-12-24 13:02:43'),
(1574, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '127.0.0.1', 1, '2021-12-24 13:06:44'),
(1575, 1, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (12)', '127.0.0.1', 1, '2021-12-24 13:07:41'),
(1576, 1, 'NEWS_CATEGORY_CATEGORY_EDIT', '修改消息分類分類 ID: (1)', '127.0.0.1', 1, '2021-12-24 14:04:16'),
(1577, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:15:10'),
(1578, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:15:57'),
(1579, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:18:29'),
(1580, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:19:02'),
(1581, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:19:34'),
(1582, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:19:57'),
(1583, 1, 'PRODUCT_DEL', '刪除產品 ID: (41)', '127.0.0.1', 1, '2021-12-24 14:20:13'),
(1584, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (42)', '127.0.0.1', 1, '2021-12-24 14:20:31'),
(1585, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (43)', '127.0.0.1', 1, '2021-12-24 14:22:18'),
(1586, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (44)', '127.0.0.1', 1, '2021-12-24 14:24:06'),
(1587, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (45)', '127.0.0.1', 1, '2021-12-24 14:27:15'),
(1588, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (46)', '127.0.0.1', 1, '2021-12-24 14:27:29'),
(1589, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 14:28:25'),
(1590, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 14:28:44'),
(1591, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 14:28:48'),
(1592, 1, 'PRODUCT_DEL', '刪除產品 ID: (42)', '127.0.0.1', 1, '2021-12-24 14:28:59'),
(1593, 1, 'PRODUCT_DEL', '刪除產品 ID: (43)', '127.0.0.1', 1, '2021-12-24 14:29:01'),
(1594, 1, 'PRODUCT_DEL', '刪除產品 ID: (44)', '127.0.0.1', 1, '2021-12-24 14:29:03'),
(1595, 1, 'PRODUCT_DEL', '刪除產品 ID: (45)', '127.0.0.1', 1, '2021-12-24 14:29:05'),
(1596, 1, 'PRODUCT_DEL', '刪除產品 ID: (46)', '127.0.0.1', 1, '2021-12-24 14:29:07'),
(1597, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (2)', '127.0.0.1', 1, '2021-12-24 15:14:58'),
(1598, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (8)', '127.0.0.1', 1, '2021-12-24 15:17:40'),
(1599, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (8)', '127.0.0.1', 1, '2021-12-24 15:18:02'),
(1600, 1, 'CONNECTION_LIST_EDIT', '修改聯絡列表 ID: (18)', '127.0.0.1', 1, '2021-12-24 18:23:40'),
(1601, 1, 'BANNER_PORTAL_CATEGORY_EDIT', '修改橫幅設定 ID: (8)', '127.0.0.1', 1, '2021-12-24 18:25:14'),
(1602, 1, 'RECEIVING_INFO_SET', '收信管理設定', '127.0.0.1', 1, '2021-12-24 19:50:47'),
(1603, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-24 19:52:19'),
(1604, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-24 20:10:46'),
(1605, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-24 20:11:13'),
(1606, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2021-12-24 20:11:19'),
(1607, 1, 'WEBSITE_INFO_SET', '網站資訊設定', '127.0.0.1', 1, '2021-12-24 20:13:20'),
(1608, 1, 'WEBSITE_INFO_SET', '網站資訊設定', '127.0.0.1', 1, '2021-12-24 20:13:28'),
(1609, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-24 20:26:30'),
(1610, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-24 20:43:51'),
(1611, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2021-12-24 20:56:51'),
(1612, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2021-12-24 22:43:10'),
(1613, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2021-12-24 22:43:21'),
(1614, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (12)', '127.0.0.1', 1, '2021-12-24 22:43:38'),
(1615, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 22:45:39'),
(1616, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 22:45:41'),
(1617, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (48)', '127.0.0.1', 1, '2021-12-24 22:49:01'),
(1618, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (49)', '127.0.0.1', 1, '2021-12-24 22:50:57'),
(1619, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (49)', '127.0.0.1', 1, '2021-12-24 22:51:04'),
(1620, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '127.0.0.1', 1, '2021-12-24 22:51:08'),
(1621, 1, 'PRODUCT_DEL', '刪除產品 ID: (48)', '127.0.0.1', 1, '2021-12-24 22:51:12'),
(1622, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 22:51:17'),
(1623, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 22:52:05'),
(1624, 1, 'PRODUCT_PICTURE_DEL', '刪除產品圖片 產品ID: (47) 圖片ID: (54)', '127.0.0.1', 1, '2021-12-24 22:52:09'),
(1625, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 22:52:12'),
(1626, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (47)', '127.0.0.1', 1, '2021-12-24 22:52:17'),
(1627, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (16)', '127.0.0.1', 1, '2021-12-24 22:53:25'),
(1628, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '127.0.0.1', 1, '2021-12-24 22:53:34'),
(1629, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2021-12-25 01:42:53'),
(1630, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.216.16.227', 1, '2021-12-25 19:34:33'),
(1631, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '49.216.16.227', 1, '2021-12-25 20:27:41'),
(1632, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '49.216.16.227', 1, '2021-12-25 20:27:57'),
(1633, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '49.216.16.227', 1, '2021-12-25 20:31:43'),
(1634, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.150.218.219', 1, '2021-12-26 19:10:22'),
(1635, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2021-12-27 11:35:16'),
(1636, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (8)', '180.177.36.251', 1, '2021-12-27 11:35:28'),
(1637, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.213.164', 1, '2021-12-27 12:49:15'),
(1638, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (16)', '114.43.213.164', 1, '2021-12-27 13:00:01'),
(1639, 1, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (9)', '114.43.213.164', 1, '2021-12-27 13:38:51'),
(1640, 1, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (10)', '114.43.213.164', 1, '2021-12-27 14:40:40'),
(1641, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (17)', '114.43.213.164', 1, '2021-12-27 16:11:13'),
(1642, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.188.79', 1, '2022-01-05 09:09:32'),
(1643, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.136.234.22', 1, '2022-01-05 14:06:20'),
(1644, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.209.203', 1, '2022-01-06 08:55:12'),
(1645, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (18)', '114.43.209.203', 1, '2022-01-06 15:32:03'),
(1646, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (19)', '114.43.209.203', 1, '2022-01-06 15:33:24'),
(1647, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.167.165.80', 1, '2022-01-06 16:08:42'),
(1648, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (20)', '114.43.209.203', 1, '2022-01-06 18:21:10'),
(1649, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (21)', '114.43.209.203', 1, '2022-01-06 18:21:34'),
(1650, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (22)', '114.43.209.203', 1, '2022-01-06 18:22:03'),
(1651, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (23)', '114.43.209.203', 1, '2022-01-06 18:28:04'),
(1652, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (8)', '114.43.209.203', 1, '2022-01-06 19:04:32'),
(1653, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '114.43.209.203', 1, '2022-01-06 19:06:35'),
(1654, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '114.43.209.203', 1, '2022-01-06 19:08:18'),
(1655, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '114.43.209.203', 1, '2022-01-06 19:10:07'),
(1656, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (10)', '114.43.209.203', 1, '2022-01-06 19:12:34'),
(1657, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (24)', '114.43.209.203', 1, '2022-01-06 19:15:22'),
(1658, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (25)', '114.43.209.203', 1, '2022-01-06 19:16:05'),
(1659, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (26)', '114.43.209.203', 1, '2022-01-06 19:17:22'),
(1660, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (27)', '114.43.209.203', 1, '2022-01-06 19:18:13'),
(1661, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (28)', '114.43.209.203', 1, '2022-01-06 19:18:31'),
(1662, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.150.218.219', 1, '2022-01-07 00:26:10'),
(1663, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-07 00:27:21'),
(1664, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-07 00:30:12'),
(1665, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-07 00:31:55'),
(1666, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-07 00:33:57'),
(1667, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '180.177.36.251', 1, '2022-01-07 00:38:56'),
(1668, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-07 00:39:01'),
(1669, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.188.1', 1, '2022-01-07 08:42:11'),
(1670, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '114.43.188.1', 1, '2022-01-07 08:42:24'),
(1671, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (10)', '114.43.188.1', 1, '2022-01-07 11:51:02'),
(1672, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.167.165.80', 1, '2022-01-07 12:16:51'),
(1673, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-07 21:30:18'),
(1674, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.220', 1, '2022-01-11 10:13:28'),
(1675, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.220', 1, '2022-01-11 14:03:03'),
(1676, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (2)', '114.44.218.220', 1, '2022-01-11 14:04:00'),
(1677, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (11)', '114.44.218.220', 1, '2022-01-11 14:04:18'),
(1678, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '114.44.218.220', 1, '2022-01-11 14:32:58'),
(1679, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '114.44.218.220', 1, '2022-01-11 14:33:14'),
(1680, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (17)', '114.44.218.220', 1, '2022-01-11 14:35:03'),
(1681, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (17)', '114.44.218.220', 1, '2022-01-11 14:35:50'),
(1682, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (50)', '114.44.218.220', 1, '2022-01-11 14:36:59'),
(1683, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (50)', '114.44.218.220', 1, '2022-01-11 14:37:43'),
(1684, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (50)', '114.44.218.220', 1, '2022-01-11 14:37:48'),
(1685, 1, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (11)', '114.43.212.148', 1, '2022-01-11 16:57:17'),
(1686, 1, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (12)', '114.43.212.148', 1, '2022-01-11 16:57:32'),
(1687, 1, 'BANNER_PORTAL_CATEGORY_ADD', '新增橫幅設定 ID: (13)', '114.43.212.148', 1, '2022-01-11 16:57:46'),
(1688, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (51)', '114.43.212.148', 1, '2022-01-11 17:04:49'),
(1689, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (51)', '114.43.212.148', 1, '2022-01-11 17:04:54'),
(1690, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (51)', '114.43.212.148', 1, '2022-01-11 17:04:57'),
(1691, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (52)', '114.43.212.148', 1, '2022-01-11 17:05:11'),
(1692, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (52)', '114.43.212.148', 1, '2022-01-11 17:15:21'),
(1693, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (52)', '114.43.212.148', 1, '2022-01-11 17:15:24'),
(1694, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (53)', '114.43.212.148', 1, '2022-01-11 17:20:09'),
(1695, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (53)', '114.43.212.148', 1, '2022-01-11 17:20:15'),
(1696, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (53)', '114.43.212.148', 1, '2022-01-11 17:20:18'),
(1697, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (54)', '114.43.212.148', 1, '2022-01-11 17:20:53'),
(1698, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (54)', '114.43.212.148', 1, '2022-01-11 17:21:02'),
(1699, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (54)', '114.43.212.148', 1, '2022-01-11 17:21:05'),
(1700, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (55)', '114.43.212.148', 1, '2022-01-11 17:24:52'),
(1701, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (55)', '114.43.212.148', 1, '2022-01-11 17:24:58'),
(1702, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (55)', '114.43.212.148', 1, '2022-01-11 17:25:01'),
(1703, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (56)', '114.43.212.148', 1, '2022-01-11 17:25:40'),
(1704, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (56)', '114.43.212.148', 1, '2022-01-11 17:25:44'),
(1705, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (56)', '114.43.212.148', 1, '2022-01-11 17:25:47'),
(1706, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (57)', '114.43.212.148', 1, '2022-01-11 17:26:10'),
(1707, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (57)', '114.43.212.148', 1, '2022-01-11 17:26:15'),
(1708, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (57)', '114.43.212.148', 1, '2022-01-11 17:26:17'),
(1709, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (58)', '114.43.212.148', 1, '2022-01-11 17:26:41'),
(1710, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (58)', '114.43.212.148', 1, '2022-01-11 17:26:47'),
(1711, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (58)', '114.43.212.148', 1, '2022-01-11 17:26:50'),
(1712, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (59)', '114.43.212.148', 1, '2022-01-11 17:33:02'),
(1713, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (59)', '114.43.212.148', 1, '2022-01-11 17:33:07'),
(1714, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (59)', '114.43.212.148', 1, '2022-01-11 17:33:10'),
(1715, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (60)', '114.43.212.148', 1, '2022-01-11 17:34:47'),
(1716, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (60)', '114.43.212.148', 1, '2022-01-11 17:35:06'),
(1717, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (60)', '114.43.212.148', 1, '2022-01-11 17:35:09'),
(1718, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (61)', '114.43.212.148', 1, '2022-01-11 17:56:11'),
(1719, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (61)', '114.43.212.148', 1, '2022-01-11 17:56:20'),
(1720, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (61)', '114.43.212.148', 1, '2022-01-11 17:56:22'),
(1721, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.43.212.148', 1, '2022-01-11 17:59:43'),
(1722, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (12)', '114.43.212.148', 1, '2022-01-11 18:00:52'),
(1723, 1, 'NEWS_SINGLE_ADD', '新增消息列表 ID: (13)', '114.43.212.148', 1, '2022-01-11 18:03:05'),
(1724, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.15.25', 1, '2022-01-13 09:37:41'),
(1725, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 09:42:50'),
(1726, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 09:45:39');
INSERT INTO `admin_logs` (`id`, `user_id`, `op_code`, `op_content`, `op_ip`, `status`, `create_time`) VALUES
(1727, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:19:30'),
(1728, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:19:39'),
(1729, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:26:10'),
(1730, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:26:13'),
(1731, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:34:44'),
(1732, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:34:46'),
(1733, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:38:22'),
(1734, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 14:38:24'),
(1735, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:00:06'),
(1736, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:00:08'),
(1737, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:04:03'),
(1738, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:04:06'),
(1739, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:14:55'),
(1740, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:14:57'),
(1741, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:15:54'),
(1742, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '223.136.173.50', 1, '2022-01-13 15:15:56'),
(1743, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.15.25', 1, '2022-01-13 17:44:26'),
(1744, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 17:57:47'),
(1745, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 17:59:55'),
(1746, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.15.25', 1, '2022-01-13 18:08:55'),
(1747, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '36.226.15.25', 1, '2022-01-13 18:09:36'),
(1748, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '36.226.15.25', 1, '2022-01-13 18:09:38'),
(1749, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '36.226.15.25', 1, '2022-01-13 18:21:41'),
(1750, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '36.226.15.25', 1, '2022-01-13 18:21:43'),
(1751, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '36.226.15.25', 1, '2022-01-13 18:29:32'),
(1752, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (49)', '36.226.15.25', 1, '2022-01-13 18:29:34'),
(1753, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 18:34:09'),
(1754, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 18:50:29'),
(1755, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 18:50:56'),
(1756, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 18:51:43'),
(1757, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.226.15.25', 1, '2022-01-13 18:52:13'),
(1758, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-13 23:27:47'),
(1759, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (29)', '180.177.36.251', 1, '2022-01-13 23:29:15'),
(1760, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (62)', '180.177.36.251', 1, '2022-01-13 23:30:42'),
(1761, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (62)', '180.177.36.251', 1, '2022-01-13 23:31:06'),
(1762, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (62)', '180.177.36.251', 1, '2022-01-13 23:31:09'),
(1763, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.225.243.51', 1, '2022-01-14 16:36:58'),
(1764, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.225.243.51', 1, '2022-01-14 16:38:35'),
(1765, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '36.225.243.51', 1, '2022-01-14 16:39:12'),
(1766, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.227.241', 1, '2022-01-17 13:39:29'),
(1767, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.231.134.45', 1, '2022-01-17 13:48:30'),
(1768, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.227.241', 1, '2022-01-17 13:48:30'),
(1769, 1, 'NEWS_CATEGORY_CATEGORY_ADD', '新增消息分類分類 ID: (13)', '36.231.134.45', 1, '2022-01-17 13:49:01'),
(1770, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (13)', '36.231.134.45', 1, '2022-01-17 13:49:18'),
(1771, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.227.241', 1, '2022-01-17 13:59:21'),
(1772, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.227.241', 1, '2022-01-17 13:59:46'),
(1773, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '36.225.241.162', 1, '2022-01-17 15:12:33'),
(1774, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.212.8', 1, '2022-01-18 09:01:01'),
(1775, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.212.8', 1, '2022-01-18 09:05:38'),
(1776, 1, 'CONNECTION_INFO_SET', '聯絡資訊管理設定', '114.43.212.8', 1, '2022-01-18 15:38:42'),
(1777, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.8.153', 1, '2022-01-19 17:44:27'),
(1778, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.8.153', 1, '2022-01-19 17:46:27'),
(1779, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.225.241.162', 1, '2022-01-19 17:48:50'),
(1780, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.217.12.166', 1, '2022-01-19 17:58:37'),
(1781, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.217.12.166', 1, '2022-01-19 23:11:07'),
(1782, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '49.217.12.166', 1, '2022-01-19 23:12:39'),
(1783, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '49.217.12.166', 1, '2022-01-19 23:18:32'),
(1784, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.217.12.166', 1, '2022-01-19 23:23:06'),
(1785, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.217.12.166', 1, '2022-01-20 10:08:13'),
(1786, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (30)', '49.217.12.166', 1, '2022-01-20 10:09:56'),
(1787, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (30)', '49.217.12.166', 1, '2022-01-20 10:10:24'),
(1788, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (63)', '49.217.12.166', 1, '2022-01-20 10:11:02'),
(1789, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (63)', '49.217.12.166', 1, '2022-01-20 10:11:14'),
(1790, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '49.217.12.166', 1, '2022-01-20 10:11:17'),
(1791, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.225.241.162', 1, '2022-01-20 11:22:07'),
(1792, 1, 'BANNER_LIST_CATEGORY_ADD', '新增橫幅設定 ID: (14)', '36.225.241.162', 1, '2022-01-20 11:33:11'),
(1793, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.217.12.166', 1, '2022-01-20 22:30:13'),
(1794, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '49.217.12.166', 1, '2022-01-20 22:32:41'),
(1795, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '49.217.12.166', 1, '2022-01-20 22:32:48'),
(1796, 1, 'INBANNER_LIST_CATEGORY_EDIT', '修改內頁橫幅設定 ID: (6)', '49.217.12.166', 1, '2022-01-20 22:33:59'),
(1797, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.212.74', 1, '2022-01-21 13:44:43'),
(1798, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (14)', '114.43.212.74', 1, '2022-01-21 15:33:12'),
(1799, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (14)', '114.43.212.74', 1, '2022-01-21 15:38:42'),
(1800, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (14)', '114.43.212.74', 1, '2022-01-21 15:41:18'),
(1801, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (14)', '114.43.212.74', 1, '2022-01-21 16:24:48'),
(1802, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (14)', '114.43.212.74', 1, '2022-01-21 16:25:20'),
(1803, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.212.74', 1, '2022-01-21 18:20:42'),
(1804, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '114.43.212.74', 1, '2022-01-21 19:23:29'),
(1805, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (31)', '114.43.212.74', 1, '2022-01-21 19:31:46'),
(1806, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (31)', '114.43.212.74', 1, '2022-01-21 19:32:26'),
(1807, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.212.74', 1, '2022-01-21 19:58:38'),
(1808, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (8)', '114.43.212.74', 1, '2022-01-21 20:52:26'),
(1809, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (29)', '114.43.212.74', 1, '2022-01-21 20:52:53'),
(1810, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (32)', '114.43.212.74', 1, '2022-01-21 20:54:18'),
(1811, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (32)', '114.43.212.74', 1, '2022-01-21 20:54:54'),
(1812, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (33)', '114.43.212.74', 1, '2022-01-21 20:56:34'),
(1813, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (34)', '114.43.212.74', 1, '2022-01-21 20:57:48'),
(1814, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.9.207', 1, '2022-01-22 09:25:15'),
(1815, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.9.207', 1, '2022-01-22 09:30:42'),
(1816, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (35)', '36.226.9.207', 1, '2022-01-22 09:44:39'),
(1817, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.9.207', 1, '2022-01-22 10:02:58'),
(1818, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-22 10:57:00'),
(1819, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (36)', '36.226.9.207', 1, '2022-01-22 10:58:17'),
(1820, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (29)', '180.177.36.251', 1, '2022-01-22 11:15:10'),
(1821, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (37)', '36.226.9.207', 1, '2022-01-22 12:05:56'),
(1822, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (37)', '36.226.9.207', 1, '2022-01-22 12:06:20'),
(1823, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (38)', '36.226.9.207', 1, '2022-01-22 12:08:01'),
(1824, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (39)', '36.226.9.207', 1, '2022-01-22 12:10:53'),
(1825, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (40)', '36.226.9.207', 1, '2022-01-22 12:11:41'),
(1826, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (41)', '36.226.9.207', 1, '2022-01-22 12:12:17'),
(1827, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (42)', '36.226.9.207', 1, '2022-01-22 12:12:53'),
(1828, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (43)', '36.226.9.207', 1, '2022-01-22 12:14:15'),
(1829, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (44)', '36.226.9.207', 1, '2022-01-22 12:36:17'),
(1830, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (45)', '36.226.9.207', 1, '2022-01-22 12:37:05'),
(1831, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (46)', '36.226.9.207', 1, '2022-01-22 12:37:22'),
(1832, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (47)', '36.226.9.207', 1, '2022-01-22 12:38:23'),
(1833, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (48)', '36.226.9.207', 1, '2022-01-22 12:38:44'),
(1834, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (49)', '36.226.9.207', 1, '2022-01-22 12:39:20'),
(1835, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (50)', '36.226.9.207', 1, '2022-01-22 12:39:40'),
(1836, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (51)', '36.226.9.207', 1, '2022-01-22 12:40:54'),
(1837, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (52)', '36.226.9.207', 1, '2022-01-22 12:41:49'),
(1838, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (53)', '36.226.9.207', 1, '2022-01-22 12:42:20'),
(1839, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (54)', '36.226.9.207', 1, '2022-01-22 12:43:05'),
(1840, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (55)', '36.226.9.207', 1, '2022-01-22 12:43:57'),
(1841, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (56)', '36.226.9.207', 1, '2022-01-22 12:44:23'),
(1842, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (57)', '36.226.9.207', 1, '2022-01-22 12:45:06'),
(1843, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (58)', '36.226.9.207', 1, '2022-01-22 12:52:12'),
(1844, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (59)', '36.226.9.207', 1, '2022-01-22 12:52:30'),
(1845, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (60)', '36.226.9.207', 1, '2022-01-22 12:52:50'),
(1846, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (61)', '36.226.9.207', 1, '2022-01-22 12:53:43'),
(1847, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (62)', '36.226.9.207', 1, '2022-01-22 12:54:11'),
(1848, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (63)', '36.226.9.207', 1, '2022-01-22 12:54:31'),
(1849, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (64)', '36.226.9.207', 1, '2022-01-22 12:54:51'),
(1850, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (65)', '36.226.9.207', 1, '2022-01-22 12:55:06'),
(1851, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (66)', '36.226.9.207', 1, '2022-01-22 12:55:43'),
(1852, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (67)', '36.226.9.207', 1, '2022-01-22 13:19:23'),
(1853, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (68)', '36.226.9.207', 1, '2022-01-22 13:20:19'),
(1854, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (68)', '36.226.9.207', 1, '2022-01-22 13:20:42'),
(1855, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (69)', '36.226.9.207', 1, '2022-01-22 14:28:34'),
(1856, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (70)', '36.226.9.207', 1, '2022-01-22 14:28:51'),
(1857, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (71)', '36.226.9.207', 1, '2022-01-22 14:36:11'),
(1858, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (72)', '36.226.9.207', 1, '2022-01-22 14:37:27'),
(1859, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (73)', '36.226.9.207', 1, '2022-01-22 14:38:03'),
(1860, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (74)', '36.226.9.207', 1, '2022-01-22 14:38:46'),
(1861, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (75)', '36.226.9.207', 1, '2022-01-22 14:39:43'),
(1862, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (76)', '36.226.9.207', 1, '2022-01-22 14:40:01'),
(1863, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (77)', '36.226.9.207', 1, '2022-01-22 14:40:25'),
(1864, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (78)', '36.226.9.207', 1, '2022-01-22 14:41:10'),
(1865, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (79)', '36.226.9.207', 1, '2022-01-22 14:42:30'),
(1866, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (80)', '36.226.9.207', 1, '2022-01-22 14:43:35'),
(1867, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (81)', '36.226.9.207', 1, '2022-01-22 14:46:23'),
(1868, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (82)', '36.226.9.207', 1, '2022-01-22 14:46:46'),
(1869, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (83)', '36.226.9.207', 1, '2022-01-22 14:46:59'),
(1870, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (84)', '36.226.9.207', 1, '2022-01-22 14:47:55'),
(1871, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (85)', '180.177.36.251', 1, '2022-01-22 14:50:01'),
(1872, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (86)', '36.226.9.207', 1, '2022-01-22 15:04:11'),
(1873, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (87)', '36.226.9.207', 1, '2022-01-22 15:04:53'),
(1874, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (88)', '36.226.9.207', 1, '2022-01-22 15:05:54'),
(1875, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (89)', '36.226.9.207', 1, '2022-01-22 15:06:17'),
(1876, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (90)', '36.226.9.207', 1, '2022-01-22 15:06:35'),
(1877, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (91)', '36.226.9.207', 1, '2022-01-22 15:06:55'),
(1878, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (92)', '36.226.9.207', 1, '2022-01-22 15:09:12'),
(1879, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (93)', '36.226.9.207', 1, '2022-01-22 15:09:35'),
(1880, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (94)', '36.226.9.207', 1, '2022-01-22 15:10:02'),
(1881, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (95)', '36.226.9.207', 1, '2022-01-22 15:10:17'),
(1882, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (96)', '36.226.9.207', 1, '2022-01-22 15:11:49'),
(1883, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (97)', '36.226.9.207', 1, '2022-01-22 15:12:21'),
(1884, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (98)', '36.226.9.207', 1, '2022-01-22 15:12:39'),
(1885, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (99)', '36.226.9.207', 1, '2022-01-22 15:12:53'),
(1886, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (100)', '36.226.9.207', 1, '2022-01-22 15:13:24'),
(1887, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (101)', '36.226.9.207', 1, '2022-01-22 15:13:52'),
(1888, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (102)', '36.226.9.207', 1, '2022-01-22 15:14:10'),
(1889, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (103)', '36.226.9.207', 1, '2022-01-22 15:14:23'),
(1890, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (104)', '36.226.9.207', 1, '2022-01-22 15:14:49'),
(1891, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (105)', '36.226.9.207', 1, '2022-01-22 15:15:03'),
(1892, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (106)', '36.226.9.207', 1, '2022-01-22 15:15:27'),
(1893, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (107)', '36.226.9.207', 1, '2022-01-22 15:15:50'),
(1894, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (108)', '36.226.9.207', 1, '2022-01-22 15:36:12'),
(1895, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (109)', '36.226.9.207', 1, '2022-01-22 15:36:38'),
(1896, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (110)', '36.226.9.207', 1, '2022-01-22 15:37:00'),
(1897, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (111)', '36.226.9.207', 1, '2022-01-22 15:37:16'),
(1898, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (112)', '36.226.9.207', 1, '2022-01-22 15:37:32'),
(1899, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (113)', '36.226.9.207', 1, '2022-01-22 15:37:49'),
(1900, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (114)', '36.226.9.207', 1, '2022-01-22 15:38:04'),
(1901, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (115)', '36.226.9.207', 1, '2022-01-22 15:38:19'),
(1902, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (16)', '36.226.9.207', 1, '2022-01-22 15:39:05'),
(1903, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (116)', '36.226.9.207', 1, '2022-01-22 15:46:14'),
(1904, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (117)', '36.226.9.207', 1, '2022-01-22 15:46:28'),
(1905, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (117)', '36.226.9.207', 1, '2022-01-22 15:48:41'),
(1906, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '36.226.9.207', 1, '2022-01-22 16:04:42'),
(1907, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (118)', '36.226.9.207', 1, '2022-01-22 16:08:41'),
(1908, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (119)', '36.226.9.207', 1, '2022-01-22 16:09:08'),
(1909, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (120)', '36.226.9.207', 1, '2022-01-22 16:12:46'),
(1910, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (121)', '36.226.9.207', 1, '2022-01-22 16:14:37'),
(1911, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (122)', '36.226.9.207', 1, '2022-01-22 16:15:26'),
(1912, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (123)', '36.226.9.207', 1, '2022-01-22 16:15:41'),
(1913, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (124)', '36.226.9.207', 1, '2022-01-22 16:15:54'),
(1914, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (125)', '36.226.9.207', 1, '2022-01-22 16:20:47'),
(1915, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (126)', '36.226.9.207', 1, '2022-01-22 16:21:13'),
(1916, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (127)', '36.226.9.207', 1, '2022-01-22 16:32:11'),
(1917, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (128)', '36.226.9.207', 1, '2022-01-22 16:32:25'),
(1918, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (129)', '36.226.9.207', 1, '2022-01-22 16:32:40'),
(1919, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (130)', '36.226.9.207', 1, '2022-01-22 16:32:54'),
(1920, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (131)', '36.226.9.207', 1, '2022-01-22 16:33:09'),
(1921, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (13)', '36.226.9.207', 1, '2022-01-22 16:34:07'),
(1922, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (132)', '36.226.9.207', 1, '2022-01-22 16:40:07'),
(1923, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (133)', '36.226.9.207', 1, '2022-01-22 16:40:35'),
(1924, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (134)', '36.226.9.207', 1, '2022-01-22 16:42:29'),
(1925, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (135)', '36.226.9.207', 1, '2022-01-22 16:43:04'),
(1926, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (136)', '36.226.9.207', 1, '2022-01-22 16:43:22'),
(1927, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (137)', '36.226.9.207', 1, '2022-01-22 16:43:37'),
(1928, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (138)', '36.226.9.207', 1, '2022-01-22 16:43:51'),
(1929, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (139)', '36.226.9.207', 1, '2022-01-22 16:44:05'),
(1930, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 16:49:16'),
(1931, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 16:54:39'),
(1932, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (140)', '36.226.9.207', 1, '2022-01-22 16:59:07'),
(1933, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (141)', '36.226.9.207', 1, '2022-01-22 16:59:29'),
(1934, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (142)', '36.226.9.207', 1, '2022-01-22 17:01:03'),
(1935, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (143)', '36.226.9.207', 1, '2022-01-22 17:02:01'),
(1936, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 17:02:11'),
(1937, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (144)', '36.226.9.207', 1, '2022-01-22 17:02:13'),
(1938, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (145)', '36.226.9.207', 1, '2022-01-22 17:02:25'),
(1939, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (146)', '36.226.9.207', 1, '2022-01-22 17:02:48'),
(1940, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (147)', '36.226.9.207', 1, '2022-01-22 17:04:04'),
(1941, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 17:04:19'),
(1942, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (148)', '36.226.9.207', 1, '2022-01-22 17:04:26'),
(1943, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (149)', '36.226.9.207', 1, '2022-01-22 17:04:39'),
(1944, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (150)', '36.226.9.207', 1, '2022-01-22 17:04:56'),
(1945, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (151)', '36.226.9.207', 1, '2022-01-22 17:05:10'),
(1946, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (152)', '36.226.9.207', 1, '2022-01-22 17:05:23'),
(1947, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (153)', '36.226.9.207', 1, '2022-01-22 17:05:39'),
(1948, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (154)', '36.226.9.207', 1, '2022-01-22 17:05:49'),
(1949, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (155)', '36.226.9.207', 1, '2022-01-22 17:06:06'),
(1950, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (156)', '36.226.9.207', 1, '2022-01-22 17:06:31'),
(1951, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (157)', '36.226.9.207', 1, '2022-01-22 17:06:50'),
(1952, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (158)', '36.226.9.207', 1, '2022-01-22 17:07:04'),
(1953, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (159)', '36.226.9.207', 1, '2022-01-22 17:07:24'),
(1954, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (160)', '36.226.9.207', 1, '2022-01-22 17:07:35'),
(1955, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (161)', '36.226.9.207', 1, '2022-01-22 17:07:52'),
(1956, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (162)', '36.226.9.207', 1, '2022-01-22 17:08:07'),
(1957, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (163)', '36.226.9.207', 1, '2022-01-22 17:08:25'),
(1958, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (164)', '36.226.9.207', 1, '2022-01-22 17:08:40'),
(1959, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (165)', '36.226.9.207', 1, '2022-01-22 17:08:52'),
(1960, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (166)', '36.226.9.207', 1, '2022-01-22 17:09:17'),
(1961, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 17:10:02'),
(1962, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 17:23:56'),
(1963, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (167)', '36.226.9.207', 1, '2022-01-22 17:28:06'),
(1964, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.150.218.219', 1, '2022-01-22 17:31:22'),
(1965, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (15)', '36.226.9.207', 1, '2022-01-22 17:33:09'),
(1966, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.207.23', 1, '2022-01-24 10:14:18'),
(1967, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (168)', '114.43.207.23', 1, '2022-01-24 10:32:09'),
(1968, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (169)', '114.43.207.23', 1, '2022-01-24 10:32:21'),
(1969, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (170)', '114.43.207.23', 1, '2022-01-24 10:32:33'),
(1970, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (171)', '114.43.207.23', 1, '2022-01-24 10:32:43'),
(1971, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (172)', '114.43.207.23', 1, '2022-01-24 10:32:54'),
(1972, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (173)', '114.43.207.23', 1, '2022-01-24 10:33:06'),
(1973, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (174)', '114.43.207.23', 1, '2022-01-24 10:33:17'),
(1974, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (175)', '114.43.207.23', 1, '2022-01-24 10:35:47'),
(1975, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (176)', '114.43.207.23', 1, '2022-01-24 10:36:01'),
(1976, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (177)', '114.43.207.23', 1, '2022-01-24 10:36:13'),
(1977, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (178)', '114.43.207.23', 1, '2022-01-24 10:39:33'),
(1978, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (179)', '114.43.207.23', 1, '2022-01-24 10:39:44'),
(1979, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (180)', '114.43.207.23', 1, '2022-01-24 10:39:59'),
(1980, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (181)', '114.43.207.23', 1, '2022-01-24 11:10:08'),
(1981, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (182)', '114.43.207.23', 1, '2022-01-24 11:10:19'),
(1982, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (183)', '114.43.207.23', 1, '2022-01-24 11:11:24'),
(1983, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (184)', '114.43.207.23', 1, '2022-01-24 11:11:48'),
(1984, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (185)', '114.43.207.23', 1, '2022-01-24 11:12:14'),
(1985, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (186)', '114.43.207.23', 1, '2022-01-24 11:12:38'),
(1986, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (187)', '114.43.207.23', 1, '2022-01-24 11:12:57'),
(1987, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (188)', '114.43.207.23', 1, '2022-01-24 11:13:32'),
(1988, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (189)', '114.43.207.23', 1, '2022-01-24 11:15:15'),
(1989, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (190)', '114.43.207.23', 1, '2022-01-24 11:15:46'),
(1990, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (191)', '114.43.207.23', 1, '2022-01-24 11:16:41'),
(1991, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (192)', '114.43.207.23', 1, '2022-01-24 11:17:28'),
(1992, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (193)', '114.43.207.23', 1, '2022-01-24 11:21:43'),
(1993, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (194)', '114.43.207.23', 1, '2022-01-24 11:21:55'),
(1994, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (195)', '114.43.207.23', 1, '2022-01-24 11:22:10'),
(1995, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (196)', '114.43.207.23', 1, '2022-01-24 11:22:29'),
(1996, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (197)', '114.43.207.23', 1, '2022-01-24 11:22:42'),
(1997, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (198)', '114.43.207.23', 1, '2022-01-24 11:22:56'),
(1998, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (199)', '114.43.207.23', 1, '2022-01-24 11:28:10'),
(1999, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (200)', '114.43.207.23', 1, '2022-01-24 11:28:39'),
(2000, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (201)', '114.43.207.23', 1, '2022-01-24 11:28:51'),
(2001, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (202)', '114.43.207.23', 1, '2022-01-24 11:29:02'),
(2002, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (203)', '114.43.207.23', 1, '2022-01-24 11:29:16'),
(2003, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (204)', '114.43.207.23', 1, '2022-01-24 11:29:30'),
(2004, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (205)', '114.43.207.23', 1, '2022-01-24 11:29:45'),
(2005, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (206)', '114.43.207.23', 1, '2022-01-24 11:29:56'),
(2006, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (207)', '114.43.207.23', 1, '2022-01-24 11:40:00'),
(2007, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (36)', '114.43.207.23', 1, '2022-01-24 13:29:46'),
(2008, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (208)', '114.43.207.23', 1, '2022-01-24 13:30:27'),
(2009, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (209)', '114.43.207.23', 1, '2022-01-24 13:30:52'),
(2010, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (210)', '114.43.207.23', 1, '2022-01-24 13:33:55'),
(2011, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (211)', '114.43.207.23', 1, '2022-01-24 13:41:33'),
(2012, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (212)', '114.43.207.23', 1, '2022-01-24 13:42:37'),
(2013, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (213)', '114.43.207.23', 1, '2022-01-24 13:43:15'),
(2014, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (214)', '114.43.207.23', 1, '2022-01-24 13:44:44'),
(2015, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (215)', '114.43.207.23', 1, '2022-01-24 13:45:03'),
(2016, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (216)', '114.43.207.23', 1, '2022-01-24 13:46:13'),
(2017, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (217)', '114.43.207.23', 1, '2022-01-24 13:46:58'),
(2018, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (218)', '114.43.207.23', 1, '2022-01-24 13:47:17'),
(2019, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (219)', '114.43.207.23', 1, '2022-01-24 14:08:05'),
(2020, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (220)', '114.43.207.23', 1, '2022-01-24 14:08:25'),
(2021, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (221)', '114.43.207.23', 1, '2022-01-24 14:08:57'),
(2022, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (222)', '114.43.207.23', 1, '2022-01-24 14:09:26'),
(2023, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (223)', '114.43.207.23', 1, '2022-01-24 14:09:50'),
(2024, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (224)', '114.43.207.23', 1, '2022-01-24 14:10:09'),
(2025, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (225)', '114.43.207.23', 1, '2022-01-24 14:10:35'),
(2026, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (226)', '114.43.207.23', 1, '2022-01-24 14:11:17'),
(2027, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (227)', '114.43.207.23', 1, '2022-01-24 14:11:33'),
(2028, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (228)', '114.43.207.23', 1, '2022-01-24 14:12:20'),
(2029, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (229)', '114.43.207.23', 1, '2022-01-24 14:14:38'),
(2030, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (230)', '114.43.207.23', 1, '2022-01-24 14:15:01'),
(2031, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (231)', '114.43.207.23', 1, '2022-01-24 14:18:54'),
(2032, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (232)', '114.43.207.23', 1, '2022-01-24 14:19:19'),
(2033, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (233)', '114.43.207.23', 1, '2022-01-24 14:19:49'),
(2034, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (234)', '114.43.207.23', 1, '2022-01-24 14:20:05'),
(2035, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (235)', '114.43.207.23', 1, '2022-01-24 14:21:44'),
(2036, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (236)', '114.43.207.23', 1, '2022-01-24 14:22:04'),
(2037, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (237)', '114.43.207.23', 1, '2022-01-24 14:22:30'),
(2038, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (238)', '114.43.207.23', 1, '2022-01-24 14:23:01'),
(2039, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (239)', '114.43.207.23', 1, '2022-01-24 14:24:21'),
(2040, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (240)', '114.43.207.23', 1, '2022-01-24 14:39:00'),
(2041, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (241)', '114.43.207.23', 1, '2022-01-24 14:39:22'),
(2042, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (242)', '114.43.207.23', 1, '2022-01-24 14:39:57'),
(2043, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (243)', '114.43.207.23', 1, '2022-01-24 14:40:17'),
(2044, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (244)', '114.43.207.23', 1, '2022-01-24 14:40:32'),
(2045, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (245)', '114.43.207.23', 1, '2022-01-24 14:40:47'),
(2046, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (246)', '114.43.207.23', 1, '2022-01-24 14:40:59'),
(2047, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (247)', '114.43.207.23', 1, '2022-01-24 14:41:26'),
(2048, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (248)', '114.43.207.23', 1, '2022-01-24 14:41:38'),
(2049, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (249)', '114.43.207.23', 1, '2022-01-24 14:42:02'),
(2050, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (250)', '114.43.207.23', 1, '2022-01-24 14:42:17'),
(2051, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (251)', '114.43.207.23', 1, '2022-01-24 14:42:38'),
(2052, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (252)', '114.43.207.23', 1, '2022-01-24 14:42:50'),
(2053, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (253)', '114.43.207.23', 1, '2022-01-24 14:45:41'),
(2054, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (254)', '114.43.207.23', 1, '2022-01-24 14:45:51'),
(2055, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (255)', '114.43.207.23', 1, '2022-01-24 14:48:06'),
(2056, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (256)', '114.43.207.23', 1, '2022-01-24 14:48:19'),
(2057, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (257)', '114.43.207.23', 1, '2022-01-24 14:55:24'),
(2058, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (258)', '114.43.207.23', 1, '2022-01-24 14:55:34'),
(2059, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (259)', '114.43.207.23', 1, '2022-01-24 15:00:53'),
(2060, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (259)', '114.43.207.23', 1, '2022-01-24 15:01:01'),
(2061, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (260)', '114.43.207.23', 1, '2022-01-24 15:01:52'),
(2062, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (261)', '114.43.207.23', 1, '2022-01-24 15:02:10'),
(2063, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (262)', '114.43.207.23', 1, '2022-01-24 15:02:21'),
(2064, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (263)', '114.43.207.23', 1, '2022-01-24 15:02:35'),
(2065, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (264)', '114.43.207.23', 1, '2022-01-24 15:02:48'),
(2066, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (265)', '114.43.207.23', 1, '2022-01-24 15:06:24'),
(2067, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (266)', '114.43.207.23', 1, '2022-01-24 15:06:34'),
(2068, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (267)', '114.43.207.23', 1, '2022-01-24 15:06:46'),
(2069, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (268)', '114.43.207.23', 1, '2022-01-24 15:06:59'),
(2070, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (269)', '114.43.207.23', 1, '2022-01-24 15:07:10'),
(2071, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (270)', '114.43.207.23', 1, '2022-01-24 15:15:23'),
(2072, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (271)', '114.43.207.23', 1, '2022-01-24 15:15:43'),
(2073, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (272)', '114.43.207.23', 1, '2022-01-24 15:15:55'),
(2074, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (273)', '114.43.207.23', 1, '2022-01-24 15:16:30'),
(2075, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (274)', '114.43.207.23', 1, '2022-01-24 15:16:46'),
(2076, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (275)', '114.43.207.23', 1, '2022-01-24 15:17:03'),
(2077, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (276)', '114.43.207.23', 1, '2022-01-24 15:17:22'),
(2078, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (277)', '114.43.207.23', 1, '2022-01-24 15:17:58'),
(2079, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (278)', '114.43.207.23', 1, '2022-01-24 15:18:13'),
(2080, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (279)', '114.43.207.23', 1, '2022-01-24 15:18:26'),
(2081, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (280)', '114.43.207.23', 1, '2022-01-24 15:18:47'),
(2082, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (281)', '114.43.207.23', 1, '2022-01-24 15:19:04'),
(2083, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (282)', '114.43.207.23', 1, '2022-01-24 15:31:30'),
(2084, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (283)', '114.43.207.23', 1, '2022-01-24 15:31:49'),
(2085, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (284)', '114.43.207.23', 1, '2022-01-24 15:32:07'),
(2086, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (285)', '114.43.207.23', 1, '2022-01-24 15:32:32'),
(2087, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (286)', '114.43.207.23', 1, '2022-01-24 15:33:04'),
(2088, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (287)', '114.43.207.23', 1, '2022-01-24 15:33:42'),
(2089, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (288)', '114.43.207.23', 1, '2022-01-24 15:34:27'),
(2090, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (289)', '114.43.207.23', 1, '2022-01-24 15:34:44'),
(2091, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (290)', '114.43.207.23', 1, '2022-01-24 15:35:01'),
(2092, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (291)', '114.43.207.23', 1, '2022-01-24 15:35:38'),
(2093, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (292)', '114.43.207.23', 1, '2022-01-24 15:36:05'),
(2094, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (293)', '114.43.207.23', 1, '2022-01-24 15:36:56'),
(2095, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (294)', '114.43.207.23', 1, '2022-01-24 15:37:15'),
(2096, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (295)', '114.43.207.23', 1, '2022-01-24 15:37:32'),
(2097, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (295)', '114.43.207.23', 1, '2022-01-24 15:38:17'),
(2098, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (296)', '114.43.207.23', 1, '2022-01-24 16:03:14'),
(2099, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (297)', '114.43.207.23', 1, '2022-01-24 16:03:58'),
(2100, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (298)', '114.43.207.23', 1, '2022-01-24 16:04:14'),
(2101, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.43.207.23', 1, '2022-01-24 16:04:24'),
(2102, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (299)', '114.43.207.23', 1, '2022-01-24 16:04:27'),
(2103, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (300)', '114.43.207.23', 1, '2022-01-24 16:04:41'),
(2104, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (301)', '114.43.207.23', 1, '2022-01-24 16:04:56'),
(2105, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (302)', '114.43.207.23', 1, '2022-01-24 16:05:24'),
(2106, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (303)', '114.43.207.23', 1, '2022-01-24 16:05:50'),
(2107, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (304)', '114.43.207.23', 1, '2022-01-24 16:06:14'),
(2108, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (305)', '114.43.207.23', 1, '2022-01-24 16:06:27'),
(2109, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (306)', '114.43.207.23', 1, '2022-01-24 16:07:09'),
(2110, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (307)', '114.43.207.23', 1, '2022-01-24 16:07:37'),
(2111, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (308)', '114.43.207.23', 1, '2022-01-24 16:14:01'),
(2112, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (309)', '114.43.207.23', 1, '2022-01-24 16:14:13'),
(2113, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (310)', '114.43.207.23', 1, '2022-01-24 16:14:35'),
(2114, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (311)', '114.43.207.23', 1, '2022-01-24 16:14:49'),
(2115, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (312)', '114.43.207.23', 1, '2022-01-24 16:15:03'),
(2116, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (313)', '114.43.207.23', 1, '2022-01-24 16:15:20'),
(2117, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (314)', '114.43.207.23', 1, '2022-01-24 16:15:37'),
(2118, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (315)', '114.43.207.23', 1, '2022-01-24 16:18:20'),
(2119, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (316)', '114.43.207.23', 1, '2022-01-24 16:18:37'),
(2120, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (317)', '114.43.207.23', 1, '2022-01-24 16:18:47'),
(2121, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (318)', '114.43.207.23', 1, '2022-01-24 16:21:04'),
(2122, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (319)', '114.43.207.23', 1, '2022-01-24 16:21:14'),
(2123, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (320)', '114.43.207.23', 1, '2022-01-24 16:24:29'),
(2124, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (321)', '114.43.207.23', 1, '2022-01-24 16:25:10'),
(2125, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (322)', '114.43.207.23', 1, '2022-01-24 16:25:31'),
(2126, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (323)', '114.43.207.23', 1, '2022-01-24 16:25:44'),
(2127, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (324)', '114.43.207.23', 1, '2022-01-24 16:26:01'),
(2128, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (325)', '114.43.207.23', 1, '2022-01-24 16:26:11'),
(2129, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (326)', '114.43.207.23', 1, '2022-01-24 16:29:48'),
(2130, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (327)', '114.43.207.23', 1, '2022-01-24 16:29:59'),
(2131, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (328)', '114.43.207.23', 1, '2022-01-24 16:32:14'),
(2132, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (329)', '114.43.207.23', 1, '2022-01-24 16:32:24'),
(2133, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (330)', '114.43.207.23', 1, '2022-01-24 16:46:25'),
(2134, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (331)', '114.43.207.23', 1, '2022-01-24 16:46:35'),
(2135, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (332)', '114.43.207.23', 1, '2022-01-24 16:48:20'),
(2136, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (333)', '114.43.207.23', 1, '2022-01-24 16:48:30'),
(2137, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (334)', '114.43.207.23', 1, '2022-01-24 16:52:55'),
(2138, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (335)', '114.43.207.23', 1, '2022-01-24 16:53:03'),
(2139, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (336)', '114.43.207.23', 1, '2022-01-24 16:54:56'),
(2140, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (337)', '114.43.207.23', 1, '2022-01-24 16:55:21'),
(2141, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (338)', '114.43.207.23', 1, '2022-01-24 16:57:06'),
(2142, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (339)', '114.43.207.23', 1, '2022-01-24 16:57:15'),
(2143, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (340)', '114.43.207.23', 1, '2022-01-24 16:58:50'),
(2144, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (341)', '114.43.207.23', 1, '2022-01-24 16:59:00'),
(2145, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (342)', '114.43.207.23', 1, '2022-01-24 17:01:33'),
(2146, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (343)', '114.43.207.23', 1, '2022-01-24 17:01:43'),
(2147, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (344)', '114.43.207.23', 1, '2022-01-24 17:01:55'),
(2148, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (345)', '114.43.207.23', 1, '2022-01-24 17:04:42'),
(2149, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (346)', '114.43.207.23', 1, '2022-01-24 17:04:51'),
(2150, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (347)', '114.43.207.23', 1, '2022-01-24 17:07:15'),
(2151, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (348)', '114.43.207.23', 1, '2022-01-24 17:08:18'),
(2152, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (349)', '114.43.207.23', 1, '2022-01-24 17:10:54'),
(2153, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (350)', '114.43.207.23', 1, '2022-01-24 17:11:03'),
(2154, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (107)', '114.43.207.23', 1, '2022-01-24 17:12:32'),
(2155, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (351)', '114.43.207.23', 1, '2022-01-24 17:16:05'),
(2156, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (352)', '114.43.207.23', 1, '2022-01-24 17:16:55'),
(2157, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (353)', '114.43.207.23', 1, '2022-01-24 17:17:14'),
(2158, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (354)', '114.43.207.23', 1, '2022-01-24 17:17:25'),
(2159, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (355)', '114.43.207.23', 1, '2022-01-24 17:17:39'),
(2160, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (356)', '114.43.207.23', 1, '2022-01-24 17:17:53'),
(2161, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (357)', '114.43.207.23', 1, '2022-01-24 17:18:06'),
(2162, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (358)', '114.43.207.23', 1, '2022-01-24 17:18:21'),
(2163, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (359)', '114.43.207.23', 1, '2022-01-24 17:18:29'),
(2164, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (107)', '114.43.207.23', 1, '2022-01-24 17:21:12'),
(2165, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (106)', '114.43.207.23', 1, '2022-01-24 17:21:46'),
(2166, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (360)', '114.43.207.23', 1, '2022-01-24 17:22:55'),
(2167, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (361)', '114.43.207.23', 1, '2022-01-24 17:23:04'),
(2168, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (362)', '114.43.207.23', 1, '2022-01-24 17:23:14'),
(2169, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-25 08:35:09'),
(2170, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (13)', '114.44.218.218', 1, '2022-01-25 08:36:59'),
(2171, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-25 09:04:04'),
(2172, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (363)', '114.44.218.218', 1, '2022-01-25 09:29:15'),
(2173, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (364)', '114.44.218.218', 1, '2022-01-25 09:29:26'),
(2174, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (365)', '114.44.218.218', 1, '2022-01-25 10:17:03'),
(2175, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-25 10:18:39'),
(2176, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (366)', '114.44.218.218', 1, '2022-01-25 10:18:44'),
(2177, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (367)', '114.44.218.218', 1, '2022-01-25 10:19:03'),
(2178, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (368)', '114.44.218.218', 1, '2022-01-25 10:19:28'),
(2179, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (369)', '114.44.218.218', 1, '2022-01-25 10:19:45'),
(2180, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (370)', '114.44.218.218', 1, '2022-01-25 10:20:01'),
(2181, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (371)', '114.44.218.218', 1, '2022-01-25 10:20:19'),
(2182, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (372)', '114.44.218.218', 1, '2022-01-25 10:20:49'),
(2183, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (373)', '114.44.218.218', 1, '2022-01-25 10:21:01'),
(2184, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (374)', '114.44.218.218', 1, '2022-01-25 10:21:49'),
(2185, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (375)', '114.44.218.218', 1, '2022-01-25 10:22:04'),
(2186, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (376)', '114.44.218.218', 1, '2022-01-25 10:25:16'),
(2187, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (377)', '114.44.218.218', 1, '2022-01-25 10:25:40'),
(2188, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (378)', '114.44.218.218', 1, '2022-01-25 10:27:35'),
(2189, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (379)', '114.44.218.218', 1, '2022-01-25 10:28:02'),
(2190, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (380)', '114.44.218.218', 1, '2022-01-25 10:28:38'),
(2191, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (381)', '114.44.218.218', 1, '2022-01-25 10:29:02'),
(2192, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (382)', '114.44.218.218', 1, '2022-01-25 10:29:14'),
(2193, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (383)', '114.44.218.218', 1, '2022-01-25 11:16:04'),
(2194, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (384)', '114.44.218.218', 1, '2022-01-25 11:16:24'),
(2195, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (385)', '114.44.218.218', 1, '2022-01-25 11:16:41'),
(2196, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (386)', '114.44.218.218', 1, '2022-01-25 11:17:23'),
(2197, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (387)', '114.44.218.218', 1, '2022-01-25 11:17:38'),
(2198, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (388)', '114.44.218.218', 1, '2022-01-25 11:18:11'),
(2199, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (389)', '114.44.218.218', 1, '2022-01-25 11:18:24'),
(2200, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (390)', '114.44.218.218', 1, '2022-01-25 11:18:40'),
(2201, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (391)', '114.44.218.218', 1, '2022-01-25 11:19:02'),
(2202, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (392)', '114.44.218.218', 1, '2022-01-25 11:43:54'),
(2203, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (47)', '180.177.36.251', 1, '2022-01-25 12:29:44'),
(2204, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (47)', '180.177.36.251', 1, '2022-01-25 12:30:12'),
(2205, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (47)', '180.177.36.251', 1, '2022-01-25 12:30:15'),
(2206, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (393)', '114.44.218.218', 1, '2022-01-25 13:13:57'),
(2207, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (394)', '114.44.218.218', 1, '2022-01-25 13:14:09'),
(2208, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (395)', '114.44.218.218', 1, '2022-01-25 13:14:24'),
(2209, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (396)', '114.44.218.218', 1, '2022-01-25 13:14:34'),
(2210, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (397)', '114.44.218.218', 1, '2022-01-25 13:39:15'),
(2211, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (398)', '114.44.218.218', 1, '2022-01-25 13:39:34'),
(2212, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (399)', '114.44.218.218', 1, '2022-01-25 13:40:00'),
(2213, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (400)', '114.44.218.218', 1, '2022-01-25 13:40:30'),
(2214, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (401)', '114.44.218.218', 1, '2022-01-25 13:41:16');
INSERT INTO `admin_logs` (`id`, `user_id`, `op_code`, `op_content`, `op_ip`, `status`, `create_time`) VALUES
(2215, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (402)', '114.44.218.218', 1, '2022-01-25 13:41:38'),
(2216, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (403)', '114.44.218.218', 1, '2022-01-25 14:02:50'),
(2217, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (404)', '114.44.218.218', 1, '2022-01-25 14:03:06'),
(2218, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (405)', '114.44.218.218', 1, '2022-01-25 14:03:47'),
(2219, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (406)', '114.44.218.218', 1, '2022-01-25 14:04:00'),
(2220, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (407)', '114.44.218.218', 1, '2022-01-25 14:34:45'),
(2221, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (408)', '114.44.218.218', 1, '2022-01-25 14:35:06'),
(2222, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (409)', '114.44.218.218', 1, '2022-01-25 14:35:15'),
(2223, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (410)', '114.44.218.218', 1, '2022-01-25 14:35:37'),
(2224, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (411)', '114.44.218.218', 1, '2022-01-25 14:36:00'),
(2225, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (412)', '114.44.218.218', 1, '2022-01-25 14:36:44'),
(2226, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (413)', '114.44.218.218', 1, '2022-01-25 14:36:57'),
(2227, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '114.44.218.218', 1, '2022-01-25 14:39:55'),
(2228, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-25 14:41:22'),
(2229, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (414)', '114.44.218.218', 1, '2022-01-25 14:44:01'),
(2230, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (415)', '114.44.218.218', 1, '2022-01-25 14:45:01'),
(2231, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (416)', '114.44.218.218', 1, '2022-01-25 14:46:34'),
(2232, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (49)', '114.44.218.218', 1, '2022-01-25 14:47:44'),
(2233, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (417)', '114.44.218.218', 1, '2022-01-25 14:57:01'),
(2234, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (418)', '114.44.218.218', 1, '2022-01-25 14:57:13'),
(2235, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (419)', '114.44.218.218', 1, '2022-01-25 14:57:21'),
(2236, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (420)', '114.44.218.218', 1, '2022-01-25 15:00:27'),
(2237, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (421)', '114.44.218.218', 1, '2022-01-25 15:00:38'),
(2238, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (422)', '114.44.218.218', 1, '2022-01-25 15:05:09'),
(2239, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (423)', '114.44.218.218', 1, '2022-01-25 15:05:17'),
(2240, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (424)', '114.44.218.218', 1, '2022-01-25 15:05:24'),
(2241, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (425)', '114.44.218.218', 1, '2022-01-25 15:05:34'),
(2242, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (426)', '114.44.218.218', 1, '2022-01-25 15:08:28'),
(2243, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (427)', '114.44.218.218', 1, '2022-01-25 15:08:38'),
(2244, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (428)', '114.44.218.218', 1, '2022-01-25 15:11:22'),
(2245, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (429)', '114.44.218.218', 1, '2022-01-25 15:11:30'),
(2246, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (430)', '114.44.218.218', 1, '2022-01-25 15:11:41'),
(2247, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (431)', '114.44.218.218', 1, '2022-01-25 15:11:50'),
(2248, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (432)', '114.44.218.218', 1, '2022-01-25 15:12:13'),
(2249, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (433)', '114.44.218.218', 1, '2022-01-25 15:18:26'),
(2250, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (434)', '114.44.218.218', 1, '2022-01-25 15:18:34'),
(2251, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (435)', '114.44.218.218', 1, '2022-01-25 15:18:53'),
(2252, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (436)', '114.44.218.218', 1, '2022-01-25 15:19:04'),
(2253, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (437)', '114.44.218.218', 1, '2022-01-25 15:19:34'),
(2254, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (438)', '114.44.218.218', 1, '2022-01-25 15:19:54'),
(2255, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (439)', '114.44.218.218', 1, '2022-01-25 15:20:14'),
(2256, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (440)', '114.44.218.218', 1, '2022-01-25 15:20:42'),
(2257, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (441)', '114.44.218.218', 1, '2022-01-25 15:21:01'),
(2258, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (442)', '114.44.218.218', 1, '2022-01-25 15:21:17'),
(2259, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (443)', '114.44.218.218', 1, '2022-01-25 15:21:25'),
(2260, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (444)', '114.44.218.218', 1, '2022-01-25 15:21:48'),
(2261, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (445)', '114.44.218.218', 1, '2022-01-25 15:21:59'),
(2262, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (446)', '114.44.218.218', 1, '2022-01-25 15:22:13'),
(2263, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (447)', '114.44.218.218', 1, '2022-01-25 15:22:32'),
(2264, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (448)', '114.44.218.218', 1, '2022-01-25 15:22:55'),
(2265, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (449)', '114.44.218.218', 1, '2022-01-25 15:23:10'),
(2266, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (450)', '114.44.218.218', 1, '2022-01-25 15:27:44'),
(2267, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (451)', '114.44.218.218', 1, '2022-01-25 15:27:54'),
(2268, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 15:41:55'),
(2269, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 15:41:58'),
(2270, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-25 15:44:12'),
(2271, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 15:46:49'),
(2272, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 15:46:52'),
(2273, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:49:34'),
(2274, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:49:45'),
(2275, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:49:49'),
(2276, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:52:15'),
(2277, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:52:23'),
(2278, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-25 15:54:51'),
(2279, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:58:33'),
(2280, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 15:58:36'),
(2281, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 16:02:39'),
(2282, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 16:02:41'),
(2283, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (65)', '114.44.218.218', 1, '2022-01-25 16:15:48'),
(2284, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (65)', '114.44.218.218', 1, '2022-01-25 16:15:57'),
(2285, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (64)', '114.44.218.218', 1, '2022-01-25 16:16:52'),
(2286, 1, 'PRODUCT_DEL', '刪除產品 ID: (65)', '114.44.218.218', 1, '2022-01-25 16:19:57'),
(2287, 1, 'PRODUCT_DEL', '刪除產品 ID: (64)', '114.44.218.218', 1, '2022-01-25 16:21:32'),
(2288, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:23:07'),
(2289, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:23:11'),
(2290, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:24:09'),
(2291, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:24:12'),
(2292, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:24:59'),
(2293, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:25:00'),
(2294, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:26:12'),
(2295, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:26:15'),
(2296, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:26:52'),
(2297, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:26:54'),
(2298, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:27:11'),
(2299, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:27:12'),
(2300, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:27:44'),
(2301, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (63)', '114.44.218.218', 1, '2022-01-25 16:27:45'),
(2302, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (66)', '114.44.218.218', 1, '2022-01-25 16:57:51'),
(2303, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (66)', '114.44.218.218', 1, '2022-01-25 16:58:16'),
(2304, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-25 17:00:39'),
(2305, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:02:38'),
(2306, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:02:51'),
(2307, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:02:54'),
(2308, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:05:51'),
(2309, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:05:53'),
(2310, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:06:27'),
(2311, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (257)', '114.44.218.218', 1, '2022-01-25 17:07:19'),
(2312, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (258)', '114.44.218.218', 1, '2022-01-25 17:07:21'),
(2313, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:08:09'),
(2314, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:08:29'),
(2315, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:08:31'),
(2316, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:08:39'),
(2317, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:10:17'),
(2318, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:10:36'),
(2319, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:10:48'),
(2320, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:13:02'),
(2321, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (67)', '114.44.218.218', 1, '2022-01-25 17:13:05'),
(2322, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:13:58'),
(2323, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:15:32'),
(2324, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-25 17:22:38'),
(2325, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (67)', '180.177.36.251', 1, '2022-01-25 17:24:54'),
(2326, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (67)', '180.177.36.251', 1, '2022-01-25 17:25:08'),
(2327, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (67)', '180.177.36.251', 1, '2022-01-25 17:27:20'),
(2328, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (67)', '180.177.36.251', 1, '2022-01-25 17:27:23'),
(2329, 1, 'NEWS_SINGLE_EDIT', '修改消息列表 ID: (1)', '114.44.218.218', 1, '2022-01-25 17:34:30'),
(2330, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (452)', '180.177.36.251', 1, '2022-01-25 18:19:31'),
(2331, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (453)', '180.177.36.251', 1, '2022-01-25 18:19:54'),
(2332, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (452)', '180.177.36.251', 1, '2022-01-25 18:20:06'),
(2333, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (453)', '180.177.36.251', 1, '2022-01-25 18:20:12'),
(2334, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (454)', '180.177.36.251', 1, '2022-01-25 18:20:32'),
(2335, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:20:44'),
(2336, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:20:49'),
(2337, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (456)', '180.177.36.251', 1, '2022-01-25 18:21:21'),
(2338, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (457)', '180.177.36.251', 1, '2022-01-25 18:21:55'),
(2339, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (458)', '180.177.36.251', 1, '2022-01-25 18:22:19'),
(2340, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:22:29'),
(2341, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:22:52'),
(2342, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:25:20'),
(2343, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:25:30'),
(2344, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (455)', '180.177.36.251', 1, '2022-01-25 18:26:22'),
(2345, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (454)', '180.177.36.251', 1, '2022-01-25 18:26:55'),
(2346, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (457)', '180.177.36.251', 1, '2022-01-25 18:27:13'),
(2347, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (457)', '180.177.36.251', 1, '2022-01-25 18:27:22'),
(2348, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (458)', '180.177.36.251', 1, '2022-01-25 18:27:37'),
(2349, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (459)', '180.177.36.251', 1, '2022-01-25 18:28:02'),
(2350, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (452)', '180.177.36.251', 1, '2022-01-25 18:28:42'),
(2351, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (453)', '180.177.36.251', 1, '2022-01-25 18:28:46'),
(2352, 1, 'PRODUCT_CATEGORY_CATEGORY_DEL', '刪除產品分類 ID: (456)', '180.177.36.251', 1, '2022-01-25 18:28:46'),
(2353, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (460)', '180.177.36.251', 1, '2022-01-25 18:29:07'),
(2354, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (461)', '180.177.36.251', 1, '2022-01-25 18:29:27'),
(2355, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (459)', '180.177.36.251', 1, '2022-01-25 18:29:40'),
(2356, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (458)', '180.177.36.251', 1, '2022-01-25 18:29:51'),
(2357, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (457)', '180.177.36.251', 1, '2022-01-25 18:29:57'),
(2358, 1, 'PRODUCT_CATEGORY_CATEGORY_EDIT', '修改產品分類 ID: (454)', '180.177.36.251', 1, '2022-01-25 18:30:07'),
(2359, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-26 08:47:25'),
(2360, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '114.44.218.218', 1, '2022-01-26 08:49:43'),
(2361, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:13:06'),
(2362, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:15:38'),
(2363, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:16:28'),
(2364, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:25:23'),
(2365, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:29:40'),
(2366, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:34:46'),
(2367, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:36:25'),
(2368, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:40:01'),
(2369, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:41:37'),
(2370, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:42:49'),
(2371, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:43:52'),
(2372, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:51:51'),
(2373, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:52:43'),
(2374, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '114.44.218.218', 1, '2022-01-26 09:53:32'),
(2375, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '180.177.36.251', 1, '2022-01-26 10:42:09'),
(2376, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (68)', '180.177.36.251', 1, '2022-01-26 10:42:40'),
(2377, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (68)', '180.177.36.251', 1, '2022-01-26 10:42:42'),
(2378, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (69)', '180.177.36.251', 1, '2022-01-26 10:43:04'),
(2379, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (69)', '180.177.36.251', 1, '2022-01-26 10:43:05'),
(2380, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (70)', '180.177.36.251', 1, '2022-01-26 10:43:19'),
(2381, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (70)', '180.177.36.251', 1, '2022-01-26 10:43:20'),
(2382, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (68)', '180.177.36.251', 1, '2022-01-26 10:45:01'),
(2383, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (68)', '180.177.36.251', 1, '2022-01-26 10:45:04'),
(2384, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-01-26 13:05:41'),
(2385, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-01-28 19:04:51'),
(2386, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (71)', '127.0.0.1', 1, '2022-01-28 19:05:16'),
(2387, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (71)', '127.0.0.1', 1, '2022-01-28 19:05:29'),
(2388, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (71)', '127.0.0.1', 1, '2022-01-28 19:05:32'),
(2389, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (72)', '127.0.0.1', 1, '2022-01-28 19:13:03'),
(2390, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (72)', '127.0.0.1', 1, '2022-01-28 19:13:07'),
(2391, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (72)', '127.0.0.1', 1, '2022-01-28 19:13:10'),
(2392, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (73)', '127.0.0.1', 1, '2022-01-28 19:13:23'),
(2393, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (73)', '127.0.0.1', 1, '2022-01-28 19:13:27'),
(2394, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (73)', '127.0.0.1', 1, '2022-01-28 19:13:29'),
(2395, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (74)', '127.0.0.1', 1, '2022-01-28 19:55:42'),
(2396, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (74)', '127.0.0.1', 1, '2022-01-28 19:55:44'),
(2397, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-01-30 00:58:46'),
(2398, 1, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (49) 檔案 ID: (4)', '127.0.0.1', 1, '2022-01-30 01:28:09'),
(2399, 1, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (49) 檔案 ID: (5)', '127.0.0.1', 1, '2022-01-30 01:28:15'),
(2400, 1, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (49) 檔案 ID: (6)', '127.0.0.1', 1, '2022-01-30 01:28:28'),
(2401, 1, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (49) 檔案 ID: (7)', '127.0.0.1', 1, '2022-01-30 01:28:53'),
(2402, 1, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (49) 檔案 ID: (8)', '127.0.0.1', 1, '2022-01-30 01:29:29'),
(2403, 1, 'PRODUCT_FILE_ADD', '新增檔案 產品ID: (49) 檔案 ID: (9)', '127.0.0.1', 1, '2022-01-30 01:33:43'),
(2404, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-02-05 18:32:25'),
(2405, 1, 'LOGO_SET', '後台LOGO設定', '127.0.0.1', 1, '2022-02-05 18:32:53'),
(2406, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (1)', '127.0.0.1', 1, '2022-02-05 18:33:16'),
(2407, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (2)', '127.0.0.1', 1, '2022-02-05 18:33:29'),
(2408, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (2)', '127.0.0.1', 1, '2022-02-05 18:35:23'),
(2409, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (8)', '127.0.0.1', 1, '2022-02-05 18:35:47'),
(2410, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (9)', '127.0.0.1', 1, '2022-02-05 18:35:56'),
(2411, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (10)', '127.0.0.1', 1, '2022-02-05 18:36:04'),
(2412, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (11)', '127.0.0.1', 1, '2022-02-05 18:36:10'),
(2413, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (12)', '127.0.0.1', 1, '2022-02-05 18:36:15'),
(2414, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (13)', '127.0.0.1', 1, '2022-02-05 18:36:24'),
(2415, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (14)', '127.0.0.1', 1, '2022-02-05 18:36:30'),
(2416, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (6)', '127.0.0.1', 1, '2022-02-05 18:40:36'),
(2417, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (8)', '127.0.0.1', 1, '2022-02-05 18:40:38'),
(2418, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (9)', '127.0.0.1', 1, '2022-02-05 18:40:43'),
(2419, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (10)', '127.0.0.1', 1, '2022-02-05 18:40:47'),
(2420, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (11)', '127.0.0.1', 1, '2022-02-05 18:40:49'),
(2421, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (12)', '127.0.0.1', 1, '2022-02-05 18:40:51'),
(2422, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (13)', '127.0.0.1', 1, '2022-02-05 18:40:54'),
(2423, 1, 'BANNER_LIST_CATEGORY_DEL', '刪除橫幅設定 ID: (14)', '127.0.0.1', 1, '2022-02-05 18:40:59'),
(2424, 1, 'BANNER_LIST_CATEGORY_ADD', '新增橫幅設定 ID: (15)', '127.0.0.1', 1, '2022-02-05 18:41:40'),
(2425, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-02-06 21:58:21'),
(2426, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-02-08 00:22:34'),
(2427, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:31:57'),
(2428, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:32:17'),
(2429, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:37:29'),
(2430, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:39:46'),
(2431, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:40:07'),
(2432, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:42:08'),
(2433, 1, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (13)', '127.0.0.1', 1, '2022-02-08 00:43:28'),
(2434, 1, 'NEWS_CATEGORY_CATEGORY_DEL', '刪除消息分類分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:43:33'),
(2435, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:45:00'),
(2436, 1, 'TECH_LIST_CATEGORY_EDIT', '修改技術支援分類 ID: (1)', '127.0.0.1', 1, '2022-02-08 00:50:35'),
(2437, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-02-08 20:57:30'),
(2438, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-02-09 21:51:43'),
(2439, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-03-13 18:55:48'),
(2440, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-03-15 17:24:21'),
(2441, 1, 'ORDERS_SHOPPING_ORDER', '訂單成立 PRODUCT_ID: (47) ID: (1)', '127.0.0.1', 1, '2022-03-15 22:45:13'),
(2442, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2022-03-15 22:47:57'),
(2443, 1, 'ORDERS_SHOPPING_ORDER', '訂單成立 PRODUCT_ID: (47) ID: (1)', '127.0.0.1', 1, '2022-03-15 23:06:32'),
(2444, 1, 'ORDERS_SHOPPING_ORDER', '訂單成立 PRODUCT_ID: (47) ID: (1)', '127.0.0.1', 1, '2022-03-15 23:48:57'),
(2445, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-03-16 11:42:50'),
(2446, 1, 'MEMBER_EDIT', '修改會員 ID: (11)', '127.0.0.1', 1, '2022-03-16 12:03:13'),
(2447, 1, 'MEMBER_EDIT', '修改會員 ID: (11)', '127.0.0.1', 1, '2022-03-16 12:08:59'),
(2448, 1, 'MEMBER_EDIT', '修改會員 ID: (11)', '127.0.0.1', 1, '2022-03-16 12:09:10'),
(2449, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (462)', '127.0.0.1', 1, '2022-03-16 13:19:18'),
(2450, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:20:10'),
(2451, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:21:34'),
(2452, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:21:38'),
(2453, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:21:46'),
(2454, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:30:07'),
(2455, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:30:09'),
(2456, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:30:11'),
(2457, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:34:15'),
(2458, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:34:17'),
(2459, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:34:18'),
(2460, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:37:58'),
(2461, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:38:00'),
(2462, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:38:02'),
(2463, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (463)', '127.0.0.1', 1, '2022-03-16 13:44:39'),
(2464, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (76)', '127.0.0.1', 1, '2022-03-16 13:46:10'),
(2465, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-03-16 13:48:57'),
(2466, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (76)', '127.0.0.1', 1, '2022-03-16 13:49:12'),
(2467, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (76)', '127.0.0.1', 1, '2022-03-16 13:49:14'),
(2468, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (76)', '127.0.0.1', 1, '2022-03-16 13:49:17'),
(2469, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:49:31'),
(2470, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:49:33'),
(2471, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 13:49:34'),
(2472, 1, 'PRODUCT_INFO_ADD', '新增產品 - 圖片 ID: (77)', '127.0.0.1', 1, '2022-03-16 13:50:21'),
(2473, 1, 'PRODUCT_PICTURE_ADD', '新增產品圖片 ID: (77)', '127.0.0.1', 1, '2022-03-16 13:51:08'),
(2474, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (77)', '127.0.0.1', 1, '2022-03-16 13:51:11'),
(2475, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (77)', '127.0.0.1', 1, '2022-03-16 13:51:13'),
(2476, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 14:29:41'),
(2477, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 14:29:43'),
(2478, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 14:29:44'),
(2479, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 14:30:10'),
(2480, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '127.0.0.1', 1, '2022-03-16 14:30:12'),
(2481, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '127.0.0.1', 1, '2022-03-16 14:30:14'),
(2482, 1, 'COMPANY_LIST_CATEGORY_EDIT', '修改介紹列表分類 ID: (1)', '127.0.0.1', 1, '2022-03-16 17:14:56'),
(2483, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (16)', '127.0.0.1', 1, '2022-03-16 22:38:08'),
(2484, 1, 'INBANNER_LIST_CATEGORY_DEL', '刪除內頁橫幅設定 ID: (6)', '127.0.0.1', 1, '2022-03-16 22:48:08'),
(2485, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (17)', '127.0.0.1', 1, '2022-03-16 23:09:07'),
(2486, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (18)', '127.0.0.1', 1, '2022-03-16 23:13:30'),
(2487, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (19)', '127.0.0.1', 1, '2022-03-16 23:19:09'),
(2488, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (20)', '127.0.0.1', 1, '2022-03-16 23:23:37'),
(2489, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (21)', '127.0.0.1', 1, '2022-03-16 23:28:35'),
(2490, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (22)', '127.0.0.1', 1, '2022-03-16 23:34:13'),
(2491, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-03-17 10:26:17'),
(2492, 1, 'ADMIN_ADD', '修改管理員 ID: (1)', '127.0.0.1', 1, '2022-03-17 10:26:35'),
(2493, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '127.0.0.1', 1, '2022-03-17 11:08:50'),
(2494, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (23)', '127.0.0.1', 1, '2022-03-17 11:11:30'),
(2495, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (22)', '127.0.0.1', 1, '2022-03-17 13:48:51'),
(2496, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (26)', '127.0.0.1', 1, '2022-03-17 13:51:54'),
(2497, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (26)', '127.0.0.1', 1, '2022-03-17 14:46:34'),
(2498, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (26)', '127.0.0.1', 1, '2022-03-17 14:47:06'),
(2499, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (26)', '127.0.0.1', 1, '2022-03-17 14:49:22'),
(2500, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (27)', '127.0.0.1', 1, '2022-03-17 14:52:55'),
(2501, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (28)', '127.0.0.1', 1, '2022-03-17 14:53:56'),
(2502, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (29)', '127.0.0.1', 1, '2022-03-17 14:55:02'),
(2503, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (30)', '127.0.0.1', 1, '2022-03-17 14:55:42'),
(2504, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (31)', '127.0.0.1', 1, '2022-03-17 14:56:21'),
(2505, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (32)', '127.0.0.1', 1, '2022-03-17 14:57:11'),
(2506, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (33)', '127.0.0.1', 1, '2022-03-17 14:57:51'),
(2507, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (34)', '127.0.0.1', 1, '2022-03-17 15:01:22'),
(2508, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (27)', '127.0.0.1', 1, '2022-03-17 15:36:54'),
(2509, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.200.203', 1, '2022-03-21 13:07:31'),
(2510, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.200.203', 1, '2022-03-22 14:48:49'),
(2511, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.200.203', 1, '2022-03-22 15:12:36'),
(2512, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (464)', '118.170.200.203', 1, '2022-03-22 19:49:11'),
(2513, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '118.170.200.203', 1, '2022-03-22 19:49:26'),
(2514, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '118.170.200.203', 1, '2022-03-22 19:49:28'),
(2515, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '118.170.200.203', 1, '2022-03-22 19:49:30'),
(2516, 1, 'PRODUCT_CATEGORY_CATEGORY_ADD', '新增產品分類 ID: (465)', '118.170.200.203', 1, '2022-03-22 19:55:34'),
(2517, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (76)', '118.170.200.203', 1, '2022-03-22 19:55:48'),
(2518, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (76)', '118.170.200.203', 1, '2022-03-22 19:55:49'),
(2519, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (76)', '118.170.200.203', 1, '2022-03-22 19:55:50'),
(2520, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (77)', '118.170.200.203', 1, '2022-03-22 19:55:59'),
(2521, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (77)', '118.170.200.203', 1, '2022-03-22 19:56:00'),
(2522, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (77)', '118.170.200.203', 1, '2022-03-22 19:56:02'),
(2523, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.200.203', 1, '2022-03-23 00:53:21'),
(2524, 1, 'TECH_LIST_CATEGORY_ADD', '新增技術支援分類 ID: (24)', '118.170.200.203', 1, '2022-03-23 00:54:06'),
(2525, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (35)', '118.170.200.203', 1, '2022-03-23 00:55:46'),
(2526, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (36)', '118.170.200.203', 1, '2022-03-23 00:56:14'),
(2527, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.211.190', 1, '2022-03-23 10:13:09'),
(2528, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (36)', '118.170.211.190', 1, '2022-03-23 15:34:37'),
(2529, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (37)', '118.170.211.190', 1, '2022-03-23 15:36:34'),
(2530, 1, 'TECH_BLOCK_CATEGORY_EDIT', '修改內容區塊分類 ID: (37)', '118.170.211.190', 1, '2022-03-23 15:37:09'),
(2531, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (38)', '118.170.211.190', 1, '2022-03-23 15:38:06'),
(2532, 1, 'TECH_BLOCK_CATEGORY_ADD', '新增內容區塊分類 ID: (40)', '118.170.211.190', 1, '2022-03-23 15:39:11'),
(2533, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.193.154', 1, '2022-04-23 13:53:44'),
(2534, 1, 'SEO_SET', 'SEO設定', '118.170.193.154', 1, '2022-04-23 13:54:03'),
(2535, 1, 'SEO_SET', 'SEO設定', '118.170.193.154', 1, '2022-04-23 13:54:30'),
(2536, 1, 'SEO_SET', 'SEO設定', '118.170.193.154', 1, '2022-04-23 13:59:11'),
(2537, 1, 'SEO_SET', 'SEO設定', '118.170.193.154', 1, '2022-04-23 14:01:06'),
(2538, 1, 'PRODUCT_INFO_EDIT', '修改產品 - 圖片 ID: (75)', '118.170.193.154', 1, '2022-04-23 14:08:55'),
(2539, 1, 'PRODUCT_PICTURE_EDIT', '修改產品圖片 ID: (75)', '118.170.193.154', 1, '2022-04-23 14:08:58'),
(2540, 1, 'PRODUCT_FILE_EDIT', '修改檔案 ID: (75)', '118.170.193.154', 1, '2022-04-23 14:09:00'),
(2541, 1, 'SEO_SET', 'SEO設定', '118.170.193.154', 1, '2022-04-23 15:22:08'),
(2542, 1, 'LOGIN_SUCCESS', '登入成功! (admin)', '118.170.208.64', 1, '2022-04-24 12:09:13'),
(2543, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (1)', '118.170.208.64', 1, '2022-04-24 12:09:41'),
(2544, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (2)', '118.170.208.64', 1, '2022-04-24 12:09:50'),
(2545, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (8)', '118.170.208.64', 1, '2022-04-24 12:09:58'),
(2546, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (9)', '118.170.208.64', 1, '2022-04-24 12:10:06'),
(2547, 1, 'HOME_BLOCK_EDIT', '修改區塊內容 ID: (10)', '118.170.208.64', 1, '2022-04-24 12:10:16'),
(2548, 1, 'INDEX_BLOCK_EDIT', '修改全站區塊內容 ID: (15)', '118.170.208.64', 1, '2022-04-24 12:15:01');

-- --------------------------------------------------------

--
-- 資料表結構 `admin_user`
--

CREATE TABLE `admin_user` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '管理員名稱',
  `account` varchar(100) NOT NULL COMMENT '帳號',
  `password` varchar(50) NOT NULL COMMENT '密碼',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0.關閉1.啟用',
  `competence` tinyint(1) NOT NULL COMMENT '權限:1總管理員 2:管理員',
  `is_company` tinyint(3) NOT NULL COMMENT '是否為公司用:0:否、1:是',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `admin_user`
--

INSERT INTO `admin_user` (`id`, `name`, `account`, `password`, `status`, `competence`, `is_company`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '總管理員', 'admin', 'e10adc3949ba59abbe56e057f20f883e', 1, 1, 0, 'admin', '2015-10-02 00:00:00', '2022-03-17 10:26:34'),
(2, '公司用帳號', 'mukidev', 'e10adc3949ba59abbe56e057f20f883e', 1, 1, 1, 'mukidev', '2018-05-03 17:01:38', '2021-11-12 17:18:35'),
(3, 'testad', 'testad', 'bf58f1fbf92896ef64cf6265a5889c42', 1, 2, 0, 'admin', '2020-10-21 12:38:31', '2021-12-08 00:01:36');

-- --------------------------------------------------------

--
-- 資料表結構 `banner_list`
--

CREATE TABLE `banner_list` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `topic` varchar(300) NOT NULL,
  `subtopic` varchar(300) NOT NULL,
  `title` varchar(50) NOT NULL,
  `url_link` varchar(200) NOT NULL,
  `pic_pc` varchar(50) NOT NULL,
  `pic_pc2` varchar(50) NOT NULL,
  `pic_mobile` varchar(50) DEFAULT '',
  `pic_mobile2` varchar(50) NOT NULL,
  `is_open_another` tinyint(3) DEFAULT '0',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態:0隱藏1:顯示',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `banner_list`
--

INSERT INTO `banner_list` (`id`, `type`, `topic`, `subtopic`, `title`, `url_link`, `pic_pc`, `pic_pc2`, `pic_mobile`, `pic_mobile2`, `is_open_another`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'all', '3', '2', '1', 'https://www.google.com/maps?q=彰化縣鹿港鎮民權路115號&hl=zh-TW&ie=UTF8&sll=23.48575,119.49965&sspn=8.608407,16.907959&hnear=505台灣彰化縣鹿港鎮民權路115號&t=m&z=17', 'banner_list_20211005165403633936.jpg', '', 'banner_list_20211005165403813672.jpg', '', 0, 1, -2, 'mukidev', '2021-10-05 16:54:03', '2021-10-05 16:58:34'),
(2, 'all', '', '', '', '', 'banner_list_20211015152758816407.png', '', 'banner_list_20211015152758678928.png', '', 0, 2, -2, 'mukidev', '2021-10-15 15:27:58', '0000-00-00 00:00:00'),
(3, 'all', '', '', '', '', 'banner_list_20211015152820761330.png', '', 'banner_list_20211015152820951214.png', '', 0, 1, -2, 'mukidev', '2021-10-15 15:28:20', '0000-00-00 00:00:00'),
(4, 'all', '', '', '', '', 'banner_list_20211015192404485343.png', '', 'banner_list_20211015192404972201.png', '', 0, 1, -2, 'mukidev', '2021-10-15 19:24:04', '0000-00-00 00:00:00'),
(5, 'all', 'Rings', 'Constant Innovation And Research To Become A Market Leader', '', '', 'banner_20211112172501228938.png', '', 'banner_list_20211112171449893031.png', '', 0, 2, -2, 'mukidev', '2021-11-12 17:14:50', '2021-11-12 17:25:01'),
(6, 'all', 'PVR系列<br>\r\n小型2,3口藥液閥', '・縮減配管時間 ・體積小、省空間<br>\r\n・醫療分析用途；小型大流量<br>\r\n・內部容積及容積變化皆最小', '', 'https://official.koganei.co.jp/', 'banner_20211208172010964200.png', 'banner_20211208172011109510.jpg', 'banner_list_20211112172354374032.png', '', 1, 1, -2, 'admin', '2021-11-12 17:23:55', '2021-12-11 21:48:20'),
(7, 'all', 'Rings', 'Constant Innovation And Research To Become A Marke Constant Innovation And Research To Become A Marke', '', '', 'banner_list_20211112172735373283.png', '', 'banner_list_20211112172735252955.png', '', 0, 2, -2, 'mukidev', '2021-11-12 17:27:35', '0000-00-00 00:00:00'),
(8, 'all', '2', '2', '', '', 'banner_20211224182513815601.png', 'banner_20211224151802758889.jpg', 'banner_list_20211224130243297672.png', '', 0, 1, -2, 'admin', '2021-12-24 13:02:43', '2021-12-24 18:25:13'),
(9, 'all', '', '', '', '', 'banner_list_20211227133851836550.jpg', '', '', '', 0, 1, -2, 'admin', '2021-12-27 13:38:51', '0000-00-00 00:00:00'),
(10, 'all', '', '', '', '', 'banner_list_20211227144040482546.png', '', '', '', 0, 1, -2, 'admin', '2021-12-27 14:40:40', '0000-00-00 00:00:00'),
(11, 'all', '', '', '', '', 'banner_list_20220111165717248431.jpg', '', '', '', 0, 1, -2, 'admin', '2022-01-11 16:57:17', '0000-00-00 00:00:00'),
(12, 'all', '', '', '', '', 'banner_list_20220111165732368976.jpg', '', '', '', 0, 1, -2, 'admin', '2022-01-11 16:57:32', '0000-00-00 00:00:00'),
(13, 'all', '', '', '', '', 'banner_list_20220111165745946027.jpg', '', '', '', 0, 1, -2, 'admin', '2022-01-11 16:57:46', '0000-00-00 00:00:00'),
(14, 'about', '', '', '', '', 'banner_list_20220120113311758628.jpeg', '', '', '', 0, 1, -2, 'admin', '2022-01-20 11:33:11', '0000-00-00 00:00:00'),
(15, '', '', '', '', '', 'banner_list_20220205184140677760.jpg', '', '', '', 0, 1, 1, 'admin', '2022-02-05 18:41:40', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `banner_video`
--

CREATE TABLE `banner_video` (
  `id` int(11) NOT NULL,
  `banner_type` tinyint(3) NOT NULL,
  `video_file` varchar(200) NOT NULL,
  `video_file_topic` varchar(120) NOT NULL,
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `banner_video`
--

INSERT INTO `banner_video` (`id`, `banner_type`, `video_file`, `video_file_topic`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, '', '', 'admin', '2021-10-05 09:45:19', '2022-01-18 09:02:52');

-- --------------------------------------------------------

--
-- 資料表結構 `catalog_list`
--

CREATE TABLE `catalog_list` (
  `id` int(11) NOT NULL,
  `title` varchar(50) NOT NULL,
  `pdf_file` varchar(50) NOT NULL,
  `files_name` varchar(200) NOT NULL,
  `pic` varchar(200) NOT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `catalog_list`
--

INSERT INTO `catalog_list` (`id`, `title`, `pdf_file`, `files_name`, `pic`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(7, '公司型錄', 'pdf_file20211112182936947.pdf', 'chiness.pdf', 'catalog_20211112182936463287.png', 1, 1, 'mukidev', '2021-11-12 18:29:36', '0000-00-00 00:00:00'),
(8, 'カタログ', 'pdf_file20211112183454469.pdf', 'japanese.pdf', 'catalog_2021111218345463220.png', 2, 1, 'mukidev', '2021-11-12 18:34:54', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `chat_detail`
--

CREATE TABLE `chat_detail` (
  `id` int(11) NOT NULL,
  `chat_id` int(11) NOT NULL COMMENT 'FK: chat_list',
  `target_type` tinyint(3) NOT NULL COMMENT '發問對象: 1: 發問人, 2: 回覆人',
  `content_type` tinyint(3) NOT NULL DEFAULT '1' COMMENT '對話類型: 1文字, 2圖片',
  `content` text NOT NULL COMMENT '對話內容',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='聊聊內容資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `chat_detail`
--

INSERT INTO `chat_detail` (`id`, `chat_id`, `target_type`, `content_type`, `content`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 1, 1, '23123', 1, '', '2020-05-07 14:03:46', '0000-00-00 00:00:00'),
(2, 1, 1, 1, '123123', 1, '', '2020-05-07 14:04:19', '0000-00-00 00:00:00'),
(3, 1, 1, 2, '20200508123204382398.png', 1, '', '2020-05-08 12:32:04', '0000-00-00 00:00:00'),
(4, 1, 1, 1, 'test', 1, '', '2020-05-08 16:00:40', '0000-00-00 00:00:00'),
(5, 1, 1, 1, 'test', 1, '', '2021-01-26 09:00:39', '0000-00-00 00:00:00'),
(6, 1, 1, 1, 'testt', 1, '', '2021-01-26 09:00:52', '0000-00-00 00:00:00'),
(7, 1, 1, 1, 'tewst', 1, '', '2021-01-26 12:25:49', '0000-00-00 00:00:00'),
(8, 1, 1, 1, 't', 1, '', '2021-01-26 12:30:17', '0000-00-00 00:00:00'),
(9, 1, 1, 1, 'test', 1, '', '2021-01-26 12:33:36', '0000-00-00 00:00:00'),
(10, 1, 1, 1, 'tt', 1, '', '2021-01-26 12:37:08', '0000-00-00 00:00:00'),
(11, 1, 1, 1, 'test', 1, '', '2021-01-26 12:38:11', '0000-00-00 00:00:00'),
(12, 1, 1, 1, 'we', 1, '', '2021-01-26 12:38:18', '0000-00-00 00:00:00'),
(13, 1, 1, 1, 'fwfe', 1, '', '2021-01-26 12:39:47', '0000-00-00 00:00:00'),
(14, 1, 1, 1, 'fwfwe', 1, '', '2021-01-26 12:39:58', '0000-00-00 00:00:00'),
(15, 1, 1, 1, 'fwef', 1, '', '2021-01-26 12:40:16', '0000-00-00 00:00:00'),
(16, 1, 1, 1, 'fwefe', 1, '', '2021-01-26 12:40:34', '0000-00-00 00:00:00'),
(17, 1, 1, 1, 'fwef', 1, '', '2021-01-26 12:40:41', '0000-00-00 00:00:00'),
(18, 1, 1, 1, '11111', 1, '', '2021-01-26 12:40:54', '0000-00-00 00:00:00'),
(19, 1, 1, 1, '8888', 1, '', '2021-01-26 12:41:02', '0000-00-00 00:00:00'),
(20, 1, 1, 1, '9999', 1, '', '2021-01-26 12:41:13', '0000-00-00 00:00:00'),
(21, 1, 1, 1, '4587', 1, '', '2021-01-26 12:44:27', '0000-00-00 00:00:00'),
(22, 1, 1, 1, '781741', 1, '', '2021-01-26 12:44:34', '0000-00-00 00:00:00'),
(23, 1, 1, 1, 'fwfwf', 1, '', '2021-01-26 12:47:10', '0000-00-00 00:00:00'),
(24, 1, 1, 1, 'fwefwef', 1, '', '2021-01-26 12:47:27', '0000-00-00 00:00:00'),
(25, 1, 1, 1, 'fwfwefwf', 1, '', '2021-01-26 12:47:32', '0000-00-00 00:00:00'),
(26, 1, 1, 1, 'fwefe', 1, '', '2021-01-26 12:47:43', '0000-00-00 00:00:00'),
(27, 1, 1, 1, 'fwef', 1, '', '2021-01-26 12:49:04', '0000-00-00 00:00:00'),
(28, 1, 1, 1, 'fwfwe', 1, '', '2021-01-26 12:49:37', '0000-00-00 00:00:00'),
(29, 1, 1, 1, 'fwefwfe', 1, '', '2021-01-26 12:49:56', '0000-00-00 00:00:00'),
(30, 1, 1, 1, 'fwfwefwef', 1, '', '2021-01-26 12:50:22', '0000-00-00 00:00:00'),
(31, 1, 1, 1, 'fwefewf', 1, '', '2021-01-26 12:50:33', '0000-00-00 00:00:00'),
(32, 1, 1, 1, 'fweefwefwefwef9999', 1, '', '2021-01-26 12:58:14', '0000-00-00 00:00:00'),
(33, 1, 1, 2, '20210126130216570863.png', 1, '', '2021-01-26 13:02:16', '0000-00-00 00:00:00'),
(34, 1, 1, 1, '12123', 1, '', '2021-04-06 10:52:56', '0000-00-00 00:00:00'),
(35, 1, 1, 1, '7777', 1, '', '2021-04-06 10:53:03', '0000-00-00 00:00:00'),
(36, 1, 1, 1, '1111', 1, '', '2021-04-09 15:10:42', '0000-00-00 00:00:00'),
(37, 1, 1, 1, '77777', 1, '', '2021-04-09 15:10:59', '0000-00-00 00:00:00'),
(38, 1, 1, 1, '888', 1, '', '2021-04-09 15:11:27', '0000-00-00 00:00:00'),
(39, 1, 1, 1, '444', 1, '', '2021-04-09 15:11:29', '0000-00-00 00:00:00'),
(40, 1, 1, 1, '11111444', 1, '', '2021-04-09 15:11:43', '0000-00-00 00:00:00'),
(41, 1, 1, 1, '78978', 1, '', '2021-04-09 15:11:44', '0000-00-00 00:00:00'),
(42, 1, 1, 1, '45654', 1, '', '2021-04-09 15:11:45', '0000-00-00 00:00:00'),
(43, 1, 1, 1, 'cc', 1, '', '2021-04-14 19:02:45', '0000-00-00 00:00:00'),
(44, 1, 1, 1, 'ee', 1, '', '2021-04-14 19:02:50', '0000-00-00 00:00:00'),
(45, 1, 1, 1, 'rrr', 1, '', '2021-04-14 19:02:52', '0000-00-00 00:00:00'),
(46, 1, 1, 1, 'tt', 1, '', '2021-04-14 19:02:53', '0000-00-00 00:00:00'),
(47, 1, 1, 1, 'aa', 1, '', '2021-04-14 19:02:56', '0000-00-00 00:00:00'),
(48, 1, 1, 1, '你好', 1, '', '2021-04-14 19:03:03', '0000-00-00 00:00:00'),
(49, 1, 1, 1, '11', 1, '', '2021-04-14 19:03:06', '0000-00-00 00:00:00'),
(50, 1, 1, 1, '44', 1, '', '2021-04-14 19:03:08', '0000-00-00 00:00:00'),
(51, 1, 1, 2, '20210414190319881293.png', 1, '', '2021-04-14 19:03:19', '0000-00-00 00:00:00'),
(52, 1, 1, 2, '20210414190325381364.png', 1, '', '2021-04-14 19:03:25', '0000-00-00 00:00:00'),
(53, 1, 1, 1, '444', 1, '', '2021-04-14 19:03:32', '0000-00-00 00:00:00'),
(54, 1, 1, 1, '777', 1, '', '2021-04-14 19:03:35', '0000-00-00 00:00:00'),
(55, 1, 1, 1, '888', 1, '', '2021-04-14 19:03:37', '0000-00-00 00:00:00'),
(56, 1, 1, 1, '666', 1, '', '2021-04-14 19:03:39', '0000-00-00 00:00:00'),
(57, 1, 1, 1, '1231231', 1, '', '2021-04-14 19:03:42', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `chat_list`
--

CREATE TABLE `chat_list` (
  `id` int(11) NOT NULL,
  `ask_database_id` int(11) NOT NULL COMMENT '發問人資料表ID',
  `ask_database_name` varchar(100) NOT NULL COMMENT '發問人資料表名稱',
  `reply_database_id` int(11) NOT NULL COMMENT '回覆人資料表ID',
  `reply_database_name` varchar(100) NOT NULL COMMENT '回覆人資料表名稱',
  `ask_last_read_time` datetime NOT NULL COMMENT '發問人員最後讀取對話時間',
  `reply_last_read_time` datetime NOT NULL COMMENT '回覆人員最後讀取時間',
  `ask_status` tinyint(4) NOT NULL COMMENT '狀態:0:未回覆1:已回覆2:不處理',
  `reply_status` tinyint(4) NOT NULL COMMENT '狀態:0:未回覆1:已回覆2:不處理',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='聊聊資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `chat_list`
--

INSERT INTO `chat_list` (`id`, `ask_database_id`, `ask_database_name`, `reply_database_id`, `reply_database_name`, `ask_last_read_time`, `reply_last_read_time`, `ask_status`, `reply_status`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 'member_list', 2, 'member_list', '2021-04-14 19:03:42', '0000-00-00 00:00:00', 1, 0, 1, '', '2020-05-07 14:03:46', '2021-04-14 19:03:42'),
(2, 1, 'member_list', 0, 'system', '2021-07-01 18:01:30', '0000-00-00 00:00:00', 1, 0, 1, '', '2021-07-01 18:01:30', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `coin_auto`
--

CREATE TABLE `coin_auto` (
  `id` int(11) NOT NULL,
  `code` varchar(100) NOT NULL COMMENT '代碼',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `effect_day` mediumint(9) NOT NULL COMMENT '可使用天數',
  `get_coin` decimal(19,4) NOT NULL COMMENT '取得紅利',
  `email_subject` varchar(100) NOT NULL COMMENT 'E-mail主旨',
  `email_content` text NOT NULL COMMENT 'E-mail內容',
  `sms_send_status` tinyint(3) NOT NULL COMMENT '簡訊發送狀態(0:不發送、1可發送)',
  `sms_content` text NOT NULL COMMENT '簡訊內容',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='自動紅利資料表';

--
-- 傾印資料表的資料 `coin_auto`
--

INSERT INTO `coin_auto` (`id`, `code`, `topic`, `effect_day`, `get_coin`, `email_subject`, `email_content`, `sms_send_status`, `sms_content`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'join_member', '加入會員', 30, '1000.0000', '加入會員紅利', '<p>加入會員紅利</p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coin]</p>\r\n', 0, '', 1, 'mukidev', '2019-08-13 15:02:49', '2019-08-14 16:04:15'),
(2, 'birthday', '生日禮', 30, '1000.0000', '生日優惠紅利', '<p>生日優惠紅利</p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coin]</p>', 0, '', 1, 'mukidev', '2019-08-13 15:02:49', '0000-00-00 00:00:00'),
(3, 'first_purchase', '首購禮', 30, '1000.0000', '首購禮紅利', '<p>首購禮紅利</p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coin]</p>', 0, '', 1, 'mukidev', '2019-08-13 15:02:49', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `coin_rules`
--

CREATE TABLE `coin_rules` (
  `id` int(11) NOT NULL,
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `achieve_price` decimal(19,4) NOT NULL DEFAULT '0.0000' COMMENT '消費金額(類型選固定紅利時啟用)',
  `coin` decimal(19,4) NOT NULL DEFAULT '0.0000' COMMENT '紅利(類型為固定紅利為整數，類型為折數紅利以%計算)',
  `use_limit` smallint(6) NOT NULL COMMENT '一筆訂單紅利使用上限',
  `effect_day` mediumint(9) NOT NULL DEFAULT '0' COMMENT '有效天數',
  `start_date` date NOT NULL COMMENT '開始日期',
  `end_date` date NOT NULL COMMENT '結束日期',
  `rules_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '規則類型:0:預設規則、1:手動規則',
  `get_type` tinyint(3) NOT NULL DEFAULT '1' COMMENT '取得紅利類型: 0:固定紅利、1: 折數紅利',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='紅利規則表';

--
-- 傾印資料表的資料 `coin_rules`
--

INSERT INTO `coin_rules` (`id`, `topic`, `achieve_price`, `coin`, `use_limit`, `effect_day`, `start_date`, `end_date`, `rules_type`, `get_type`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '預設紅利規則', '200.0000', '3.0000', 100, 30, '2018-01-01', '2199-12-31', 0, 1, 1, 'mukidev', '2018-03-02 12:22:02', '2020-02-04 14:19:44'),
(2, '自動規則1', '150.0000', '1.0000', 0, 30, '2018-09-01', '2018-09-30', 1, 0, 1, 'mukidev', '2018-09-25 11:55:46', '0000-00-00 00:00:00'),
(3, '自動規則2', '1.0000', '10.0000', 0, 30, '2018-10-01', '2018-10-31', 1, 1, 1, 'mukidev', '2018-09-25 11:57:04', '2018-09-25 14:39:04'),
(4, '123', '12.0000', '12.0000', 12, 12, '2020-10-29', '2020-10-31', 1, 0, 1, 'mukidev', '2020-10-22 10:23:29', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `company_list`
--

CREATE TABLE `company_list` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `brief_introduction` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `meta_title` varchar(100) NOT NULL,
  `meta_description` varchar(200) NOT NULL,
  `meta_keyword` varchar(100) NOT NULL,
  `head` text NOT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `company_list`
--

INSERT INTO `company_list` (`id`, `title`, `brief_introduction`, `content`, `meta_title`, `meta_description`, `meta_keyword`, `head`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, ' 關於我們', '', '<title></title>\r\n<meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><!--[if mso]><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch><o:AllowPNG/></o:OfficeDocumentSettings></xml><![endif]--><!--[if !mso]><!-->\r\n<link href=\"https://fonts.googleapis.com/css?family=Roboto\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Abril+Fatface\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Merriweather\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Montserrat\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Nunito\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Bitter\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Permanent+Marker\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Roboto+Slab\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Cabin\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Oxygen\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Oswald\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Lato\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Ubuntu\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Open+Sans\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Droid+Serif\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Poppins\" rel=\"stylesheet\" type=\"text/css\" />\r\n<link href=\"https://fonts.googleapis.com/css?family=Varela+Round\" rel=\"stylesheet\" type=\"text/css\" /><!--<![endif]-->\r\n<style type=\"text/css\">* {\r\n			box-sizing: border-box;\r\n		}\r\n\r\n		body {\r\n			margin: 0;\r\n			padding: 0;\r\n		}\r\n\r\n		a[x-apple-data-detectors] {\r\n			color: inherit !important;\r\n			text-decoration: inherit !important;\r\n		}\r\n\r\n		#MessageViewBody a {\r\n			color: inherit;\r\n			text-decoration: none;\r\n		}\r\n\r\n		p {\r\n			line-height: inherit\r\n		}\r\n\r\n		@media (max-width:695px) {\r\n			.row-content {\r\n				width: 100% !important;\r\n			}\r\n\r\n			.stack .column {\r\n				width: 100%;\r\n				display: block;\r\n			}\r\n		}\r\n</style>\r\n<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"nl-container\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; background-color: #ffffff;\" width=\"100%\">\r\n	<tbody>\r\n		<tr>\r\n			<td style=\"background-color: #fafafa;\">\r\n			<table align=\"center\" border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"row row-3\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt;\" width=\"100%\">\r\n				<tbody>\r\n					<tr>\r\n						<td>\r\n						<table 100=\"\" align=\"center\" border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"row-content stack\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; background-color: #ffffff; color: #000000;width=\">\r\n							<tbody>\r\n								<tr>\r\n									<td class=\"column\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; font-weight: 400; text-align: left; vertical-align: top; background-color: #fafafa; border-top: 0px; border-right: 0px; border-bottom: 0px; border-left: 0px;\" width=\"50%\">\r\n									<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"image_block\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt;\" width=\"100%\">\r\n										<tbody>\r\n											<tr>\r\n												<td style=\"width:100%;padding-right:0px;padding-left:0px;\">\r\n												<div align=\"center\" style=\"line-height:10px\"><img alt=\"About us\" src=\"https://d15k2d11r6t6rl.cloudfront.net/public/users/Integrators/BeeProAgency/757844_741267/2.jpeg\" style=\"display: block; height: auto; border: 0; max-width: 100%;\" title=\"About us\" /></div>\r\n												</td>\r\n											</tr>\r\n										</tbody>\r\n									</table>\r\n									</td>\r\n									<td class=\"column\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; font-weight: 400; text-align: left; vertical-align: top; background-color: #fafafa; border-top: 0px; border-right: 0px; border-bottom: 0px; border-left: 0px;\" width=\"50%\">\r\n									<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"text_block\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; word-break: break-word;\" width=\"100%\">\r\n										<tbody>\r\n											<tr>\r\n												<td style=\"padding-bottom:20px;padding-left:30px;padding-right:30px;padding-top:30px;\">\r\n												<div style=\"font-family: sans-serif\">\r\n												<div style=\"font-size: 14px; font-family: Poppins, Arial, Helvetica, sans-serif; mso-line-height-alt: 16.8px; color: #657dcb; line-height: 1.2;\">\r\n												<p style=\"margin: 0; font-size: 14px; text-align: left;\"><span style=\"font-size:38px;\">關於我們</span></p>\r\n												</div>\r\n												</div>\r\n												</td>\r\n											</tr>\r\n										</tbody>\r\n									</table>\r\n\r\n									<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"text_block\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; word-break: break-word;\" width=\"100%\">\r\n										<tbody>\r\n											<tr>\r\n												<td style=\"padding-bottom:20px;padding-left:30px;padding-right:30px;padding-top:20px;\">\r\n												<div style=\"font-family: sans-serif\">\r\n												<div style=\"font-size: 12px; font-family: Poppins, Arial, Helvetica, sans-serif; mso-line-height-alt: 18px; color: #1d1d1b; line-height: 1.5;\">\r\n												<p dir=\"ltr\" style=\"margin: 0; font-size: 14px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">我們是專精於網路行銷及廣告的公司，為客戶量身規劃網路行銷策略。擁有專案的顧問群，抓準客戶搜尋意圖，使您的企業更上一層樓。</span></p>\r\n												</div>\r\n												</div>\r\n												</td>\r\n											</tr>\r\n										</tbody>\r\n									</table>\r\n									</td>\r\n								</tr>\r\n							</tbody>\r\n						</table>\r\n						</td>\r\n					</tr>\r\n				</tbody>\r\n			</table>\r\n\r\n			<table align=\"center\" border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"row row-4\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt;\" width=\"100%\">\r\n				<tbody>\r\n					<tr>\r\n						<td>&nbsp;\r\n						<table 100=\"\" align=\"center\" border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"row-content stack\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; background-color: #ffffff; color: #000000; width=\">\r\n							<tbody>\r\n								<tr>\r\n									<td class=\"column\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; font-weight: 400; text-align: left; vertical-align: top; background-color: #fafafa; border-top: 0px; border-right: 0px; border-bottom: 0px; border-left: 0px;\" width=\"41.666666666666664%\">\r\n									<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"text_block\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; word-break: break-word;\" width=\"100%\">\r\n										<tbody>\r\n											<tr>\r\n												<td style=\"padding-bottom:20px;padding-left:30px;padding-right:30px;padding-top:30px;\">\r\n												<div style=\"font-family: sans-serif\">\r\n												<div style=\"font-size: 14px; font-family: Poppins, Arial, Helvetica, sans-serif; mso-line-height-alt: 16.8px; color: #657dcb; line-height: 1.2;\">\r\n												<p style=\"margin: 0; font-size: 14px; text-align: left;\"><span style=\"font-size:38px;\">服務內容</span></p>\r\n												</div>\r\n												</div>\r\n												</td>\r\n											</tr>\r\n										</tbody>\r\n									</table>\r\n\r\n									<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"text_block\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; word-break: break-word;\" width=\"100%\">\r\n										<tbody>\r\n											<tr>\r\n												<td style=\"padding-bottom:20px;padding-left:30px;padding-right:30px;padding-top:20px;\">\r\n												<div style=\"font-family: sans-serif\">\r\n												<div style=\"font-size: 12px; font-family: Poppins, Arial, Helvetica, sans-serif; mso-line-height-alt: 18px; color: #1d1d1b; line-height: 1.5;\">\r\n												<p style=\"margin: 0; font-size: 18px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">-SEO搜尋引擎優化</span></p>\r\n\r\n												<p style=\"margin: 0; font-size: 18px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">-聯盟行銷平台</span></p>\r\n\r\n												<p style=\"margin: 0; font-size: 18px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">-關鍵字廣告</span></p>\r\n\r\n												<p style=\"margin: 0; font-size: 18px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">-社群行銷整合服務</span></p>\r\n\r\n												<p style=\"margin: 0; font-size: 18px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">-影音行銷整合服務</span></p>\r\n\r\n												<p style=\"margin: 0; font-size: 18px; text-align: left; mso-line-height-alt: 27px;\"><span style=\"font-size:18px;\">-網紅行銷整合服務</span></p>\r\n												</div>\r\n												</div>\r\n												</td>\r\n											</tr>\r\n										</tbody>\r\n									</table>\r\n									</td>\r\n									<td class=\"column\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt; font-weight: 400; text-align: left; vertical-align: top; background-color: #fafafa; border-top: 0px; border-right: 0px; border-bottom: 0px; border-left: 0px;\" width=\"58.333333333333336%\">\r\n									<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" class=\"image_block\" role=\"presentation\" style=\"mso-table-lspace: 0pt; mso-table-rspace: 0pt;\" width=\"100%\">\r\n										<tbody>\r\n											<tr>\r\n												<td style=\"width:100%;padding-right:0px;padding-left:0px;\">\r\n												<div align=\"center\" style=\"line-height:10px\"><img alt=\"About us\" src=\"https://d15k2d11r6t6rl.cloudfront.net/public/users/Integrators/BeeProAgency/757844_741267/3.jpeg\" style=\"display: block; height: auto; border: 0; max-width: 100%;\" title=\"About us\" width=\"394\" /></div>\r\n												</td>\r\n											</tr>\r\n										</tbody>\r\n									</table>\r\n									</td>\r\n								</tr>\r\n							</tbody>\r\n						</table>\r\n						</td>\r\n					</tr>\r\n				</tbody>\r\n			</table>\r\n			</td>\r\n		</tr>\r\n	</tbody>\r\n</table>\r\n<br />\r\n<!-- End -->', '', '', '', '', 1, 0, 'admin', '2021-11-12 18:23:46', '2022-03-16 17:14:56');

-- --------------------------------------------------------

--
-- 資料表結構 `connection_category`
--

CREATE TABLE `connection_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `connection_category`
--

INSERT INTO `connection_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '111', 1, -2, 'mukidev', '2021-10-06 11:11:41', '2021-10-06 11:12:14'),
(2, '產品詢問', 1, 1, 'mukidev', '2021-10-15 20:32:16', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `connection_file`
--

CREATE TABLE `connection_file` (
  `id` int(11) NOT NULL,
  `connection_id` int(11) NOT NULL,
  `file` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `connection_file`
--

INSERT INTO `connection_file` (`id`, `connection_id`, `file`) VALUES
(1, 2, ''),
(2, 3, ''),
(3, 4, ''),
(4, 5, ''),
(5, 6, ''),
(6, 7, ''),
(7, 8, ''),
(8, 9, ''),
(9, 10, '');

-- --------------------------------------------------------

--
-- 資料表結構 `connection_list`
--

CREATE TABLE `connection_list` (
  `id` int(11) NOT NULL,
  `connection_item` varchar(500) NOT NULL,
  `connection_number` varchar(50) NOT NULL,
  `contact_person_number` varchar(50) NOT NULL,
  `contact_person_name` varchar(50) NOT NULL,
  `contact_person_email` varchar(100) NOT NULL,
  `contact_person_phone` varchar(100) NOT NULL,
  `contact_person_fax` varchar(100) NOT NULL,
  `company` varchar(200) NOT NULL,
  `company_url` varchar(200) NOT NULL,
  `zip_code` varchar(100) NOT NULL,
  `city_name` varchar(100) NOT NULL,
  `area_name` varchar(100) NOT NULL,
  `addres` varchar(100) NOT NULL,
  `industry_id` int(11) NOT NULL,
  `subject` varchar(50) NOT NULL,
  `content` text NOT NULL,
  `material` varchar(100) NOT NULL,
  `surface_treatment` varchar(100) NOT NULL,
  `special_comment` varchar(100) NOT NULL,
  `file` varchar(100) NOT NULL,
  `connection_date` datetime NOT NULL,
  `reply_content` text NOT NULL,
  `inquire_status` tinyint(3) NOT NULL,
  `inquire` varchar(200) NOT NULL,
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `connection_list`
--

INSERT INTO `connection_list` (`id`, `connection_item`, `connection_number`, `contact_person_number`, `contact_person_name`, `contact_person_email`, `contact_person_phone`, `contact_person_fax`, `company`, `company_url`, `zip_code`, `city_name`, `area_name`, `addres`, `industry_id`, `subject`, `content`, `material`, `surface_treatment`, `special_comment`, `file`, `connection_date`, `reply_content`, `inquire_status`, `inquire`, `modifier`, `create_time`, `modify_time`) VALUES
(36, '', '20211224202554789', '5', 'Yann', 'winhoyclin@gmail.com', '0422143321', '', 'YC', '', '', '', '', '', 0, '詢價', 'iB系列', '', '', '', '', '2021-12-24 20:25:54', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(37, '', '20211224203326236', '5', 'Yann', 'winhoyclin@gmail.com', '0422143321', '', 'YC', '', '', '', '', '', 0, '詢價', 'iB系列', '', '', '', '', '2021-12-24 20:33:26', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(38, '', '2021122420342079', '5', 'Yann', 'winhoyclin@gmail.com', '0422143321', '', 'YC', '', '', '', '', '', 0, '詢價', 'iB系列', '', '', '', '', '2021-12-24 20:34:20', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(39, '', '20211224210234666', '6', 'yy', 'ycb2bseo@gmail.com', '23412342', '', '1', '', '', '', '', '', 0, '主旨', '內容', '', '', '', '', '2021-12-24 21:02:34', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(40, '', '20211224210341788', '6', 'yy', 'ycb2bseo@gmail.com', '23412342', '', '1', '', '', '', '', '', 0, '主旨', '內容', '', '', '', '', '2021-12-24 21:03:41', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(41, '', '20211224210801639', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:08:01', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(42, '', '20211224211132693', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:11:32', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(43, '', '20211224211306935', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:13:06', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(44, '', '20211224211311895', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:13:11', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(45, '', '20211224211415874', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:14:15', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(46, '', '20211224211601343', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:16:01', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(47, '', '2021122421161548', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:16:15', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(48, '', '20211224211656988', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:16:56', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(49, '', '2021122421170836', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:17:08', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(50, '', '20211224212335187', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:23:35', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(51, '', '20211224212722543', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價', '內容是ib系列的', '', '', '', '', '2021-12-24 21:27:22', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(52, '', '20211224213726145', '7', 'yy', 'winhoyclin@gmail.com', '23412342', '', 'YC', '', '', '', '', '', 0, '詢價1', '內容是ib系列的', '', '', '', '', '2021-12-24 21:37:26', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(53, '', '20220406151006498', '8', 'Henrytox', 'j.trujillo122@gmail.com', '89038038699', '', 'google', '', '', '', '', '', 0, 'The additional income is available for everyone us', 'Financial robot is your success formula is found. Learn more about it. \r\nhttps://t.me/Crypto2022toolbot', '', '', '', '', '2022-04-06 15:10:06', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(54, '', '20220415071345602', '9', 'Henrytox', 'hdpvlfmsi@yahoo.com', '89039352843', '', 'google', '', '', '', '', '', 0, 'Still not a millionaire? Fix it now! ', 'This robot will help you to make hundreds of dollars each day. \r\nhttps://profit-gold-strategy.life/?u=bdlkd0x&o=x7t8nng', '', '', '', '', '2022-04-15 07:13:45', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(55, '', '20220415235605865', '10', 'Henrytox', 'Bball4josh@aol.com', '89038530158', '', 'google', '', '', '', '', '', 0, 'Buy everything you want earning money online. ', 'Financial robot is the best companion of rich people. \r\nhttps://profit-gold-strategy.life/?u=bdlkd0x&o=x7t8nng', '', '', '', '', '2022-04-15 23:56:05', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(56, '', '20220416193518809', '10', 'Henrytox', 'robanlo7@yahoo.com', '89039202142', '', 'google', '', '', '', '', '', 0, 'Need some more money? Robot will earn them really ', 'Make your computer to be you earning instrument. https://deruyteryachting.nl/gotodate/go', '', '', '', '', '2022-04-16 19:35:18', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(57, '', '20220418055657717', '10', 'Henrytox', 'relient90@gmail.com', '89033224558', '', 'google', '', '', '', '', '', 0, 'The financial Robot works for you even when you sl', 'The best online job for retirees. Make your old ages rich. https://deruyteryachting.nl/gotodate/go', '', '', '', '', '2022-04-18 05:56:57', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(58, '', '2022041823113874', '10', 'Henrytox', 'Jrod8715@wowway.com', '89032975030', '', 'google', '', '', '', '', '', 0, 'Check out the newest way to make a fantastic profi', 'Have no money? It’s easy to earn them online here. https://deruyteryachting.nl/gotodate/go', '', '', '', '', '2022-04-18 23:11:38', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(59, '', '20220420025047144', '10', 'Henrytox', 'la-tigresa-negra@hotmail.com', '89033456847', '', 'google', '', '', '', '', '', 0, 'Making money is very easy if you use the financial', 'The online financial Robot is your key to success. https://deruyteryachting.nl/gotodate/go', '', '', '', '', '2022-04-20 02:50:47', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(60, '', '2022042018330683', '10', 'Henrytox', 'sarlitaz@hotmail.com', '89037491798', '', 'google', '', '', '', '', '', 0, 'Find out about the easiest way of money earning. ', 'Small investments can bring tons of dollars fast. https://deruyteryachting.nl/gotodate/go', '', '', '', '', '2022-04-20 18:33:06', '', 0, '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `contact`
--

CREATE TABLE `contact` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL COMMENT '問題分類ID',
  `member_id` int(11) NOT NULL COMMENT 'FK: member_list',
  `contact_name` varchar(50) NOT NULL COMMENT '聯絡人名稱',
  `company` varchar(50) NOT NULL,
  `gender` tinyint(3) NOT NULL COMMENT '性別:0:女、1:男',
  `email` varchar(200) NOT NULL COMMENT '電子信箱',
  `mobile` varchar(30) NOT NULL COMMENT '手機',
  `tel` varchar(20) NOT NULL COMMENT '電話',
  `zip_code` varchar(10) NOT NULL COMMENT '郵遞區號',
  `city_name` varchar(30) NOT NULL COMMENT '城市名稱',
  `area_name` varchar(30) NOT NULL COMMENT '區域名稱',
  `address` varchar(200) NOT NULL COMMENT '地址',
  `subject` varchar(100) NOT NULL COMMENT '主旨',
  `content` text NOT NULL COMMENT '內容',
  `re_content` mediumtext NOT NULL COMMENT '回覆內容',
  `ip_addr` varchar(15) NOT NULL COMMENT 'IP地址',
  `status` tinyint(1) NOT NULL COMMENT '狀態:0:未回覆1:已回覆2:不處理',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='留言資料表' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `contact_category`
--

CREATE TABLE `contact_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='聯絡問題分類資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `contact_category`
--

INSERT INTO `contact_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '123', 1, 1, 'mukidev', '2020-10-27 11:36:53', '2020-10-27 11:36:56');

-- --------------------------------------------------------

--
-- 資料表結構 `contact_logs`
--

CREATE TABLE `contact_logs` (
  `id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL COMMENT '留言ID',
  `re_content` text NOT NULL COMMENT '回覆內容',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:待回覆1:已回覆2:不回覆',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='留言修改紀錄資料表' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `coordinate_category`
--

CREATE TABLE `coordinate_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='座標分類資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `coordinate_category`
--

INSERT INTO `coordinate_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '圖書館', 1, 1, 'mukidev', '2020-04-24 15:31:44', '2020-04-24 16:11:56'),
(2, '美術館', 2, 1, 'mukidev', '2020-04-24 15:31:50', '2020-05-04 11:47:12');

-- --------------------------------------------------------

--
-- 資料表結構 `coordinate_list`
--

CREATE TABLE `coordinate_list` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL COMMENT '分類ID',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `content` text NOT NULL COMMENT '內容',
  `description` text NOT NULL COMMENT '描述',
  `zip_code` varchar(200) NOT NULL COMMENT '區碼',
  `city_name` varchar(200) NOT NULL COMMENT '縣市',
  `area_name` varchar(200) NOT NULL COMMENT '地區',
  `address` varchar(200) NOT NULL COMMENT '地址',
  `latitude` double NOT NULL COMMENT '緯度',
  `longitude` double NOT NULL COMMENT '經度',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態:0隱藏1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='座標資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `coordinate_list`
--

INSERT INTO `coordinate_list` (`id`, `category_id`, `topic`, `content`, `description`, `zip_code`, `city_name`, `area_name`, `address`, `latitude`, `longitude`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, '臺中市立圖書館總館', '', '', '406', '臺中市', '北屯區', '豐樂路二段158號', 24.194817, 120.680108, 1, 1, 'mukidev', '2020-05-04 11:01:46', '2020-05-04 11:35:39'),
(2, 1, '臺中市立圖書館 精武圖書館', '', '', '404', '臺中市', '北區', '精武路291之3號', 24.145972, 120.684864, 2, 1, 'mukidev', '2020-05-04 11:38:00', '0000-00-00 00:00:00'),
(3, 1, '國立公共資訊圖書館', '', '', '402', '臺中市', '南區', '五權南路100號', 24.127401, 120.670799, 3, 1, 'mukidev', '2020-05-04 11:38:27', '0000-00-00 00:00:00'),
(4, 1, '臺中市立圖書館西區分館', '', '', '403', '臺中市', '西區', '精誠路256號', 24.149438, 120.654951, 4, 1, 'mukidev', '2020-05-04 11:38:48', '0000-00-00 00:00:00'),
(5, 1, '臺中市立圖書館南屯分館', '', '', '408', '臺中市', '南屯區', '大墩十二街361號', 24.149749, 120.644814, 5, 1, 'mukidev', '2020-05-04 11:39:14', '0000-00-00 00:00:00'),
(6, 1, '臺中市立圖書館大里分館', '', '', '412', '臺中市', '大里區', '中興路一段163號', 24.087474, 120.695571, 6, 1, 'mukidev', '2020-05-04 11:39:45', '0000-00-00 00:00:00'),
(7, 1, '臺中市立圖書館溪西分館', '', '', '407', '臺中市', '西屯區', '福玄路1號', 24.1758, 120.625576, 7, 1, 'mukidev', '2020-05-04 11:40:08', '0000-00-00 00:00:00'),
(8, 1, '臺中市立圖書館南區分館', '', '', '402', '臺中市', '南區', '五權南路335號', 24.120054, 120.669736, 8, 1, 'mukidev', '2020-05-04 11:40:33', '0000-00-00 00:00:00'),
(9, 1, '臺中市立圖書館中區分館', '', '', '400', '臺中市', '中區', '成功路300號7樓', 24.143811, 120.679847, 9, 1, 'mukidev', '2020-05-04 11:41:04', '0000-00-00 00:00:00'),
(10, 1, '臺中市立圖書館北屯分館', '', '', '406', '臺中市', '北屯區', '大連路三段122號', 24.174561, 120.694256, 10, 1, 'mukidev', '2020-05-04 11:41:31', '0000-00-00 00:00:00'),
(11, 1, '臺中市立圖書館西屯分館', '', '', '407', '臺中市', '西屯區', '福星路666號', 24.172985, 120.649023, 11, 1, 'mukidev', '2020-05-04 11:42:00', '0000-00-00 00:00:00'),
(12, 1, '臺中市立圖書館大墩分館', '', '', '403', '臺中市', '西區', '英才路600號', 24.141458, 120.665987, 12, 1, 'mukidev', '2020-05-04 11:42:39', '0000-00-00 00:00:00'),
(13, 1, '臺中市立圖書館龍井山頂分館', '', '', '434', '臺中市', '龍井區', '中沙路新庄仔巷19-1號', 24.18022, 120.576606, 13, 1, 'mukidev', '2020-05-04 11:43:07', '0000-00-00 00:00:00'),
(14, 1, '臺中市立圖書館北區分館', '', '', '404', '臺中市', '北區', '健行路359號', 24.158879, 120.683213, 14, 1, 'mukidev', '2020-05-04 11:43:32', '0000-00-00 00:00:00'),
(15, 1, '台中市立圖書館李科永紀念圖書分館', '', '', '408', '臺中市', '南屯區', '龍富路五段1號', 24.152065, 120.626466, 15, 1, 'mukidev', '2020-05-04 11:44:28', '0000-00-00 00:00:00'),
(16, 1, '臺中市立圖書館大墩兒童分館', '', '', '406', '臺中市', '北屯區', '興安路一段162號', 24.169285, 120.694566, 16, 1, 'mukidev', '2020-05-04 11:44:51', '0000-00-00 00:00:00'),
(17, 1, '台中市國立圖書館', '', '', '402', '臺中市', '南區', '五權南路100號', 24.127401, 120.670799, 17, 1, 'mukidev', '2020-05-04 11:45:20', '0000-00-00 00:00:00'),
(18, 1, '臺中市立圖書館東區分館', '', '', '401', '臺中市', '東區', '建德街144號', 24.129543, 120.689564, 18, 1, 'mukidev', '2020-05-04 11:45:46', '0000-00-00 00:00:00'),
(19, 1, '國立臺中教育大學圖書館', '', '', '403', '臺中市', '西區', '民生路140號', 24.143762, 120.670513, 19, 1, 'mukidev', '2020-05-04 11:46:14', '0000-00-00 00:00:00'),
(20, 1, '臺中市立圖書館太平坪林分館', '', '', '411', '臺中市', '太平區', '中山路一段213號', 24.142102, 120.731215, 20, 1, 'mukidev', '2020-05-04 11:46:47', '0000-00-00 00:00:00'),
(21, 2, '國立台灣美術館', '', '', '403', '臺中市', '西區', '五權西路一段2號', 24.141182, 120.663308, 1, 1, 'mukidev', '2020-05-04 11:47:31', '0000-00-00 00:00:00'),
(22, 2, '勤美術館', '', '', '403', '臺中市', '西區', '館前路71號', 24.152346, 120.663566, 2, 1, 'mukidev', '2020-05-04 11:48:11', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `coupon`
--

CREATE TABLE `coupon` (
  `id` int(11) NOT NULL,
  `auro_coupon_code` varchar(50) NOT NULL COMMENT '自動coupon代碼',
  `prefix_code` varchar(10) NOT NULL COMMENT '序號前綴',
  `fixed_code` varchar(50) NOT NULL COMMENT '固定代碼(活動coupon使用)',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `send_type` varchar(20) NOT NULL COMMENT '發送類型: all_member:全站會員、custom_member:特定會員、import_member: 匯入會員',
  `send_day` smallint(6) NOT NULL COMMENT '傳送天數(自動coupon使用，觸發後幾天後傳送)',
  `send_time` datetime NOT NULL COMMENT '傳送時間',
  `effect_day` mediumint(9) NOT NULL COMMENT '可使用天數',
  `start_date` date NOT NULL COMMENT '開始日期',
  `end_date` date NOT NULL COMMENT '結束日期',
  `is_send` tinyint(3) NOT NULL COMMENT '是否傳送:0:否、1:發送中、2:已發送',
  `achieve_price` decimal(19,4) NOT NULL COMMENT '門檻金額',
  `discount_price` decimal(19,4) NOT NULL COMMENT '折扣金額(折扣類型為1時值為%，折扣類型為2時為金額)',
  `email_subject` varchar(100) NOT NULL COMMENT 'E-mail主旨',
  `email_content` text NOT NULL COMMENT 'E-mail內容',
  `sms_send_status` tinyint(3) NOT NULL COMMENT '簡訊發送狀態(0:不發送、1可發送)',
  `sms_content` text NOT NULL COMMENT '簡訊內容',
  `discount_type` tinyint(3) NOT NULL COMMENT '折扣類型:1:滿額折扣、2:滿額固定折扣',
  `coupon_type` tinyint(3) NOT NULL COMMENT 'coupon類型:1:自動coupon、2:手動coupon、3:通用coupon',
  `use_num` mediumint(9) DEFAULT '999999' COMMENT '使用次數:通用coupon使用，定義同一個會員最多只能使用幾次',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='coupon資料表';

--
-- 傾印資料表的資料 `coupon`
--

INSERT INTO `coupon` (`id`, `auro_coupon_code`, `prefix_code`, `fixed_code`, `topic`, `send_type`, `send_day`, `send_time`, `effect_day`, `start_date`, `end_date`, `is_send`, `achieve_price`, `discount_price`, `email_subject`, `email_content`, `sms_send_status`, `sms_content`, `discount_type`, `coupon_type`, `use_num`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'join_member', 'JO', '', '加入會員', 'all_member', 0, '0000-00-00 00:00:00', 30, '0000-00-00', '0000-00-00', 2, '1000.0000', '150.0000', '加入會員優惠卷', '<p>加入會員優惠卷</p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 0, '', 2, 1, 999999, 1, 'mukidev', '2018-09-26 14:50:44', '2018-10-02 10:02:40'),
(2, 'birthday', 'BD', '', '生日禮', 'all_member', 0, '0000-00-00 00:00:00', 30, '0000-00-00', '0000-00-00', 2, '1000.0000', '90.0000', '生日禮優惠卷', '<p>生日禮優惠卷</p>\r\n\r\n<p> </p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 0, '生日禮優惠卷', 1, 1, 999999, 1, 'mukidev', '2018-09-26 14:50:52', '2018-10-02 10:00:15'),
(3, 'first_purchase', 'FP', '', '首購禮', 'all_member', 10, '0000-00-00 00:00:00', 30, '0000-00-00', '0000-00-00', 2, '1000.0000', '150.0000', '首購禮優惠卷', '<p>首購禮優惠卷</p>\r\n', 0, '首購禮優惠卷', 2, 1, 999999, 1, 'mukidev', '2018-09-26 14:50:57', '2018-10-02 10:00:20'),
(5, '', '', 'test00001', '測試通用coupon', 'all_member', 0, '0000-00-00 00:00:00', 0, '2018-09-01', '2018-09-30', 0, '1000.0000', '80.0000', '測試通用coupon', '<p>測試通用coupon</p>\r\n\r\n<p>測試通用coupon</p>\r\n\r\n<p>測試通用coupon</p>\r\n\r\n<p>測試通用coupon</p>\r\n', 0, '', 1, 3, 5000, 1, 'mukidev', '2018-09-27 14:20:07', '0000-00-00 00:00:00'),
(7, '', 'MTE', '', '測試手動coupon', 'custom_member', 0, '2018-10-02 12:08:32', 0, '2018-10-01', '2018-10-31', 2, '5000.0000', '80.0000', '測試手動coupon', '<p>測試手動coupon</p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 0, '', 1, 2, 1, 1, 'mukidev', '2018-10-02 12:08:46', '2018-10-02 12:43:22'),
(9, '', 'MTEE', '', '測試手動coupon_2', 'all_member', 0, '2018-10-02 14:28:28', 0, '2018-10-01', '2018-10-31', 2, '3000.0000', '100.0000', '測試手動coupon_2', '<p>測試手動coupon_2</p>\r\n\r\n<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 0, '', 2, 2, 1, 1, 'mukidev', '2018-10-02 14:29:00', '2018-10-02 14:38:58'),
(10, '', 'MTE3', '', '測試手動coupon_3', 'all_member', 0, '2019-07-19 14:55:59', 0, '2019-07-01', '2019-12-31', 2, '1000.0000', '90.0000', '測試手動coupon_3', '<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 0, '', 1, 2, 1, 1, 'mukidev', '2019-07-19 14:56:34', '2019-07-19 14:58:06'),
(11, '', '4', '', '20200204 - 週年慶', 'custom_member', 0, '2020-02-04 12:53:10', 0, '2020-02-01', '2024-12-31', 2, '100.0000', '50.0000', 'test1', '名字&nbsp;[name]<br>\r\n序號 [coupon]<br>\r\n使用[dateline]期限 [dateline]<br>\r\n折扣 [discount]', 0, '', 2, 2, 1, 1, 'mukidev', '2020-02-04 12:55:17', '2020-02-04 12:55:34'),
(12, '', '1', '', '1', 'all_member', 0, '2020-10-22 10:30:17', 0, '2020-10-01', '2020-10-15', 0, '1.0000', '1.0000', '1', '1', 1, '1', 1, 2, 1, 1, 'mukidev', '2020-10-22 10:30:33', '0000-00-00 00:00:00'),
(13, '', '', '1', '1', 'all_member', 0, '0000-00-00 00:00:00', 0, '2020-10-01', '2020-10-15', 0, '1.0000', '1.0000', '', '', 0, '', 1, 3, 999999, 1, 'mukidev', '2020-10-22 10:31:27', '0000-00-00 00:00:00'),
(14, '', '', '12', '12', 'all_member', 0, '0000-00-00 00:00:00', 0, '2020-10-23', '2020-10-23', 0, '12.0000', '12.0000', '', '', 0, '', 1, 3, 1, 1, 'mukidev', '2020-10-23 17:56:00', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `coupon_send_list`
--

CREATE TABLE `coupon_send_list` (
  `coupon_id` int(11) NOT NULL COMMENT 'coupon id',
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `is_send` tinyint(3) NOT NULL COMMENT '是否傳送:0:否、1:是',
  `send_time` datetime NOT NULL COMMENT '傳送時間',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='coupon傳送資料表';

--
-- 傾印資料表的資料 `coupon_send_list`
--

INSERT INTO `coupon_send_list` (`coupon_id`, `member_id`, `is_send`, `send_time`, `status`, `modifier`, `create_time`) VALUES
(7, 1, 1, '2018-10-02 12:10:11', 1, 'mukidev', '2018-10-02 12:08:46'),
(9, 1, 1, '2018-10-02 14:38:58', 1, 'mukidev', '2018-10-02 14:29:00'),
(10, 1, 1, '2019-07-19 14:58:06', 1, 'mukidev', '2019-07-19 14:56:34'),
(11, 2, 1, '2020-02-04 12:55:34', 1, 'mukidev', '2020-02-04 12:55:17'),
(12, 1, 0, '0000-00-00 00:00:00', 1, 'mukidev', '2020-10-22 10:30:33'),
(12, 2, 0, '0000-00-00 00:00:00', 1, 'mukidev', '2020-10-22 10:30:33');

-- --------------------------------------------------------

--
-- 資料表結構 `freight_class_interval`
--

CREATE TABLE `freight_class_interval` (
  `id` int(11) NOT NULL,
  `freight_location_id` int(11) NOT NULL COMMENT '運費地點ID',
  `temperature_level` tinyint(3) NOT NULL COMMENT '溫層: 1:常溫、2:冷藏、3:冷凍',
  `start_achieve_price` decimal(19,4) NOT NULL COMMENT '開始門檻金額',
  `end_achieve_price` decimal(19,4) NOT NULL COMMENT '結束門檻金額',
  `freight` decimal(19,4) NOT NULL COMMENT '運費',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0: 關閉；1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '建立時間',
  `modify_time` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='運費級距資料表';

--
-- 傾印資料表的資料 `freight_class_interval`
--

INSERT INTO `freight_class_interval` (`id`, `freight_location_id`, `temperature_level`, `start_achieve_price`, `end_achieve_price`, `freight`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 1, '0.0000', '500.0000', '500.0000', 1, 1, 'mukidev', '2019-08-07 11:37:06', '2019-08-15 17:08:00'),
(2, 1, 1, '1501.0000', '1000000000.0000', '0.0000', 4, 1, 'mukidev', '2019-08-07 11:37:06', '2019-08-15 17:08:00'),
(3, 1, 2, '0.0000', '0.0000', '0.0000', 1, 0, 'mukidev', '2019-08-07 11:37:06', '2019-08-08 12:48:30'),
(4, 1, 2, '1.0000', '1000000000.0000', '0.0000', 2, 0, 'mukidev', '2019-08-07 11:37:06', '2019-08-08 12:48:30'),
(5, 1, 3, '0.0000', '0.0000', '0.0000', 1, 0, 'mukidev', '2019-08-07 11:37:06', '2019-08-08 12:48:30'),
(6, 1, 3, '1.0000', '1000000000.0000', '0.0000', 2, 0, 'mukidev', '2019-08-07 11:37:06', '2019-08-08 12:48:30'),
(7, 2, 1, '0.0000', '3000.0000', '1000.0000', 1, 1, 'mukidev', '2019-08-07 11:37:10', '2019-08-15 17:08:36'),
(8, 2, 1, '10001.0000', '1000000000.0000', '0.0000', 5, 1, 'mukidev', '2019-08-07 11:37:10', '2019-08-15 17:08:36'),
(9, 2, 2, '0.0000', '0.0000', '0.0000', 1, 0, 'mukidev', '2019-08-07 11:37:10', '2019-08-08 12:48:30'),
(10, 2, 2, '1.0000', '1000000000.0000', '0.0000', 2, 0, 'mukidev', '2019-08-07 11:37:10', '2019-08-08 12:48:30'),
(11, 2, 3, '0.0000', '0.0000', '0.0000', 1, 0, 'mukidev', '2019-08-07 11:37:10', '2019-08-08 12:48:30'),
(12, 2, 3, '1.0000', '1000000000.0000', '0.0000', 2, 0, 'mukidev', '2019-08-07 11:37:10', '2019-08-08 12:48:30'),
(13, 1, 1, '501.0000', '1000.0000', '300.0000', 2, 1, 'mukidev', '2019-08-15 17:08:00', '0000-00-00 00:00:00'),
(14, 1, 1, '1001.0000', '1500.0000', '100.0000', 3, 1, 'mukidev', '2019-08-15 17:08:00', '0000-00-00 00:00:00'),
(17, 2, 1, '3001.0000', '5000.0000', '800.0000', 2, 1, 'mukidev', '2019-08-15 17:08:36', '0000-00-00 00:00:00'),
(18, 2, 1, '5001.0000', '7000.0000', '500.0000', 3, 1, 'mukidev', '2019-08-15 17:08:36', '0000-00-00 00:00:00'),
(19, 2, 1, '7001.0000', '10000.0000', '300.0000', 4, 1, 'mukidev', '2019-08-15 17:08:36', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `freight_location`
--

CREATE TABLE `freight_location` (
  `id` int(11) NOT NULL,
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態 0:關閉 1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='運費地點資料表';

--
-- 傾印資料表的資料 `freight_location`
--

INSERT INTO `freight_location` (`id`, `topic`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '台灣', 1, 1, 'mukidev', '2019-08-07 11:37:06', '2019-08-15 17:08:00'),
(2, '離島', 2, 1, 'mukidev', '2019-08-07 11:37:10', '2019-08-15 17:08:36');

-- --------------------------------------------------------

--
-- 資料表結構 `home_block`
--

CREATE TABLE `home_block` (
  `id` int(11) NOT NULL,
  `code` varchar(100) NOT NULL COMMENT '代碼',
  `topic` varchar(50) NOT NULL COMMENT '標題',
  `group_code` varchar(100) NOT NULL COMMENT '區塊群組代碼',
  `title` varchar(100) NOT NULL COMMENT '前台區塊標題',
  `content` text NOT NULL COMMENT '內容',
  `pic` varchar(50) NOT NULL COMMENT '圖片',
  `url_link` varchar(200) NOT NULL COMMENT '連結',
  `sort_id` int(11) NOT NULL COMMENT '順序',
  `type` varchar(20) NOT NULL COMMENT '類型:pic:單張圖片、pic_list:圖片列表、text_editor:文字編輯器、youtube_list:youtube列表',
  `show_status` tinyint(3) NOT NULL DEFAULT '1' COMMENT '是否顯示狀態修改: 0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首頁區塊' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `home_block`
--

INSERT INTO `home_block` (`id`, `code`, `topic`, `group_code`, `title`, `content`, `pic`, `url_link`, `sort_id`, `type`, `show_status`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'block1-1', '區塊1-1', 'SERVICE', '網站建置', '全方位網站流量成長策略', 'website_block20220424120941880669.png', 'https://drive.google.com/drive/folders/12Kl_90Enl4sqYfVLnFKzuhOFUI5vDZXs?usp=sharing', 1, 'pic', 0, 1, 'admin', '2017-11-06 18:08:59', '2022-04-24 12:09:41'),
(2, 'block1-2', '區塊1-2', 'SERVICE', '搜尋引擎優化', '深入分析您的目標客群', 'website_block20220424120950614180.png', '', 2, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2022-04-24 12:09:50'),
(8, 'block1-3', '區塊1-3', 'SERVICE', '廣告投放', '擬定策略，提升成效', 'website_block20220424120958384132.png', 'https://www.airpressure.jp/select/index.php', 3, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2022-04-24 12:09:58'),
(9, 'block1-4', '區塊1-4', 'SERVICE', '社群行銷', '提高品牌認知度', 'website_block2022042412100630467.png', '', 4, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2022-04-24 12:10:06'),
(10, 'block1-5', '區塊1-5', 'ABOUT', '關於言青行銷', '為客戶量身規劃網路行銷策略<br>掌握客戶搜尋意圖<br>使您的企業更上一層樓', 'website_block20220424121015205032.png', 'https://www.youtube.com/user/koganeijapan/featured', 5, 'pic', 0, 1, 'admin', '2020-04-22 15:00:00', '2022-04-24 12:10:15'),
(11, 'block1-6', '區塊1-6', '', '', '代理商', '', '', 6, 'pic', 0, 0, 'admin', '2020-04-22 15:00:00', '2022-01-11 14:04:18');

-- --------------------------------------------------------

--
-- 資料表結構 `home_block_picture`
--

CREATE TABLE `home_block_picture` (
  `id` int(11) NOT NULL,
  `index_block_id` int(11) NOT NULL COMMENT 'FK:block_list，首頁區塊ID',
  `pic_pc` varchar(50) NOT NULL COMMENT '電腦圖片',
  `pic_mobile` varchar(50) NOT NULL COMMENT '手機圖片',
  `url_link` varchar(200) NOT NULL COMMENT '網址',
  `sort_id` int(11) NOT NULL COMMENT '順序',
  `is_open_another` tinyint(3) NOT NULL COMMENT '是否另開視窗:0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首頁區塊圖片' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `inbanner_list`
--

CREATE TABLE `inbanner_list` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `topic` varchar(300) NOT NULL,
  `subtopic` varchar(300) NOT NULL,
  `title` varchar(50) NOT NULL,
  `url_link` varchar(200) NOT NULL,
  `pic_pc` varchar(50) NOT NULL,
  `pic_pc2` varchar(50) NOT NULL,
  `pic_mobile` varchar(50) DEFAULT '',
  `pic_mobile2` varchar(50) NOT NULL,
  `is_open_another` tinyint(3) DEFAULT '0',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態:0隱藏1:顯示',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `inbanner_list`
--

INSERT INTO `inbanner_list` (`id`, `type`, `topic`, `subtopic`, `title`, `url_link`, `pic_pc`, `pic_pc2`, `pic_mobile`, `pic_mobile2`, `is_open_another`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'all', '3', '2', '1', 'https://www.google.com/maps?q=彰化縣鹿港鎮民權路115號&hl=zh-TW&ie=UTF8&sll=23.48575,119.49965&sspn=8.608407,16.907959&hnear=505台灣彰化縣鹿港鎮民權路115號&t=m&z=17', 'banner_list_20211005165403633936.jpg', '', 'banner_list_20211005165403813672.jpg', '', 0, 1, -2, 'mukidev', '2021-10-05 16:54:03', '2021-10-05 16:58:34'),
(2, 'all', '', '', '', '', 'banner_list_20211015152758816407.png', '', 'banner_list_20211015152758678928.png', '', 0, 2, -2, 'mukidev', '2021-10-15 15:27:58', '0000-00-00 00:00:00'),
(3, 'all', '', '', '', '', 'banner_list_20211015152820761330.png', '', 'banner_list_20211015152820951214.png', '', 0, 1, -2, 'mukidev', '2021-10-15 15:28:20', '0000-00-00 00:00:00'),
(4, 'all', '', '', '', '', 'banner_list_20211015192404485343.png', '', 'banner_list_20211015192404972201.png', '', 0, 1, -2, 'mukidev', '2021-10-15 19:24:04', '0000-00-00 00:00:00'),
(5, 'all', 'Rings', 'Constant Innovation And Research To Become A Market Leader', '', '', 'banner_20211112172501228938.png', '', 'banner_list_20211112171449893031.png', '', 0, 2, -2, 'mukidev', '2021-11-12 17:14:50', '2021-11-12 17:25:01'),
(6, 'all', '內頁測試<br>小型2,3口藥液閥', '・縮減配管時間 ・體積小、省空間<br>\r\n・醫療分析用途；小型大流量<br>\r\n・內部容積及容積變化皆最小', '', 'https://official.koganei.co.jp/', 'banner_20211208172010964200.png', 'banner_20211208172011109510.jpg', 'banner_list_20211112172354374032.png', '', 0, 1, -2, 'admin', '2021-11-12 17:23:55', '2022-01-20 22:33:59'),
(7, 'all', 'Rings', 'Constant Innovation And Research To Become A Marke Constant Innovation And Research To Become A Marke', '', '', 'banner_list_20211112172735373283.png', '', 'banner_list_20211112172735252955.png', '', 0, 2, -2, 'mukidev', '2021-11-12 17:27:35', '0000-00-00 00:00:00'),
(8, 'all', '2', '2', '', '', 'banner_20211224182513815601.png', 'banner_20211224151802758889.jpg', 'banner_list_20211224130243297672.png', '', 0, 1, 0, 'admin', '2021-12-24 13:02:43', '2021-12-24 18:25:13'),
(9, 'all', '', '', '', '', 'banner_list_20211227133851836550.jpg', '', '', '', 0, 2, 0, 'admin', '2021-12-27 13:38:51', '0000-00-00 00:00:00'),
(10, 'all', '', '', '', '', 'banner_list_20211227144040482546.png', '', '', '', 0, 3, 0, 'admin', '2021-12-27 14:40:40', '0000-00-00 00:00:00'),
(11, 'all', '', '', '', '', 'banner_list_20220111165717248431.jpg', '', '', '', 0, 4, 0, 'admin', '2022-01-11 16:57:17', '0000-00-00 00:00:00'),
(12, 'all', '', '', '', '', 'banner_list_20220111165732368976.jpg', '', '', '', 0, 5, 0, 'admin', '2022-01-11 16:57:32', '0000-00-00 00:00:00'),
(13, 'all', '', '', '', '', 'banner_list_20220111165745946027.jpg', '', '', '', 0, 6, 0, 'admin', '2022-01-11 16:57:46', '0000-00-00 00:00:00'),
(14, 'about', '', '', '', '', 'banner_list_20220120113311758628.jpeg', '', '', '', 0, 7, 1, 'admin', '2022-01-20 11:33:11', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `index_block`
--

CREATE TABLE `index_block` (
  `id` int(11) NOT NULL,
  `code` varchar(100) NOT NULL COMMENT '代碼',
  `topic` varchar(50) NOT NULL COMMENT '標題',
  `content` text NOT NULL COMMENT '內容',
  `pic` varchar(50) NOT NULL COMMENT '圖片',
  `url_link` varchar(200) NOT NULL COMMENT '連結',
  `sort_id` int(11) NOT NULL COMMENT '順序',
  `type` varchar(20) NOT NULL COMMENT '類型:pic:單張圖片、pic_list:圖片列表、text_editor:文字編輯器、youtube_list:youtube列表',
  `show_status` tinyint(3) NOT NULL DEFAULT '1' COMMENT '是否顯示狀態修改: 0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首頁區塊' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `index_block`
--

INSERT INTO `index_block` (`id`, `code`, `topic`, `content`, `pic`, `url_link`, `sort_id`, `type`, `show_status`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'logo', 'LOGO', '', 'website_logo_20220205183316915913.png', '', 1, 'pic', 0, 1, 'admin', '2017-11-06 18:08:59', '2022-02-05 18:33:16'),
(2, 'favicon', '網址列小icon', '', 'website_favicon_20220205183523591339.png', '', 2, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2022-02-05 18:35:23'),
(8, 'mobile_logo', '前台手機版Logo', '', 'website_mobile_logo_2022020518354752409.png', '', 2, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2022-02-05 18:35:47'),
(9, 'web_logo', '前台電腦版Logo', '', 'website_web_logo_20220205183556550052.png', '', 2, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2022-02-05 18:35:56'),
(10, 'privacy_policy', '隱私權政策', '', '', '', 7, 'text_editor', 0, 1, 'admin', '2020-04-22 15:00:00', '2022-02-05 18:36:04'),
(11, 'terms_of_use', '使用條款', '', '', '', 8, 'text_editor', 0, 1, 'admin', '2020-04-22 15:00:00', '2022-02-05 18:36:10'),
(12, 'youtube', 'youtube', '', '', 'https://www.youtube.com/', 8, 'text_editor', 0, 1, 'admin', '2020-04-22 15:00:00', '2022-02-05 18:36:15'),
(13, 'select_type_jp', '選型工具連結', '', '', 'https://www.airpressure.jp/select/index.php', 8, 'text_editor', 0, 1, 'admin', '2020-04-22 15:00:00', '2022-02-05 18:36:24'),
(14, 'tech_jp', '技術支援連結', '', '', 'https://www.airpressure.jp/select/index.php', 8, 'text_editor', 0, 1, 'admin', '2020-04-22 15:00:00', '2022-02-05 18:36:30'),
(15, 'footer_logo', '前台FooterLogo', '', 'website_footer_logo_20220424121501258050.png', '', 2, 'pic', 0, 1, 'admin', '2022-04-24 12:00:00', '2022-04-24 12:15:01');

-- --------------------------------------------------------

--
-- 資料表結構 `index_block_20211015`
--

CREATE TABLE `index_block_20211015` (
  `id` int(11) NOT NULL,
  `code` varchar(100) NOT NULL COMMENT '代碼',
  `topic` varchar(50) NOT NULL COMMENT '標題',
  `content` text NOT NULL COMMENT '內容',
  `pic` varchar(50) NOT NULL COMMENT '圖片',
  `url_link` varchar(200) NOT NULL COMMENT '連結',
  `sort_id` int(11) NOT NULL COMMENT '順序',
  `type` varchar(20) NOT NULL COMMENT '類型:pic:單張圖片、pic_list:圖片列表、text_editor:文字編輯器、youtube_list:youtube列表',
  `show_status` tinyint(3) NOT NULL DEFAULT '1' COMMENT '是否顯示狀態修改: 0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首頁區塊' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `index_block_20211015`
--

INSERT INTO `index_block_20211015` (`id`, `code`, `topic`, `content`, `pic`, `url_link`, `sort_id`, `type`, `show_status`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'logo', 'LOGO', '', 'website_logo_20211012171933771645.jpg', '', 1, 'pic', 0, 1, 'mukidev', '2017-11-06 18:08:59', '2021-10-12 17:19:33'),
(2, 'favicon', '網址列小icon', '', 'website_favicon_2021101217200197845.jpg', '', 2, 'pic', 0, 1, 'mukidev', '2018-05-11 17:20:18', '2021-10-12 17:20:01'),
(3, 'footer', '頁尾內容', '', '', '', 3, 'text_editor', 0, 1, 'mukidiv', '2017-11-06 18:08:59', '2018-07-11 16:39:23'),
(5, 'index_video', '影片列表', '', '', '', 5, 'youtube_list', 1, 1, 'admin', '2017-11-06 18:08:59', '0000-00-00 00:00:00'),
(6, 'service_terms', '服務條款', '', '', '', 6, 'text_editor', 0, 1, 'mukidev', '2019-12-27 11:18:51', '2019-12-25 11:31:11'),
(7, 'privacy_policy', '隱私權政策', '<h1>隱私權政策</h1>', '', '', 7, 'text_editor', 0, 1, 'mukidev', '2020-04-22 15:00:00', '0000-00-00 00:00:00'),
(8, 'mobile_logo', '前台手機版Logo', '', 'website_mobile_logo_20211007110831504121.jpg', '', 2, 'pic', 0, 1, 'mukidev', '2018-05-11 17:20:18', '2021-10-07 11:08:31'),
(9, 'web_logo', '前台電腦版Logo', '', '', '', 2, 'pic', 0, 1, 'admin', '2018-05-11 17:20:18', '2020-10-28 08:39:00');

-- --------------------------------------------------------

--
-- 資料表結構 `index_block_picture`
--

CREATE TABLE `index_block_picture` (
  `id` int(11) NOT NULL,
  `index_block_id` int(11) NOT NULL COMMENT 'FK:block_list，首頁區塊ID',
  `pic_pc` varchar(50) NOT NULL COMMENT '電腦圖片',
  `pic_mobile` varchar(50) NOT NULL COMMENT '手機圖片',
  `url_link` varchar(200) NOT NULL COMMENT '網址',
  `sort_id` int(11) NOT NULL COMMENT '順序',
  `is_open_another` tinyint(3) NOT NULL COMMENT '是否另開視窗:0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首頁區塊圖片' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `index_block_youtube`
--

CREATE TABLE `index_block_youtube` (
  `id` int(11) NOT NULL,
  `index_block_id` int(11) NOT NULL COMMENT 'FK:block_list，首頁區塊ID',
  `youtube_code` varchar(100) NOT NULL COMMENT 'youtube code',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首頁區塊youtube' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `industry_category`
--

CREATE TABLE `industry_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `industry_category`
--

INSERT INTO `industry_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '特種行業', 1, -2, 'mukidev', '2021-10-06 12:02:18', '0000-00-00 00:00:00'),
(2, '特種行業1', 1, -2, 'mukidev', '2021-10-06 12:08:58', '2021-10-06 12:09:03'),
(3, '特種行業2', 2, -2, 'mukidev', '2021-10-06 12:09:07', '0000-00-00 00:00:00'),
(4, '傳統產業', 1, 1, 'mukidev', '2021-10-15 20:32:08', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `inquire_category`
--

CREATE TABLE `inquire_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `inquire_category`
--

INSERT INTO `inquire_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '111', 1, -2, 'mukidev', '2021-10-13 16:46:54', '0000-00-00 00:00:00'),
(2, '', 2, -2, 'mukidev', '2021-10-15 15:19:47', '0000-00-00 00:00:00'),
(3, 'C rings', 1, 1, 'mukidev', '2021-10-15 20:33:13', '0000-00-00 00:00:00'),
(4, '其他產品', 2, 1, 'mukidev', '2021-10-15 20:33:19', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `inquire_file`
--

CREATE TABLE `inquire_file` (
  `id` int(11) NOT NULL,
  `inquire_id` int(11) NOT NULL,
  `file` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- 資料表結構 `inquire_list`
--

CREATE TABLE `inquire_list` (
  `id` int(11) NOT NULL,
  `inquiry_item` varchar(200) NOT NULL,
  `connection_number` varchar(50) NOT NULL,
  `contact_person_number` varchar(50) NOT NULL,
  `contact_person_name` varchar(50) NOT NULL,
  `contact_person_email` varchar(100) NOT NULL,
  `contact_person_phone` varchar(100) NOT NULL,
  `contact_person_fax` varchar(100) NOT NULL,
  `company` varchar(200) NOT NULL,
  `company_url` varchar(200) NOT NULL,
  `zip_code` varchar(100) NOT NULL,
  `city_name` varchar(100) NOT NULL,
  `area_name` varchar(100) NOT NULL,
  `addres` varchar(100) NOT NULL,
  `trade_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `material` varchar(100) NOT NULL,
  `surface_treatment` varchar(100) NOT NULL,
  `special_comment` varchar(100) NOT NULL,
  `file` varchar(100) NOT NULL,
  `inquire_date` datetime NOT NULL,
  `reply_content` text NOT NULL,
  `inquire_status` tinyint(3) NOT NULL,
  `inquire` varchar(200) NOT NULL,
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `inquire_list`
--

INSERT INTO `inquire_list` (`id`, `inquiry_item`, `connection_number`, `contact_person_number`, `contact_person_name`, `contact_person_email`, `contact_person_phone`, `contact_person_fax`, `company`, `company_url`, `zip_code`, `city_name`, `area_name`, `addres`, `trade_id`, `content`, `material`, `surface_treatment`, `special_comment`, `file`, `inquire_date`, `reply_content`, `inquire_status`, `inquire`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '1', '20211013001', '001', 'muki', 'muki@gmail.com', '0412345678', '0412345678', '沐奇', 'https://www.mukicloud.com/', '403', '臺中市', '西區', '台灣大道二段910號8樓之5', 1, '5434534', '123', '123', '123', '', '2021-10-13 11:03:18', '123123', 0, '123123', 'mukidev', '2021-10-13 11:03:18', '2021-10-13 11:03:18');

-- --------------------------------------------------------

--
-- 資料表結構 `inquire_product`
--

CREATE TABLE `inquire_product` (
  `id` int(11) NOT NULL,
  `inquire_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `amount` int(11) NOT NULL,
  `pickup_datetime` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `inquire_product`
--

INSERT INTO `inquire_product` (`id`, `inquire_id`, `product_id`, `amount`, `pickup_datetime`) VALUES
(1, 1, 32, 100, '2021-10-13 17:36:47'),
(2, 1, 33, 200, '2021-10-13 17:37:00');

-- --------------------------------------------------------

--
-- 資料表結構 `keyword`
--

CREATE TABLE `keyword` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL COMMENT '標題',
  `sort_id` tinyint(4) NOT NULL,
  `status` tinyint(1) NOT NULL COMMENT '狀態:0:關閉1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- 資料表結構 `member_category`
--

CREATE TABLE `member_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '標題',
  `discount_percent` smallint(3) NOT NULL COMMENT '折扣%數',
  `default_status` tinyint(3) NOT NULL COMMENT '預設狀態(建立會員時會自動加入此分類): 0:否、1:是',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='會員分類';

--
-- 傾印資料表的資料 `member_category`
--

INSERT INTO `member_category` (`id`, `category_name`, `discount_percent`, `default_status`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '一般會員', 80, 1, 1, 1, 'mukidev', '2019-07-29 09:41:26', '2019-07-30 10:14:30'),
(4, 'VIP', 0, 0, 2, 1, 'mukidev', '2021-10-15 20:25:34', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `member_coin`
--

CREATE TABLE `member_coin` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `coin_auto_id` int(11) NOT NULL COMMENT '自動coin ID',
  `orders_id` int(11) NOT NULL COMMENT '訂單ID(0:代表非訂單產生)',
  `orders_number` varchar(20) NOT NULL COMMENT '訂單編號',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `get_coin` decimal(19,4) NOT NULL COMMENT '取得紅利',
  `use_coin` decimal(19,4) NOT NULL COMMENT '使用紅利',
  `produce_status` tinyint(3) NOT NULL COMMENT '產生狀態:0:訂單產生，1:手動調整、2:自動紅利產生',
  `effective_date` date NOT NULL COMMENT '生效時間',
  `failure_date` date NOT NULL COMMENT '失效時間',
  `modifier` varchar(30) NOT NULL COMMENT '修改者',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='會員紅利資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `member_coin`
--

INSERT INTO `member_coin` (`id`, `member_id`, `coin_auto_id`, `orders_id`, `orders_number`, `topic`, `get_coin`, `use_coin`, `produce_status`, `effective_date`, `failure_date`, `modifier`, `create_time`) VALUES
(1, 1, 0, 0, '', '測試手動紅利', '100.0000', '0.0000', 1, '2018-09-25', '2018-10-25', 'mukidev', '2018-09-25 16:26:30'),
(2, 1, 0, 0, '', '測試手動紅利_2', '100.0000', '0.0000', 1, '2019-07-10', '2019-08-09', 'mukidev', '2019-07-10 14:41:54'),
(3, 2, 0, 0, '', 'test1', '500000.0000', '0.0000', 1, '2020-02-01', '2022-10-27', 'admin', '2020-02-04 12:41:45'),
(4, 2, 0, 0, '', '1321', '0.0000', '1.0000', 1, '2020-10-22', '2020-10-23', 'mukidev', '2020-10-22 10:25:33'),
(5, 2, 0, 0, '', '123', '123.0000', '0.0000', 1, '2020-10-22', '2021-02-22', 'mukidev', '2020-10-22 10:37:27');

-- --------------------------------------------------------

--
-- 資料表結構 `member_coin_use_logs`
--

CREATE TABLE `member_coin_use_logs` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `orders_id` int(11) NOT NULL COMMENT '訂單ID(使用紅利的訂單)',
  `member_coin_id` int(11) NOT NULL COMMENT '會員紅利ID(使用會員紅利的ID)',
  `coin` mediumint(9) NOT NULL COMMENT '紅利',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='會員紅利使用紀錄';

--
-- 傾印資料表的資料 `member_coin_use_logs`
--

INSERT INTO `member_coin_use_logs` (`id`, `member_id`, `orders_id`, `member_coin_id`, `coin`, `modifier`, `create_time`) VALUES
(1, 2, 0, 3, 1, 'system', '2020-10-22 10:25:33');

-- --------------------------------------------------------

--
-- 資料表結構 `member_coupon`
--

CREATE TABLE `member_coupon` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `coupon_id` int(11) NOT NULL COMMENT 'coupon id',
  `orders_id` int(11) NOT NULL COMMENT '訂單ID',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `prefix_code` varchar(10) NOT NULL COMMENT '序號前綴',
  `code` varchar(20) NOT NULL COMMENT 'Coupon號碼',
  `full_code` varchar(100) NOT NULL COMMENT '完整代碼',
  `achieve_price` decimal(19,4) NOT NULL COMMENT '門檻金額',
  `discount_price` decimal(19,4) NOT NULL COMMENT '折扣金額(折扣類型為1時值為%，折扣類型為2時為金額)',
  `get_date` date NOT NULL COMMENT '取得日期',
  `start_date` date NOT NULL COMMENT '開始日期',
  `end_date` date NOT NULL COMMENT '結束日期',
  `use_status` tinyint(3) NOT NULL COMMENT '使用狀態:0未使用、1:已使用',
  `use_date` date NOT NULL COMMENT '使用日期',
  `coupon_type` tinyint(3) NOT NULL COMMENT 'coupon類型:1:自動coupon、2:手動coupon、3:通用coupon',
  `discount_type` int(11) NOT NULL COMMENT '折扣類型:1:滿額折扣、2:滿額固定折扣',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:啟用',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='會員coupon';

--
-- 傾印資料表的資料 `member_coupon`
--

INSERT INTO `member_coupon` (`id`, `member_id`, `coupon_id`, `orders_id`, `topic`, `prefix_code`, `code`, `full_code`, `achieve_price`, `discount_price`, `get_date`, `start_date`, `end_date`, `use_status`, `use_date`, `coupon_type`, `discount_type`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(13, 1, 1, 0, '加入會員', 'JO', '31016324', 'JO31016324', '1000.0000', '150.0000', '2018-10-02', '2018-10-02', '2018-11-01', 0, '0000-00-00', 1, 2, 1, 'system', '2018-10-02 10:03:11', '0000-00-00 00:00:00'),
(16, 1, 2, 0, '生日禮', 'BD', '61871463', 'BD61871463', '1000.0000', '90.0000', '2018-10-02', '2018-10-02', '2018-11-01', 0, '0000-00-00', 1, 2, 1, 'system', '2018-10-02 11:29:17', '0000-00-00 00:00:00'),
(19, 1, 7, 0, '測試手動coupon', 'MTE', '50368340', 'MTE50368340', '5000.0000', '80.0000', '2018-10-02', '2018-10-01', '2018-10-31', 0, '0000-00-00', 2, 1, 1, 'mukidev', '2018-10-02 12:43:22', '0000-00-00 00:00:00'),
(25, 1, 9, 0, '測試手動coupon_2', 'MTEE', '10769742', 'MTEE10769742', '3000.0000', '100.0000', '2018-10-02', '2018-10-01', '2018-10-31', 0, '0000-00-00', 2, 2, 1, 'mukidev', '2018-10-02 14:38:58', '0000-00-00 00:00:00'),
(26, 1, 10, 0, '測試手動coupon_3', 'MTE3', '15373750', 'MTE315373750', '1000.0000', '90.0000', '2019-07-19', '2019-07-01', '2019-12-31', 0, '0000-00-00', 2, 1, 1, 'mukidev', '2019-07-19 14:58:06', '0000-00-00 00:00:00'),
(27, 2, 11, 0, '20200204 - 週年慶', '4', '98398718', '498398718', '100.0000', '50.0000', '2020-02-04', '2020-02-01', '2024-12-31', 0, '0000-00-00', 2, 2, 1, 'mukidev', '2020-02-04 12:55:34', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `member_favorite`
--

CREATE TABLE `member_favorite` (
  `member_id` int(11) NOT NULL,
  `favorite_type` tinyint(4) NOT NULL COMMENT '1: 地圖',
  `favorite_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `member_favorite`
--

INSERT INTO `member_favorite` (`member_id`, `favorite_type`, `favorite_id`) VALUES
(1, 1, 11);

-- --------------------------------------------------------

--
-- 資料表結構 `member_list`
--

CREATE TABLE `member_list` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL COMMENT '分類ID',
  `account` varchar(100) NOT NULL COMMENT '帳號',
  `password` varchar(50) NOT NULL COMMENT '密碼',
  `pic` varchar(100) NOT NULL COMMENT '圖片',
  `member_number` varchar(100) NOT NULL COMMENT '會員編號',
  `member_name` varbinary(255) NOT NULL COMMENT '姓名',
  `gender` tinyint(3) NOT NULL COMMENT '性別:0:女、1:男',
  `birthday` date NOT NULL COMMENT '生日',
  `company` varbinary(200) NOT NULL COMMENT '公司名稱',
  `phone` varbinary(200) NOT NULL COMMENT '電話',
  `mobile` varbinary(200) NOT NULL COMMENT '手機',
  `email` varbinary(200) NOT NULL COMMENT 'E-mail',
  `zip_code` varbinary(200) NOT NULL COMMENT '郵遞區號',
  `city_name` varbinary(200) NOT NULL COMMENT '城市名稱',
  `area_name` varbinary(200) NOT NULL COMMENT '區域名稱',
  `address` varbinary(200) NOT NULL COMMENT '地址',
  `content` text NOT NULL COMMENT '備註',
  `epaper_subscribe_status` tinyint(3) NOT NULL COMMENT '訂閱電子報: 0: 不訂閱、1:僅E-mail、2:僅簡訊、3:兩者皆有',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='會員資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `member_list`
--

INSERT INTO `member_list` (`id`, `category_id`, `account`, `password`, `pic`, `member_number`, `member_name`, `gender`, `birthday`, `company`, `phone`, `mobile`, `email`, `zip_code`, `city_name`, `area_name`, `address`, `content`, `epaper_subscribe_status`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 'mukitest', 'e10adc3949ba59abbe56e057f20f883e', 'member_20180904151754123658.jpg', '', 0xead7363b521ff0a623d70e5316268c30, 0, '1988-10-10', '', 0x949bb5d60c9fedab654982d8fd300159, 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0xc1b36cbfeb1a41dbc63cf291b9d8665c, 0xc8d325305a76538c2a45df53a0d21e64, 0xf4d7ada52b8d2b47a44d9d75acf192ab, 0xf6de53b247671b28482a6b9a31d6f16f, '', 3, 1, 'mukidev', '2018-05-03 14:32:26', '2021-10-15 18:42:02'),
(2, 1, 'mukicorn@gmail.com', 'e10adc3949ba59abbe56e057f20f883e', '', '', 0xf31e9553b8c01ece596dfe4186f413d8, 0, '1980-08-16', '', 0x3698b3cc45e3140b8d8793af805ae0bd, 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, '', 0, 1, '前台註冊', '2020-02-04 12:14:11', '0000-00-00 00:00:00'),
(3, 1, '', '', '', '1', 0x1071bb9af14b127157476f1e1572acdc, 0, '0000-00-00', 0x2cc03c54a389cb6e1b9a6022edc65f70, 0x34c8b9edf0f9526c5680bc9fa4b49a47, '', 0x30afbd34272f1a22df7d0001657d363e, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 17:44:14', '0000-00-00 00:00:00'),
(4, 1, '', '', '', '2', 0x142b1aa6858a07f9f046400ffd4c203b, 0, '0000-00-00', 0xa63b1f251a157680e11f46f41ccce70b, 0x165e9e536e1ef2ae81d6aaad8982a0d9, '', 0x62dffab56c316f4768cdba618d33611c502ce390403a76f352ef6d05d6a15ce4, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 17:46:12', '0000-00-00 00:00:00'),
(5, 1, '', '', '', '3', 0x1071bb9af14b127157476f1e1572acdc, 0, '0000-00-00', 0x1071bb9af14b127157476f1e1572acdc, 0x91a349f380cd480ce7d43714dc584d7a, '', 0xbd15afa6cca7399234a2431bcbfa4556, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 18:42:30', '0000-00-00 00:00:00'),
(6, 1, '', '', '', '4', 0x1071bb9af14b127157476f1e1572acdc, 0, '0000-00-00', 0x1071bb9af14b127157476f1e1572acdc, 0x91a349f380cd480ce7d43714dc584d7a, '', 0x782ffe99e6ab66c4508913cd5fb0baef, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 18:43:34', '0000-00-00 00:00:00'),
(7, 1, '', '', '', '5', 0xb1afa4000911887ef3ef5282e122a032, 0, '0000-00-00', 0xb798eb2b59d4164f55d0c197759a317a, 0xad579ecba58454d71312e1e099073765, '', 0x365d7afc86e36ba3cdbfda9180d3dea010c536872738e784c7fa68e6bf08487b, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 20:03:19', '0000-00-00 00:00:00'),
(8, 1, '', '', '', '6', 0x0cc2589f22b1b16c0d52dc789fa9844d, 0, '0000-00-00', 0x1071bb9af14b127157476f1e1572acdc, 0x43006f7b2038d9dfe34a87a8c409f7ee, '', 0x62dffab56c316f4768cdba618d33611c502ce390403a76f352ef6d05d6a15ce4, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 21:02:34', '0000-00-00 00:00:00'),
(9, 1, '', '', '', '7', 0x0cc2589f22b1b16c0d52dc789fa9844d, 0, '0000-00-00', 0xb798eb2b59d4164f55d0c197759a317a, 0x43006f7b2038d9dfe34a87a8c409f7ee, '', 0x365d7afc86e36ba3cdbfda9180d3dea010c536872738e784c7fa68e6bf08487b, '', '', '', '', '', 0, 1, '前台註冊', '2021-12-24 21:08:01', '0000-00-00 00:00:00'),
(10, 1, 'admin', 'e10adc3949ba59abbe56e057f20f883e', '', '', 0x794f6ce451b3998be8b3c55b1988565c, 0, '2022-01-01', '', '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', '', 0, 1, '前台註冊', '2022-03-15 14:22:05', '0000-00-00 00:00:00'),
(11, 1, 'TEST_0316', 'e10adc3949ba59abbe56e057f20f883e', '', '', 0x7df2b3f9e8b7f8fe0ef69658a6a466beeceddbf9a4cb4517107fe2390c66d78a, 0, '2022-01-01', '', 0x6e3a06a14316c1162a1b552774da3902, 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x712e60d1cb3b68ed21a5d4955405aeae, 0x790564f334b075d9ce87ddf9f2fe357f, 0xc37143aa9c2fe0df802c4033978d6fb0, 0x18903b66ace2b98b7c9a230d0a2e2d39, '', 0, 1, 'admin', '2022-03-16 11:57:18', '2022-03-16 12:09:10'),
(12, 1, '', '', '', '8', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0x9145cedd7ed04d2f6a9bb50c159ff69c, '', 0x0cc9925850b562574fb5d078d12553fd3fdeac2780e0c46dfca9b2bc4c4827cc, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-06 15:10:06', '0000-00-00 00:00:00'),
(13, 1, '', '', '', '9', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0x0d9c2acf368b6c7659a31cab9ad99d0f, '', 0x7b2dd1b2d7549918001203322d9697f6138954d010bc92f902333eac88f7a5f8, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-15 07:13:45', '0000-00-00 00:00:00'),
(14, 1, '', '', '', '10', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0x06945331b8725bd7f557630882c9dd29, '', 0x5bdf6ed02801b44f8e00e7eabb0a083c502ce390403a76f352ef6d05d6a15ce4, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-15 23:56:05', '0000-00-00 00:00:00'),
(15, 1, '', '', '', '10', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0x5f19a024c0ae8f6796b0909df9ab9283, '', 0x9397013c9ad831efe4cf3d6d64f94621502ce390403a76f352ef6d05d6a15ce4, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-16 19:35:18', '0000-00-00 00:00:00'),
(16, 1, '', '', '', '10', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0xcc4f3bc98a8d60cf4dcec7688c83511e, '', 0x7f93f9633c1d869b7a95cd0654bdaa12138954d010bc92f902333eac88f7a5f8, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-18 05:56:57', '0000-00-00 00:00:00'),
(17, 1, '', '', '', '10', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0xb4740e847cec199c569ce787d80378da, '', 0x7d52ede27fb76473609569a438e841c3138954d010bc92f902333eac88f7a5f8, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-18 23:11:38', '0000-00-00 00:00:00'),
(18, 1, '', '', '', '10', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0xe445effd51d853d8219742793ecf1734, '', 0xc4f426fbc6bf65a4cee2480de03860d87b1eda1ef3e6f523af28b62d9e8b13c2, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-20 02:50:47', '0000-00-00 00:00:00'),
(19, 1, '', '', '', '10', 0x8304e17ce9722b5659bffca30682d2ce, 0, '0000-00-00', 0x2d96861dfc9c037ba178840903527472, 0x88b43dd0c93d947897d2945777097355, '', 0xfa1d5d6f8dbc8da76012cb89be1640e110c536872738e784c7fa68e6bf08487b, '', '', '', '', '', 0, 1, '前台註冊', '2022-04-20 18:33:06', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `member_recipient_address`
--

CREATE TABLE `member_recipient_address` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `name` varbinary(200) NOT NULL COMMENT '名稱',
  `mobile` varbinary(200) NOT NULL COMMENT '手機',
  `email` varbinary(200) NOT NULL COMMENT 'E-mail',
  `zip_code` varbinary(200) NOT NULL COMMENT '郵遞區號',
  `city_name` varbinary(200) NOT NULL COMMENT '城市名稱',
  `area_name` varbinary(200) NOT NULL COMMENT '區域名稱',
  `address` varbinary(200) NOT NULL COMMENT '地址',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='會員收件地址';

--
-- 傾印資料表的資料 `member_recipient_address`
--

INSERT INTO `member_recipient_address` (`id`, `member_id`, `name`, `mobile`, `email`, `zip_code`, `city_name`, `area_name`, `address`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x0353260f235a0d82e0eca105681d5bb4, 0xb150a3093db5f91b459144f3920fa7fc, 0x34141307abdab2583044a0cb62068adf, 0x6eb47a5ea60c0988f522c905eb6caa6e2af4ad1b758af9ac2ba3de50ea69ad15, 1, 1, 'mukicorn@gmail.com', '2020-02-04 14:26:03', '0000-00-00 00:00:00'),
(2, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 2, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:17', '0000-00-00 00:00:00'),
(3, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 3, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:19', '0000-00-00 00:00:00'),
(4, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 4, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:19', '0000-00-00 00:00:00'),
(5, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 5, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:19', '0000-00-00 00:00:00'),
(6, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 6, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:19', '0000-00-00 00:00:00'),
(7, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 7, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:19', '0000-00-00 00:00:00'),
(8, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 8, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:20', '0000-00-00 00:00:00'),
(9, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 9, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:20', '0000-00-00 00:00:00'),
(10, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 10, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:20', '0000-00-00 00:00:00'),
(11, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 11, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:21', '0000-00-00 00:00:00'),
(12, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 12, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:21', '0000-00-00 00:00:00'),
(13, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 13, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:21', '0000-00-00 00:00:00'),
(14, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 14, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:21', '0000-00-00 00:00:00'),
(15, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 15, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:21', '0000-00-00 00:00:00'),
(16, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 16, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:21', '0000-00-00 00:00:00'),
(17, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 17, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:22', '0000-00-00 00:00:00'),
(18, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 18, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:22', '0000-00-00 00:00:00'),
(19, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 19, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:22', '0000-00-00 00:00:00'),
(20, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 20, 1, 'mukicorn@gmail.com', '2020-02-04 14:29:22', '0000-00-00 00:00:00'),
(21, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 21, 1, 'mukicorn@gmail.com', '2020-02-04 14:30:00', '0000-00-00 00:00:00'),
(22, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 22, 1, 'mukicorn@gmail.com', '2020-02-04 14:30:00', '0000-00-00 00:00:00'),
(23, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 23, 1, 'mukicorn@gmail.com', '2020-02-04 14:30:00', '0000-00-00 00:00:00'),
(24, 2, 0xf31e9553b8c01ece596dfe4186f413d8, 0x94383df107a0a47e7937819bd7058b39, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x6d0ee25d2e487e11abcfc4e80324f613, 0xb150a3093db5f91b459144f3920fa7fc, 0xe23c610de4f29e51a81f434e34cbc1d1, 0x95cf0dbb416f0d5c90b2b421e81b8892, 24, 1, 'mukicorn@gmail.com', '2020-02-04 14:30:00', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL COMMENT '程式名稱',
  `topic` varchar(30) NOT NULL COMMENT '標題',
  `icon` varchar(30) NOT NULL COMMENT '主選單小圖式',
  `status` tinyint(1) NOT NULL COMMENT '狀態:0隱藏1:顯示',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='主選單資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `menu`
--

INSERT INTO `menu` (`id`, `name`, `topic`, `icon`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'cms_system', '系統管理', 'fa-cog', 1, 19, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:49:36'),
(8, 'cms_website', '網站管理', 'fa-gears', 1, 1, 'mukidev', '2016-02-15 16:05:04', '2021-10-04 15:42:00'),
(16, 'cms_index', '網站設定', ' fa-home', 1, 2, 'mukidev', '2017-11-06 18:05:00', '2021-10-04 15:42:16'),
(17, 'cms_member', '會員管理', 'fa-users', 1, 3, 'mukidev', '2018-09-04 15:16:59', '0000-00-00 00:00:00'),
(18, 'cms_product', '產品管理', 'fa-archive', 1, 8, 'mukidev', '2018-09-05 11:53:26', '0000-00-00 00:00:00'),
(20, 'cms_coupon', 'coupon管理', 'fa-ticket', 0, 5, 'mukidev', '2018-09-21 16:55:54', '2018-09-21 16:56:05'),
(21, 'cms_orders', '訂單管理', 'fa-file-text', 1, 9, 'mukidev', '2018-11-23 13:01:19', '0000-00-00 00:00:00'),
(23, 'cms_coin', '紅利管理', 'fa fa-product-hunt', 0, 6, 'mukidev', '2019-06-28 14:08:18', '2019-06-28 14:11:37'),
(25, 'cms_chat', '客服管理', ' fa-comments-o', 0, 4, 'mukidev', '2020-04-22 14:30:00', '0000-00-00 00:00:00'),
(26, 'cms_notice', '訊息管理', 'fa-bullhorn', 0, 10, 'mukidev', '2020-04-22 15:30:00', '0000-00-00 00:00:00'),
(27, 'cms_question', '問卷管理', 'fa-edit', 0, 12, 'mukidev', '2020-04-23 14:30:00', '0000-00-00 00:00:00'),
(28, 'cms_map', '地圖管理', 'fa-map-marker', 0, 11, 'mukidev', '2020-04-24 13:00:00', '0000-00-00 00:00:00'),
(29, 'cms_company', '公司介紹', 'fa-building-o', 1, 13, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:51:25'),
(30, 'cms_news', '最新消息', 'fa-bullhorn', 1, 14, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:51:09'),
(31, 'cms_connection', '聯絡管理', 'fa-phone', 1, 15, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:50:54'),
(32, 'cms_catalog', '型錄管理', 'fa-book', 1, 16, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:50:21'),
(33, 'cms_quality', '工業與品質管理', 'fa-flask', 1, 17, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:50:32'),
(34, 'cms_inquire', '洽詢管理', 'fa-edit', 1, 18, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:49:29'),
(36, 'cms_tech', '技術支援', 'fa-edit', 1, 18, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:49:29');

-- --------------------------------------------------------

--
-- 資料表結構 `menu_sub`
--

CREATE TABLE `menu_sub` (
  `id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL COMMENT '主選單ID',
  `name` varchar(100) NOT NULL COMMENT '名稱',
  `short_name` varchar(100) NOT NULL COMMENT '短名稱',
  `topic` varchar(30) NOT NULL COMMENT '標題',
  `short_topic` varchar(100) NOT NULL COMMENT '短標題',
  `url` varchar(255) NOT NULL COMMENT '網址',
  `is_company` tinyint(3) NOT NULL COMMENT '是否僅為公司帳號使用:0:否、1:是',
  `status` tinyint(1) NOT NULL COMMENT '狀態0:隱藏1:顯示',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='子選單資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `menu_sub`
--

INSERT INTO `menu_sub` (`id`, `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 'admin_list', 'admin', '管理員管理', '管理員', '/cms_system/admin_list', 0, 1, 1, 'admin', '2015-08-18 17:10:09', '2018-04-26 09:28:42'),
(2, 1, 'menu_list', 'menu', '選單列表', '選單', '/cms_system/menu_list', 1, 1, 2, 'mukidev', '2015-07-08 12:57:14', '2018-09-06 11:33:56'),
(3, 1, 'operation_logs', 'operation_logs', '系統操作紀錄', '系統操作紀錄', '/cms_system/operation_logs', 0, 1, 9, 'admin', '2015-07-08 13:01:37', '2018-04-26 09:29:10'),
(7, 8, 'logo_set', 'logo_set', '後台LOGO設定', '後台LOGO設定', '/cms_website/logo_set', 0, 1, 1, 'admin', '2016-02-15 16:05:48', '2018-04-26 09:27:05'),
(9, 8, 'seo_set', 'seo_set', 'SEO設定', 'SEO設定', '/cms_website/seo_set', 0, 1, 2, 'admin', '2016-02-15 16:07:15', '2018-04-26 10:17:37'),
(10, 8, 'seo_list', 'seo', 'SEO列表', 'SEO', '/cms_website/seo_list', 0, 1, 3, 'admin', '2016-02-15 17:33:03', '2018-04-26 09:26:48'),
(22, 16, 'index_block_list', 'index_block', '全站內容管理', '全站區塊內容', '/cms_index/index_block_list', 0, 1, 1, 'admin', '2017-11-06 18:05:22', '2018-04-26 09:25:14'),
(25, 17, 'member_list', 'member', '會員列表', '會員', '/cms_member/member_list', 0, 1, 2, 'mukidev', '2018-09-04 15:17:27', '0000-00-00 00:00:00'),
(26, 18, 'product_category', 'product_category', '產品分類', '產品分類', '/cms_product/product_category', 0, 1, 1, 'mukidev', '2018-09-05 11:55:06', '0000-00-00 00:00:00'),
(27, 18, 'product_list', 'product', '產品列表', '產品', '/cms_product/product_list', 0, 1, 2, 'mukidev', '2018-09-05 11:55:43', '0000-00-00 00:00:00'),
(28, 1, 'product_info', 'product_info', '產品資訊設定', '產品資訊設定', '/cms_system/product_info', 1, 1, 3, 'mukidev', '2018-09-06 11:39:30', '2018-09-06 11:56:16'),
(29, 1, 'product_step', 'product_step', '產品步驟設定', '產品步驟設定', '/cms_system/product_step', 1, 1, 4, 'mukidev', '2018-09-06 11:40:18', '2018-09-06 11:56:21'),
(35, 20, 'auto_coupon', 'auto_coupon', '自動coupon', '自動coupon', '/cms_coupon/auto_coupon', 0, 1, 1, 'mukidev', '2018-09-21 17:10:21', '0000-00-00 00:00:00'),
(36, 20, 'manual_coupon', 'manual_coupon', '手動coupon', '手動coupon', '/cms_coupon/manual_coupon', 0, 1, 2, 'mukidev', '2018-09-21 17:10:42', '0000-00-00 00:00:00'),
(37, 20, 'common_coupon', 'common_coupon', '通用coupon', '通用coupon', '/cms_coupon/common_coupon', 0, 1, 3, 'mukidev', '2018-09-21 17:11:13', '2018-09-27 11:19:35'),
(38, 21, 'orders_list', 'orders', '訂單列表', '訂單', '/cms_orders/orders_list', 0, 1, 1, 'mukidev', '2018-11-23 13:01:45', '0000-00-00 00:00:00'),
(41, 23, 'coin_info', 'coin_info', '紅利資訊', '紅利資訊', '/cms_coin/coin_info', 0, 1, 1, 'mukidev', '2019-06-28 14:09:03', '0000-00-00 00:00:00'),
(42, 23, 'coin_default_rules', 'coin_default_rules', '紅利預設規則', '紅利預設規則', '/cms_coin/coin_default_rules', 0, 1, 2, 'mukidev', '2019-06-28 14:09:26', '0000-00-00 00:00:00'),
(43, 23, 'coin_rules_list', 'coin_rules', '紅利自訂規則', '紅利自訂規則', '/cms_coin/coin_rules_list', 0, 1, 3, 'mukidev', '2019-06-28 14:09:46', '0000-00-00 00:00:00'),
(44, 23, 'manual_coin', 'manual_coin', '手動紅利', '手動紅利', '/cms_coin/manual_coin', 0, 1, 5, 'mukidev', '2019-06-28 14:10:07', '0000-00-00 00:00:00'),
(45, 17, 'member_category', 'member_category', '會員分類', '會員分類', '/cms_member/member_category', 0, 1, 1, 'mukidev', '2019-07-29 09:44:36', '0000-00-00 00:00:00'),
(48, 23, 'auto_coin', 'auto_coin', '自動紅利', '自動紅利', '/cms_coin/auto_coin', 0, 1, 4, 'mukidev', '2019-08-14 16:03:58', '0000-00-00 00:00:00'),
(49, 1, 'orders_info', 'orders_info', '訂單資訊設定', '訂單資訊設定', '/cms_system/orders_info', 1, 1, 5, 'mukidev', '2020-01-02 15:28:25', '2020-01-02 15:28:30'),
(50, 1, 'orders_various_price', 'orders_various_price', '訂單各項金額設定', '訂單各項金額設定', '/cms_system/orders_various_price', 1, 1, 6, 'mukidev', '2020-01-02 15:28:48', '0000-00-00 00:00:00'),
(51, 1, 'orders_freight_discount_priority', 'orders_freight_discount_priority', '訂單運費折扣優先', '訂單運費折扣優先', '/cms_system/orders_freight_discount_priority', 1, 1, 7, 'mukidev', '2020-01-02 15:29:03', '0000-00-00 00:00:00'),
(52, 1, 'sending_list', 'sending', '通知信列表', '通知信', '/cms_system/sending_list', 1, 1, 8, 'mukidev', '2020-01-02 15:29:24', '0000-00-00 00:00:00'),
(53, 25, 'chat_logs_list', 'chat_logs', '聊聊列表', '聊聊', '/cms_chat/chat_logs_list', 0, 1, 1, 'mukidev', '2020-04-22 15:00:00', '0000-00-00 00:00:00'),
(54, 25, 'contact_list', 'contact', '留言列表', '留言', '/cms_chat/contact_list', 0, 1, 2, 'mukidev', '2020-04-22 15:00:00', '0000-00-00 00:00:00'),
(55, 25, 'contact_category', 'contact', '問題分類', '問題', '/cms_chat/contact_category', 0, 1, 3, 'mukidev', '2020-04-22 15:00:00', '0000-00-00 00:00:00'),
(56, 26, 'notice_list', 'notice', '訊息列表', '訊息', '/cms_notice/notice_list', 0, 1, 1, 'mukidev', '2020-04-22 15:30:00', '0000-00-00 00:00:00'),
(57, 27, 'question_list', 'question', '問卷列表', '問卷', '/cms_question/question_list', 0, 1, 1, 'mukidev', '2020-04-23 14:30:00', '0000-00-00 00:00:00'),
(58, 28, 'coordinate_category', 'coordinate', '座標分類', '座標', '/cms_map/coordinate_category', 0, 1, 1, 'mukidev', '2020-04-24 14:30:00', '0000-00-00 00:00:00'),
(59, 16, 'banner_list', 'banner_list', '橫幅設定', '橫幅設定', '/cms_index/banner_list', 0, 1, 12, 'admin', '2017-11-06 18:05:22', '2018-04-26 09:25:14'),
(60, 8, 'freight_location_list', 'freight_location', '運費列表', '運費列表', '/cms_website/freight_location_list', 0, 1, 1, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00'),
(61, 29, 'company_list', 'company_list', '介紹列表', '介紹列表', '/cms_company/company_list', 0, 1, 1, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00'),
(62, 30, 'news_category', 'news_category', '消息分類', '消息分類', '/cms_news/news_category', 0, 1, 1, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00'),
(63, 30, 'news_single', 'news_single', '消息列表', '消息列表', '/cms_news/news_single', 0, 1, 2, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00'),
(64, 16, 'connection_info', 'connection_info', '聯絡資訊管理', '聯絡資訊管理', '/cms_index/connection_info', 0, 1, 3, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(65, 16, 'receiving_info', 'receiving_info', '收信管理', '收信管理', '/cms_index/receiving_info', 0, 1, 4, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(66, 31, 'connection_category', 'connection_category', '聯絡分類', '聯絡分類', '/cms_connection/connection_category', 0, 1, 2, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(67, 31, 'industry_category', 'industry_category', '行業分類', '行業分類', '/cms_connection/industry_category', 0, 1, 1, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(68, 31, 'connection_list', 'connection_list', '聯絡列表', '聯絡列表', '/cms_connection/connection_list', 0, 1, 3, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(69, 32, 'catalog_list', 'catalog_list', '型錄列表', '型錄列表', '/cms_catalog/catalog_list', 0, 1, 1, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(70, 33, 'quality_list', 'quality_list', '工業與品質列表', '工業與品質列表', '/cms_quality/quality_list', 0, 1, 1, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(71, 34, 'trade_category', 'trade_category', '行業分類', '行業分類', '/cms_inquire/trade_category', 0, 1, 1, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(72, 34, 'inquire_category', 'inquire_category', '洽詢分類', '洽詢分類', '/cms_inquire/inquire_category', 0, 1, 2, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(73, 34, 'inquire_list', 'inquire_list', '洽詢列表', '洽詢列表', '/cms_inquire/inquire_list', 0, 1, 3, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(74, 16, 'recommend_list', 'recommend_list', '首頁推薦管理', '首頁推薦管理', '/cms_index/recommend_list', 0, 1, 5, 'mukidev', '2018-08-22 10:12:05', '0000-00-00 00:00:00'),
(75, 8, 'keyword_list', 'keyword_list', '設定關鍵字', '設定關鍵字', '/cms_website/keyword_list', 0, 1, 7, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00'),
(76, 16, 'home_block_list', 'home_block', '首頁區塊管理', '區塊內容', '/cms_index/home_block_list', 0, 1, 1, 'admin', '2017-11-06 18:05:22', '2018-04-26 09:25:14'),
(77, 8, 'website_info', 'website_info', 'website_info', '網站資訊', '/cms_website/website_info', 0, 1, 2, 'admin', '2016-02-15 16:07:15', '2018-04-26 10:17:37'),
(80, 36, 'tech_list', 'tech_list', '技術支援列表', '技術支援', '/cms_tech/tech_list', 0, 1, 1, 'admin', '2016-02-15 16:07:15', '2018-04-26 10:17:37'),
(81, 16, 'inbanner_list', 'inbanner_list', '內頁橫幅設定', '內頁橫幅設定', '/cms_index/inbanner_list', 0, 1, 12, 'admin', '2017-11-06 18:05:22', '2018-04-26 09:25:14'),
(82, 36, 'tech_block', 'tech_block', '技術內容區塊', '內容區塊', '/cms_tech/tech_block', 0, 1, 2, 'admin', '2016-02-15 16:07:15', '2018-04-26 10:17:37');

-- --------------------------------------------------------

--
-- 資料表結構 `message`
--

CREATE TABLE `message` (
  `id` int(11) NOT NULL,
  `message_name` varchar(100) NOT NULL COMMENT '訊息名稱',
  `send_type` varchar(50) NOT NULL COMMENT '傳送類型:all_member:全站會員、custom_member:特定會員',
  `send_time` datetime NOT NULL COMMENT '傳送時間',
  `send_status` tinyint(3) NOT NULL COMMENT '發送狀態:0:未發送、1:發送中、2:已發送',
  `email_subject` varchar(100) NOT NULL COMMENT 'email主旨',
  `email_content` longtext NOT NULL COMMENT 'email內容',
  `sms_send_status` tinyint(3) NOT NULL COMMENT '是否傳送簡訊:0:否、1:是',
  `sms_content` longtext NOT NULL COMMENT '簡訊內容',
  `status` tinyint(3) NOT NULL COMMENT '狀態:-2:刪除、0:關閉、1:開啟',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訊息資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `message`
--

INSERT INTO `message` (`id`, `message_name`, `send_type`, `send_time`, `send_status`, `email_subject`, `email_content`, `sms_send_status`, `sms_content`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(10, '訊息 - 3', 'all_member', '2018-06-13 09:44:27', 2, '訊息 - 3', '<p>常用回覆 - email</p>\r\n\r\n<p>常用回覆 - email</p>\r\n\r\n<p>常用回覆 - email</p>\r\n\r\n<p>常用回覆 - email</p>\r\n', 0, '', 1, 'mukidiv', '2018-06-13 09:44:39', '2018-06-13 12:19:51'),
(11, '訊息4', 'all_member', '2019-07-17 11:10:50', 2, '訊息4', '<p>訊息4</p>\r\n\r\n<p>訊息4</p>\r\n\r\n<p>訊息4</p>\r\n\r\n<p>訊息4</p>\r\n', 0, '', 1, 'mukidev', '2019-07-17 11:10:56', '2019-07-17 11:12:38');

-- --------------------------------------------------------

--
-- 資料表結構 `message_common_reply`
--

CREATE TABLE `message_common_reply` (
  `id` int(11) NOT NULL,
  `topic` varchar(50) NOT NULL COMMENT '標題',
  `content` mediumtext NOT NULL COMMENT '內容',
  `type` tinyint(3) NOT NULL COMMENT '類型:1: email、2: sms',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0隱藏1:顯示',
  `modifier` varchar(30) NOT NULL COMMENT '最後修改人',
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訊息發送 - 常用回覆資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `message_common_reply`
--

INSERT INTO `message_common_reply` (`id`, `topic`, `content`, `type`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '常用回覆 - email', '<p>常用回覆 - email</p>\r\n\r\n<p>常用回覆 - email</p>\r\n\r\n<p>常用回覆 - email</p>\r\n\r\n<p>常用回覆 - email</p>\r\n', 1, 1, 'mukidiv', '2018-06-12 10:21:59', '2018-06-12 10:28:09'),
(2, '常用回覆 - sms', '常用回覆 - sms\r\n\r\n常用回覆 - sms\r\n\r\n常用回覆 - sms\r\n\r\n常用回覆 - sms', 2, 1, 'mukidiv', '2018-06-12 10:28:43', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `message_send_list`
--

CREATE TABLE `message_send_list` (
  `message_id` int(11) NOT NULL COMMENT '訊息ID',
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `send_method` tinyint(3) NOT NULL COMMENT '發送方式:1:僅email、2:僅簡訊、3:兩者皆有',
  `is_send` tinyint(3) NOT NULL COMMENT '是否傳送:0:否、1:是',
  `is_read` tinyint(3) NOT NULL COMMENT '是否已讀:0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:-2:刪除、0:關閉、1:開啟',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `send_time` datetime NOT NULL COMMENT '發送時間',
  `read_time` datetime NOT NULL COMMENT '讀取時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訊息傳送資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `message_send_list`
--

INSERT INTO `message_send_list` (`message_id`, `member_id`, `send_method`, `is_send`, `is_read`, `status`, `modifier`, `send_time`, `read_time`) VALUES
(10, 1, 3, 1, 0, 1, 'mukidiv', '2018-06-13 12:19:51', '0000-00-00 00:00:00'),
(11, 1, 3, 1, 0, 1, 'mukidev', '2019-07-17 11:12:38', '0000-00-00 00:00:00'),
(12, 1, 3, 0, 0, 1, 'mukidev', '2019-08-01 12:17:58', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `mobile_info`
--

CREATE TABLE `mobile_info` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `mobile_type` tinyint(1) NOT NULL COMMENT '裝置類型 1:Android 2:iOS 3:web',
  `mobile_code` text NOT NULL COMMENT '裝置代碼',
  `mobile_version` varchar(30) NOT NULL COMMENT '版本',
  `mobile_model` varchar(30) NOT NULL COMMENT '型號',
  `app_version` varchar(30) NOT NULL,
  `is_push` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否開啟推播',
  `badge` int(11) NOT NULL COMMENT '圖示通知數量',
  `create_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='裝置資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `pic` varchar(200) NOT NULL,
  `pic_title` varchar(200) NOT NULL,
  `title` varchar(100) NOT NULL,
  `brief_introduction` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `meta_title` varchar(100) NOT NULL,
  `meta_description` varchar(200) NOT NULL,
  `meta_keyword` varchar(100) NOT NULL,
  `head` text NOT NULL,
  `public_date` date NOT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `hot` tinyint(5) NOT NULL DEFAULT '0',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `news`
--

INSERT INTO `news` (`id`, `category_id`, `pic`, `pic_title`, `title`, `brief_introduction`, `content`, `meta_title`, `meta_description`, `meta_keyword`, `head`, `public_date`, `sort_id`, `status`, `hot`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 'news_20211224130644847030.png', '圖片title', '長行程型緩衝器    新發售通知', '簡述', '<h1> </h1>\r\n\r\n<h1><span xss=removed><span xss=removed><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><strong><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=removed>追加線性緩衝器  KSHJ系列高速・高負荷型追加多種仕樣吸收長行程,</span></span></span><span xss=\"removed\"><span xss=removed>也能夠耐衝擊</span></span></span><span xss=\"removed\"><span xss=removed>。</span></span></span></span></strong></span></span></span></span></span></span></span></span></span></span></span></span></h1>\r\n<br>\r\n<span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><span xss=\"removed\"><strong><a href=\"https://official.koganei.co.jp/product/KSHJ_ALL\">https://official.koganei.co.jp/product/KSHJ_ALL</a></strong></span></span></span></span></span></span><br>\r\n<br>\r\n<span xss=\"removed\"><strong> </strong></span><img alt=\"\" height=\"424\" src=\"/plugin/ce1/ckfinder/userfiles/images/20220113175622.jpg\" width=\"300\" xss=\"removed\">', '', '', '', '', '2021-11-12', 1, -2, 1, 'admin', '2021-11-12 18:22:30', '2022-01-25 17:34:30'),
(12, 1, '', '新產品上線', '新產品上線', '新產品上線', '3', '', '', '', '', '2021-12-24', 2, -2, 1, 'admin', '2021-12-24 13:07:41', '2022-01-11 18:00:52'),
(13, 13, '', '才鼐想下班', '才鼐想下班', '才鼐想下班', '1', '', '', '', '', '2022-01-11', 3, -2, 1, 'admin', '2022-01-11 18:03:05', '2022-01-17 13:49:18');

-- --------------------------------------------------------

--
-- 資料表結構 `news_category`
--

CREATE TABLE `news_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `news_category`
--

INSERT INTO `news_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '最新消息', 1, -2, 'admin', '2021-11-12 18:21:37', '2021-12-24 14:04:16'),
(2, 'ACTIVITY', 1, -2, 'mukidev', '2021-10-15 20:30:37', '0000-00-00 00:00:00'),
(3, 'NEWS', 1, -2, 'mukidev', '2021-10-15 20:30:43', '0000-00-00 00:00:00'),
(4, 'EVENT', 2, -2, 'mukidev', '2021-10-15 20:30:18', '0000-00-00 00:00:00'),
(12, 'News', 1, 1, 'mukidev', '2021-11-12 18:21:43', '2021-11-12 18:21:54'),
(13, '產品發表', 3, -2, 'admin', '2022-01-17 13:49:01', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `notice`
--

CREATE TABLE `notice` (
  `id` int(11) NOT NULL,
  `source_type` tinyint(3) NOT NULL DEFAULT '1' COMMENT '活動訊息是 2、 朋友訊息是 3、官方訊息是 1',
  `source_id` int(11) NOT NULL DEFAULT '0',
  `topic` varchar(50) NOT NULL COMMENT '標題-後台瀏覽用',
  `send_type` varchar(20) NOT NULL,
  `notice_type_json` varchar(50) NOT NULL,
  `website_topic` varchar(50) NOT NULL,
  `website_content` text NOT NULL,
  `website_public_time` datetime NOT NULL,
  `fcm_topic` varchar(50) NOT NULL,
  `fcm_content` text NOT NULL,
  `fcm_public_time` datetime NOT NULL,
  `sms_topic` varchar(50) NOT NULL,
  `sms_content` text NOT NULL,
  `sms_public_time` datetime NOT NULL,
  `status` tinyint(3) NOT NULL,
  `modifier` varchar(30) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=DYNAMIC;

--
-- 傾印資料表的資料 `notice`
--

INSERT INTO `notice` (`id`, `source_type`, `source_id`, `topic`, `send_type`, `notice_type_json`, `website_topic`, `website_content`, `website_public_time`, `fcm_topic`, `fcm_content`, `fcm_public_time`, `sms_topic`, `sms_content`, `sms_public_time`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 0, '123', 'all_member', '{\"website\":\"website\",\"fcm\":\"fcm\"}', '123', '123[name]', '2020-10-22 09:57:27', '23', '123[name]', '2020-10-22 09:57:27', '', '', '2020-10-22 09:57:27', 1, 'mukidev', '2020-10-22 09:57:55', '0000-00-00 00:00:00'),
(2, 1, 0, 'SDF', 'custom_member', '{\"website\":\"website\",\"fcm\":\"fcm\"}', 'ADF', 'ADSF', '2020-10-22 09:58:37', 'ADF', 'ADF', '2020-10-22 09:58:37', '', '', '2020-10-22 09:58:37', 1, 'mukidev', '2020-10-22 09:58:57', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `notice_fcm`
--

CREATE TABLE `notice_fcm` (
  `notice_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `topic` varchar(50) NOT NULL,
  `content` text NOT NULL,
  `public_time` datetime NOT NULL COMMENT '開啟時間',
  `is_send` tinyint(3) NOT NULL DEFAULT '0' COMMENT '0未發送1已發送',
  `send_time` datetime DEFAULT NULL,
  `status` tinyint(3) NOT NULL,
  `modifier` varchar(30) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=DYNAMIC;

--
-- 傾印資料表的資料 `notice_fcm`
--

INSERT INTO `notice_fcm` (`notice_id`, `member_id`, `topic`, `content`, `public_time`, `is_send`, `send_time`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(2, 1, 'ADF', 'ADF', '2020-10-22 09:58:37', 1, '2021-07-01 17:59:51', 1, '', '2020-10-22 09:58:57', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `notice_member`
--

CREATE TABLE `notice_member` (
  `notice_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `member_name` varchar(50) NOT NULL,
  `status` tinyint(3) NOT NULL,
  `modifier` varchar(30) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=DYNAMIC;

--
-- 傾印資料表的資料 `notice_member`
--

INSERT INTO `notice_member` (`notice_id`, `member_id`, `member_name`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(2, 1, '測試會員', 1, '', '2020-10-22 09:58:57', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `notice_website`
--

CREATE TABLE `notice_website` (
  `notice_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `source_type` tinyint(11) NOT NULL DEFAULT '1' COMMENT '活動訊息是 2、 朋友訊息是 3、官方訊息是 1',
  `source_id` int(11) NOT NULL DEFAULT '0',
  `topic` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `public_time` datetime NOT NULL COMMENT '開啟時間',
  `is_read` tinyint(3) NOT NULL DEFAULT '0' COMMENT '0未讀取1已讀取',
  `read_time` datetime DEFAULT NULL COMMENT '已讀時間',
  `status` tinyint(3) NOT NULL,
  `modifier` varchar(30) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=DYNAMIC;

--
-- 傾印資料表的資料 `notice_website`
--

INSERT INTO `notice_website` (`notice_id`, `member_id`, `source_type`, `source_id`, `topic`, `content`, `public_time`, `is_read`, `read_time`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(2, 1, 1, 0, 'ADF', 'ADSF', '2020-10-22 09:58:37', 0, NULL, 1, '', '2020-10-22 09:58:57', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `transaction_id` varchar(50) NOT NULL COMMENT 'LINEPay transactionId',
  `orders_number` varchar(30) NOT NULL COMMENT '訂單編號',
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `member_account` varchar(100) NOT NULL COMMENT '會員帳號',
  `coupon_id` int(11) NOT NULL COMMENT 'coupon id',
  `coupon_code` varchar(100) NOT NULL COMMENT 'coupon編號',
  `ori_total` decimal(19,4) NOT NULL COMMENT '原始總價',
  `discount_coupon` decimal(19,4) NOT NULL COMMENT '折扣coupon價錢',
  `discount_coin` decimal(19,4) NOT NULL COMMENT '折扣紅利價錢',
  `normal_temperature_freight` decimal(19,4) NOT NULL COMMENT '常溫運費',
  `refrigerated_freight` decimal(19,4) NOT NULL COMMENT '冷藏運費',
  `frozen_freight` decimal(19,4) NOT NULL COMMENT '冷凍運費',
  `freight_total` decimal(19,4) NOT NULL COMMENT '運費總計',
  `orders_total` decimal(19,4) NOT NULL COMMENT '最終總價',
  `customer_memo` text NOT NULL COMMENT '後台備註',
  `orders_memo` text NOT NULL COMMENT '客戶備註',
  `orders_date` date NOT NULL COMMENT '訂單日期',
  `orders_time` datetime NOT NULL COMMENT '訂單時間',
  `delivery_method` varchar(50) NOT NULL COMMENT '交貨方式: pickup: 自取、home_delivery: 宅配',
  `payment_method` varchar(50) NOT NULL COMMENT '付款方式:credit: 信用卡、atm: ATM、cash: 貨到付款',
  `invoice_type` tinyint(3) NOT NULL DEFAULT '1' COMMENT '發票類型: 1: 二聯式發票、2: 三聯式發票、3: 捐贈發票',
  `invoice_title` varchar(100) NOT NULL COMMENT '發票抬頭',
  `invoice_number` varchar(100) NOT NULL COMMENT '公司統編',
  `payment_status` tinyint(3) NOT NULL COMMENT '付款狀態: 0:未付款、1:已付款、9:退款',
  `payment_time` datetime NOT NULL COMMENT '付款時間',
  `orders_status` tinyint(3) NOT NULL COMMENT '訂單狀態:0:未處理、1:處理中、2:可出貨、3:已出貨、4:拒收貨、5:退貨、9:取消訂單',
  `virtual_acc` varchar(30) NOT NULL COMMENT '匯款帳號',
  `credit_code` varchar(20) NOT NULL COMMENT '金流編號',
  `cash_result` text NOT NULL COMMENT '金流結果',
  `payment_result` text NOT NULL COMMENT '交易資訊',
  `refund_result` text NOT NULL COMMENT '退款資訊',
  `refund_time` datetime NOT NULL COMMENT '退款時間',
  `ip_address` varchar(15) NOT NULL COMMENT 'ip位址',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訂單資料表';

--
-- 傾印資料表的資料 `orders`
--

INSERT INTO `orders` (`id`, `transaction_id`, `orders_number`, `member_id`, `member_account`, `coupon_id`, `coupon_code`, `ori_total`, `discount_coupon`, `discount_coin`, `normal_temperature_freight`, `refrigerated_freight`, `frozen_freight`, `freight_total`, `orders_total`, `customer_memo`, `orders_memo`, `orders_date`, `orders_time`, `delivery_method`, `payment_method`, `invoice_type`, `invoice_title`, `invoice_number`, `payment_status`, `payment_time`, `orders_status`, `virtual_acc`, `credit_code`, `cash_result`, `payment_result`, `refund_result`, `refund_time`, `ip_address`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '0', 'O2018112300001', 1, 'mukitest', 0, '', '1250.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '1250.0000', '', '測試訂單', '2018-11-23', '2018-11-23 14:48:26', 'home_delivery', 'cash', 1, '', '', 1, '2018-11-28 11:30:00', 2, '', '', '', '', '', '0000-00-00 00:00:00', '192.168.1.3', 'mukidev', '2018-11-23 14:48:26', '2019-07-31 15:51:49'),
(16, '0', 'O2019072600001', 1, 'mukitest', 0, '', '10050.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '10050.0000', '', '', '2019-07-26', '2019-07-26 15:14:25', 'home_delivery', 'cash', 1, '', '', 0, '0000-00-00 00:00:00', 9, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'mukidev', '2019-07-26 15:14:25', '2019-07-31 15:51:09'),
(17, '0', 'O2020011300001', 1, 'mukitest', 0, '', '50.0000', '0.0000', '0.0000', '500.0000', '0.0000', '0.0000', '500.0000', '550.0000', '', '', '2020-01-13', '2020-01-13 12:40:19', 'home_delivery', 'credit', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '60.249.22.124', 'mukitest', '2020-01-13 12:40:19', '0000-00-00 00:00:00'),
(18, '0', 'O2020020400001', 2, 'mukicorn@gmail.com', 0, '', '50.0000', '0.0000', '0.0000', '500.0000', '0.0000', '0.0000', '500.0000', '550.0000', '', 'test3', '2020-02-04', '2020-02-04 14:32:23', 'home_delivery', 'credit', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '60.249.22.124', 'mukicorn@gmail.com', '2020-02-04 14:32:23', '0000-00-00 00:00:00'),
(19, '0', 'O2020102000001', 1, 'mukitest', 0, '', '2050.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '2050.0000', '', '', '2020-10-20', '2020-10-20 12:55:32', 'home_delivery', 'credit', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '60.249.22.124', 'mukitest', '2020-10-20 12:55:32', '0000-00-00 00:00:00'),
(20, '0', 'O2020102000002', 1, 'mukitest', 0, '', '100.0000', '0.0000', '0.0000', '500.0000', '0.0000', '0.0000', '500.0000', '600.0000', '', '', '2020-10-20', '2020-10-20 14:15:43', 'home_delivery', 'credit', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '60.249.22.124', 'mukitest', '2020-10-20 14:15:43', '0000-00-00 00:00:00'),
(25, '', 'O2022031500001', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 21:55:39', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 21:55:39', '0000-00-00 00:00:00'),
(26, '', 'O2022031500002', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 21:56:43', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 21:56:43', '0000-00-00 00:00:00'),
(27, '', 'O2022031500003', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:01:38', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:01:38', '0000-00-00 00:00:00'),
(28, '', 'O2022031500004', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:21:24', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:21:24', '0000-00-00 00:00:00'),
(29, '', 'O2022031500005', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:23:07', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:23:07', '0000-00-00 00:00:00'),
(30, '', 'O2022031500006', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:25:06', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:25:06', '0000-00-00 00:00:00'),
(31, '', 'O2022031500007', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:25:39', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:25:39', '0000-00-00 00:00:00'),
(32, '', 'O2022031500008', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:31:31', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:31:31', '0000-00-00 00:00:00'),
(33, '', 'O2022031500009', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:31:57', 'home_delivery', 'atm', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:31:57', '0000-00-00 00:00:00'),
(36, '', 'O2022031500010', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 22:45:13', 'home_delivery', 'credit', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 22:45:13', '0000-00-00 00:00:00'),
(37, '', 'O2022031500011', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 23:06:32', 'home_delivery', 'linepay', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', '', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 23:06:32', '0000-00-00 00:00:00'),
(38, '2022031600707707810', 'O2022031500012', 10, 'admin', 0, '', '550.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '0.0000', '550.0000', '', '', '2022-03-15', '2022-03-15 23:48:57', 'home_delivery', 'linepay', 1, '', '', 0, '0000-00-00 00:00:00', 0, '', 'O2022031500012', '', '', '', '0000-00-00 00:00:00', '127.0.0.1', 'admin', '2022-03-15 23:48:57', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `orders_detail`
--

CREATE TABLE `orders_detail` (
  `id` int(11) NOT NULL,
  `orders_id` int(11) NOT NULL COMMENT '訂單ID',
  `product_category_id` int(11) NOT NULL COMMENT '產品分類ID',
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `product_spec_id` int(11) NOT NULL COMMENT '產品規格ID',
  `product_name` varchar(100) NOT NULL COMMENT '產品名稱',
  `temperature_level` tinyint(3) NOT NULL DEFAULT '1' COMMENT '溫層: 1:常溫、2:冷藏、3:冷凍',
  `product_spec_main_name_1` varchar(100) NOT NULL COMMENT '產品規格主名稱，一層名稱',
  `product_spec_main_name_2` varchar(100) NOT NULL COMMENT '產品規格主名稱，二層名稱',
  `product_spec_detail_name_1` varchar(100) NOT NULL COMMENT '產品明細名稱，一層名稱',
  `product_spec_detail_name_2` varchar(100) NOT NULL COMMENT '產品明細名稱，二層名稱',
  `ori_price` decimal(19,4) NOT NULL COMMENT '原價',
  `sales_price` decimal(19,4) NOT NULL COMMENT '銷售價',
  `real_price` decimal(19,4) NOT NULL COMMENT '確定價錢',
  `amount` mediumint(9) NOT NULL COMMENT '數量',
  `total_price` decimal(19,4) NOT NULL COMMENT '總價錢',
  `product_type` tinyint(3) NOT NULL COMMENT '產品類型: 1: 一般產品、2:加購產品、3:贈品',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訂單明細資料表';

--
-- 傾印資料表的資料 `orders_detail`
--

INSERT INTO `orders_detail` (`id`, `orders_id`, `product_category_id`, `product_id`, `product_spec_id`, `product_name`, `temperature_level`, `product_spec_main_name_1`, `product_spec_main_name_2`, `product_spec_detail_name_1`, `product_spec_detail_name_2`, `ori_price`, `sales_price`, `real_price`, `amount`, `total_price`, `product_type`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 1, 1, 1, '測試商品', 1, '主規格', '明細規格', '測試規格1', '測試規格1-1', '100.0000', '100.0000', '100.0000', 10, '1000.0000', 1, 1, 'mukitest', '2018-11-23 14:49:40', '0000-00-00 00:00:00'),
(2, 1, 1, 2, 2, '測試加購商品', 1, '主規格', '明細規格', '測試規格1', '測試規格1-2', '50.0000', '50.0000', '50.0000', 5, '250.0000', 2, 1, 'mukitest', '2018-11-23 14:49:40', '0000-00-00 00:00:00'),
(3, 1, 1, 3, 3, '測試贈品', 1, '主規格', '明細規格', '測試規格1', '測試規格1-3', '0.0000', '0.0000', '0.0000', 1, '0.0000', 3, 1, 'mukitest', '2018-11-23 14:49:40', '0000-00-00 00:00:00'),
(32, 16, 20, 17, 145, '測試產品123', 1, '尺寸', '顏色', 'S', '黑色', '100.0000', '50.0000', '50.0000', 1, '50.0000', 1, 1, 'mukitest', '2019-07-26 15:14:25', '0000-00-00 00:00:00'),
(33, 16, 17, 22, 456, '不鏽鋼鍋組', 1, '', '', '', '', '5688.0000', '5000.0000', '5000.0000', 2, '10000.0000', 1, 1, 'mukitest', '2019-07-26 15:14:25', '0000-00-00 00:00:00'),
(34, 17, 6, 17, 145, '測試產品123', 1, '尺寸', '顏色', 'S', '黑色', '100.0000', '50.0000', '50.0000', 1, '50.0000', 1, 1, 'mukitest', '2020-01-13 12:40:19', '0000-00-00 00:00:00'),
(35, 18, 20, 17, 145, '測試產品123', 1, '尺寸', '顏色', 'S', '黑色', '100.0000', '50.0000', '50.0000', 1, '50.0000', 1, 1, 'mukicorn@gmail.com', '2020-02-04 14:32:23', '0000-00-00 00:00:00'),
(36, 19, 20, 17, 145, '測試產品123', 1, '尺寸', '顏色', 'S', '黑色', '100.0000', '50.0000', '50.0000', 1, '50.0000', 1, 1, 'mukitest', '2020-10-20 12:55:32', '0000-00-00 00:00:00'),
(37, 19, 28, 21, 455, '木製玩具積木', 1, '', '', '', '', '2250.0000', '2000.0000', '2000.0000', 1, '2000.0000', 1, 1, 'mukitest', '2020-10-20 12:55:32', '0000-00-00 00:00:00'),
(38, 20, 20, 17, 145, '測試產品123', 1, '尺寸', '顏色', 'S', '黑色', '100.0000', '50.0000', '50.0000', 2, '100.0000', 1, 1, 'mukitest', '2020-10-20 14:15:43', '0000-00-00 00:00:00'),
(39, 25, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 21:55:39', '0000-00-00 00:00:00'),
(40, 26, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 21:56:43', '0000-00-00 00:00:00'),
(41, 27, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:01:38', '0000-00-00 00:00:00'),
(42, 28, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:21:24', '0000-00-00 00:00:00'),
(43, 29, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:23:07', '0000-00-00 00:00:00'),
(44, 30, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:25:06', '0000-00-00 00:00:00'),
(45, 31, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:25:39', '0000-00-00 00:00:00'),
(46, 32, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:31:31', '0000-00-00 00:00:00'),
(47, 33, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:31:57', '0000-00-00 00:00:00'),
(48, 36, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 22:45:13', '0000-00-00 00:00:00'),
(49, 37, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 23:06:32', '0000-00-00 00:00:00'),
(50, 38, 8, 47, 478, 'iB-Dent', 1, '', '', '', '', '550.0000', '550.0000', '550.0000', 1, '550.0000', 1, 1, 'admin', '2022-03-15 23:48:57', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `orders_freight_discount_priority`
--

CREATE TABLE `orders_freight_discount_priority` (
  `id` int(11) NOT NULL,
  `temperature_level` tinyint(3) NOT NULL COMMENT '溫層: 1:常溫、2:冷藏、3:冷凍',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態 0:關閉 1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訂單運費折扣優先資料表';

--
-- 傾印資料表的資料 `orders_freight_discount_priority`
--

INSERT INTO `orders_freight_discount_priority` (`id`, `temperature_level`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 1, 1, 'mukidev', '2019-08-30 10:27:34', '0000-00-00 00:00:00'),
(2, 2, 2, 1, 'mukidev', '2019-08-30 10:27:43', '0000-00-00 00:00:00'),
(3, 3, 3, 1, 'mukidev', '2019-08-30 10:27:43', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `orders_logs`
--

CREATE TABLE `orders_logs` (
  `id` int(11) NOT NULL,
  `orders_id` int(11) NOT NULL COMMENT '訂單ID',
  `update_data` text NOT NULL COMMENT '更新資料(json)	',
  `different_data` text NOT NULL COMMENT '比對後不同的資料(json)',
  `ip_address` varchar(15) NOT NULL COMMENT 'IP地址',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訂單紀錄資料表';

--
-- 傾印資料表的資料 `orders_logs`
--

INSERT INTO `orders_logs` (`id`, `orders_id`, `update_data`, `different_data`, `ip_address`, `modifier`, `create_time`) VALUES
(6, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"1\",\"payment_status\":\"1\",\"payment_time\":\"2018\\/11\\/28 09:30:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2018-11-28 12:54:52\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"product_pic\":\"\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"product_pic\":\"\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"product_pic\":\"\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2018-11-28 12:54:52\"}}', '{\"orders_data\":{\"payment_time\":\"2018\\/11\\/28 09:30:00\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2018-11-28 12:54:52'),
(7, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"1\",\"payment_status\":\"1\",\"payment_time\":\"2018\\/11\\/28 09:30:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2018-11-28 12:56:15\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"product_pic\":\"\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"product_pic\":\"\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"product_pic\":\"\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2018-11-28 12:56:15\"}}', '{\"orders_data\":{\"payment_time\":\"2018\\/11\\/28 09:30:00\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2018-11-28 12:56:15'),
(8, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"1\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 10:30:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2018-11-28 14:09:20\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"product_pic\":\"\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"product_pic\":\"\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"product_pic\":\"\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2018-11-28 14:09:20\"}}', '{\"orders_data\":{\"payment_time\":\"2018-11-28 10:30:00\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2018-11-28 14:09:20'),
(9, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"1\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 10:31:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2018-11-28 14:13:02\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"product_pic\":\"\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"product_pic\":\"\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"product_pic\":\"\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2018-11-28 14:13:02\"}}', '{\"orders_data\":{\"payment_time\":\"2018-11-28 10:31:00\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2018-11-28 14:13:02'),
(10, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"test\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"1\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 11:30:00\",\"orders_status\":\"3\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2018-11-28 15:46:23\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"product_pic\":\"\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"product_pic\":\"\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"product_pic\":\"\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e11\",\"recipient_mobile\":\"09111234561\",\"recipient_email\":\"mukiluo@gmail.com1\",\"recipient_zip_code\":\"823\",\"recipient_city_name\":\"\\u9ad8\\u96c4\\u5e02\",\"recipient_area_name\":\"\\u7530\\u5bee\\u5340\",\"recipient_address\":\"120\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2018-11-28 15:46:23\"}}', '{\"orders_data\":{\"customer_memo\":\"test\",\"payment_time\":\"2018-11-28 11:30:00\",\"orders_status\":\"3\"},\"orders_detail_data\":[],\"orders_member_info\":{\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e11\",\"recipient_mobile\":\"09111234561\",\"recipient_email\":\"mukiluo@gmail.com1\",\"recipient_zip_code\":\"823\",\"recipient_city_name\":\"\\u9ad8\\u96c4\\u5e02\",\"recipient_area_name\":\"\\u7530\\u5bee\\u5340\",\"recipient_address\":\"120\\u865f\"}}', '127.0.0.1', 'mukidev', '2018-11-28 15:46:23'),
(11, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"1\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 11:30:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2018-11-28 15:52:47\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"product_pic\":\"\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"product_pic\":\"\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"product_pic\":\"\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2018-11-28 15:52:47\"}}', '{\"orders_data\":{\"customer_memo\":\"\",\"orders_status\":\"0\"},\"orders_detail_data\":[],\"orders_member_info\":{\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\"}}', '127.0.0.1', 'mukidev', '2018-11-28 15:52:47'),
(21, 16, '{\"orders_data\":{\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":0,\"coupon_code\":\"\",\"ori_total\":10050,\"discount_coupon\":0,\"discount_coin\":0,\"freight\":0,\"orders_total\":10050,\"orders_memo\":\"\",\"orders_date\":\"2019-07-26\",\"orders_time\":\"2019-07-26 15:14:25\",\"payment_method\":\"on\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"orders_number\":\"O2019072600001\"},\"orders_detail_data\":[{\"orders_id\":16,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\"},{\"orders_id\":16,\"product_category_id\":\"17\",\"product_id\":\"22\",\"product_spec_id\":\"456\",\"product_name\":\"\\u4e0d\\u93fd\\u92fc\\u934b\\u7d44\",\"product_spec_main_name_1\":null,\"product_spec_main_name_2\":null,\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":5688,\"sales_price\":5000,\"real_price\":5000,\"amount\":\"2\",\"total_price\":10000,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\"}],\"orders_member_info\":{\"orders_id\":16,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\"}}', '{\"orders_data\":{\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":0,\"coupon_code\":\"\",\"ori_total\":10050,\"discount_coupon\":0,\"discount_coin\":0,\"freight\":0,\"orders_total\":10050,\"orders_memo\":\"\",\"orders_date\":\"2019-07-26\",\"orders_time\":\"2019-07-26 15:14:25\",\"payment_method\":\"on\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"orders_number\":\"O2019072600001\"},\"orders_detail_data\":[{\"orders_id\":16,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\"},{\"orders_id\":16,\"product_category_id\":\"17\",\"product_id\":\"22\",\"product_spec_id\":\"456\",\"product_name\":\"\\u4e0d\\u93fd\\u92fc\\u934b\\u7d44\",\"product_spec_main_name_1\":null,\"product_spec_main_name_2\":null,\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":5688,\"sales_price\":5000,\"real_price\":5000,\"amount\":\"2\",\"total_price\":10000,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\"}],\"orders_member_info\":{\"orders_id\":16,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\"}}', '127.0.0.1', '前台訂購', '2019-07-26 15:14:26'),
(22, 16, '{\"orders_data\":{\"id\":\"16\",\"orders_number\":\"O2019072600001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"10050.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"10050.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2019-07-26\",\"orders_time\":\"2019-07-26 15:14:25\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"mukidev\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"2019-07-26 17:29:06\"},\"orders_detail_data\":[{\"id\":\"32\",\"orders_id\":\"16\",\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":\"100.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"1\",\"total_price\":\"50.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"33\",\"orders_id\":\"16\",\"product_category_id\":\"17\",\"product_id\":\"22\",\"product_spec_id\":\"456\",\"product_name\":\"\\u4e0d\\u93fd\\u92fc\\u934b\\u7d44\",\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"5688.0000\",\"sales_price\":\"5000.0000\",\"real_price\":\"5000.0000\",\"amount\":\"2\",\"total_price\":\"10000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-26 17:29:06\"}}', '{\"orders_data\":{\"payment_time\":\"\",\"modifier\":\"mukidev\"},\"orders_detail_data\":[],\"orders_member_info\":{\"modifier\":\"mukidev\"}}', '127.0.0.1', 'mukidev', '2019-07-26 17:29:06'),
(23, 16, '{\"orders_data\":{\"id\":\"16\",\"orders_number\":\"O2019072600001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"10050.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"10050.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2019-07-26\",\"orders_time\":\"2019-07-26 15:14:25\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"\",\"orders_status\":\"9\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"mukidev\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"2019-07-26 17:32:21\"},\"orders_detail_data\":[{\"id\":\"32\",\"orders_id\":\"16\",\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":\"100.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"1\",\"total_price\":\"50.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"33\",\"orders_id\":\"16\",\"product_category_id\":\"17\",\"product_id\":\"22\",\"product_spec_id\":\"456\",\"product_name\":\"\\u4e0d\\u93fd\\u92fc\\u934b\\u7d44\",\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"5688.0000\",\"sales_price\":\"5000.0000\",\"real_price\":\"5000.0000\",\"amount\":\"2\",\"total_price\":\"10000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-26 17:32:21\"}}', '{\"orders_data\":{\"payment_time\":\"\",\"orders_status\":\"9\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2019-07-26 17:32:21'),
(24, 16, '{\"orders_data\":{\"id\":\"16\",\"orders_number\":\"O2019072600001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"10050.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"10050.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2019-07-26\",\"orders_time\":\"2019-07-26 15:14:25\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"\",\"orders_status\":\"9\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"mukidev\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"2019-07-26 17:33:37\"},\"orders_detail_data\":[{\"id\":\"32\",\"orders_id\":\"16\",\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":\"100.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"1\",\"total_price\":\"50.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"33\",\"orders_id\":\"16\",\"product_category_id\":\"17\",\"product_id\":\"22\",\"product_spec_id\":\"456\",\"product_name\":\"\\u4e0d\\u93fd\\u92fc\\u934b\\u7d44\",\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"5688.0000\",\"sales_price\":\"5000.0000\",\"real_price\":\"5000.0000\",\"amount\":\"2\",\"total_price\":\"10000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-26 17:33:37\"}}', '{\"orders_data\":{\"payment_time\":\"\",\"orders_status\":\"9\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2019-07-26 17:33:37'),
(25, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 11:30:00\",\"orders_status\":\"2\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2019-07-31 15:10:37\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-31 15:10:37\"}}', '{\"orders_data\":{\"orders_status\":\"2\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2019-07-31 15:10:37'),
(26, 16, '{\"orders_data\":{\"id\":\"16\",\"orders_number\":\"O2019072600001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"10050.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"10050.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2019-07-26\",\"orders_time\":\"2019-07-26 15:14:25\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"\",\"orders_status\":\"9\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"mukidev\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"2019-07-31 15:51:09\"},\"orders_detail_data\":[{\"id\":\"32\",\"orders_id\":\"16\",\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":\"100.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"1\",\"total_price\":\"50.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"33\",\"orders_id\":\"16\",\"product_category_id\":\"17\",\"product_id\":\"22\",\"product_spec_id\":\"456\",\"product_name\":\"\\u4e0d\\u93fd\\u92fc\\u934b\\u7d44\",\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"5688.0000\",\"sales_price\":\"5000.0000\",\"real_price\":\"5000.0000\",\"amount\":\"2\",\"total_price\":\"10000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2019-07-26 15:14:25\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-31 15:51:09\"}}', '{\"orders_data\":{\"payment_time\":\"\"},\"orders_detail_data\":[],\"orders_member_info\":[]}', '127.0.0.1', 'mukidev', '2019-07-31 15:51:09'),
(27, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 11:30:00\",\"orders_status\":\"2\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2019-07-31 15:51:23\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"1001\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-31 15:51:23\"}}', '{\"orders_data\":[],\"orders_detail_data\":[],\"orders_member_info\":{\"recipient_address\":\"1001\\u865f\"}}', '127.0.0.1', 'mukidev', '2019-07-31 15:51:23'),
(28, 1, '{\"orders_data\":{\"id\":\"1\",\"orders_number\":\"O2018112300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"1250.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"freight\":\"0.0000\",\"orders_total\":\"1250.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\\u6e2c\\u8a66\\u8a02\\u55ae\",\"orders_date\":\"2018-11-23\",\"orders_time\":\"2018-11-23 14:48:26\",\"payment_method\":\"cash\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"1\",\"payment_time\":\"2018-11-28 11:30:00\",\"orders_status\":\"2\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"192.168.1.3\",\"modifier\":\"mukidev\",\"create_time\":\"2018-11-23 14:48:26\",\"modify_time\":\"2019-07-31 15:51:49\"},\"orders_detail_data\":[{\"id\":\"1\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"1\",\"product_spec_id\":\"1\",\"product_name\":\"\\u6e2c\\u8a66\\u5546\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-1\",\"ori_price\":\"100.0000\",\"sales_price\":\"100.0000\",\"real_price\":\"100.0000\",\"amount\":\"10\",\"total_price\":\"1000.0000\",\"product_type\":\"1\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"2\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"2\",\"product_spec_id\":\"2\",\"product_name\":\"\\u6e2c\\u8a66\\u52a0\\u8cfc\\u5546\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-2\",\"ori_price\":\"50.0000\",\"sales_price\":\"50.0000\",\"real_price\":\"50.0000\",\"amount\":\"5\",\"total_price\":\"250.0000\",\"product_type\":\"2\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"},{\"id\":\"3\",\"orders_id\":\"1\",\"product_category_id\":\"1\",\"product_id\":\"3\",\"product_spec_id\":\"3\",\"product_name\":\"\\u6e2c\\u8a66\\u8d08\\u54c1\",\"product_spec_main_name_1\":\"\\u4e3b\\u898f\\u683c\",\"product_spec_main_name_2\":\"\\u660e\\u7d30\\u898f\\u683c\",\"product_spec_detail_name_1\":\"\\u6e2c\\u8a66\\u898f\\u683c1\",\"product_spec_detail_name_2\":\"\\u6e2c\\u8a66\\u898f\\u683c1-3\",\"ori_price\":\"0.0000\",\"sales_price\":\"0.0000\",\"real_price\":\"0.0000\",\"amount\":\"1\",\"total_price\":\"0.0000\",\"product_type\":\"3\",\"status\":\"1\",\"modifier\":\"mukitest\",\"create_time\":\"2018-11-23 14:49:40\",\"modify_time\":\"0000-00-00 00:00:00\"}],\"orders_member_info\":{\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukidev\",\"modify_time\":\"2019-07-31 15:51:49\"}}', '{\"orders_data\":[],\"orders_detail_data\":[],\"orders_member_info\":{\"recipient_address\":\"100\\u865f\"}}', '127.0.0.1', 'mukidev', '2019-07-31 15:51:49');
INSERT INTO `orders_logs` (`id`, `orders_id`, `update_data`, `different_data`, `ip_address`, `modifier`, `create_time`) VALUES
(29, 17, '{\"orders_data\":{\"id\":\"17\",\"orders_number\":\"O2020011300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"50.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"500.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"500.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2020-01-13\",\"orders_time\":\"2020-01-13 12:40:19\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukitest\",\"create_time\":\"2020-01-13 12:40:19\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":17,\"product_category_id\":\"6\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-01-13 12:40:19\"}],\"orders_member_info\":{\"orders_id\":17,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukitest\",\"create_time\":\"2020-01-13 12:40:19\"}}', '{\"orders_data\":{\"id\":\"17\",\"orders_number\":\"O2020011300001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"50.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"500.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"500.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2020-01-13\",\"orders_time\":\"2020-01-13 12:40:19\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukitest\",\"create_time\":\"2020-01-13 12:40:19\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":17,\"product_category_id\":\"6\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-01-13 12:40:19\"}],\"orders_member_info\":{\"orders_id\":17,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"recipient_mobile\":\"0911123456\",\"recipient_email\":\"mukiluo@gmail.com\",\"recipient_zip_code\":\"407\",\"recipient_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u897f\\u5c6f\\u5340\",\"recipient_address\":\"100\\u865f\",\"modifier\":\"mukitest\",\"create_time\":\"2020-01-13 12:40:19\"}}', '60.249.22.124', '前台訂購', '2020-01-13 12:40:19'),
(30, 18, '{\"orders_data\":{\"id\":\"18\",\"orders_number\":\"O2020020400001\",\"member_id\":\"2\",\"member_account\":\"mukicorn@gmail.com\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"50.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"500.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"500.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"test3\",\"orders_date\":\"2020-02-04\",\"orders_time\":\"2020-02-04 14:32:23\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukicorn@gmail.com\",\"create_time\":\"2020-02-04 14:32:23\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":18,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukicorn@gmail.com\",\"create_time\":\"2020-02-04 14:32:23\"}],\"orders_member_info\":{\"orders_id\":18,\"member_id\":\"2\",\"member_name\":\"\\u8cf4\\u6631\\u9298\",\"member_mobile\":\"0933651392\",\"member_email\":\"mukicorn@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"mukicorn@gmail.com\",\"create_time\":\"2020-02-04 14:32:23\"}}', '{\"orders_data\":{\"id\":\"18\",\"orders_number\":\"O2020020400001\",\"member_id\":\"2\",\"member_account\":\"mukicorn@gmail.com\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"50.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"500.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"500.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"test3\",\"orders_date\":\"2020-02-04\",\"orders_time\":\"2020-02-04 14:32:23\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukicorn@gmail.com\",\"create_time\":\"2020-02-04 14:32:23\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":18,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukicorn@gmail.com\",\"create_time\":\"2020-02-04 14:32:23\"}],\"orders_member_info\":{\"orders_id\":18,\"member_id\":\"2\",\"member_name\":\"\\u8cf4\\u6631\\u9298\",\"member_mobile\":\"0933651392\",\"member_email\":\"mukicorn@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"mukicorn@gmail.com\",\"create_time\":\"2020-02-04 14:32:23\"}}', '60.249.22.124', '前台訂購', '2020-02-04 14:32:23'),
(31, 19, '{\"orders_data\":{\"id\":\"19\",\"orders_number\":\"O2020102000001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"2050.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"2050.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2020-10-20\",\"orders_time\":\"2020-10-20 12:55:32\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":19,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\"},{\"orders_id\":19,\"product_category_id\":\"28\",\"product_id\":\"21\",\"product_spec_id\":\"455\",\"product_name\":\"\\u6728\\u88fd\\u73a9\\u5177\\u7a4d\\u6728\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":2250,\"sales_price\":2000,\"real_price\":2000,\"amount\":\"1\",\"total_price\":2000,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\"}],\"orders_member_info\":{\"orders_id\":19,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\"}}', '{\"orders_data\":{\"id\":\"19\",\"orders_number\":\"O2020102000001\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"2050.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"2050.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2020-10-20\",\"orders_time\":\"2020-10-20 12:55:32\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":19,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"1\",\"total_price\":50,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\"},{\"orders_id\":19,\"product_category_id\":\"28\",\"product_id\":\"21\",\"product_spec_id\":\"455\",\"product_name\":\"\\u6728\\u88fd\\u73a9\\u5177\\u7a4d\\u6728\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":2250,\"sales_price\":2000,\"real_price\":2000,\"amount\":\"1\",\"total_price\":2000,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\"}],\"orders_member_info\":{\"orders_id\":19,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 12:55:32\"}}', '60.249.22.124', '前台訂購', '2020-10-20 12:55:32'),
(32, 20, '{\"orders_data\":{\"id\":\"20\",\"orders_number\":\"O2020102000002\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"100.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"500.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"500.0000\",\"orders_total\":\"600.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2020-10-20\",\"orders_time\":\"2020-10-20 14:15:43\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 14:15:43\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":20,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"2\",\"total_price\":100,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 14:15:43\"}],\"orders_member_info\":{\"orders_id\":20,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 14:15:43\"}}', '{\"orders_data\":{\"id\":\"20\",\"orders_number\":\"O2020102000002\",\"member_id\":\"1\",\"member_account\":\"mukitest\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"100.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"500.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"500.0000\",\"orders_total\":\"600.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2020-10-20\",\"orders_time\":\"2020-10-20 14:15:43\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"ip_address\":\"60.249.22.124\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 14:15:43\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":20,\"product_category_id\":\"20\",\"product_id\":\"17\",\"product_spec_id\":\"145\",\"product_name\":\"\\u6e2c\\u8a66\\u7522\\u54c1123\",\"temperature_level\":\"1\",\"product_spec_main_name_1\":\"\\u5c3a\\u5bf8\",\"product_spec_main_name_2\":\"\\u984f\\u8272\",\"product_spec_detail_name_1\":\"S\",\"product_spec_detail_name_2\":\"\\u9ed1\\u8272\",\"ori_price\":100,\"sales_price\":50,\"real_price\":50,\"amount\":\"2\",\"total_price\":100,\"product_type\":1,\"status\":1,\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 14:15:43\"}],\"orders_member_info\":{\"orders_id\":20,\"member_id\":\"1\",\"member_name\":\"\\u6e2c\\u8a66\\u6703\\u54e1\",\"member_mobile\":\"0911123456\",\"member_email\":\"mukiluo@gmail.com\",\"member_zip_code\":\"407\",\"member_city_name\":\"\\u53f0\\u4e2d\\u5e02\",\"member_area_name\":\"\\u897f\\u5c6f\\u5340\",\"member_address\":\"100\\u865f\",\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"mukitest\",\"create_time\":\"2020-10-20 14:15:43\"}}', '60.249.22.124', '前台訂購', '2020-10-20 14:15:43'),
(33, 25, '{\"orders_data\":{\"id\":\"25\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500001\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 21:55:39\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:55:39\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":25,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:55:39\"}],\"orders_member_info\":{\"orders_id\":25,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:55:39\"}}', '{\"orders_data\":{\"id\":\"25\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500001\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 21:55:39\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:55:39\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":25,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:55:39\"}],\"orders_member_info\":{\"orders_id\":25,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:55:39\"}}', '127.0.0.1', '前台訂購', '2022-03-15 21:55:39'),
(34, 26, '{\"orders_data\":{\"id\":\"26\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500002\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 21:56:43\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:56:43\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":26,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:56:43\"}],\"orders_member_info\":{\"orders_id\":26,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:56:43\"}}', '{\"orders_data\":{\"id\":\"26\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500002\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 21:56:43\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:56:43\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":26,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:56:43\"}],\"orders_member_info\":{\"orders_id\":26,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 21:56:43\"}}', '127.0.0.1', '前台訂購', '2022-03-15 21:56:43'),
(35, 27, '{\"orders_data\":{\"id\":\"27\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500003\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:01:38\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:01:38\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":27,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:01:38\"}],\"orders_member_info\":{\"orders_id\":27,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:01:38\"}}', '{\"orders_data\":{\"id\":\"27\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500003\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:01:38\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:01:38\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":27,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:01:38\"}],\"orders_member_info\":{\"orders_id\":27,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:01:38\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:01:38'),
(36, 28, '{\"orders_data\":{\"id\":\"28\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500004\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:21:24\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:21:24\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":28,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:21:24\"}],\"orders_member_info\":{\"orders_id\":28,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:21:24\"}}', '{\"orders_data\":{\"id\":\"28\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500004\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:21:24\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:21:24\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":28,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:21:24\"}],\"orders_member_info\":{\"orders_id\":28,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:21:24\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:21:24'),
(37, 29, '{\"orders_data\":{\"id\":\"29\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500005\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:23:07\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:23:07\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":29,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:23:07\"}],\"orders_member_info\":{\"orders_id\":29,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:23:07\"}}', '{\"orders_data\":{\"id\":\"29\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500005\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:23:07\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:23:07\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":29,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:23:07\"}],\"orders_member_info\":{\"orders_id\":29,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:23:07\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:23:07'),
(38, 30, '{\"orders_data\":{\"id\":\"30\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500006\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:25:06\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:06\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":30,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:06\"}],\"orders_member_info\":{\"orders_id\":30,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"????\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:06\"}}', '{\"orders_data\":{\"id\":\"30\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500006\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:25:06\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:06\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":30,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:06\"}],\"orders_member_info\":{\"orders_id\":30,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"????\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:06\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:25:06');
INSERT INTO `orders_logs` (`id`, `orders_id`, `update_data`, `different_data`, `ip_address`, `modifier`, `create_time`) VALUES
(39, 31, '{\"orders_data\":{\"id\":\"31\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500007\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:25:39\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:39\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":31,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:39\"}],\"orders_member_info\":{\"orders_id\":31,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"????\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:39\"}}', '{\"orders_data\":{\"id\":\"31\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500007\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:25:39\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:39\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":31,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:39\"}],\"orders_member_info\":{\"orders_id\":31,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"????\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:25:39\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:25:39'),
(40, 32, '{\"orders_data\":{\"id\":\"32\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500008\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:31:31\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:31\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":32,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:31\"}],\"orders_member_info\":{\"orders_id\":32,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"????\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:31\"}}', '{\"orders_data\":{\"id\":\"32\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500008\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:31:31\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:31\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":32,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:31\"}],\"orders_member_info\":{\"orders_id\":32,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"\\u5c4f\\u6771\\u5e02\",\"recipient_address\":\"????\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:31\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:31:31'),
(41, 33, '{\"orders_data\":{\"id\":\"33\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500009\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:31:57\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:57\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":33,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:57\"}],\"orders_member_info\":{\"orders_id\":33,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"??\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:57\"}}', '{\"orders_data\":{\"id\":\"33\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500009\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:31:57\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"atm\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:57\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":33,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:57\"}],\"orders_member_info\":{\"orders_id\":33,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u5c4f\\u6771\\u7e23\",\"recipient_area_name\":\"??\",\"recipient_address\":\"dvd\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:31:57\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:31:57'),
(42, 36, '{\"orders_data\":{\"id\":\"36\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500010\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:45:13\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:45:13\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":36,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:45:13\"}],\"orders_member_info\":{\"orders_id\":36,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:45:13\"}}', '{\"orders_data\":{\"id\":\"36\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500010\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 22:45:13\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"credit\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:45:13\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":36,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:45:13\"}],\"orders_member_info\":{\"orders_id\":36,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 22:45:13\"}}', '127.0.0.1', '前台訂購', '2022-03-15 22:45:13'),
(43, 37, '{\"orders_data\":{\"id\":\"37\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500011\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 23:06:32\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"linepay\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:06:32\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":37,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:06:32\"}],\"orders_member_info\":{\"orders_id\":37,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:06:32\"}}', '{\"orders_data\":{\"id\":\"37\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500011\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 23:06:32\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"linepay\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:06:32\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":37,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:06:32\"}],\"orders_member_info\":{\"orders_id\":37,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u8cf4\\u6631\\u9298\",\"recipient_mobile\":\"0933651392\",\"recipient_email\":\"mukicorn@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"\\u81fa\\u4e2d\\u5e02\",\"recipient_area_name\":\"\\u4e2d\\u5340\",\"recipient_address\":\"\\u81fa\\u4e2d\\u5e02\\u897f\\u5c6f\\u5340\\u53f0\\u7063\\u5927\\u9053\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:06:32\"}}', '127.0.0.1', '前台訂購', '2022-03-15 23:06:32'),
(44, 38, '{\"orders_data\":{\"id\":\"38\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500012\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 23:48:57\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"linepay\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:48:57\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":38,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:48:57\"}],\"orders_member_info\":{\"orders_id\":38,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"??\",\"recipient_address\":\"\\u6e2c\\u8a66\\u5730\\u5740\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:48:57\"}}', '{\"orders_data\":{\"id\":\"38\",\"transaction_id\":\"\",\"orders_number\":\"O2022031500012\",\"member_id\":\"10\",\"member_account\":\"admin\",\"coupon_id\":\"0\",\"coupon_code\":\"\",\"ori_total\":\"550.0000\",\"discount_coupon\":\"0.0000\",\"discount_coin\":\"0.0000\",\"normal_temperature_freight\":\"0.0000\",\"refrigerated_freight\":\"0.0000\",\"frozen_freight\":\"0.0000\",\"freight_total\":\"0.0000\",\"orders_total\":\"550.0000\",\"customer_memo\":\"\",\"orders_memo\":\"\",\"orders_date\":\"2022-03-15\",\"orders_time\":\"2022-03-15 23:48:57\",\"delivery_method\":\"home_delivery\",\"payment_method\":\"linepay\",\"invoice_type\":\"1\",\"invoice_title\":\"\",\"invoice_number\":\"\",\"payment_status\":\"0\",\"payment_time\":\"0000-00-00 00:00:00\",\"orders_status\":\"0\",\"virtual_acc\":\"\",\"credit_code\":\"\",\"cash_result\":\"\",\"payment_result\":\"\",\"refund_result\":\"\",\"refund_time\":\"0000-00-00 00:00:00\",\"ip_address\":\"127.0.0.1\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:48:57\",\"modify_time\":\"0000-00-00 00:00:00\"},\"orders_detail_data\":[{\"orders_id\":38,\"product_category_id\":\"8\",\"product_id\":47,\"product_spec_id\":\"478\",\"product_name\":\"iB-Dent\",\"temperature_level\":1,\"product_spec_main_name_1\":\"\",\"product_spec_main_name_2\":\"\",\"product_spec_detail_name_1\":\"\",\"product_spec_detail_name_2\":\"\",\"ori_price\":\"550\",\"sales_price\":\"550\",\"real_price\":\"550\",\"amount\":\"1\",\"total_price\":550,\"product_type\":1,\"status\":1,\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:48:57\"}],\"orders_member_info\":{\"orders_id\":38,\"member_id\":\"10\",\"member_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"member_mobile\":\"0900000000\",\"member_email\":\"test@gmail.com\",\"member_zip_code\":null,\"member_city_name\":null,\"member_area_name\":null,\"member_address\":null,\"recipient_name\":\"\\u6e2c\\u8a66\\u5e33\\u865f\",\"recipient_mobile\":\"0900000000\",\"recipient_email\":\"test@gmail.com\",\"recipient_zip_code\":\"400\",\"recipient_city_name\":\"???\",\"recipient_area_name\":\"??\",\"recipient_address\":\"\\u6e2c\\u8a66\\u5730\\u5740\",\"modifier\":\"admin\",\"create_time\":\"2022-03-15 23:48:57\"}}', '127.0.0.1', '前台訂購', '2022-03-15 23:48:57');

-- --------------------------------------------------------

--
-- 資料表結構 `orders_member_info`
--

CREATE TABLE `orders_member_info` (
  `orders_id` int(11) NOT NULL COMMENT '訂單ID',
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `member_name` varbinary(200) NOT NULL COMMENT '會員名稱',
  `member_phone` varbinary(200) NOT NULL COMMENT '會員電話',
  `member_mobile` varbinary(200) NOT NULL COMMENT '會員手機',
  `member_email` varbinary(200) NOT NULL COMMENT '會員E-mail',
  `member_zip_code` varbinary(200) NOT NULL COMMENT '會員郵遞區號',
  `member_city_name` varbinary(200) NOT NULL COMMENT '會員城市名稱',
  `member_area_name` varbinary(200) NOT NULL COMMENT '會員區域名稱',
  `member_address` varbinary(200) NOT NULL COMMENT '會員地址',
  `recipient_name` varbinary(200) NOT NULL COMMENT '收件人名稱',
  `recipient_phone` varbinary(200) NOT NULL COMMENT '收件人電話',
  `recipient_mobile` varbinary(200) NOT NULL COMMENT '收件人手機',
  `recipient_email` varbinary(200) NOT NULL COMMENT '收件人E-mail',
  `recipient_zip_code` varbinary(200) NOT NULL COMMENT '收件人郵遞區號',
  `recipient_city_name` varbinary(200) NOT NULL COMMENT '收件人城市名稱',
  `recipient_area_name` varbinary(200) NOT NULL COMMENT '收件人區域名稱',
  `recipient_address` varbinary(200) NOT NULL COMMENT '收件人地址',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '編輯時間	'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訂單會員資訊資料表';

--
-- 傾印資料表的資料 `orders_member_info`
--

INSERT INTO `orders_member_info` (`orders_id`, `member_id`, `member_name`, `member_phone`, `member_mobile`, `member_email`, `member_zip_code`, `member_city_name`, `member_area_name`, `member_address`, `recipient_name`, `recipient_phone`, `recipient_mobile`, `recipient_email`, `recipient_zip_code`, `recipient_city_name`, `recipient_area_name`, `recipient_address`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 0xead7363b521ff0a623d70e5316268c30, 0x30343233333035323134, 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 0xead7363b521ff0a623d70e5316268c30, 0x30343233333035323134, 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 'mukidev', '2018-11-23 14:51:03', '2019-07-31 07:51:49'),
(16, 1, 0xead7363b521ff0a623d70e5316268c30, '', 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 0xead7363b521ff0a623d70e5316268c30, '', 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 'mukidev', '2019-07-26 15:14:25', '2019-07-31 07:51:49'),
(17, 1, 0xead7363b521ff0a623d70e5316268c30, '', 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 0xead7363b521ff0a623d70e5316268c30, '', 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 'mukitest', '2020-01-13 12:40:19', '2020-01-13 04:40:19'),
(18, 2, 0xf31e9553b8c01ece596dfe4186f413d8, '', 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 0xf31e9553b8c01ece596dfe4186f413d8, '', 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x0353260f235a0d82e0eca105681d5bb4, 0xb150a3093db5f91b459144f3920fa7fc, 0x34141307abdab2583044a0cb62068adf, 0x6eb47a5ea60c0988f522c905eb6caa6e2af4ad1b758af9ac2ba3de50ea69ad15, 'mukicorn@gmail.com', '2020-02-04 14:32:23', '2020-02-04 06:32:23'),
(19, 1, 0xead7363b521ff0a623d70e5316268c30, '', 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 0xf31e9553b8c01ece596dfe4186f413d8, '', 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x0353260f235a0d82e0eca105681d5bb4, 0xb150a3093db5f91b459144f3920fa7fc, 0x34141307abdab2583044a0cb62068adf, 0x6eb47a5ea60c0988f522c905eb6caa6e2af4ad1b758af9ac2ba3de50ea69ad15, 'mukitest', '2020-10-20 12:55:32', '2020-10-20 04:55:32'),
(20, 1, 0xead7363b521ff0a623d70e5316268c30, '', 0xfb2973ae1f59a4cbc2956984ecc22bd9, 0x7a50d675e2e3bfe59c50e4c675aa3bf0c5061b344a802f73f3eeb7bce17118de, 0x476b3737a3875bb7ffb5d5bfedf2be70, 0x414d53976aac5dd861f493ca27192dbd, 0xc2e0036d055313b01f2c7c87b5110ef0, 0xf6de53b247671b28482a6b9a31d6f16f, 0xf31e9553b8c01ece596dfe4186f413d8, '', 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x0353260f235a0d82e0eca105681d5bb4, 0xb150a3093db5f91b459144f3920fa7fc, 0x34141307abdab2583044a0cb62068adf, 0x6eb47a5ea60c0988f522c905eb6caa6e2af4ad1b758af9ac2ba3de50ea69ad15, 'mukitest', '2020-10-20 14:15:43', '2020-10-20 06:15:43'),
(25, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0x790564f334b075d9ce87ddf9f2fe357f, 0xc37143aa9c2fe0df802c4033978d6fb0, 0x25b24582052725b0beae8d0964d74df1, 'admin', '2022-03-15 21:55:39', '2022-03-15 13:55:39'),
(26, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0x790564f334b075d9ce87ddf9f2fe357f, 0xc37143aa9c2fe0df802c4033978d6fb0, 0x25b24582052725b0beae8d0964d74df1, 'admin', '2022-03-15 21:56:43', '2022-03-15 13:56:43'),
(27, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0x790564f334b075d9ce87ddf9f2fe357f, 0xc37143aa9c2fe0df802c4033978d6fb0, 0x25b24582052725b0beae8d0964d74df1, 'admin', '2022-03-15 22:01:38', '2022-03-15 14:01:38'),
(28, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0x790564f334b075d9ce87ddf9f2fe357f, 0xc37143aa9c2fe0df802c4033978d6fb0, 0x25b24582052725b0beae8d0964d74df1, 'admin', '2022-03-15 22:21:24', '2022-03-15 14:21:24'),
(29, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0x790564f334b075d9ce87ddf9f2fe357f, 0xc37143aa9c2fe0df802c4033978d6fb0, 0x25b24582052725b0beae8d0964d74df1, 'admin', '2022-03-15 22:23:07', '2022-03-15 14:23:07'),
(30, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0xe68baab104f4ed6bda5dcef0f5d720ee, 0xc37143aa9c2fe0df802c4033978d6fb0, 0xebffb3d18fef1769e9df5f4cc2430e06, 'admin', '2022-03-15 22:25:06', '2022-03-15 14:25:06'),
(31, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0xe68baab104f4ed6bda5dcef0f5d720ee, 0xc37143aa9c2fe0df802c4033978d6fb0, 0xebffb3d18fef1769e9df5f4cc2430e06, 'admin', '2022-03-15 22:25:39', '2022-03-15 14:25:39'),
(32, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0xe68baab104f4ed6bda5dcef0f5d720ee, 0xc37143aa9c2fe0df802c4033978d6fb0, 0xebffb3d18fef1769e9df5f4cc2430e06, 'admin', '2022-03-15 22:31:31', '2022-03-15 14:31:31'),
(33, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0x790564f334b075d9ce87ddf9f2fe357f, 0x148d8bec0348526d1e59a4ef72ee5024, 0x25b24582052725b0beae8d0964d74df1, 'admin', '2022-03-15 22:31:57', '2022-03-15 14:31:57'),
(36, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0xf31e9553b8c01ece596dfe4186f413d8, '', 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x0353260f235a0d82e0eca105681d5bb4, 0xb150a3093db5f91b459144f3920fa7fc, 0x34141307abdab2583044a0cb62068adf, 0x6eb47a5ea60c0988f522c905eb6caa6e2af4ad1b758af9ac2ba3de50ea69ad15, 'admin', '2022-03-15 22:45:13', '2022-03-15 14:45:13'),
(37, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0xf31e9553b8c01ece596dfe4186f413d8, '', 0xff37c4f7c4a0eff30a74a2afeb9b861c, 0x40f14cfbaebe07d05590411a43fb6b3f502ce390403a76f352ef6d05d6a15ce4, 0x0353260f235a0d82e0eca105681d5bb4, 0xb150a3093db5f91b459144f3920fa7fc, 0x34141307abdab2583044a0cb62068adf, 0x6eb47a5ea60c0988f522c905eb6caa6e2af4ad1b758af9ac2ba3de50ea69ad15, 'admin', '2022-03-15 23:06:32', '2022-03-15 15:06:32'),
(38, 10, 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, '', '', '', '', 0x794f6ce451b3998be8b3c55b1988565c, '', 0xaf306a4db95caf516fa2d0be5718f9eb, 0x38a04225d3fbdc1f62f9cae3ee0c9438, 0x0353260f235a0d82e0eca105681d5bb4, 0xe68baab104f4ed6bda5dcef0f5d720ee, 0x148d8bec0348526d1e59a4ef72ee5024, 0xbf00dcf362cdc38c08c0ff0c484d900b, 'admin', '2022-03-15 23:48:57', '2022-03-15 15:48:57');

-- --------------------------------------------------------

--
-- 資料表結構 `orders_various_price`
--

CREATE TABLE `orders_various_price` (
  `id` int(11) NOT NULL,
  `variable_name` varchar(100) NOT NULL COMMENT '變數名稱',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `operator` char(1) NOT NULL COMMENT '運算子: 此處以+、-為主',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='訂單各項金額資料表';

--
-- 傾印資料表的資料 `orders_various_price`
--

INSERT INTO `orders_various_price` (`id`, `variable_name`, `topic`, `operator`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'ori_total', '原始總價', '+', 1, 1, 'mukidev', '2019-07-23 09:02:35', '0000-00-00 00:00:00'),
(2, 'discount_coupon', '折扣coupon價錢', '-', 2, 1, 'mukidev', '2019-07-23 09:03:29', '0000-00-00 00:00:00'),
(3, 'discount_coin', '折扣紅利價錢', '-', 3, 1, 'mukidev', '2019-07-23 09:03:29', '0000-00-00 00:00:00'),
(4, 'freight', '運費', '+', 4, 1, 'mukidev', '2019-07-23 09:03:29', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `product_additional_purchase`
--

CREATE TABLE `product_additional_purchase` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `additional_product_id` int(11) NOT NULL COMMENT '加購產品ID',
  `additional_spec_id` int(11) NOT NULL COMMENT '加購產品規格ID',
  `price` date NOT NULL COMMENT '加購價',
  `start_date` date NOT NULL COMMENT '開始日期',
  `end_date` int(11) NOT NULL COMMENT '結束日期',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品加購資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_category`
--

CREATE TABLE `product_category` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL COMMENT '上層ID，0代表自身為第一層',
  `level` tinyint(3) NOT NULL COMMENT '分類層級',
  `pic` varchar(200) NOT NULL,
  `icon` varchar(200) DEFAULT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `description` varchar(200) DEFAULT NULL,
  `content` text,
  `file` varchar(200) DEFAULT NULL,
  `video` varchar(1000) DEFAULT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:啟用',
  `hot` varchar(5) NOT NULL DEFAULT '0',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品分類資料表';

--
-- 傾印資料表的資料 `product_category`
--

INSERT INTO `product_category` (`id`, `parent_id`, `level`, `pic`, `icon`, `category_name`, `description`, `content`, `file`, `video`, `sort_id`, `status`, `hot`, `modifier`, `create_time`, `modify_time`) VALUES
(462, 0, 1, 'product_category_20220316131918830851.png', NULL, '家電影音', NULL, NULL, '', NULL, 1, 1, '0', 'admin', '2022-03-16 13:19:18', '0000-00-00 00:00:00'),
(463, 0, 1, 'product_category_20220316134439187143.png', NULL, '3C產品', NULL, NULL, '', NULL, 2, 1, '0', 'admin', '2022-03-16 13:44:39', '0000-00-00 00:00:00'),
(464, 462, 2, 'product_category_20220322194911428643.png', NULL, '料理電器', '料理電器', '&nbsp;', '', '', 1, 1, '0', 'admin', '2022-03-22 19:49:11', '0000-00-00 00:00:00'),
(465, 463, 2, 'product_category_20220322195534956533.png', NULL, '充電/傳輸', '充電/傳輸', '充電/傳輸', '', '', 1, 1, '0', 'admin', '2022-03-22 19:55:34', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `product_category_map`
--

CREATE TABLE `product_category_map` (
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `node_type` varchar(10) NOT NULL COMMENT '節點類型:folder:目錄、node:節點',
  `parent_id` int(11) NOT NULL COMMENT '上層ID，0代表為第一層',
  `category_id` int(11) NOT NULL COMMENT '分類ID',
  `level` tinyint(3) NOT NULL COMMENT '層級',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品分類對應地圖';

--
-- 傾印資料表的資料 `product_category_map`
--

INSERT INTO `product_category_map` (`product_id`, `node_type`, `parent_id`, `category_id`, `level`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(75, 'folder', 0, 462, 1, 1, '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(75, 'node', 462, 464, 2, 1, '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(76, 'folder', 0, 463, 1, 1, '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(76, 'node', 463, 465, 2, 1, '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(77, 'folder', 0, 463, 1, 1, '', '0000-00-00 00:00:00', '0000-00-00 00:00:00'),
(77, 'node', 463, 465, 2, 1, '', '0000-00-00 00:00:00', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `product_description`
--

CREATE TABLE `product_description` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `content` text NOT NULL COMMENT '內容',
  `is_fixed` tinyint(3) NOT NULL COMMENT '是否固定不能刪除: 0:否、1:是',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品描述資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_files`
--

CREATE TABLE `product_files` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `name` varchar(255) NOT NULL COMMENT '名稱',
  `file_url` varchar(500) NOT NULL,
  `files` char(26) NOT NULL COMMENT '檔案',
  `files_ext` varchar(10) NOT NULL COMMENT '檔案類型',
  `files_size` int(11) NOT NULL COMMENT '檔案大小',
  `down_num` mediumint(9) NOT NULL COMMENT '下載次數',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間',
  `col1` varchar(100) NOT NULL,
  `col2` varchar(100) NOT NULL,
  `col3` varchar(100) NOT NULL,
  `col4` varchar(100) NOT NULL,
  `col5` varchar(100) NOT NULL,
  `col6` varchar(100) NOT NULL,
  `col7` varchar(100) NOT NULL,
  `col8` varchar(100) NOT NULL,
  `col9` varchar(100) NOT NULL,
  `col10` varchar(100) NOT NULL,
  `col11` varchar(100) NOT NULL,
  `col12` varchar(100) NOT NULL,
  `col13` varchar(100) NOT NULL,
  `col14` varchar(100) NOT NULL,
  `col15` varchar(100) NOT NULL,
  `col16` varchar(100) NOT NULL,
  `col17` varchar(100) NOT NULL,
  `col18` varchar(100) NOT NULL,
  `col19` varchar(100) NOT NULL,
  `col20` varchar(100) NOT NULL,
  `col21` varchar(100) NOT NULL,
  `col22` varchar(100) NOT NULL,
  `col23` varchar(100) NOT NULL,
  `col24` varchar(100) NOT NULL,
  `col25` varchar(100) NOT NULL,
  `col26` varchar(100) NOT NULL,
  `col27` varchar(100) NOT NULL,
  `col28` varchar(100) NOT NULL,
  `col29` varchar(100) NOT NULL,
  `col30` varchar(100) NOT NULL,
  `col31` varchar(100) NOT NULL,
  `col32` varchar(100) NOT NULL,
  `col33` varchar(100) NOT NULL,
  `col34` varchar(100) NOT NULL,
  `col35` varchar(100) NOT NULL,
  `col36` varchar(100) NOT NULL,
  `col37` varchar(100) NOT NULL,
  `col38` varchar(100) NOT NULL,
  `col39` varchar(100) NOT NULL,
  `col40` varchar(100) NOT NULL,
  `col41` varchar(100) NOT NULL,
  `col42` varchar(100) NOT NULL,
  `col43` varchar(100) NOT NULL,
  `col44` varchar(100) NOT NULL,
  `col45` varchar(100) NOT NULL,
  `col46` varchar(100) NOT NULL,
  `col47` varchar(100) NOT NULL,
  `col48` varchar(100) NOT NULL,
  `col49` varchar(100) NOT NULL,
  `col50` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品檔案資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_files_column_name`
--

CREATE TABLE `product_files_column_name` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間',
  `col1` varchar(100) NOT NULL,
  `col2` varchar(100) NOT NULL,
  `col3` varchar(100) NOT NULL,
  `col4` varchar(100) NOT NULL,
  `col5` varchar(100) NOT NULL,
  `col6` varchar(100) NOT NULL,
  `col7` varchar(100) NOT NULL,
  `col8` varchar(100) NOT NULL,
  `col9` varchar(100) NOT NULL,
  `col10` varchar(100) NOT NULL,
  `col11` varchar(100) NOT NULL,
  `col12` varchar(100) NOT NULL,
  `col13` varchar(100) NOT NULL,
  `col14` varchar(100) NOT NULL,
  `col15` varchar(100) NOT NULL,
  `col16` varchar(100) NOT NULL,
  `col17` varchar(100) NOT NULL,
  `col18` varchar(100) NOT NULL,
  `col19` varchar(100) NOT NULL,
  `col20` varchar(100) NOT NULL,
  `col21` varchar(100) NOT NULL,
  `col22` varchar(100) NOT NULL,
  `col23` varchar(100) NOT NULL,
  `col24` varchar(100) NOT NULL,
  `col25` varchar(100) NOT NULL,
  `col26` varchar(100) NOT NULL,
  `col27` varchar(100) NOT NULL,
  `col28` varchar(100) NOT NULL,
  `col29` varchar(100) NOT NULL,
  `col30` varchar(100) NOT NULL,
  `col31` varchar(100) NOT NULL,
  `col32` varchar(100) NOT NULL,
  `col33` varchar(100) NOT NULL,
  `col34` varchar(100) NOT NULL,
  `col35` varchar(100) NOT NULL,
  `col36` varchar(100) NOT NULL,
  `col37` varchar(100) NOT NULL,
  `col38` varchar(100) NOT NULL,
  `col39` varchar(100) NOT NULL,
  `col40` varchar(100) NOT NULL,
  `col41` varchar(100) NOT NULL,
  `col42` varchar(100) NOT NULL,
  `col43` varchar(100) NOT NULL,
  `col44` varchar(100) NOT NULL,
  `col45` varchar(100) NOT NULL,
  `col46` varchar(100) NOT NULL,
  `col47` varchar(100) NOT NULL,
  `col48` varchar(100) NOT NULL,
  `col49` varchar(100) NOT NULL,
  `col50` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品檔案資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_list`
--

CREATE TABLE `product_list` (
  `id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL COMMENT '產品名稱',
  `product_name_en` varchar(100) NOT NULL COMMENT '產品英文名稱',
  `product_model` varchar(100) NOT NULL COMMENT '產品型號',
  `brief_description` varchar(200) NOT NULL COMMENT '產品簡述',
  `des1` text NOT NULL COMMENT '產品敘述1: 產品敘述',
  `des2` text NOT NULL COMMENT '產品敘述2: 規格',
  `des3` text NOT NULL COMMENT '產品敘述3: 特色',
  `des4` text NOT NULL COMMENT '產品敘述4: 注意事項',
  `des5` text NOT NULL COMMENT '產品敘述5',
  `des6` text NOT NULL COMMENT '產品敘述6',
  `des7` text NOT NULL COMMENT '產品敘述7',
  `des8` text NOT NULL COMMENT '產品敘述8',
  `des9` text NOT NULL COMMENT '產品敘述9',
  `des10` text NOT NULL COMMENT '產品敘述10',
  `inner_pic` varchar(1000) NOT NULL COMMENT '內文圖片',
  `spec` varchar(1000) NOT NULL COMMENT '規格',
  `digital_spec` varchar(1000) NOT NULL COMMENT '數字型規格',
  `binary_switch` varchar(200) NOT NULL COMMENT '開關(0/1)',
  `youtube_url` varchar(500) NOT NULL COMMENT 'YouTube連結',
  `file_url` varchar(500) NOT NULL COMMENT '檔案URL',
  `finish_step` tinyint(3) NOT NULL COMMENT '完成到第幾步',
  `is_finish` tinyint(3) NOT NULL COMMENT '是否完成: 0:否、1:是',
  `stock` mediumint(9) NOT NULL COMMENT '庫存',
  `price` int(11) NOT NULL COMMENT '價格',
  `start_date` date NOT NULL COMMENT '開始日期',
  `end_date` date NOT NULL COMMENT '結束日期',
  `hot` tinyint(3) NOT NULL DEFAULT '0',
  `status` tinyint(3) NOT NULL COMMENT '狀態: -2:刪除、0:關閉、1:開啟',
  `sort_id` mediumint(9) NOT NULL COMMENT '排序',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品資料表';

--
-- 傾印資料表的資料 `product_list`
--

INSERT INTO `product_list` (`id`, `product_name`, `product_name_en`, `product_model`, `brief_description`, `des1`, `des2`, `des3`, `des4`, `des5`, `des6`, `des7`, `des8`, `des9`, `des10`, `inner_pic`, `spec`, `digital_spec`, `binary_switch`, `youtube_url`, `file_url`, `finish_step`, `is_finish`, `stock`, `price`, `start_date`, `end_date`, `hot`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(75, '日本Vitantonio多功能電烤盤(霧夜黑)VHP-10B-K', '', '', '★日本點心機第一熱銷品牌\r\n★平板式加熱板受熱均勻\r\n★70～220℃可調溫適合各式料理\r\n★煎烤炒煮燉一機抵多機\r\n★厚實大盤面邊煮邊吃樂趣多\r\n★不沾塗層食材不黏好清潔', '', '', '', '', '', '', '', '', '', '', 'null', '', '', '', '{\"youtube_url1\":\"\",\"youtube_url2\":\"\",\"youtube_url3\":\"\",\"youtube_url4\":\"\",\"youtube_url5\":\"\"}', '{\"file_url1\":\"\",\"file_url2\":\"\",\"file_url3\":\"\"}', 1, 1, 5, 3200, '0000-00-00', '0000-00-00', 1, 1, 1, 'admin', '2022-03-16 13:20:10', '2022-04-23 14:09:00'),
(76, 'SUGAR (JY-AW50) 10500mAh 雙輸出雙輸入行動電源', '', '', 'SUGAR (JY-AW50) 10500mAh 雙輸出雙輸入行動電源<br>\r\n<br>\r\n', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 1, 1, 5, 400, '0000-00-00', '0000-00-00', 1, 1, 2, 'admin', '2022-03-16 13:46:10', '2022-03-22 19:55:50'),
(77, 'MYCELL QC3+PD Type-c 18W智慧充電器 AC-DK51T', '', '', '智慧充電器 快速充電 兩孔 輸出5V/3A', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 1, 1, 5, 499, '0000-00-00', '0000-00-00', 0, 1, 3, 'admin', '2022-03-16 13:50:21', '2022-03-22 19:56:02');

-- --------------------------------------------------------

--
-- 資料表結構 `product_list_old`
--

CREATE TABLE `product_list_old` (
  `id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL COMMENT '產品名稱',
  `description` varchar(200) NOT NULL COMMENT '描述',
  `file_url1` varchar(500) NOT NULL,
  `file_url2` varchar(500) NOT NULL,
  `file_url3` varchar(500) NOT NULL,
  `specification_ta` text NOT NULL,
  `feature_ta` text NOT NULL,
  `notice_ta` text NOT NULL,
  `start_date` date NOT NULL COMMENT '開始日期',
  `end_date` date NOT NULL COMMENT '結束日期',
  `temperature_level` tinyint(3) NOT NULL DEFAULT '1' COMMENT '溫層: 1:常溫、2:冷藏、3:冷凍',
  `finish_step` tinyint(3) NOT NULL COMMENT '完成到第幾步',
  `is_finish` tinyint(3) NOT NULL COMMENT '是否完成: 0:否、1:是',
  `product_type` varchar(50) NOT NULL DEFAULT 'general' COMMENT '產品類型:general:一般產品、simple:簡易產品',
  `stock` mediumint(9) NOT NULL COMMENT '庫存',
  `price` int(11) NOT NULL COMMENT '價格',
  `product_file` varchar(200) NOT NULL COMMENT '產品型錄',
  `product_file_name` varchar(200) NOT NULL COMMENT '產品型錄檔名',
  `video` varchar(500) NOT NULL COMMENT '產品影片',
  `slno` varchar(200) NOT NULL,
  `standard` varchar(200) NOT NULL,
  `series` varchar(200) NOT NULL,
  `od_inch` float(10,2) NOT NULL,
  `od_metric` float(10,2) NOT NULL,
  `id_inch` float(10,2) NOT NULL,
  `id_metric` float(10,2) NOT NULL,
  `bt_inch` float(10,2) NOT NULL,
  `bt_metric` float(10,2) NOT NULL,
  `htrl` varchar(200) NOT NULL,
  `d` varchar(200) NOT NULL,
  `d_tolerance` varchar(200) NOT NULL,
  `capital_d` varchar(200) NOT NULL,
  `capital_d_tolerance` varchar(200) NOT NULL,
  `capital_h` varchar(200) NOT NULL,
  `capital_h_tolerance` varchar(200) NOT NULL,
  `t` varchar(200) NOT NULL,
  `t_tolerance` varchar(200) NOT NULL,
  `n` varchar(200) NOT NULL,
  `product_content` text NOT NULL COMMENT '產品內容項目',
  `sort_id` mediumint(9) NOT NULL COMMENT '排序',
  `status` tinyint(3) NOT NULL COMMENT '狀態: -2:刪除、0:關閉、1:開啟',
  `hot` tinyint(3) NOT NULL DEFAULT '0',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品資料表';

--
-- 傾印資料表的資料 `product_list_old`
--

INSERT INTO `product_list_old` (`id`, `product_name`, `description`, `file_url1`, `file_url2`, `file_url3`, `specification_ta`, `feature_ta`, `notice_ta`, `start_date`, `end_date`, `temperature_level`, `finish_step`, `is_finish`, `product_type`, `stock`, `price`, `product_file`, `product_file_name`, `video`, `slno`, `standard`, `series`, `od_inch`, `od_metric`, `id_inch`, `id_metric`, `bt_inch`, `bt_metric`, `htrl`, `d`, `d_tolerance`, `capital_d`, `capital_d_tolerance`, `capital_h`, `capital_h_tolerance`, `t`, `t_tolerance`, `n`, `product_content`, `sort_id`, `status`, `hot`, `modifier`, `create_time`, `modify_time`) VALUES
(75, '日本Vitantonio多功能電烤盤(霧夜黑)VHP-10B-K', '★日本點心機第一熱銷品牌<br><br>\r\n★平板式加熱板受熱均勻<br><br>\r\n★70～220℃可調溫適合各式料理<br><br>\r\n★煎烤炒煮燉一機抵多機<br><br>\r\n★厚實大盤面邊煮邊吃樂趣多<br><br>\r\n★不沾塗層食材不黏好清潔', '', '', '', '', '', '', '0000-00-00', '0000-00-00', 1, 1, 1, 'general', 5, 3200, '', '', '', '', '', '', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '', '', '', '', '', '', '', '', '', '', '', 1, 1, 1, 'admin', '2022-03-16 13:20:10', '2022-03-22 19:49:30'),
(76, 'SUGAR (JY-AW50) 10500mAh 雙輸出雙輸入行動電源', 'SUGAR (JY-AW50) 10500mAh 雙輸出雙輸入行動電源<br>\r\n<br>\r\n', '', '', '', '', '', '', '0000-00-00', '0000-00-00', 1, 1, 1, 'general', 5, 400, '', '', '', '', '', '', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '', '', '', '', '', '', '', '', '', '', '', 2, 1, 1, 'admin', '2022-03-16 13:46:10', '2022-03-22 19:55:50'),
(77, 'MYCELL QC3+PD Type-c 18W智慧充電器 AC-DK51T', '智慧充電器 快速充電 兩孔 輸出5V/3A', '', '', '', '', '', '', '0000-00-00', '0000-00-00', 1, 1, 1, 'general', 5, 499, '', '', '', '', '', '', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '', '', '', '', '', '', '', '', '', '', '', 3, 1, 0, 'admin', '2022-03-16 13:50:21', '2022-03-22 19:56:02');

-- --------------------------------------------------------

--
-- 資料表結構 `product_picture`
--

CREATE TABLE `product_picture` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `pic` varchar(100) NOT NULL COMMENT '圖片',
  `list_show` tinyint(3) NOT NULL COMMENT '列表顯示: 0:否、1:是',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品圖片資料表';

--
-- 傾印資料表的資料 `product_picture`
--

INSERT INTO `product_picture` (`id`, `product_id`, `pic`, `list_show`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(78, 75, 'product_picture_20220316132133319188.jpg', 1, 1, 1, 'admin', '2022-03-16 13:21:34', '0000-00-00 00:00:00'),
(79, 76, 'product_picture_20220316134912339266.jpg', 1, 1, 1, 'admin', '2022-03-16 13:49:12', '0000-00-00 00:00:00'),
(80, 77, 'product_picture_20220316135108410190.jpg', 1, 1, 1, 'admin', '2022-03-16 13:51:08', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `product_recommend`
--

CREATE TABLE `product_recommend` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `recommend_product_id` int(11) NOT NULL COMMENT '推薦的產品ID',
  `recommend_category_id` int(11) NOT NULL COMMENT '推薦的產品所在的分類ID',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0:關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品推薦資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_spec`
--

CREATE TABLE `product_spec` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `spec_code` varchar(50) NOT NULL COMMENT '規格代碼',
  `spec_main_id_1` int(11) NOT NULL COMMENT '規格主表ID1，一層規格使用',
  `spec_main_id_2` int(11) NOT NULL COMMENT '規格主表ID2，二層規格使用',
  `spec_detail_id_1` int(11) NOT NULL COMMENT '規格明細表ID1，二層規格使用',
  `spec_detail_id_2` int(11) NOT NULL COMMENT '規格明細表ID2，二層規格使用',
  `spec_detail_name_1` varchar(100) NOT NULL COMMENT '規格明細表名稱，一層名稱',
  `spec_detail_name_2` varchar(100) NOT NULL COMMENT '規格明細表名稱，二層名稱',
  `ori_price` decimal(19,4) NOT NULL COMMENT '原價',
  `sales_price` decimal(19,4) NOT NULL COMMENT '銷售價',
  `stock` mediumint(9) NOT NULL COMMENT '庫存',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品規格資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_spec_detail`
--

CREATE TABLE `product_spec_detail` (
  `id` int(11) NOT NULL,
  `spec_main_id` int(11) NOT NULL COMMENT '規格主表ID',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0: 關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品規格明細資料表，二層規格資料' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `product_spec_main`
--

CREATE TABLE `product_spec_main` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0:關閉、1啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品規格主要資料表，一層規格資料';

-- --------------------------------------------------------

--
-- 資料表結構 `product_spec_stock_logs`
--

CREATE TABLE `product_spec_stock_logs` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `product_spec_id` int(11) NOT NULL COMMENT '產品規格ID',
  `orders_id` int(11) NOT NULL COMMENT '訂單ID',
  `operator` varchar(1) NOT NULL COMMENT '運算子: +、-、=',
  `amount` mediumint(9) NOT NULL COMMENT '數量',
  `change_type` varchar(100) NOT NULL COMMENT '異動類型: product_edit: 產品編輯、orders_sales: 訂單銷售、orders_replenish: 訂單回補',
  `ip_address` varchar(15) NOT NULL COMMENT 'IP地址',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品規格庫存異動資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `product_step`
--

CREATE TABLE `product_step` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '名稱',
  `topic` varchar(100) NOT NULL COMMENT '標題',
  `is_fixed` tinyint(3) NOT NULL COMMENT '是否為固定:0:否、1:是',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序ID',
  `status` tinyint(3) NOT NULL COMMENT '狀態: 0: 關閉、1:啟用',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='產品步驟' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `product_step`
--

INSERT INTO `product_step` (`id`, `name`, `topic`, `is_fixed`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'product_info', '主要資訊', 1, 1, 1, 'mukidev', '2018-09-05 11:49:41', '2019-07-09 11:43:42'),
(2, 'product_picture', '圖片', 0, 2, 1, 'mukidev', '2018-09-05 11:50:46', '2019-07-10 09:46:12'),
(3, 'product_description', '產品描述', 0, 4, 0, 'mukidev', '2018-09-05 11:50:46', '0000-00-00 00:00:00'),
(4, 'product_spec', '規格價錢', 0, 5, 0, 'mukidev', '2018-09-05 11:50:46', '0000-00-00 00:00:00'),
(5, 'product_belong_category', '所在分類', 0, 6, 0, 'mukidev', '2018-09-05 11:50:46', '2019-07-10 14:26:35'),
(6, 'product_additional_purchase', '加購產品', 0, 7, 0, 'mukidev', '2018-09-05 11:50:46', '0000-00-00 00:00:00'),
(7, 'product_recommend', '推薦產品', 0, 8, 0, 'mukidev', '2018-09-05 11:50:46', '0000-00-00 00:00:00'),
(8, 'product_file', '檔案', 0, 3, 1, 'mukidev', '2019-12-26 11:45:53', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `quality_list`
--

CREATE TABLE `quality_list` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `meta_title` varchar(100) NOT NULL,
  `meta_description` varchar(200) NOT NULL,
  `meta_keyword` varchar(100) NOT NULL,
  `head` text NOT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `quality_list`
--

INSERT INTO `quality_list` (`id`, `title`, `content`, `meta_title`, `meta_description`, `meta_keyword`, `head`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'Design & Develop', '<p><img alt=\"\" height=\"352\" src=\"/plugin/ce1/ckfinder/userfiles/images/20211112182812.png\" width=\"528\"></p>\r\n\r\n<p><strong>Shou Long company</strong></p>\r\n\r\n<p>Shou Long company depends on nearly 30 years of technology and experience, from the product drawing, tooling design, tooling test, trial run, inspection, send samples, all processes has been completed in-house. Can greatly shorten the tooling design and development time, It average about *30 working days from the tooling development to complete the sample.<br>\r\n<br>\r\n*According to the difficulty of the tooling,30 working days as the average.</p>\r\n\r\n<p> </p>\r\n\r\n<p> </p>\r\n', '', '', '', '', 1, 1, 'mukidev', '2021-11-12 18:28:16', '0000-00-00 00:00:00'),
(4, ' Quality Control', '<p><strong>Shou Long Quality</strong></p>\r\n\r\n<p>In order to meet the strict quality requirements of customers, we have installed Rockwell hardness machine, Vickers hardness machine, salt spray test machine, load testing machine,mounting press,polishing machine,hydrogen embrittlement oven and other inspection equipment for customers to control the product quality of hardness,corrosion resistance and performance. In addition, we are also equipped KEYENCE automatic image measuring equipment, and many conveyor optical sorting machines to perform more accurate measurements to ensure that each size of the product meets customer requirements.</p>\r\n\r\n<p>.<img alt=\"\" height=\"289\" src=\"/plugin/ce1/ckfinder/userfiles/images/20211112182838.png\" width=\"528\"></p>\r\n\r\n<p> </p>\r\n\r\n<p><strong>Quality Control</strong></p>\r\n\r\n<p><strong>- KEYENCE Automatic Image Measuring Equipment<br>\r\n- Conveyor Optical Sorting Machine</strong></p>\r\n\r\n<p>-  Vickers Hardness Machine<br>\r\n-  Rockwell Hardness Machine<br>\r\n-  Load Testing Equipment<br>\r\n-  Salt Spray Test Machine<br>\r\n-  Vibration Screener Machine<br>\r\n-  Roller Screener Machine<br>\r\n-  Mounting Press<br>\r\n-  Hydrogen Embrittlement Oven</p>\r\n', '', '', '', '', 2, 1, 'mukidev', '2021-11-12 18:28:41', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `question_block`
--

CREATE TABLE `question_block` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL COMMENT 'FK: question_list',
  `block_type` varchar(100) NOT NULL COMMENT '區塊類型',
  `block_name` varchar(100) NOT NULL COMMENT '區塊名稱',
  `block_description` text NOT NULL COMMENT '區塊描述',
  `block_set` text NOT NULL COMMENT '區塊設定',
  `is_required` tinyint(4) NOT NULL COMMENT '是否必填',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態: 0=>隱藏, 1=>顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='問卷區塊資料' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `question_block`
--

INSERT INTO `question_block` (`id`, `question_id`, `block_type`, `block_name`, `block_description`, `block_set`, `is_required`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 'topic', '標題描述', '活用以下格式，開始蒐集市場資料吧！+', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(2, 1, 'text', '單行文字', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(3, 1, 'textarea', '多行文字', '', '', 0, 4, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(4, 1, 'radio', '單選題111', '', '', 0, 5, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(5, 1, 'checkbox', '多選題', '', '3', 0, 6, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(6, 1, 'select', '下拉選單', '', '', 0, 7, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(7, 1, 'itemsort', '項目排序', '', '', 0, 8, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(8, 1, 'slider', '數字滑桿', '', '', 0, 9, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(9, 1, 'star', '星級評分', '', '', 0, 10, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(10, 1, 'number', '數字框', '', '', 0, 11, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(11, 1, 'date', '日期', '', '', 0, 12, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(12, 1, 'time', '時間', '', '', 0, 13, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(13, 1, 'email', '電子郵件', '', '', 0, 14, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(14, 1, 'phone', '行動電話', '', '', 0, 15, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(15, 1, 'tel', '市內電話', '', '', 0, 16, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(16, 1, 'address', '地址', '', '', 0, 17, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(17, 1, 'url_link', '網址', '', '', 0, 18, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(18, 1, 'hr', '', '', '', 0, 19, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(19, 1, 'radio', '單選題-其他', '', '', 0, 20, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(20, 1, 'checkbox', '多選題-其他', '', '', 0, 21, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(21, 1, 'topic', '123', '123', '', 0, 1, 1, 'mukidev', '2020-06-08 17:28:47', '2020-06-08 17:29:45'),
(22, 2, 'topic', '123', '', '', 0, 1, 1, 'mukidev', '2020-10-22 09:52:51', '0000-00-00 00:00:00'),
(23, 2, 'radio', '123', '', '', 0, 2, 1, 'mukidev', '2020-10-22 09:52:51', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `question_block_item`
--

CREATE TABLE `question_block_item` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL COMMENT 'FK: question_list',
  `block_id` int(11) NOT NULL COMMENT 'FK: question_block',
  `item_content` varchar(300) NOT NULL COMMENT '項目內容',
  `item_min` varchar(100) NOT NULL COMMENT '項目最小值',
  `item_max` varchar(100) NOT NULL COMMENT '項目最大值',
  `item_unit` varchar(100) NOT NULL COMMENT '項目區間單位',
  `is_other` tinyint(4) NOT NULL COMMENT '是否為「其他」文字方塊',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態: 0=>隱藏, 1=>顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='問卷區塊項目' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `question_block_item`
--

INSERT INTO `question_block_item` (`id`, `question_id`, `block_id`, `item_content`, `item_min`, `item_max`, `item_unit`, `is_other`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 1, 4, '單選題1', '', '', '', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(2, 1, 4, '單選題2', '', '', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(3, 1, 4, '單選題3', '', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(4, 1, 5, '多選題1', '', '', '', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(5, 1, 5, '多選題2', '', '', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(6, 1, 5, '多選題3', '', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(7, 1, 5, '多選題4', '', '', '', 0, 4, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(8, 1, 5, '多選題5', '', '', '', 0, 5, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(9, 1, 6, '下拉選單1', '', '', '', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(10, 1, 6, '下拉選單2', '', '', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(11, 1, 6, '下拉選單3', '', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(12, 1, 6, '下拉選單4', '', '', '', 0, 4, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(13, 1, 7, '項目排序1', '', '', '', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(14, 1, 7, '項目排序2', '', '', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(15, 1, 7, '項目排序3', '', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(16, 1, 7, '項目排序4', '', '', '', 0, 4, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(17, 1, 8, '', '0', '100', '10', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(18, 1, 9, '', '1', '5', '1', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(19, 1, 10, '', '1', '10', '公尺', 0, 1, -2, 'mukidev', '2020-04-29 16:56:56', '0000-00-00 00:00:00'),
(20, 1, 19, '', '', '', '', 1, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(21, 1, 19, '單選題-其他1', '', '', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(22, 1, 19, '單選題-其他2', '', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(23, 1, 19, '單選題-其他3', '', '', '', 0, 4, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(24, 1, 19, '單選題-其他4', '', '', '', 0, 5, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(25, 1, 20, '', '', '', '', 1, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(26, 1, 20, '多選題-其他1', '', '', '', 0, 2, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(27, 1, 20, '多選題-其他2', '', '', '', 0, 3, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(28, 1, 20, '多選題-其他3', '', '', '', 0, 4, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(29, 1, 20, '多選題-其他4', '', '', '', 0, 5, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-08 17:29:45'),
(30, 1, 10, '', '1', '10', '公尺', 0, 1, -2, 'mukidev', '2020-06-08 17:28:47', '0000-00-00 00:00:00'),
(31, 1, 10, '', '1', '10', '公尺', 0, 1, 1, 'mukidev', '2020-06-08 17:29:45', '0000-00-00 00:00:00'),
(32, 2, 23, '123', '', '', '', 0, 1, 1, 'mukidev', '2020-10-22 09:52:51', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `question_block_related`
--

CREATE TABLE `question_block_related` (
  `question_id` int(11) NOT NULL,
  `block_id` int(11) NOT NULL,
  `block_item_id` int(11) NOT NULL,
  `related_list` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='問卷區塊關聯' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `question_block_related`
--

INSERT INTO `question_block_related` (`question_id`, `block_id`, `block_item_id`, `related_list`) VALUES
(1, 4, 1, '18');

-- --------------------------------------------------------

--
-- 資料表結構 `question_list`
--

CREATE TABLE `question_list` (
  `id` int(11) NOT NULL,
  `topic` varchar(100) NOT NULL COMMENT '問卷名稱',
  `description` varchar(500) NOT NULL COMMENT '問卷描述',
  `start_date` datetime NOT NULL COMMENT '開始時間',
  `end_date` datetime NOT NULL COMMENT '結束時間',
  `is_serial_number` tinyint(4) NOT NULL COMMENT '是否顯示題號',
  `pic` varchar(100) NOT NULL COMMENT '圖片',
  `terms_content` text COMMENT '條款文字',
  `thanks_content` text COMMENT '感謝文字',
  `clicked_count` float(11,0) NOT NULL DEFAULT '0' COMMENT '點擊數',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態: 0=>隱藏, 1=>顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='問卷資料' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `question_list`
--

INSERT INTO `question_list` (`id`, `topic`, `description`, `start_date`, `end_date`, `is_serial_number`, `pic`, `terms_content`, `thanks_content`, `clicked_count`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '問卷範例', '', '2020-04-29 00:00:00', '2020-09-26 00:00:00', 1, 'question_20200429165656231123.jpg', '', '', 0, 1, 1, 'mukidev', '2020-04-29 16:56:56', '2020-06-19 16:37:01'),
(2, '123', '', '2020-10-22 00:00:00', '2020-10-22 00:00:00', 1, 'question_20201022095251819335.png', '', '', 0, 2, 1, 'mukidev', '2020-10-22 09:52:51', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `question_reply`
--

CREATE TABLE `question_reply` (
  `id` int(11) NOT NULL,
  `serial_number` varchar(100) NOT NULL COMMENT '回覆流水號',
  `member_id` int(11) NOT NULL DEFAULT '0' COMMENT 'FK: question_reply_related',
  `question_id` int(11) NOT NULL COMMENT 'FK: question_list',
  `question_block_id` int(11) NOT NULL COMMENT 'FK: question_block',
  `question_block_item_id` int(11) NOT NULL COMMENT 'FK: question_block_item',
  `block_type` varchar(100) NOT NULL COMMENT '區塊類型',
  `question` varchar(100) NOT NULL COMMENT '問題',
  `answer` text NOT NULL COMMENT '回覆',
  `status` tinyint(4) NOT NULL COMMENT '狀態: 0=>隱藏, 1=>顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='問卷回覆資料' ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `question_reply_related`
--

CREATE TABLE `question_reply_related` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL DEFAULT '0' COMMENT 'FK: member_list',
  `question_id` int(11) NOT NULL COMMENT 'FK: question_list',
  `is_instead` tinyint(4) NOT NULL DEFAULT '0' COMMENT '是否代填',
  `instead_id` int(11) NOT NULL DEFAULT '0' COMMENT '代填對象 ID',
  `member_name` varchar(200) NOT NULL COMMENT '會員名稱',
  `email` varchar(200) NOT NULL COMMENT '會員E-mail',
  `status` tinyint(4) NOT NULL COMMENT '狀態: 0=>隱藏, 1=>顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ROW_FORMAT=COMPACT;

-- --------------------------------------------------------

--
-- 資料表結構 `recommend_list`
--

CREATE TABLE `recommend_list` (
  `id` int(11) NOT NULL,
  `title` varchar(50) NOT NULL,
  `url_link` varchar(200) NOT NULL,
  `pic` varchar(50) NOT NULL,
  `brief_introduction` varchar(200) NOT NULL,
  `is_open_another` tinyint(3) DEFAULT '0',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(4) NOT NULL COMMENT '狀態:0隱藏1:顯示',
  `modifier` varchar(30) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `recommend_list`
--

INSERT INTO `recommend_list` (`id`, `title`, `url_link`, `pic`, `brief_introduction`, `is_open_another`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'RETAINING RINGS', 'https://www.google.com/maps?q=彰化縣鹿港鎮民權路115號&hl=zh-TW&ie=UTF8&sll=23.48575,119.49965&sspn=8.608407,16.907959&hnear=505台灣彰化縣鹿港鎮民權路115號&t=m&z=17', 'recommend_20211020155336950755.png', 'Constant Innovation And Reserch To Become A Market Leader', 1, 1, 1, 'mukidev', '2021-10-20 09:16:42', '2021-10-20 15:53:36'),
(2, 'RETAINING RINGS', '', 'recommend_20211020155356514876.png', 'Constant Innovation And Reserch To Become A Market Leader', 0, 2, 1, 'mukidev', '2021-10-20 09:16:42', '2021-10-20 15:53:56'),
(3, 'RETAINING RINGS', '', 'recommend_20211020155409571292.png', 'Constant Innovation And Reserch To Become A Market Leader', 0, 3, 1, 'mukidev', '2021-10-20 09:16:42', '2021-10-20 15:54:09');

-- --------------------------------------------------------

--
-- 資料表結構 `sending_list`
--

CREATE TABLE `sending_list` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '程式名稱',
  `topic` varchar(30) NOT NULL COMMENT '標題',
  `subject` varchar(100) NOT NULL COMMENT '信件主旨',
  `content` text NOT NULL COMMENT '信件內容',
  `greetings` varchar(300) NOT NULL COMMENT '問候語',
  `blessings` varchar(300) NOT NULL COMMENT '祝福語',
  `admin_email` text NOT NULL COMMENT '管理者E-mail',
  `view_url` varchar(100) NOT NULL COMMENT '畫面位置',
  `memo` text COMMENT '發送時機備註',
  `status` tinytext NOT NULL COMMENT '狀態0:隱藏1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='通知信列表';

--
-- 傾印資料表的資料 `sending_list`
--

INSERT INTO `sending_list` (`id`, `name`, `topic`, `subject`, `content`, `greetings`, `blessings`, `admin_email`, `view_url`, `memo`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'contact_us_notice', '聯絡我們通知信', '【[service_name]】留言成功通知', '[service_name]已於[create_time]收到您的留言：\r\n', '親愛的[name]您好：', '客服人員將盡快回覆您的訊息，感謝您的支持。', '', 'contact_common_mail.html', '送出留言即時發出', '1', 'mukidev', '2019-12-11 15:17:12', '2019-12-16 16:33:16'),
(2, 'send_contact_reply', '聯絡我們回覆通知信', '[service_name]回覆通知', '[service_name]管理人員已於[create_time]回覆您的留言：', '親愛的[name]您好：', '感謝您對[service_name]的支持。', '', 'contact_common_mail.html', '送出回覆即時發出', '1', 'mukidev', '2019-12-11 15:34:53', '2019-12-16 16:35:58'),
(3, 'member_register_notice', '會員註冊通知信', '[service_name]會員註冊通知', '您已成功加入[service_name]，成為我們的會員\r\n\r\n如想成為賣家銷售產品，可至會員中心申請成為賣家\r\n\r\n歡迎立即登入[member_login_link]，開始使用我們的服務！', '親愛的[account]您好：', '', '', 'member_common_mail.html', '會員註冊完成時，即時發送', '1', 'mukidev', '2019-12-11 15:40:32', '2019-12-16 11:29:23'),
(4, 'member_forget_password_notice', '會員忘記密碼通知信', '[service_name]會員忘記密碼通知', '[service_name]收到您的忘記密碼通知\r\n請於申請後30分鐘內點擊網址輸入您的新密碼\r\n[forget_password_link]\r\n\r\n若您未申請忘記密碼的服務，請忽略此信，使用原本的密碼登入即可', '親愛的[account]您好：', '感謝您繼續使用我們的服務。', '', 'member_common_mail.html', '會員前台申請忘記密碼時', '1', 'mukidev', '2019-12-11 15:43:34', '2019-12-16 11:29:30'),
(5, 'orders_create_notice', '訂單成立通知信', '[service_name]訂單[orders_number]成立通知', '[service_name]已收到您的訂單，系統將通知賣家準備出貨\r\n\r\n您的訂單編號為：[orders_number]\r\n您可以登入[member_login_link]，查詢訂單的最新進度', '親愛的[account]您好：', '', '', 'orders_create_mail.html', 'to 會員\r\n訂單完成付款時發送', '1', 'mukidev', '2019-12-16 11:27:01', '2019-12-16 13:06:40'),
(6, 'orders_finish_notice', '訂單完成通知信', '[service_name]訂單[orders_number]完成通知', '訂單[orders_number]已完成交易，感謝您對[service_name]的支持\r\n您可以登入[member_login_link]，查詢訂單的最新進度', '親愛的[account]您好：', '', '', 'orders_common_mail.html', 'to 會員/店家\r\n訂單狀態為已完成時', '1', 'mukidev', '2019-12-16 11:34:17', '2019-12-16 12:32:07'),
(7, 'orders_cancel_notice', '訂單取消通知信', '[service_name]訂單取消通知', '[name]已於[create_time]取消訂單[orders_number]\r\n\r\n詳細內容，可以登入[member_login_link]查詢', '親愛的[account]您好：', '', '', 'orders_common_mail.html', 'to 會員/店家\r\n賣家/買家人員取消訂單，同時發送信件', '1', 'mukidev', '2019-12-16 11:39:27', '2019-12-16 12:32:31'),
(8, 'orders_shipping_notice', '訂單出貨通知信', '[service_name]訂單[orders_number]出貨通知', '您的訂單[orders_number]已於[create_time]出貨\r\n\r\n您可以登入[member_login_link]，查看訂單的明細', '親愛的[account]您好：', '', '', 'orders_common_mail.html', 'to 會員\r\n賣家出貨訂單時', '1', 'mukidev', '2019-12-16 11:46:13', '2019-12-16 12:32:58');

-- --------------------------------------------------------

--
-- 資料表結構 `seo`
--

CREATE TABLE `seo` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '名稱',
  `url` varchar(255) NOT NULL COMMENT 'url',
  `title` varchar(100) NOT NULL COMMENT 'seo標題',
  `keyword` varchar(100) NOT NULL COMMENT 'seo關鍵字',
  `desc` varchar(255) NOT NULL COMMENT 'seo描述',
  `analysis_code` text NOT NULL COMMENT 'seo分析代碼',
  `body_content` text NOT NULL COMMENT 'seo body區塊',
  `status` tinyint(1) NOT NULL COMMENT '狀態:0:關閉1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='SEO資料表' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `seo`
--

INSERT INTO `seo` (`id`, `name`, `url`, `title`, `keyword`, `desc`, `analysis_code`, `body_content`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(3, '範例', 'website/news/1', '', '', '', '', '', 0, 'mukidiv', '2017-09-15 12:23:15', '2018-06-13 14:52:42'),
(4, '123', 'http://corp-dev.muki001.com/', '123', '123', '13', '123', '123', 1, 'admin', '2020-10-19 15:29:36', '2020-10-19 15:30:20');

-- --------------------------------------------------------

--
-- 資料表結構 `shopping_cart`
--

CREATE TABLE `shopping_cart` (
  `cart_code` varchar(32) NOT NULL COMMENT '購物車代碼',
  `member_id` int(11) NOT NULL COMMENT '會員ID',
  `product_category_id` int(11) NOT NULL COMMENT '產品分類ID',
  `product_id` int(11) NOT NULL COMMENT '產品ID',
  `product_spec_id` int(11) NOT NULL COMMENT '產品規格ID',
  `amount` mediumint(9) NOT NULL COMMENT '數量',
  `ip_address` varchar(15) NOT NULL COMMENT 'IP地址',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modify_time` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE CURRENT_TIMESTAMP COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='購物車資料表';

-- --------------------------------------------------------

--
-- 資料表結構 `system_conf`
--

CREATE TABLE `system_conf` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL COMMENT '編號',
  `instructions` text NOT NULL COMMENT '說明',
  `data_type` varchar(20) NOT NULL COMMENT '資料類型:text: 純文字、json: json格式',
  `content` text NOT NULL COMMENT '內容'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系統資訊' ROW_FORMAT=COMPACT;

--
-- 傾印資料表的資料 `system_conf`
--

INSERT INTO `system_conf` (`id`, `code`, `instructions`, `data_type`, `content`) VALUES
(1, 'LOGO', '後台Logo', 'text', 'website_logo_20220205183316915913.png'),
(2, 'SEO_DATA', 'SEO資料', 'json', '{\"title\":\"言青行銷 專精於網路行銷的公司 為客戶量身規劃網路行銷策略 掌握客戶搜尋意圖 使您的企業更上一層樓\",\"keyword\":\"網頁行銷,SEO規劃\",\"desc\":\"我們是專精於網路行銷的公司，提供客戶量身規劃網路行銷策略、 掌握客戶搜尋意圖、協助客戶品牌及產品曝光，為您快速佈局網路行銷渠道。我們的服務包含網站建置：全方位網站流量成長策略；搜尋引擎優化(SEO)：深入分析您的目標客群；廣告投放：擬定策略，提升成效；社群行銷：提高品牌認知度。\",\"analysis_code\":\"\",\"body_content\":\"\",\"og_image\":\"og_image_20220423152208190673.png\",\"modify_time\":\"2022-04-23 15:22:08\",\"modifier\":\"admin\"}'),
(3, 'WEBSITE_INFO', '網站資訊', 'json', '{\"service_name\":\"日商小金井\",\"service_address\":\"台北市中正區忠孝東路二段88號16樓\",\"service_tel\":\"02-2393-2717\",\"service_fax\":\"02-2393-2719\",\"service_email\":\"twkoganei@koganei-td.com.tw\",\"modify_time\":\"2018-08-22 10:12:35\",\"modifier\":\"mukidev\"}'),
(4, 'RECEIVING_INFO', '網站管理員信件資訊', 'json', '{\"inquiry_car\":\"ycb2bseo@gmail.com\",\"contact_us_notice\":\"ycb2bseo@gmail.com\",\"modify_time\":\"2021-12-24 19:50:47\",\"modifier\":\"admin\"}'),
(5, 'PRODUCT_INFO', '產品資訊', 'json', '{\"category_max_level\":\"2\",\"description_max_num\":\"3\",\"spec_allow_data\":[\"0\",\"1\",\"2\"],\"temperature_level_status\":0,\"modify_time\":\"2021-10-07 12:01:13\",\"modifier\":\"mukidev\"}'),
(6, 'COIN_INFO', '紅利資訊', 'json', '{\"coin_ratio\":\"1\",\"is_produce_coin\":\"1\",\"effect_day\":\"10\",\"effective_type\":\"1\",\"settlement_date\":\"12-31\",\"deadline_extended\":\"30\",\"modify_time\":\"2020-01-08 14:43:57\",\"modifier\":\"mukidev\"}'),
(7, 'ORDERS_INFO', '訂單資訊', 'json', '{\"check_checkout_status\":\"1\",\"modify_time\":\"2019-08-20 16:38:05\",\"modifier\":\"mukidev\"}'),
(8, 'MOBILE_LOGO', '前台手機版Logo', 'text', 'mobile_logo_20211004121234889923.jpg'),
(9, 'WEB_LOGO', '前台電腦版Logo', 'text', 'web_logo_20211004121234977789.jpg'),
(10, 'FAVICON', 'Favicon', 'text', 'favicon_20211004121234188906.jpg'),
(11, 'CONNECTION_INFO', '聯絡資訊', 'json', '{\"bank_name_code\":\"\",\"bank_account\":\"\",\"freight\":\"0\",\"money_full\":\"0\",\"selling_price\":\"1.5\",\"dealer_fold\":\"75\",\"connection_email\":\"hdjew9@gmail.com\",\"connection_tel\":\"02-25133442\",\"fax\":\"02-27000543\",\"address\":\"台北基隆路二段151之六號2樓\",\"facebook\":\"https:\\/\\/www.facebook.com\\/profile.php?id=100074879902800\",\"line\":\"https:\\/\\/www.youtube.com\\/\",\"twitter\":\"https:\\/\\/www.youtube.com\\/\",\"modify_time\":\"2022-01-04 10:46:24\",\"modifier\":\"admin\"}');

-- --------------------------------------------------------

--
-- 資料表結構 `tech_block`
--

CREATE TABLE `tech_block` (
  `id` int(11) NOT NULL,
  `tech_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `pic_pc` varchar(100) NOT NULL COMMENT '圖片_pc版',
  `list_show` tinyint(3) NOT NULL COMMENT '列表顯示: 0:否、1:是',
  `brief_introduction` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `iframe_code` text NOT NULL COMMENT '內嵌框架程式碼',
  `ref_url` varchar(100) DEFAULT NULL COMMENT '外部連結',
  `meta_title` varchar(100) NOT NULL,
  `meta_description` varchar(200) NOT NULL,
  `meta_keyword` varchar(100) NOT NULL,
  `head` text NOT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `tech_block`
--

INSERT INTO `tech_block` (`id`, `tech_id`, `title`, `pic_pc`, `list_show`, `brief_introduction`, `content`, `iframe_code`, `ref_url`, `meta_title`, `meta_description`, `meta_keyword`, `head`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(26, 23, '還在用一頁式網站？', 'website_tech_202203171351546567.jpg', 1, '臉書搭配一頁式廣告不建議再使用！<br> 否則...', '到處可見一頁式廣告詐騙多的政府宣導<br />\r\n官網需要讓客戶信任，<br />\r\n臉書搭配一頁式廣告不建議再使用！<br />\r\n「一頁式廣告」詐騙業者遍及臉書或其他社群媒體，<br />\r\n有不肖業者盜用Logo、產品圖片、盜用名人照片並P圖，<br />\r\n常有誤導消費者之嫌，且常有售後不理讓消費者求償無門的狀況。<br />\r\n因此長久經營官方網站及網域並慎選商譽良好的電子商務平臺非常重要，<br />\r\n讓客戶能非常放心地與我們聯絡及購買！', '', 'https://www.instagram.com/p/CbEnqapOO_9/?utm_source=ig_web_copy_link', '', '', '', '', 2, 1, 'admin', '2022-03-17 13:51:54', '2022-03-17 14:49:22'),
(27, 23, 'Google在地商家', 'website_tech_202203171452559142.jpg', 1, '利用豐富的商家檔案吸引客戶<br>讓客戶在搜尋結果及google地圖中找到您', '利用豐富的商家檔案吸引客戶<br />\r\n讓客戶在搜尋結果及google地圖中找到您，<br />\r\n提高曝光度及客戶詢問度！<br />\r\n手<br />\r\n隨著手機及google地圖的使用者不斷增加，<br />\r\n有許多客戶透過地圖的搜尋找到合作廠商。<br />\r\n一方面使用者期盼與鄰近廠商配合，另一方面也能看到廠商的評價分數。<br />\r\n因此不管是各行各業，Google在地商家都佔了很重要的角色！', '', 'https://www.instagram.com/p/Ca3KF0Jr-DA/?utm_source=ig_web_copy_link', '', '', '', '', 1, 1, 'admin', '2022-03-17 14:52:55', '2022-03-17 15:36:54'),
(28, 23, '關鍵字廣告', 'website_tech_202203171453565136.jpg', 1, '讓廣告出現在Google搜尋頁 將廣告精準投放給目標客戶， 用小錢也能滾出大成效！', '讓廣告出現在Google搜尋頁<br>\r\n將廣告精準投放給目標客戶，<br>\r\n用小錢也能滾出大成效！<br>\r\n很多客戶的既定印象是廣告非常燒錢，<br>\r\n但其實用對的方式，不用每個月上萬塊也能做出好的成效。<br>\r\n客戶主動搜尋，廣告「被動曝光」，<br>\r\n廣告的精準度是一個很大的關鍵！<br>\r\n也因為客戶有需求的主動搜尋，購買機率大增！', '', '', '', '', '', '', 3, 1, 'admin', '2022-03-17 14:53:56', '0000-00-00 00:00:00'),
(29, 23, '投資網路行銷', 'website_tech_202203171455028489.jpg', 1, '投資以獲利為主要目標 投資網路行銷就像是24小時的業務員 幫您超越競爭對手，取得客戶訂單！', '投資以獲利為主要目標<br>\r\n投資網路行銷就像是24小時的業務員<br>\r\n幫您超越競爭對手，取得客戶訂單！<br>\r\n<br>\r\n有客戶提到他們是行業中品質及專業頂尖的廠商，<br>\r\n但因為前幾年固守舊有的實體行銷方式而忽略了網路行銷，<br>\r\n等到發現競爭對手壯大時已經流失了許多客戶。<br>\r\n但何時開始都不嫌晚，<br>\r\n網路行銷帶來的商業利益非常大，絕對是一筆值得的投資！', '', 'https://www.instagram.com/p/CayRXJjM5KA/?utm_source=ig_web_copy_link', '', '', '', '', 4, 1, 'admin', '2022-03-17 14:55:02', '0000-00-00 00:00:00'),
(30, 23, '優化使用者體驗', 'website_tech_202203171455423111.jpg', 1, '如何優化網站效能？ <br>載入時間超過 3 秒，53% 的使用者會離開網站', '如何優化網站效能？<br>\r\n載入時間超過 3 秒，53% 的使用者會離開網站<br>\r\n<br>\r\n網站載入速度一定要越快越好，<br>\r\n千萬別高估使用者的耐心。<br>\r\n製作網站需優先考量行動版使用體驗，<br>\r\n但該如何優化呢？<br>\r\n讓我們來幫您製作網站使用體驗核心指標報告吧！', '', 'https://www.instagram.com/p/Cavr2dttXKK/?utm_source=ig_web_copy_link', '', '', '', '', 5, 1, 'admin', '2022-03-17 14:55:42', '0000-00-00 00:00:00'),
(31, 23, '打造SEO文案', 'website_tech_202203171456216203.jpg', 1, '掌握使用者搜尋意圖 ! 官方網站內容優化， 拆解使用者希望獲得什麼樣的資訊！', '掌握使用者搜尋意圖 !<br>\r\n官方網站內容優化，<br>\r\n拆解使用者希望獲得什麼樣的資訊！<br>\r\n<br>\r\nGoogle 不斷優化演算法，<br>\r\n就是為了更好的掌握使用者搜尋意圖，<br>\r\n提供更符合使用者期待的資訊。<br>\r\n因此我們必須了解使用者想知道的資訊，<br>\r\n以及為了精準獲得資訊而使用哪些關鍵字進行搜尋。', '', 'https://www.instagram.com/p/CauMmQPsR9a/?utm_source=ig_web_copy_link', '', '', '', '', 6, 1, 'admin', '2022-03-17 14:56:21', '0000-00-00 00:00:00'),
(32, 23, '為什麼要做官網？', 'website_tech_202203171457115388.jpg', 1, '掌握消費者行為=掌握了流量密碼！', '這是很多客戶問到的問題：<br>\r\n▸讓全世界的客戶透過搜尋24小時都能找到你<br>\r\n▸做好官網自然流量不用再支付昂貴的廣告費<br>\r\n▸擁有網站的自主權<br>\r\n▸累使用者及針對數據分析<br>\r\n<br>\r\n掌握消費者行為=掌握了流量密碼！<br>\r\n認真經營官方網站，<br>\r\n才是長遠永續經營的做法！', '', 'https://www.instagram.com/p/CasFcUbMNBr/?utm_source=ig_web_copy_link', '', '', '', '', 7, 1, 'admin', '2022-03-17 14:57:11', '0000-00-00 00:00:00'),
(33, 23, '請不要放棄網路行銷', 'website_tech_202203171457511159.jpg', 1, '網路行銷還有成長空間， 只要找對網路行銷公司， 為您用心經營必定為您帶來成效！', '網路行銷還有成長空間，<br>\r\n只要找對網路行銷公司，<br>\r\n為您用心經營必定為您帶來成效！<br>\r\n<br>\r\n遇到一些客戶提到之前做的網路行銷都沒有效果，<br>\r\n別再拿自己的廣告預算開玩笑了！<br>\r\n花時間調整網站內容才是最重要的，<br>\r\n交給專業且擁有多種網路行銷操作經驗的我們吧！', '', 'https://www.instagram.com/p/Caq9exZLK-b/?utm_source=ig_web_copy_link', '', '', '', '', 8, 1, 'admin', '2022-03-17 14:57:51', '0000-00-00 00:00:00'),
(34, 23, '個人品牌經營', 'website_tech_202203171501217300.jpg', 1, '個人品牌已成為時代趨勢', '我從沒有想過要換手機號碼！<br>\r\n不逃避問或題虧欠他人，<br>\r\n維持良好的人際關係！<br>\r\n大S電話沒換梗不斷蔓延，<br>\r\n怕自己的朋友或者是客戶找不到所以從來不換電話號碼，<br>\r\n而且更換手機號碼就會面臨許多帳號資料重設等問題。<br>\r\n會想換手機可能是想躲避騷擾、只能逼著經常換號碼。<br>\r\n也可能是想逃避問題或逃避債務，這樣的人就完全不值得信賴了！', '', 'https://www.instagram.com/p/Ca_o7BEOq09/?utm_source=ig_web_copy_link', '', '', '', '', 9, 1, 'admin', '2022-03-17 15:01:22', '0000-00-00 00:00:00'),
(35, 24, '限時免費90分鐘SEO顧問服務', '', 1, '限時免費90分鐘SEO顧問服務', '&nbsp;', '&lt;iframe src=\"https://www.facebook.com/plugins/post.php?href=https://www.facebook.com/ycseob2b/posts/395933762052002&show_text=true&width=500\" width=\"500\" height=\"594\" style=\"border:none;overflow:hidden\" scrolling=\"no\" frameborder=\"0\" allowfullscreen=\"true\" allow=\"autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share\"&gt;&lt;/iframe&gt;', '', '', '', '', '', 10, 1, 'admin', '2022-03-23 00:55:46', '0000-00-00 00:00:00'),
(36, 24, '你還在使用Meta Keyword?', '', 1, '你還在使用Meta Keyword?', '&nbsp;', '&lt;iframe src=\"https://www.facebook.com/plugins/post.php?href=https://www.facebook.com/ycseob2b/posts/393558352289543&show_text=true&width=500\" width=\"500\" height=\"747\" style=\"border:none;overflow:hidden\" scrolling=\"no\" frameborder=\"0\" allowfullscreen=\"true\" allow=\"autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share\"&gt;&lt;/iframe&gt;', '', '', '', '', '', 11, 1, 'admin', '2022-03-23 00:56:14', '2022-03-23 15:34:37'),
(37, 24, '使用者搜尋意圖', '', 1, '', '&nbsp;', '&lt;iframe src=\"https://www.facebook.com/plugins/post.php?href=https://www.facebook.com/ycseob2b/posts/380692956909416&show_text=true&width=500\" width=\"500\" height=\"442\" style=\"border:none;overflow:hidden\" scrolling=\"no\" frameborder=\"0\" allowfullscreen=\"true\" allow=\"autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share\"&gt;&lt;/iframe&gt;', '', '', '', '', '', 12, 1, 'admin', '2022-03-23 15:36:34', '2022-03-23 15:37:09'),
(38, 24, '為什麼網路行銷沒有效？', '', 1, '', '&nbsp;', '&lt;iframe src=\"https://www.facebook.com/plugins/post.php?href=https://www.facebook.com/ycseob2b/posts/371602271151818&show_text=true&width=500\" width=\"500\" height=\"594\" style=\"border:none;overflow:hidden\" scrolling=\"no\" frameborder=\"0\" allowfullscreen=\"true\" allow=\"autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share\"&gt;&lt;/iframe&gt;', '', '', '', '', '', 13, 1, 'admin', '2022-03-23 15:38:06', '0000-00-00 00:00:00'),
(40, 24, '品質分數優化', '', 1, '', '&nbsp;', '&lt;iframe src=\"https://www.facebook.com/plugins/post.php?href=https://www.facebook.com/ycseob2b/photos/a.291958965782816/366094171702628/&show_text=true&width=500\" width=\"500\" height=\"574\" style=\"border:none;overflow:hidden\" scrolling=\"no\" frameborder=\"0\" allowfullscreen=\"true\" allow=\"autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share\"&gt;&lt;/iframe&gt;', '', '', '', '', '', 14, 1, 'admin', '2022-03-23 15:39:11', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `tech_list`
--

CREATE TABLE `tech_list` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `pic_pc` varchar(100) DEFAULT NULL COMMENT '圖片_pc版',
  `list_show` tinyint(3) NOT NULL COMMENT '列表顯示: 0:否、1:是',
  `brief_introduction` varchar(200) NOT NULL,
  `content_status` tinyint(3) NOT NULL COMMENT '內容狀態 0:隱藏 1:顯示	',
  `block_status` tinyint(3) NOT NULL COMMENT '區塊狀態 0:隱藏 1:顯示	',
  `content` text NOT NULL,
  `meta_title` varchar(100) NOT NULL,
  `meta_description` varchar(200) NOT NULL,
  `meta_keyword` varchar(100) NOT NULL,
  `head` text NOT NULL,
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `tech_list`
--

INSERT INTO `tech_list` (`id`, `title`, `pic_pc`, `list_show`, `brief_introduction`, `content_status`, `block_status`, `content`, `meta_title`, `meta_description`, `meta_keyword`, `head`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, 'SEO搜尋引擎優化顧問服務', NULL, 1, '', 1, 0, '<p><img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 想知道您的網站有什麼問題嗎？<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 修正官網問題！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 逐步提升曝光及訂單！<br />\r\n<img alt=\"📢\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t39/1/16/1f4e2.png\" width=\"16\" /> 限時免費90分鐘SEO顧問服務<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 依據產業性質與商業模式<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 幫助你的網站擁有良好成效！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 想知道您的網站有什麼問題嗎？<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 修正官網問題！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 逐步提升曝光及訂單！<br />\r\n<img alt=\"📢\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t39/1/16/1f4e2.png\" width=\"16\" /> 限時免費90分鐘SEO顧問服務<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 依據產業性質與商業模式<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 幫助你的網站擁有良好成效！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 想知道您的網站有什麼問題嗎？<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 修正官網問題！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 逐步提升曝光及訂單！<br />\r\n<img alt=\"📢\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t39/1/16/1f4e2.png\" width=\"16\" /> 限時免費90分鐘SEO顧問服務<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 依據產業性質與商業模式<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 幫助你的網站擁有良好成效！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 想知道您的網站有什麼問題嗎？<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 修正官網問題！<br />\r\n<img alt=\"👉\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t51/1/16/1f449.png\" width=\"16\" /> 逐步提升曝光及訂單！<br />\r\n<img alt=\"📢\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/t39/1/16/1f4e2.png\" width=\"16\" /> 限時免費90分鐘SEO顧問服務<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 依據產業性質與商業模式<br />\r\n<img alt=\"🚩\" height=\"16\" referrerpolicy=\"origin-when-cross-origin\" src=\"https://static.xx.fbcdn.net/images/emoji.php/v9/tc6/1/16/1f6a9.png\" width=\"16\" /> 幫助你的網站擁有良好成效！</p>\r\n', '', '', '', '', 1, 0, 'admin', '2021-11-12 18:23:46', '2022-02-08 00:50:35'),
(23, '部落格', '', 1, '', 0, 1, '', '', '', '', '', 2, 1, 'admin', '2022-03-17 11:11:30', '0000-00-00 00:00:00'),
(24, '臉書社群', '', 1, '', 0, 1, '&nbsp;', '', '', '', '', 3, 1, 'admin', '2022-03-23 00:54:06', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- 資料表結構 `trade_category`
--

CREATE TABLE `trade_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類名稱',
  `sort_id` mediumint(9) NOT NULL COMMENT '順序',
  `status` tinyint(1) NOT NULL COMMENT '狀態 0:隱藏  1:顯示',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 傾印資料表的資料 `trade_category`
--

INSERT INTO `trade_category` (`id`, `category_name`, `sort_id`, `status`, `modifier`, `create_time`, `modify_time`) VALUES
(1, '特種行業', 2, -2, 'mukidev', '2021-10-13 16:42:19', '0000-00-00 00:00:00'),
(2, '特種行業 先不要', 1, -2, 'mukidev', '2021-10-15 14:53:04', '0000-00-00 00:00:00'),
(3, '', 3, -2, 'mukidev', '2021-10-15 15:19:52', '0000-00-00 00:00:00'),
(4, 'd', 3, -2, 'mukidev', '2021-10-15 19:41:09', '0000-00-00 00:00:00'),
(5, '傳統產業', 1, 1, 'mukidev', '2021-10-15 20:33:03', '0000-00-00 00:00:00');

--
-- 已傾印資料表的索引
--

--
-- 資料表索引 `admin_auth`
--
ALTER TABLE `admin_auth`
  ADD PRIMARY KEY (`admin_user_id`,`menu_sub_id`),
  ADD KEY `ms_id` (`menu_sub_id`);

--
-- 資料表索引 `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id_index` (`user_id`);

--
-- 資料表索引 `admin_user`
--
ALTER TABLE `admin_user`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `banner_list`
--
ALTER TABLE `banner_list`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `banner_video`
--
ALTER TABLE `banner_video`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `catalog_list`
--
ALTER TABLE `catalog_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `chat_detail`
--
ALTER TABLE `chat_detail`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `dialog_id` (`chat_id`) USING BTREE;

--
-- 資料表索引 `chat_list`
--
ALTER TABLE `chat_list`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `ask_database_id` (`ask_database_id`) USING BTREE,
  ADD KEY `ask_database_name` (`ask_database_name`) USING BTREE,
  ADD KEY `reply_database_id` (`reply_database_id`) USING BTREE,
  ADD KEY `reply_database_name` (`reply_database_name`) USING BTREE;

--
-- 資料表索引 `coin_auto`
--
ALTER TABLE `coin_auto`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `coin_rules`
--
ALTER TABLE `coin_rules`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `company_list`
--
ALTER TABLE `company_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `connection_category`
--
ALTER TABLE `connection_category`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `connection_file`
--
ALTER TABLE `connection_file`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `connection_list`
--
ALTER TABLE `connection_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `contact_category`
--
ALTER TABLE `contact_category`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `contact_logs`
--
ALTER TABLE `contact_logs`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `contact_id` (`contact_id`) USING BTREE;

--
-- 資料表索引 `coordinate_category`
--
ALTER TABLE `coordinate_category`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `coordinate_list`
--
ALTER TABLE `coordinate_list`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `category_id` (`category_id`) USING BTREE;

--
-- 資料表索引 `coupon`
--
ALTER TABLE `coupon`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `coupon_send_list`
--
ALTER TABLE `coupon_send_list`
  ADD PRIMARY KEY (`coupon_id`,`member_id`),
  ADD KEY `member_id` (`member_id`);

--
-- 資料表索引 `freight_class_interval`
--
ALTER TABLE `freight_class_interval`
  ADD PRIMARY KEY (`id`),
  ADD KEY `freight_location_id` (`freight_location_id`),
  ADD KEY `temperature_level` (`temperature_level`);

--
-- 資料表索引 `freight_location`
--
ALTER TABLE `freight_location`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `home_block`
--
ALTER TABLE `home_block`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `home_block_picture`
--
ALTER TABLE `home_block_picture`
  ADD PRIMARY KEY (`id`),
  ADD KEY `index_block_id` (`index_block_id`);

--
-- 資料表索引 `inbanner_list`
--
ALTER TABLE `inbanner_list`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `index_block`
--
ALTER TABLE `index_block`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `index_block_20211015`
--
ALTER TABLE `index_block_20211015`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `index_block_picture`
--
ALTER TABLE `index_block_picture`
  ADD PRIMARY KEY (`id`),
  ADD KEY `index_block_id` (`index_block_id`);

--
-- 資料表索引 `index_block_youtube`
--
ALTER TABLE `index_block_youtube`
  ADD PRIMARY KEY (`id`),
  ADD KEY `index_block_id` (`index_block_id`);

--
-- 資料表索引 `industry_category`
--
ALTER TABLE `industry_category`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `inquire_category`
--
ALTER TABLE `inquire_category`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `inquire_file`
--
ALTER TABLE `inquire_file`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `inquire_list`
--
ALTER TABLE `inquire_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `inquire_product`
--
ALTER TABLE `inquire_product`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `keyword`
--
ALTER TABLE `keyword`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `member_category`
--
ALTER TABLE `member_category`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `member_coin`
--
ALTER TABLE `member_coin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `order_id` (`orders_id`),
  ADD KEY `coin_auto_id` (`coin_auto_id`);

--
-- 資料表索引 `member_coin_use_logs`
--
ALTER TABLE `member_coin_use_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `order_id` (`orders_id`),
  ADD KEY `member_coin_id` (`member_coin_id`);

--
-- 資料表索引 `member_coupon`
--
ALTER TABLE `member_coupon`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `coupon_id` (`coupon_id`);

--
-- 資料表索引 `member_favorite`
--
ALTER TABLE `member_favorite`
  ADD KEY `member_id` (`member_id`);

--
-- 資料表索引 `member_list`
--
ALTER TABLE `member_list`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- 資料表索引 `member_recipient_address`
--
ALTER TABLE `member_recipient_address`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- 資料表索引 `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `menu_sub`
--
ALTER TABLE `menu_sub`
  ADD PRIMARY KEY (`id`),
  ADD KEY `m_id_index` (`menu_id`);

--
-- 資料表索引 `message`
--
ALTER TABLE `message`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `message_common_reply`
--
ALTER TABLE `message_common_reply`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `message_send_list`
--
ALTER TABLE `message_send_list`
  ADD PRIMARY KEY (`message_id`,`member_id`),
  ADD KEY `member_id` (`member_id`);

--
-- 資料表索引 `mobile_info`
--
ALTER TABLE `mobile_info`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- 資料表索引 `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `news_category`
--
ALTER TABLE `news_category`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `notice`
--
ALTER TABLE `notice`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `notice_fcm`
--
ALTER TABLE `notice_fcm`
  ADD PRIMARY KEY (`notice_id`,`member_id`) USING BTREE;

--
-- 資料表索引 `notice_member`
--
ALTER TABLE `notice_member`
  ADD PRIMARY KEY (`notice_id`,`member_id`) USING BTREE;

--
-- 資料表索引 `notice_website`
--
ALTER TABLE `notice_website`
  ADD PRIMARY KEY (`notice_id`,`member_id`) USING BTREE;

--
-- 資料表索引 `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_number` (`orders_number`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `coupon_id` (`coupon_id`);

--
-- 資料表索引 `orders_detail`
--
ALTER TABLE `orders_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `orders_id` (`orders_id`),
  ADD KEY `product_category_id` (`product_category_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `product_spec_id` (`product_spec_id`);

--
-- 資料表索引 `orders_freight_discount_priority`
--
ALTER TABLE `orders_freight_discount_priority`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `orders_logs`
--
ALTER TABLE `orders_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `orders_id` (`orders_id`);

--
-- 資料表索引 `orders_member_info`
--
ALTER TABLE `orders_member_info`
  ADD PRIMARY KEY (`orders_id`,`member_id`),
  ADD KEY `member_id` (`member_id`);

--
-- 資料表索引 `orders_various_price`
--
ALTER TABLE `orders_various_price`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `product_additional_purchase`
--
ALTER TABLE `product_additional_purchase`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `additional_product_id` (`additional_product_id`),
  ADD KEY `additional_spec_id` (`additional_spec_id`);

--
-- 資料表索引 `product_category`
--
ALTER TABLE `product_category`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `level` (`level`);

--
-- 資料表索引 `product_category_map`
--
ALTER TABLE `product_category_map`
  ADD PRIMARY KEY (`product_id`,`category_id`),
  ADD KEY `level` (`level`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `node_type` (`node_type`),
  ADD KEY `category_id` (`category_id`);

--
-- 資料表索引 `product_description`
--
ALTER TABLE `product_description`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `product_files`
--
ALTER TABLE `product_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `product_files_column_name`
--
ALTER TABLE `product_files_column_name`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `product_list`
--
ALTER TABLE `product_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `product_list_old`
--
ALTER TABLE `product_list_old`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `product_picture`
--
ALTER TABLE `product_picture`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `product_recommend`
--
ALTER TABLE `product_recommend`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `recommend_product_id` (`recommend_product_id`),
  ADD KEY `recommend_category_id` (`recommend_category_id`);

--
-- 資料表索引 `product_spec`
--
ALTER TABLE `product_spec`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `spec_main_id_1` (`spec_main_id_1`),
  ADD KEY `spec_main_id_2` (`spec_main_id_2`),
  ADD KEY `spec_detail_id_1` (`spec_detail_id_1`),
  ADD KEY `spec_detail_id_2` (`spec_detail_id_2`) USING BTREE;

--
-- 資料表索引 `product_spec_detail`
--
ALTER TABLE `product_spec_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `spec_main_id` (`spec_main_id`);

--
-- 資料表索引 `product_spec_main`
--
ALTER TABLE `product_spec_main`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- 資料表索引 `product_spec_stock_logs`
--
ALTER TABLE `product_spec_stock_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `product_spec_id` (`product_spec_id`),
  ADD KEY `orders_id` (`orders_id`);

--
-- 資料表索引 `product_step`
--
ALTER TABLE `product_step`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `quality_list`
--
ALTER TABLE `quality_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `question_block`
--
ALTER TABLE `question_block`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `question_id` (`question_id`) USING BTREE;

--
-- 資料表索引 `question_block_item`
--
ALTER TABLE `question_block_item`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `question_id` (`question_id`) USING BTREE,
  ADD KEY `block_id` (`block_id`) USING BTREE;

--
-- 資料表索引 `question_list`
--
ALTER TABLE `question_list`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- 資料表索引 `question_reply`
--
ALTER TABLE `question_reply`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `member_id` (`member_id`) USING BTREE;

--
-- 資料表索引 `question_reply_related`
--
ALTER TABLE `question_reply_related`
  ADD PRIMARY KEY (`id`) USING BTREE,
  ADD KEY `member_id` (`member_id`,`question_id`);

--
-- 資料表索引 `recommend_list`
--
ALTER TABLE `recommend_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `sending_list`
--
ALTER TABLE `sending_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `seo`
--
ALTER TABLE `seo`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `shopping_cart`
--
ALTER TABLE `shopping_cart`
  ADD PRIMARY KEY (`cart_code`,`product_id`,`product_spec_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `product_category_id` (`product_category_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `product_spec_id` (`product_spec_id`);

--
-- 資料表索引 `system_conf`
--
ALTER TABLE `system_conf`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `tech_block`
--
ALTER TABLE `tech_block`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tech_block_ibfk_1` (`tech_id`);

--
-- 資料表索引 `tech_list`
--
ALTER TABLE `tech_list`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `trade_category`
--
ALTER TABLE `trade_category`
  ADD PRIMARY KEY (`id`);

--
-- 在傾印的資料表使用自動遞增(AUTO_INCREMENT)
--

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2549;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `admin_user`
--
ALTER TABLE `admin_user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `banner_list`
--
ALTER TABLE `banner_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `banner_video`
--
ALTER TABLE `banner_video`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `catalog_list`
--
ALTER TABLE `catalog_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `chat_detail`
--
ALTER TABLE `chat_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `chat_list`
--
ALTER TABLE `chat_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `coin_auto`
--
ALTER TABLE `coin_auto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `coin_rules`
--
ALTER TABLE `coin_rules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `company_list`
--
ALTER TABLE `company_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `connection_category`
--
ALTER TABLE `connection_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `connection_file`
--
ALTER TABLE `connection_file`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `connection_list`
--
ALTER TABLE `connection_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `contact`
--
ALTER TABLE `contact`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `contact_category`
--
ALTER TABLE `contact_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `contact_logs`
--
ALTER TABLE `contact_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `coordinate_category`
--
ALTER TABLE `coordinate_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `coordinate_list`
--
ALTER TABLE `coordinate_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `coupon`
--
ALTER TABLE `coupon`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `freight_class_interval`
--
ALTER TABLE `freight_class_interval`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `freight_location`
--
ALTER TABLE `freight_location`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `home_block`
--
ALTER TABLE `home_block`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `home_block_picture`
--
ALTER TABLE `home_block_picture`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `inbanner_list`
--
ALTER TABLE `inbanner_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `index_block`
--
ALTER TABLE `index_block`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `index_block_20211015`
--
ALTER TABLE `index_block_20211015`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `index_block_picture`
--
ALTER TABLE `index_block_picture`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `index_block_youtube`
--
ALTER TABLE `index_block_youtube`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `industry_category`
--
ALTER TABLE `industry_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `inquire_category`
--
ALTER TABLE `inquire_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `inquire_file`
--
ALTER TABLE `inquire_file`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `inquire_list`
--
ALTER TABLE `inquire_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `inquire_product`
--
ALTER TABLE `inquire_product`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `keyword`
--
ALTER TABLE `keyword`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `member_category`
--
ALTER TABLE `member_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `member_coin`
--
ALTER TABLE `member_coin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `member_coin_use_logs`
--
ALTER TABLE `member_coin_use_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `member_coupon`
--
ALTER TABLE `member_coupon`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `member_list`
--
ALTER TABLE `member_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `member_recipient_address`
--
ALTER TABLE `member_recipient_address`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `menu_sub`
--
ALTER TABLE `menu_sub`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `message`
--
ALTER TABLE `message`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `message_common_reply`
--
ALTER TABLE `message_common_reply`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `mobile_info`
--
ALTER TABLE `mobile_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `news_category`
--
ALTER TABLE `news_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `notice`
--
ALTER TABLE `notice`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `orders_detail`
--
ALTER TABLE `orders_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `orders_freight_discount_priority`
--
ALTER TABLE `orders_freight_discount_priority`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `orders_logs`
--
ALTER TABLE `orders_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `orders_various_price`
--
ALTER TABLE `orders_various_price`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_additional_purchase`
--
ALTER TABLE `product_additional_purchase`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_category`
--
ALTER TABLE `product_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=466;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_description`
--
ALTER TABLE `product_description`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_files`
--
ALTER TABLE `product_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_files_column_name`
--
ALTER TABLE `product_files_column_name`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_list`
--
ALTER TABLE `product_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_list_old`
--
ALTER TABLE `product_list_old`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_picture`
--
ALTER TABLE `product_picture`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_recommend`
--
ALTER TABLE `product_recommend`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_spec`
--
ALTER TABLE `product_spec`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=505;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_spec_detail`
--
ALTER TABLE `product_spec_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=330;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_spec_main`
--
ALTER TABLE `product_spec_main`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=138;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_spec_stock_logs`
--
ALTER TABLE `product_spec_stock_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `product_step`
--
ALTER TABLE `product_step`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `quality_list`
--
ALTER TABLE `quality_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `question_block`
--
ALTER TABLE `question_block`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `question_block_item`
--
ALTER TABLE `question_block_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `question_list`
--
ALTER TABLE `question_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `question_reply`
--
ALTER TABLE `question_reply`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `question_reply_related`
--
ALTER TABLE `question_reply_related`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `recommend_list`
--
ALTER TABLE `recommend_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `sending_list`
--
ALTER TABLE `sending_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `seo`
--
ALTER TABLE `seo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `system_conf`
--
ALTER TABLE `system_conf`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `tech_block`
--
ALTER TABLE `tech_block`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `tech_list`
--
ALTER TABLE `tech_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `trade_category`
--
ALTER TABLE `trade_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- 已傾印資料表的限制式
--

--
-- 資料表的限制式 `admin_auth`
--
ALTER TABLE `admin_auth`
  ADD CONSTRAINT `admin_auth_ibfk_1` FOREIGN KEY (`admin_user_id`) REFERENCES `admin_user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `admin_auth_ibfk_2` FOREIGN KEY (`menu_sub_id`) REFERENCES `menu_sub` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admin_user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `contact_logs`
--
ALTER TABLE `contact_logs`
  ADD CONSTRAINT `contact_logs_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contact` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `coordinate_list`
--
ALTER TABLE `coordinate_list`
  ADD CONSTRAINT `coordinate_list_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `coordinate_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `coupon_send_list`
--
ALTER TABLE `coupon_send_list`
  ADD CONSTRAINT `coupon_send_list_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupon` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `coupon_send_list_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `freight_class_interval`
--
ALTER TABLE `freight_class_interval`
  ADD CONSTRAINT `freight_class_interval_ibfk_1` FOREIGN KEY (`freight_location_id`) REFERENCES `freight_location` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `index_block_picture`
--
ALTER TABLE `index_block_picture`
  ADD CONSTRAINT `index_block_picture_ibfk_1` FOREIGN KEY (`index_block_id`) REFERENCES `index_block` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `index_block_youtube`
--
ALTER TABLE `index_block_youtube`
  ADD CONSTRAINT `index_block_youtube_ibfk_1` FOREIGN KEY (`index_block_id`) REFERENCES `index_block` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `member_coin`
--
ALTER TABLE `member_coin`
  ADD CONSTRAINT `member_coin_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `member_coin_use_logs`
--
ALTER TABLE `member_coin_use_logs`
  ADD CONSTRAINT `member_coin_use_logs_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `member_coin_use_logs_ibfk_3` FOREIGN KEY (`member_coin_id`) REFERENCES `member_coin` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `member_coupon`
--
ALTER TABLE `member_coupon`
  ADD CONSTRAINT `member_coupon_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `member_coupon_ibfk_2` FOREIGN KEY (`coupon_id`) REFERENCES `coupon` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `member_list`
--
ALTER TABLE `member_list`
  ADD CONSTRAINT `member_list_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `member_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `member_recipient_address`
--
ALTER TABLE `member_recipient_address`
  ADD CONSTRAINT `member_recipient_address_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `menu_sub`
--
ALTER TABLE `menu_sub`
  ADD CONSTRAINT `menu_sub_ibfk_1` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `orders_detail`
--
ALTER TABLE `orders_detail`
  ADD CONSTRAINT `orders_detail_ibfk_1` FOREIGN KEY (`orders_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `orders_logs`
--
ALTER TABLE `orders_logs`
  ADD CONSTRAINT `orders_logs_ibfk_1` FOREIGN KEY (`orders_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `orders_member_info`
--
ALTER TABLE `orders_member_info`
  ADD CONSTRAINT `orders_member_info_ibfk_1` FOREIGN KEY (`orders_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `orders_member_info_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `member_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_additional_purchase`
--
ALTER TABLE `product_additional_purchase`
  ADD CONSTRAINT `product_additional_purchase_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list_old` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_additional_purchase_ibfk_2` FOREIGN KEY (`additional_product_id`) REFERENCES `product_list_old` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_additional_purchase_ibfk_3` FOREIGN KEY (`additional_spec_id`) REFERENCES `product_spec` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_category_map`
--
ALTER TABLE `product_category_map`
  ADD CONSTRAINT `product_category_map_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_category_map_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `product_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_description`
--
ALTER TABLE `product_description`
  ADD CONSTRAINT `product_description_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_files`
--
ALTER TABLE `product_files`
  ADD CONSTRAINT `product_files_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_picture`
--
ALTER TABLE `product_picture`
  ADD CONSTRAINT `product_picture_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_recommend`
--
ALTER TABLE `product_recommend`
  ADD CONSTRAINT `product_recommend_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list_old` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_recommend_ibfk_2` FOREIGN KEY (`recommend_product_id`) REFERENCES `product_list_old` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_recommend_ibfk_3` FOREIGN KEY (`recommend_category_id`) REFERENCES `product_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_spec`
--
ALTER TABLE `product_spec`
  ADD CONSTRAINT `product_spec_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_spec_detail`
--
ALTER TABLE `product_spec_detail`
  ADD CONSTRAINT `product_spec_detail_ibfk_1` FOREIGN KEY (`spec_main_id`) REFERENCES `product_spec_main` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_spec_main`
--
ALTER TABLE `product_spec_main`
  ADD CONSTRAINT `product_spec_main_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `product_spec_stock_logs`
--
ALTER TABLE `product_spec_stock_logs`
  ADD CONSTRAINT `product_spec_stock_logs_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_spec_stock_logs_ibfk_2` FOREIGN KEY (`product_spec_id`) REFERENCES `product_spec` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `shopping_cart`
--
ALTER TABLE `shopping_cart`
  ADD CONSTRAINT `shopping_cart_ibfk_1` FOREIGN KEY (`product_category_id`) REFERENCES `product_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `shopping_cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product_list_old` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `shopping_cart_ibfk_3` FOREIGN KEY (`product_spec_id`) REFERENCES `product_spec` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `tech_block`
--
ALTER TABLE `tech_block`
  ADD CONSTRAINT `tech_block_ibfk_1` FOREIGN KEY (`tech_id`) REFERENCES `tech_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
