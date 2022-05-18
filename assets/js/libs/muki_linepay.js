/*-----------------------------------------------------------------------------*/
/**
 * LINE
 *
 * @Class GetMobileInfo
 */
function ActiveLinePay() {
	this.initialize.apply(this, arguments);
}

ActiveLinePay.prototype = Object.create(Interface.prototype);
ActiveLinePay.constructor = ActiveLinePay;

ActiveLinePay.prototype.initialize = function(callBack) {
	Interface.prototype.initialize.call(this, callBack);
}

ActiveLinePay.prototype.iOS = function() {
	this._function = 'mukiActiveLinePay';
	this.iBridge();
}

ActiveLinePay.prototype.android = function() {
	this.androidBridge();
	if( window.JS ){
		window.JS.getAppInfo(this._data[0]);
	}
}