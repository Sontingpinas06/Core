# Database Setup - Quick Start Guide

## What Was Created

Your Microfinance application now has a complete MySQL database backend with PHP REST APIs.

## Files Added

```
backend/
├── config/
│   ├── database.sql          # Complete database schema
│   ├── db_connect.php        # Database connection handler
│   └── ApiResponse.php       # Standardized API response class
├── api/
│   ├── auth.php             # User authentication & login
│   ├── members.php          # Member management (CRUD)
│   ├── savings.php          # Savings account management
│   ├── transactions.php     # Transaction recording
│   └── communications.php   # Communications/announcements
├── index.php                # API health check endpoint
└── README.md                # Detailed documentation

.env.php                      # Database configuration (created locally)
.env.example.php             # Configuration template
```

## Quick Start (3 Steps)

### 1. Setup Database
Open Command Prompt or Terminal and create the database:

```bash
mysql -u root -p < backend\config\database.sql
```

Enter your MySQL password when prompted. The database `microfinance_db` is now created with all tables.

### 2. Configure Credentials
Edit the `.env.php` file in your project root with your database credentials:

```php
putenv('DB_HOST=localhost');        // MySQL host
putenv('DB_USER=root');             // Your MySQL username
putenv('DB_PASS=');                 // Your MySQL password
putenv('DB_NAME=microfinance_db');  // Database name (keep this)
```

### 3. Start the Server
Navigate to your project folder and start PHP:

```bash
cd microfinance-main
php -S localhost:8000
```

## Test the API

Open your browser and visit:
```
http://localhost:8000/backend/index.php
```

You should see API information and available endpoints.

## Available API Endpoints

### Authentication
- Register: `POST /backend/api/auth.php?action=register`
- Login: `POST /backend/api/auth.php?action=login`

### Members
- List all: `GET /backend/api/members.php`
- Get one: `GET /backend/api/members.php/1`
- Create: `POST /backend/api/members.php`
- Update: `PUT /backend/api/members.php/1`
- Delete: `DELETE /backend/api/members.php/1`

### Savings
- List all: `GET /backend/api/savings.php`
- Create account: `POST /backend/api/savings.php`
- Record transaction: `POST /backend/api/transactions.php`

### Communications
- List all: `GET /backend/api/communications.php`
- Create message: `POST /backend/api/communications.php`

## Database Tables

The system created 10 main tables:

1. **users** - User accounts with roles (admin, officer, member, viewer)
2. **members** - Member profiles linked to users
3. **savings** - Savings accounts with balance tracking
4. **transactions** - All deposits, withdrawals, interest, and fees
5. **communications** - Announcements and notifications
6. **configurations** - System settings
7. **social_performance** - Performance metrics
8. **consolidation_reports** - Financial reports
9. **security_logs** - Security audit trails
10. **notifications** - User notifications

## Example Request (Using Curl or Postman)

### Register a new user:
```bash
curl -X POST http://localhost:8000/backend/api/auth.php?action=register \
  -H "Content-Type: application/json" \
  -d '{
    "username": "john_doe",
    "email": "john@example.com",
    "password": "securepass123",
    "full_name": "John Doe",
    "role": "member"
  }'
```

### Create a member:
```bash
curl -X POST http://localhost:8000/backend/api/members.php \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "member_code": "MEM001",
    "date_joined": "2024-01-15",
    "city": "Springfield"
  }'
```

## Updating Frontend JavaScript

Your HTML files currently use localStorage. To use the API instead, update your JavaScript:

**Before (localStorage):**
```javascript
const members = JSON.parse(localStorage.getItem('members')) || [];
```

**After (API):**
```javascript
fetch('backend/api/members.php')
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const members = data.data;
      // Use members array
    }
  });
```

## Security

✅ Passwords are hashed with bcrypt
✅ SQL injection prevention (prepared statements)
✅ CORS headers configured
✅ Input validation on all endpoints
✅ Database transactions for consistency

## Common Issues & Solutions

**Q: "Connection failed" error**
A: Check MySQL is running and .env.php credentials are correct

**Q: Empty response from API
A: Check database was created successfully: `mysql -u root -p -e "USE microfinance_db; SHOW TABLES;"`

**Q: "Port 8000 already in use"
A: Use a different port: `php -S localhost:8001`

**Q: "CORS errors" in browser console
A: The API is configured to allow cross-origin requests. Check browser console for specific error.

## Next Steps

1. Update your HTML/JavaScript files to use API endpoints
2. Implement session/authentication on the frontend
3. Add more API endpoints as needed
4. Set up database backups
5. Deploy to production server

For detailed documentation, see `backend/README.md`
