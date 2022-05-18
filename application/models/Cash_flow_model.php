<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Cash_flow_model extends CI_Model {
	function __construct()
	{
		// 呼叫模型(Model)的建構函數
		parent::__construct();

		$this->phrase_list = $this->config->item('phrase');
		$this->now_date = date('Y-m-d');
		$this->now_datetime = date('Y-m-d H:i:s');
		$this->table_name = 'orders';//'orders';
	}

/**
 * 取得全部虛擬帳戶
 *
 * @return  array
 */

	public function get_all_virtual_acc()
	{
		$sql = "SELECT virtual_acc FROM {$this->table_name} ";

		$res = $this->common->get_data($sql);

		return $res;
	}

/**
 * 取得虛擬帳戶
 *
 * @param   string   $orders_number 		訂單編號
 * @return  string
 */

	public function get_virtual_acc($orders_number)
	{
		$credit_code = $this->common->get_data_f1("virtual_acc",$this->table_name,'orders_number = ?',array($orders_number));

		return $credit_code;
	}

/**
 * 取得超商代碼
 *
 * @param   string   $orders_number 		訂單編號
 * @return  string
 */

	public function get_cvs($orders_number)
	{
		$credit_code = $this->common->get_data_f1("cvs",$this->table_name,'orders_number = ?',array($orders_number));

		return $credit_code;
	}

/**
 * 取得訂單編號 - 虛擬帳號
 *
 * @param   string   $orders_number 		訂單編號
 * @return  string
 */

	public function get_orders_data($virtual_acc)
	{
		$sql = "SELECT id AS orders_id, orders_number FROM {$this->table_name} WHERE virtual_acc = ? ";
		$filter_data = array($virtual_acc);

		$res = $this->common->get_data($sql,$filter_data,'SINGEL');

		return $res['result_data'];
	}

/**
 * 複寫虛擬帳戶
 *
 * @param   string   $orders_number 		訂單編號
 * @param   string   $virtual_acc 		金流編號
 * @return  booled
 */

	public function overwrite_virtual_acc($orders_number,$virtual_acc)
	{
		$data = array(
            'filed_data' => array('virtual_acc' => $virtual_acc),
            'cond' => array('orders_number' => $orders_number)
        );

		$res = $this->common->command('update',$this->table_name,$data);

		return $res;
	}

/**
 * 複寫CVS
 *
 * @param   string   $orders_number 		訂單編號
 * @param   string   $cvs 		金流編號
 * @return  booled
 */

	public function overwrite_cvs($orders_number,$cvs)
	{
		$data = array(
            'filed_data' => array('cvs' => $cvs),
            'cond' => array('orders_number' => $orders_number)
        );

		$res = $this->common->command('update',$this->table_name,$data);

		return $res;
	}

/**
 * 取得金流編號
 *
 * @param   string   $orders_number 		訂單編號
 * @return  booled
 */

	public function get_credit_code($orders_number)
	{
		$credit_code = $this->common->get_data_f1("credit_code",$this->table_name,'orders_number = ?',array($orders_number));

		return $credit_code;
	}

/**
 * 取得金流編號
 *
 * @param   string   $orders_number 		訂單編號
 * @return  booled
 */

	public function get_phone_credit_code($orders_number)
	{
		$credit_code = $this->common->get_data_f1("credit_code",'pos_orders','orders_number = ?',array($orders_number));

		return $credit_code;
	}


/**
 * 複寫金流編號
 *
 * @param   string   $orders_number      訂單編號
 * @param   string   $credit_code       金流編號
 * @param   string   $interval_symbol   間隔符號(預設值:_)
 * @return  booled
 */

    public function overwrite_credit_code($orders_number,$credit_code,$interval_symbol='')
    {
        //金流編號不為空值將尾數+1，空值的話就是「訂單編號_1」

        if($credit_code != '') {
            if($interval_symbol == '') {
                $credit_code_cutting = array(
                    $orders_number,
                    substr($credit_code,14)
                );
            } else {
                $credit_code_cutting = explode($interval_symbol,$credit_code);
            }
            if (isset($credit_code_cutting[1]) && $credit_code_cutting[1] != '') {
            	$credit_code_mantissa = $credit_code_cutting[1] + 1;
            }else{
            	$credit_code_mantissa = 1;
            }
            $new_credit_code = $credit_code_cutting[0].$interval_symbol.$credit_code_mantissa;
        } else {
            $new_credit_code = $orders_number.$interval_symbol;
        }

        $data = array(
            'filed_data' => array('credit_code' => $new_credit_code),
            'cond' => array('orders_number' => $orders_number)
        );
        $this->common->command('update',$this->table_name,$data);

        return $new_credit_code;
    }

/**
 * 複寫金流編號
 *
 * @param   string   $orders_number      訂單編號
 * @param   string   $credit_code       金流編號
 * @param   string   $interval_symbol   間隔符號(預設值:_)
 * @return  booled
 */

    public function overwrite_phone_credit_code($orders_number,$credit_code,$interval_symbol='')
    {
        //金流編號不為空值將尾數+1，空值的話就是「訂單編號_1」

        if($credit_code != '') {
            if($interval_symbol == '') {
                $credit_code_cutting = array(
                    $orders_number,
                    substr($credit_code,14)
                );
            } else {
                $credit_code_cutting = explode($interval_symbol,$credit_code);
            }
            if (isset($credit_code_cutting[1]) && $credit_code_cutting[1] != '') {
            	$credit_code_mantissa = $credit_code_cutting[1] + 1;
            }else{
            	$credit_code_mantissa = 1;
            }
            $new_credit_code = $credit_code_cutting[0].$interval_symbol.$credit_code_mantissa;
        } else {
            $new_credit_code = $orders_number.$interval_symbol;
        }

        $data = array(
            'filed_data' => array('credit_code' => $new_credit_code),
            'cond' => array('orders_number' => $orders_number)
        );
        $this->common->command('update','pos_orders',$data);

        return $new_credit_code;
    }

/**
 * 取得金流結果
 *
 * @param   string   $orders_number 		訂單編號
 * @return  mixed
 */

	public function get_cash_result($orders_number)
	{
		// 設定預設回傳的資料
		$result_data = array('result' => TRUE,'data' => array());

		// 取得訂單ID與金流結果
		$sql = "SELECT id, cash_result FROM {$this->table_name} WHERE orders_number = ? ";
		$filter_data = array($orders_number);
		$cash_result = $this->common->get_data($sql,$filter_data,'SINGEL');

		// 有找到資料才處理
		if($cash_result['num_rows'] == 1) {
			$cash_data = $cash_result['result_data'];

			// 付款結果為空回傳結果
			if($cash_data['cash_result'] == '') {
				$result_data['result'] = FALSE;
			} else {
				$result_data['result'] = TRUE;
			}

			$result_data['data'] = $cash_result['result_data'];
		}

		return $result_data;
	}

/**
 * 取得金流結果
 *
 * @param   string   $orders_number 		訂單編號
 * @return  mixed
 */

	public function get_phone_cash_result($orders_number)
	{
		// 設定預設回傳的資料
		$result_data = array('result' => TRUE,'data' => array());

		// 取得訂單ID與金流結果
		$sql = "SELECT id, cash_result FROM pos_orders WHERE orders_number = ? ";
		$filter_data = array($orders_number);
		$cash_result = $this->common->get_data($sql,$filter_data,'SINGEL');

		// 有找到資料才處理
		if($cash_result['num_rows'] == 1) {
			$cash_data = $cash_result['result_data'];

			// 付款結果為空回傳結果
			if($cash_data['cash_result'] == '') {
				$result_data['result'] = FALSE;
			} else {
				$result_data['result'] = TRUE;
			}

			$result_data['data'] = $cash_result['result_data'];
		}

		return $result_data;
	}

/**
 * 複寫金流結果
 *
 * @param   string  $orders_number 		訂單編號
 * @param   array   $receive_data 		回傳資料
 * @param   int   	$payment_status 	付款狀態
 * @param   int   	$orders_status 		訂單狀態
 * @return  mixed
 */

	public function overwrite_cash_result($orders_number,$receive_data,$payment_status, $orders_status='')
	{
		$filed_data = array('payment_status' => $payment_status, 'payment_time' => $this->now_datetime, 'tradeno'=>$receive_data['TradeNo'], 'cash_result' => json_encode($receive_data));

        // 訂單狀態不為空
        if($orders_status != '') {
            $filed_data['orders_status'] = $orders_status;
        }

		$data = array(
            'filed_data' => $filed_data,
            'cond' => array('orders_number' => $orders_number)
        );

		$res = $this->common->command('update',$this->table_name,$data);

		return $res;
	}


/**
 * 取得付款結果
 *
 * @param   string   $orders_number 		訂單編號
 * @return  mixed
 */

	public function get_payment_result($orders_number)
	{
		// 設定預設回傳的資料
		$result_data = array('result' => TRUE,'data' => array());

		// 取得訂單ID與付款結果
		$sql = "SELECT id, payment_result FROM {$this->table_name} WHERE orders_number = ? ";
		$filter_data = array($orders_number);
		$cash_result = $this->common->get_data($sql,$filter_data,'SINGEL');

		// 有找到資料才處理
		if($cash_result['num_rows'] == 1) {
			$cash_data = $cash_result['result_data'];

			// 付款結果為空回傳結果
			if($cash_data['payment_result'] == '') {
				$result_data['result'] = FALSE;
			} else {
				$result_data['result'] = TRUE;
			}

			$result_data['data'] = $cash_result['result_data'];
		}

		return $result_data;
	}

/**
 * 複寫付款結果
 *
 * @param   string  $orders_number 		訂單編號
 * @param   array   $receive_data 		回傳資料
 * @return  mixed
 */

	public function overwrite_payment_result($orders_number,$receive_data,$transaction_id,$payment_status=1)
	{
		$filed_data = array('payment_result' => json_encode($receive_data),'transaction_id'=>$transaction_id,'payment_status' => $payment_status, 'payment_time' => $this->now_datetime);

		$data = array(
            'filed_data' => $filed_data,
            'cond' => array('orders_number' => $orders_number)
        );

		$res = $this->common->command('update',$this->table_name,$data);

		return $res;
	}

/**
 * 複寫付款結果
 *
 * @param   string  $orders_number 		訂單編號
 * @param   array   $receive_data 		回傳資料
 * @return  mixed
 */

	public function overwrite_refund_result($orders_number,$receive_data)
	{
		$filed_data = array('refund_result' => json_encode($receive_data),'payment_status' => 9, 'refund_time' => $this->now_datetime);

		$data = array(
            'filed_data' => $filed_data,
            'cond' => array('orders_number' => $orders_number)
        );

		$res = $this->common->command('update',$this->table_name,$data);

		return $res;
	}

/**
 * 取得退費資料
 *
 * @param   string  $orders_number 		訂單編號
 * @return  array
 */

	public function get_refund_data($orders_number)
	{
		$data = array();

		$sql = "SELECT refund_method,refund_instructions,refund_price,refund_date
				FROM {$this->table_name}
				WHERE orders_number = '{$orders_number}'";
		$res = $this->common->get_data($sql,array(),'SINGEL');

		if($res['num_rows'] == 1) {
			$data = $res['result_data'];
		}

		return $data;
	}

/**
 * 取得退費資料
 *
 * @param   string   $orders_number 		訂單編號
 * @return  booled
 */

	public function get_credit_data($orders_number)
	{
		$data = array();

		$sql = "SELECT payment_status,payment_time,payment_method,orders_total,credit_code,id,cash_result,tradeno
				FROM {$this->table_name}
				WHERE orders_number = '{$orders_number}'";
		$res = $this->common->get_data($sql,array(),'SINGEL');

		if($res['num_rows'] == 1) {
			$data = $res['result_data'];
		}

		return $data;
	}
}
?>