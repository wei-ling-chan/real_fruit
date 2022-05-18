<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


/**
 * Line Pay
 *
**/

class Cash_linepay
{
    protected $CI;

    public function __construct($config = array())
    {
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();
        $this->is_test = 1;

        // 取得金流資訊
        $cash_flow_info = array();
        if($this->is_test == 1){
            $cash_flow_info = array(
                'base_url' => 'https://sandbox-api-pay.line.me',       // 測試網址
                'channelId' => '1656876729', //1656111970 
                'channelSecret' => 'e82b1c326e92f00cd7acc7332e8b4e86',//5d82cabe097aadfbce62b2a61e402738 
            );
        }
        else{
            $cash_flow_info = array(
                'base_url' => 'https://api-pay.line.me',
                'channelId' => '1656111970',
                'channelSecret' => '5d82cabe097aadfbce62b2a61e402738',
            );
        }
        $this->cash_flow_info = $cash_flow_info;//$this->CI->config->item('cash_flow_info');

         // 讀取金流model
        $this->CI->load->model('cash_flow_model');
        $this->cash_flow_model = $this->CI->cash_flow_model;

        $this->CI->load->model('common/common');
        $this->common = $this->CI->common;
    }

    protected static $apiUris = [
        'request' => '/v3/payments/request',
        'confirm' => '/v3/payments/{transactionId}/confirm',
        'refund' => '/v3/payments/{transactionId}/refund',
        'details' => '/v3/payments',
        'check' => '/v3/payments/requests/{transactionId}/check',
        'authorizationsCapture' => '/v3/payments/authorizations/{transactionId}/capture',
        'authorizationsVoid' => '/v3/payments/authorizations/{transactionId}/void',
        'preapproved' => '/v3/payments/preapprovedPay/{regKey}/payment',
        'preapprovedCheck' => '/v3/payments/preapprovedPay/{regKey}/check',
        'preapprovedExpire' => '/v3/payments/preapprovedPay/{regKey}/expire',
        'oneTimeKeysPay' => '/v2/payments/oneTimeKeys/pay',
        'ordersCheck' => '/v2/payments/orders/{orderId}/check',
        'ordersVoid' => '/v2/payments/orders/{orderId}/void',
        'ordersCapture' => '/v2/payments/orders/{orderId}/capture',
        'ordersRefund' => '/v2/payments/orders/{orderId}/refund',
        'authorizations' => '/v2/payments/authorizations',
        'detailsV2' => '/v2/payments',
    ];

