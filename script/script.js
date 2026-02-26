// Navbar scroll effect
window.addEventListener('scroll', () => {
    const nav = document.getElementById('navbar');
    if (window.scrollY > 50) {
        nav.classList.add('scrolled');
    } else {
        nav.classList.remove('scrolled');
    }
});

// Category sliders - smooth scrolling for mouse wheel
const containers = document.querySelectorAll('.movie-container');

containers.forEach(container => {
    container.addEventListener('wheel', (e) => {
        if (e.deltaY != 0) {
            e.preventDefault();
            container.scrollLeft += e.deltaY;
        }
    });
});

console.log('Barmflix script loaded correctly.');
