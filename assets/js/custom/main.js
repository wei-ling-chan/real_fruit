

// template
const globalTemplate = ($('#global-template').length && $('#global-template')[0].content) ? $('#global-template')[0].content : $('#global-template').length ? $('#global-template')[0] : null;


const Device = {
    list: {
        ios: {
            name: 'ios',
            test: function () {
                return [
                    'iPad Simulator',
                    'iPhone Simulator',
                    'iPod Simulator',
                    'iPad',
                    'iPhone',
                    'iPod'
                ].includes(navigator.platform)
                    // iPad on iOS 13 detection
                    || (navigator.userAgent.includes("Mac") && "ontouchend" in document)
            }
        },
        devtoolMode: {
            name: 'devtool-mode',
            test: function () {
                var opened = false;
                var result = null;
                var devtools = function () { };
                devtools.toString = function () {
                    if (!opened) {
                        result = true;
                    }
                    opened = true;
                }
                devtools.toString()

                return result;
            }
        },
        ie: {
            name: 'ie',
            test: function () {
                var ua = window.navigator.userAgent;
                var msie = ua.indexOf("MSIE ");

                return msie > 0 || !!navigator.userAgent.match(/Trident.*rv\:11\./)
            }
        },
        agentPc: {
            name: 'agent-pc',
            test: function () {
                return !/(Android|iPhone|iPad|iPod|iOS)/i.test(window.navigator.userAgent)
            }
        },
        agentMobile: {
            name: 'agent-mobile',
            test: function () {
                return /(Android|iPhone|iPad|iPod|iOS)/i.test(window.navigator.userAgent)
            }
        },
        mobileSize: {
            name: 'mobile-size',
            test: function () {
                return window.innerWidth <= 1199.98 ? true : false;
            }
        }
    },
    init: function () {
        var that = this;

        function test() {
            var list = that.list;

            for (device in that.list) {
                var jsName = 'is' + device[0].toUpperCase() + device.slice(1, device.length);
                var cssName = 'is-' + list[device].name;
                that[jsName] = null;

                if (list[device].test()) {

                    $('body').addClass(cssName)

                    that[jsName] = true;

                } else {
                    $('body').removeClass(cssName)

                    that[jsName] = false;
                }
            }
        }

        test()

        $(window).on('resize', function () {
            test()
        })

    },
}

// view
const View = {
    init: function () {
        var h = window.innerHeight;
        document.documentElement.style.setProperty('--window-innerHeight', h + 'px');
    }
}

const Scrollbar = {
    refresh: function () {
        var that = this;
        var scrollBarWidth = getScrollbarWidth();
        document.documentElement.style.setProperty('--scrollbar-width', scrollBarWidth + 'px');
        that.scrollBarWidth = scrollBarWidth;
    },
    init: function () {
        var that = this;
        this.refresh()

        $(window).on('resize', function () {
            that.refresh()
        });
    }
}

// 無資料
function NoDataBox() {
    this.initialize.apply(this, arguments);
}

NoDataBox.prototype.initialize = function(setting){
    var template = $($(globalTemplate).find('.no-data-box')[0].outerHTML).removeClass('d-none');

    if ( setting ) {
        if ( setting.img ) {
            template.find('img').attr('src',setting.img)
        }
        if ( setting.title ) {
            template.find('.box-title').text(setting.title)
        }

        if ( setting.class ) {
            template.addClass(setting.class);
        }
    }

    this.$el = template
};


// Muki 通用 modal
function MukiModal() {
    this.initialize.apply(this, arguments);
}
MukiModal.zIndexBase = 1050;
MukiModal.mergePreDefinedSetting = function () {
    var result = {}
    Array.prototype.forEach.call(arguments, function (obj, idx) {
        result = $.extend(true, {}, result, obj)
    })
    return result;
}
MukiModal.prototype.initialize = function (setting) {
    var defaultSetting = {
        // modal
        el: '.modal',
        // clone
        clone: true,
        // 確認
        confirmBtn: '.btn-modal-confirm',
        // 取消
        cancelBtn: '.btn-modal-cancel'
    };
    this.id = String(new Date().getTime());
    this.newSetting = $.extend(true, {}, defaultSetting, setting);
    var $modal = this.generateModal();
    this.$modal = $modal;
    this.bindEventListener();

    // save instance
    this.$modal.data('mukiModal', this);

    if ('function' == typeof this.newSetting.onInited) {
        this.newSetting.onInited();
    }
}

MukiModal.prototype.show = function (setting) {
    var zIndexTarget = null
    if (this.$modal.parent().is('form')) {
        zIndexTarget = this.$modal.parent();
        zIndexTarget.css('position', 'relative');
    } else {
        zIndexTarget = this.$modal
    }
    zIndexTarget.css('z-index', MukiModal.zIndexBase + parseInt($('.modal.show').length) + 1)
    this.$modal.modal('show');
}

MukiModal.prototype.hide = function (setting) {
    var zIndexTarget = null
    if (this.$modal.parent().is('form')) {
        zIndexTarget = this.$modal.parent();
    } else {
        zIndexTarget = this.$modal
    }
    this.$modal.modal('hide');
    zIndexTarget.css('z-index', '')
    zIndexTarget.css('position', '');
}

MukiModal.prototype.onShow = function () { }
MukiModal.prototype.onShown = function () { }
MukiModal.prototype.onHide = function () { }
MukiModal.prototype.onHidden = function () { }

MukiModal.prototype.bindEventListener = function (setting) {
    var that = this;
    var $modal = this.$modal;

    // confirm
    if ('string' === typeof this.newSetting.confirmBtn) {
        $modal.on('click', this.newSetting.confirmBtn, function () {
            if ('function' === typeof that.newSetting.onConfirm) {
                that.newSetting.onConfirm.call(that, that.getModalData())
            }
        })
    } else {
        $(this.newSetting.confirmBtn).click(function () {
            if ('function' === typeof that.newSetting.onConfirm) {
                that.newSetting.onConfirm.call(that, that.getModalData())
            }
        })
    }

    // cancel
    if ('string' === typeof this.newSetting.cancelBtn) {
        $modal.on('click', this.newSetting.cancelBtn, function () {
            if ('function' === typeof that.newSetting.onCancel) {
                that.newSetting.onCancel.call(that, that.getModalData())
            }
        })
    } else {
        $(this.newSetting.cancelBtn).click(function () {
            if ('function' === typeof that.newSetting.onCancel) {
                that.newSetting.onCancel.call(that, that.getModalData())
            }
        })
    }

    // show.bs.modal
    $modal.on('show.bs.modal', function () {
        var data = that.getModalData();
        // 實體層級事件監聽
        that.onShow(data)

        if ('function' === typeof that.newSetting.onShow) {
            // 實體層級事件監聽
            that.newSetting.onShow.call(that, data)
        }
    })

    // shown.bs.modal
    $modal.on('shown.bs.modal', function () {
        var data = that.getModalData();
        that.onShown(data)

        if ('function' === typeof that.newSetting.onShown) {
            that.newSetting.onShown.call(that, data)
        }
    })

    // hide.bs.modal
    $modal.on('hide.bs.modal', function () {
        var data = that.getModalData();
        that.onHide(data)

        if ('function' === typeof that.newSetting.onHide) {
            that.newSetting.onHide.call(that, data)
        }
    })

    // hidden.bs.modal
    $modal.on('hidden.bs.modal', function () {
        var data = that.getModalData();
        that.onHidden(data)

        if ('function' === typeof that.newSetting.onHidden) {
            that.newSetting.onHidden.call(that, data)
        }
    })

}

