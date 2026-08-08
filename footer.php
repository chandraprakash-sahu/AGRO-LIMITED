</div> <!-- End main-content -->

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <!-- Column 1: About -->
            <div class="col-lg-4 col-md-6 mb-4">
                <h5 class="footer-title">
                    <i class="fas fa-seedling me-2"></i>
                    <?php echo $settings['shop_name']; ?>
                </h5>
                <p class="footer-text">
                    Your trusted partner for agriculture medicines and solutions. Quality products for better farming and higher yields.
                </p>
                <div class="social-links">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <!-- Column 2: Quick Links -->
            <div class="col-lg-2 col-md-6 mb-4">
                <h5 class="footer-title">Quick Links</h5>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fas fa-chevron-right"></i> Home</a></li>
                    <li><a href="categories.php"><i class="fas fa-chevron-right"></i> Categories</a></li>
                    <li><a href="products.php"><i class="fas fa-chevron-right"></i> Products</a></li>
                    <li><a href="about.php"><i class="fas fa-chevron-right"></i> About Us</a></li>
                    <li><a href="contact.php"><i class="fas fa-chevron-right"></i> Contact</a></li>
                </ul>
            </div>
            
            <!-- Column 3: Categories -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="footer-title">Popular Categories</h5>
                <ul class="footer-links">
                    <?php 
                    $footer_cats = $pdo->query("SELECT * FROM category_tbl WHERE status = 'active' ORDER BY category_name LIMIT 5")->fetchAll();
                    foreach ($footer_cats as $cat): 
                    ?>
                    <li><a href="products.php?category=<?php echo $cat['id']; ?>"><i class="fas fa-chevron-right"></i> <?php echo htmlspecialchars($cat['category_name']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Column 4: Contact -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="footer-title">Contact Info</h5>
                <ul class="footer-contact">
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo $settings['address']; ?></span>
                    </li>
                    <li>
                        <i class="fas fa-phone"></i>
                        <a href="tel:<?php echo $settings['contact_phone']; ?>"><?php echo $settings['contact_phone']; ?></a>
                    </li>
                    <li>
                        <i class="fab fa-whatsapp"></i>
                        <a href="https://wa.me/<?php echo $settings['whatsapp']; ?>" target="_blank"><?php echo $settings['whatsapp']; ?></a>
                    </li>
                    <li>
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:info@agricultureshop.com">info@agricultureshop.com</a>
                    </li>
                    <li>
                        <i class="fas fa-clock"></i>
                        <span>Mon - Sat: 9AM - 7PM</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Bottom Bar -->
        <div class="bottom-bar">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="copyright">
                        &copy; <?php echo date('Y'); ?> <?php echo $settings['shop_name']; ?>. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <div class="payment-icons">
                        <i class="fab fa-cc-visa"></i>
                        <i class="fab fa-cc-mastercard"></i>
                        <i class="fab fa-cc-amex"></i>
                        <i class="fab fa-cc-paypal"></i>
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- WhatsApp Floating Button -->
<?php if ($settings['whatsapp']): ?>
<a href="https://wa.me/<?php echo $settings['whatsapp']; ?>?text=Hi, I'm interested in your agriculture products" 
   class="whatsapp-float" target="_blank">
    <i class="fab fa-whatsapp"></i>
    <span class="whatsapp-text">Chat with us</span>
</a>
<?php endif; ?>

<!-- Back to Top Button -->
<button onclick="topFunction()" id="backToTop" class="back-to-top">
    <i class="fas fa-arrow-up"></i>
</button>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    // Toggle sidebar when hamburger menu is clicked
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
    }
    
    // Close sidebar when overlay is clicked
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }
    
    // Close sidebar when pressing ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }
    });
    
    // Close sidebar when clicking a link (mobile)
    document.querySelectorAll('.sidebar .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });
    });
    
    // Close sidebar on window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 768) {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }
    });
});

// Back to Top Button
window.onscroll = function() {
    const backToTop = document.getElementById("backToTop");
    if (document.body.scrollTop > 20 || document.documentElement.scrollTop > 20) {
        backToTop.classList.add("show");
    } else {
        backToTop.classList.remove("show");
    }
};

