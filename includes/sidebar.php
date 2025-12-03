<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    /* ===== HEADER STYLES ===== */
.header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 30px;
    z-index: 1000;
    border-bottom: 3px solid rgba(255, 255, 255, 0.1);
}

.logo {
    font-size: 28px;
    font-weight: 700;
    color: #ffffff;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    letter-spacing: -0.5px;
    position: relative;
}

.logo::before {
    content: "";
    margin-right: 10px;
    font-size: 24px;
    filter: drop-shadow(2px 2px 4px rgba(0, 0, 0, 0.3));
}

.user-menu {
    display: flex;
    align-items: center;
    gap: 20px;
}

.user-info {
    text-align: right;
    color: #ffffff;
}

.user-name {
    font-weight: 600;
    font-size: 16px;
    margin-bottom: 2px;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.user-role {
    font-size: 13px;
    opacity: 0.9;
    background: rgba(255, 255, 255, 0.15);
    padding: 2px 8px;
    border-radius: 12px;
    display: inline-block;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.logout-btn {
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    padding: 10px 16px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    border: 2px solid rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.logout-btn:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    border-color: rgba(255, 255, 255, 0.4);
}

.logout-btn i {
    font-size: 16px;
}

/* ===== SIDEBAR STYLES ===== */
.sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    width: 280px;
    height: calc(100vh - 70px);
    background: linear-gradient(180deg, #2c3e50 0%, #34495e 50%, #2c3e50 100%);
    box-shadow: 5px 0 20px rgba(0, 0, 0, 0.1);
    overflow-y: auto;
    z-index: 999;
    transition: all 0.3s ease;
}

.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.3);
}

.sidebar-menu {
    list-style: none;
    margin: 0;
    padding: 20px 0;
}

.menu-item {
    margin: 0;
    position: relative;
}

.menu-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 4px;
    height: 100%;
    background: transparent;
    transition: all 0.3s ease;
}

.menu-link {
    display: flex;
    align-items: center;
    padding: 16px 25px;
    color: #ecf0f1;
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    margin: 2px 15px;
    border-radius: 12px;
    font-weight: 500;
    letter-spacing: 0.3px;
}

.menu-link::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(52, 152, 219, 0.1), rgba(155, 89, 182, 0.1));
    border-radius: 12px;
    opacity: 0;
    transition: all 0.3s ease;
    z-index: -1;
}

.menu-link:hover::before {
    opacity: 1;
    transform: scale(1.02);
}

.menu-link:hover {
    color: #ffffff;
    transform: translateX(8px);
    box-shadow: 0 5px 20px rgba(52, 152, 219, 0.2);
}