MukiModal.prototype.getModalData = function () {
    var $modal = this.$modal;

    var form = $modal.is('form') ? $modal : $modal.find('form').length > 0 ? $modal.find('form') : null

    if (!form) {
        if ($modal.parent().is('form')) {
            form = $modal.parent()
        }
    }

    var data = form.serializeObject();

    return data;
}

MukiModal.prototype.generateModal = function () {
    var targetModal = this.newSetting.el;
    var temp;
    var id = this.id;
    if (this.newSetting.clone) {
        temp = $($(targetModal)[0].outerHTML).appendTo('body');
    } else {
        temp = $(targetModal)
    }

    // 支援 seriealizeObject 操作
    if (!temp.is('form') && temp.find('form').length == 0 && !temp.parent().is('form')) {
        temp = temp.wrapAll('<form></form>')
    }

    temp.attr('data-id', id);
    return temp;
}


// 影片播放
function MediaPlayModal() {
    this.initialize.apply(this, arguments);
}

MediaPlayModal.prototype = Object.create(MukiModal.prototype);
MediaPlayModal.prototype.initialize = function (setting) {
    var defaultSetting = {
        el: $('.media-play-modal'),
        // videoOd: '',
        // cover: '/img/demo.png',
        embedResponsiveItemHtml: '',
    }
    var that = this;
    MukiModal.prototype.initialize.call(this, MukiModal.mergePreDefinedSetting(defaultSetting, setting));

    var videoId = this.newSetting.videoId;
    var cover = this.newSetting.videoId;
    var embedResponsiveItemHtml = this.newSetting.embedResponsiveItemHtml ||
        '<div class="video youtube hover iframe-hidden" data-id="' + videoId + '" data-cover="' + cover + '">\
        <img class="play" src="/assets/images/icon/play.svg" alt="" srcset="">\
        <img src="" class="youtube-img">\
        <div class="video-duration size-xl sty-gray">02:33:26</div>\
        <div class="video-title size-xl sty-gray"></div>\
    </div>';

    this.$modal.find('.embed-responsive').empty().append(embedResponsiveItemHtml)

    // lazyLoad
    youtubeLazy({
        target: this.$modal.find('.embed-responsive'),
        thumbnails: 'maxres'
    })

    // hide
    this.$modal.on('hidden.bs.modal', function () {
        that.stopMedia();
    })
}


// 櫥窗Swiper
const CabinetSwiper = {
    init: function (setting) {
        var scope = setting.target;
        if (!scope) return;

        var subnailSwiperContainer = $(scope).find('.subnail-swiper .swiper-container');
        var mainSwiperContainer = $(scope).find('.box-media .swiper-container')

        const subnailSwiper = new Swiper(subnailSwiperContainer[0], {
            slidesPerView: 3,
            spaceBetween: 10,
            // 偵測可視
            watchSlidesVisibility: true,
            breakpoints: {
                // when window width is >= 576px
                320: {
                    slidesPerView: 4,
                    spaceBetween: 10
                },
                // 992: {
                //     slidesPerView: 5,
                //     spaceBetween: 15
                // },
                // 1200: {
                //     slidesPerView: 6,
                //     spaceBetween: 20
                // }
            },
            on: {
                afterInit: function () {
                    updateNav(this);
                },
            },
        });

        const mainSwiper = new Swiper(mainSwiperContainer[0], {
            slidesPerView: 1,
            spaceBetween: 0,
            effect: 'fade',
            // 偵測可視
            watchSlidesVisibility: true,
            on: {
                afterInit: function () {
                    youtubeLazy({
                        target: $('.swiper-product-box .video'),
                        durationDisplay: '.video-duration',
                        clickPlay: false,
                        viewCountDisplay: '.count-num',
                        publishAtDisplay: '.date',
                    })
                },
            },
        });

        function updateNav(swiperInstance) {
            var swiper = swiperInstance;
            var prevEl = $(scope).find('.swiper-button-prev');
            var nextEl = $(scope).find('.swiper-button-next');

            var positionStatus = currentSlidePosition();

            if (positionStatus.isVerfyLast) {
                nextEl.addClass('is-hidden')
            } else {
                nextEl.removeClass('is-hidden')
            }

            if (positionStatus.isVerfyFirst) {
                prevEl.addClass('is-hidden')
            } else {
                prevEl.removeClass('is-hidden')
            }
        }

        // 傳入的slide 的 index
        function slideElIndexOfVisibles(slideEl) {
            $(slideEl).index('.swiper-slide-visible');
        }

        // 當前大張照片的 index
        function currentElIndexOfVisibles() {
            $(scope).find('.subnail-swiper .is-active').index('.swiper-slide-visible');
        }

        function currentSlidePosition() {
            var currentActive = $(scope).find('.subnail-swiper .is-active')
            return {
                isVerfyFirst: $(scope).find('.subnail-swiper .swiper-slide').index(currentActive) == 0,
                isVerfyLast: $(scope).find('.subnail-swiper .swiper-slide').index(currentActive) == $(scope).find('.subnail-swiper .swiper-slide').length - 1,
            }
        }

        function currentSlideOnEdge() {
            var currentActive = $(scope).find('.subnail-swiper .is-active')
            return {
                isPrevEdge: $(scope).find('.subnail-swiper .swiper-slide-visible').index(currentActive) == 0,
                isNextEdge: $(scope).find('.subnail-swiper .swiper-slide-visible').last().is(currentActive[0])
            }
        }

        function currentActiveGoNext() {
            var positionStatus = currentSlidePosition();

            if (!positionStatus.isVerfyLast) {
                var nextItem = $(scope).find('.subnail-swiper .is-active').removeClass('is-active').next()
                nextItem.addClass('is-active')
                mainSwiper.slideNext();
                // setLargeImg(nextItem.find('img').attr('src'))
            }
        }

        function currentActiveGoPrev() {
            var positionStatus = currentSlidePosition();

            if (!positionStatus.isVerfyFirst) {
                var prevItem = $(scope).find('.subnail-swiper .is-active').removeClass('is-active').prev()
                prevItem.addClass('is-active')
                mainSwiper.slidePrev();
                // setLargeImg(prevItem.find('img').attr('src'))
            }
        }

        function setLargeImg(src) {
            $(scope).find('.box-media img').attr('src', src)
        }

        function stopPlayingMedia() {
            var ifr = mainSwiper.$el.find('iframe')
            if (ifr.length) {
                // 當前頁面一定是更新過的，故不更新
                if (ifr.closest('.swiper-slide-active').length == 0) {
                    ifr.attr('src', ifr.attr('src'))
                }
            }
        }

        // main swiper 切換時
        mainSwiper.on('slideChange', function () {
            $(subnailSwiper.$el.find('.swiper-slide').eq(mainSwiper.activeIndex)).click();
            stopPlayingMedia();
        });

        // subnail 切換時
        subnailSwiper.on('slideChange', function () {
            updateNav(subnailSwiper)
            stopPlayingMedia();
        });

        $(scope).find('.swiper-button-prev').click(function () {

            currentActiveGoPrev()

            if (currentSlideOnEdge().isPrevEdge && !subnailSwiper.isBeginning) {
                subnailSwiper.slidePrev();
                // mainSwiper.slidePrev();
                // 更換大張照片
            }

            updateNav(subnailSwiper)

        })

        $(scope).find('.swiper-button-next').click(function () {

            currentActiveGoNext();

            if (currentSlideOnEdge().isNextEdge && !subnailSwiper.isEnd) {
                subnailSwiper.slideNext();
                // 更換大張照片
            }

            updateNav(subnailSwiper);
        })

        $(scope).find('.subnail-swiper .swiper-slide').click(function () {
            var clickedSrc = $(this).find('img').attr('src')

            var idx = $(this).index();
            // setLargeImg(clickedSrc)

            mainSwiper.slideTo(idx);

            $(this).addClass('is-active').siblings().removeClass('is-active');

            var edgeStatus = currentSlideOnEdge()

            updateNav(subnailSwiper);

            if (edgeStatus.isPrevEdge && !subnailSwiper.isBeginning) {
                subnailSwiper.slidePrev();
                // 更換大張照片
            }

            if (edgeStatus.isNextEdge && !subnailSwiper.isEnd) {
                subnailSwiper.slideNext();
                // 更換大張照片
            }
        })

        return {
            mainSwiper: mainSwiper,
            subnailSwiper: subnailSwiper
        }
    }
}

