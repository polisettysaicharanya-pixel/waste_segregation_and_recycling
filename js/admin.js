// Admin dashboard functionality for Waste Segregation System

document.addEventListener('DOMContentLoaded', function() {
    // Check if admin is logged in
    const currentUser = Storage.getCurrentUser();
    if (!currentUser || currentUser.role !== 'admin') {
        window.location.href = '../auth/login.html';
        return;
    }
    
    // Display admin name
    displayAdminInfo(currentUser);
    
    // Load appropriate page data
    if (window.location.pathname.includes('dashboard.html')) {
        loadAdminDashboard();
        loadRecentActivities();
    } else if (window.location.pathname.includes('pickups.html')) {
        loadAllPickups();
    } else if (window.location.pathname.includes('issues.html')) {
        loadAllIssues();
    } else if (window.location.pathname.includes('users.html')) {
        loadAllUsers();
    } else if (window.location.pathname.includes('reports.html')) {
        loadReports();
    }
    
    // Setup logout
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', logout);
    }
    
    // Setup date range pickers for reports
    setupDateRangePickers();
});

function displayAdminInfo(admin) {
    const adminNameSpan = document.getElementById('adminName');
    if (adminNameSpan) {
        adminNameSpan.textContent = admin.fullname;
    }
    
    const adminEmailSpan = document.getElementById('adminEmail');
    if (adminEmailSpan) {
        adminEmailSpan.textContent = admin.email;
    }
}

function loadAdminDashboard() {
    const users = Storage.getUsers();
    const pickups = Storage.getPickups();
    const issues = Storage.getIssues();
    const rewards = Storage.getRedeemedRewards();
    
    // Update stats with animation
    animateStatNumber('totalUsers', users.filter(u => u.role === 'user').length);
    animateStatNumber('totalPickups', pickups.length);
    animateStatNumber('pendingIssues', issues.filter(i => i.status !== 'resolved').length);
    
    const totalCO2 = pickups.reduce((sum, p) => sum + (p.quantity * 0.5), 0);
    animateStatNumber('totalCO2', Math.floor(totalCO2));
    
    // Calculate additional stats
    const pendingPickups = pickups.filter(p => p.status === 'pending').length;
    const completedPickups = pickups.filter(p => p.status === 'completed').length;
    const totalWaste = pickups.reduce((sum, p) => sum + p.quantity, 0);
    const totalPointsEarned = users.reduce((sum, u) => sum + (u.points || 0), 0);
    
    // Update additional stats if elements exist
    const pendingPickupsEl = document.getElementById('pendingPickups');
    if (pendingPickupsEl) pendingPickupsEl.textContent = pendingPickups;
    
    const completedPickupsEl = document.getElementById('completedPickups');
    if (completedPickupsEl) completedPickupsEl.textContent = completedPickups;
    
    const totalWasteEl = document.getElementById('totalWaste');
    if (totalWasteEl) totalWasteEl.textContent = totalWaste + ' kg';
    
    const totalPointsEl = document.getElementById('totalPoints');
    if (totalPointsEl) totalPointsEl.textContent = totalPointsEarned;
    
    // Load recent pickups
    const recentPickups = [...pickups].reverse().slice(0, 10);
    const pickupsTable = document.getElementById('recentPickups');
    
    if (recentPickups.length > 0) {
        pickupsTable.innerHTML = `
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Date</th>
                            <th>Waste Type</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${recentPickups.map(pickup => `
                            <tr>
                                <td><strong>${escapeHtml(pickup.userName)}</strong></td>
                                <td>${formatDate(pickup.pickupDate)}</td>
                                <td><span class="waste-type-badge ${pickup.wasteType}">${pickup.wasteType}</span></td>
                                <td>${pickup.quantity} kg</td>
                                <td><span class="status-badge status-${pickup.status}">${pickup.status}</span></td>
                                <td>
                                    <button class="action-btn view-btn" onclick="viewPickupDetails(${pickup.id})">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <button class="action-btn edit-btn" onclick="updatePickupStatus(${pickup.id})">
                                        <i class="fas fa-edit"></i> Update
                                    </button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } else {
        pickupsTable.innerHTML = '<div class="empty-state"><i class="fas fa-truck"></i><p>No pickups found</p></div>';
    }
}

function loadRecentActivities() {
    const activities = JSON.parse(localStorage.getItem('userActivities')) || [];
    const recentActivities = activities.reverse().slice(0, 10);
    const activityList = document.getElementById('recentActivities');
    
    if (activityList && recentActivities.length > 0) {
        activityList.innerHTML = recentActivities.map(activity => `
            <div class="activity-item">
                <div class="activity-icon">
                    <i class="fas ${getActivityIcon(activity.action)}"></i>
                </div>
                <div class="activity-details">
                    <strong>${activity.action}</strong>
                    <small>${new Date(activity.timestamp).toLocaleString()}</small>
                </div>
            </div>
        `).join('');
    }
}