    protected static $returnCode = [
        'error' => [
            '1101'=>'買家不是LINE Pay的用戶',
            '1102'=>'買方被停止交易',
            '1104'=>'此商家不存在',
            '1105'=>'此商家無法使用 LINE Pay',
            '1106'=>'標頭(Header)資訊錯誤',
            '1110'=>'無法使用的信用卡',
            '1124'=>'金額錯誤 (scale)',
            '1141'=>'付款帳戶狀態錯誤',
            '1142'=>'Balance餘額不足',
            '1145'=>'正在進行付款',
            '1150'=>'交易記錄不存在',
            '1152'=>'該transactionId的交易記錄已經存在',
            '1153'=>'付款request時的金額與申請confirm的金額不一致',
            '1154'=>'買家設定為自動付款的信用卡暫時無法使用',
            '1155'=>'交易編號不符合退款資格',
            '1159'=>'無付款申請資訊',
            '1163'=>'可退款日期已過無法退款',
            '1164'=>'超過退款額度',
            '1165'=>'已經退款而關閉的交易',
            '1169'=>'用來確認付款的資訊錯誤（請訪問LINE Pay設置付款方式與密碼認證）',
            '1170'=>'使用者帳戶的餘額有變動',
            '1172'=>'該訂單編號(orderId)的交易記錄已經存在',
            '1177'=>'超過允許查詢的交易數目 (100筆)',
            '1178'=>'商家不支援該貨幣',
            '1179'=>'無法處理的狀態',
            '1180'=>'付款時限已過',
            '1183'=>'付款金額不能小於 0',
            '1184'=>'付款金額比付款申請時候的金額還大',
            '1190'=>'regKey 不存在',
            '1193'=>'regKey 已過期',
            '1194'=>'此商家無法使用自動付款',
            '1197'=>'已在處理使用 regKey 進行的付款',
            '1198'=>'API重覆呼叫，或者授權更新過程中，呼叫了Capture API（請幾分鐘後重試一下）',
            '1199'=>'內部請求錯誤',
            '1264'=>'LINE Pay Money相關錯誤',
            '1280'=>'信用卡付款時候發生了臨時錯誤',
            '1281'=>'信用卡付款錯誤',
            '1282'=>'信用卡授權錯誤',
            '1283'=>'因有異常交易疑慮暫停交易，請洽LINE Pay客服確認',
            '1284'=>'暫時無法以信用卡付款',
            '1285'=>'信用卡資訊不完整',
            '1286'=>'信用卡付款資訊不正確',
            '1287'=>'信用卡已過期',
            '1288'=>'信用卡的額度不足',
            '1289'=>'超過信用卡付款金額上限',
            '1290'=>'超過一次性付款的額度',
            '1291'=>'此信用卡已被掛失',
            '1292'=>'此信用卡已被停卡',
            '1293'=>'信用卡驗證碼 (CVN) 無效',
            '1294'=>'此信用卡已被列入黑名單',
            '1295'=>'信用卡號無效',
            '1296'=>'無效的金額',
            '1298'=>'信用卡付款遭拒絕',
            '2101'=>'參數錯誤',
            '2102'=>'JSON 資料格式錯誤',
            '9000'=>'內部錯誤'
        ],
        'payment_status' => [
            '0000'=>'授權尚未完成',
            '0110'=>'授權完成 - 現在可以呼叫Confirm API',
            '0121'=>'該交易已被用戶取消，或者超時取消（20分鐘）- 交易已經結束了',
            '0122'=>'付款失敗 - 交易已經結束了',
            '0123'=>'付款成功 - 交易已經結束了',
            '1104'=>'此商家不存在',
            '1105'=>'此商家處於無法使用LINE Pay的狀態',
            '9000'=>'內部錯誤'
        ],
    ];

// 金流相關function----------------------------------------------------------------------------------------

    /**
     * 建立金流訂單
     *
     * @param   array   $orders_data        訂單資料
     * @param   array   $orders_detail_data  訂單明細資料
     * @param   string  $url_data           網址資料(return_url:回傳結果網址、payment_url:付款資訊網址)
     *
     *  $linepay_orders_data參數資料
     *
     *  amount   Number      Y   付款金額
     *      = sum(packages[].amount) + sum(packages[].userFee) + options.shipping.feeAmount
     *  currency    String  3   Y   貨幣（ISO 4217）
     *      支援貨幣：USD、JPY、TWD、THB
     *  orderId String  100 Y   商家訂單編號 商家管理的唯一ID
     *  packages[].id   String  50  Y   Package list的唯一ID
     *  packages[].amount   Number      Y   一個Package中的商品總價
     *      =sum(products[].quantity * products[].price)
     *  packages[].userFee  Number      N   手續費：在付款金額中含手續費時設定
     *  packages[].name String  100 N   Package名稱 （or Shop Name）
     *  packages[].products[].id    String  50  N   商家商品ID
     *  packages[].products[].name  String  4000    Y   商品名
     *  packages[].products[].imageUrl  String  500 N   商品圖示的URL
     *  packages[].products[].quantity  Number      Y   商品數量
     *  packages[].products[].price Number      Y   各商品付款金額
     *  packages[].products[].originalPrice Number      N   各商品原金額
     *  redirectUrls.appPackageName String  4000    N   在Android環境切換應用時所需的資訊，用於防止網路釣魚攻擊（phishing）
     *  redirectUrls.confirmUrl String  500 Y   使用者授權付款後，跳轉到該商家URL
     *  redirectUrls.confirmUrlType String      N   使用者授權付款後，跳轉的confirmUrl類型
     *  redirectUrls.cancelUrl  String  500 Y   使用者通過LINE付款頁，取消付款後跳轉到該URL
     *  options.payment.capture Boolean     N   是否自動請款
     *      true(預設)：呼叫Confirm API，統一進行授權/請款處理
     *      false：呼叫Confirm API只能完成授權，需要呼叫Capture API完成請款
     *  options.payment.payType String      N   付款類型
     *      NORMAL/PREAPPROVED
     *  options.display.locale  String      N   等待付款頁的語言程式碼
     *      預設為英文（en）支援語言：en、ja、ko、th、zh_TW、zh_CN
     *  options.display.checkConfirmUrlBrowser  Boolean     N   檢查將用於訪問confirmUrl的瀏覽器
     *      true：如果跟請求付款的瀏覽器不同，引導使用LINE Pay請求付款的瀏覽器
     *      false：無需檢查瀏覽器，直接訪問confirmUrl
     *
    **/

