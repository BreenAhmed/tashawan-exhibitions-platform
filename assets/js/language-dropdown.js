// Language Dropdown Functionality
document.addEventListener('DOMContentLoaded', function() {
    const languageDropdowns = document.querySelectorAll('.language-dropdown');
    
    languageDropdowns.forEach(dropdown => {
        const toggle = dropdown.querySelector('.language-switch');
        const menu = dropdown.querySelector('.language-dropdown-menu');
        
        // Toggle dropdown on click
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Close all other dropdowns
            languageDropdowns.forEach(other => {
                if (other !== dropdown) {
                    other.classList.remove('active');
                }
            });
            
            // Toggle current dropdown
            dropdown.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!dropdown.contains(e.target)) {
                dropdown.classList.remove('active');
            }
        });
        
        // Close dropdown on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                dropdown.classList.remove('active');
            }
        });
        
        // Handle language option clicks
        const languageOptions = dropdown.querySelectorAll('.language-option');
        languageOptions.forEach(option => {
            option.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all options
                languageOptions.forEach(opt => opt.classList.remove('active'));
                
                // Add active class to clicked option
                option.classList.add('active');
                
                // Close dropdown
                dropdown.classList.remove('active');
                
                // Navigate to selected language
                const href = option.getAttribute('href');
                if (href) {
                    window.location.href = href;
                }
            });
        });
    });
    
    // Add smooth hover effects
    languageDropdowns.forEach(dropdown => {
        const options = dropdown.querySelectorAll('.language-option');
        
        options.forEach(option => {
            option.addEventListener('mouseenter', function() {
                // Add subtle animation
                this.style.transform = 'translateX(5px)';
            });
            
            option.addEventListener('mouseleave', function() {
                // Reset animation
                this.style.transform = 'translateX(0)';
            });
        });
    });
    
    // RTL support for hover effects
    const isRTL = document.documentElement.dir === 'rtl';
    if (isRTL) {
        languageDropdowns.forEach(dropdown => {
            const options = dropdown.querySelectorAll('.language-option');
            
            options.forEach(option => {
                option.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(-5px)';
                });
                
                option.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    }
});

// Mobile brand-adjacent language dropdown toggle
function toggleMobileBrandLangDropdown(event) {
    event.preventDefault();
    event.stopPropagation();
    const menu = document.getElementById('mobileBrandLangMenu');
    if (!menu) return;
    menu.classList.toggle('show');
}

// Close the mobile brand menu when clicking outside
document.addEventListener('click', function(e) {
    const menu = document.getElementById('mobileBrandLangMenu');
    const btn = document.querySelector('.mobile-brand-lang-btn');
    if (!menu) return;
    if (menu.classList.contains('show') && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
        menu.classList.remove('show');
    }
});