.menu-link.active {
    background: linear-gradient(135deg, #3498db, #9b59b6);
    color: #ffffff;
    box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
    transform: translateX(8px);
}

.menu-link.active::before {
    opacity: 0;
}

.menu-item:has(.menu-link.active)::before {
    background: linear-gradient(180deg, #3498db, #9b59b6);
}

.menu-icon {
    width: 20px;
    font-size: 18px;
    margin-right: 15px;
    text-align: center;
    color: inherit;
    transition: all 0.3s ease;
}

.menu-link:hover .menu-icon,
.menu-link.active .menu-icon {
    transform: scale(1.1);
    text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
}

.menu-text {
    font-size: 15px;
    font-weight: 500;
    flex: 1;
    transition: all 0.3s ease;
}

/* ===== ROLE-SPECIFIC STYLING ===== */
/* Admin role accent color */
body[data-role="admin"] .menu-link.active {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    box-shadow: 0 8px 25px rgba(231, 76, 60, 0.3);
}

body[data-role="admin"] .menu-item:has(.menu-link.active)::before {
    background: linear-gradient(180deg, #e74c3c, #c0392b);
}

/* Staff role accent color */
body[data-role="staff"] .menu-link.active {
    background: linear-gradient(135deg, #27ae60, #229954);
    box-shadow: 0 8px 25px rgba(39, 174, 96, 0.3);
}

body[data-role="staff"] .menu-item:has(.menu-link.active)::before {
    background: linear-gradient(180deg, #27ae60, #229954);
}

/* Employee role accent color */
body[data-role="employee"] .menu-link.active {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    box-shadow: 0 8px 25px rgba(243, 156, 18, 0.3);
}

body[data-role="employee"] .menu-item:has(.menu-link.active)::before {
    background: linear-gradient(180deg, #f39c12, #e67e22);
}

/* ===== RESPONSIVE DESIGN ===== */
/* Mobile Sidebar Toggle */
.sidebar-toggle {
    display: none;
    background: rgba(255, 255, 255, 0.1);
    border: none;
    color: red;
    font-size: 20px;
    padding: 10px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.sidebar-toggle:hover {
    background: rgba(255, 255, 255, 0.12);
    transform: scale(1.05);
}

/* Main content area adjustment */
.main-content {
    margin-left: 280px;
    margin-top: 70px;
    min-height: calc(100vh - 70px);
    padding: 30px;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    transition: all 0.3s ease;
}

/* ===== TABLET STYLES ===== */
@media (max-width: 1024px) {
    .header {
        padding: 0 20px;
    }
    
    .logo {
        font-size: 24px;
    }
    
    .user-name {
        font-size: 15px;
    }
    
    .sidebar {
        width: 260px;
    }
    
    .main-content {
        margin-left: 260px;
        padding: 25px;
    }
    
    .menu-link {
        padding: 14px 20px;
        margin: 2px 12px;
    }
    
    .menu-text {
        font-size: 14px;
    }
}

/* ===== MOBILE STYLES ===== */
@media (max-width: 768px) {
    .header {
        padding: 0 15px;
    }
    
    .logo {
        font-size: 20px;
    }
    
    .logo::before {
        font-size: 18px;
        margin-right: 8px;
    }
    
    .user-info {
        display: none;
    }
    
    .logout-btn {
        padding: 8px 12px;
        font-size: 13px;
    }
    
    .sidebar-toggle {
        display: block;
    }
    
    .sidebar {
        transform: translateX(-100%);
        width: 280px;
        z-index: 1001;
    }
    
    .sidebar.open {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
        padding: 20px 15px;
    }
    
    /* Mobile overlay */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 70px;
        left: 0;
        width: 100%;
        height: calc(100vh - 70px);
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
    }
    
    .sidebar-overlay.active {
        display: block;
    }
}

@media (max-width: 480px) {
    .header {
        height: 60px;
        padding: 0 10px;
    }
    
    .logo {
        font-size: 18px;
    }
    
    .sidebar {
        top: 60px;
        height: calc(100vh - 60px);
        width: 100%;
        max-width: 300px;
    }
    
    .main-content {
        margin-top: 60px;
        padding: 15px 10px;
    }
    
    .menu-link {
        padding: 12px 15px;
        margin: 1px 8px;
    }
    
    .menu-icon {
        margin-right: 12px;
        font-size: 16px;
    }
    
    .menu-text {
        font-size: 13px;
    }
    
    .logout-btn {
        padding: 6px 10px;
        font-size: 12px;
    }
    
    .sidebar-overlay.active {
        top: 60px;
        height: calc(100vh - 60px);
    }
}

/* ===== ANIMATIONS ===== */
@keyframes slideInLeft {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.sidebar {
    animation: slideInLeft 0.3s ease-out;
}

.menu-item {
    animation: fadeIn 0.5s ease-out;
}

.menu-item:nth-child(1) { animation-delay: 0.1s; }
.menu-item:nth-child(2) { animation-delay: 0.2s; }
.menu-item:nth-child(3) { animation-delay: 0.3s; }
.menu-item:nth-child(4) { animation-delay: 0.4s; }
.menu-item:nth-child(5) { animation-delay: 0.5s; }
.menu-item:nth-child(6) { animation-delay: 0.6s; }
.menu-item:nth-child(7) { animation-delay: 0.7s; }
.menu-item:nth-child(8) { animation-delay: 0.8s; }

/* ===== ACCESSIBILITY ===== */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* Focus states for accessibility */
.menu-link:focus,
.logout-btn:focus {
    outline: 2px solid #ffffff;
    outline-offset: 2px;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .header {
        border-bottom: 2px solid #ffffff;
    }
    
    .menu-link {
        border: 1px solid transparent;
    }
    
    .menu-link:hover,
    .menu-link:focus {
        border-color: #ffffff;
    }
}
.sidebar-toggle {
  position: absolute;
  top: 70px;     /* Distance mula sa itaas */
  left: 15px;    /* Distance mula sa kaliwa */
  transform: none;
}

</style>


<aside class="sidebar">
    <ul class="sidebar-menu">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <li class="menu-item">
                <a href="../admin/index.php" class="menu-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/loan_monitoring.php" class="menu-link <?php echo $current_page == 'loan_monitoring.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-file-invoice-dollar"></i>
                    <span class="menu-text">Loan Monitoring</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/payment_tracking.php" class="menu-link <?php echo $current_page == 'payment_tracking.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-money-check"></i>
                    <span class="menu-text">Payment Tracking</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/sms_reminders.php" class="menu-link <?php echo $current_page == 'sms_reminders.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-sms"></i>
                    <span class="menu-text">SMS Reminders</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/credit_risk.php" class="menu-link <?php echo $current_page == 'credit_risk.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-robot"></i>
                    <span class="menu-text">Credit Risk Analysis</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/staff_management.php" class="menu-link <?php echo $current_page == 'staff_management.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-users-cog"></i>
                    <span class="menu-text">Staff Management</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/audit_logs.php" class="menu-link <?php echo $current_page == 'audit_logs.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-clipboard-list"></i>
                    <span class="menu-text">Audit Logs</span>
                </a>
            </li>

            <li class="menu-item">
                <a href="../admin/employee_management.php" class="menu-link <?php echo $current_page == 'employee_management.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-users"></i>
                    <span class="menu-text">Employee Management</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../admin/employee_details.php" class="menu-link <?php echo $current_page == 'employee_details.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-id-card"></i>
                    <span class="menu-text">Employee Details</span>
                </a>
            </li>

        <?php elseif ($_SESSION['role'] === 'staff'): ?>
            <li class="menu-item">
                <a href="../staff/index.php" class="menu-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../staff/encode_loan.php" class="menu-link <?php echo $current_page == 'encode_loan.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-file-import"></i>
                    <span class="menu-text">Encode Loan</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../staff/encode_payment.php" class="menu-link <?php echo $current_page == 'encode_payment.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-money-bill-wave"></i>
                    <span class="menu-text">Encode Payment</span>
                </a>
            </li>
           <!-- <li class="menu-item">
                <a href="../staff/search_client.php" class="menu-link <?php echo $current_page == 'search_client.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-search"></i>
                    <span class="menu-text">Search Client</span>
                </a>
            </li>-->
            <li class="menu-item">
                <a href="../staff/client_management.php" class="menu-link <?php echo $current_page == 'client_management.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-users"></i>
                    <span class="menu-text">Client Management</span>
                </a>
            </li>
        <?php elseif ($_SESSION['role'] === 'employee'): ?>
            <li class="menu-item">
                <a href="../employee/index.php" class="menu-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../employee/apply_loan.php" class="menu-link <?php echo $current_page == 'apply_loan.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-plus-circle"></i>
                    <span class="menu-text">Apply for Loan</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../employee/loan_status.php" class="menu-link <?php echo $current_page == 'loan_status.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-search"></i>
                    <span class="menu-text">Loan Status</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../employee/payment_history.php" class="menu-link <?php echo $current_page == 'payment_history.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-history"></i>
                    <span class="menu-text">Payment History</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="../employee/profile.php" class="menu-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                    <i class="menu-icon fas fa-user"></i>
                    <span class="menu-text">My Profile</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</aside>

<script>
    // Mobile Sidebar Toggle Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Create mobile toggle button
    const header = document.querySelector('.header');
    const sidebar = document.querySelector('.sidebar');
    const logo = document.querySelector('.logo');
    
    // Create toggle button
    const toggleButton = document.createElement('button');
    toggleButton.className = 'sidebar-toggle';
    toggleButton.innerHTML = '<i class="fas fa-bars"></i>';
    toggleButton.setAttribute('aria-label', 'Toggle navigation menu');
    
    // Insert toggle button after logo
    logo.parentNode.insertBefore(toggleButton, logo.nextSibling);
    
    // Create overlay for mobile
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);
    
    // Toggle functionality
    let isOpen = false;
    
    function toggleSidebar() {
        isOpen = !isOpen;
        sidebar.classList.toggle('open', isOpen);
        overlay.classList.toggle('active', isOpen);
        toggleButton.innerHTML = isOpen ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
        
        // Prevent body scroll when sidebar is open on mobile
        if (window.innerWidth <= 768) {
            document.body.style.overflow = isOpen ? 'hidden' : '';
        }
    }
    
    function closeSidebar() {
        if (isOpen) {
            isOpen = false;
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            toggleButton.innerHTML = '<i class="fas fa-bars"></i>';
            document.body.style.overflow = '';
        }
    }
    
    // Event listeners
    toggleButton.addEventListener('click', toggleSidebar);
    overlay.addEventListener('click', closeSidebar);
    
    // Close sidebar when clicking on menu items on mobile
    const menuLinks = document.querySelectorAll('.menu-link');
    menuLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                setTimeout(closeSidebar, 300); // Small delay for better UX
            }
        });
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && isOpen) {
            closeSidebar();
        }
    });
    
    // Handle keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && isOpen) {
            closeSidebar();
        }
    });
    
    // Add swipe gesture support for mobile
    let startX = 0;
    let startY = 0;
    let endX = 0;
    let endY = 0;
    
    document.addEventListener('touchstart', function(e) {
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
    });
    
    document.addEventListener('touchend', function(e) {
        endX = e.changedTouches[0].clientX;
        endY = e.changedTouches[0].clientY;
        
        const deltaX = endX - startX;
        const deltaY = endY - startY;
        
        // Swipe right to open (from left edge)
        if (deltaX > 50 && Math.abs(deltaY) < 100 && startX < 50 && !isOpen) {
            toggleSidebar();
        }
        
        // Swipe left to close
        if (deltaX < -50 && Math.abs(deltaY) < 100 && isOpen) {
            closeSidebar();
        }
    });
});

