// User dashboard functionality
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in
    const currentUser = Storage.getCurrentUser();
    if (!currentUser || currentUser.role !== 'user') {
        window.location.href = '../auth/login.html';
        return;
    }
    
    // Update user name in welcome message
    const userNameSpan = document.getElementById('userName');
    if (userNameSpan) {
        userNameSpan.textContent = currentUser.fullname;
    }
    
    // Load dashboard data
    if (window.location.pathname.includes('dashboard.html')) {
        loadDashboardData();
        loadAchievements();
    }
    
    // Load pickups list
    if (window.location.pathname.includes('my-requests.html')) {
        loadUserRequests();
    }
    
    // Load rewards
    if (window.location.pathname.includes('rewards.html')) {
        loadUserRewards();
        loadRedeemedHistory();
    }
    
    // Setup segregation guide modals
    if (window.location.pathname.includes('segregation.html')) {
        setupSegregationModals();
    }
    
    // Setup pickup form
    const pickupForm = document.getElementById('pickupForm');
    if (pickupForm) {
        pickupForm.addEventListener('submit', schedulePickup);
        // Set minimum date to today
        const dateInput = document.getElementById('pickupDate');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
        }
    }
    
    // Setup issue form
    const issueForm = document.getElementById('issueForm');
    if (issueForm) {
        issueForm.addEventListener('submit', reportIssue);
    }
    
    // Setup contact form
    const contactForm = document.getElementById('userContactForm');
    if (contactForm) {
        setupContactForm();
    }
    
    // Setup request tabs
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });
    
    // Setup redeem buttons with confirmation modal
    const redeemBtns = document.querySelectorAll('.redeem-btn');
    redeemBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const rewardName = btn.dataset.name;
            const pointsCost = parseInt(btn.dataset.points);
            const rewardType = btn.dataset.reward;
            showRedeemConfirmation(rewardName, pointsCost, rewardType);
        });
    });
    
    // Setup logout
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', logout);
    }
    
    // Setup live chat if on contact page
    if (window.location.pathname.includes('contact.html')) {
        setupLiveChat();
    }
});

function loadDashboardData() {
    const currentUser = Storage.getCurrentUser();
    const pickups = Storage.getPickups();
    const userPickups = pickups.filter(p => p.userId === currentUser.id);
    
    // Update stats with animation
    animateNumber('totalPickups', userPickups.length);
    animateNumber('totalPoints', currentUser.points || 0);
    animateNumber('co2Saved', currentUser.co2Saved || 0);
    
    const upcomingPickups = userPickups.filter(p => p.status === 'pending' || p.status === 'assigned').length;
    animateNumber('upcomingPickups', upcomingPickups);
    
    // Load recent activity
    const recentActivities = [...userPickups].reverse().slice(0, 5);
    const activityList = document.getElementById('recentActivityList');
    
    if (recentActivities.length > 0) {
        activityList.innerHTML = recentActivities.map(activity => `
            <div class="activity-item">
                <strong><i class="fas fa-trash"></i> ${activity.wasteType.charAt(0).toUpperCase() + activity.wasteType.slice(1)} Waste Pickup</strong>
                <br>
                <i class="fas fa-calendar"></i> Date: ${activity.pickupDate} | <i class="fas fa-clock"></i> Time: ${activity.pickupTime}
                <br>
                <i class="fas fa-weight-hanging"></i> Quantity: ${activity.quantity} kg | 
                <span class="status-badge status-${activity.status}">${activity.status.toUpperCase()}</span>
            </div>
        `).join('');
    } else {
        activityList.innerHTML = '<div class="empty-state"><i class="fas fa-calendar"></i><p>No recent activity. Schedule your first pickup!</p></div>';
    }
}