function topFunction() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<style>
    /* Footer Styles - Full Width */
    .footer {
        background: #ffffff;
        color: #4a5a6a;
        padding: 50px 0 0;
        margin-top: 50px;
        position: relative;
        border-top: 4px solid #32CD32;
        box-shadow: 0 -2px 20px rgba(0,0,0,0.05);
        width: 100%;
    }
    
    .footer-title {
        color: #32CD32;
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 20px;
        position: relative;
        padding-bottom: 10px;
    }
    
    .footer-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 40px;
        height: 3px;
        background: #32CD32;
        border-radius: 2px;
    }
    
    .footer-text {
        color: #6c7a8a;
        line-height: 1.7;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }
    
    .social-links {
        display: flex;
        gap: 12px;
    }
    
    .social-icon {
        width: 38px;
        height: 38px;
        background: #f0f2f5;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6c7a8a;
        transition: all 0.3s;
        text-decoration: none;
    }
    
    .social-icon:hover {
        background: #32CD32;
        color: white;
        transform: translateY(-3px);
    }
    
    .footer-links {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .footer-links li {
        margin-bottom: 10px;
    }
    
    .footer-links a {
        color: #6c7a8a;
        text-decoration: none;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.95rem;
    }
    
    .footer-links a:hover {
        color: #32CD32;
        transform: translateX(5px);
    }
    
    .footer-links a i {
        font-size: 10px;
        color: #32CD32;
    }
    
    .footer-contact {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .footer-contact li {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 12px;
        color: #6c7a8a;
        font-size: 0.95rem;
    }
    
    .footer-contact li i {
        color: #32CD32;
        margin-top: 3px;
        width: 18px;
    }
    
    .footer-contact a {
        color: #6c7a8a;
        text-decoration: none;
        transition: color 0.3s;
    }
    
    .footer-contact a:hover {
        color: #32CD32;
    }
    
    .bottom-bar {
        padding: 20px 0;
        border-top: 1px solid #eef2f7;
        margin-top: 30px;
    }
    
    .copyright {
        color: #6c7a8a;
        margin: 0;
        font-size: 0.9rem;
    }
    
    .payment-icons {
        display: flex;
        gap: 15px;
        justify-content: flex-end;
        font-size: 1.5rem;
        color: #8899aa;
    }
    
    .payment-icons i:hover {
        color: #32CD32;
        transition: color 0.3s;
    }
    
    /* WhatsApp Floating Button */
    .whatsapp-float {
        position: fixed;
        bottom: 80px;
        right: 20px;
        background: #25D366;
        color: white;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 15px rgba(37,211,102,0.3);
        z-index: 999;
        transition: all 0.3s ease;
        text-decoration: none;
    }
    
    .whatsapp-float:hover {
        transform: scale(1.1);
        color: white;
        width: auto;
        border-radius: 50px;
        padding: 0 20px;
        gap: 10px;
        box-shadow: 0 6px 25px rgba(37,211,102,0.4);
    }
    
    .whatsapp-float:hover .whatsapp-text {
        display: inline;
    }
    
    .whatsapp-text {
        display: none;
        font-size: 14px;
        font-weight: 500;
    }
    
    /* Back to Top Button */
    .back-to-top {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #32CD32;
        color: white;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        cursor: pointer;
        z-index: 999;
        transition: all 0.3s;
        border: none;
        opacity: 0;
        visibility: hidden;
        box-shadow: 0 4px 15px rgba(50,205,50,0.3);
    }
    
    .back-to-top.show {
        opacity: 1;
        visibility: visible;
    }
    
    .back-to-top:hover {
        background: #228B22;
        transform: translateY(-3px);
        box-shadow: 0 6px 25px rgba(50,205,50,0.4);
    }
    
    /* Responsive */
    @media (max-width: 767px) {
        .footer {
            padding: 30px 0 0;
        }
        
        .footer-title {
            text-align: center;
        }
        
        .footer-title::after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .footer-text {
            text-align: center;
        }
        
        .social-links {
            justify-content: center;
        }
        
        .footer-links {
            text-align: center;
        }
        
        .footer-contact li {
            justify-content: center;
        }
        
        .payment-icons {
            justify-content: center;
            margin-top: 10px;
        }
        
        .copyright {
            text-align: center;
        }
        
        .whatsapp-float {
            bottom: 70px;
            right: 15px;
            width: 45px;
            height: 45px;
            font-size: 20px;
        }
    }
    
    @media (max-width: 480px) {
        .footer-text {
            font-size: 0.85rem;
        }
        
        .footer-links a {
            font-size: 0.85rem;
        }
        
        .footer-contact li {
            font-size: 0.85rem;
        }
        
        .payment-icons {
            font-size: 1.2rem;
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script src="assets/js/scroll-animate.js"></script>
</body>
</html>