(function($) {
    "use strict";

    /*================================
    Preloader
    ==================================*/
    var preloader = $('#preloader');
    $(window).on('load', function() {
        setTimeout(function() {
            preloader.fadeOut('slow', function() { $(this).remove(); });
        }, 300);
    });

    /*================================
    sidebar collapsing – SPLIT-SCREEN READY + FULL‑WIDTH MAIN CONTENT
    ==================================*/
    (function() {
        function setSidebarState() {
            var $pc = $('.page-container');
            var isSplitScreen = window.innerWidth <= 991 && window.innerHeight > 600;

            if (isSplitScreen) {
                $pc.removeClass('sbar_collapsed');   // start EXPANDED in split‑screen
            } else {
                $pc.addClass('sbar_collapsed');      // start COLLAPSED on real mobile
            }
        }

        // Run on load + resize
        setSidebarState();
        $(window).on('resize', setSidebarState);

        // Hamburger toggle
        $('.nav-btn').on('click', function() {
            $('.page-container').toggleClass('sbar_collapsed');
        });
    })();

    /*================================
    Start Footer resizer
    ==================================*/
    var footerResize = function() {
        var h = (window.innerHeight > 0 ? window.innerHeight : screen.height) - 5;
        h = (h - 67) < 1 ? 1 : h - 67;
        if (h > 67) $(".main-content").css("min-height", h + "px");
    };
    $(window).ready(footerResize);
    $(window).on("resize", footerResize);

    /*================================
    sidebar menu
    ==================================*/
    $("#menu").metisMenu();

    /*================================
    slimscroll activation
    ==================================*/
    $('.menu-inner').slimScroll({ height: 'auto' });
    $('.nofity-list').slimScroll({ height: '435px' });
    $('.timeline-area').slimScroll({ height: '500px' });
    $('.recent-activity').slimScroll({ height: 'calc(100vh - 114px)' });
    $('.settings-list').slimScroll({ height: 'calc(100vh - 158px)' });

    /*================================
    stickey Header
    ==================================*/
    $(window).on('scroll', function() {
        var scroll = $(window).scrollTop();
        if (scroll > 1) {
            $("#sticky-header").addClass("sticky-menu");
        } else {
            $("#sticky-header").removeClass("sticky-menu");
        }
    });

    /*================================
    form bootstrap validation
    ==================================*/
    $('[data-toggle="popover"]').popover();

    /*------------- Start form Validation -------------*/
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);

    /*================================
    datatable active
    ==================================*/
    if ($('#dataTable').length)  $('#dataTable').DataTable({ responsive: true });
    if ($('#dataTable2').length) $('#dataTable2').DataTable({ responsive: true });
    if ($('#dataTable3').length) $('#dataTable3').DataTable({ responsive: true });

    /*================================
    Slicknav mobile menu
    ==================================*/
    $('ul#nav_menu').slicknav({ prependTo: "#mobile_menu" });

    /*================================
    login form
    ==================================*/
    $(document).ready(function() {
        function handleInputState($input) {
            var $parent = $input.parent('.form-gp1');
            $input.val() ? $parent.addClass('focused') : $parent.removeClass('focused');
        }
        $('.form-gp1 input, .form-gp1 select').each(function() { handleInputState($(this)); });
        $('.form-gp1 input, .form-gp1 select')
            .on('focus', function() { $(this).parent('.form-gp1').addClass('focused'); })
            .on('blur input change', function() { handleInputState($(this)); });
    });

    /*================================
    slider-area background setting
    ==================================*/
    $('.settings-btn, .offset-close').on('click', function() {
        $('.offset-area').toggleClass('show_hide');
        $('.settings-btn').toggleClass('active');
    });

    /*================================
    Owl Carousel
    ==================================*/
    function slider_area() {
        $('.testimonial-carousel').owlCarousel({
            margin: 50, loop: true, autoplay: false, nav: false, dots: true,
            responsive: { 0:{items:1}, 450:{items:1}, 768:{items:2}, 1000:{items:2}, 1360:{items:1}, 1600:{items:2} }
        });
    }
    slider_area();

    /*================================
    Fullscreen Page
    ==================================*/
    if ($('#full-view').length) {
        var requestFullscreen = function(ele) {
            if (ele.requestFullscreen) ele.requestFullscreen();
            else if (ele.webkitRequestFullscreen) ele.webkitRequestFullscreen();
            else if (ele.mozRequestFullScreen) ele.mozRequestFullScreen();
            else if (ele.msRequestFullscreen) ele.msRequestFullscreen();
            else console.log('Fullscreen API is not supported.');
        };
        var exitFullscreen = function() {
            if (document.exitFullscreen) document.exitFullscreen();
            else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
            else if (document.mozCancelFullScreen) document.mozCancelFullScreen();
            else if (document.msExitFullscreen) document.msExitFullscreen();
            else console.log('Fullscreen API is not supported.');
        };
        $('#full-view').on('click', function(e) {
            e.preventDefault(); requestFullscreen(document.documentElement); $('body').addClass('expanded');
        });
        $('#full-view-exit').on('click', function(e) {
            e.preventDefault(); exitFullscreen(); $('body').removeClass('expanded');
        });
    }

// Force sidebar to stay open on desktop after page load
document.addEventListener("DOMContentLoaded", function() {
    if (window.innerWidth >= 992) {
        document.body.classList.remove('sbar_collapsed');
        document.querySelector('.page-container')?.classList.remove('sbar_collapsed');
    }
});

})(jQuery);