function getActivityIcon(action) {
    const icons = {
        'login': 'fa-sign-in-alt',
        'logout': 'fa-sign-out-alt',
        'registration': 'fa-user-plus',
        'pickup_scheduled': 'fa-calendar-plus',
        'issue_reported': 'fa-exclamation-triangle',
        'reward_redeemed': 'fa-gift'
    };
    return icons[action] || 'fa-clock';
}

function animateStatNumber(elementId, targetValue) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    let currentValue = 0;
    const duration = 1000;
    const increment = targetValue / (duration / 16);
    
    const timer = setInterval(() => {
        currentValue += increment;
        if (currentValue >= targetValue) {
            element.textContent = targetValue;
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(currentValue);
        }
    }, 16);
}

function loadAllPickups() {
    let pickups = Storage.getPickups();
    const statusFilter = document.getElementById('statusFilter');
    const searchInput = document.getElementById('searchPickup');
    const dateFilter = document.getElementById('dateFilter');
    
    function renderPickups() {
        let filteredPickups = [...pickups];
        
        // Apply status filter
        const status = statusFilter ? statusFilter.value : 'all';
        if (status !== 'all') {
            filteredPickups = filteredPickups.filter(p => p.status === status);
        }
        
        // Apply search
        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        if (searchTerm) {
            filteredPickups = filteredPickups.filter(p => 
                p.userName.toLowerCase().includes(searchTerm) || 
                p.address.toLowerCase().includes(searchTerm) ||
                p.id.toString().includes(searchTerm)
            );
        }
        
        // Apply date filter
        const dateRange = dateFilter ? dateFilter.value : 'all';
        if (dateRange !== 'all') {
            const now = new Date();
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            
            filteredPickups = filteredPickups.filter(p => {
                const pickupDate = new Date(p.pickupDate);
                if (dateRange === 'today') {
                    return pickupDate >= today;
                } else if (dateRange === 'week') {
                    const weekAgo = new Date(today);
                    weekAgo.setDate(weekAgo.getDate() - 7);
                    return pickupDate >= weekAgo;
                } else if (dateRange === 'month') {
                    const monthAgo = new Date(today);
                    monthAgo.setMonth(monthAgo.getMonth() - 1);
                    return pickupDate >= monthAgo;
                }
                return true;
            });
        }
        
        const pickupsList = document.getElementById('pickupsList');
        if (filteredPickups.length > 0) {
            pickupsList.innerHTML = `
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Date & Time</th>
                                <th>Waste Type</th>
                                <th>Quantity</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filteredPickups.map(pickup => `
                                <tr>
                                    <td>#${pickup.id}</td>
                                    <td><strong>${escapeHtml(pickup.userName)}</strong></td>
                                    <td>${formatDate(pickup.pickupDate)}<br><small>${pickup.pickupTime}</small></td>
                                    <td><span class="waste-type-badge ${pickup.wasteType}">${pickup.wasteType}</span></td>
                                    <td>${pickup.quantity} kg</td>
                                    <td title="${escapeHtml(pickup.address)}">${truncateText(pickup.address, 30)}</td>
                                    <td><span class="status-badge status-${pickup.status}">${pickup.status}</span></td>
                                    <td>
                                        <button class="action-btn view-btn" onclick="viewPickupDetails(${pickup.id})">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn edit-btn" onclick="updatePickupStatus(${pickup.id})">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        } else {
            pickupsList.innerHTML = '<div class="empty-state"><i class="fas fa-truck"></i><p>No pickups found</p></div>';
        }
        
        // Update summary
        updatePickupSummary(filteredPickups);
    }
    
    if (statusFilter) statusFilter.addEventListener('change', renderPickups);
    if (searchInput) searchInput.addEventListener('input', debounce(renderPickups, 300));
    if (dateFilter) dateFilter.addEventListener('change', renderPickups);
    
    renderPickups();
}

function updatePickupSummary(pickups) {
    const total = pickups.length;
    const pending = pickups.filter(p => p.status === 'pending').length;
    const assigned = pickups.filter(p => p.status === 'assigned').length;
    const completed = pickups.filter(p => p.status === 'completed').length;
    const totalWaste = pickups.reduce((sum, p) => sum + p.quantity, 0);
    
    const summaryEl = document.getElementById('pickupSummary');
    if (summaryEl) {
        summaryEl.innerHTML = `
            <div class="summary-card">
                <span class="summary-label">Total Pickups</span>
                <span class="summary-value">${total}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Pending</span>
                <span class="summary-value pending">${pending}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Assigned</span>
                <span class="summary-value assigned">${assigned}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Completed</span>
                <span class="summary-value completed">${completed}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Total Waste</span>
                <span class="summary-value">${totalWaste} kg</span>
            </div>
        `;
    }
}

