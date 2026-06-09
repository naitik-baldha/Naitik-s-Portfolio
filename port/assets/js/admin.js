/**
 * Admin Panel JS - Naitik S. Baldha Personal Portfolio
 * Integrates Chart.js, handles CRUD forms, previews, and delete modals.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sidebar Toggle on Mobile
    const sidebar = document.querySelector('.admin-sidebar');
    const toggleBtn = document.getElementById('sidebar-toggle');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Avatar Upload Preview
    const avatarInput = document.getElementById('avatar-input');
    const avatarPreviewImg = document.getElementById('avatar-preview-img');
    if (avatarInput && avatarPreviewImg) {
        avatarInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    avatarPreviewImg.setAttribute('src', e.target.result);
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Confirm Delete Actions
    const deleteButtons = document.querySelectorAll('.confirm-delete');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to delete this item? This action is permanent!')) {
                e.preventDefault();
            }
        });
    });

    // 4. Confirm Logout Action
    const logoutLinks = document.querySelectorAll('a[href="logout.php"]');
    logoutLinks.forEach(link => {
        link.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to end your administration session?')) {
                e.preventDefault();
            }
        });
    });

    // 5. Submit loaders for forms
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        // Exclude AJAX contact forms
        if (form.id !== 'contact-form') {
            form.addEventListener('submit', function () {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                }
            });
        }
    });

    // 6. Read Success/Alert URL Queries and fire Toasts
    checkUrlAlerts();

    // 7. Load Chart.js instances if analytics wrapper and data are present
    if (typeof Chart !== 'undefined' && window.analyticsData) {
        initializeCharts();
    }
});

// Toast system wrapper for admin panel
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container-custom');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container-custom';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast-custom ${type}`;
    
    let iconClass = 'fa-check-circle';
    if (type === 'error') iconClass = 'fa-times-circle';
    if (type === 'warning') iconClass = 'fa-exclamation-circle';
    
    toast.innerHTML = `
        <i class="fas ${iconClass} me-2" style="font-size: 1.25rem;"></i>
        <div>${message}</div>
    `;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) reverse forwards';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// Check URL search parameters
function checkUrlAlerts() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('login_success')) {
        showToast('Login successful! Welcome to dashboard.', 'success');
    } else if (urlParams.has('profile_updated')) {
        showToast('Profile credentials saved successfully!', 'success');
    } else if (urlParams.has('settings_saved')) {
        showToast('System settings written to database.', 'success');
    } else if (urlParams.has('skill_created')) {
        showToast('Technical skill published successfully!', 'success');
    } else if (urlParams.has('skill_updated')) {
        showToast('Technical skill updated successfully!', 'success');
    } else if (urlParams.has('project_created')) {
        showToast('Featured project published successfully!', 'success');
    } else if (urlParams.has('project_updated')) {
        showToast('Featured project updated successfully!', 'success');
    } else if (urlParams.has('cert_created')) {
        showToast('Certificate published successfully!', 'success');
    } else if (urlParams.has('cert_updated')) {
        showToast('Certificate details saved.', 'success');
    } else if (urlParams.has('resource_created')) {
        showToast('Library resource uploaded successfully!', 'success');
    } else if (urlParams.has('resource_updated')) {
        showToast('Library resource updated successfully!', 'success');
    } else if (urlParams.has('link_created')) {
        showToast('Platform link established successfully!', 'success');
    } else if (urlParams.has('link_updated')) {
        showToast('Platform link details updated.', 'success');
    } else if (urlParams.has('exp_created')) {
        showToast('Timeline experience updated successfully!', 'success');
    } else if (urlParams.has('roadmap_created')) {
        showToast('Roadmap milestone updated successfully!', 'success');
    } else if (urlParams.has('edu_created')) {
        showToast('Education history published successfully!', 'success');
    } else if (urlParams.has('edu_updated')) {
        showToast('Education details saved successfully.', 'success');
    } else if (urlParams.has('blog_created')) {
        showToast('Blog article published successfully!', 'success');
    } else if (urlParams.has('blog_updated')) {
        showToast('Blog article details saved successfully.', 'success');
    }
}

// Main Chart.js setup
function initializeCharts() {
    const data = window.analyticsData;
    
    // 1. Device Usage Chart (Doughnut)
    const deviceCtx = document.getElementById('deviceChart');
    if (deviceCtx) {
        new Chart(deviceCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(data.devices),
                datasets: [{
                    data: Object.values(data.devices),
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } }
                },
                cutout: '65%'
            }
        });
    }

    // 2. Visitor Trend Chart (Line)
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: data.trends.labels,
                datasets: [{
                    label: 'Page Views',
                    data: data.trends.views,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.05)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 3
                }, {
                    label: 'Unique Visitors',
                    data: data.trends.uniques,
                    borderColor: '#10b981',
                    backgroundColor: 'transparent',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 3. Browser Distribution (Bar)
    const browserCtx = document.getElementById('browserChart');
    if (browserCtx) {
        new Chart(browserCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(data.browsers),
                datasets: [{
                    label: 'Visitors',
                    data: Object.values(data.browsers),
                    backgroundColor: 'rgba(59, 130, 246, 0.85)',
                    borderRadius: 6,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 4. Operating System Chart (Doughnut)
    const osCtx = document.getElementById('osChart');
    if (osCtx) {
        new Chart(osCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(data.os),
                datasets: [{
                    data: Object.values(data.os),
                    backgroundColor: ['#60a5fa', '#34d399', '#f3f4f6', '#fbbf24', '#f87171', '#a78bfa'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } }
                },
                cutout: '65%'
            }
        });
    }

    // 5. Download Analytics Chart (Line)
    const downloadCtx = document.getElementById('downloadChart');
    if (downloadCtx) {
        new Chart(downloadCtx, {
            type: 'line',
            data: {
                labels: data.downloadsTrend.labels,
                datasets: [{
                    label: 'Downloads',
                    data: data.downloadsTrend.counts,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.05)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
}
