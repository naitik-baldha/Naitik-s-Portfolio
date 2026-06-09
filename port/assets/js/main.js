/**
 * Main JS - Naitik S. Baldha Personal Portfolio
 * Handles: Startup loader, Back to top, Typing animation, Contact form AJAX,
 * Skeleton load, Live dynamic counters, Search & Pagination.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Startup Loader Fadeout
    const loader = document.getElementById('startup-loader');
    if (loader) {
        window.addEventListener('load', () => {
            setTimeout(() => {
                loader.style.opacity = '0';
                loader.style.visibility = 'hidden';
            }, 600);
        });
    }

    // 2. Sticky Header and Back To Top Button on Scroll
    const navbar = document.querySelector('.navbar-custom');
    const backToTopBtn = document.getElementById('back-to-top');

    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            navbar.classList.add('navbar-scrolled');
        } else {
            navbar.classList.remove('navbar-scrolled');
        }

        if (window.scrollY > 400) {
            backToTopBtn.classList.add('visible');
        } else {
            backToTopBtn.classList.remove('visible');
        }
    });

    if (backToTopBtn) {
        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    // 3. Screen Width Laptop / Desktop Detection Overrides
    detectAndOverrideDevice();

    // 4. Typing Animation (Vanilla JS)
    const typingElement = document.getElementById('typing-text');
    if (typingElement) {
        const words = ['Student', 'Developer', 'Cyber Security Learner', 'Problem Solver'];
        runTypingEffect('typing-text', words, 80, 2000);
    }

    // 5. Active Navbar Link Highlight
    const sections = document.querySelectorAll('section');
    const navLinks = document.querySelectorAll('.nav-link-custom');

    window.addEventListener('scroll', () => {
        let current = '';
        sections.forEach(section => {
            const sectionTop = section.offsetTop - 120;
            const sectionHeight = section.clientHeight;
            if (window.scrollY >= sectionTop) {
                current = section.getAttribute('id') || '';
            }
        });

        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === `#${current}`) {
                link.classList.add('active');
            }
        });
    });

    // 6. Dynamic Live Analytics Counters Auto-Refresh (60s)
    refreshLiveCounters();
    setInterval(refreshLiveCounters, 60000);

    // 7. Dynamic Projects Load (AJAX, Search, Pagination)
    initPortfolioSection('projects', 'projects-container', 'projects-search', 'projects-pagination');
    
    // 8. Dynamic Certificates Load (AJAX, Search, Pagination)
    initPortfolioSection('certificates', 'certificates-container', 'certificates-search', 'certificates-pagination');
    
    // 9. Dynamic Resources Load (AJAX, Search, Pagination)
    initPortfolioSection('resources', 'resources-container', 'resources-search', 'resources-pagination');
    
    // 9b. Dynamic Blogs Load (AJAX, Search, Pagination)
    initPortfolioSection('blogs', 'blogs-container', 'blogs-search', 'blogs-pagination');

    // 10. Contact Form AJAX Submission
    const contactForm = document.getElementById('contact-form');
    if (contactForm) {
        contactForm.addEventListener('submit', function (e) {
            e.preventDefault();
            
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            // Progress loader status
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Sending...';
            
            const formData = new FormData(contactForm);
            
            fetch('api/contact.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    contactForm.reset();
                    // Reload math captcha details if sent
                    if (data.new_captcha) {
                        const num1 = document.getElementById('captcha-n1');
                        const num2 = document.getElementById('captcha-n2');
                        if (num1 && num2) {
                            num1.textContent = data.new_captcha.n1;
                            num2.textContent = data.new_captcha.n2;
                        }
                    }
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                showToast('Failed to send message. Please try again.', 'error');
            });
        });
    }

    // Blog Modal Trigger via Event Delegation
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.read-blog-btn');
        if (btn) {
            const title = btn.getAttribute('data-title');
            const author = btn.getAttribute('data-author');
            const date = btn.getAttribute('data-date');
            const image = btn.getAttribute('data-image');
            const content = decodeURIComponent(btn.getAttribute('data-content'));
            
            document.getElementById('blogModalLabel').textContent = title;
            document.getElementById('blogModalAuthor').innerHTML = `<i class="fas fa-user-edit me-1"></i> By ${author}`;
            document.getElementById('blogModalDate').innerHTML = `<i class="far fa-calendar-alt me-1"></i> Published: ${date}`;
            
            // Format content lines
            const formattedContent = content.replace(/\n/g, '<br>');
            document.getElementById('blogModalContent').innerHTML = formattedContent;
            
            const imgContainer = document.getElementById('blogModalImageContainer');
            const img = document.getElementById('blogModalImage');
            if (image) {
                img.src = image;
                imgContainer.classList.remove('d-none');
            } else {
                imgContainer.classList.add('d-none');
            }
            
            const modalEl = document.getElementById('blogModal');
            if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            }
        }
    });
});

// Helper for Typing Effect
function runTypingEffect(elementId, words, speed = 80, delay = 2000) {
    const element = document.getElementById(elementId);
    if (!element) return;
    let wordIndex = 0;
    let charIndex = 0;
    let isDeleting = false;
    
    function type() {
        const currentWord = words[wordIndex];
        if (isDeleting) {
            element.textContent = currentWord.substring(0, charIndex - 1);
            charIndex--;
        } else {
            element.textContent = currentWord.substring(0, charIndex + 1);
            charIndex++;
        }
        
        let typeSpeed = speed;
        if (isDeleting) {
            typeSpeed /= 2;
        }
        
        if (!isDeleting && charIndex === currentWord.length) {
            typeSpeed = delay;
            isDeleting = true;
        } else if (isDeleting && charIndex === 0) {
            isDeleting = false;
            wordIndex = (wordIndex + 1) % words.length;
            typeSpeed = 500;
        }
        
        setTimeout(type, typeSpeed);
    }
    type();
}

// Toast Alert System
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

// Refined Device Detection Override (Sends screen sizes back to the tracker)
function detectAndOverrideDevice() {
    const width = window.innerWidth;
    let device = 'Desktop';
    if (width <= 576) {
        device = 'Mobile';
    } else if (width <= 992) {
        device = 'Tablet';
    } else if (width <= 1440) {
        device = 'Laptop';
    }
    
    // Send background ping
    fetch('includes/tracker.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'device_override=' + device
    }).catch(e => {});
}

// Refresh footer live metrics via AJAX
function refreshLiveCounters() {
    fetch('api/live_counters.php')
        .then(res => res.json())
        .then(data => {
            // Update footers
            updateTextContent('counter-total-visitors', data.total_visitors);
            updateTextContent('counter-desktop-visitors', data.desktop_visitors);
            updateTextContent('counter-mobile-visitors', data.mobile_visitors);
            updateTextContent('counter-tablet-visitors', data.tablet_visitors);
            updateTextContent('counter-downloads', data.total_downloads);
            updateTextContent('counter-last-update', data.last_update);
            
            // Update statistic section counters if present
            updateTextContent('stat-skills', data.total_skills);
            updateTextContent('stat-projects', data.total_projects);
            updateTextContent('stat-certificates', data.total_certificates);
            updateTextContent('stat-experiences', data.total_experiences);
            updateTextContent('stat-downloads', data.total_downloads);
            updateTextContent('stat-visitors', data.total_visitors);
        })
        .catch(err => {});
}

function updateTextContent(elementId, value) {
    const elem = document.getElementById(elementId);
    if (elem) {
        elem.textContent = value;
    }
}

// Initialise Portfolio Section (AJAX lists loader with skeleton loaders)
function initPortfolioSection(type, containerId, searchInputId, paginationId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    const searchInput = document.getElementById(searchInputId);
    const pagination = document.getElementById(paginationId);
    
    let currentPage = 1;
    let searchQuery = '';
    
    function loadItems() {
        // Show Skeleton Loaders
        showSkeleton(container, type);
        
        const url = `api/portfolio.php?action=${type}&page=${currentPage}&search=${encodeURIComponent(searchQuery)}`;
        
        fetch(url)
            .then(res => res.json())
            .then(data => {
                container.innerHTML = '';
                if (data.items.length === 0) {
                    container.innerHTML = `
                        <div class="col-12 text-center py-5">
                            <p class="text-muted">No ${type} available yet.</p>
                        </div>
                    `;
                    if (pagination) pagination.innerHTML = '';
                    return;
                }
                
                // Load HTML contents
                data.items.forEach(item => {
                    const col = document.createElement('div');
                    col.className = type === 'resources' ? 'col-lg-6 mb-4' : 'col-md-6 col-lg-4 mb-4';
                    col.innerHTML = getTemplateForItem(type, item);
                    container.appendChild(col);
                });
                
                // Render Paginations
                if (pagination) {
                    renderPagination(data.total_pages, data.current_page);
                }
            })
            .catch(err => {
                container.innerHTML = `<p class="text-danger text-center">Failed to load ${type}.</p>`;
            });
    }
    
    function renderPagination(totalPages, currentPageNum) {
        pagination.innerHTML = '';
        if (totalPages <= 1) return;
        
        const pagWrapper = document.createElement('div');
        pagWrapper.className = 'pagination-custom';
        
        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement('button');
            btn.className = `pagination-btn ${i === currentPageNum ? 'active' : ''}`;
            btn.textContent = i;
            btn.addEventListener('click', () => {
                currentPage = i;
                loadItems();
                window.scrollTo({
                    top: container.offsetTop - 150,
                    behavior: 'smooth'
                });
            });
            pagWrapper.appendChild(btn);
        }
        pagination.appendChild(pagWrapper);
    }
    
    // Search handler
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                searchQuery = e.target.value;
                currentPage = 1;
                loadItems();
            }, 300);
        });
    }
    
    // Initial Trigger
    loadItems();
}

// Render skeleton structures
function showSkeleton(container, type) {
    container.innerHTML = '';
    const itemsCount = type === 'resources' ? 2 : 3;
    for (let i = 0; i < itemsCount; i++) {
        const col = document.createElement('div');
        col.className = type === 'resources' ? 'col-lg-6 mb-4' : 'col-md-6 col-lg-4 mb-4';
        
        if (type === 'resources') {
            col.innerHTML = `
                <div class="glass-card p-4">
                    <div class="skeleton skeleton-title w-75"></div>
                    <div class="skeleton skeleton-text w-50"></div>
                    <div class="skeleton skeleton-text w-25 mt-3"></div>
                </div>
            `;
        } else {
            col.innerHTML = `
                <div class="glass-card h-100 overflow-hidden">
                    <div class="skeleton skeleton-img"></div>
                    <div class="p-4">
                        <div class="skeleton skeleton-title"></div>
                        <div class="skeleton skeleton-text"></div>
                        <div class="skeleton skeleton-text w-50"></div>
                    </div>
                </div>
            `;
        }
        container.appendChild(col);
    }
}

// Generate templates dynamically
function getTemplateForItem(type, item) {
    if (type === 'projects') {
        const techBadges = item.technologies.split(',').map(t => `<span class="badge rounded-pill bg-light text-primary border me-1 mb-1">${t.trim()}</span>`).join('');
        return `
            <div class="glass-card h-100 overflow-hidden d-flex flex-column">
                <div style="height: 200px; overflow: hidden;">
                    <img src="${item.image}" class="w-100 h-100 object-fit-cover" alt="${item.name}" loading="lazy">
                </div>
                <div class="p-4 d-flex flex-column flex-grow-1">
                    <h5 class="fw-bold mb-2">${item.name}</h5>
                    <p class="text-muted small flex-grow-1 mb-3">${item.description}</p>
                    <div class="mb-3">${techBadges}</div>
                    <div class="d-flex gap-2">
                        ${item.github_link ? `<a href="${item.github_link}" target="_blank" class="btn btn-sm btn-secondary-custom px-3 py-2 text-decoration-none"><i class="fab fa-github me-1"></i>GitHub</a>` : ''}
                        ${item.live_link ? `<a href="${item.live_link}" target="_blank" class="btn btn-sm btn-primary-custom px-3 py-2 text-decoration-none"><i class="fas fa-external-link-alt me-1"></i>Live</a>` : ''}
                        ${item.source_code_file ? `<a href="api/download.php?type=project&id=${item.id}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-2 text-decoration-none"><i class="fas fa-download me-1"></i>Code</a>` : ''}
                    </div>
                </div>
            </div>
        `;
    } else if (type === 'certificates') {
        return `
            <div class="glass-card h-100 overflow-hidden d-flex flex-column">
                <div style="height: 200px; overflow: hidden; position: relative;">
                    <img src="${item.image}" class="w-100 h-100 object-fit-cover" alt="${item.name}" loading="lazy">
                </div>
                <div class="p-4 d-flex flex-column flex-grow-1">
                    <h5 class="fw-bold mb-1">${item.name}</h5>
                    <p class="text-primary small fw-semibold mb-2">${item.issuing_organization}</p>
                    <p class="text-muted small mt-auto mb-0"><i class="far fa-calendar-alt me-1"></i>Issued: ${item.issue_date}</p>
                </div>
            </div>
        `;
    } else if (type === 'resources') {
        // Human readable date and file size
        return `
            <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary-light text-primary rounded-3 p-2 me-3">
                            <i class="far fa-file-pdf fa-2x"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold m-0" style="font-size: 1.1rem;">${item.name}</h5>
                            <span class="text-muted small">${item.file_size} • Uploaded ${item.upload_date}</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between mt-3 pt-3 border-top">
                    <span class="text-muted small"><i class="fas fa-download me-1"></i>${item.download_count} downloads</span>
                    <a href="api/download.php?type=resource&id=${item.id}" class="btn btn-primary-custom btn-sm px-4 py-2"><i class="fas fa-arrow-alt-circle-down me-1"></i>Download</a>
                </div>
            </div>
        `;
    } else if (type === 'blogs') {
        const imgHtml = item.image ? `<img src="${item.image}" class="w-100 h-100 object-fit-cover" alt="${item.title}" loading="lazy">` : `<div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light text-muted"><i class="fas fa-blog fa-3x opacity-25"></i></div>`;
        const maxLen = 120;
        let summary = item.content;
        if (summary.length > maxLen) {
            summary = summary.substring(0, maxLen) + '...';
        }
        return `
            <div class="glass-card h-100 overflow-hidden d-flex flex-column">
                <div style="height: 200px; overflow: hidden; position: relative;">
                    ${imgHtml}
                </div>
                <div class="p-4 d-flex flex-column flex-grow-1">
                    <h5 class="fw-bold mb-2">${item.title}</h5>
                    <p class="text-muted small flex-grow-1 mb-3">${summary}</p>
                    <div class="d-flex align-items-center justify-content-between mt-auto pt-3 border-top">
                        <span class="text-muted small"><i class="far fa-calendar-alt me-1"></i>${item.created_at}</span>
                        <button class="btn btn-primary-custom btn-sm px-3 py-2 read-blog-btn" data-title="${item.title}" data-author="${item.author}" data-date="${item.created_at}" data-image="${item.image}" data-content="${encodeURIComponent(item.content)}"><i class="fas fa-book-open me-1"></i>Read More</button>
                    </div>
                </div>
            </div>
        `;
    }
    return '';
}
