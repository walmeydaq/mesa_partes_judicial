$(document).ready(function(){
    const $carouselPie = $('#bannerPieCarousel');
    
    if ($carouselPie.length) {
        $carouselPie.slick({
            autoplay: true,
            autoplaySpeed: 3000,
            dots: true,
            infinite: true,
            speed: 600,
            slidesToShow: 1,
            slidesToScroll: 1,
            arrows: false,
            centerMode: true,     
            variableWidth: true, // Activo para escritorio
            responsive: [
                {
                    breakpoint: 768,
                    settings: {
                        // CLAVE: Esto obliga a que el banner se ajuste al ancho del celular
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