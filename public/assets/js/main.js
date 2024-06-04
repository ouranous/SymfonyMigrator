(function ($) {

  "use strict";

  var fullHeight = function () {

    $('.js-fullheight').css('height', $(window).height());
    $(window).resize(function () {
      $('.js-fullheight').css('height', $(window).height());
    });

  };
  fullHeight();




  var owl = $('.featured-carousel');

  $('.featured-carousel').owlCarousel({
    animateOut: 'fadeOut',
    center: false,
    items: 1,
    loop: true,
    stagePadding: 0,
    margin: 0,
    smartSpeed: 1500,
    autoplay: true,
    dots: false,
    nav: false,
    navText: ['<span class="icon-keyboard_arrow_left">', '<span class="icon-keyboard_arrow_right">']
  });

  $('.thumbnail li').each(function (slide_index) {
    $(this).click(function (e) {
      owl.trigger('to.owl.carousel', [slide_index, 1500]);
      e.preventDefault();
    })
  })

  owl.on('changed.owl.carousel', function (event) {
    $('.thumbnail li').removeClass('active');
    $('.thumbnail li').eq(event.item.index - 2).addClass('active');
  })

  var banner_slider = $("#banner");
  if (banner_slider.length > 0) {
    banner_slider.owlCarousel({
      loop: true,
      dots: true,
      slideBy: 1,
      items: 1,
      autoplay: true,
      autoplayHoverPause: true,
      autoplayTimeout: 3000,
      smartSpeed: 1000,
      nav: false,
      navText: ["<i class='fa fa-angle-left'></i>", "<i class='fa fa-angle-right'></i>"],
      addClassActive: true,
      callbacks: true
    });
  }
  var owl = $('.promo-carousel');
  $('.promo-carousel').owlCarousel({
    loop: true,
    margin: 20,
    dots: false,
    nav: true,
    autoplay: true,
    autoplayTimeout: 3000,
    autoplayHoverPause: true,
    navText: ['<i class="fa fa-arrow-left"></i>', '<i class="fa fa-arrow-right"></i>'],
    responsiveClass: true,
    responsive: {
      0: {
        items: 1,
        nav: false
      },
      600: {
        items: 1,
        nav: false
      },
      1000: {
        items: 3,
        nav: true,

      }
    }
  })

  var owl = $('.carousel-circuits');
  $('.carousel-circuits').owlCarousel({
    loop: true,
    autoplay: true,
    margin: 30,
    animateOut: 'fadeOut',
    animateIn: 'fadeIn',

    dots: false,
    autoplayHoverPause: false,
    items: 1,
    navText: ['<i class="fa fa-arrow-left"></i>', '<i class="fa fa-arrow-right"></i>'],
    responsive: {
      0: {
        items: 1,
        nav: false,
      },
      600: {
        items: 1,
        nav: false,
      },
      1000: {
        items: 1,
        nav: true,
      }
    }
  });



})(jQuery);

// auto generated side menu from top header menu start
var topHeaderMenu = $('header nav > ul').clone();
var sideMenu = $('.side-menu-wrap nav');
sideMenu.append(topHeaderMenu);
if ($(sideMenu).find('.sub-menu').length != 0) {
  $(sideMenu).find('.sub-menu').parent().append('<i class="fas fa-chevron-right d-flex align-items-center"></i>');
}


// open close sub menu of side menu start
var sideMenuList = $('.side-menu-wrap nav > ul > li > i');
$(sideMenuList).on('click', function () {
  if (!($(this).siblings('.sub-menu').hasClass('d-block'))) {
    $(this).siblings('.sub-menu').addClass('d-block');
  } else {
    $(this).siblings('.sub-menu').removeClass('d-block');
  }
});
// open close sub menu of side menu end

// side menu close start
$('.side-menu-close').on('click', function () {
  if (!($('.side-menu-close').hasClass('closed'))) {
    $('.side-menu-close').addClass('closed');
  } else {
    $('.side-menu-close').removeClass('closed');
  }
});
// side menu close end

// auto append overlay to body
$('.wrapper').append('<div class="custom-overlay h-100 w-100"></div>');


// open side menu when clicked on menu button start
$('.side-menu-close').on('click', function () {
  if (!($('.side-menu-wrap').hasClass('opened')) && !($('.custom-overlay').hasClass('show'))) {
    $('.side-menu-wrap').addClass('opened');
    $('.custom-overlay').addClass('show');
  } else {
    $('.side-menu-wrap').removeClass('opened');
    $('.custom-overlay').removeClass('show');
  }
})

$('.custom-overlay').on('click', function () {
  sideMenuCloseAction();
});

var isDragging = false, initialOffset = 0, finalOffset = 0;
$(".side-menu-wrap")
    .mousedown(function(e) {
      isDragging = false;
      initialOffset = e.offsetX;
    })
    .mousemove(function() {
      isDragging = true;
    })
    .mouseup(function(e) {
      var wasDragging = isDragging;
      isDragging = false;
      finalOffset = e.offsetX;
      if (wasDragging) {
        if(initialOffset>finalOffset) {
          sideMenuCloseAction();
        }
      }
    });
// close side menu when swiped end


function sideMenuCloseAction() {
  $('.side-menu-wrap').addClass('open');
  $('.wrapper').addClass('freeze');
  $('.custom-overlay').removeClass('show');
  $('.side-menu-wrap').removeClass('opened');
  $('.side-menu-close').removeClass('closed');
  $(sideMenuList).siblings('.sub-menu').removeClass('d-block');
}
// close side menu when clicked on overlay end

// close side menu over 992px start
$(window).on('resize', function() {
  if($(window).width() >= 992) {
    sideMenuCloseAction();
  }
})
// close side menu over 992px end



/**
 * Animation on scroll
 */
window.addEventListener('load', () => {
  AOS.init({
    duration: 1000,

  })
});



// Get the Scrolls button
let mybutton = document.getElementById("myBtn");
window.onscroll = function() {scrollFunction()};

function scrollFunction() {
  if (document.body.scrollTop > 50 || document.documentElement.scrollTop > 50) {
    mybutton.style.display = "block";
  } else {
    mybutton.style.display = "none";
  }
}

function topFunction() {
  document.body.scrollTop = 0;
  document.documentElement.scrollTop = 0;
}


// loader

$(document).ready(function(){
  setTimeout(function(){$('#loading').fadeOut()}, 100);
});