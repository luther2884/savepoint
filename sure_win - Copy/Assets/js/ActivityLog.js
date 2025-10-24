// Activity Log JavaScript
class ActivityLog {
    constructor() {
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            search: '',
            admin: '',
            action: '',
            dateFrom: '',
            dateTo: ''
        };
        this.init();
    }

    init() {
        this.loadFilters();
        this.loadActivities();
        this.bindEvents();
    }

    bindEvents() {
        // Filter events
        document.getElementById('applyFilters')?.addEventListener('click', () => {
            this.applyFilters();
        });

        document.getElementById('clearFilters')?.addEventListener('click', () => {
            this.clearFilters();
        });

        // Search input
        document.getElementById('searchFilter')?.addEventListener('input', (e) => {
            this.filters.search = e.target.value;
        });

        // Admin filter
        document.getElementById('adminFilter')?.addEventListener('change', (e) => {
            this.filters.admin = e.target.value;
        });

        // Action filter
        document.getElementById('actionFilter')?.addEventListener('change', (e) => {
            this.filters.action = e.target.value;
        });

        // Date filters
        document.getElementById('dateFromFilter')?.addEventListener('change', (e) => {
            this.filters.dateFrom = e.target.value;
        });

        document.getElementById('dateToFilter')?.addEventListener('change', (e) => {
            this.filters.dateTo = e.target.value;
        });

        // Enter key for search
        document.getElementById('searchFilter')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.applyFilters();
            }
        });
    }

    async loadFilters() {
        try {
            const response = await fetch('api.php?action=get_activity_filters');
            const data = await response.json();

            if (data.success) {
                this.populateAdminFilter(data.data.admins);
                this.populateActionFilter(data.data.action_types);
            }
        } catch (error) {
            console.error('Error loading filters:', error);
        }
    }

    populateAdminFilter(admins) {
        const adminFilter = document.getElementById('adminFilter');
        if (!adminFilter) return;

        // Clear existing options except first
        adminFilter.innerHTML = '<option value="">All Admins</option>';

        admins.forEach(admin => {
            const option = document.createElement('option');
            option.value = admin.id;
            option.textContent = `${admin.name} (${admin.badge})`;
            adminFilter.appendChild(option);
        });
    }

    populateActionFilter(actionTypes) {
        const actionFilter = document.getElementById('actionFilter');
        if (!actionFilter) return;

        // Clear existing options except first
        actionFilter.innerHTML = '<option value="">All Actions</option>';

        actionTypes.forEach(action => {
            const option = document.createElement('option');
            option.value = action;
            option.textContent = action;
            actionFilter.appendChild(option);
        });
    }

    async loadActivities(page = 1) {
        this.showLoading();

        try {
            const params = new URLSearchParams({
                action: 'get_activity_logs',
                page: page,
                limit: 50,
                ...this.filters
            });

            const response = await fetch(`api.php?${params}`);
            const data = await response.json();

            if (data.success) {
                this.displayActivities(data.data);
                this.updatePagination(data.pagination);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            console.error('Error loading activities:', error);
            this.showError('Failed to load activities');
        }
    }

    displayActivities(activities) {
        const container = document.getElementById('activityList');
        const noActivities = document.getElementById('noActivities');

        if (!container) return;

        if (activities.length === 0) {
            container.style.display = 'none';
            noActivities.style.display = 'block';
            return;
        }

        container.style.display = 'block';
        noActivities.style.display = 'none';

        container.innerHTML = activities.map(activity => this.createActivityHTML(activity)).join('');
    }

    createActivityHTML(activity) {
        const actionIcon = this.getActionIcon(activity.action_type);
        const adminPhoto = activity.admin_photo || '../Assets/images/admin-colored.png';

        return `
            <div class="activity-item">
                <div class="activity-action-icon action-${activity.action_type.toLowerCase().replace(/\s+/g, '-')}">
                    ${actionIcon}
                </div>
                <img src="${adminPhoto}" alt="Admin Photo" class="activity-avatar" onerror="this.src='../Assets/images/admin-colored.png'">
                <div class="activity-content">
                    <div class="activity-header">
                        <span class="activity-admin-name">${this.escapeHtml(activity.admin_full_name)}</span>
                        <span class="activity-admin-rank">${this.escapeHtml(activity.admin_rank)}</span>
                        <span class="activity-admin-badge">${this.escapeHtml(activity.admin_badge_number)}</span>
                    </div>
                    <div class="activity-description">${this.escapeHtml(activity.description)}</div>
                    <div class="activity-meta">
                        <span class="activity-module">${this.escapeHtml(activity.module || 'System')}</span>
                        <span class="activity-timestamp">
                            <i class="fa-solid fa-clock"></i>
                            ${activity.time_ago}
                        </span>
                        <span class="activity-timestamp">
                            <i class="fa-solid fa-calendar"></i>
                            ${activity.date} at ${activity.time}
                        </span>
                    </div>
                </div>
            </div>
        `;
    }

    getActionIcon(actionType) {
        const icons = {
            'Booking': '<i class="fa-solid fa-handcuffs"></i>',
            'Update': '<i class="fa-solid fa-edit"></i>',
            'Delete': '<i class="fa-solid fa-trash"></i>',
            'Create': '<i class="fa-solid fa-plus"></i>',
            'Login': '<i class="fa-solid fa-sign-in-alt"></i>',
            'Logout': '<i class="fa-solid fa-sign-out-alt"></i>',
            'Archive': '<i class="fa-solid fa-archive"></i>',
            'Visit': '<i class="fa-solid fa-user-friends"></i>',
            'Event': '<i class="fa-solid fa-calendar-alt"></i>',
            'Staff': '<i class="fa-solid fa-users"></i>',
            'Profile Update': '<i class="fa-solid fa-user-edit"></i>',
            'Admin Creation': '<i class="fa-solid fa-user-plus"></i>',
            'Visit Approval': '<i class="fa-solid fa-check-circle"></i>',
            'Event Creation': '<i class="fa-solid fa-calendar-plus"></i>',
            'Staff Assignment': '<i class="fa-solid fa-user-tag"></i>'
        };

        return icons[actionType] || '<i class="fa-solid fa-circle"></i>';
    }

    updatePagination(pagination) {
        const container = document.getElementById('pagination');
        if (!container) return;

        this.currentPage = pagination.current_page;
        this.totalPages = pagination.total_pages;

        if (this.totalPages <= 1) {
            container.innerHTML = '';
            return;
        }

        let html = '';

        // Previous button
        html += `
            <button class="pagination-btn" ${this.currentPage === 1 ? 'disabled' : ''} 
                    onclick="activityLog.goToPage(${this.currentPage - 1})">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
        `;

        // Page numbers
        const startPage = Math.max(1, this.currentPage - 2);
        const endPage = Math.min(this.totalPages, this.currentPage + 2);

        if (startPage > 1) {
            html += `<button class="pagination-btn" onclick="activityLog.goToPage(1)">1</button>`;
            if (startPage > 2) {
                html += `<span class="pagination-info">...</span>`;
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            html += `
                <button class="pagination-btn ${i === this.currentPage ? 'active' : ''}" 
                        onclick="activityLog.goToPage(${i})">
                    ${i}
                </button>
            `;
        }

        if (endPage < this.totalPages) {
            if (endPage < this.totalPages - 1) {
                html += `<span class="pagination-info">...</span>`;
            }
            html += `<button class="pagination-btn" onclick="activityLog.goToPage(${this.totalPages})">${this.totalPages}</button>`;
        }

        // Next button
        html += `
            <button class="pagination-btn" ${this.currentPage === this.totalPages ? 'disabled' : ''} 
                    onclick="activityLog.goToPage(${this.currentPage + 1})">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        `;

        // Info
        html += `
            <span class="pagination-info">
                Page ${this.currentPage} of ${this.totalPages} 
                (${pagination.total_records} total records)
            </span>
        `;

        container.innerHTML = html;
    }

    goToPage(page) {
        if (page >= 1 && page <= this.totalPages) {
            this.loadActivities(page);
        }
    }

    applyFilters() {
        this.filters.search = document.getElementById('searchFilter')?.value || '';
        this.filters.admin = document.getElementById('adminFilter')?.value || '';
        this.filters.action = document.getElementById('actionFilter')?.value || '';
        this.filters.dateFrom = document.getElementById('dateFromFilter')?.value || '';
        this.filters.dateTo = document.getElementById('dateToFilter')?.value || '';

        this.loadActivities(1);
    }

    clearFilters() {
        this.filters = {
            search: '',
            admin: '',
            action: '',
            dateFrom: '',
            dateTo: ''
        };

        document.getElementById('searchFilter').value = '';
        document.getElementById('adminFilter').value = '';
        document.getElementById('actionFilter').value = '';
        document.getElementById('dateFromFilter').value = '';
        document.getElementById('dateToFilter').value = '';

        this.loadActivities(1);
    }

    showLoading() {
        const loading = document.getElementById('activityLoading');
        const container = document.getElementById('activityList');
        const noActivities = document.getElementById('noActivities');

        if (loading) loading.style.display = 'block';
        if (container) container.style.display = 'none';
        if (noActivities) noActivities.style.display = 'none';
    }

    showError(message) {
        const container = document.getElementById('activityList');
        const loading = document.getElementById('activityLoading');
        const noActivities = document.getElementById('noActivities');

        if (loading) loading.style.display = 'none';
        if (noActivities) noActivities.style.display = 'none';

        if (container) {
            container.style.display = 'block';
            container.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fa-solid fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>${this.escapeHtml(message)}</p>
                </div>
            `;
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Recent Activities for Dashboard
class RecentActivities {
    constructor() {
        this.init();
    }

    init() {
        this.loadRecentActivities();
    }

    async loadRecentActivities() {
        try {
            console.log('Loading recent activities...');
            
            // Set a timeout for the request
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 10000); // 10 second timeout
            
            // Try different paths
            let apiUrl = '../ActivityLog/api.php?action=get_recent_activities&limit=5';
            
            // If we're on the dashboard, try the relative path
            if (window.location.pathname.includes('/Dashboard/')) {
                apiUrl = '../ActivityLog/api.php?action=get_recent_activities&limit=5';
            } else {
                apiUrl = 'ActivityLog/api.php?action=get_recent_activities&limit=5';
            }
            
            console.log('Fetching from:', apiUrl);
            
            const response = await fetch(apiUrl, {
                signal: controller.signal,
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });
            
            clearTimeout(timeoutId);
            
            console.log('Response status:', response.status);
            console.log('Response headers:', [...response.headers.entries()]);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Response data:', data);

            if (data.success) {
                console.log('Success! Displaying activities:', data.data);
                this.displayRecentActivities(data.data);
            } else {
                console.error('API Error:', data.message);
                this.showError('Failed to load activities: ' + data.message);
            }
        } catch (error) {
            console.error('Error loading recent activities:', error);
            if (error.name === 'AbortError') {
                this.showError('Request timed out. Please check your connection.');
            } else {
                this.showError('Failed to load recent activities: ' + error.message);
            }
        }
    }

    displayRecentActivities(activities) {
        const container = document.getElementById('recentActivitiesList');
        if (!container) return;

        if (activities.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 20px; color: #7f8c8d;">
                    <i class="fa-solid fa-clipboard-list" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>No recent activities found</p>
                </div>
            `;
            return;
        }

        container.innerHTML = activities.map(activity => this.createRecentActivityHTML(activity)).join('');
    }

    showError(message) {
        const container = document.getElementById('recentActivitiesList');
        if (!container) return;

        container.innerHTML = `
            <div style="text-align: center; padding: 20px; color: #e74c3c;">
                <i class="fa-solid fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 10px;"></i>
                <p>${this.escapeHtml(message)}</p>
                <button onclick="window.recentActivities.loadRecentActivities()" style="margin-top: 10px; padding: 8px 16px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fa-solid fa-refresh"></i> Retry
                </button>
            </div>
        `;
    }

    createRecentActivityHTML(activity) {
        return `
            <div class="recent-activity-item">
                <div class="recent-activity-content">
                    <div class="recent-activity-single-line">
                        <span class="recent-activity-timestamp">${activity.date} ${activity.time}</span>
                        <span class="recent-activity-separator">–</span>
                        <span class="recent-activity-admin">${this.escapeHtml(activity.admin_full_name)}</span>
                        <span class="recent-activity-separator">–</span>
                        <span class="recent-activity-action">${this.escapeHtml(activity.description)}</span>
                    </div>
                </div>
            </div>
        `;
    }

    getActionIcon(actionType) {
        const icons = {
            'Booking': '<i class="fa-solid fa-handcuffs"></i>',
            'Update': '<i class="fa-solid fa-edit"></i>',
            'Delete': '<i class="fa-solid fa-trash"></i>',
            'Create': '<i class="fa-solid fa-plus"></i>',
            'Login': '<i class="fa-solid fa-sign-in-alt"></i>',
            'Logout': '<i class="fa-solid fa-sign-out-alt"></i>',
            'Archive': '<i class="fa-solid fa-archive"></i>',
            'Visit': '<i class="fa-solid fa-user-friends"></i>',
            'Event': '<i class="fa-solid fa-calendar-alt"></i>',
            'Staff': '<i class="fa-solid fa-users"></i>',
            'Profile Update': '<i class="fa-solid fa-user-edit"></i>',
            'Admin Creation': '<i class="fa-solid fa-user-plus"></i>',
            'Visit Approval': '<i class="fa-solid fa-check-circle"></i>',
            'Event Creation': '<i class="fa-solid fa-calendar-plus"></i>',
            'Staff Assignment': '<i class="fa-solid fa-user-tag"></i>',
            'Inmate Management': '<i class="fa-solid fa-user-shield"></i>',
            'Status Updated': '<i class="fa-solid fa-sync"></i>'
        };

        return icons[actionType] || '<i class="fa-solid fa-circle"></i>';
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Activity Log if on activity log page
    if (document.getElementById('activityList') && !window.activityLog) {
        window.activityLog = new ActivityLog();
    }

    // Initialize Recent Activities if on dashboard
    if (document.getElementById('recentActivitiesList') && !window.recentActivities) {
        console.log('Initializing RecentActivities...');
        window.recentActivities = new RecentActivities();
    }
});