// Add role-based styling to body
document.addEventListener('DOMContentLoaded', function() {
    // Get role from user info or session (you might need to adjust this based on your PHP output)
    const userRoleElement = document.querySelector('.user-role');
    if (userRoleElement) {
        const role = userRoleElement.textContent.toLowerCase().trim();
        document.body.setAttribute('data-role', role);
    }
});

// Smooth scrolling for better UX
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        // Add smooth scrolling behavior
        sidebar.style.scrollBehavior = 'smooth';
        
        // Auto-scroll to active menu item
        const activeMenuItem = sidebar.querySelector('.menu-link.active');
        if (activeMenuItem) {
            setTimeout(() => {
                activeMenuItem.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }, 500);
        }
    }
});

// Add loading states and transitions
document.addEventListener('DOMContentLoaded', function() {
    // Add stagger animation to menu items
    const menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach((item, index) => {
        item.style.animationDelay = `${(index + 1) * 0.1}s`;
    });
    
    // Add hover sound effect (optional)
    const menuLinks = document.querySelectorAll('.menu-link');
    menuLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            // You can add a subtle sound effect here if desired
            // new Audio('hover-sound.mp3').play().catch(() => {});
        });
    });
});

// Accessibility enhancements
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    const menuLinks = document.querySelectorAll('.menu-link');
    
    // Add ARIA attributes
    sidebar.setAttribute('role', 'navigation');
    sidebar.setAttribute('aria-label', 'Main navigation');
    
    // Add keyboard navigation
    menuLinks.forEach((link, index) => {
        link.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextLink = menuLinks[index + 1];
                if (nextLink) nextLink.focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevLink = menuLinks[index - 1];
                if (prevLink) prevLink.focus();
            } else if (e.key === 'Home') {
                e.preventDefault();
                menuLinks[0].focus();
            } else if (e.key === 'End') {
                e.preventDefault();
                menuLinks[menuLinks.length - 1].focus();
            }
        });
    });
});
</script>