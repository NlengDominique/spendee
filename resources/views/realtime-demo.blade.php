<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task API - Real-time Demo</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header h1 {
            color: #333;
            margin: 0 0 10px 0;
            font-size: 2.5em;
        }
        
        .header p {
            color: #666;
            font-size: 1.1em;
            margin: 0;
        }
        
        .demo-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .demo-section h2 {
            color: #333;
            margin: 0 0 15px 0;
            font-size: 1.5em;
        }
        
        .auth-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .btn {
            background: #007cba;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.2s;
        }
        
        .btn:hover {
            background: #005a87;
        }
        
        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .status {
            padding: 10px;
            border-radius: 4px;
            margin: 15px 0;
            font-weight: 500;
        }
        
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .task-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .feature-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .feature-card {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
        }
        
        .feature-card h3 {
            color: #007cba;
            margin: 0 0 10px 0;
        }
        
        .feature-card ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .feature-card li {
            margin-bottom: 5px;
            color: #555;
        }
        
        #auth-status {
            display: none;
        }
        
        #demo-controls {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Task API Real-time Demo</h1>
            <p>Experience real-time task updates with WebSockets and Laravel Broadcasting</p>
        </div>

        <!-- Authentication Section -->
        <div class="demo-section">
            <h2>🔐 Authentication</h2>
            <p>First, authenticate to access real-time features:</p>
            
            <div class="auth-form">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" placeholder="user@example.com" value="test@example.com">
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" placeholder="password" value="password123">
                </div>
                <button class="btn" id="login-btn">Login</button>
                <button class="btn" id="register-btn">Register</button>
            </div>
            
            <div id="auth-status"></div>
        </div>

        <!-- Demo Controls -->
        <div class="demo-section" id="demo-controls">
            <h2>🎮 Real-time Demo Controls</h2>
            <p>Test real-time features by performing task operations:</p>
            
            <div class="task-actions">
                <button class="btn" id="create-task-btn">Create Test Task</button>
                <button class="btn" id="update-task-btn">Update Random Task</button>
                <button class="btn" id="complete-task-btn">Complete Random Task</button>
                <button class="btn" id="delete-task-btn">Delete Random Task</button>
                <button class="btn" id="send-reminder-btn">Send Test Reminder</button>
                <button class="btn" id="get-stats-btn">Get Real-time Stats</button>
            </div>
        </div>

        <!-- Features Overview -->
        <div class="demo-section">
            <h2>✨ Real-time Features</h2>
            <div class="feature-list">
                <div class="feature-card">
                    <h3>🔄 Live Task Updates</h3>
                    <ul>
                        <li>Instant task creation notifications</li>
                        <li>Real-time task status changes</li>
                        <li>Live task completion celebrations</li>
                        <li>Immediate deletion updates</li>
                    </ul>
                </div>
                
                <div class="feature-card">
                    <h3>⏰ Smart Reminders</h3>
                    <ul>
                        <li>Due date notifications</li>
                        <li>Overdue task alerts</li>
                        <li>Priority-based urgency levels</li>
                        <li>Browser push notifications</li>
                    </ul>
                </div>
                
                <div class="feature-card">
                    <h3>👥 Team Collaboration</h3>
                    <ul>
                        <li>Multi-user task updates</li>
                        <li>Team activity feeds</li>
                        <li>Presence indicators</li>
                        <li>Collaborative workspaces</li>
                    </ul>
                </div>
                
                <div class="feature-card">
                    <h3>🔧 Technical Features</h3>
                    <ul>
                        <li>WebSocket connections</li>
                        <li>Private user channels</li>
                        <li>Task-specific channels</li>
                        <li>Redis-powered broadcasting</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Instructions -->
        <div class="demo-section">
            <h2>📋 How to Use</h2>
            <ol>
                <li><strong>Authenticate:</strong> Login with your credentials or register a new account</li>
                <li><strong>Watch the Real-time Panel:</strong> A floating panel will appear showing live events</li>
                <li><strong>Test Features:</strong> Use the demo controls to trigger real-time events</li>
                <li><strong>Open Multiple Tabs:</strong> See real-time updates across different browser tabs</li>
                <li><strong>Check Browser Notifications:</strong> Allow notifications to see desktop alerts</li>
            </ol>
        </div>
    </div>

    <script>
        // Demo application logic
        class TaskRealtimeApp {
            constructor() {
                this.authToken = localStorage.getItem('auth_token');
                this.baseUrl = '/api/v2';
                this.init();
            }

            init() {
                this.setupEventListeners();
                if (this.authToken) {
                    this.showAuthenticatedState();
                }
            }

            setupEventListeners() {
                document.getElementById('login-btn').addEventListener('click', () => this.login());
                document.getElementById('register-btn').addEventListener('click', () => this.register());
                document.getElementById('create-task-btn').addEventListener('click', () => this.createTask());
                document.getElementById('update-task-btn').addEventListener('click', () => this.updateTask());
                document.getElementById('complete-task-btn').addEventListener('click', () => this.completeTask());
                document.getElementById('delete-task-btn').addEventListener('click', () => this.deleteTask());
                document.getElementById('send-reminder-btn').addEventListener('click', () => this.sendReminder());
                document.getElementById('get-stats-btn').addEventListener('click', () => this.getStats());
            }

            async login() {
                const email = document.getElementById('email').value;
                const password = document.getElementById('password').value;

                try {
                    const response = await fetch(`${this.baseUrl}/login`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ email, password })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        this.authToken = data.token;
                        localStorage.setItem('auth_token', this.authToken);
                        this.showStatus('Login successful! 🎉', 'success');
                        this.showAuthenticatedState();
                        this.loadRealtimeDemo();
                    } else {
                        this.showStatus(`Login failed: ${data.message}`, 'error');
                    }
                } catch (error) {
                    this.showStatus(`Login error: ${error.message}`, 'error');
                }
            }

            async register() {
                const email = document.getElementById('email').value;
                const password = document.getElementById('password').value;

                try {
                    const response = await fetch(`${this.baseUrl}/register`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ 
                            name: 'Demo User',
                            email, 
                            password,
                            password_confirmation: password
                        })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        this.authToken = data.token;
                        localStorage.setItem('auth_token', this.authToken);
                        this.showStatus('Registration successful! 🎉', 'success');
                        this.showAuthenticatedState();
                        this.loadRealtimeDemo();
                    } else {
                        this.showStatus(`Registration failed: ${data.message}`, 'error');
                    }
                } catch (error) {
                    this.showStatus(`Registration error: ${error.message}`, 'error');
                }
            }

            showAuthenticatedState() {
                document.getElementById('auth-status').style.display = 'block';
                document.getElementById('demo-controls').style.display = 'block';
                this.showStatus('Authenticated ✅ Real-time features are now active!', 'success');
            }

            showStatus(message, type) {
                const statusDiv = document.getElementById('auth-status');
                statusDiv.className = `status ${type}`;
                statusDiv.textContent = message;
                statusDiv.style.display = 'block';
            }

            async apiCall(endpoint, method = 'GET', body = null) {
                const options = {
                    method,
                    headers: {
                        'Authorization': `Bearer ${this.authToken}`,
                        'Accept': 'application/json',
                    }
                };

                if (body) {
                    options.headers['Content-Type'] = 'application/json';
                    options.body = JSON.stringify(body);
                }

                const response = await fetch(`${this.baseUrl}${endpoint}`, options);
                return response.json();
            }

            async createTask() {
                const taskData = {
                    title: `Demo Task ${Date.now()}`,
                    description: 'This is a test task created from the real-time demo',
                    priority: ['low', 'medium', 'high'][Math.floor(Math.random() * 3)],
                    due_date: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString().split('T')[0]
                };

                try {
                    const result = await this.apiCall('/tasks', 'POST', taskData);
                    this.showStatus(`Task created: "${result.data.title}" 🎉`, 'success');
                } catch (error) {
                    this.showStatus(`Create task error: ${error.message}`, 'error');
                }
            }

            async updateTask() {
                try {
                    // Get user tasks first
                    const tasks = await this.apiCall('/tasks');
                    if (tasks.data.length === 0) {
                        this.showStatus('No tasks to update. Create a task first!', 'info');
                        return;
                    }

                    const randomTask = tasks.data[Math.floor(Math.random() * tasks.data.length)];
                    const updateData = {
                        title: `${randomTask.title} (Updated)`,
                        description: 'Updated from real-time demo'
                    };

                    await this.apiCall(`/tasks/${randomTask.id}`, 'PUT', updateData);
                    this.showStatus(`Task updated: "${randomTask.title}" ✏️`, 'success');
                } catch (error) {
                    this.showStatus(`Update task error: ${error.message}`, 'error');
                }
            }

            async completeTask() {
                try {
                    const tasks = await this.apiCall('/tasks');
                    const incompleteTasks = tasks.data.filter(task => task.status !== 'completed');
                    
                    if (incompleteTasks.length === 0) {
                        this.showStatus('No incomplete tasks to complete!', 'info');
                        return;
                    }

                    const randomTask = incompleteTasks[Math.floor(Math.random() * incompleteTasks.length)];
                    await this.apiCall(`/tasks/${randomTask.id}/complete`, 'POST');
                    this.showStatus(`Task completed: "${randomTask.title}" 🎉`, 'success');
                } catch (error) {
                    this.showStatus(`Complete task error: ${error.message}`, 'error');
                }
            }

            async deleteTask() {
                try {
                    const tasks = await this.apiCall('/tasks');
                    if (tasks.data.length === 0) {
                        this.showStatus('No tasks to delete!', 'info');
                        return;
                    }

                    const randomTask = tasks.data[Math.floor(Math.random() * tasks.data.length)];
                    await this.apiCall(`/tasks/${randomTask.id}`, 'DELETE');
                    this.showStatus(`Task deleted: "${randomTask.title}" 🗑️`, 'success');
                } catch (error) {
                    this.showStatus(`Delete task error: ${error.message}`, 'error');
                }
            }

            async sendReminder() {
                try {
                    const result = await this.apiCall('/realtime/test-notification', 'POST');
                    this.showStatus(`Test reminder sent for: "${result.task_title}" ⏰`, 'success');
                } catch (error) {
                    this.showStatus(`Send reminder error: ${error.message}`, 'error');
                }
            }

            async getStats() {
                try {
                    const stats = await this.apiCall('/realtime/stats');
                    console.log('Real-time Stats:', stats);
                    this.showStatus('Real-time stats logged to console 📊', 'info');
                } catch (error) {
                    this.showStatus(`Get stats error: ${error.message}`, 'error');
                }
            }

            loadRealtimeDemo() {
                // Load the real-time demo script
                const script = document.createElement('script');
                script.type = 'module';
                script.src = '/js/realtime-demo.js';
                document.head.appendChild(script);
            }
        }

        // Initialize the demo app
        document.addEventListener('DOMContentLoaded', () => {
            window.taskRealtimeApp = new TaskRealtimeApp();
        });
    </script>
</body>
</html>