// 加減器
const NumberStepper = {
    // 執行遵守 min max 的限制
    makComplyMinMax : function(input, setting){
        var inputEl = $(input);
        var setting = setting || {};
        var minHint = setting.minHint ? setting.minHint : '';
        var maxHint = setting.maxHint ? setting.maxHint : '';

        if ( !inputEl.length ) return;

        var inputAttrMin = inputEl.attr('min') || null;
        var inputAttrMax = inputEl.attr('max') || null;

        var min = setting.min || inputAttrMin;
        var max = setting.max || inputAttrMax;

        min = parseInt(min);
        max = parseInt(max);


        // 檢查資料是否有誤
        if ( min > max ) throw '最小值不可大於最大值'

        var nowVal = parseInt(inputEl.val());
        var newVal = '';

        if ( min ){
            if ( nowVal < min ) {
                newVal = min;
                if (minHint) {
                    swal({ type: 'info', text: minHint })
                }
            }
        }

        if ( max ){
            if ( nowVal > max ) {
                newVal = max;
                if (maxHint) {
                    swal({ type: 'info', text: maxHint })
                }
            }
        }

        if ( newVal ) {
            inputEl.val(newVal)
        }

    },
    create: function (scope, setting) {
        var that = this;
        var defaultSetting = {
            // 加
            addBtn: '.number-stepper-add',
            // 減
            subtractBtn: '.number-stepper-subtract',
            // 數字位置
            numberPlace: '.input-number-stepper',
            // 提示
            minHint: '',
            maxHint: '',
            onAdd: function (data) {

            },
            onSubtract: function (data) {

            }
        }

        var newSetting = $.extend(true, {}, defaultSetting, setting);

        const nameScope = 'number-stepper';

        var scope,
            addBtn,
            subtractBtn,
            numberPlace,
            instance

        function _updateVars() {
            scope = $(scope);
            addBtn = scope.find(newSetting.addBtn);
            subtractBtn = scope.find(newSetting.subtractBtn);
            numberPlace = scope.find(newSetting.numberPlace);
        }

        function _getNewNumber(numberToAdd) {
            var current_number = parseInt(numberPlace.val()) || 0;
            var numberToAdd = parseInt(numberToAdd);

            return current_number + numberToAdd;
        }

        function addNumber(number) {
            var number = number || 1;
            var newNumber = _getNewNumber(number)
            numberPlace.val(newNumber)

            that.makComplyMinMax(numberPlace, {
                maxHint: newSetting.maxHint
            })

            return newNumber
        }

        function subtractNumber(number) {
            var number = number || -1;
            var newNumber = _getNewNumber(number)

            if (newNumber < 0) {
                newNumber = 0;
            }

            numberPlace.val(newNumber)

            that.makComplyMinMax(numberPlace, {
                minHint: newSetting.minHint
            })

            return newNumber
        }

        _updateVars();


        // 沒有目標
        if (scope.length == 0) return;
        // 已經建立
        if (scope.data(nameScope)) return;

        // 手機裝置 數字輸入框
        numberPlace.attr('inputmode', 'numeric')

        // event
        scope.on('click', newSetting.addBtn, function () {

            var oldNumber = parseInt(numberPlace.val()) || 0;
            var newNumber = addNumber();
            var data = {
                oldNumber: oldNumber,
                newNumber: newNumber,
                action: addNumber
            }

            if (instance && instance.onAdd) {
                instance.onAdd(data)
            }

            scope.trigger('add.NumberStepper', data)
        })

        scope.on('click', newSetting.subtractBtn, function () {

            var oldNumber = parseInt(numberPlace.val()) || 0;
            var newNumber = subtractNumber();
            var data = {
                oldNumber: oldNumber,
                newNumber: newNumber
            }

            if (instance && instance.onAdd) {
                instance.onSubtract(data)
            }

            scope.trigger('subtract.NumberStepper', data)
        })

        // instance
        instance = {
            el: scope,
            add: addNumber,
            subtract: subtractNumber,
            onAdd: newSetting.onAdd,
            onSubtract: newSetting.onSubtract,
        }

        // save intance
        scope.data(nameScope, instance);

        return instance;

    }
}


// 取得scrolllbar width
function getScrollbarWidth() {
    const scrollDiv = document.createElement('div')
    scrollDiv.className = "modal-scrollbar-measure"
    document.body.appendChild(scrollDiv)
    const scrollbarWidth = scrollDiv.getBoundingClientRect().width - scrollDiv.clientWidth
    document.body.removeChild(scrollDiv)
    return scrollbarWidth
}


