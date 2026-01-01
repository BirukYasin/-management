// Dashboard-specific JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard components
    initDashboard();
    
    // Set up event listeners
    setupEventListeners();
    
    // Load initial data
    loadInitialData();
});

function initDashboard() {
    console.log('Initializing dashboard...');
    
    // Initialize tooltips
    initTooltips();
    
    // Initialize sidebar toggle
    initSidebarToggle();
    
    // Initialize notifications
    initNotifications();
    
    // Initialize modals
    initModals();
    
    // Initialize search functionality
    initSearch();
}

function setupEventListeners() {
    // Quick action buttons
    document.querySelectorAll('.quick-action').forEach(button => {
        button.addEventListener('click', handleQuickAction);
    });
    
    // Filter dropdowns
    document.querySelectorAll('.filter-dropdown').forEach(dropdown => {
        dropdown.addEventListener('change', handleFilterChange);
    });
    
    // Export buttons
    document.querySelectorAll('.export-btn').forEach(button => {
        button.addEventListener('click', handleExport);
    });
    
    // Refresh buttons
    document.querySelectorAll('.refresh-btn').forEach(button => {
        button.addEventListener('click', refreshData);
    });
    
    // Print buttons
    document.querySelectorAll('.print-btn').forEach(button => {
        button.addEventListener('click', handlePrint);
    });
    
    // Form submissions
    document.querySelectorAll('.dashboard-form').forEach(form => {
        form.addEventListener('submit', handleFormSubmit);
    });
}

function loadInitialData() {
    // Load dashboard stats
    loadDashboardStats();
    
    // Load recent activities
    loadRecentActivities();
    
    // Load upcoming events
    loadUpcomingEvents();
    
    // Load alerts
    loadAlerts();
}

function initTooltips() {
    const tooltips = document.querySelectorAll('[data-toggle="tooltip"]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltipText = this.getAttribute('title');
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = tooltipText;
            tooltip.style.position = 'absolute';
            tooltip.style.background = '#333';
            tooltip.style.color = '#fff';
            tooltip.style.padding = '5px 10px';
            tooltip.style.borderRadius = '4px';
            tooltip.style.fontSize = '12px';
            tooltip.style.zIndex = '1000';
            
            const rect = this.getBoundingClientRect();
            tooltip.style.top = (rect.top - 35) + 'px';
            tooltip.style.left = (rect.left + rect.width/2 - tooltip.offsetWidth/2) + 'px';
            
            document.body.appendChild(tooltip);
            this._tooltip = tooltip;
        });
        
        element.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
                delete this._tooltip;
            }
        });
    });
}

function initSidebarToggle() {
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // Restore sidebar state
        const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (collapsed) {
            sidebar.classList.add('collapsed');
        }
    }
}

function initNotifications() {
    const notificationBtn = document.querySelector('.notification-btn');
    if (notificationBtn) {
        notificationBtn.addEventListener('click', function() {
            toggleNotifications();
        });
    }
    
    // Load unread notifications count
    fetch('/api/notifications/count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateNotificationBadge(data.count);
            }
        })
        .catch(error => console.error('Error loading notifications:', error));
}

function initModals() {
    // Initialize all modal triggers
    document.querySelectorAll('[data-toggle="modal"]').forEach(trigger => {
        trigger.addEventListener('click', function() {
            const modalId = this.getAttribute('data-target');
            const modal = document.querySelector(modalId);
            if (modal) {
                openModal(modal);
            }
        });
    });
    
    // Close modal buttons
    document.querySelectorAll('.modal-close, .modal-cancel').forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                closeModal(modal);
            }
        });
    });
    
    // Close modal on background click
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal(this);
            }
        });
    });
}

function initSearch() {
    const searchInput = document.querySelector('.search-input');
    const searchBtn = document.querySelector('.search-btn');
    
    if (searchInput && searchBtn) {
        // Search on button click
        searchBtn.addEventListener('click', function() {
            performSearch(searchInput.value);
        });
        
        // Search on Enter key
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch(this.value);
            }
        });
        
        // Real-time search for certain pages
        if (searchInput.hasAttribute('data-realtime')) {
            searchInput.addEventListener('input', debounce(function() {
                performSearch(this.value);
            }, 300));
        }
    }
}

