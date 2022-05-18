<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Docs extends DOCS_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}
	}

// 首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
		$this->load->view('docs/index.html',$this->data);
	}

// 範例-----------------------------------------------------------------------------------------------------------

	public function demo1()
	{
		$this->load->view('docs/demo1.html',$this->data);
	}

//1. 入門-----------------------------------------------------------------------------------------------------------
	//1.1 佈局
	public function layout()
	{
		$this->load->view('docs/start/layout.html',$this->data);
	}

	//1.2 路由器
	public function router()
	{
		$this->load->view('docs/start/router.html',$this->data);
	}
	//1.3 各式頁面框架
	public function pages()
	{
		$this->load->view('docs/start/pages.html',$this->data);
	}
	//1.4 app.js
	public function app_js()
	{
		$this->load->view('docs/start/app_js.html',$this->data);
	}

//2. 組件-----------------------------------------------------------------------------------------------------------
	//2.1 泡泡視窗
	public function popup()
	{
		$this->load->view('docs/module/popup.html',$this->data);
	}

	//2.2 下拉式選單
	public function picker()
	{
		// 取得縣市鄉鎮資料
        list($zip, $city, $area) = $this->get_zip_data();
        $this->data['zip'] = json_encode($zip);
        $this->data['city'] = json_encode($city);
        $this->data['area'] = json_encode($area);

        // 取得分類資料
        $category = array(1=>'分類1',3=>'分類2',5=>'分類3');
        $this->data['category'] = json_encode($category);

		$this->load->view('docs/module/picker.html',$this->data);
	}

	//2.3 搜尋框
	public function searchbar()
	{
		$this->load->view('docs/module/searchbar.html',$this->data);
	}

//3. 常用 API-----------------------------------------------------------------------------------------------------------
	//3.1 讀取效果
	public function preloader()
	{
		$this->load->view('docs/basic/preloader.html',$this->data);
	}

	//3.2 彈跳視窗
	public function dialog()
	{
		$this->load->view('docs/basic/dialog.html',$this->data);
	}

	//3.3 取得裝置資訊
	public function get_mobile_info()
	{
		$this->load->view('docs/basic/get_mobile_info.html',$this->data);
	}

	//3.4 設定通知數字
	public function set_badge_num()
	{
		$this->load->view('docs/basic/set_badge_num.html',$this->data);
	}

	//3.5 另開視窗
	public function open_window()
	{
		$this->load->view('docs/basic/open_window.html',$this->data);
	}

	//3.6 開啟瀏覽器
	public function open_browser()
	{
		$this->load->view('docs/basic/open_browser.html',$this->data);
	}

	//3.7 撥號
	public function dial()
	{
		$this->load->view('docs/basic/dial.html',$this->data);
	}

//4. 定位 API-----------------------------------------------------------------------------------------------------------
	//4.1 取得定位座標
	public function get_location()
	{
		$this->load->view('docs/location/get_location.html',$this->data);
	}

	//4.2 開啟地圖導航
	public function open_map()
	{
		$this->load->view('docs/location/open_map.html',$this->data);
	}

//5. 圖片相關 -----------------------------------------------------------------------------------------------------------
	// 5.1 準備檔案
	public function prepare_files()
	{
		$this->load->view('docs/picture/prepare_files.html',$this->data);
	}

	// 5.2 一般上傳
	public function upload_picture()
	{
		$this->load->view('docs/picture/upload_picture.html',$this->data);
	}

	// 5.3 裁切上傳
	public function crop_picture()
	{
		$this->load->view('docs/picture/crop_picture.html',$this->data);
	}

	// 5.4 多選上傳
	public function multi_upload_picture()
	{
		$this->load->view('docs/picture/multi_upload_picture.html',$this->data);
	}

	// 5.5 常用方法
	public function method()
	{
		$this->load->view('docs/picture/method.html',$this->data);
	}

	// 5.6 	讀取QR Code
	public function recode()
	{
		$this->load->view('docs/picture/recode.html',$this->data);
	}

//6. 從第三方登入 -----------------------------------------------------------------------------------------------------------
	//6.1 從 Facebook 登入
	public function login_fb()
	{
		$this->load->view('docs/login/login_fb.html',$this->data);
	}

	// 6.2 從 Line 登入
	public function login_line()
	{
		$this->load->view('docs/login/login_line.html',$this->data);
	}

	// 6.3 從 Apple 登入
	public function login_apple()
	{
		$this->load->view('docs/login/login_apple.html',$this->data);
	}

//7. 分享到第三方 -----------------------------------------------------------------------------------------------------------
 	// 7.1 開啟內建分享
 	public function open_share()
 	{
 		$this->load->view('docs/share/open_share.html',$this->data);
 	}

 	// 7.2 分享到 Facebook
 	public function share_to_fb()
 	{
 		$this->load->view('docs/share/share_to_fb.html',$this->data);
 	}

 	// 7.3 分享到 LINE
 	public function share_to_line()
 	{
 		$this->load->view('docs/share/share_to_line.html',$this->data);
 	}

