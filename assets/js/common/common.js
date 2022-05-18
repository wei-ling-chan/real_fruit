/*
| -------------------------------------------------------------------
| 定義公用JS
| -------------------------------------------------------------------
| 共用的皆可定義於此，方便管理
|
| -------------------------------------------------------------------
*/

/**
 * 只可輸入數字
 *
 * @param   element     e              元素
 * @param   string      content        輸入內容
 * @return  boolen
 */

	function ValidateNumber(e, content)
	{
	    if (!/^\d+[.]?\d*$/.test(content))
	    {
	        $(e).val(/^\d+[.]?\d*/.exec($(e).val()));
	    }

	    return false;
	}

/**
 * 連續觸發事件時執行最後一次觸發的事件。
 * 後一次事件會覆蓋前一次事件，如果超過指定時間還沒有新的事件，就執行最後一個事件
 *
 * @param   string      id       名稱
 * @param   function    fn       執行函式
 * @param   int         wait     等待秒數
 */

	function delay_till_last(id, fn, wait)
    {
	    if (_timer[id]) {
	        window.clearTimeout(_timer[id]);
	        delete _timer[id];
	    }

	    return _timer[id] = window.setTimeout(function() {
	        fn();
	        delete _timer[id];
	    }, wait);
	}

/**
 * 焦點在單選下的文字輸入框時將指定的單選選取
 *
 * @param   string      elem_name       元素名稱
 */

    function radio_text_focus(elem_name)
    {
        $('#' + elem_name).prop('checked',true);
    }

//系統設定
function ajax_system_steeing_data_update(table, field, obj, id, banner_type) {
	var csrf_test_name = $('.csrf_test_name').val();

	if ($(obj).prop('checked') == false) {

		if (banner_type == 1) {
			var value = 2;
		} else {
			var value = 1;
		}
	} else {
		var value = banner_type;
	}

	if (value == 1) {

		$("#banner_type_1").prop('checked', true);
		$("#banner_type_2").prop('checked', false);
	} else {
		$("#banner_type_2").prop('checked', true);
		$("#banner_type_1").prop('checked', false);
	}

	$.post('/ajax/ajax_common/database_data_update', { 'table': table, 'field': field, 'value': value, 'id': id, 'csrf_test_name': csrf_test_name }, function (res) {
		if (res['result'] == 1) {        //刪除後重新整理
			$('.csrf_test_name').val(res['csrf_data']['hash']);
		}
	}, 'json');
}