    public function create_cash_orders($orders_data,$orders_detail_data,$url_data)
    {
        // 取出金流編號，如果金流編號不為空值，就將訂單編號改成金流編號
        $credit_code = $this->cash_flow_model->get_credit_code($orders_data['orders_number']);

        // 複寫金流編號
        $credit_code = $this->cash_flow_model->overwrite_credit_code($orders_data['orders_number'],$credit_code,'');

        if($credit_code != '') {
            $orders_data['orders_number'] = $credit_code;
        }

        $products = array();
        // 商品明細資料分析
        foreach($orders_detail_data as $k => $v){
            $products[] = array(
                'id' => $v['product_id'],
                'name' => $v['product_name'],
                'imageUrl' => isset($v['product_img']) ? $v['product_img'] : '',
                'quantity' => $v['amount'],
                'price' => $v['sales_price'],
            );
        }

        // 傳送訂單資料
        $linepay_orders_data = array(
            'amount' => $orders_data['orders_total']+0,
            'currency' => 'TWD',
            'orderId' => $orders_data['orders_number'],
            'packages' => array(
                array(
                    'id' => $orders_data['id'],// 1
                    'amount' => $orders_data['orders_total']+0,
                    'products' => $products
                ),
            ),
            'redirectUrls' =>array(
                'confirmUrl' => $url_data['confirmUrl'], // 完成後導回URL
                'cancelUrl' => $url_data['cancelUrl'] // 取消後導回URL
            ),
            'options' => array(
                'display' => array(
                    'locale' => 'zh_TW',

                ),
            )
        );
        // muki_printr($linepay_orders_data);
        // exit;
        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $linepay_orders_data = json_encode($linepay_orders_data,JSON_UNESCAPED_UNICODE);
        } else {
            $linepay_orders_data = json_encode($linepay_orders_data);
        }

        $authNonce = date('c').uniqid('-');
        $uri = self::$apiUris['request'];
        $authMacText = $this->cash_flow_info['channelSecret'] . $uri . $linepay_orders_data . $authNonce;
        $base64_hmac_sha256 = base64_encode(hash_hmac('sha256', $authMacText, $this->cash_flow_info['channelSecret'], true));

