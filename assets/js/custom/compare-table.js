$(function () {

    $(".jquery-mCustomScrollbar-x").mCustomScrollbar({
        axis: "x",
        theme: "light-3",
        autoDraggerLength: true,
        advanced: { autoExpandHorizontalScroll: true },
        callbacks: {
            onInit: function () {
                checkScrollBar();
            }
        }
    });
    // $('.compare-btn, .inquiry-btn').on('click', function () {
    //     $(this).toggleClass('active');
    // })
    $(document).on('scroll', function () {
        checkScrollBar();
    });
    $(window).on('resize', function () {
        checkScrollBar();
    });
});

function checkScrollBar() {
    $footer = $('.footer');
    $win = $(window);
    $doc = $(document);
    var footerScrollTop = $footer.offset().top;
    var footerH = $footer.outerHeight();
    if (($win.outerHeight() + $win.scrollTop()) > ($doc.outerHeight() - footerH - 40)) {
        $('.page').removeClass('fixed-scrollbar');
    } else {
        $('.page').addClass('fixed-scrollbar');
    }
}0

function less(el) {
    var inputEl = $(el).closest('.num').find('input');
    var val = inputEl.val() * 1;
    if (val > 1) {
        inputEl.val(val - 1);
    } else {
        swal({
            title: '最小值為1',
            confirmButtonText: '確定',
            confirmButtonClass: 'btn btn-primary　mr5',
            buttonsStyling: false
        })
    }
}
function add(el) {
    var inputEl = $(el).closest('.num').find('input');
    var val = inputEl.val() * 1;
    inputEl.val(val + 1);
}