function youtubeLazy(setting) {
    var apiKey = 'AIzaSyDFMcucvSpjcTq7jrXSFmJmX7rxD-ZWg9A';
    var youtubeApi = 'https://www.googleapis.com/youtube/v3/videos'
    var defaultSetting = {
        target: null,
        // 點擊後播放
        clickPlay: true,
        // 封面照緩載
        lazyCoverImg: true,
        durationDisplay: '.video-duration',
        viewCountDisplay: '.video-view-count',
        publishAtDisplay: '.video-upload-date',
        titleDisplay: '.video-title',
        // 格式化
        // publishAtDisplayFormat:function(content){
        //     return content
        // }
        thumbnails: 'standard', // string : default、high、maxres
    }
    var newSetting = $.extend(true, {}, defaultSetting, setting)
    var target = $(newSetting.target);

    var subnailName = null;
    // 封面圖緩載
    var lazyCoverImg = newSetting.lazyCoverImg == true ? true : false;

    // cover
    target.each(function (idx, item) {
        var item = $(item);

        var vidId = $(item).attr('data-id') ? $(item).attr('data-id') : $(item).find('[data-id]').attr('data-id');


        var durationDisplay = item.find(newSetting.durationDisplay);
        var viewCountDisplay = item.find(newSetting.viewCountDisplay);
        var publishAtDisplay = item.find(newSetting.publishAtDisplay);
        var titleDisplay = item.find(newSetting.titleDisplay);

        // 長度顯示
        $.get(youtubeApi + '?id=' + 'epso0A-LjEc' + '&key=' + apiKey + '&part=snippet,contentDetails,statistics',
            function (res) {

                var resItem = res.items[0]

                // 長度
                if (durationDisplay.length) {
                    var duration = parseYoutubeDuration(resItem.contentDetails.duration);

                    var hours = duration.hours;
                    var minutes = duration.minutes;
                    var seconds = duration.seconds;

                    var hoursText = parseInt(hours) ? hours + ':' : '';
                    var minutesText = minutes + ':';
                    var secondsText = seconds;

                    durationDisplay.text(hoursText + minutesText + secondsText);
                }

                // 觀看次數
                if (viewCountDisplay.length) {
                    viewCountDisplay.text(resItem.statistics.viewCount)
                }

                // 發布日期
                if (publishAtDisplay.length) {
                    var rawPublishAt = resItem.snippet.publishedAt.split('T')[0]
                    var finalpublishAt = rawPublishAt ? rawPublishAt.replace(/-/g, '/') : ''
                    publishAtDisplay.text(finalpublishAt)
                }


                // 標題
                if (titleDisplay.length) {
                    titleDisplay.text(resItem.snippet.title)
                }

                item.addClass('video-lazy-done')
            }
        );

        if (item.attr('data-cover')) {
            // 自訂cover
            if (lazyCoverImg) {
                item.find('.youtube-img').addClass('lazy').attr('data-src', item.attr('data-cover'))
            } else {
                item.find('.youtube-img').attr('src', item.attr('data-cover'))
            }
        } else {
            switch (newSetting.thumbnails) {
                case 'default':
                    subnailName = 'default.jpg'
                    break;
                case 'high':
                    subnailName = 'hqdefault.jpg'
                    break;
                case 'maxres':
                    subnailName = 'maxresdefault.jpg'
                    break;
                case 'medium':
                    subnailName = 'mqdefault.jpg'
                    break;
                case 'standard':
                    subnailName = 'sddefault.jpg'
                    break;
                default:
                    break;
            }
            // youtube 預設cover
            if (lazyCoverImg) {
                item.find('.youtube-img').addClass('lazy').attr('data-src', 'http://img.youtube.com/vi/' + vidId + '/' + subnailName)
            } else {
                item.find('.youtube-img').attr('src', 'http://img.youtube.com/vi/' + vidId + '/' + subnailName)
            }
        }

    })

    // 針對設定 lazy load 的，加入套件監控範圍
    lazyLoadInstance.update();

    if (newSetting.clickPlay) {
        target.find('img').on('click', function () {
            var vidId = $(this).attr('data-id') || $(this).closest('[data-id]').attr('data-id') || $(this).find('[data-id]').attr('data-id')
            var parent = $(this).closest('.youtube');
            var html = '<iframe width="100%" height="100%" src="https://www.youtube.com/embed/' + vidId + '" frameborder="0" allowfullscreen allow="autoplay; fullscreen"></iframe>';
            parent.toggleClass('hover hidden iframe-hidden').append(html);

            window.setTimeout(function () {
                var video = parent.find('iframe').attr('src') + '?autoplay=1';
                var iframe = parent.removeClass('iframe-hidden').find('iframe');
                iframe.attr('src', video)
            }, 500)
        })
    }

    // tool
    youtubeLazy.stop = function (target) {
        target.each(function (idx, item) {
            var item = $(item)
            item.find('iframe').remove()
            item.toggleClass('hover hidden iframe-hidden');
        })
    }
}

// 播放媒體
const _playMediaOnModal = function (media) {
    var media = 'string' === typeof media ? $(createIframeHtml(media)) : $(media);
    var src = media.attr('src');

    function createIframeHtml(vidoId){
        return `
            <iframe class="embed-responsive-item" width="560" height="315" src="https://www.youtube.com/embed/${vidoId}" title="YouTube video player"
            frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen></iframe>
        `
    }

    const action = function () {
        var parsedUrl = URI.parse(src)
        var nowQuery = URI.parseQuery(parsedUrl.query);
        nowQuery.autoplay = 1;
        var newQuery = '?' + URI.buildQuery(nowQuery);

        var replacedSrc = parsedUrl.protocol + '://' + parsedUrl.hostname + parsedUrl.path + newQuery;
        media.attr('src', replacedSrc.replace('autoplay=1', ''));

        var modal = new MediaPlayModal({
            embedResponsiveItemHtml: $(media[0].outerHTML).attr('src', replacedSrc)
        });

        // If iframe
        if ($(media).is('iframe')) {
            if (media.allow && media.allow.indexOf() == -1) {
                media.allow = media.allow + '; autoplay'
            }
        }

        // If video
        if ($(media).is('video')) {
            $(media).prop('muted', true);
            $(media).prop('autoplay', true);
        }

        modal.show()
    }

    if (typeof URI === 'undefined') {

        var script = document.createElement('script')
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/URI.js/1.9.1/URI.min.js'
        script.onload = function () {
            action()
        }
        document.body.appendChild(script)

    } else {

        action()
    }

}

