$(document).ready(function(){
    const $carousel = $('#bannerOfertasCarousel');
    
    if ($carousel.length) {
        $carousel.slick({
            autoplay: true,
            autoplaySpeed: 3000,
            dots: true,
            infinite: true,
            speed: 600,
            slidesToShow: 1,
            slidesToScroll: 1,
            arrows: false,
            centerMode: true,     
            variableWidth: true,  
            responsive: [
                {
                    breakpoint: 768,
                    settings: {
                        variableWidth: false,
                        centerMode: false,
                        slidesToShow: 1,
                        adaptiveHeight: true
                    }
                }
            ]
        });
    }
});