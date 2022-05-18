<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Unit_test extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}
	}

// 購物車-----------------------------------------------------------------------------------------------------------

	public function shopping_cart()
	{
        $this->load->library('unit_test');

        $this->load->library('shopping/shopping_cart');
        $items_data = array(
            'product_category_id' => 20,
            'product_id' => 17,
            'product_spec_id' => 145,
            'amount' => 1
        );
        $res = $this->shopping_cart->change_items($items_data);

        $items_data = array(
            'product_category_id' => 17,
            'product_id' => 22,
            'product_spec_id' => 456,
            'amount' => 3
        );
        $this->shopping_cart->change_items($items_data);


        $this->shopping_cart->delete_items(22, 456);

        $items_data = array(
            'product_category_id' => 17,
            'product_id' => 22,
            'product_spec_id' => 456,
            'amount' => 2
        );
        $this->shopping_cart->change_items($items_data);
        $res = $this->shopping_cart->get_items();

        $test_note =  '<p>測試條件: 新增「測試產品123」 * 1，新增「不鏽鋼鍋組」 * 3，刪除「不鏽鋼鍋組」，新增「不鏽鋼鍋組」 * 2</p>';

        // 顯示購物車詳細資料
        //muki_printr($_SESSION['shopping_cart']);

        // 測試單元1
        $this->unit->run(2, $res['num_rows'], "測試購物車數字: 運算值為{$res['num_rows']}，正確值為2",$test_note);

        // 測試單元2
        $this->unit->run(10050, $res['total_price'], "測試購物車總金額: 運算值為{$res['total_price']}，正確值為10050", $test_note);

        // 清空購物車產品
        //$this->shopping_cart->destroy_items();

        // 顯示報告
        echo $this->unit->report();
    }
}