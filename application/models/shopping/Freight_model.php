<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 運費資料庫處理
 *
 * @package     CodeIgniter
 * @subpackage  model
 * @category    model
 * @author      沐奇資訊
 */

class Freight_model extends CI_Model
{
    function __construct()
    {
        // 呼叫模型(Model)的建構函數
        parent::__construct();

        // 基本資料定義
        $this->now_date = date('Y-m-d');
        $this->now_time = date('Y-m-d H:i:s');
    }

/**
 * 取得運費地點
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_freight_location($search_data, $type="MULTIPLE")
    {
        // 取得運費地點，但略過未輸入運費區間的資料
        $sql = "SELECT freight_location.id, freight_location.topic
                FROM freight_location AS freight_location
                    LEFT JOIN freight_class_interval AS freight_class_interval ON freight_location.id = freight_class_interval.freight_location_id
                WHERE freight_location.status = 1 AND freight_class_interval.freight >= 0 AND freight_class_interval.status = 1 ";
        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] != '') {
            $sql.= 'AND freight_location.id = ? ';

            $filter_data[] = $id;
        }

        $sql.= 'GROUP BY freight_location.id ORDER BY freight_location.sort_id';

        $res = $this->common->get_data($sql, $filter_data, $type);

        return $res;
    }

/**
 * 取得運費級距
 *
 * @param   int       $freight_location_id      運費地點ID
 * @return  array
 */

    public function get_freight_class_interval($search_data, $type="MULTIPLE")
    {
        // 取得運費地點，但略過未輸入運費區間的資料
        $sql = "SELECT freight_class_interval.id, freight_class_interval.freight_location_id, freight_class_interval.temperature_level,
                       freight_class_interval.start_achieve_price, freight_class_interval.end_achieve_price, freight_class_interval.freight
                FROM freight_location AS freight_location
                    LEFT JOIN freight_class_interval AS freight_class_interval ON freight_location.id = freight_class_interval.freight_location_id
                WHERE freight_location.status = 1 AND freight_class_interval.status = 1 ";
        $filter_data = array();

        // 運費區域ID搜尋
        if(isset($search_data['freight_location_id']) AND $search_data['freight_location_id'] != '') {
            $sql.= 'AND freight_location.id = ? ';

            $filter_data[] = $search_data['freight_location_id'];
        }

        // 溫層搜尋
        if(isset($search_data['temperature_level']) AND $search_data['temperature_level'] != '') {
            $sql.= 'AND freight_class_interval.temperature_level = ? ';

            $filter_data[] = $search_data['temperature_level'];
        }

        // 門檻金額搜尋
        if(isset($search_data['achieve_price']) AND $search_data['achieve_price'] != '') {
            $sql.= 'AND ? BETWEEN freight_class_interval.start_achieve_price AND freight_class_interval.end_achieve_price ';

            $filter_data[] = $search_data['achieve_price'];
        }

        $sql.= 'ORDER BY freight_class_interval.sort_id';

        $res = $this->common->get_data($sql, $filter_data, $type);

        if($type == 'SINGLE') {
            if($res['num_rows'] == 1) {
                /**
                 * 整理金額
                 *
                 * start_achieve_price : 開始門檻金額
                 * end_achieve_price : 結束門檻金額
                 * freight : 運費
                 *
                **/
                $res['result_data']['start_achieve_price']+= 0;
                $res['result_data']['end_achieve_price']+= 0;
                $res['result_data']['freight']+= 0;

                /**
                 * 格式化金額
                 *
                 * start_achieve_price : 開始門檻金額
                 * end_achieve_price : 結束門檻金額
                 * freight : 運費
                 *
                **/
                $res['result_data']['start_achieve_price_format'] = number_format($res['result_data']['start_achieve_price']);
                $res['result_data']['end_achieve_price_format'] = number_format($res['result_data']['end_achieve_price']);
                $res['result_data']['freight_format'] = number_format($res['result_data']['freight']);
            }
        } else {
            foreach ($res['result_data'] as $key => $value) {
                /**
                 * 整理金額
                 *
                 * start_achieve_price : 開始門檻金額
                 * end_achieve_price : 結束門檻金額
                 * freight : 運費
                 *
                **/
                $value['start_achieve_price']+= 0;
                $value['end_achieve_price']+= 0;
                $value['freight']+= 0;

                /**
                 * 格式化金額
                 *
                 * start_achieve_price : 開始門檻金額
                 * end_achieve_price : 結束門檻金額
                 * freight : 運費
                 *
                **/
                $value['start_achieve_price_format'] = number_format($value['start_achieve_price']);
                $value['end_achieve_price_format'] = number_format($value['end_achieve_price']);
                $value['freight_format'] = number_format($value['freight']);

                $res['result_data'][$key] = $value;
            }
        }

        return $res;
    }
}
?>