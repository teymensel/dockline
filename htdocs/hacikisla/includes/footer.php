<?php
// Doğrudan erişimi engelle
if (!defined('INCLUDED') && basename($_SERVER['PHP_SELF']) == 'footer.php') {
    header('HTTP/1.0 403 Forbidden');
    exit('Bu dosyaya doğrudan erişim yasaktır.');
}
?>
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-5 mb-lg-0">
                    <div class="footer-logo">
                        <?php if (isset($pageLogo)): ?>
                            <img src="<?php echo $pageLogo; ?>" alt="<?php echo isset($pageTitle) ? $pageTitle : 'Hacıkışla Köyü Derneği'; ?> Logo">
                        <?php else: ?>
                            <img src="/system/image/logo-png.png" alt="Hacıkışla Köyü Derneği Logo">
                        <?php endif; ?>
                    </div>
                    <div class="footer-about">
                        <p><?php echo isset($site) && isset($site['description_short']) ? htmlspecialchars($site['description_short']) : 'Hacıkışla Köyü Derneği, köyümüzün gelişimi ve dayanışması için çalışan bir sivil toplum kuruluşudur.'; ?></p>
                    </div>
                    <div class="footer-social">
                        <?php if (isset($social_media) && is_array($social_media)): ?>
                            <?php foreach ($social_media as $social): ?>
                                <a href="<?php echo htmlspecialchars($social['url']); ?>" class="footer-social-link" target="_blank" aria-label="<?php echo htmlspecialchars($social['platform']); ?>">
                                    <i class="fab fa-<?php echo strtolower(htmlspecialchars($social['platform'])); ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Varsayılan sosyal medya linkleri -->
                            <a href="#" class="footer-social-link" target="_blank" aria-label="Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="footer-social-link" target="_blank" aria-label="Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="footer-social-link" target="_blank" aria-label="Instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-5 mb-md-0">
                    <h5 class="footer-title">Hızlı Bağlantılar</h5>
                    <ul class="footer-links">
                        <?php if (isset($navigation) && is_array($navigation)): ?>
                            <?php foreach ($navigation as $nav_item): ?>
                                <li>
                                    <a href="<?php echo htmlspecialchars($nav_item['url']); ?>">
                                        <?php if (!empty($nav_item['icon'])): ?>
                                            <i class="<?php echo htmlspecialchars($nav_item['icon']); ?>"></i>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($nav_item['title']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Varsayılan bağlantılar -->
                            <li><a href="index.php"><i class="fas fa-home"></i> Ana Sayfa</a></li>
                            <li><a href="hakkimizda.php"><i class="fas fa-info-circle"></i> Hakkımızda</a></li>
                            <li><a href="haberler.php"><i class="fas fa-newspaper"></i> Haberler</a></li>
                            <li><a href="iletisim.php"><i class="fas fa-envelope"></i> İletişim</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-5 mb-md-0">
                    <h5 class="footer-title">İletişim</h5>
                    <?php if (isset($contact) && isset($contact['address_short'])): ?>
                        <div class="footer-contact-item">
                            <div class="footer-contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <?php echo htmlspecialchars($contact['address_short']); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($contact) && isset($contact['phone'])): ?>
                        <div class="footer-contact-item">
                            <div class="footer-contact-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div>
                                <?php echo htmlspecialchars($contact['phone']); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($contact) && isset($contact['email'])): ?>
                        <div class="footer-contact-item">
                            <div class="footer-contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <?php echo htmlspecialchars($contact['email']); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!isset($contact) || (!isset($contact['address_short']) && !isset($contact['phone']) && !isset($contact['email']))): ?>
                        <!-- Varsayılan iletişim bilgileri -->
                        <div class="footer-contact-item">
                            <div class="footer-contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                Hacıkışla Köyü, Hendek, Sakarya
                            </div>
                        </div>
                        <div class="footer-contact-item">
                            <div class="footer-contact-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div>
                                +90 555 123 4567
                            </div>
                        </div>
                        <div class="footer-contact-item">
                            <div class="footer-contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                info@hacikislakoyu.org
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">Bülten</h5>
                    <div class="footer-newsletter">
                        <p>Gelişmelerden haberdar olmak için bültenimize abone olun.</p>
                        <form class="footer-newsletter-form" action="bulten-kayit.php" method="post">
                            <input type="email" name="email" class="footer-newsletter-input" placeholder="E-posta adresiniz" required>
                            <button type="submit" class="footer-newsletter-button">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="footer-copyright">
                            <?php echo isset($pageCopyright) ? $pageCopyright : '© ' . date('Y') . ' Hacıkışla Köyü Derneği. Tüm Hakları Saklıdır.'; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="footer-bottom-links">
                            <a href="privacy-policy.php">Gizlilik Politikası</a>
                            <a href="cookie-policy.php">Çerez Politikası</a>
                            <a href="terms-of-policy.php">Kullanım Koşulları</a>
                            <a href="https://teymensel.com" target="_blank">TeymenselDKS V1.1</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Widget -->
    <?php if (isset($whatsapp) && !empty($whatsapp) && isset($whatsapp['active']) && $whatsapp['active'] == 1): ?>
    <div class="whatsapp-box">
        <button class="whatsapp-trigger" id="whatsappTrigger">
            <i class="fab fa-whatsapp"></i>
        </button>
        <div class="whatsapp-content" id="whatsappContent">
            <div class="whatsapp-header">
                <div class="whatsapp-profile">
                    <img src="<?php echo htmlspecialchars($whatsapp['profile_image'] ?? '/assets/images/profile.jpg'); ?>" alt="Dernek Profil">
                    <div class="whatsapp-profile-info">
                        <h6 class="text-white"><?php echo htmlspecialchars($whatsapp['name'] ?? 'Dernek Yönetimi'); ?></h6>
                        <small class="text-white-50">Çevrimiçi</small>
                    </div>
                </div>
                <button class="whatsapp-close" id="whatsappClose">&times;</button>
            </div>
            <div class="whatsapp-chat">
                <div class="chat-time"><?php echo date('H:i'); ?></div>
                <div class="chat-message">
                    <div class="message-bubble">
                        <p><?php echo htmlspecialchars($whatsapp['greeting'] ?? $whatsapp['message'] ?? 'Merhaba 👋 Size nasıl yardımcı olabiliriz?'); ?></p>
                    </div>
                </div>
            </div>
            <div class="whatsapp-footer">
                <a href="https://wa.me/<?php echo htmlspecialchars(str_replace(['+', ' ', '-'], '', $whatsapp['phone'] ?? '')); ?>?text=<?php echo urlencode($whatsapp['default_message'] ?? 'Merhaba, bilgi almak istiyorum.'); ?>" class="whatsapp-start-btn" target="_blank">
                    <i class="fab fa-whatsapp me-2"></i> Sohbeti Başlat
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Back to Top Button -->
    <div class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <?php if (isset($additionalScripts) && is_array($additionalScripts)): ?>
        <?php foreach ($additionalScripts as $script): ?>
            <script src="<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Preloader
            setTimeout(function() {
                const preloader = document.getElementById('preloader');
                if (preloader) {
                    preloader.classList.add('loaded');
                }
            }, 800);
            
            // Initialize AOS
            if (typeof AOS !== 'undefined') {
                AOS.init({
                    duration: 800,
                    easing: 'ease-in-out',
                    once: true,
                    mirror: false,
                    disable: window.innerWidth < 768 // Disable on mobile for better performance
                });
            }
            
            // Navbar Scroll
            const navbar = document.getElementById('main-navbar');
            if (navbar) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 100) {
                        navbar.classList.add('scrolled');
                    } else {
                        navbar.classList.remove('scrolled');
                    }
                });
            }
            
            // Current Date and Time
            function updateDateTime() {
                const now = new Date();
                const options = {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                };
                const dateTimeElement = document.getElementById('current-date-time');
                if (dateTimeElement) {
                    dateTimeElement.textContent = now.toLocaleDateString('tr-TR', options);
                }
            }
            updateDateTime();
            setInterval(updateDateTime, 60000);
            
            // WhatsApp Widget
            const whatsappTrigger = document.getElementById('whatsappTrigger');
            const whatsappContent = document.getElementById('whatsappContent');
            const whatsappClose = document.getElementById('whatsappClose');
            if (whatsappTrigger && whatsappContent && whatsappClose) {
                whatsappTrigger.addEventListener('click', function() {
                    whatsappContent.style.display = whatsappContent.style.display === 'block' ? 'none' : 'block';
                });
                whatsappClose.addEventListener('click', function() {
                    whatsappContent.style.display = 'none';
                });
            }
            
            // Back to Top Button
            const backToTopButton = document.getElementById('backToTop');
            if (backToTopButton) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 300) {
                        backToTopButton.classList.add('active');
                    } else {
                        backToTopButton.classList.remove('active');
                    }
                });
                backToTopButton.addEventListener('click', function() {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                });
            }
            
            // Mobile menu improvements
            const navbarToggler = document.querySelector('.navbar-toggler');
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarToggler && navbarCollapse) {
                // Close menu when clicking outside
                document.addEventListener('click', function(event) {
                    const isClickInside = navbarToggler.contains(event.target) || navbarCollapse.contains(event.target);
                    if (!isClickInside && navbarCollapse.classList.contains('show')) {
                        navbarToggler.click();
                    }
                });
                // Close menu when clicking on a nav link (for mobile)
                const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (navbarCollapse.classList.contains('show')) {
                            navbarToggler.click();
                        }
                    });
                });
            }
            
            <?php if (isset($customJS)): ?>
                // Özel JavaScript kodları
                <?php echo $customJS; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>