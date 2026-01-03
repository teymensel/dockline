// DOM Content Loaded Event Handler
document.addEventListener('DOMContentLoaded', function() {
    initializeAll();
});

// Initialize all components
function initializeAll() {
    initializeClock();
    initializeWeather();
    initializePrayerTimes();
    initializeNavigation();
    initializePopup();
    initializeTooltips();
    initializeCarousel();
}
// Live Clock with Error Handling
function initializeClock() {
    const clockElement = document.getElementById('live-clock');
    if (!clockElement) return;

    function updateClock() {
        try {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                timeZone: 'Europe/Istanbul'
            };
            clockElement.textContent = now.toLocaleDateString('tr-TR', options);
        } catch (error) {
            console.error('Clock update failed:', error);
            clockElement.textContent = 'Saat yüklenemedi';
        }
    }

    setInterval(updateClock, 1000);
    updateClock();
}

// Enhanced Weather Widget with API Integration
function initializeWeather() {
    const weatherElement = document.getElementById('weather-data');
    if (!weatherElement) return;

    async function updateWeather() {
        try {
            // Simulated API call - Replace with actual API
            const weatherData = {
                temp: 24,
                condition: 'Güneşli',
                humidity: 65,
                icon: 'sun'
            };

            weatherElement.innerHTML = `
                <div class="weather-widget text-center" data-bs-toggle="tooltip" title="Güncel Hava Durumu">
                    <i class="fas fa-${weatherData.icon} fa-2x text-warning"></i>
                    <h4 class="mt-2">${weatherData.temp}°C</h4>
                    <p class="mb-0">${weatherData.condition}</p>
                    <small>Nem: %${weatherData.humidity}</small>
                </div>
            `;
        } catch (error) {
            console.error('Weather update failed:', error);
            weatherElement.innerHTML = '<div class="text-center">Hava durumu yüklenemedi</div>';
        }
    }

    updateWeather();
    // Update weather every 30 minutes
    setInterval(updateWeather, 1800000);
}

// Enhanced Prayer Times with API Integration
function initializePrayerTimes() {
    const prayerElement = document.getElementById('prayer-times-data');
    if (!prayerElement) return;

    async function updatePrayerTimes() {
        try {
            // Simulated API call - Replace with actual API
            const prayerTimes = {
                imsak: '05:30',
                gunes: '07:02',
                ogle: '12:45',
                ikindi: '15:30',
                aksam: '18:28',
                yatsi: '19:52'
            };

            const times = Object.entries(prayerTimes).map(([name, time]) => {
                const isCurrentPrayer = isCurrentTime(time);
                return `
                    <div class="prayer-time ${isCurrentPrayer ? 'current-prayer' : ''}" 
                         data-bs-toggle="tooltip" 
                         title="${isCurrentPrayer ? 'Şu anki vakit' : ''}">
                        ${name.charAt(0).toUpperCase() + name.slice(1)}: ${time}
                    </div>
                `;
            }).join('');

            prayerElement.innerHTML = times;
        } catch (error) {
            console.error('Prayer times update failed:', error);
            prayerElement.innerHTML = '<div class="text-center">Namaz vakitleri yüklenemedi</div>';
        }
    }

    function isCurrentTime(time) {
        const now = new Date();
        const [hours, minutes] = time.split(':').map(Number);
        const timeDate = new Date();
        timeDate.setHours(hours, minutes, 0);
        return Math.abs(now - timeDate) < 1800000; // Within 30 minutes
    }

    updatePrayerTimes();
    // Update prayer times every hour
    setInterval(updatePrayerTimes, 3600000);
}