// 捲動
function mukiScrollTo(setting) {
    var defaultSetting = {
        view: 'body',
        position: 'viewCenter',
        target: null, // 捲動目標
        header: null, // el
        cushionGap: 0, // 緩衝空間,
        complete: function () { }
    }

    var newSetting = $.extend(true, {}, defaultSetting, setting);

    var target = $(newSetting.target);
    var targetH = target.outerHeight();
    var header = $(newSetting.header);
    var headerH = _getHeaderHeight();
    var cushionGap = newSetting.cushionGap;

    // 距離目標頂端
    let numWhenViewToTargetTop = window.innerHeight / 2;

    var scrollTop = 0;
    var position = target.position().top;

    function _getHeaderHeight() {
        return header.length ? header.height() : 0;
    }

    if (target.length) {

        // 捲到 視窗中間
        if (newSetting.position == 'viewCenter') {
            scrollTop = position - numWhenViewToTargetTop + (targetH / 2);
        }

        $("html, body").animate({
            scrollTop: scrollTop - headerH - cushionGap,
        }, {
            duration: 300,
            step: function (now, fx) {
                var nowHeaderH = _getHeaderHeight();
                // scroll時自動針對header的高度變化調整 目標值
                if (nowHeaderH !== headerH) {
                    headerH = nowHeaderH
                    fx.end = scrollTop - nowHeaderH - cushionGap
                }
            },
            complete: function () {
                if ('function' === typeof newSetting.complete) {
                    newSetting.complete();
                }
            }
        });
    }
}


const MukiJQuery = {
    init: function () {
        // 擴充 easing
        $.extend($.easing,
            {
                def: 'easeOutQuad',
                swing: function (x, t, b, c, d) {
                    //alert($.easing.default);
                    return $.easing[$.easing.def](x, t, b, c, d);
                },
                easeInQuad: function (x, t, b, c, d) {
                    return c * (t /= d) * t + b;
                },
                easeOutQuad: function (x, t, b, c, d) {
                    return -c * (t /= d) * (t - 2) + b;
                },
                easeInOutQuad: function (x, t, b, c, d) {
                    if ((t /= d / 2) < 1) return c / 2 * t * t + b;
                    return -c / 2 * ((--t) * (t - 2) - 1) + b;
                },
                easeInCubic: function (x, t, b, c, d) {
                    return c * (t /= d) * t * t + b;
                },
                easeOutCubic: function (x, t, b, c, d) {
                    return c * ((t = t / d - 1) * t * t + 1) + b;
                },
                easeInOutCubic: function (x, t, b, c, d) {
                    if ((t /= d / 2) < 1) return c / 2 * t * t * t + b;
                    return c / 2 * ((t -= 2) * t * t + 2) + b;
                },
                easeInQuart: function (x, t, b, c, d) {
                    return c * (t /= d) * t * t * t + b;
                },
                easeOutQuart: function (x, t, b, c, d) {
                    return -c * ((t = t / d - 1) * t * t * t - 1) + b;
                },
                easeInOutQuart: function (x, t, b, c, d) {
                    if ((t /= d / 2) < 1) return c / 2 * t * t * t * t + b;
                    return -c / 2 * ((t -= 2) * t * t * t - 2) + b;
                },
                easeInQuint: function (x, t, b, c, d) {
                    return c * (t /= d) * t * t * t * t + b;
                },
                easeOutQuint: function (x, t, b, c, d) {
                    return c * ((t = t / d - 1) * t * t * t * t + 1) + b;
                },
                easeInOutQuint: function (x, t, b, c, d) {
                    if ((t /= d / 2) < 1) return c / 2 * t * t * t * t * t + b;
                    return c / 2 * ((t -= 2) * t * t * t * t + 2) + b;
                },
                easeInSine: function (x, t, b, c, d) {
                    return -c * Math.cos(t / d * (Math.PI / 2)) + c + b;
                },
                easeOutSine: function (x, t, b, c, d) {
                    return c * Math.sin(t / d * (Math.PI / 2)) + b;
                },
                easeInOutSine: function (x, t, b, c, d) {
                    return -c / 2 * (Math.cos(Math.PI * t / d) - 1) + b;
                },
                easeInExpo: function (x, t, b, c, d) {
                    return (t == 0) ? b : c * Math.pow(2, 10 * (t / d - 1)) + b;
                },
                easeOutExpo: function (x, t, b, c, d) {
                    return (t == d) ? b + c : c * (-Math.pow(2, -10 * t / d) + 1) + b;
                },
                easeInOutExpo: function (x, t, b, c, d) {
                    if (t == 0) return b;
                    if (t == d) return b + c;
                    if ((t /= d / 2) < 1) return c / 2 * Math.pow(2, 10 * (t - 1)) + b;
                    return c / 2 * (-Math.pow(2, -10 * --t) + 2) + b;
                },
                easeInCirc: function (x, t, b, c, d) {
                    return -c * (Math.sqrt(1 - (t /= d) * t) - 1) + b;
                },
                easeOutCirc: function (x, t, b, c, d) {
                    return c * Math.sqrt(1 - (t = t / d - 1) * t) + b;
                },
                easeInOutCirc: function (x, t, b, c, d) {
                    if ((t /= d / 2) < 1) return -c / 2 * (Math.sqrt(1 - t * t) - 1) + b;
                    return c / 2 * (Math.sqrt(1 - (t -= 2) * t) + 1) + b;
                },
                easeInElastic: function (x, t, b, c, d) {
                    var s = 1.70158; var p = 0; var a = c;
                    if (t == 0) return b; if ((t /= d) == 1) return b + c; if (!p) p = d * .3;
                    if (a < Math.abs(c)) { a = c; var s = p / 4; }
                    else var s = p / (2 * Math.PI) * Math.asin(c / a);
                    return -(a * Math.pow(2, 10 * (t -= 1)) * Math.sin((t * d - s) * (2 * Math.PI) / p)) + b;
                },
                easeOutElastic: function (x, t, b, c, d) {
                    var s = 1.70158; var p = 0; var a = c;
                    if (t == 0) return b; if ((t /= d) == 1) return b + c; if (!p) p = d * .3;
                    if (a < Math.abs(c)) { a = c; var s = p / 4; }
                    else var s = p / (2 * Math.PI) * Math.asin(c / a);
                    return a * Math.pow(2, -10 * t) * Math.sin((t * d - s) * (2 * Math.PI) / p) + c + b;
                },
                easeInOutElastic: function (x, t, b, c, d) {
                    var s = 1.70158; var p = 0; var a = c;
                    if (t == 0) return b; if ((t /= d / 2) == 2) return b + c; if (!p) p = d * (.3 * 1.5);
                    if (a < Math.abs(c)) { a = c; var s = p / 4; }
                    else var s = p / (2 * Math.PI) * Math.asin(c / a);
                    if (t < 1) return -.5 * (a * Math.pow(2, 10 * (t -= 1)) * Math.sin((t * d - s) * (2 * Math.PI) / p)) + b;
                    return a * Math.pow(2, -10 * (t -= 1)) * Math.sin((t * d - s) * (2 * Math.PI) / p) * .5 + c + b;
                },
                easeInBack: function (x, t, b, c, d, s) {
                    if (s == undefined) s = 1.70158;
                    return c * (t /= d) * t * ((s + 1) * t - s) + b;
                },
                easeOutBack: function (x, t, b, c, d, s) {
                    if (s == undefined) s = 1.70158;
                    return c * ((t = t / d - 1) * t * ((s + 1) * t + s) + 1) + b;
                },
                easeInOutBack: function (x, t, b, c, d, s) {
                    if (s == undefined) s = 1.70158;
                    if ((t /= d / 2) < 1) return c / 2 * (t * t * (((s *= (1.525)) + 1) * t - s)) + b;
                    return c / 2 * ((t -= 2) * t * (((s *= (1.525)) + 1) * t + s) + 2) + b;
                },
                easeInBounce: function (x, t, b, c, d) {
                    return c - $.easing.easeOutBounce(x, d - t, 0, c, d) + b;
                },
                easeOutBounce: function (x, t, b, c, d) {
                    if ((t /= d) < (1 / 2.75)) {
                        return c * (7.5625 * t * t) + b;
                    } else if (t < (2 / 2.75)) {
                        return c * (7.5625 * (t -= (1.5 / 2.75)) * t + .75) + b;
                    } else if (t < (2.5 / 2.75)) {
                        return c * (7.5625 * (t -= (2.25 / 2.75)) * t + .9375) + b;
                    } else {
                        return c * (7.5625 * (t -= (2.625 / 2.75)) * t + .984375) + b;
                    }
                },
                easeInOutBounce: function (x, t, b, c, d) {
                    if (t < d / 2) return $.easing.easeInBounce(x, t * 2, 0, c, d) * .5 + b;
                    return $.easing.easeOutBounce(x, t * 2 - d, 0, c, d) * .5 + c * .5 + b;
                }
            });

        // jquery validate
        // $.validator.addMethod('fileInput', function (value, element) {
        //     return $(element).attr('value').trim() !== '' || element.value !== '';
        // }, "必填");

        // jquery validate
        // $.validator.addMethod('noNumber', function (value, element) {
        //     var reg = new RegExp('[0-9]')
        //     return !reg.test($(element).val().trim());
        // }, "不可包含數字");

        // jquery validate
        // jQuery.validator.addMethod("fileSize", function (value, element, param) {
        //     var isOptional = this.optional(element),
        //         file;

        //     if (isOptional) {
        //         return isOptional;
        //     }

        //     if ($(element).attr("type") === "file") {

        //         if (element.files && element.files.length) {

        //             file = element.files[0];
        //             return (file.size && file.size <= param);
        //         }
        //     }
        //     return false;
        // }, "File size is too large.");

        // // jquery validate
        // $.validator.addMethod('twMobileFormat', function (value, element) {
        //     var reg = new RegExp('[0-9]')
        //     console.log('ele', reg.test($(element).val().trim()))

        //     var mobileReg = new RegExp('0\\d{1,2}-(\\d{6,8})')
        //     var phone = new RegExp('0\\d{1,2}-(\\d{6,8})')

        //     return !reg.test($(element).val().trim());
        // }, "請輸入正確連絡電話(09xxxxxxxx或04-xxxxxxx)");

        // 複寫訊息
        // jQuery.extend(jQuery.validator.messages, {
        //     creditcard: "請輸入有效的信用卡卡號",
        // });

        // 讓jquery validate 接受到 trim() 後的值
        // https://stackoverflow.com/a/4866855
        // $.each($.validator.methods, function (key, value) {
        //     $.validator.methods[key] = function () {
        //         if (arguments.length > 0) {
        //             arguments[0] = $.trim(arguments[0]);
        //         }

        //         return value.apply(this, arguments);
        //     };
        // });

        // 擴充 表單相關function
        $.fn.serializeObject = function () {
            var o = {};
            var a = this.serializeArray();
            $.each(a, function () {
                if (o[this.name]) {
                    if (!o[this.name].push) {
                        o[this.name] = [o[this.name]];
                    }
                    o[this.name].push(this.value || '');
                } else {
                    if (/\[\]/.test(this.name)) {
                        // name[] 陣列形式，則直接設為陣列
                        o[this.name] = [this.value] || '';
                    } else {
                        o[this.name] = this.value || '';
                    }
                }
            });
            return o;
        };
    }
}