function animateNumber(elementId, targetValue) {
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

function loadAchievements() {
    const currentUser = Storage.getCurrentUser();
    const pickups = Storage.getPickups();
    const userPickups = pickups.filter(p => p.userId === currentUser.id);
    const totalPickups = userPickups.length;
    const totalPoints = currentUser.points || 0;
    const totalCO2 = currentUser.co2Saved || 0;
    
    const achievements = [
        { name: "First Pickup", icon: "fas fa-truck", requirement: "Complete your first pickup", achieved: totalPickups >= 1 },
        { name: "Eco Warrior", icon: "fas fa-leaf", requirement: "Complete 10 pickups", achieved: totalPickups >= 10 },
        { name: "Points Collector", icon: "fas fa-star", requirement: "Earn 500 points", achieved: totalPoints >= 500 },
        { name: "Recycling Hero", icon: "fas fa-recycle", requirement: "Recycle 50kg of waste", achieved: totalCO2 >= 50 },
        { name: "Green Champion", icon: "fas fa-trophy", requirement: "Complete 25 pickups", achieved: totalPickups >= 25 },
        { name: "Point Master", icon: "fas fa-gem", requirement: "Earn 2000 points", achieved: totalPoints >= 2000 }
    ];
    
    const achievementGrid = document.getElementById('achievementGrid');
    if (achievementGrid) {
        achievementGrid.innerHTML = achievements.map(achievement => `
            <div class="achievement-card ${achievement.achieved ? '' : 'locked'}">
                <i class="${achievement.icon}"></i>
                <h4>${achievement.name}</h4>
                <p>${achievement.requirement}</p>
                ${achievement.achieved ? '<small style="color: #2ecc71;">✓ Achieved</small>' : '<small style="color: #999;">🔒 Locked</small>'}
            </div>
        `).join('');
    }
}

function schedulePickup(e) {
    e.preventDefault();
    
    const currentUser = Storage.getCurrentUser();
    const pickupDate = document.getElementById('pickupDate').value;
    const pickupTime = document.getElementById('pickupTime').value;
    const wasteType = document.getElementById('wasteType').value;
    const quantity = parseFloat(document.getElementById('wasteQuantity').value);
    const address = document.getElementById('address').value;
    const specialInstructions = document.getElementById('specialInstructions').value;
    
    // Validation
    if (!pickupDate || !pickupTime || !wasteType || !quantity || !address) {
        alert('Please fill in all required fields');
        return;
    }
    
    if (quantity <= 0) {
        alert('Please enter a valid quantity greater than 0');
        return;
    }
    
    const newPickup = {
        id: Date.now(),
        userId: currentUser.id,
        userName: currentUser.fullname,
        pickupDate,
        pickupTime,
        wasteType,
        quantity: quantity,
        address,
        specialInstructions: specialInstructions || '',
        status: 'pending',
        createdAt: new Date().toISOString()
    };
    
    Storage.savePickup(newPickup);
    
    // Calculate and add points
    const pointsEarned = Math.floor(quantity * 10);
    currentUser.points = (currentUser.points || 0) + pointsEarned;
    currentUser.totalPickups = (currentUser.totalPickups || 0) + 1;
    currentUser.co2Saved = (currentUser.co2Saved || 0) + (quantity * 0.5);
    Storage.updateUser(currentUser);
    
    alert(`✅ Pickup scheduled successfully!\n\nYou earned ${pointsEarned} points for this pickup!`);
    e.target.reset();
    
    // Redirect to my requests page after short delay
    setTimeout(() => {
        window.location.href = 'my-requests.html';
    }, 1500);
}

function reportIssue(e) {
    e.preventDefault();
    
    const currentUser = Storage.getCurrentUser();
    const issueType = document.getElementById('issueType').value;
    const description = document.getElementById('issueDescription').value;
    const priority = document.getElementById('issuePriority').value;
    const pickupReference = document.getElementById('pickupReference')?.value || null;
    
    // Validation
    if (!issueType || !description || !priority) {
        alert('Please fill in all required fields');
        return;
    }
    
    const newIssue = {
        id: Date.now(),
        userId: currentUser.id,
        userName: currentUser.fullname,
        issueType,
        description,
        priority,
        pickupReference,
        status: 'open',
        adminResponse: null,
        createdAt: new Date().toISOString()
    };
    
    Storage.saveIssue(newIssue);
    alert('✅ Issue reported successfully!\n\nOur support team will get back to you within 24 hours.');
    e.target.reset();
    
    // Redirect to my requests page after short delay
    setTimeout(() => {
        window.location.href = 'my-requests.html';
    }, 1500);
}

function loadUserRequests() {
    const currentUser = Storage.getCurrentUser();
    const pickups = Storage.getPickups();
    const issues = Storage.getIssues();
    const rewards = Storage.getRedeemedRewards();
    
    const userPickups = pickups.filter(p => p.userId === currentUser.id).sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
    const userIssues = issues.filter(i => i.userId === currentUser.id).sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
    const userRewards = rewards.filter(r => r.userId === currentUser.id).sort((a, b) => new Date(b.redeemedAt) - new Date(a.redeemedAt));
    
    // Load pickups
    const pickupsList = document.getElementById('pickupsList');
    if (pickupsList) {
        if (userPickups.length > 0) {
            pickupsList.innerHTML = userPickups.map(pickup => `
                <div class="request-card">
                    <div class="request-header">
                        <span class="request-title">${pickup.wasteType.charAt(0).toUpperCase() + pickup.wasteType.slice(1)} Waste</span>
                        <span class="status-badge status-${pickup.status}">${pickup.status.toUpperCase()}</span>
                    </div>
                    <div class="request-details">
                        <p><i class="fas fa-calendar"></i> Date: ${pickup.pickupDate} (${pickup.pickupTime})</p>
                        <p><i class="fas fa-weight-hanging"></i> Quantity: ${pickup.quantity} kg</p>
                        <p><i class="fas fa-map-marker-alt"></i> Address: ${pickup.address.substring(0, 50)}${pickup.address.length > 50 ? '...' : ''}</p>
                    </div>
                    <div class="request-meta">
                        Requested: ${new Date(pickup.createdAt).toLocaleDateString()}
                    </div>
                </div>
            `).join('');
        } else {
            pickupsList.innerHTML = '<div class="empty-state"><i class="fas fa-truck"></i><p>No pickup requests found</p><a href="schedule-pickup.html" style="color: #2ecc71;">Schedule your first pickup →</a></div>';
        }
    }
    
    // Load issues
    const issuesList = document.getElementById('issuesList');
    if (issuesList) {
        if (userIssues.length > 0) {
            issuesList.innerHTML = userIssues.map(issue => `
                <div class="request-card">
                    <div class="request-header">
                        <span class="request-title">${issue.issueType.replace(/-/g, ' ').toUpperCase()}</span>
                        <span class="status-badge status-${issue.status === 'open' ? 'pending' : (issue.status === 'resolved' ? 'completed' : 'in-progress')}">${issue.status.toUpperCase()}</span>
                    </div>
                    <div class="request-details">
                        <p><i class="fas fa-align-left"></i> ${issue.description.substring(0, 100)}${issue.description.length > 100 ? '...' : ''}</p>
                        <p><i class="fas fa-flag"></i> Priority: ${issue.priority.toUpperCase()}</p>
                        ${issue.adminResponse ? `<p><i class="fas fa-reply"></i> Response: ${issue.adminResponse}</p>` : ''}
                    </div>
                    <div class="request-meta">
                        Reported: ${new Date(issue.createdAt).toLocaleDateString()}
                    </div>
                </div>
            `).join('');
        } else {
            issuesList.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>No issues reported</p><a href="issues.html" style="color: #2ecc71;">Report an issue →</a></div>';
        }
    }
    
    // Load rewards
    const rewardsList = document.getElementById('rewardsList');
    if (rewardsList) {
        if (userRewards.length > 0) {
            rewardsList.innerHTML = userRewards.map(reward => `
                <div class="request-card">
                    <div class="request-header">
                        <span class="request-title">${reward.rewardName}</span>
                        <span class="status-badge status-completed">REDEEMED</span>
                    </div>
                    <div class="request-details">
                        <p><i class="fas fa-star"></i> Points Used: ${reward.pointsCost}</p>
                    </div>
                    <div class="request-meta">
                        Redeemed: ${new Date(reward.redeemedAt).toLocaleDateString()}
                    </div>
                </div>
            `).join('');
        } else {
            rewardsList.innerHTML = '<div class="empty-state"><i class="fas fa-gift"></i><p>No rewards redeemed yet</p><a href="rewards.html" style="color: #2ecc71;">Explore rewards →</a></div>';
        }
    }
    
    // Update summary cards if they exist
    updateSummaryCards(userPickups.length, userIssues.length, userRewards.length);
}

function updateSummaryCards(totalPickups, totalIssues, totalRewards) {
    const pickupsCount = document.getElementById('totalPickups');
    const issuesCount = document.getElementById('totalIssues');
    const rewardsCount = document.getElementById('totalRewards');
    
    if (pickupsCount) pickupsCount.textContent = totalPickups;
    if (issuesCount) issuesCount.textContent = totalIssues;
    if (rewardsCount) rewardsCount.textContent = totalRewards;
}

function loadUserRewards() {
    const currentUser = Storage.getCurrentUser();
    const pointsSpan = document.getElementById('userPoints');
    if (pointsSpan) {
        pointsSpan.textContent = currentUser.points || 0;
    }
}

function loadRedeemedHistory() {
    const currentUser = Storage.getCurrentUser();
    const redeemedRewards = Storage.getRedeemedRewards();
    const userRewards = redeemedRewards.filter(r => r.userId === currentUser.id);
    const historyContainer = document.getElementById('redeemedHistory');
    
    if (historyContainer) {
        if (userRewards.length === 0) {
            historyContainer.innerHTML = '<div class="empty-history">No rewards redeemed yet. Start earning points and redeem your first reward!</div>';
        } else {
            historyContainer.innerHTML = userRewards.map(reward => `
                <div class="history-item">
                    <div class="history-info">
                        <h4>${reward.rewardName}</h4>
                        <p>Redeemed on ${new Date(reward.redeemedAt).toLocaleDateString()}</p>
                    </div>
                    <div class="history-points">-${reward.pointsCost} points</div>
                </div>
            `).join('');
        }
    }
}

// Confirmation modal for rewards
let pendingReward = null;

function showRedeemConfirmation(rewardName, pointsCost, rewardType) {
    const modal = document.getElementById('confirmModal');
    if (!modal) {
        // If no modal exists, use confirm
        if (confirm(`Redeem ${rewardName} for ${pointsCost} points?`)) {
            executeRedeem(rewardName, pointsCost, rewardType);
        }
        return;
    }
    
    const modalMessage = document.getElementById('modalMessage');
    modalMessage.textContent = `Do you want to redeem ${rewardName} for ${pointsCost} points?`;
    modal.style.display = 'block';
    pendingReward = { rewardName, pointsCost, rewardType };
    
    // Setup modal buttons
    const confirmYes = document.getElementById('confirmYes');
    const confirmNo = document.getElementById('confirmNo');
    
    if (confirmYes) {
        confirmYes.onclick = () => {
            executeRedeem(pendingReward.rewardName, pendingReward.pointsCost, pendingReward.rewardType);
            modal.style.display = 'none';
            pendingReward = null;
        };
    }
    
    if (confirmNo) {
        confirmNo.onclick = () => {
            modal.style.display = 'none';
            pendingReward = null;
        };
    }
}

function executeRedeem(rewardName, pointsCost, rewardType) {
    const currentUser = Storage.getCurrentUser();
    
    if ((currentUser.points || 0) >= pointsCost) {
        // Deduct points
        currentUser.points -= pointsCost;
        Storage.updateUser(currentUser);
        
        // Save redeemed reward
        const redeemedReward = {
            id: Date.now(),
            userId: currentUser.id,
            rewardType,
            rewardName,
            pointsCost: pointsCost,
            redeemedAt: new Date().toISOString()
        };
        Storage.saveRedeemedReward(redeemedReward);
        
        alert(`✅ Successfully redeemed ${rewardName}!`);
        
        // Reload rewards page if on rewards page
        if (window.location.pathname.includes('rewards.html')) {
            loadUserRewards();
            loadRedeemedHistory();
        }
    } else {
        alert(`❌ Insufficient points! You need ${pointsCost} points for ${rewardName}.`);
    }
}

function setupSegregationModals() {
    const modal = document.getElementById('infoModal');
    if (!modal) return;
    
    const modalTitle = document.getElementById('modalTitle');
    const modalContent = document.getElementById('modalContent');
    const closeBtn = modal.querySelector('.close');
    
    const learnMoreBtns = document.querySelectorAll('.learn-more');
    learnMoreBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const card = btn.closest('.segregation-card');
            const type = card.dataset.type;
            const info = getWasteInfo(type);
            modalTitle.textContent = info.title;
            modalContent.innerHTML = info.content;
            modal.style.display = 'block';
        });
    });
    
    // Also make clicking the card trigger the modal
    const cards = document.querySelectorAll('.segregation-card');
    cards.forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.tagName !== 'BUTTON') {
                const type = card.dataset.type;
                const info = getWasteInfo(type);
                modalTitle.textContent = info.title;
                modalContent.innerHTML = info.content;
                modal.style.display = 'block';
            }
        });
    });
    
    if (closeBtn) {
        closeBtn.onclick = () => modal.style.display = 'none';
    }
    
    window.onclick = (event) => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    };
}

