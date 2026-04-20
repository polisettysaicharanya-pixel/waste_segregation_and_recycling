// Storage management for the application

// Initialize default data if not exists
function initializeData() {
    // Initialize users if not exists
    if (!localStorage.getItem('users')) {
        const defaultUsers = [
            {
                id: 1,
                fullname: 'Admin User',
                email: 'admin@wasteseg.com',
                password: 'admin123',
                role: 'admin',
                points: 0,
                totalPickups: 0,
                co2Saved: 0,
                createdAt: new Date().toISOString()
            },
            {
                id: 2,
                fullname: 'John Doe',
                email: 'john@example.com',
                password: 'user123',
                role: 'user',
                points: 250,
                totalPickups: 5,
                co2Saved: 25,
                createdAt: new Date().toISOString()
            },
            {
                id: 3,
                fullname: 'Jane Smith',
                email: 'jane@example.com',
                password: 'user123',
                role: 'user',
                points: 180,
                totalPickups: 3,
                co2Saved: 15,
                createdAt: new Date().toISOString()
            }
        ];
        localStorage.setItem('users', JSON.stringify(defaultUsers));
    }
    
    // Initialize pickups if not exists with sample data
    if (!localStorage.getItem('pickups')) {
        const defaultPickups = [
            {
                id: 1001,
                userId: 2,
                userName: 'John Doe',
                pickupDate: '2024-03-15',
                pickupTime: '09:00-11:00',
                wasteType: 'organic',
                quantity: 5,
                address: '123 Main St, Cityville',
                specialInstructions: 'Leave at back door',
                status: 'completed',
                createdAt: '2024-03-10T10:00:00.000Z'
            },
            {
                id: 1002,
                userId: 2,
                userName: 'John Doe',
                pickupDate: new Date().toISOString().split('T')[0],
                pickupTime: '14:00-16:00',
                wasteType: 'recyclable',
                quantity: 3,
                address: '123 Main St, Cityville',
                specialInstructions: '',
                status: 'pending',
                createdAt: new Date().toISOString()
            }
        ];
        localStorage.setItem('pickups', JSON.stringify(defaultPickups));
    }
    
    // Initialize issues if not exists with sample data
    if (!localStorage.getItem('issues')) {
        const defaultIssues = [
            {
                id: 2001,
                userId: 2,
                userName: 'John Doe',
                issueType: 'missed-pickup',
                description: 'The pickup was scheduled for March 15 but no one showed up.',
                priority: 'high',
                status: 'resolved',
                adminResponse: 'We apologize for the inconvenience. Your pickup has been rescheduled.',
                createdAt: '2024-03-15T16:00:00.000Z'
            }
        ];
        localStorage.setItem('issues', JSON.stringify(defaultIssues));
    }
    
    // Initialize redeemed rewards if not exists
    if (!localStorage.getItem('redeemedRewards')) {
        const defaultRewards = [
            {
                id: 3001,
                userId: 2,
                rewardType: 'tree',
                rewardName: 'Tree Plantation',
                pointsCost: 500,
                redeemedAt: '2024-03-01T12:00:00.000Z'
            }
        ];
        localStorage.setItem('redeemedRewards', JSON.stringify(defaultRewards));
    }
    
    // Initialize contact messages if not exists
    if (!localStorage.getItem('contactMessages')) {
        localStorage.setItem('contactMessages', JSON.stringify([]));
    }
    
    // Initialize rewards catalog if not exists
    if (!localStorage.getItem('rewardsCatalog')) {
        const rewardsCatalog = [
            {
                id: 'tree',
                name: 'Tree Plantation',
                description: 'Plant a tree in your name and help fight climate change',
                pointsCost: 500,
                icon: 'fas fa-tree',
                category: 'environmental',
                available: true
            },
            {
                id: 'bag',
                name: 'Eco-friendly Bag',
                description: 'Reusable shopping bag made from recycled materials',
                pointsCost: 1000,
                icon: 'fas fa-shopping-bag',
                category: 'merchandise',
                available: true
            },
            {
                id: 'bottle',
                name: 'Water Bottle',
                description: 'Stainless steel water bottle - BPA free',
                pointsCost: 1500,
                icon: 'fas fa-tint',
                category: 'merchandise',
                available: true
            },
            {
                id: 'voucher',
                name: 'Gift Voucher',
                description: '$10 gift voucher for partner stores',
                pointsCost: 2000,
                icon: 'fas fa-gift-card',
                category: 'voucher',
                available: true
            },
            {
                id: 'compost',
                name: 'Compost Bin',
                description: 'Home composting kit for organic waste',
                pointsCost: 2500,
                icon: 'fas fa-seedling',
                category: 'home',
                available: true
            },
            {
                id: 'workshop',
                name: 'Sustainability Workshop',
                description: 'Free entry to online sustainability workshop',
                pointsCost: 3000,
                icon: 'fas fa-chalkboard-user',
                category: 'education',
                available: true
            }
        ];
        localStorage.setItem('rewardsCatalog', JSON.stringify(rewardsCatalog));
    }
    
    // Initialize site settings if not exists
    if (!localStorage.getItem('siteSettings')) {
        const siteSettings = {
            siteName: 'WasteSeg',
            contactEmail: 'support@wasteseg.com',
            contactPhone: '+1 234 567 8900',
            address: '123 Green Street, Eco City, 12345',
            operatingHours: {
                weekday: '9:00 AM - 8:00 PM',
                saturday: '10:00 AM - 6:00 PM',
                sunday: '10:00 AM - 4:00 PM'
            },
            pointsPerKg: 10,
            co2PerKg: 0.5
        };
        localStorage.setItem('siteSettings', JSON.stringify(siteSettings));
    }
}