// 照片建議尺寸紀錄
function imgSuggestSize(target) {
    var target = $(target);

    target.each(function (idx, img) {
        var img = $(img);
        var maxSize = {
            w: 0,
            h: 0,
        };

        var w = img.outerWidth();
        var h = img.outerHeight();

        if (maxSize.w < w) maxSize.w = w;
        if (maxSize.h < h) maxSize.h = h;

        $(window).on('DOMContentLoeaded resize', function () {


            var w = img.outerWidth();
            var h = img.outerHeight();
            if (img.is('.agent-preview-card')) {
            }

            if (maxSize.w < w) maxSize.w = w;
            if (maxSize.h < h) maxSize.h = h;

            img.attr('title', `${maxSize.w}x${maxSize.h}`)
        });
    })

    return {
        info: function () {
            return maxSize;
        }
    }
}

const MobileMenu = {
    menuColRight: $('.header .col-right'),
    get menuWrap(){
        return $('.header .menu-wrap')
    },
    menuWrapClone: $('.header .menu-wrap').clone(),
    update: function(){

        function buildScoll(el){
            return new SimpleBar(el, {
                autoHide: false,
                scrollbarMinSize: 5,
            });
        }

        // console.log('update')
        if ( this.menuColRight.css('position') === 'fixed' ) {

            var instance = buildScoll(this.menuWrap[0]);

            this.menuWrap.data('simplebar', instance);

        } else {

            this.menuWrap.replaceWith(this.menuWrapClone[0]);

        }
    },
    init: function(){
        this.update()
    }
}

const MobileSlideToggleMenu = {
    open: function () {
        this.scope.addClass('is-open');
        $('body').css('overflow', 'hidden')
    },
    hide: function () {
        this.scope.removeClass('is-open');
        $('body').css('overflow', '')
    },
    update: function(){
        var wrapLeft = this.wrapLeft;

        if (wrapLeft.css('position') === 'fixed') {
            new SimpleBar(wrapLeft[0], {
                autoHide: false,
                scrollbarMinSize: 5,
            });
        } else {

            this.wrapLeft.replaceWith(this.wrapLeftClone[0]);
            this.wrapLeft = this.scope.find('.wrap-left');
        }
    },
    init: function(setting){
        var that = this;
        var defaultSetting = {
        }
        var prevViewW = window.innerWidth;
        var newSetting = this.newSetting = $.extend(true, {}, defaultSetting, setting);
        var triggerBtn = this.triggerBtn = newSetting.triggerBtn;
        var scope = this.scope = $(newSetting.el);
        var wrapLeft = this.wrapLeft = scope.find('.wrap-left');
        var wrapLeftClone = this.wrapLeftClone = wrapLeft.clone();

        if ( !scope.length ) return;

        scope.on('click', '.mobile-close-menu, .wrap-overlay', function (e) {
            if (scope.is('.is-open')) {
                that.hide()
            } else {
                that.open();
            }
            return false;
        });

        triggerBtn.click(function(){
            if (scope.is('.is-open')) {
                that.hide()
            } else {
                that.open();
            }
            return false;
        });

        $(window).on('resize', function () {
            if (window.innerWidth != prevViewW) {
                prevViewW = window.innerWidth;
                that.update();
            }
        });

        this.update();
    }
}