function loadAllIssues() {
    let issues = Storage.getIssues();
    const priorityFilter = document.getElementById('priorityFilter');
    const statusFilter = document.getElementById('statusFilter');
    const searchInput = document.getElementById('searchIssue');
    
    function renderIssues() {
        let filteredIssues = [...issues];
        
        // Apply priority filter
        const priority = priorityFilter ? priorityFilter.value : 'all';
        if (priority !== 'all') {
            filteredIssues = filteredIssues.filter(i => i.priority === priority);
        }
        
        // Apply status filter
        const status = statusFilter ? statusFilter.value : 'all';
        if (status !== 'all') {
            filteredIssues = filteredIssues.filter(i => i.status === status);
        }
        
        // Apply search
        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        if (searchTerm) {
            filteredIssues = filteredIssues.filter(i => 
                i.userName.toLowerCase().includes(searchTerm) || 
                i.description.toLowerCase().includes(searchTerm) ||
                i.issueType.toLowerCase().includes(searchTerm)
            );
        }
        
        const issuesList = document.getElementById('issuesList');
        if (filteredIssues.length > 0) {
            issuesList.innerHTML = `
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Type</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filteredIssues.map(issue => `
                                <tr>
                                    <td>#${issue.id}</td>
                                    <td><strong>${escapeHtml(issue.userName)}</strong></td>
                                    <td>${escapeHtml(issue.issueType)}</td>
                                    <td><span class="priority-badge priority-${issue.priority}">${issue.priority}</span></td>
                                    <td><span class="status-badge status-${issue.status}">${issue.status}</span></td>
                                    <td>${formatDate(issue.createdAt)}</td>
                                    <td>
                                        <button class="action-btn view-btn" onclick="viewIssueDetails(${issue.id})">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn edit-btn" onclick="respondToIssue(${issue.id})">
                                            <i class="fas fa-reply"></i>
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        } else {
            issuesList.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>No issues found</p></div>';
        }
        
        updateIssueSummary(filteredIssues);
    }
    
    if (priorityFilter) priorityFilter.addEventListener('change', renderIssues);
    if (statusFilter) statusFilter.addEventListener('change', renderIssues);
    if (searchInput) searchInput.addEventListener('input', debounce(renderIssues, 300));
    
    renderIssues();
}

function updateIssueSummary(issues) {
    const total = issues.length;
    const open = issues.filter(i => i.status === 'open').length;
    const inProgress = issues.filter(i => i.status === 'in-progress').length;
    const resolved = issues.filter(i => i.status === 'resolved').length;
    
    const summaryEl = document.getElementById('issueSummary');
    if (summaryEl) {
        summaryEl.innerHTML = `
            <div class="summary-card">
                <span class="summary-label">Total Issues</span>
                <span class="summary-value">${total}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Open</span>
                <span class="summary-value open">${open}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">In Progress</span>
                <span class="summary-value in-progress">${inProgress}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Resolved</span>
                <span class="summary-value resolved">${resolved}</span>
            </div>
        `;
    }
}

