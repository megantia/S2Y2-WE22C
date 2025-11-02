let currentSlide = 0;
let autoRotate;

function initializeCarousel() {
  const carousel = document.getElementById("featuredCarousel");
  
  // Check if carousel exists before proceeding
  if (!carousel) {
    console.log("Carousel element not found");
    return;
  }

  const slides = document.querySelectorAll(".carousel-item");
  const totalSlides = slides.length;
  const carouselInner = document.getElementById("carouselInner");
  const dots = document.querySelectorAll(".dot");

  function showSlide(index) {
    if (index >= totalSlides) {
      currentSlide = 0;
    } else if (index < 0) {
      currentSlide = totalSlides - 1;
    } else {
      currentSlide = index;
    }

    carouselInner.style.transform = `translateX(-${currentSlide * 100}%)`;

    // Update dots
    dots.forEach((dot, i) => {
      dot.classList.toggle("active", i === currentSlide);
    });
  }

  window.nextSlide = function () {
    showSlide(currentSlide + 1);
  };

  window.prevSlide = function () {
    showSlide(currentSlide - 1);
  };

  window.goToSlide = function (index) {
    showSlide(index);
  };

  // Auto-rotate every 5 seconds
  autoRotate = setInterval(nextSlide, 5000);

  // Pause auto-rotate when user hovers over carousel
  carousel.addEventListener("mouseenter", () => {
    console.log("Mouse entered - pausing rotation");
    clearInterval(autoRotate);
  });

  carousel.addEventListener("mouseleave", () => {
    console.log("Mouse left - resuming rotation");
    autoRotate = setInterval(nextSlide, 5000);
  });
}

// Initialize carousel when DOM is loaded
document.addEventListener("DOMContentLoaded", initializeCarousel);