function loadDashboardStats() {
    // Get lab type from current page
    const labType = document.body.dataset.labType || 'all';
    
    fetch(`/api/stats.php?lab_type=${labType}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboardStats(data.stats);
            }
        })
        .catch(error => console.error('Error loading stats:', error));
}

function loadRecentActivities() {
    fetch('/api/activities.php?limit=10')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateRecentActivities(data.activities);
            }
        })
        .catch(error => console.error('Error loading activities:', error));
}

function loadUpcomingEvents() {
    fetch('/api/events.php?upcoming=true')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateUpcomingEvents(data.events);
            }
        })
        .catch(error => console.error('Error loading events:', error));
}

function loadAlerts() {
    fetch('/api/alerts.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateAlerts(data.alerts);
            }
        })
        .catch(error => console.error('Error loading alerts:', error));
}

function updateDashboardStats(stats) {
    // Update each stat card
    for (const [key, value] of Object.entries(stats)) {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            // Animate number change
            animateValue(element, 0, value, 500);
        }
    }
}

function updateRecentActivities(activities) {
    const container = document.querySelector('.recent-activities');
    if (!container) return;
    
    container.innerHTML = activities.map(activity => `
        <div class="activity-item">
            <div class="activity-icon">
                <i class="fas fa-${getActivityIcon(activity.type)}"></i>
            </div>
            <div class="activity-content">
                <p>${activity.description}</p>
                <small class="text-muted">${formatTimeAgo(activity.created_at)}</small>
            </div>
        </div>
    `).join('');
}

function updateUpcomingEvents(events) {
    const container = document.querySelector('.upcoming-events');
    if (!container) return;
    
    container.innerHTML = events.map(event => `
        <div class="event-item">
            <div class="event-date">
                <span class="event-day">${new Date(event.date).getDate()}</span>
                <span class="event-month">${new Date(event.date).toLocaleString('default', { month: 'short' })}</span>
            </div>
            <div class="event-details">
                <h5>${event.title}</h5>
                <p>${event.description}</p>
                <small><i class="fas fa-clock"></i> ${event.time}</small>
            </div>
        </div>
    `).join('');
}

function updateAlerts(alerts) {
    const container = document.querySelector('.alerts-container');
    if (!container) return;
    
    container.innerHTML = alerts.map(alert => `
        <div class="alert alert-${alert.priority}">
            <i class="fas fa-${getAlertIcon(alert.type)}"></i>
            <div>
                <strong>${alert.title}</strong>
                <p>${alert.message}</p>
            </div>
            ${alert.action ? `<a href="${alert.action_url}" class="alert-action">${alert.action}</a>` : ''}
        </div>
    `).join('');
}

function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-count');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

function handleQuickAction(e) {
    e.preventDefault();
    const action = this.dataset.action;
    
    switch (action) {
        case 'add-equipment':
            openAddEquipmentModal();
            break;
        case 'create-booking':
            openBookingModal();
            break;
        case 'report-issue':
            openMaintenanceModal();
            break;
        case 'add-consumable':
            openConsumableModal();
            break;
        case 'generate-report':
            generateReport();
            break;
        default:
            console.log('Unknown action:', action);
    }
}

function handleFilterChange() {
    const filters = {};
    document.querySelectorAll('.filter-dropdown').forEach(dropdown => {
        if (dropdown.value) {
            filters[dropdown.name] = dropdown.value;
        }
    });
    
    applyFilters(filters);
}

function handleExport() {
    const format = this.dataset.format || 'csv';
    const dataType = this.dataset.data || 'table';
    
    switch (dataType) {
        case 'equipment':
            exportEquipmentData(format);
            break;
        case 'bookings':
            exportBookingData(format);
            break;
        case 'maintenance':
            exportMaintenanceData(format);
            break;
        case 'inventory':
            exportInventoryData(format);
            break;
        default:
            exportCurrentTable(format);
    }
}

function handlePrint() {
    const printContent = document.querySelector(this.dataset.target || '.printable-area');
    if (printContent) {
        const originalContent = document.body.innerHTML;
        document.body.innerHTML = printContent.innerHTML;
        window.print();
        document.body.innerHTML = originalContent;
        location.reload();
    }
}

async function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch(form.action, {
            method: form.method,
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message || 'Operation successful!', 'success');
            
            // Close modal if exists
            const modal = form.closest('.modal');
            if (modal) {
                closeModal(modal);
            }
            
            // Refresh data
            refreshData();
            
            // Reset form
            form.reset();
        } else {
            showToast(data.message || 'Operation failed!', 'error');
        }
    } catch (error) {
        showToast('Network error occurred!', 'error');
        console.error('Form submission error:', error);
    } finally {
        // Restore button state
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

// Utility functions
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        element.innerHTML = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

function formatTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'just now';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
    if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
    return date.toLocaleDateString();
}

function getActivityIcon(type) {
    const icons = {
        'create': 'plus-circle',
        'update': 'edit',
        'delete': 'trash',
        'booking': 'calendar-check',
        'maintenance': 'tools',
        'calibration': 'ruler',
        'login': 'sign-in-alt',
        'logout': 'sign-out-alt'
    };
    return icons[type] || 'circle';
}

function getAlertIcon(type) {
    const icons = {
        'calibration': 'ruler',
        'maintenance': 'tools',
        'inventory': 'box',
        'booking': 'calendar',
        'system': 'server',
        'warning': 'exclamation-triangle',
        'info': 'info-circle'
    };
    return icons[type] || 'bell';
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function openModal(modal) {
    modal.style.display = 'block';
    setTimeout(() => {
        modal.classList.add('show');
    }, 10);
    document.body.style.overflow = 'hidden';
}

function closeModal(modal) {
    modal.classList.remove('show');
    setTimeout(() => {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }, 300);
}

function toggleNotifications() {
    const dropdown = document.querySelector('.notifications-dropdown');
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
}

function performSearch(query) {
    const searchParams = new URLSearchParams(window.location.search);
    searchParams.set('search', query);
    window.location.search = searchParams.toString();
}

function applyFilters(filters) {
    const searchParams = new URLSearchParams(window.location.search);
    Object.entries(filters).forEach(([key, value]) => {
        searchParams.set(key, value);
    });
    window.location.search = searchParams.toString();
}

function refreshData() {
    loadDashboardStats();
    loadRecentActivities();
    loadUpcomingEvents();
    loadAlerts();
    showToast('Data refreshed successfully!', 'success');
}

function showToast(message, type = 'info') {
    // Implementation of toast notification
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        </div>
        <div class="toast-message">${message}</div>
        <button class="toast-close">&times;</button>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 10);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
    
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    });
}

// Export data functions
async function exportEquipmentData(format) {
    const response = await fetch('/api/export/equipment.php?format=' + format);
    const data = await response.json();
    if (data.success) {
        window.open(data.download_url, '_blank');
    }
}

async function exportBookingData(format) {
    const response = await fetch('/api/export/bookings.php?format=' + format);
    const data = await response.json();
    if (data.success) {
        window.open(data.download_url, '_blank');
    }
}

async function exportMaintenanceData(format) {
    const response = await fetch('/api/export/maintenance.php?format=' + format);
    const data = await response.json();
    if (data.success) {
        window.open(data.download_url, '_blank');
    }
}

async function exportInventoryData(format) {
    const response = await fetch('/api/export/inventory.php?format=' + format);
    const data = await response.json();
    if (data.success) {
        window.open(data.download_url, '_blank');
    }
}

function exportCurrentTable(format) {
    const table = document.querySelector('.data-table');
    if (!table) return;
    
    let content = '';
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const rowData = Array.from(cols).map(col => {
            let text = col.textContent.trim();
            // Remove action buttons text
            if (col.classList.contains('actions')) {
                text = '';
            }
            // Escape quotes
            text = text.replace(/"/g, '""');
            return `"${text}"`;
        }).join(',');
        content += rowData + '\n';
    });
    
    const blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `export_${new Date().toISOString().slice(0,10)}.csv`;
    link.click();
}