function getWasteInfo(type) {
    const info = {
        organic: {
            title: '🌱 Organic Waste Guide',
            content: `
                <p><strong>What is Organic Waste?</strong></p>
                <p>Organic waste includes biodegradable materials that come from plants or animals.</p>
                <p><strong>Examples:</strong></p>
                <ul>
                    <li>Fruit and vegetable peels</li>
                    <li>Eggshells</li>
                    <li>Coffee grounds and tea bags</li>
                    <li>Garden waste (leaves, grass clippings)</li>
                    <li>Food scraps</li>
                </ul>
                <p><strong>Tips:</strong></p>
                <ul>
                    <li>Use a compost bin for organic waste</li>
                    <li>Keep organic waste separate from recyclables</li>
                    <li>Store in a covered bin to avoid odors and pests</li>
                </ul>
                <p><strong>Bin Color:</strong> 🟢 Green Bin</p>
            `
        },
        recyclable: {
            title: '♻️ Recyclable Waste Guide',
            content: `
                <p><strong>What is Recyclable Waste?</strong></p>
                <p>Recyclable waste includes materials that can be processed and made into new products.</p>
                <p><strong>Examples:</strong></p>
                <ul>
                    <li>Paper and cardboard</li>
                    <li>Plastic bottles and containers</li>
                    <li>Glass bottles and jars</li>
                    <li>Metal cans and aluminum foil</li>
                </ul>
                <p><strong>Tips:</strong></p>
                <ul>
                    <li>Rinse containers before recycling</li>
                    <li>Remove labels if possible</li>
                    <li>Flatten cardboard boxes to save space</li>
                    <li>Check local recycling guidelines</li>
                </ul>
                <p><strong>Bin Color:</strong> 🔵 Blue Bin</p>
            `
        },
        hazardous: {
            title: '⚠️ Hazardous Waste Guide',
            content: `
                <p><strong>What is Hazardous Waste?</strong></p>
                <p>Hazardous waste contains substances that can be harmful to human health or the environment.</p>
                <p><strong>Examples:</strong></p>
                <ul>
                    <li>Batteries (all types)</li>
                    <li>Paint and chemicals</li>
                    <li>Electronic waste (e-waste)</li>
                    <li>Medical waste</li>
                    <li>Pesticides and fertilizers</li>
                </ul>
                <p><strong>Important:</strong></p>
                <ul>
                    <li>Never mix with regular waste</li>
                    <li>Use designated hazardous waste collection points</li>
                    <li>Keep in original containers when possible</li>
                    <li>Contact local authorities for proper disposal</li>
                </ul>
                <p><strong>Bin Color:</strong> 🔴 Red Bin</p>
            `
        },
        general: {
            title: '🗑️ General Waste Guide',
            content: `
                <p><strong>What is General Waste?</strong></p>
                <p>General waste includes items that cannot be recycled or composted.</p>
                <p><strong>Examples:</strong></p>
                <ul>
                    <li>Diapers and sanitary products</li>
                    <li>Broken ceramics and glassware</li>
                    <li>Soiled paper products</li>
                    <li>Old clothing and textiles</li>
                </ul>
                <p><strong>Tips:</strong></p>
                <ul>
                    <li>Try to minimize general waste</li>
                    <li>Look for recycling alternatives</li>
                    <li>Consider donating usable items</li>
                    <li>Bag securely before disposal</li>
                </ul>
                <p><strong>Bin Color:</strong> ⚫ Black Bin</p>
            `
        }
    };
    
    return info[type] || info.general;
}

