/*scrolling banner*/
(function($) {
    "use strict";
    $(document).ready(function() {
        $(".Equip_carousel").owlCarousel({
            items: 6,

            nav: true,
            dots: true,
            loop: true,
            mouseDrag: true,
            responsiveClass: true,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            navText: ["<i class='fa fa-chevron-left'></i>", "<i class='fa fa-chevron-right'></i>"],
            responsive: {
                0: {
                    items: 1,
                },
                480: {
                    items: 2,
                },
                767: {
                    items: 3,
                },
                992: {
                    items: 4,
                },
                1200: {
                    items: 6,
                },
            },
        });

    });
})(jQuery);