//8. 檔案管理 API -----------------------------------------------------------------------------------------------------------
	// 8.1 傳送要存放到本地的檔案
	public function trans_files_list()
	{
		$this->load->view('docs/file/trans_files_list.html',$this->data);
	}

	// 8.2 取得全部本地檔案大小
	public function get_files_size()
	{
		$this->load->view('docs/file/get_files_size.html',$this->data);
	}

	// 8.3 判斷本地檔案是否存在
	public function is_exsit_file()
	{
		$this->load->view('docs/file/is_exsit_file.html',$this->data);
	}

	// 8.4 開啟本地檔案
	public function open_file()
	{
		$this->load->view('docs/file/open_file.html',$this->data);
	}

	// 8.5 刪除本地檔案
	public function delete_file()
	{
		$this->load->view('docs/file/delete_file.html',$this->data);
	}

	// 8.6 刪除全部本地檔案
	public function delete_all_file()
	{
		$this->load->view('docs/file/delete_all_file.html',$this->data);
	}

	// 8.7 上傳檔案
	public function upload_file()
	{
		$this->load->view('docs/file/upload_file.html',$this->data);
	}

	// 8.8 下載檔案
	public function download_file()
	{
		$this->load->view('docs/file/download_file.html',$this->data);
	}

//9. 離線資料處理 API -----------------------------------------------------------------------------------------------------------
	// 9.1 傳送離線網頁資料
	public function transfer_web_data()
	{
		$this->load->view('docs/transfer/transfer_web_data.html',$this->data);
	}

	// 9.2 取得上次傳送離線網頁檔案時間
	public function get_transfer_datetime()
	{
		$this->load->view('docs/transfer/get_transfer_datetime.html',$this->data);
	}

	// 9.3 判斷離線網頁檔案是否存在
	public function is_exsit_web_data()
	{
		$this->load->view('docs/transfer/is_exsit_web_data.html',$this->data);
	}

	// 9.4 傳輸變數
	public function transfer_variable()
	{
		$this->load->view('docs/transfer/transfer_variable.html',$this->data);
	}

	// 9.5 取得變數
	public function get_variable()
	{
		$this->load->view('docs/transfer/get_variable.html',$this->data);
	}

//10. 其他 API -------------------------------------------------------------------------------------------------------
	// 10.1 開啟 QR Code 掃描器
	public function open_scan()
	{
		$this->load->view('docs/other/open_scan.html',$this->data);
	}

	// 10.2 取得螢幕亮度設定值
	public function get_brightness()
	{
		$this->load->view('docs/other/get_brightness.html',$this->data);
	}

	// 10.3 設定螢幕亮度
	public function set_brightness()
	{
		$this->load->view('docs/other/set_brightness.html',$this->data);
	}

	// 10.4 設定指紋/臉部辨識
	public function set_fingerprint()
	{
		$this->load->view('docs/other/set_fingerprint.html',$this->data);
	}

	// 10.5 呼叫指紋/臉部辨識
	public function call_fingerprint()
	{
		$this->load->view('docs/other/call_fingerprint.html',$this->data);
	}

	// 10.6 搖一搖
	public function shake()
	{
		$this->load->view('docs/other/shake.html',$this->data);
	}

	// 10.7 名片截取
	public function photo_capture()
	{
		$this->load->view('docs/other/photo_capture.html',$this->data);
	}

//11. 申請 API KEY -------------------------------------------------------------------------------------------------------
	// 11.1 firebase
	public function firebase()
	{
		$this->load->view('docs/api_key/firebase.html',$this->data);
	}

	// 11.2 facebook
	public function facebook()
	{
		$this->load->view('docs/api_key/facebook.html',$this->data);
	}

	// 11.3 LINE
	public function line()
	{
		$this->load->view('docs/api_key/line.html',$this->data);
	}

	// 11.4 Google Map
	public function google_map()
	{
		$this->load->view('docs/api_key/google_map.html',$this->data);
	}

//13. 功能 -------------------------------------------------------------------------------------------------------
	// 13.1 聊聊
	public function chat()
	{
		$this->load->view('docs/features/chat.html',$this->data);
	}

	// 13.2 地圖
	public function map()
	{
		$this->load->view('docs/features/map.html',$this->data);
	}

	// 13.3 問卷
	public function question()
	{
		$this->load->view('docs/features/question.html',$this->data);
	}

	// 13.4 推播
	public function push()
	{
		$this->load->view('docs/features/push.html',$this->data);
	}

	// 13.5 購物車
	public function cart()
	{
		$this->load->view('docs/features/cart.html',$this->data);
	}

//14. 瀏覽器資料處理 -------------------------------------------------------------------------------------------------------
	// 14.1 sessionStorage
	public function session_storage()
	{
		$this->load->view('docs/database/session_storage.html',$this->data);
	}

	// 14.2 localStorage
	public function local_storage()
	{
		$this->load->view('docs/database/local_storage.html',$this->data);
	}

	// 14.3 集成 function
	public function storage()
	{
		$this->load->view('docs/database/storage.html',$this->data);
	}

//15. ES5 -------------------------------------------------------------------------------------------------------
	// 15.1 Interface
	public function interface()
	{
		$this->load->view('docs/interface.html',$this->data);
	}

// WEBSITE-----------------------------------------------------------------------------------------------------------

	// 圖片多檔上傳
	public function website_multi_upload_picture()
	{
		$this->load->view('docs/website/picture/multi_upload_picture.html',$this->data);
	}
}