function switchTab(tabName) {
    // Update active tab button
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
        if (btn.dataset.tab === tabName) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
    
    // Update active tab content
    const tabContents = document.querySelectorAll('.tab-content');
    tabContents.forEach(content => {
        if (content.id === `${tabName}Tab`) {
            content.classList.add('active');
        } else {
            content.classList.remove('active');
        }
    });
}

function setupContactForm() {
    const contactForm = document.getElementById('userContactForm');
    if (!contactForm) return;
    
    const currentUser = Storage.getCurrentUser();
    const pickups = Storage.getPickups();
    const userPickups = pickups.filter(p => p.userId === currentUser.id);
    
    const pickupSelect = document.getElementById('pickupSelect');
    if (pickupSelect && userPickups.length > 0) {
        pickupSelect.innerHTML = '<option value="">Select a pickup request</option>' +
            userPickups.map(pickup => 
                `<option value="${pickup.id}">${pickup.pickupDate} - ${pickup.wasteType} (${pickup.quantity}kg) - ${pickup.status}</option>`
            ).join('');
    }
    
    const attachCheckbox = document.getElementById('attachPickup');
    if (attachCheckbox && pickupSelect) {
        attachCheckbox.addEventListener('change', function() {
            pickupSelect.style.display = this.checked ? 'block' : 'none';
        });
    }
    
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const subject = document.getElementById('subject').value;
        const message = document.getElementById('message').value;
        const priority = document.getElementById('priority').value;
        const attachPickup = document.getElementById('attachPickup')?.checked || false;
        const pickupId = attachPickup ? document.getElementById('pickupSelect')?.value : null;
        
        const contactMessages = JSON.parse(localStorage.getItem('contactMessages')) || [];
        const newMessage = {
            id: Date.now(),
            userId: currentUser.id,
            userName: currentUser.fullname,
            subject,
            message,
            priority,
            pickupId: pickupId,
            status: 'pending',
            createdAt: new Date().toISOString()
        };
        
        contactMessages.push(newMessage);
        localStorage.setItem('contactMessages', JSON.stringify(contactMessages));
        
        alert('✅ Thank you for contacting us! Our support team will respond within 24 hours.');
        contactForm.reset();
        if (pickupSelect) pickupSelect.style.display = 'none';
        if (attachCheckbox) attachCheckbox.checked = false;
    });
}

