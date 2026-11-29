// pos/assets/sidebar.js
(function () {
    function initSidebar() {
        const isSubPage = window.location.pathname.includes('/pages/');
        const basePath = isSubPage ? '../' : '';
        const pagesPath = isSubPage ? '' : 'pages/';
        const dashboardPath = isSubPage ? '../index.php' : 'index.php';

        // Detailed current page detection
        const pathSegments = window.location.pathname.split('/');
        const currentFile = pathSegments[pathSegments.length - 1] || 'index.php';
        const currentPage = currentFile.replace('.php', '');

        const sidebarHTML = `
    <nav class="sidebar">
        <div class="logo-wrapper">
            <div class="logo-icon">
                <img src="${basePath}assets/logo.webp" alt="Ontomeel Logo" style="width: 26px; height: 26px; object-fit: contain;">
            </div>
            <span class="logo-text">ONTOMEEL</span>
        </div>

        <ul class="nav-links">
            <li class="nav-item">
                <a href="${dashboardPath}" class="nav-link ${currentPage === 'index' || currentPage === '' ? 'active' : ''}">
                    <i class="fa-solid fa-house"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="${pagesPath}terminal.php" class="nav-link ${currentPage === 'terminal' ? 'active' : ''}">
                    <i class="fa-solid fa-cash-register"></i>
                    <span class="nav-text">Terminal</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="${pagesPath}inventory.php" class="nav-link ${currentPage === 'inventory' ? 'active' : ''}">
                    <i class="fa-solid fa-box-open"></i>
                    <span class="nav-text">Inventory</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="${pagesPath}member.php" class="nav-link ${currentPage === 'member' ? 'active' : ''}">
                    <i class="fa-solid fa-users"></i>
                    <span class="nav-text">Members</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="${pagesPath}supplier.php" class="nav-link ${currentPage === 'supplier' ? 'active' : ''}">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                    <span class="nav-text">Suppliers</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="${pagesPath}report.php" class="nav-link ${currentPage === 'report' ? 'active' : ''}">
                    <i class="fa-solid fa-chart-line"></i>
                    <span class="nav-text">Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="${pagesPath}orders.php" class="nav-link ${currentPage === 'orders' ? 'active' : ''}">
                    <i class="fa-solid fa-history"></i>
                    <span class="nav-text">Orders</span>
                </a>
            </li>
            <li class="nav-item admin-only" style="display: none;">
                <a href="${pagesPath}profile.php" class="nav-link ${currentPage === 'profile' ? 'active' : ''}">
                    <i class="fa-solid fa-user-shield"></i>
                    <span class="nav-text">Users</span>
                </a>
            </li>
        </ul>
        <div style="margin-top: auto; padding: 0.5rem 0;">
            <a href="javascript:void(0)" onclick="logout()" class="nav-link logout-btn" style="color: #ef4444; display: flex; align-items: center; gap: 11px; padding: 0.72rem 0.9rem; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem;">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="nav-text" style="font-weight: 600;">Logout</span>
            </a>
        </div>
    </nav>
    <style>
        /* Role Colors */
        .role-super-admin, .role-superadmin { background: #fef2f2; color: #ef4444; border: 1px solid #fee2e2; }
        .role-manager { background: #f0fdf4; color: #22c55e; border: 1px solid #dcfce7; }
        .role-editor { background: #f0f9ff; color: #3b82f6; border: 1px solid #e0f2fe; }
        .logout-btn:hover {
            background: #fef2f2;
            transform: translateX(4px);
        }
    </style>
    `;

        // Traditional fallback: Insert it before the main content
        document.body.insertAdjacentHTML('afterbegin', sidebarHTML);

        // Maintenance Notice Banner (appears on all POS pages)
        const noticeHTML = `
        <div id="maintenanceNoticeBanner" class="maintenance-notice-banner" role="alert">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><strong>রক্ষণাবেক্ষণ নোটিশ:</strong> আজ রাত ১১:০০টা থেকে আগামীকাল ভোর ৫:০০টা পর্যন্ত (২৯ নভেম্বর ১১:০০ PM – ৩০ নভেম্বর ৫:০০ AM) মেইনটেন্যান্সের কাজ চলবে। উক্ত সময়ে POS ব্যবহার না করার জন্য অনুরোধ করা হচ্ছে।</span>
        </div>
        <style>
            .maintenance-notice-banner {
                background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
                border: 1px solid #f59e0b;
                border-left: 4px solid #d97706;
                color: #92400e;
                border-radius: 10px;
                padding: 8px 14px;
                margin-bottom: 12px;
                font-size: 0.84rem;
                font-weight: 500;
                line-height: 1.45;
                display: flex;
                align-items: center;
                gap: 10px;
                box-shadow: 0 2px 6px rgba(217, 119, 6, 0.1);
            }
            .maintenance-notice-banner i {
                color: #d97706;
                font-size: 1rem;
                flex-shrink: 0;
            }
            .maintenance-notice-banner strong {
                font-weight: 700;
                color: #78350f;
            }
            @media print {
                .maintenance-notice-banner {
                    display: none !important;
                }
            }
        </style>
        `;
        const mainContainer = document.querySelector('.main-wrapper, .main-content');
        if (!document.getElementById('maintenanceNoticeBanner')) {
            if (mainContainer) {
                mainContainer.insertAdjacentHTML('afterbegin', noticeHTML);
            } else {
                document.body.insertAdjacentHTML('afterbegin', noticeHTML);
            }
        }

        // Ensure role-based visibility is immediately enforced regardless of DOMContentLoaded execution order
        const roleLower = (window.posUserRole || '').toLowerCase().trim();
        if (roleLower === 'super admin' || roleLower === 'superadmin') {
            document.querySelectorAll('.admin-only').forEach(el => el.style.display = 'block');
        }

        // --- PREFETCH LOGIC FOR FASTER TRANSITIONS ---
        // Pre-fetch next pages on hover
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            const url = link.getAttribute('href');
            if (url && url !== '#' && !url.includes('javascript:')) {
                link.addEventListener('mouseenter', () => {
                    const prefetchLink = document.createElement('link');
                    prefetchLink.rel = 'prefetch';
                    prefetchLink.href = url;
                    document.head.appendChild(prefetchLink);
                }, { once: true });
            }
        });

        // Speculative prefetching during browser idle time for instant page switching
        if ('requestIdleCallback' in window) {
            requestIdleCallback(() => {
                [`${pagesPath}terminal.php`, `${pagesPath}inventory.php`, `${pagesPath}member.php`].forEach(url => {
                    const l = document.createElement('link');
                    l.rel = 'prefetch';
                    l.href = url;
                    document.head.appendChild(l);
                });
            });
        }

        // Modern W3C Speculation Rules API: Prerenders destination pages in memory for 0ms transitions
        try {
            if (HTMLScriptElement.supports && HTMLScriptElement.supports('speculationrules')) {
                const specRules = document.createElement('script');
                specRules.type = 'speculationrules';
                specRules.textContent = JSON.stringify({
                    prerender: [{
                        source: "list",
                        urls: [
                            dashboardPath,
                            `${pagesPath}terminal.php`,
                            `${pagesPath}inventory.php`,
                            `${pagesPath}member.php`,
                            `${pagesPath}orders.php`,
                            `${pagesPath}report.php`,
                            `${pagesPath}supplier.php`
                        ],
                        eagerness: "moderate"
                    }]
                });
                document.head.appendChild(specRules);
            }
        } catch (e) {}
    }

    // Run when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSidebar);
    } else {
        initSidebar();
    }
})();