const MobileMenuBox = {
    isOpen: function(){
        return this.scope.is('.is-open')
    },
    open: function(){
        this.scope.addClass('is-open');
        // $('body').css('overflow', 'hidden')
    },
    hide: function () {
        this.scope.removeClass('is-open');
        // $('body').css('overflow', '')
    },
    checkOverflow: function(){
        var that = this;
        var swiperWrapper = this.swiper.$el.find('.swiper-wrapper')
        var isOverflow = that.isOverflow = swiperWrapper[0].clientWidth < swiperWrapper[0].scrollWidth;

        if ( isOverflow ) {
            that.boxTogglere.show();
            this.boxContainer.css('padding', 0)
        } else {
            that.boxTogglere.hide();
            this.boxContainer.css('padding', '')
        }

        if ( this.isOpen() ) {
            this.hide()
        }
    },
    checkVisibility: function(){
        var that = this;
        var boxToggleContentBottom = this.boxToggleContent[0].getBoundingClientRect().top + this.boxToggleContent.outerHeight();

        if ( window.pageYOffset > boxToggleContentBottom ) {
            that.hide();
        }
    },
    update: function(){
        this.checkOverflow();
    },
    init: function(setting){
        var that = this;
        var defaultSetting = {

        }
        var prevViewW = window.innerWidth;
        var newSetting = this.newSetting = $.extend(true, {}, defaultSetting, setting);
        var scope = this.scope = $(newSetting.el)

        if ( !scope.length ) return;

        var boxContainer = this.boxContainer = scope.closest('.mobile-menu-box-container')
        var boxToggleContent = this.boxToggleContent = scope.find('.box-toggle-content')
        var boxTogglere = this.boxTogglere = this.scope.find('.box-toggler');
        var target = this.target = scope.find('.box-menu-swiper .swiper')
        var backdrop = this.backdrop =scope.find('.box-backdrop')
        var backdropRect = this.backdropRect = backdrop[0].getBoundingClientRect();

        var swiper = this.swiper =  new Swiper(target[0], {
            slidesPerView: "auto",
            watchOverflow: true,
            watchSlidesProgress: true,
            breakpoints: {
            },
            loop: false,
            on: {
            }
        });

        window.ss = swiper;

        scope.on('click', '.box-toggler, .toggle-content-head', function(e){
            var isClickSwiperSlide = $(this).is('.swiper-slide') || $(this).closest('.swiper-slide').length > 0;

            if (that.isOverflow && !isClickSwiperSlide) {
                if ( scope.is('.is-open')) {
                    that.hide()
                } else {
                    that.open();
                }
            }

            return false;
        });

        backdrop.css('height', window.innerHeight - backdropRect.top);

        $(window).on('scroll', function () {
            that.checkVisibility()
        });

        $(window).on('resize', function(){
            if ( window.innerWidth != prevViewW ) {
                prevViewW = window.innerWidth;
                that.update();
            }
        });

        that.update();
    }
}

const Boot = {
    init: function(){
        Device.init();
        View.init();
        MukiJQuery.init();

        $(function(){
            Scrollbar.init();

            MobileMenu.init();

            MobileMenuBox.init({
                el: $('.mobile-menu-box')
            })

            $('body').addClass('is-ready');

            setTimeout(function(){
                imgSuggestSize('.swiper-product-box .box-media')
            }, 5000)

            // no data
            $('.no-data-place').each(function () {
                var noData = new NoDataBox();
                $('.no-data-place').append(
                    noData.$el
                )
            })

            // 加減器
            $('body').find('.input-group-calc2.auto-init').each(function (idx, input_group) {
                NumberStepper.create(input_group, {
                    // 加 按鈕
                    addBtn: '.btn-plus',
                    // 減 按鈕
                    subtractBtn: '.btn-less',
                    // 數字位置
                    numberPlace: '.amount'
                });
            });

            // 加減器 佳怡版
            $('body').find('.num-wrap.num-wrap-init').each(function (idx, input_group) {
                NumberStepper.create(input_group, {
                    // 加 按鈕
                    addBtn: '.add-btn',
                    // 減 按鈕
                    subtractBtn: '.less-btn',
                    // 數字位置
                    numberPlace: '.amount'
                });
            });
        })
    }
}


Boot.init();


