// =========================
// Dashboard Management System
// =========================

// Prevent multiple declarations
if (typeof window.DashboardManager === 'undefined') {
    window.DashboardManager = class DashboardManager {
    constructor() {
        this.mainContent = document.getElementById("main-content");
        this.currentScript = null;
        this.currentModule = null;
        this.loadingTimeout = null;
        this.isLoading = false;
        
        // Module configuration with correct paths
        this.moduleMap = {
            "../Dashboard/dashboard_content.php": { 
                script: "../Assets/js/Dashboard.js", 
                module: "Dashboard",
                type: "php"
            },
            "../Booking/Booking.php": { 
                script: "../Assets/js/Booking.js", 
                module: "BookingUI",
                type: "php"
            },
            "../InmateManagement/inmatemanagement.php": { 
                script: "../Assets/js/inmatemanagement.js", 
                module: "InmateManagement",
                type: "php"
            },
            "../SentenceTracking/SentenceTracking.php": { 
                script: "../Assets/js/SentenceTracking.js", 
                module: "SentenceTracking",
                type: "php"
            },
            "../CellManagement/Cell_Management.php": { 
                script: "../Assets/js/CellManagement.js", 
                module: "CellManagement",
                type: "php"
            },
            "../VisitorManagement/VisitorManagement.php": { 
                script: "../Assets/js/VisitorManagement.js", 
                module: "VisitorManagement",
                type: "php"
            },
            "../EventManagement/event_content.php": { 
                script: "../Assets/js/EventManagement.js", 
                module: "EventManagement",
                type: "php"
            },
            "../StaffManagement/staff_content.php": { 
                script: "../Assets/js/StaffManagement.js", 
                module: "StaffManagement",
                type: "php"
            },
            "../Analytics/analytics_content.php": { 
                script: "../Assets/js/ComprehensiveAnalytics.js", 
                module: "ComprehensiveAnalytics",
                type: "php"
            },
            "../Archive/archive_list.php": { 
                script: null, 
                module: null,
                type: "php"
            }
        };
        
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadDefaultPage();
    }

    setupEventListeners() {
        // Sidebar link handling is managed by EnhancedSidebar.js to avoid duplicate listeners

        // User dropdown toggle
        const openBtn = document.getElementById('openBtn');
        const modalBox = document.getElementById('modalBox');

        if (openBtn && modalBox) {
            openBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                modalBox.classList.toggle('show');
            });

            document.addEventListener('click', (e) => {
                if (!modalBox.contains(e.target) && !openBtn.contains(e.target)) {
                    modalBox.classList.remove('show');
                }
            });
        }

        // Sidebar toggle is now handled by EnhancedSidebar.js
        // No need for duplicate event listeners here
    }

    async loadPage(url) {
        if (!this.mainContent || this.isLoading) return;

        this.isLoading = true;
        this.showLoadingState();

        try {
            // Clean up previous module
            await this.cleanupCurrentModule();

            // Load the page content
            const html = await this.fetchPageContent(url);
            this.mainContent.innerHTML = html;

            // Load and initialize the module script
            const config = this.moduleMap[url];
            if (config?.script) {
                await this.loadModuleScript(config);
            } else if (config && !config.script) {
                // Module without JavaScript - just load the content
                console.log(`Module ${url} loaded without JavaScript initialization`);
            }

            this.hideLoadingState();
            this.isLoading = false;

        } catch (error) {
            console.error('Error loading page:', error);
            this.showErrorState(error.message);
            this.isLoading = false;
        }
    }

    async cleanupCurrentModule() {
        // Clean old module
        if (this.currentModule?.destroy) {
            try { 
                this.currentModule.destroy(); 
            } catch(e) {
                console.warn('Error destroying module:', e);
            }
            this.currentModule = null;
        }
        
        if (this.currentScript) {
            this.currentScript.remove();
            this.currentScript = null;
        }
    }

    async fetchPageContent(url) {
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`Failed to load ${url}: ${response.status} ${response.statusText}`);
        }

        return await response.text();
    }

    async loadModuleScript(config) {
        return new Promise((resolve, reject) => {
            try {
                // Check if script already exists
                const existingScript = document.querySelector(`script[src="${config.script}"]`);
                if (existingScript) {
                    existingScript.remove();
                }

                this.currentScript = document.createElement("script");
                this.currentScript.src = config.script + "?v=" + Date.now();
                
                this.currentScript.onload = () => {
                    try {
                        if (config.module && window[config.module]?.init) {
                            this.currentModule = window[config.module];
                            this.currentModule.init(this.mainContent);
                            console.log(`✅ Module ${config.module} initialized successfully`);
                        } else {
                            console.warn(`⚠️ Module ${config.module} not found or missing init method`);
                        }
                        resolve();
                    } catch (error) {
                        console.error(`❌ Error initializing module ${config.module}:`, error);
                        // Don't reject - just log the error and continue
                        resolve();
                    }
                };

                this.currentScript.onerror = () => {
                    const error = new Error(`Failed to load script: ${config.script}`);
                    console.error(`❌ ${error.message}`);
                    // Don't reject - just log the error and continue
                    resolve();
                };

                document.head.appendChild(this.currentScript);
            } catch (error) {
                console.error(`❌ Error setting up module script:`, error);
                resolve(); // Continue even if there's an error
            }
        });
    }

    showLoadingState() {
        if (this.loadingTimeout) {
            clearTimeout(this.loadingTimeout);
        }

        this.mainContent.innerHTML = `
            <div class="loading-container" style="
                display: flex; 
                flex-direction: column; 
                align-items: center; 
                justify-content: center; 
                height: 200px; 
                color: #666;
            ">
                <div class="spinner" style="
                    width: 40px; 
                    height: 40px; 
                    border: 4px solid #f3f3f3; 
                    border-top: 4px solid #3498db; 
                    border-radius: 50%; 
                    animation: spin 1s linear infinite;
                    margin-bottom: 15px;
                "></div>
                <p>Loading content...</p>
            </div>
            <style>
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            </style>
        `;

        // Set timeout for loading state
        this.loadingTimeout = setTimeout(() => {
            if (this.isLoading) {
                this.showErrorState('Request timeout - please try again');
                this.isLoading = false;
            }
        }, 10000); // 10 second timeout
    }

    hideLoadingState() {
        if (this.loadingTimeout) {
            clearTimeout(this.loadingTimeout);
            this.loadingTimeout = null;
        }
    }

    showErrorState(message) {
        this.mainContent.innerHTML = `
            <div class="error-container" style="
                display: flex; 
                flex-direction: column; 
                align-items: center; 
                justify-content: center; 
                height: 200px; 
                color: #e74c3c;
                text-align: center;
                padding: 20px;
            ">
                <div style="font-size: 48px; margin-bottom: 15px;">⚠️</div>
                <h3 style="margin-bottom: 10px; color: #e74c3c;">Error Loading Content</h3>
                <p style="margin-bottom: 20px; color: #666;">${message}</p>
                <button onclick="location.reload()" style="
                    background: #3498db; 
                    color: white; 
                    border: none; 
                    padding: 10px 20px; 
                    border-radius: 5px; 
                    cursor: pointer;
                ">Retry</button>
            </div>
        `;
    }

    loadDefaultPage() {
        // Check if dashboard content is already loaded
        const dashboardContent = document.querySelector('.row-1-cards, .recent-activities-section');
        if (dashboardContent) {
            console.log('Dashboard content already loaded, initializing activities...');
            // Initialize recent activities if the content is already there
            this.initializeRecentActivities();
        } else {
            // Load dashboard content by default
            this.loadPage("../Dashboard/dashboard_content.php");
        }
    }

    initializeRecentActivities() {
        // Initialize recent activities if the element exists
        if (document.getElementById('recentActivitiesList')) {
            console.log('Initializing recent activities...');
            // Trigger the recent activities loading
            if (window.recentActivities) {
                window.recentActivities.loadRecentActivities();
            } else {
                // Wait a bit for the ActivityLog.js to load
                setTimeout(() => {
                    if (window.recentActivities) {
                        window.recentActivities.loadRecentActivities();
                    }
                }, 1000);
            }
        }
        }
    };
}

// =========================
// Initialize Dashboard Manager
// =========================
let dashboardManager;

// Prevent multiple initializations
if (!window.dashboardManagerInitialized) {
    window.addEventListener("DOMContentLoaded", () => {
        if (!dashboardManager) {
            dashboardManager = new window.DashboardManager();
            window.dashboardManager = dashboardManager; // Make globally accessible
            window.dashboardManagerInitialized = true;
        }
    });
}

// =========================
// Global Functions for Backward Compatibility
// =========================
window.loadPage = function(url) {
    if (dashboardManager) {
        dashboardManager.loadPage(url);
    }
};
