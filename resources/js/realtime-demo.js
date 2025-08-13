import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Configure Laravel Echo for real-time features
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
    wsHost: import.meta.env.VITE_PUSHER_HOST ? import.meta.env.VITE_PUSHER_HOST : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusherapp.com`,
    wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
    wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    auth: {
        headers: {
            Authorization: `Bearer ${localStorage.getItem('auth_token')}`,
        },
    },
});

class TaskRealtimeDemo {
    constructor() {
        this.userId = null;
        this.channels = [];
        this.init();
    }

    init() {
        this.setupUI();
        this.setupEventListeners();
        this.connectToChannels();
    }

    setupUI() {
        // Create demo UI
        const demoContainer = document.createElement('div');
        demoContainer.id = 'realtime-demo';
        demoContainer.innerHTML = `
            <div style="position: fixed; top: 20px; right: 20px; width: 400px; background: white; border: 1px solid #ccc; border-radius: 8px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); z-index: 1000;">
                <h3 style="margin: 0 0 15px 0; color: #333;">🔴 Real-time Task Updates</h3>
                <div id="connection-status" style="margin-bottom: 15px; padding: 8px; border-radius: 4px; background: #f0f0f0;">
                    <strong>Status:</strong> <span id="status-text">Connecting...</span>
                </div>
                <div id="events-log" style="height: 300px; overflow-y: auto; border: 1px solid #eee; padding: 10px; background: #f9f9f9; font-family: monospace; font-size: 12px;">
                    <div style="color: #666;">Waiting for real-time events...</div>
                </div>
                <div style="margin-top: 15px;">
                    <button id="test-notification" style="background: #007cba; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;">
                        Send Test Notification
                    </button>
                    <button id="clear-log" style="background: #666; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; margin-left: 8px;">
                        Clear Log
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(demoContainer);
    }

    setupEventListeners() {
        // Test notification button
        document.getElementById('test-notification').addEventListener('click', () => {
            this.sendTestNotification();
        });

        // Clear log button
        document.getElementById('clear-log').addEventListener('click', () => {
            document.getElementById('events-log').innerHTML = '<div style="color: #666;">Log cleared...</div>';
        });
    }

    connectToChannels() {
        // Get user info first
        this.getUserInfo().then(user => {
            this.userId = user.id;
            this.updateStatus('Connected', 'green');
            
            // Connect to user-specific channel
            this.connectToUserChannel(user.id);
            
            // Connect to general tasks channel
            this.connectToTasksChannel();
            
            this.logEvent('system', 'Connected to real-time channels', { user_id: user.id });
        }).catch(error => {
            this.updateStatus('Connection Failed', 'red');
            this.logEvent('error', 'Failed to connect', { error: error.message });
        });
    }

    connectToUserChannel(userId) {
        const channel = window.Echo.private(`user.${userId}`);
        
        // Listen for task events
        channel.listen('.task.created', (e) => {
            this.logEvent('task_created', `New task: "${e.task.title}"`, e);
            this.showNotification('✅ Task Created', e.task.title);
        });

        channel.listen('.task.updated', (e) => {
            this.logEvent('task_updated', `Task updated: "${e.task.title}"`, e);
            this.showNotification('📝 Task Updated', e.task.title);
        });

        channel.listen('.task.completed', (e) => {
            this.logEvent('task_completed', `Task completed: "${e.task.title}"`, e);
            this.showNotification('🎉 Task Completed', e.task.title, true);
        });

        channel.listen('.task.deleted', (e) => {
            this.logEvent('task_deleted', `Task deleted: "${e.task_title}"`, e);
            this.showNotification('🗑️ Task Deleted', e.task_title);
        });

        channel.listen('.task.reminder', (e) => {
            this.logEvent('task_reminder', `Reminder: "${e.task.title}"`, e);
            this.showNotification('⏰ Task Reminder', e.message, false, e.urgency === 'high');
        });

        this.channels.push(channel);
    }

    connectToTasksChannel() {
        const channel = window.Echo.private('tasks');
        
        // Listen for general task events (team updates)
        channel.listen('.task.created', (e) => {
            if (e.user.id !== this.userId) {
                this.logEvent('team_task_created', `${e.user.name} created: "${e.task.title}"`, e);
            }
        });

        channel.listen('.task.completed', (e) => {
            if (e.user.id !== this.userId) {
                this.logEvent('team_task_completed', `${e.user.name} completed: "${e.task.title}"`, e);
            }
        });

        this.channels.push(channel);
    }

    async getUserInfo() {
        const token = localStorage.getItem('auth_token');
        if (!token) {
            throw new Error('No auth token found');
        }

        const response = await fetch('/api/v2/realtime/status', {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
            }
        });

        if (!response.ok) {
            throw new Error('Failed to get user info');
        }

        return response.json();
    }

    async sendTestNotification() {
        const token = localStorage.getItem('auth_token');
        if (!token) {
            this.logEvent('error', 'No auth token found', {});
            return;
        }

        try {
            const response = await fetch('/api/v2/realtime/test-notification', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json',
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.logEvent('test', 'Test notification sent', data);
            } else {
                this.logEvent('error', 'Failed to send test notification', { status: response.status });
            }
        } catch (error) {
            this.logEvent('error', 'Test notification error', { error: error.message });
        }
    }

    updateStatus(status, color) {
        const statusElement = document.getElementById('status-text');
        const statusContainer = document.getElementById('connection-status');
        
        statusElement.textContent = status;
        statusContainer.style.background = color === 'green' ? '#d4edda' : 
                                         color === 'red' ? '#f8d7da' : '#f0f0f0';
        statusContainer.style.color = color === 'green' ? '#155724' : 
                                     color === 'red' ? '#721c24' : '#333';
    }

    logEvent(type, message, data) {
        const log = document.getElementById('events-log');
        const timestamp = new Date().toLocaleTimeString();
        
        const eventDiv = document.createElement('div');
        eventDiv.style.marginBottom = '8px';
        eventDiv.style.padding = '4px';
        eventDiv.style.borderLeft = '3px solid #007cba';
        eventDiv.style.background = 'white';
        
        eventDiv.innerHTML = `
            <div style="font-weight: bold; color: #007cba;">[${timestamp}] ${type.toUpperCase()}</div>
            <div style="color: #333; margin: 2px 0;">${message}</div>
            ${Object.keys(data).length > 0 ? `<div style="color: #666; font-size: 10px;">${JSON.stringify(data, null, 2)}</div>` : ''}
        `;
        
        log.appendChild(eventDiv);
        log.scrollTop = log.scrollHeight;
    }

    showNotification(title, message, celebration = false, urgent = false) {
        // Create browser notification if permission granted
        if (Notification.permission === 'granted') {
            new Notification(title, {
                body: message,
                icon: '/favicon.ico',
                tag: 'task-update'
            });
        }

        // Show in-page notification
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: ${urgent ? '#dc3545' : celebration ? '#28a745' : '#007cba'};
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            z-index: 10000;
            font-weight: bold;
            animation: slideDown 0.3s ease-out;
        `;
        
        notification.innerHTML = `
            <div style="font-size: 14px;">${title}</div>
            <div style="font-size: 12px; opacity: 0.9; margin-top: 4px;">${message}</div>
        `;
        
        document.body.appendChild(notification);
        
        // Remove after 4 seconds
        setTimeout(() => {
            notification.style.animation = 'slideUp 0.3s ease-in';
            setTimeout(() => notification.remove(), 300);
        }, 4000);
    }
}

// Auto-start demo when page loads
document.addEventListener('DOMContentLoaded', () => {
    // Request notification permission
    if (Notification.permission === 'default') {
        Notification.requestPermission();
    }
    
    // Start real-time demo
    window.taskRealtimeDemo = new TaskRealtimeDemo();
});

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideDown {
        from { transform: translateX(-50%) translateY(-100%); opacity: 0; }
        to { transform: translateX(-50%) translateY(0); opacity: 1; }
    }
    @keyframes slideUp {
        from { transform: translateX(-50%) translateY(0); opacity: 1; }
        to { transform: translateX(-50%) translateY(-100%); opacity: 0; }
    }
`;
document.head.appendChild(style);