// Call initialization
initializeData();

// Storage helper functions
const Storage = {
    // User functions
    getUsers: () => JSON.parse(localStorage.getItem('users')) || [],
    
    getUserById: (userId) => {
        const users = Storage.getUsers();
        return users.find(u => u.id === userId) || null;
    },
    
    getUserByEmail: (email) => {
        const users = Storage.getUsers();
        return users.find(u => u.email === email) || null;
    },
    
    saveUser: (user) => {
        const users = Storage.getUsers();
        users.push(user);
        localStorage.setItem('users', JSON.stringify(users));
    },
    
    updateUser: (updatedUser) => {
        const users = Storage.getUsers();
        const index = users.findIndex(u => u.id === updatedUser.id);
        if (index !== -1) {
            users[index] = updatedUser;
            localStorage.setItem('users', JSON.stringify(users));
            // Update current user if it's the same
            const currentUser = Storage.getCurrentUser();
            if (currentUser && currentUser.id === updatedUser.id) {
                Storage.setCurrentUser(updatedUser);
            }
        }
        return index !== -1;
    },
    
    deleteUser: (userId) => {
        let users = Storage.getUsers();
        const filteredUsers = users.filter(u => u.id !== userId);
        localStorage.setItem('users', JSON.stringify(filteredUsers));
        return filteredUsers.length !== users.length;
    },
    
    getUserStats: (userId) => {
        const pickups = Storage.getPickups();
        const userPickups = pickups.filter(p => p.userId === userId);
        const completedPickups = userPickups.filter(p => p.status === 'completed');
        
        return {
            totalPickups: userPickups.length,
            completedPickups: completedPickups.length,
            totalWasteCollected: userPickups.reduce((sum, p) => sum + p.quantity, 0),
            totalPoints: Storage.getUserById(userId)?.points || 0,
            totalCO2Saved: Storage.getUserById(userId)?.co2Saved || 0
        };
    },
    
    // Pickup functions
    getPickups: () => JSON.parse(localStorage.getItem('pickups')) || [],
    
    getPickupById: (pickupId) => {
        const pickups = Storage.getPickups();
        return pickups.find(p => p.id === pickupId) || null;
    },
    
    getUserPickups: (userId) => {
        const pickups = Storage.getPickups();
        return pickups.filter(p => p.userId === userId);
    },
    
    getPickupsByStatus: (status) => {
        const pickups = Storage.getPickups();
        return pickups.filter(p => p.status === status);
    },
    
    savePickup: (pickup) => {
        const pickups = Storage.getPickups();
        pickups.push(pickup);
        localStorage.setItem('pickups', JSON.stringify(pickups));
        return pickup;
    },
    
    updatePickup: (updatedPickup) => {
        const pickups = Storage.getPickups();
        const index = pickups.findIndex(p => p.id === updatedPickup.id);
        if (index !== -1) {
            pickups[index] = updatedPickup;
            localStorage.setItem('pickups', JSON.stringify(pickups));
            
            // If pickup is completed, update user points
            if (updatedPickup.status === 'completed') {
                const user = Storage.getUserById(updatedPickup.userId);
                if (user) {
                    const pointsEarned = Math.floor(updatedPickup.quantity * 10);
                    user.points = (user.points || 0) + pointsEarned;
                    user.totalPickups = (user.totalPickups || 0) + 1;
                    user.co2Saved = (user.co2Saved || 0) + (updatedPickup.quantity * 0.5);
                    Storage.updateUser(user);
                }
            }
        }
        return index !== -1;
    },
    
    deletePickup: (pickupId) => {
        let pickups = Storage.getPickups();
        const filteredPickups = pickups.filter(p => p.id !== pickupId);
        localStorage.setItem('pickups', JSON.stringify(filteredPickups));
        return filteredPickups.length !== pickups.length;
    },
    
    getPickupStats: () => {
        const pickups = Storage.getPickups();
        return {
            total: pickups.length,
            pending: pickups.filter(p => p.status === 'pending').length,
            assigned: pickups.filter(p => p.status === 'assigned').length,
            completed: pickups.filter(p => p.status === 'completed').length,
            cancelled: pickups.filter(p => p.status === 'cancelled').length,
            totalWaste: pickups.reduce((sum, p) => sum + p.quantity, 0)
        };
    },
    
    // Issue functions
    getIssues: () => JSON.parse(localStorage.getItem('issues')) || [],
    
    getIssueById: (issueId) => {
        const issues = Storage.getIssues();
        return issues.find(i => i.id === issueId) || null;
    },
    
    getUserIssues: (userId) => {
        const issues = Storage.getIssues();
        return issues.filter(i => i.userId === userId);
    },
    
    getIssuesByStatus: (status) => {
        const issues = Storage.getIssues();
        return issues.filter(i => i.status === status);
    },
    
    saveIssue: (issue) => {
        const issues = Storage.getIssues();
        issues.push(issue);
        localStorage.setItem('issues', JSON.stringify(issues));
        return issue;
    },
    
    updateIssue: (updatedIssue) => {
        const issues = Storage.getIssues();
        const index = issues.findIndex(i => i.id === updatedIssue.id);
        if (index !== -1) {
            issues[index] = updatedIssue;
            localStorage.setItem('issues', JSON.stringify(issues));
        }
        return index !== -1;
    },
    
    deleteIssue: (issueId) => {
        let issues = Storage.getIssues();
        const filteredIssues = issues.filter(i => i.id !== issueId);
        localStorage.setItem('issues', JSON.stringify(filteredIssues));
        return filteredIssues.length !== issues.length;
    },
    
    getIssueStats: () => {
        const issues = Storage.getIssues();
        return {
            total: issues.length,
            open: issues.filter(i => i.status === 'open').length,
            inProgress: issues.filter(i => i.status === 'in-progress').length,
            resolved: issues.filter(i => i.status === 'resolved').length,
            byPriority: {
                low: issues.filter(i => i.priority === 'low').length,
                medium: issues.filter(i => i.priority === 'medium').length,
                high: issues.filter(i => i.priority === 'high').length,
                urgent: issues.filter(i => i.priority === 'urgent').length
            }
        };
    },
    
    // Reward functions
    getRewardsCatalog: () => JSON.parse(localStorage.getItem('rewardsCatalog')) || [],
    
    getRewardById: (rewardId) => {
        const rewards = Storage.getRewardsCatalog();
        return rewards.find(r => r.id === rewardId) || null;
    },
    
    getRedeemedRewards: () => JSON.parse(localStorage.getItem('redeemedRewards')) || [],
    
    getUserRedeemedRewards: (userId) => {
        const rewards = Storage.getRedeemedRewards();
        return rewards.filter(r => r.userId === userId);
    },
    
    saveRedeemedReward: (reward) => {
        const rewards = Storage.getRedeemedRewards();
        rewards.push(reward);
        localStorage.setItem('redeemedRewards', JSON.stringify(rewards));
        return reward;
    },
    
    canRedeemReward: (userId, rewardId) => {
        const user = Storage.getUserById(userId);
        const reward = Storage.getRewardById(rewardId);
        if (!user || !reward) return false;
        return (user.points || 0) >= reward.pointsCost;
    },
    
    // Contact Message functions
    getContactMessages: () => JSON.parse(localStorage.getItem('contactMessages')) || [],
    
    saveContactMessage: (message) => {
        const messages = Storage.getContactMessages();
        messages.push(message);
        localStorage.setItem('contactMessages', JSON.stringify(messages));
        return message;
    },
    
    updateContactMessage: (updatedMessage) => {
        const messages = Storage.getContactMessages();
        const index = messages.findIndex(m => m.id === updatedMessage.id);
        if (index !== -1) {
            messages[index] = updatedMessage;
            localStorage.setItem('contactMessages', JSON.stringify(messages));
        }
        return index !== -1;
    },
    
    getUserContactMessages: (userId) => {
        const messages = Storage.getContactMessages();
        return messages.filter(m => m.userId === userId);
    },
    
    // Site Settings
    getSiteSettings: () => JSON.parse(localStorage.getItem('siteSettings')) || {},
    
    updateSiteSettings: (settings) => {
        const currentSettings = Storage.getSiteSettings();
        const newSettings = { ...currentSettings, ...settings };
        localStorage.setItem('siteSettings', JSON.stringify(newSettings));
        return newSettings;
    },
    
    // Current user
    getCurrentUser: () => JSON.parse(localStorage.getItem('currentUser')),
    
    setCurrentUser: (user) => localStorage.setItem('currentUser', JSON.stringify(user)),
    
    clearCurrentUser: () => localStorage.removeItem('currentUser'),
    
    isLoggedIn: () => {
        const currentUser = Storage.getCurrentUser();
        return currentUser !== null;
    },
    
    isAdmin: () => {
        const currentUser = Storage.getCurrentUser();
        return currentUser && currentUser.role === 'admin';
    },
    
    // Utility functions
    clearAllData: () => {
        localStorage.clear();
        initializeData();
    },
    
    exportData: () => {
        const data = {
            users: Storage.getUsers(),
            pickups: Storage.getPickups(),
            issues: Storage.getIssues(),
            redeemedRewards: Storage.getRedeemedRewards(),
            contactMessages: Storage.getContactMessages(),
            siteSettings: Storage.getSiteSettings(),
            exportDate: new Date().toISOString()
        };
        return JSON.stringify(data, null, 2);
    },
    
    importData: (jsonData) => {
        try {
            const data = JSON.parse(jsonData);
            if (data.users) localStorage.setItem('users', JSON.stringify(data.users));
            if (data.pickups) localStorage.setItem('pickups', JSON.stringify(data.pickups));
            if (data.issues) localStorage.setItem('issues', JSON.stringify(data.issues));
            if (data.redeemedRewards) localStorage.setItem('redeemedRewards', JSON.stringify(data.redeemedRewards));
            if (data.contactMessages) localStorage.setItem('contactMessages', JSON.stringify(data.contactMessages));
            if (data.siteSettings) localStorage.setItem('siteSettings', JSON.stringify(data.siteSettings));
            return true;
        } catch (error) {
            console.error('Import failed:', error);
            return false;
        }
    },
    
    // Dashboard stats
    getDashboardStats: () => {
        const users = Storage.getUsers();
        const pickups = Storage.getPickups();
        const issues = Storage.getIssues();
        const rewards = Storage.getRedeemedRewards();
        
        return {
            totalUsers: users.filter(u => u.role === 'user').length,
            totalAdmins: users.filter(u => u.role === 'admin').length,
            totalPickups: pickups.length,
            pendingPickups: pickups.filter(p => p.status === 'pending').length,
            completedPickups: pickups.filter(p => p.status === 'completed').length,
            totalIssues: issues.length,
            openIssues: issues.filter(i => i.status !== 'resolved').length,
            resolvedIssues: issues.filter(i => i.status === 'resolved').length,
            totalRewardsRedeemed: rewards.length,
            totalPointsRedeemed: rewards.reduce((sum, r) => sum + r.pointsCost, 0),
            totalWasteCollected: pickups.reduce((sum, p) => sum + p.quantity, 0),
            totalCO2Saved: users.reduce((sum, u) => sum + (u.co2Saved || 0), 0)
        };
    }
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = Storage;
}