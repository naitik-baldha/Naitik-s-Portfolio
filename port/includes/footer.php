<?php
/**
 * User Panel Footer Include
 * Displays the premium 5-column footer layout, live counters, and scripts.
 */
?>
    <!-- Footer Section -->
    <footer class="footer-premium">
        <div class="container">
            <div class="row g-4 mb-5">
                <!-- Column 1: Portfolio Information -->
                <div class="col-lg-3 col-md-6">
                    <a class="footer-logo d-flex align-items-center" href="#home">
                        <?php 
                        $logo_display_type = $settings['logo_display_type'] ?? 'text';
                        $site_logo_image = $settings['site_logo_image'] ?? '';
                        if (($logo_display_type === 'image' || $logo_display_type === 'both') && !empty($site_logo_image)): ?>
                            <img src="<?php echo htmlspecialchars($site_logo_image); ?>" alt="Logo" class="site-logo-img me-2" style="max-height: 32px; object-fit: contain;">
                        <?php endif; ?>
                        <?php if ($logo_display_type === 'text' || $logo_display_type === 'both' || empty($site_logo_image)): ?>
                            <span><?php echo htmlspecialchars(substr($logo_text, 0, 1)); ?></span><?php echo htmlspecialchars(substr($logo_text, 1)); ?>
                        <?php endif; ?>
                    </a>
                    <p class="small text-muted mb-4"><?php echo $profile_subtitle; ?></p>
                    <p class="small mb-0 text-muted">⚡ Building real projects & learning everyday.</p>
                </div>
                
                <!-- Column 2: Quick Links -->
                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="#home"><i class="fas fa-chevron-right me-2 small"></i>Home</a></li>
                        <li><a href="#about"><i class="fas fa-chevron-right me-2 small"></i>About</a></li>
                        <li><a href="#skills"><i class="fas fa-chevron-right me-2 small"></i>Skills</a></li>
                        <li><a href="#projects"><i class="fas fa-chevron-right me-2 small"></i>Projects</a></li>
                        <li><a href="#certificates"><i class="fas fa-chevron-right me-2 small"></i>Certificates</a></li>
                        <li><a href="#contact"><i class="fas fa-chevron-right me-2 small"></i>Contact</a></li>
                    </ul>
                </div>
                
                <!-- Column 3: Resources Library -->
                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">Resources</h5>
                    <ul class="footer-links">
                        <li><a href="#interests"><i class="fas fa-book me-2 small"></i>Books</a></li>
                        <li><a href="#interests"><i class="fas fa-file-pdf me-2 small"></i>PDFs</a></li>
                        <li><a href="#interests"><i class="fas fa-sticky-note me-2 small"></i>Study Notes</a></li>
                        <li><a href="#interests"><i class="fas fa-graduation-cap me-2 small"></i>Materials</a></li>
                    </ul>
                </div>
                
                <!-- Column 4: Contact Details -->
                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">Contact Details</h5>
                    <p class="small mb-2 text-muted"><i class="fas fa-map-marker-alt me-2 text-primary"></i><?php echo htmlspecialchars($settings['contact_location'] ?? 'Surat, Gujarat, India'); ?></p>
                    <p class="small mb-2 text-muted"><i class="fas fa-envelope me-2 text-primary"></i><?php echo htmlspecialchars($settings['contact_email'] ?? 'naitik@example.com'); ?></p>
                    <?php if (!empty($settings['contact_phone'])): ?>
                    <p class="small mb-2 text-muted"><i class="fas fa-phone me-2 text-primary"></i><?php echo htmlspecialchars($settings['contact_phone']); ?></p>
                    <?php endif; ?>
                    <p class="small text-muted"><i class="fas fa-clock me-2 text-primary"></i>Mon - Sun: 24/7</p>
                </div>
                
                <!-- Column 5: Live Visitor Analytics -->
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">Live Analytics</h5>
                    <div class="footer-counter-badge">
                        <span class="small text-muted"><i class="far fa-eye me-2 text-primary"></i>Total Visitors:</span>
                        <span class="footer-counter-num" id="counter-total-visitors">0</span>
                    </div>
                    <div class="footer-counter-badge">
                        <span class="small text-muted"><i class="fas fa-desktop me-2 text-primary"></i>Desktop Users:</span>
                        <span class="footer-counter-num" id="counter-desktop-visitors">0</span>
                    </div>
                    <div class="footer-counter-badge">
                        <span class="small text-muted"><i class="fas fa-mobile-alt me-2 text-primary"></i>Mobile Users:</span>
                        <span class="footer-counter-num" id="counter-mobile-visitors">0</span>
                    </div>
                    <div class="footer-counter-badge">
                        <span class="small text-muted"><i class="fas fa-tablet-alt me-2 text-primary"></i>Tablet Users:</span>
                        <span class="footer-counter-num" id="counter-tablet-visitors">0</span>
                    </div>
                    <div class="footer-counter-badge">
                        <span class="small text-muted"><i class="fas fa-download me-2 text-primary"></i>Downloads:</span>
                        <span class="footer-counter-num" id="counter-downloads">0</span>
                    </div>
                    <div class="text-end mt-2">
                        <span class="text-muted" style="font-size: 0.75rem;">Last update: <span id="counter-last-update">Just now</span></span>
                    </div>
                </div>
            </div>
            
            <div class="row pt-4 border-top">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <p class="small text-muted mb-0"><?php echo htmlspecialchars($settings['footer_text'] ?? '© 2026 Naitik S. Baldha. All Rights Reserved.'); ?></p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="small text-muted mb-0">Crafted with PHP, MySQL & Glassmorphic CSS</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="back-to-top" title="Go to top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- JS Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Init AOS Animations
        AOS.init({
            duration: 800,
            once: true,
            easing: 'ease-out-quad'
        });
    </script>

    <!-- Custom Footer Scripts Injection -->
    <?php if (!empty($settings['custom_footer_scripts'])) echo $settings['custom_footer_scripts']; ?>
</body>
</html>
