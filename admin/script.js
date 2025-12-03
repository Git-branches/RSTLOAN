// Dashboard Interactive Features
document.addEventListener('DOMContentLoaded', function() {
    
    // ===== STAT CARDS COUNTER ANIMATION =====
    function animateCounters() {
        const statNumbers = document.querySelectorAll('.stat-info h3');
        
        statNumbers.forEach(stat => {
            const text = stat.textContent.trim();
            // Extract number from text (handles ₱ prefix)
            const numberMatch = text.match(/[\d,]+\.?\d*/);
            
            if (numberMatch) {
                const finalNumber = parseFloat(numberMatch[0].replace(/,/g, ''));
                const hasPhp = text.includes('₱');
                const hasComma = numberMatch[0].includes(',');
                const isDecimal = numberMatch[0].includes('.');
                
                // Reset to 0
                stat.textContent = hasPhp ? '₱0' : '0';
                
                // Animate counter
                const startTime = Date.now();
                const duration = 2000; // 2 seconds
                
                function updateCounter() {
                    const elapsed = Date.now() - startTime;
                    const progress = Math.min(elapsed / duration, 1);
                    
                    // Easing function
                    const easeOutQuart = 1 - Math.pow(1 - progress, 4);
                    const currentNumber = Math.floor(finalNumber * easeOutQuart);
                    
                    let displayNumber;
                    if (hasComma) {
                        if (isDecimal && progress === 1) {
                            displayNumber = finalNumber.toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        } else {
                            displayNumber = currentNumber.toLocaleString('en-US');
                        }
                    } else {
                        displayNumber = currentNumber.toString();
                    }
                    
                    stat.textContent = hasPhp ? `₱${displayNumber}` : displayNumber;
                    
                    if (progress < 1) {
                        requestAnimationFrame(updateCounter);
                    }
                }
                
                // Start animation with delay based on card position
                const cardIndex = Array.from(stat.closest('.stat-card').parentNode.children).indexOf(stat.closest('.stat-card'));
                setTimeout(updateCounter, cardIndex * 200);
            }
        });
    }
    
    // ===== INTERSECTION OBSERVER FOR ANIMATIONS =====
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                if (entry.target.classList.contains('dashboard-stats')) {
                    // Animate counters when stats come into view
                    setTimeout(animateCounters, 500);
                }
                
                // Add fade-in animation
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    const animatedElements = document.querySelectorAll('.dashboard-stats, .dashboard-card');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
    
    // ===== TABLE ENHANCEMENTS =====
    const tables = document.querySelectorAll('.data-table');
    
    tables.forEach(table => {
        // Add table sorting functionality
        const headers = table.querySelectorAll('thead th');
        
        headers.forEach((header, index) => {
            // Skip action columns
            if (!header.textContent.toLowerCase().includes('action')) {
                header.style.cursor = 'pointer';
                header.style.userSelect = 'none';
                header.style.position = 'relative';
                
                // Add sort indicator
                const sortIcon = document.createElement('i');
                sortIcon.className = 'fas fa-sort sort-icon';
                sortIcon.style.marginLeft = '8px';
                sortIcon.style.opacity = '0.5';
                sortIcon.style.fontSize = '12px';
                header.appendChild(sortIcon);
                
                header.addEventListener('click', () => sortTable(table, index, header));
            }
        });
        
        // Add row hover effects
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.01)';
                this.style.zIndex = '10';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
                this.style.zIndex = '1';
            });
        });
    });
    
    // Table sorting function
    function sortTable(table, columnIndex, headerElement) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const sortIcon = headerElement.querySelector('.sort-icon');
        
        // Reset all other sort icons
        table.querySelectorAll('.sort-icon').forEach(icon => {
            if (icon !== sortIcon) {
                icon.className = 'fas fa-sort sort-icon';
                icon.style.opacity = '0.5';
            }
        });
        
        // Determine sort direction
        let isAscending = true;
        if (sortIcon.classList.contains('fa-sort-up')) {
            isAscending = false;
            sortIcon.className = 'fas fa-sort-down sort-icon';
        } else {
            sortIcon.className = 'fas fa-sort-up sort-icon';
        }
        sortIcon.style.opacity = '1';
        
        // Sort rows
        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent.trim();
            const bValue = b.cells[columnIndex].textContent.trim();
            
            // Check if values are numbers (including currency)
            const aNum = parseFloat(aValue.replace(/[₱,]/g, ''));
            const bNum = parseFloat(bValue.replace(/[₱,]/g, ''));
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            }
            
            // Check if values are dates
            const aDate = new Date(aValue);
            const bDate = new Date(bValue);
            
            if (!isNaN(aDate.getTime()) && !isNaN(bDate.getTime())) {
                return isAscending ? aDate - bDate : bDate - aDate;
            }
            
            // String comparison
            return isAscending ? 
                aValue.localeCompare(bValue) : 
                bValue.localeCompare(aValue);
        });
        
        // Re-append sorted rows
        rows.forEach(row => tbody.appendChild(row));
        
        // Add sorting animation
        tbody.style.opacity = '0.5';
        setTimeout(() => {
            tbody.style.opacity = '1';
        }, 150);
    }
    
    // ===== RESPONSIVE TABLE HANDLING =====
    function handleResponsiveTables() {
        const tables = document.querySelectorAll('.data-table');
        
        tables.forEach(table => {
            const wrapper = table.closest('.table-responsive');
            
            if (table.offsetWidth > wrapper.offsetWidth) {
                wrapper.style.overflowX = 'auto';
                
                // Add scroll indicators
                if (!wrapper.querySelector('.scroll-indicator')) {
                    const indicator = document.createElement('div');
                    indicator.className = 'scroll-indicator';
                    indicator.innerHTML = '← Scroll to see more →';
                    indicator.style.cssText = `
                        text-align: center;
                        padding: 10px;
                        background: #f8fafc;
                        font-size: 12px;
                        color: #64748b;
                        border-top: 1px solid #e2e8f0;
                    `;
                    wrapper.appendChild(indicator);
                }
            }
        });
    }
    
    // ===== STAT CARDS INTERACTIONS =====
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach(card => {
        card.addEventListener('click', function() {
            // Add ripple effect
            const ripple = document.createElement('div');
            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.6);
                pointer-events: none;
                transform: scale(0);
                animation: ripple 0.6s linear;
                width: 100px;
                height: 100px;
                left: 50%;
                top: 50%;
                margin-left: -50px;
                margin-top: -50px;
            `;
            
            this.style.position = 'relative';
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
    
    // ===== NOTIFICATION SYSTEM =====
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            <span>${message}</span>
            <button class="notification-close"><i class="fas fa-times"></i></button>
        `;
        
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? 'linear-gradient(135deg, #10b981, #059669)' : 'linear-gradient(135deg, #3b82f6, #2563eb)'};
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            min-width: 300px;
            max-width: 400px;
        `;
        
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.style.cssText = `
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: auto;
            transition: all 0.3s ease;
        `;
        
        closeBtn.addEventListener('click', () => {
            notification.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => notification.remove(), 300);
        });
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.style.animation = 'slideOutRight 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    }
    
    // ===== SEARCH AND FILTER FUNCTIONALITY =====
    function addSearchToTables() {
        const dashboardCards = document.querySelectorAll('.dashboard-card');
        
        dashboardCards.forEach(card => {
            const table = card.querySelector('.data-table');
            if (table && table.querySelector('tbody tr:not(:last-child)')) {
                const searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.placeholder = 'Search in table...';
                searchInput.className = 'table-search';
                searchInput.style.cssText = `
                    width: 100%;
                    padding: 10px 15px;
                    margin-bottom: 15px;
                    border: 2px solid #e2e8f0;
                    border-radius: 10px;
                    font-size: 14px;
                    transition: all 0.3s ease;
                    font-family: 'Poppins', sans-serif;
                `;
                
                searchInput.addEventListener('focus', function() {
                    this.style.borderColor = '#667eea';
                    this.style.boxShadow = '0 0 0 3px rgba(102, 126, 234, 0.1)';
                });
                
                searchInput.addEventListener('blur', function() {
                    this.style.borderColor = '#e2e8f0';
                    this.style.boxShadow = 'none';
                });
                
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = table.querySelectorAll('tbody tr');
                    let visibleCount = 0;
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        const isVisible = text.includes(searchTerm);
                        row.style.display = isVisible ? '' : 'none';
                        if (isVisible) visibleCount++;
                    });
                    
                    // Show no results message
                    let noResultsRow = table.querySelector('.no-results-row');
                    if (visibleCount === 0 && searchTerm) {
                        if (!noResultsRow) {
                            noResultsRow = document.createElement('tr');
                            noResultsRow.className = 'no-results-row';
                            noResultsRow.innerHTML = `<td colspan="100" class="text-center">No results found for "${this.value}"</td>`;
                            table.querySelector('tbody').appendChild(noResultsRow);
                        }
                    } else if (noResultsRow) {
                        noResultsRow.remove();
                    }
                });
                
                const tableResponsive = card.querySelector('.table-responsive');
                tableResponsive.parentNode.insertBefore(searchInput, tableResponsive);
            }
        });
    }
    
    // ===== STATUS BADGE ANIMATIONS =====
    function animateStatusBadges() {
        const badges = document.querySelectorAll('.status-badge');
        badges.forEach((badge, index) => {
            badge.style.animation = `fadeIn 0.5s ease-out ${index * 0.1}s both`;
        });
    }
    
    // ===== REAL-TIME CLOCK =====
    function addLiveClock() {
        const dashboardHeader = document.querySelector('.dashboard-header p');
        
        if (dashboardHeader) {
            const clockSpan = document.createElement('span');
            clockSpan.style.cssText = `
                display: inline-block;
                margin-left: 15px;
                padding: 5px 12px;
                background: linear-gradient(135deg, #667eea, #764ba2);
                color: white;
                border-radius: 20px;
                font-size: 13px;
                font-weight: 600;
            `;
            
            function updateClock() {
                const now = new Date();
                const time = now.toLocaleTimeString('en-US', { 
                    hour: '2-digit', 
                    minute: '2-digit',
                    second: '2-digit'
                });
                clockSpan.textContent = time;
            }
            
            updateClock();
            setInterval(updateClock, 1000);
            
            dashboardHeader.appendChild(clockSpan);
        }
    }
    
    // ===== KEYBOARD SHORTCUTS =====
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + F: Focus search
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            const searchInput = document.querySelector('.table-search');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
    });
    
    // ===== INITIALIZE ALL FEATURES =====
    setTimeout(() => {
        handleResponsiveTables();
        addSearchToTables();
        animateStatusBadges();
        addLiveClock();
    }, 500);
    
    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(handleResponsiveTables, 250);
    });
    
    // ===== TOOLTIPS =====
    function addTooltips() {
        const buttons = document.querySelectorAll('.btn');
        
        buttons.forEach(btn => {
            btn.addEventListener('mouseenter', function(e) {
                const text = this.textContent.trim();
                if (text) {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'custom-tooltip';
                    tooltip.textContent = text;
                    tooltip.style.cssText = `
                        position: fixed;
                        background: #2d3748;
                        color: white;
                        padding: 6px 12px;
                        border-radius: 6px;
                        font-size: 12px;
                        pointer-events: none;
                        z-index: 10001;
                        white-space: nowrap;
                        animation: fadeIn 0.2s ease-out;
                    `;
                    
                    document.body.appendChild(tooltip);
                    
                    const rect = this.getBoundingClientRect();
                    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                    tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
                    
                    this.addEventListener('mouseleave', function() {
                        tooltip.remove();
                    }, { once: true });
                }
            });
        });
    }
    
    setTimeout(addTooltips, 1000);
    
    // ===== ADD ANIMATION KEYFRAMES =====
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            to {
                transform: translateX(400px);
                opacity: 0;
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
        
        .notification-close:hover {
            background: rgba(255, 255, 255, 0.3) !important;
            transform: scale(1.1);
        }
    `;
    document.head.appendChild(style);
    
    console.log('Dashboard features initialized successfully! 🚀');
});