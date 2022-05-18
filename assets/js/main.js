$(function(){

    /*-----------------------------------------------------------------
        滑動至指定區塊
    -----------------------------------------------------------------*/

    $('.goTop').on('click', function () {
        var speed = 500;
        $("html, body").animate({ scrollTop: 0 }, speed, "swing");
        return false;
    });


    /*-----------------------------------------------------------------
       使用者捲動偵測 On Scroll
    -----------------------------------------------------------------*/
    $(window).on('load scroll', function (e) {
        var top = $(window).scrollTop();
        if (top > 20 ) {
            $('body').addClass('scrolling');
        } else {
            $('body').removeClass('scrolling');
        }
    });


    /*-----------------------------------------------------------------
       滾動視差
    -----------------------------------------------------------------*/
    new WOW().init();

    // 遮罩效果
    // setTimeout(() => {
    //     $('body').addClass('hidden');
    //     $('.page-mask').addClass('hidden');
    // }, 1000);
    // setTimeout(() => {
    //     $('body').removeClass('hidden');
    //     $('.page-mask').remove();
    // }, 2000);

    $('.nav-list a').on('click',function(){
        $(this).toggleClass('active');
        $(this).parent('.list-item').toggleClass('active');
    });
    $('.nav-list li').hover(function(){
        $(this).addClass('hover')
    },function(){
        $(this).removeClass('hover')
    })
});