function initializeNavigation() {
    // Mobile Menu Toggle
    const menuBtn = document.querySelector('.mobile-menu-btn');
    const navbarCollapse = document.querySelector('.navbar-collapse');
    const overlay = document.createElement('div');
    overlay.className = 'mobile-menu-overlay';
    document.body.appendChild(overlay);

    function closeMenu() {
        menuBtn.classList.remove('active');
        navbarCollapse.classList.remove('show');
        navbarCollapse.classList.remove('menu-opening');
        navbarCollapse.classList.add('menu-closing');
        overlay.classList.remove('active');
        document.body.classList.remove('menu-open');
    }

    function toggleMenu(e) {
        e.stopPropagation(); // Menü butonuna tıklamayı document click'ten izole et
        
        if (navbarCollapse.classList.contains('show')) {
            closeMenu();
        } else {
            menuBtn.classList.add('active');
            navbarCollapse.classList.add('show');
            navbarCollapse.classList.add('menu-opening');
            navbarCollapse.classList.remove('menu-closing');
            overlay.classList.add('active');
            document.body.classList.add('menu-open');
        }
    }

    if (menuBtn && navbarCollapse) {
        // Toggle menu on button click
        menuBtn.addEventListener('click', toggleMenu);

        // Close menu on overlay click
        overlay.addEventListener('click', closeMenu);

        // Close menu on link click
        navbarCollapse.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', closeMenu);
        });

        // Close menu on document click (boş alana tıklama)
        document.addEventListener('click', function(e) {
            if (navbarCollapse.classList.contains('show') && 
                !navbarCollapse.contains(e.target) && 
                !menuBtn.contains(e.target)) {
                closeMenu();
            }
        });

        // Close menu on ESC key press
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && navbarCollapse.classList.contains('show')) {
                closeMenu();
            }
        });

        // Prevent clicks inside navbar from closing menu
        navbarCollapse.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    // Smooth Scroll (aynı kalacak)
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Navbar Scroll Effect (aynı kalacak)
    let lastScroll = 0;
    const header = document.querySelector('.main-header');
    if (header) {
        window.addEventListener('scroll', function() {
            const currentScroll = window.pageYOffset;
            if (currentScroll <= 0) {
                header.classList.remove('scrolled', 'scroll-up');
                return;
            }
            
            if (currentScroll > lastScroll && !header.classList.contains('scroll-down')) {
                header.classList.remove('scroll-up');
                header.classList.add('scroll-down');
            } else if (currentScroll < lastScroll && header.classList.contains('scroll-down')) {
                header.classList.remove('scroll-down');
                header.classList.add('scroll-up');
            }
            lastScroll = currentScroll;
        });
    }
}
// Welcome Popup
function initializePopup() {
    const popup = document.querySelector('.welcome-popup');
    const overlay = document.querySelector('.popup-overlay');
    const closeBtn = document.querySelector('.popup-close');

    if (popup && overlay && closeBtn) {
        // Show popup after 2 seconds
        setTimeout(() => {
            popup.classList.add('active');
            overlay.classList.add('active');
        }, 2000);

        // Close popup
        function closePopup() {
            popup.classList.remove('active');
            overlay.classList.remove('active');
        }

        closeBtn.addEventListener('click', closePopup);
        overlay.addEventListener('click', closePopup);
    }
}

// Initialize Bootstrap Components
function initializeTooltips() {
    try {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    } catch (error) {
        console.error('Tooltip initialization failed:', error);
    }
}

// Enhanced Carousel
function initializeCarousel() {
    try {
        const carouselElement = document.querySelector('#projectCarousel');
        if (carouselElement) {
            const carousel = new bootstrap.Carousel(carouselElement, {
                interval: 5000,
                wrap: true,
                touch: true
            });

            // Pause on hover
            carouselElement.addEventListener('mouseenter', () => carousel.pause());
            carouselElement.addEventListener('mouseleave', () => carousel.cycle());

            // Keyboard navigation
            document.addEventListener('keydown', function(event) {
                if (event.key === 'ArrowLeft') {
                    carousel.prev();
                } else if (event.key === 'ArrowRight') {
                    carousel.next();
                }
            });
        }
    } catch (error) {
        console.error('Carousel initialization failed:', error);
    }
}
