   // Theme Toggle
   const themeToggle = document.getElementById("themeToggle")
   const body = document.body
   
   // Load theme from localStorage
   const savedTheme = localStorage.getItem("theme")
   if (savedTheme === "dark") {
     body.classList.add("dark-mode")
   }
   
   themeToggle.addEventListener("click", () => {
     body.classList.toggle("dark-mode")
     const isDark = body.classList.contains("dark-mode")
     localStorage.setItem("theme", isDark ? "dark" : "light")
   })
   
   // Sidebar Toggle
   const sidebarToggle = document.getElementById("sidebarToggle")
   const sidebar = document.getElementById("sidebar")
   
   sidebarToggle.addEventListener("click", () => {
     sidebar.classList.toggle("collapsed")
     localStorage.setItem("sidebarCollapsed", sidebar.classList.contains("collapsed"))
   })
   
   // Load sidebar state from localStorage
   const sidebarCollapsed = localStorage.getItem("sidebarCollapsed")
   if (sidebarCollapsed === "true") {
     sidebar.classList.add("collapsed")
   }
   
   // Mobile Menu Toggle
   const mobileMenuBtn = document.getElementById("mobileMenuBtn")
   
   mobileMenuBtn.addEventListener("click", () => {
     sidebar.classList.toggle("mobile-open")
   })
   
   // Close sidebar when clicking outside on mobile
   document.addEventListener("click", (e) => {
     if (window.innerWidth <= 768) {
       if (!sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
         sidebar.classList.remove("mobile-open")
       }
     }
   })
   
   // Submenu Toggle
   const navItems = document.querySelectorAll(".nav-item.has-submenu")
   
   navItems.forEach((item) => {
     item.addEventListener("click", (e) => {
       e.preventDefault()
   
       const module = item.getAttribute("data-module")
       const submenu = document.getElementById(`submenu-${module}`)
   
       // Close other submenus
       document.querySelectorAll(".submenu").forEach((sub) => {
         if (sub !== submenu) {
           sub.classList.remove("active")
           sub.previousElementSibling.classList.remove("active")
         }
       })
   
       // Toggle current submenu
       submenu.classList.toggle("active")
       item.classList.toggle("active")
     })
   })
   
   // bind generic handler to action-btn elements
   document.querySelectorAll('.action-btn').forEach(btn => {
     btn.addEventListener('click', () => {
       const text = btn.textContent.trim();
       dashboardAction(text);
     });
   });

   // header bell icon -> navigate to notifications
   const bellBtn = document.querySelector('.header-right .icon-btn');
   if (bellBtn) {
     bellBtn.addEventListener('click', () => {
       window.location.href = '../modules/communicationmgt.html';
     });
   }

   // Prevent submenu links from toggling parent
   document.querySelectorAll(".submenu-item").forEach((item) => {
     item.addEventListener("click", (e) => {
       e.stopPropagation()
     })
   })

   // make configuration/security links clickable? currently do nothing
   document.querySelectorAll('.nav-section a.nav-item').forEach(a=>{
     a.addEventListener('click', (e)=>{
       if (a.href.endsWith('#')){
         e.preventDefault();
         alert('This section is not implemented yet.');
       }
     });
   });

   // user profile dropdown helper
   function setupUserMenu() {
     const footer = document.querySelector('.sidebar-footer .user-profile');
     if (!footer) return;
     const menu = document.createElement('div');
     menu.className = 'user-menu-dropdown';
     menu.innerHTML = `
         <a href="../user/settings.html">Settings</a>
         <a href="../login.html">Logout</a>
     `;
     footer.appendChild(menu);

     const btn = footer.querySelector('.user-menu-btn');
     if (btn) {
       btn.onclick = (e) => {
         e.stopPropagation();
         menu.classList.toggle('visible');
       };
     }

     footer.addEventListener('click', (e) => { e.stopPropagation(); menu.classList.toggle('visible'); });
     document.addEventListener('click', () => { menu.classList.remove('visible'); });
   }
   window.setupUserMenu = setupUserMenu;

   // helper used across modules to enforce business process: client must be registered
   function isValidClient(clientId) {
     if (!clientId) return false;
     const members = JSON.parse(localStorage.getItem('socialMembers')) || [];
     return members.some(m=>m.memberId === clientId);
   }

   // expose globally for inline handlers
   window.isValidClient = isValidClient;

   function requireClients() {
     const members = JSON.parse(localStorage.getItem('socialMembers')) || [];
     if (members.length === 0) {
       if (typeof showToast === 'function') showToast('No clients registered yet. Please add at least one member in Social Performance before using other modules.','error');
       else alert('No clients registered yet. Please add at least one member in Social Performance before using other modules.');
       window.location.href = '../modules/socialperformance.html';
       return false;
     }
     return true;
   }
   window.requireClients = requireClients;
   
   // toast notifications helper
   function showToast(message, type = 'info', duration = 3000) {
     let container = document.getElementById('toastContainer');
     if (!container) {
       container = document.createElement('div');
       container.id = 'toastContainer';
       container.className = 'toast-container';
       document.body.appendChild(container);
     }
     const toast = document.createElement('div');
     toast.className = 'toast toast-' + type;
     toast.textContent = message;
     container.appendChild(toast);
     setTimeout(() => {
       toast.style.opacity = '0';
       setTimeout(() => container.removeChild(toast), 500);
     }, duration);
   }
   window.showToast = showToast;

   // generic dashboard button handler
   function dashboardAction(actionName) {
     // basic routing based on text
     const map = {
       'Add New Client': '../modules/socialperformance.html',
       'New Loan Application': '../modules/consolidation.html',
       'Record Payment': '../modules/savingstracking.html',
       'Generate Report': '../modules/consolidation.html',
       'Schedule Meeting': null,
       'Send Notification': '../modules/communicationmgt.html',
       'View All': '../modules/consolidation.html',
       'View Calendar': null
     };
     if (map.hasOwnProperty(actionName) && map[actionName]) {
       window.location.href = map[actionName];
     } else {
       alert(actionName + ' clicked');
     }
   }

   // notification badge update for admin
   function updateAdminNotifCount() {
     const key = 'mf_notifications_v1';
     let count = 0;
     try {
       const data = JSON.parse(localStorage.getItem(key) || '[]');
       if (Array.isArray(data)) count = data.filter(n => n.unread).length;
     } catch (e) { count = 0; }
     const badge = document.getElementById('adminNotifBadge');
     const navBadge = document.getElementById('navCommBadge');
     if (badge) {
       if (count > 0) {
         badge.style.display = 'inline-flex';
         badge.textContent = count > 99 ? '99+' : String(count);
       } else {
         badge.style.display = 'none';
       }
     }
     if (navBadge) {
       if (count > 0) {
         navBadge.style.display = 'inline-flex';
         navBadge.textContent = count > 99 ? '99+' : String(count);
       } else {
         navBadge.style.display = 'none';
       }
     }
   }

   // Initialize Lucide icons after page load
   document.addEventListener("DOMContentLoaded", () => {
     const lucide = window.lucide 
     if (typeof lucide !== "undefined") {
       lucide.createIcons()
     }
     updateAdminNotifCount();
     if (typeof setupUserMenu === 'function') setupUserMenu();
   })
+  // listen for notifications updates
+  window.addEventListener('notifications:updated', updateAdminNotifCount);
   