$(function(){

    // search wrap close on click backdrop
    $('.app-backdrop').click(function(){
        if ($('.search-wrap').is('.open')) {
            openWrap('#search');
        }
    })

    // media play
    $('.media-play-modal').each(function(idx, modal){
        // 先記錄原始src
        var iframe = $(modal).find('iframe');
        var src = iframe.attr('src');
        iframe.attr('data-original-src', src);
    })

    $('.media-play-modal').on('hidden.bs.modal', function(){
        // 停止撥放
        var iframe = $(this).find('iframe');
        var originalSrc = iframe.attr('data-original-src');
        iframe.attr('src', originalSrc);
    })

    $('.media-play-modal').on('show.bs.modal', function () {
        // 自動撥放
        var iframe = $(this).find('iframe');
        var src = iframe.attr('src');

        if (src.indexOf('autoplay=1') == -1 ) {
            iframe.attr('src', src + '?autoplay=1' );
        }
    })


    /*-----------------------------------------------------------------
        滑動至指定區塊
    -----------------------------------------------------------------*/
    // $('a[href^=#]').on('click', function () {
    //     var speed = 500;
    //     var href = $(this).attr("href");
    //     // 是否為Anchor
    //     if (!$(this).is('.js-go')) return;
    //     // 頂端# 或 指定目標#-
    //     var target = $(href == "#" || href == "" ? 'html' : href);
    //     var position = target.offset().top;
    //     $("html, body").animate({ scrollTop: position }, speed, "swing");
    //     return false;
    // });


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
        手機選單 Mobile Menu
    -----------------------------------------------------------------*/
    $('.header .hamburg-wrap').on('click',function(e){
        if ($('.search-wrap').is('.open')) {
            openWrap('#search')
        }

        $('.col-right').addClass('is-opened');
        $('body').addClass('menu-open is-menu-open');
    });

    $('.close-menu').on('click' ,function(e){
        $('.col-right').removeClass('is-opened');
        $('body').removeClass('menu-open is-menu-open');
    });

    $('.header .backdrop').on('click', function (e) {
        $('.header .hamburg-wrap').click();
    });

    $(window).on('load resize',function(e){
        if ( $(window).width() > 1320 ) {
            $('.col-right').removeClass('is-opened');
            $('body').removeClass('menu-open');
        }
    });

    // $('.menu-item-link').click(function(e){
    //     if ($(window).innerWidth() <= 992 && $(this).is('.has-submenu')) {
    //         e.preventDefault();
    //         $(this).toggleClass('active');
    //         $(this).siblings('.menu-sec-wrap').slideToggle();
    //     }
    // });


    /*-----------------------------------------------------------------
        頁面內側選單 Side Menu
    -----------------------------------------------------------------*/
    // $('.sidemenu-simple').on('click', 'li > a', function (e) {
    //     // 有子選單才執行打開動作
    //     if ($(this).siblings('ul').length > 0){
    //         $(this).closest('li').toggleClass('open').find('> ul').slideToggle();
    //     }
    // });

    // $('.sidemenu-simple').on('click', '.sidemenu-simple-title', function (e) {
    //     $(this).toggleClass('open');
    //     $(this).siblings('.sidemenu-simple-body').slideToggle();
    // });

    //直接進子選單，則打開母選單
    $(function (e) {
        var active = $('.sidemenu-simple .active');
        if (active.length !== 0) {
            active.parents('li').addClass('open').find('ul').each(function(idx,val){
                if ( $(val).find('.active').length !== 0) { // 假如這個子選單包含active
                    $(val).slideDown(0);
                }
            });
        }
    });


    /*-----------------------------------------------------------------
        加入收藏 Add Favorite
    -----------------------------------------------------------------*/
    $('.add-favorite').click(function(e){
        e.preventDefault();
        $(this).toggleClass('favorited');
    });


    /*-----------------------------------------------------------------
        彈跳視窗 Light Box
    -----------------------------------------------------------------*/
    $(function () {

        // YoutubeID轉網址
        function YouTubeGetID(url,command) {
            VID_REGEX = /(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/
            var rs = VID_REGEX.exec(url);

            if (command == 'get_id') {
                return rs[1];

            } else if (command == 'get_iframe') {

                if (rs != null) {
                    return '<div class="item"><iframe width="560" height="315" src="https://www.youtube.com/embed/' + url.match(VID_REGEX)[1] + '" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
                } else {
                    swal({
                        title: 'Youtube網址抓取錯誤，煩請重新輸入',
                        type: 'warning',
                        confirmButtonText: '確定',
                        confirmButtonClass: 'btn btn-primary　mr5'
                    })
                }
            }
        }
        // YoutubeID轉網址(end)

        // 為Video 生成 Poster
        $('[data-vid]').each(function(index,el){
            var url = $(el).data('vid');
            var id = YouTubeGetID(url, 'get_id');
            var src = 'https://img.youtube.com/vi/'+id+'/0.jpg';

            $(el).find('img').attr('src',src);

        });

        // 為Video 生成 Poster(end)

        // $('.slider-owl').owlCarousel({
        //     loop: false,
        //     margin: 10,
        //     nav: true,
        //     responsive: {
        //         0: {
        //             items: 1
        //         },
        //         600: {
        //             items: 3
        //         },
        //         1000: {
        //             items: 5
        //         }
        //     }
        // });

        var owl = $('.media-modal-owl');
        $('.media-card .card-head').on('click', function () {
            var is_vid=false;
            var str = $(this).data('img');
            if (str == undefined) {
                str = $(this).data('vid');
                is_vid = true;
            }
            var arr = str.split(",");
            var html = '';
            var htmlOption = '';
            var title = $(this).parents('.card').find('.card-title').text();


            if (is_vid) {
                html = YouTubeGetID(str,'get_iframe');
            } else {

                arr.forEach(function (item, index) {
                    var num = index + 1;
                    html += '<div class="item"><img src="' + item + '"></div>';
                    htmlOption += '<option value="' + num + '">' + num + '</option>'
                })
            }


            $('.media-modal .title').text(title);
            $('.media-modal-img-now').html(htmlOption);
            $('.media-modal-img-total').html(arr.length);
            owl.html(html);
            var loop=true,nav=true;
            if (is_vid) {
                loop = nav = false;
                $('.select-page').hide();
            }
            owl.owlCarousel({
                loop: loop,
                margin: 10,
                nav: nav,
                responsive: {
                    0: {
                        items: 1
                    }
                }
            });
            setTimeout(function () { owl.addClass('show') }, 500);
        });

        $('.media-modal-img-now').on('change', function () {
            var index = $(this).val() - 1;
            owl.trigger('to.owl.carousel', [index, 300]);
        });

        owl.on('changed.owl.carousel', function (event) {
            var index = event.page.index + 1;
            if (index > 0) {
                $('.media-modal-img-now').val(index);
            }
        });

        $('#mediaModal').on('hidden.bs.modal', function (e) {
            $('.media-modal-owl').fadeIn('fast').owlCarousel('destroy').removeClass('show');
        });
    });


    /*-----------------------------------------------------------------
        自動產生日期
    -----------------------------------------------------------------*/
    $.fn.date_dropdown = function (setting) {
        var today = new Date(),
            year = today.getFullYear();

        for (var i = 100; i >= 0; i--) {
            if (i !== 0) {
                $(setting['year']).append("<option value='" + (year - i) + "'> " + (year - i) + "年</option>");
                // $(setting['year']).append("<option value='" + (year - i) + "'> 民國" + (year - 1911 - i) + "</option>");
            } else {
                $(setting['year']).append("<option value='" + (year - i) + "' selected='selected'> " + (year - i) + "年</option>");
                // $(setting['year']).append("<option value='" + (year - i) + "' selected='selected'> 民國" + (year - 1911 - i) + "</option>");
            }
        }
        for (var i = 1; i <= 12; i++) {
            $(setting['month']).append("<option value='" + i + "'>" + i + "月</option>");
        }

        // 日期選擇器，改變月份時判斷當月天數
        function change_days(y,m,d) {
            var days = new Array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
            var year = $(y).val();
            var month = $(m).val();
            var day = $(d);
            // var year = $('#' + id_prefix + '_year').val();
            // var month = $('#' + id_prefix + '_month').val();

            // 判斷2月份是28天還是29天
            if ((year % 4 == 0 && year % 100 != 0) || (year % 100 == 0 && year % 400 == 0)) {
                days[1] = 29;
            }

            var i_end = days[month - 1];
            var days_select = '<option value="">請選擇</option>';
            for (var i = 1; i <= i_end; i++) {
                days_select += '<option value="' + i + '">' + i + '日</option>';
            }
            if(day.length > 0) day.html(days_select);
        }

        $(setting['month']).change(function(e){
            change_days(setting['year'], setting['month'], setting['day']);
        });
    };

    // 個人資料修改
    $('.form-group birthday').date_dropdown({
        year:'.dropdown #year',
        month:'.dropdown #month',
        day:'.dropdown #day'
    });



});