        $headers = array(
            'Content-Type: application/json',
            'X-LINE-ChannelId:'.$this->cash_flow_info['channelId'],
            'X-LINE-Authorization-Nonce:'.$authNonce,
            'X-LINE-Authorization:'.$base64_hmac_sha256
        );
        //curl connection
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->cash_flow_info['base_url'].$uri);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $linepay_orders_data);

        $result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        $result_data = array(
            'result' => true,
            'data' => array(),
            'error_message' => '',
        );

        if ($errno == 0) {
            $result = json_decode($result,TRUE);
            $result_data['data'] = $result;
            if ($result['returnCode'] == '0000') {
                $result_data['result'] = true;
            }else{
                $result_data['result'] = false;
                $result_data['error_message'] = isset(self::$returnCode['error'][$result['returnCode']]) ? self::$returnCode['error'][$result['returnCode']] : '未知錯誤，代碼:'.$result['returnCode'] ;
            }
        }else{
            $result_data['result'] = false;
            $result_data['error_message'] = '呼叫LinePay失敗，請稍後再嘗試';
        }

        return $result_data;
    }


    /**
     * 確認完成訂單
     *
     *
     *  $linepay_orders_data參數資料
     *
     *  amount  Number      Y   付款金額
     *  currency    String  3   Y   貨幣(ISO 4217)
     *  支援下列貨幣：
     *  USD
     *  JPY
     *  TWD
     *  THB
     *
     */
    public function confirm_orders($confirm_data)
    {
        // 用orderID 取的 訂單金額
        $order_id = $confirm_data['order_id'];
        $transactionId = $confirm_data['transactionId'];

        // 紀錄訂單編號
        $orders_number = substr($order_id,0,14);
        $amount = $this->common->get_data_f1('orders_total','orders','orders_number = ?',array($orders_number));

        // 傳送訂單資料
        $request_body = array(
            'amount' => $amount,
            'currency' => 'TWD',
        );

        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $request_body = json_encode($request_body,JSON_UNESCAPED_UNICODE);
        } else {
            $request_body = json_encode($request_body);
        }

        $authNonce = date('c').uniqid('-');
        $uri = self::$apiUris['confirm'];
        $uri = str_replace("{transactionId}",$transactionId,$uri);
        $authMacText = $this->cash_flow_info['channelSecret'] . $uri . $request_body . $authNonce;
        $base64_hmac_sha256 = base64_encode(hash_hmac('sha256', $authMacText, $this->cash_flow_info['channelSecret'], true));

        $headers = array(
            'Content-Type: application/json',
            'X-LINE-ChannelId:'.$this->cash_flow_info['channelId'],
            'X-LINE-Authorization-Nonce:'.$authNonce,
            'X-LINE-Authorization:'.$base64_hmac_sha256
        );
        //curl connection
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->cash_flow_info['base_url'].$uri);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_body);

        $result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        $result_data = array(
            'result' => true,
            'data' => array(),
            'error_message' => '',
        );

        if ($errno == 0) {
            $result = json_decode($result,TRUE);
            $result_data['data'] = $result;
            if ($result['returnCode'] == '0000') {
                $result_data['result'] = true;
                $this->cash_flow_model->overwrite_payment_result($orders_number,$result,$transactionId);
            }else{
                $result_data['result'] = false;
                $result_data['error_message'] = isset(self::$returnCode['error'][$result['returnCode']]) ? self::$returnCode['error'][$result['returnCode']] : '未知錯誤，代碼:'.$result['returnCode'] ;
            }
        }else{
            $result_data['result'] = false;
            $result_data['error_message'] = '呼叫LinePay失敗，請稍後再嘗試';
        }

        return $result_data;
    }

    public function void($transactionId)
    {
        $uri = self::$apiUris['authorizationsVoid'];
        $uri = str_replace("{transactionId}",$transactionId,$uri);

        $authNonce = date('c').uniqid('-');
        $authMacText = $this->cash_flow_info['channelSecret'] . $uri . "" . $authNonce;
        $base64_hmac_sha256 = base64_encode(hash_hmac('sha256', $authMacText, $this->cash_flow_info['channelSecret'], true));

        $headers = array(
            'Content-Type: application/json',
            'X-LINE-ChannelId:'.$this->cash_flow_info['channelId'],
            'X-LINE-Authorization-Nonce:'.$authNonce,
            'X-LINE-Authorization:'.$base64_hmac_sha256
        );

        //curl connection
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->cash_flow_info['base_url'].$uri);
        // curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // curl_setopt($ch, CURLOPT_POSTFIELDS, $linepay_orders_data);

        $result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);
        muki_printr($result);
        exit;

        $result_data = array(
            'result' => true,
            'data' => array(),
            'error_message' => '',
        );

        $result = json_decode($result,TRUE);

        if ($errno == 0) {
            $result_data['data'] = $result;
            if ($result['returnCode'] == '0000') {
                $result_data['result'] = true;
            }else{
                $result_data['result'] = false;
                $result_data['error_message'] = isset(self::$errorCode[$result['returnCode']]) ? self::$errorCode[$result['returnCode']] : '未知錯誤，代碼:'.$result['returnCode'] ;
            }
        }else{
            $result_data['result'] = false;
            $result_data['error_message'] = '呼叫LinePay失敗，請稍後再嘗試';
        }

        return $result;
    }

    public function refund($orders_data)
    {   
        // 以訂單資訊取得transactionId & refundAmount
        $orders_number = $orders_data['orders_number'];
        $transactionId = $orders_data['transaction_id'];
        $refundAmount = $orders_data['orders_total']+0;

        $uri = self::$apiUris['refund'];
        $uri = str_replace("{transactionId}",$transactionId,$uri);

        // 傳送訂單資料
        $request_body = array(
            'refundAmount' => $refundAmount,
        );

        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $request_body = json_encode($request_body,JSON_UNESCAPED_UNICODE);
        } else {
            $request_body = json_encode($request_body);
        }

        $authNonce = date('c').uniqid('-');
        $authMacText = $this->cash_flow_info['channelSecret'] . $uri . $request_body . $authNonce;
        $base64_hmac_sha256 = base64_encode(hash_hmac('sha256', $authMacText, $this->cash_flow_info['channelSecret'], true));

        $headers = array(
            'Content-Type: application/json',
            'X-LINE-ChannelId:'.$this->cash_flow_info['channelId'],
            'X-LINE-Authorization-Nonce:'.$authNonce,
            'X-LINE-Authorization:'.$base64_hmac_sha256
        );

        //curl connection
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->cash_flow_info['base_url'].$uri);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_body);

        $result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        $result_data = array(
            'result' => true,
            'data' => array(),
            'error_message' => '',
        );

        $result = json_decode($result,TRUE);

        if ($errno == 0) {
            $result_data['data'] = $result;
            if ($result['returnCode'] == '0000') {
                $result_data['result'] = true;
                // 回寫退款資料
                $this->cash_flow_model->overwrite_refund_result($orders_number,$result);
            }else{
                $result_data['result'] = false;
                $result_data['error_message'] = isset(self::$errorCode[$result['returnCode']]) ? self::$errorCode[$result['returnCode']] : '未知錯誤，代碼:'.$result['returnCode'] ;
            }
        }else{
            $result_data['result'] = false;
            $result_data['error_message'] = '呼叫LinePay失敗，請稍後再嘗試';
        }

        return $result_data;
    }

    public function payment_status_check($transactionId)
    {
        $uri = self::$apiUris['check'];
        $uri = str_replace("{transactionId}",$transactionId,$uri);

        $authNonce = date('c').uniqid('-');
        $authMacText = $this->cash_flow_info['channelSecret'] . $uri . "" . $authNonce;
        $base64_hmac_sha256 = base64_encode(hash_hmac('sha256', $authMacText, $this->cash_flow_info['channelSecret'], true));

        $headers = array(
            'Content-Type: application/json',
            'X-LINE-ChannelId:'.$this->cash_flow_info['channelId'],
            'X-LINE-Authorization-Nonce:'.$authNonce,
            'X-LINE-Authorization:'.$base64_hmac_sha256
        );

        //curl connection
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->cash_flow_info['base_url'].$uri);
        // curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // curl_setopt($ch, CURLOPT_POSTFIELDS, $linepay_orders_data);

        $result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);
        // muki_printr($result);
        // exit;

        $result_data = array(
            'result' => true,
            'data' => array(),
            'error_message' => '',
        );

        $result = json_decode($result,TRUE);

        if ($errno == 0) {
            $result_data['data'] = $result;
            if ($result['returnCode'] == '0000') {
                $result_data['result'] = true;
            }else{
                $result_data['result'] = false;
                $result_data['error_message'] = isset(self::$errorCode[$result['returnCode']]) ? self::$errorCode[$result['returnCode']] : '未知錯誤，代碼:'.$result['returnCode'] ;
            }
        }else{
            $result_data['result'] = false;
            $result_data['error_message'] = '呼叫LinePay失敗，請稍後再嘗試';
        }

        return $result;
    }


}