function setupLiveChat() {
    const chatModal = document.getElementById('chatModal');
    const startChatBtn = document.getElementById('startChatBtn');
    
    if (!chatModal || !startChatBtn) return;
    
    const closeBtn = chatModal.querySelector('.close');
    const sendChatBtn = document.getElementById('sendChatBtn');
    const chatInput = document.getElementById('chatInput');
    const chatMessages = document.getElementById('chatMessages');
    
    startChatBtn.addEventListener('click', () => {
        chatModal.style.display = 'block';
        if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
    });
    
    if (closeBtn) {
        closeBtn.onclick = () => chatModal.style.display = 'none';
    }
    
    function addMessage(text, isUser = true) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `chat-message ${isUser ? 'user' : 'support'}`;
        const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        if (isUser) {
            messageDiv.innerHTML = `<strong>You:</strong><p>${text}</p><span class="time">${time}</span>`;
        } else {
            messageDiv.innerHTML = `<strong>Support Agent:</strong><p>${text}</p><span class="time">${time}</span>`;
        }
        
        chatMessages.appendChild(messageDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    if (sendChatBtn && chatInput) {
        sendChatBtn.addEventListener('click', () => {
            const message = chatInput.value.trim();
            if (message) {
                addMessage(message, true);
                chatInput.value = '';
                
                setTimeout(() => {
                    const responses = [
                        "Thank you for your message. How can I assist you further?",
                        "I understand your concern. Let me help you with that.",
                        "Thanks for reaching out. I'll look into this for you.",
                        "Is there anything specific you'd like to know about our waste segregation system?",
                        "I appreciate your patience. Let me check that information for you."
                    ];
                    const randomResponse = responses[Math.floor(Math.random() * responses.length)];
                    addMessage(randomResponse, false);
                }, 1000);
            }
        });
        
        chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                sendChatBtn.click();
            }
        });
    }
    
    window.onclick = (event) => {
        if (event.target === chatModal) {
            chatModal.style.display = 'none';
        }
    };
}