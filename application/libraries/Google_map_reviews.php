<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Google_map_reviews - 地圖評論常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      SL LIN
 */


class Google_map_reviews extends CI_Model{

    protected $CI;

    protected $placeid          = 'ChIJK8QWJr6oQjQRLMN1JMuEShA';              // 地點ID
    protected $language         = 'zh-TW';                                    // 語系
    protected $api_key          = 'AIzaSyAaQq6lUp6MkAcasK1pb1e4PJJEy988C88';  // API 金鑰   
    protected $reviews_sort     = 'newest';  // 排序選項 most_relevant (預設) 或 newest

    //初始化
    public function __construct()
    {        
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();        
    }

    /* 回傳單筆資料
        [author_name] => 吳XX
        [author_url] => https://www.google.com/maps/contrib/110857021140457779138/reviews
        [language] => zh-Hant
        [original_language] => zh-Hant
        [profile_photo_url] => https://lh3.googleusercontent.com/a-/ACB-R5Qj3MRhQAz94Twg3KFN94l_Onlty7YxMTFT0lDHBSo=s128-c0x00000000-cc-rp-mo
        [rating] => 5
        [relative_time_description] => 8 個月前
        [text] => 極好的購買體驗
        溝通流暢、成品完全符合期望，價格上也很合理
        客服態度有善專業，出貨速度迅速
        以後若有需要會在選擇安利服務。
        [time] => 2022/07/28
        [translated] => 
    */

    //取得google地圖評論
    public function get_reviews(){

        try {

            $params = array(
                'placeid' => $this->placeid,
                'language' => $this->language,
                'key' => $this->api_key,
                'reviews_sort' => $this->reviews_sort
            );

            // 將 $params 組成 query string
            $query_string = http_build_query($params);

            // 指定 API 的 URL
            $url = 'https://maps.googleapis.com/maps/api/place/details/json?' . $query_string;

            // 使用 cURL 函式庫發送 GET 請求
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $response = curl_exec($ch);
            curl_close($ch);

            // 解析 JSON 格式的回應
            $res = json_decode($response, true);

            if(!isset($res['result']['reviews'])){
                $result_data = [
                    'status_code' => -404,
                    'message' => "找不到評論,請求取得GoogleMap評論失敗!"
                ]; 
                return $result_data;          
            }

            $review_data = $res['result']['reviews'];

            
            foreach($review_data as $key => $val){
                $review_data[$key]['time'] = $this->datetime_formatting($val['time']);
            }

            $result_data = [
                'status_code' => 200,
                'message' => "取得google地圖評論成功",
                'data' => $review_data
            ];
            return $result_data;

        } catch (Exception $e) {
            $result_data = $this->return_error($e);
            return $result_data;
        } 
    }



    // =======================================================================

    // 將物件格式的回傳資料轉回陣列
    private function trans_obj_to_arr($data){
        // 將物件轉換成JSON格式
        $json = json_encode($data);
        // 將JSON格式轉換成array
        $result_data = json_decode($json, true);

        return $result_data;       
    }

    // 處理錯誤訊息
    private function return_error(Exception $e){
        $result_data = [
            'status_code' => -500,
            'message' => "取得GoogleMap評論處理發生錯誤, 請聯繫管理員, 錯誤訊息: {$e->getMessage()}"
        ];
        return $result_data;        
    }

    // 設定日期時間格式
    private function datetime_formatting($timestamp){
        if($timestamp==''){
            return '';
        }
        // 將時間戳數字格式轉為字串格式
        return date('Y/m/d', $timestamp);



        // 原格式為 '2023-03-09T02:33:59+00:00', +00:00時區, 變更時區為台北+08:00
        // $dateTime = new DateTime($dateString);
        // $dateTime->setTimezone(new DateTimeZone('Asia/Taipei'));

        // return $dateTime->format('Y-m-d H:i:s');
    }

}


