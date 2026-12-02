$('.tattoo-slide').owlCarousel({
  loop:true,
  margin:20,
  nav:true,
  center:true,
  stagePadding:100,
  dots:false,
  navText: [
    '<i class="fa-solid fa-arrow-left-long"></i>',
    '<i class="fa-solid fa-arrow-right-long"></i>'
  ],
  responsive:{
    0:{ items:1,stagePadding:30,margin:10, },
    768:{ items:3 },
    1200:{ items:4 }
  }
});

function setCenterClasses() {

  $('.owl-item').removeClass('left-1 left-2 right-1 right-2');

  const center = $('.owl-item.active.center');

  // LEFT
  center.prev().addClass('left-1');
  center.prev().prev().addClass('left-2');

  // RIGHT
  center.next().addClass('right-1');
  center.next().next().addClass('right-2');
}

// ✅ ON LOAD (default)
$(document).ready(function () {
  setTimeout(setCenterClasses, 100);
});

// ✅ ON SLIDE CHANGE
$('.owl-carousel').on('changed.owl.carousel', function () {
  setTimeout(setCenterClasses, 50);
});

