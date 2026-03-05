# Microfinance System - Database Backend Setup

## Overview
This backend provides a MySQL database and PHP REST API for the Microfinance application.

## Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB 10.3+)
- Web Server (Apache, Nginx, or PHP built-in server)

## Installation Steps

### 1. Database Setup

#### Step 1.1: Create Database
Open your MySQL client and run the schema file:

```bash
mysql -u root -p < backend/config/database.sql
```

Or manually log into MySQL and execute the SQL from `backend/config/database.sql`

#### Step 1.2: Verify Database Created
```sql
USE microfinance_db;
SHOW TABLES;
```

You should see the following tables:
- users
- members
- savings
- transactions
- communications
- configurations
- social_performance
- consolidation_reports
- security_logs
- notifications

### 2. Environment Configuration

#### Step 2.1: Copy Environment File
```bash
cp .env.example.php .env.php
```

#### Step 2.2: Update Database Credentials
Edit `.env.php` and update with your MySQL credentials:

```php
putenv('DB_HOST=localhost');
putenv('DB_PORT=3306');
putenv('DB_USER=root');  // Your MySQL username
putenv('DB_PASS=');      // Your MySQL password
putenv('DB_NAME=microfinance_db');
```

### 3. Running the Application

#### Option A: Using PHP Built-in Server (Development)
```bash
cd microfinance-main
php -S localhost:8000
```

Access the application at: `http://localhost:8000`

#### Option B: Using Apache/Nginx
Configure your web server to serve from the `microfinance-main` directory.

## API Endpoints

### Authentication
- **Register User**: `POST /backend/api/auth.php?action=register`
- **Login**: `POST /backend/api/auth.php?action=login`
- **Get Profile**: `GET /backend/api/auth.php?action=profile`
- **Logout**: `POST /backend/api/auth.php?action=logout`

### Members
- **Get All Members**: `GET /backend/api/members.php`
- **Get Single Member**: `GET /backend/api/members.php/{id}`
- **Create Member**: `POST /backend/api/members.php`
- **Update Member**: `PUT /backend/api/members.php/{id}`
- **Delete Member**: `DELETE /backend/api/members.php/{id}`

### Savings
- **Get All Savings**: `GET /backend/api/savings.php`
- **Get Single Savings**: `GET /backend/api/savings.php/{id}`
- **Create Savings Account**: `POST /backend/api/savings.php`
- **Update Savings**: `PUT /backend/api/savings.php/{id}`

### Transactions
- **Get All Transactions**: `GET /backend/api/transactions.php`
- **Get Single Transaction**: `GET /backend/api/transactions.php/{id}`
- **Create Transaction**: `POST /backend/api/transactions.php`

### Communications
- **Get All Communications**: `GET /backend/api/communications.php`
- **Get Single Communication**: `GET /backend/api/communications.php/{id}`
- **Create Communication**: `POST /backend/api/communications.php`
- **Update Communication**: `PUT /backend/api/communications.php/{id}`

## Request/Response Format

### Successful Response (200)
```json
{
    "success": true,
    "message": "Operation successful",
    "data": {
        // Response data
    }
}
```

### Error Response (4xx/5xx)
```json
{
    "success": false,
    "message": "Error description",
    "errors": null
}
```

## Example API Usage

### Register a User
```bash
curl -X POST http://localhost:8000/backend/api/auth.php?action=register \
  -H "Content-Type: application/json" \
  -d '{
    "username": "john_doe",
    "email": "john@example.com",
    "password": "secure_password",
    "full_name": "John Doe",
    "role": "member"
  }'
```

### Create a Member
```bash
curl -X POST http://localhost:8000/backend/api/members.php \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "member_code": "MEM001",
    "date_joined": "2024-01-15",
    "address": "123 Main St",
    "city": "Springfield"
  }'
```

### Create a Savings Account
```bash
curl -X POST http://localhost:8000/backend/api/savings.php \
  -H "Content-Type: application/json" \
  -d '{
    "member_id": 1,
    "account_number": "SAV001",
    "opening_date": "2024-01-15",
    "interest_rate": 5.00,
    "balance": 1000.00
  }'
```

### Record a Transaction
```bash
curl -X POST http://localhost:8000/backend/api/transactions.php \
  -H "Content-Type: application/json" \
  -d '{
    "savings_id": 1,
    "amount": 500.00,
    "transaction_type": "deposit",
    "description": "Monthly savings deposit"
  }'
```

## Frontend Integration

Update your JavaScript files to call the API endpoints instead of using localStorage:

### Example: Fetch Members
```javascript
fetch('http://localhost:8000/backend/api/members.php')
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      console.log('Members:', data.data);
    } else {
      console.error('Error:', data.message);
    }
  })
  .catch(error => console.error('Request failed:', error));
```

## File Structure

```
backend/
├── api/
│   ├── auth.php              # Authentication endpoints
│   ├── members.php           # Members CRUD operations
│   ├── savings.php           # Savings account operations
│   ├── transactions.php      # Transaction recording
│   └── communications.php    # Communications management
├── config/
│   ├── database.sql          # Database schema
│   ├── db_connect.php        # Database connection
│   └── ApiResponse.php       # Response handler class
└── README.md                 # This file
```

## Database Schema Highlights

### Users Table
- Manages user accounts with roles (admin, officer, member, viewer)
- Password hashing with bcrypt
- Status tracking (active, inactive, suspended)

### Members Table
- Linked to users table
- Unique member codes
- Profile information (address, city, etc.)

### Savings Table
- Member savings accounts
- Interest rate tracking
- Balance management

### Transactions Table
- Records all account transactions
- Types: deposit, withdrawal, interest, fee
- Maintains balance history

### Communications Table
- Announcement and notification management
- Supports different message types
- JSON-based recipient management

## Security Notes

1. **Environment Variables**: Keep `.env.php` out of version control
2. **CORS**: Update `CORS_ORIGIN` in configuration for production
3. **Password**: Use `password_hash()` for storing passwords (already implemented)
4. **Input Validation**: All endpoints validate input before processing
5. **SQL Injection Prevention**: Uses prepared statements throughout
6. **Transactions**: Database transactions ensure data consistency

## Troubleshooting

### Database Connection Error
- Check MySQL is running: `mysql -u root -p`
- Verify credentials in `.env.php`
- Ensure database exists: `mysql -u root -p -e "SHOW DATABASES;"`

### Empty Response from API
- Check PHP error logs
- Verify content-type headers are set
- Ensure database tables are created

### CORS Errors
- Update `Access-Control-Allow-Origin` in API files
- For development, use `*` (change for production)

### Session Issues
- Ensure PHP session directory is writable
- Check `session.save_path` in php.ini

## Next Steps

1. Update frontend JavaScript files to use API endpoints
2. Implement user authentication in the UI
3. Add more API endpoints for other modules (reports, settings, etc.)
4. Set up database backups
5. Configure for production environment

## Support

For issues or questions, refer to the main project README or contact the development team.