function loadAllUsers() {
    let users = Storage.getUsers();
    const searchInput = document.getElementById('searchUser');
    const roleFilter = document.getElementById('roleFilter');
    
    function renderUsers() {
        let filteredUsers = [...users];
        
        // Apply role filter
        const role = roleFilter ? roleFilter.value : 'all';
        if (role !== 'all') {
            filteredUsers = filteredUsers.filter(u => u.role === role);
        }
        
        // Apply search
        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        if (searchTerm) {
            filteredUsers = filteredUsers.filter(u => 
                u.fullname.toLowerCase().includes(searchTerm) || 
                u.email.toLowerCase().includes(searchTerm)
            );
        }
        
        const usersList = document.getElementById('usersList');
        if (filteredUsers.length > 0) {
            usersList.innerHTML = `
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Points</th>
                                <th>Pickups</th>
                                <th>CO₂ Saved</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filteredUsers.map(user => `
                                <tr>
                                    <td>#${user.id}</td>
                                    <td><strong>${escapeHtml(user.fullname)}</strong></td>
                                    <td>${escapeHtml(user.email)}</td>
                                    <td><span class="role-badge role-${user.role}">${user.role}</span></td>
                                    <td>${user.points || 0}</td>
                                    <td>${user.totalPickups || 0}</td>
                                    <td>${user.co2Saved || 0} kg</td>
                                    <td>
                                        <span class="status-badge ${user.isActive !== false ? 'status-active' : 'status-inactive'}">
                                            ${user.isActive !== false ? 'Active' : 'Inactive'}
                                        </span>
                                    </td>
                                    <td>
                                        <button class="action-btn edit-btn" onclick="editUser(${user.id})">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn delete-btn" onclick="deleteUser(${user.id})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <button class="action-btn ${user.isActive !== false ? 'warning-btn' : 'success-btn'}" 
                                                onclick="toggleUserStatus(${user.id})">
                                            <i class="fas ${user.isActive !== false ? 'fa-ban' : 'fa-check-circle'}"></i>
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            `;
        } else {
            usersList.innerHTML = '<div class="empty-state"><i class="fas fa-users"></i><p>No users found</p></div>';
        }
        
        updateUserSummary(filteredUsers);
    }
    
    if (searchInput) searchInput.addEventListener('input', debounce(renderUsers, 300));
    if (roleFilter) roleFilter.addEventListener('change', renderUsers);
    
    renderUsers();
    
    // Setup add user button
    const addUserBtn = document.getElementById('addUserBtn');
    if (addUserBtn) {
        addUserBtn.addEventListener('click', () => showUserModal());
    }
}

function updateUserSummary(users) {
    const total = users.length;
    const admins = users.filter(u => u.role === 'admin').length;
    const regularUsers = users.filter(u => u.role === 'user').length;
    const activeUsers = users.filter(u => u.isActive !== false).length;
    
    const summaryEl = document.getElementById('userSummary');
    if (summaryEl) {
        summaryEl.innerHTML = `
            <div class="summary-card">
                <span class="summary-label">Total Users</span>
                <span class="summary-value">${total}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Admins</span>
                <span class="summary-value">${admins}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Regular Users</span>
                <span class="summary-value">${regularUsers}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Active</span>
                <span class="summary-value">${activeUsers}</span>
            </div>
        `;
    }
}

function toggleUserStatus(userId) {
    const users = Storage.getUsers();
    const userIndex = users.findIndex(u => u.id === userId);
    
    if (userIndex !== -1) {
        users[userIndex].isActive = users[userIndex].isActive === false ? true : false;
        localStorage.setItem('users', JSON.stringify(users));
        
        const status = users[userIndex].isActive ? 'activated' : 'deactivated';
        showNotification(`User ${status} successfully!`, 'success');
        loadAllUsers();
    }
}

function loadReports() {
    const pickups = Storage.getPickups();
    const users = Storage.getUsers();
    const issues = Storage.getIssues();
    const rewards = Storage.getRedeemedRewards();
    
    // Prepare data for charts
    const wasteCategories = {
        organic: pickups.filter(p => p.wasteType === 'organic').length,
        recyclable: pickups.filter(p => p.wasteType === 'recyclable').length,
        hazardous: pickups.filter(p => p.wasteType === 'hazardous').length,
        mixed: pickups.filter(p => p.wasteType === 'mixed').length
    };
    
    // Pickups by month (last 12 months)
    const months = [];
    const monthlyPickups = [];
    const monthlyUsers = [];
    
    for (let i = 11; i >= 0; i--) {
        const date = new Date();
        date.setMonth(date.getMonth() - i);
        months.push(date.toLocaleString('default', { month: 'short' }));
        
        monthlyPickups.push(pickups.filter(p => {
            const pDate = new Date(p.createdAt);
            return pDate.getMonth() === date.getMonth() && pDate.getFullYear() === date.getFullYear();
        }).length);
        
        monthlyUsers.push(users.filter(u => {
            const uDate = new Date(u.createdAt);
            return uDate.getMonth() === date.getMonth() && uDate.getFullYear() === date.getFullYear();
        }).length);
    }
    
    // Issues by priority
    const issuesByPriority = {
        low: issues.filter(i => i.priority === 'low').length,
        medium: issues.filter(i => i.priority === 'medium').length,
        high: issues.filter(i => i.priority === 'high').length,
        urgent: issues.filter(i => i.priority === 'urgent').length
    };
    
    // Create charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        // Pickups trend chart
        new Chart(document.getElementById('pickupsTrendChart'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Pickups',
                    data: monthlyPickups,
                    borderColor: '#2ecc71',
                    backgroundColor: 'rgba(46, 204, 113, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    title: { display: true, text: 'Pickups Trend (Last 12 Months)' }
                }
            }
        });
        
        // User growth chart
        new Chart(document.getElementById('userGrowthChart'), {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: 'New Users',
                    data: monthlyUsers,
                    backgroundColor: '#3498db',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    title: { display: true, text: 'User Growth (Last 12 Months)' }
                }
            }
        });
        
        // Waste distribution chart
        new Chart(document.getElementById('wasteDistributionChart'), {
            type: 'doughnut',
            data: {
                labels: ['Organic', 'Recyclable', 'Hazardous', 'Mixed'],
                datasets: [{
                    data: Object.values(wasteCategories),
                    backgroundColor: ['#27ae60', '#3498db', '#e74c3c', '#f39c12'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    title: { display: true, text: 'Waste by Category' }
                }
            }
        });
        
        // Issues by priority chart
        new Chart(document.getElementById('issuesPriorityChart'), {
            type: 'pie',
            data: {
                labels: ['Low', 'Medium', 'High', 'Urgent'],
                datasets: [{
                    data: Object.values(issuesByPriority),
                    backgroundColor: ['#2ecc71', '#f39c12', '#e67e22', '#e74c3c']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    title: { display: true, text: 'Issues by Priority' }
                }
            }
        });
        
        // Resolution rate chart
        const resolvedIssues = issues.filter(i => i.status === 'resolved').length;
        const openIssues = issues.length - resolvedIssues;
        
        new Chart(document.getElementById('resolutionRateChart'), {
            type: 'doughnut',
            data: {
                labels: ['Resolved', 'Open'],
                datasets: [{
                    data: [resolvedIssues, openIssues],
                    backgroundColor: ['#2ecc71', '#e74c3c']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    title: { display: true, text: 'Issue Resolution Rate' }
                }
            }
        });
    }
    
    // Export functionality
    const exportBtn = document.getElementById('exportCSVBtn');
    if (exportBtn) {
        exportBtn.addEventListener('click', () => exportFullReport(pickups, users, issues, rewards));
    }
    
    const generateReportBtn = document.getElementById('generateReportBtn');
    if (generateReportBtn) {
        generateReportBtn.addEventListener('click', () => generateCustomReport());
    }
}

function exportFullReport(pickups, users, issues, rewards) {
    const reportData = {
        pickups: pickups.map(p => ({
            'ID': p.id,
            'User': p.userName,
            'Date': p.pickupDate,
            'Time': p.pickupTime,
            'Waste Type': p.wasteType,
            'Quantity (kg)': p.quantity,
            'Address': p.address,
            'Status': p.status,
            'Created': new Date(p.createdAt).toLocaleString()
        })),
        users: users.map(u => ({
            'ID': u.id,
            'Name': u.fullname,
            'Email': u.email,
            'Role': u.role,
            'Points': u.points || 0,
            'Pickups': u.totalPickups || 0,
            'CO₂ Saved (kg)': u.co2Saved || 0,
            'Joined': new Date(u.createdAt).toLocaleDateString()
        })),
        issues: issues.map(i => ({
            'ID': i.id,
            'User': i.userName,
            'Type': i.issueType,
            'Description': i.description,
            'Priority': i.priority,
            'Status': i.status,
            'Reported': new Date(i.createdAt).toLocaleString(),
            'Admin Response': i.adminResponse || 'Pending'
        })),
        rewards: rewards.map(r => ({
            'ID': r.id,
            'User ID': r.userId,
            'Reward': r.rewardName,
            'Points Cost': r.pointsCost,
            'Redeemed': new Date(r.redeemedAt).toLocaleString()
        }))
    };
    
    // Create CSV content
    let csv = "=== PICKUPS REPORT ===\n";
    csv += convertToCSV(reportData.pickups);
    csv += "\n=== USERS REPORT ===\n";
    csv += convertToCSV(reportData.users);
    csv += "\n=== ISSUES REPORT ===\n";
    csv += convertToCSV(reportData.issues);
    csv += "\n=== REWARDS REPORT ===\n";
    csv += convertToCSV(reportData.rewards);
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `wasteseg_full_report_${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    URL.revokeObjectURL(url);
    
    showNotification('Report exported successfully!', 'success');
}

function generateCustomReport() {
    const startDate = document.getElementById('startDate')?.value;
    const endDate = document.getElementById('endDate')?.value;
    
    if (!startDate || !endDate) {
        showNotification('Please select both start and end dates', 'error');
        return;
    }
    
    const pickups = Storage.getPickups();
    const filteredPickups = pickups.filter(p => {
        const pDate = new Date(p.pickupDate);
        return pDate >= new Date(startDate) && pDate <= new Date(endDate);
    });
    
    const totalWaste = filteredPickups.reduce((sum, p) => sum + p.quantity, 0);
    const totalCO2 = totalWaste * 0.5;
    const completedPickups = filteredPickups.filter(p => p.status === 'completed').length;
    
    const reportHTML = `
        <div class="custom-report">
            <h3>Custom Report (${formatDate(startDate)} - ${formatDate(endDate)})</h3>
            <div class="report-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Pickups:</span>
                    <span class="stat-value">${filteredPickups.length}</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Completed Pickups:</span>
                    <span class="stat-value">${completedPickups}</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Total Waste Collected:</span>
                    <span class="stat-value">${totalWaste} kg</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">CO₂ Saved:</span>
                    <span class="stat-value">${totalCO2} kg</span>
                </div>
            </div>
        </div>
    `;
    
    const reportContainer = document.getElementById('customReportContainer');
    if (reportContainer) {
        reportContainer.innerHTML = reportHTML;
    }
    
    showNotification('Custom report generated!', 'success');
}

function setupDateRangePickers() {
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    
    if (startDate && endDate) {
        const today = new Date().toISOString().split('T')[0];
        const weekAgo = new Date();
        weekAgo.setDate(weekAgo.getDate() - 7);
        
        startDate.value = weekAgo.toISOString().split('T')[0];
        endDate.value = today;
        
        startDate.max = today;
        endDate.max = today;
    }
}

// Enhanced modal functions
function viewPickupDetails(pickupId) {
    const pickups = Storage.getPickups();
    const pickup = pickups.find(p => p.id === pickupId);
    
    if (pickup) {
        const modalContent = `
            <div class="detail-modal">
                <h3><i class="fas fa-truck"></i> Pickup Details</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Pickup ID:</label>
                        <span>#${pickup.id}</span>
                    </div>
                    <div class="detail-item">
                        <label>User:</label>
                        <span>${escapeHtml(pickup.userName)}</span>
                    </div>
                    <div class="detail-item">
                        <label>Date:</label>
                        <span>${formatDate(pickup.pickupDate)}</span>
                    </div>
                    <div class="detail-item">
                        <label>Time:</label>
                        <span>${pickup.pickupTime}</span>
                    </div>
                    <div class="detail-item">
                        <label>Waste Type:</label>
                        <span>${pickup.wasteType}</span>
                    </div>
                    <div class="detail-item">
                        <label>Quantity:</label>
                        <span>${pickup.quantity} kg</span>
                    </div>
                    <div class="detail-item">
                        <label>Address:</label>
                        <span>${escapeHtml(pickup.address)}</span>
                    </div>
                    <div class="detail-item">
                        <label>Status:</label>
                        <span class="status-badge status-${pickup.status}">${pickup.status}</span>
                    </div>
                    ${pickup.specialInstructions ? `
                        <div class="detail-item full-width">
                            <label>Special Instructions:</label>
                            <span>${escapeHtml(pickup.specialInstructions)}</span>
                        </div>
                    ` : ''}
                    <div class="detail-item">
                        <label>Created:</label>
                        <span>${new Date(pickup.createdAt).toLocaleString()}</span>
                    </div>
                </div>
            </div>
        `;
        
        showModal('Pickup Details', modalContent);
    }
}

function viewIssueDetails(issueId) {
    const issues = Storage.getIssues();
    const issue = issues.find(i => i.id === issueId);
    
    if (issue) {
        const modalContent = `
            <div class="detail-modal">
                <h3><i class="fas fa-exclamation-triangle"></i> Issue Details</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Issue ID:</label>
                        <span>#${issue.id}</span>
                    </div>
                    <div class="detail-item">
                        <label>User:</label>
                        <span>${escapeHtml(issue.userName)}</span>
                    </div>
                    <div class="detail-item">
                        <label>Type:</label>
                        <span>${issue.issueType}</span>
                    </div>
                    <div class="detail-item">
                        <label>Priority:</label>
                        <span class="priority-badge priority-${issue.priority}">${issue.priority}</span>
                    </div>
                    <div class="detail-item">
                        <label>Status:</label>
                        <span class="status-badge status-${issue.status}">${issue.status}</span>
                    </div>
                    <div class="detail-item full-width">
                        <label>Description:</label>
                        <p>${escapeHtml(issue.description)}</p>
                    </div>
                    ${issue.adminResponse ? `
                        <div class="detail-item full-width">
                            <label>Admin Response:</label>
                            <p>${escapeHtml(issue.adminResponse)}</p>
                        </div>
                    ` : ''}
                    <div class="detail-item">
                        <label>Reported:</label>
                        <span>${new Date(issue.createdAt).toLocaleString()}</span>
                    </div>
                </div>
            </div>
        `;
        
        showModal('Issue Details', modalContent);
    }
}

function updatePickupStatus(pickupId) {
    const modal = document.getElementById('updateStatusModal');
    const newStatus = document.getElementById('newStatus');
    const updateBtn = document.getElementById('updateStatusBtn');
    
    // Load current status
    const pickups = Storage.getPickups();
    const pickup = pickups.find(p => p.id === pickupId);
    if (pickup && newStatus) {
        newStatus.value = pickup.status;
    }
    
    modal.style.display = 'block';
    
    const closeModal = () => modal.style.display = 'none';
    const closeBtn = document.querySelector('#updateStatusModal .close');
    if (closeBtn) closeBtn.onclick = closeModal;
    
    if (updateBtn) {
        updateBtn.onclick = () => {
            const newStatusValue = newStatus.value;
            const index = pickups.findIndex(p => p.id === pickupId);
            
            if (index !== -1) {
                pickups[index].status = newStatusValue;
                localStorage.setItem('pickups', JSON.stringify(pickups));
                
                // If completed, update user points
                if (newStatusValue === 'completed') {
                    const user = Storage.getUserById(pickups[index].userId);
                    if (user) {
                        const pointsEarned = Math.floor(pickups[index].quantity * 10);
                        user.points = (user.points || 0) + pointsEarned;
                        user.totalPickups = (user.totalPickups || 0) + 1;
                        user.co2Saved = (user.co2Saved || 0) + (pickups[index].quantity * 0.5);
                        Storage.updateUser(user);
                        showNotification(`User earned ${pointsEarned} points!`, 'success');
                    }
                }
                
                showNotification('Pickup status updated successfully!', 'success');
                closeModal();
                loadAllPickups();
                if (window.location.pathname.includes('dashboard.html')) {
                    loadAdminDashboard();
                }
            }
        };
    }
}

function respondToIssue(issueId) {
    const modal = document.getElementById('issueResponseModal');
    const responseText = document.getElementById('adminResponse');
    const issueStatus = document.getElementById('issueStatus');
    const submitBtn = document.getElementById('submitResponseBtn');
    
    // Load existing response if any
    const issues = Storage.getIssues();
    const issue = issues.find(i => i.id === issueId);
    if (issue) {
        if (responseText) responseText.value = issue.adminResponse || '';
        if (issueStatus) issueStatus.value = issue.status;
    }
    
    modal.style.display = 'block';
    
    const closeModal = () => modal.style.display = 'none';
    const closeBtn = document.querySelector('#issueResponseModal .close');
    if (closeBtn) closeBtn.onclick = closeModal;
    
    if (submitBtn) {
        submitBtn.onclick = () => {
            const index = issues.findIndex(i => i.id === issueId);
            
            if (index !== -1) {
                issues[index].adminResponse = responseText.value;
                issues[index].status = issueStatus.value;
                localStorage.setItem('issues', JSON.stringify(issues));
                
                showNotification('Response submitted successfully!', 'success');
                closeModal();
                loadAllIssues();
                if (window.location.pathname.includes('dashboard.html')) {
                    loadAdminDashboard();
                }
            }
        };
    }
}

function editUser(userId) {
    const users = Storage.getUsers();
    const user = users.find(u => u.id === userId);
    
    if (user) {
        document.getElementById('userModalTitle').textContent = 'Edit User';
        document.getElementById('editUserId').value = user.id;
        document.getElementById('userFullname').value = user.fullname;
        document.getElementById('userEmail').value = user.email;
        document.getElementById('userRole').value = user.role;
        document.getElementById('userPoints').value = user.points || 0;
        document.getElementById('userPassword').placeholder = 'Leave blank to keep current password';
        document.getElementById('userPassword').value = '';
        
        const modal = document.getElementById('userModal');
        modal.style.display = 'block';
    }
}

function deleteUser(userId) {
    if (confirm('⚠️ Are you sure you want to delete this user? This action cannot be undone and will delete all associated data.')) {
        // Also delete user's pickups, issues, and rewards
        let pickups = Storage.getPickups();
        pickups = pickups.filter(p => p.userId !== userId);
        localStorage.setItem('pickups', JSON.stringify(pickups));
        
        let issues = Storage.getIssues();
        issues = issues.filter(i => i.userId !== userId);
        localStorage.setItem('issues', JSON.stringify(issues));
        
        let rewards = Storage.getRedeemedRewards();
        rewards = rewards.filter(r => r.userId !== userId);
        localStorage.setItem('redeemedRewards', JSON.stringify(rewards));
        
        Storage.deleteUser(userId);
        showNotification('User deleted successfully!', 'success');
        loadAllUsers();
        if (window.location.pathname.includes('dashboard.html')) {
            loadAdminDashboard();
        }
    }
}

function showUserModal() {
    document.getElementById('userModalTitle').textContent = 'Add New User';
    document.getElementById('editUserId').value = '';
    document.getElementById('userFullname').value = '';
    document.getElementById('userEmail').value = '';
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').placeholder = 'Password (required)';
    document.getElementById('userRole').value = 'user';
    document.getElementById('userPoints').value = 0;
    
    const modal = document.getElementById('userModal');
    modal.style.display = 'block';
    
    const saveBtn = document.getElementById('saveUserBtn');
    if (saveBtn) {
        saveBtn.onclick = saveUser;
    }
}

function saveUser() {
    const userId = document.getElementById('editUserId').value;
    const fullname = document.getElementById('userFullname').value.trim();
    const email = document.getElementById('userEmail').value.trim();
    const password = document.getElementById('userPassword').value;
    const role = document.getElementById('userRole').value;
    const points = parseInt(document.getElementById('userPoints')?.value || 0);
    
    if (!fullname || !email) {
        showNotification('Please fill in all required fields!', 'error');
        return;
    }
    
    if (!validateEmail(email)) {
        showNotification('Please enter a valid email address!', 'error');
        return;
    }
    
    const users = Storage.getUsers();
    
    if (userId) {
        // Update existing user
        const index = users.findIndex(u => u.id === parseInt(userId));
        if (index !== -1) {
            users[index].fullname = fullname;
            users[index].email = email;
            users[index].role = role;
            users[index].points = points;
            if (password) {
                if (password.length < 6) {
                    showNotification('Password must be at least 6 characters!', 'error');
                    return;
                }
                users[index].password = password;
            }
            localStorage.setItem('users', JSON.stringify(users));
            showNotification('User updated successfully!', 'success');
        }
    } else {
        // Create new user
        if (!password) {
            showNotification('Password is required for new users!', 'error');
            return;
        }
        
        if (password.length < 6) {
            showNotification('Password must be at least 6 characters!', 'error');
            return;
        }
        
        // Check if email already exists
        if (users.find(u => u.email === email)) {
            showNotification('Email already registered!', 'error');
            return;
        }
        
        const newUser = {
            id: Date.now(),
            fullname,
            email,
            password,
            role,
            points: points,
            totalPickups: 0,
            co2Saved: 0,
            isActive: true,
            createdAt: new Date().toISOString()
        };
        
        users.push(newUser);
        localStorage.setItem('users', JSON.stringify(users));
        showNotification('User added successfully!', 'success');
    }
    
    document.getElementById('userModal').style.display = 'none';
    loadAllUsers();
    if (window.location.pathname.includes('dashboard.html')) {
        loadAdminDashboard();
    }
}

function showModal(title, content) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content detail-modal-content">
            <span class="close">&times;</span>
            ${content}
        </div>
    `;
    
    document.body.appendChild(modal);
    
    const closeBtn = modal.querySelector('.close');
    closeBtn.onclick = () => modal.remove();
    
    window.onclick = (event) => {
        if (event.target === modal) {
            modal.remove();
        }
    };
}

// Utility functions
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString();
}

function truncateText(text, maxLength) {
    if (!text) return '';
    if (text.length <= maxLength) return text;
    return text.substring(0, maxLength) + '...';
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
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

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : (type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle')}"></i>
        <span>${message}</span>
    `;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        background: ${type === 'success' ? '#2ecc71' : (type === 'error' ? '#e74c3c' : '#3498db')};
        color: white;
        border-radius: 10px;
        z-index: 10000;
        animation: slideInRight 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 500;
        box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

function convertToCSV(data) {
    if (!data || data.length === 0) return "No data\n";
    
    const headers = Object.keys(data[0]);
    const rows = data.map(obj => headers.map(header => {
        let value = obj[header];
        if (typeof value === 'string' && (value.includes(',') || value.includes('"'))) {
            value = `"${value.replace(/"/g, '""')}"`;
        }
        return value;
    }).join(','));
    return headers.join(',') + '\n' + rows.join('\n') + '\n';
}

// Add CSS animations if not present
if (!document.querySelector('#admin-styles')) {
    const style = document.createElement('style');
    style.id = 'admin-styles';
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        .table-responsive {
            overflow-x: auto;
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        .admin-table th,
        .admin-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .admin-table th {
            background: #f5fbf5;
            font-weight: 600;
            color: #2d3e2d;
        }
        .admin-table tr:hover {
            background: #f9f9f9;
        }
        .status-badge, .priority-badge, .role-badge, .waste-type-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .status-pending, .status-open { background: #fff3cd; color: #856404; }
        .status-assigned, .status-in-progress { background: #cce5ff; color: #004085; }
        .status-completed, .status-resolved { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .priority-low { background: #d4edda; color: #155724; }
        .priority-medium { background: #fff3cd; color: #856404; }
        .priority-high { background: #ffe5cc; color: #e67e22; }
        .priority-urgent { background: #f8d7da; color: #c0392b; }
        .role-admin { background: #e74c3c; color: white; }
        .role-user { background: #3498db; color: white; }
        .waste-type-organic { background: #27ae60; color: white; }
        .waste-type-recyclable { background: #3498db; color: white; }
        .waste-type-hazardous { background: #e74c3c; color: white; }
        .waste-type-mixed { background: #f39c12; color: white; }
        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px 8px;
            margin: 0 2px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .view-btn { color: #3498db; }
        .view-btn:hover { background: #ebf5ff; }
        .edit-btn { color: #f39c12; }
        .edit-btn:hover { background: #fff8e7; }
        .delete-btn { color: #e74c3c; }
        .delete-btn:hover { background: #fef0ef; }
        .summary-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .summary-label {
            display: block;
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 5px;
        }
        .summary-value {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
            color: #2d3e2d;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        .detail-item.full-width {
            grid-column: span 2;
        }
        .detail-item label {
            font-weight: 600;
            color: #666;
            display: block;
            margin-bottom: 5px;
        }
        .custom-report {
            background: #f5fbf5;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .report-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
    `;
    document.head.appendChild(style);
}