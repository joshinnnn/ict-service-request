# ICT Service Request System - Installation Guide

## Quick Start Guide

This guide will help you set up the ICT Service Request System on your local machine using Laravel Herd.

### Step 1: Prerequisites

Before you begin, ensure you have the following installed:

1. **Laravel Herd** - Download from [https://herd.laravel.com/](https://herd.laravel.com/)
2. **Node.js** (v18 or higher) - Download from [https://nodejs.org/](https://nodejs.org/)
3. **Git** (optional) - For version control

### Step 2: Project Setup

1. **Extract the project files** to a directory on your computer:
   ```
   C:\Users\joshy\ict-service-request\
   ```

### Step 3: Backend Setup (Laravel)

1. **Open your terminal** (Command Prompt or PowerShell) and navigate to the backend directory:
   ```bash
   cd C:\Users\joshy\ict-service-request\backend
   ```

2. **Install PHP dependencies** using Composer (included with Herd):
   ```bash
   composer install
   ```

3. **Create environment file**:
   ```bash
   copy .env.example .env
   ```

4. **Edit the `.env` file** with a text editor and configure your database:
   ```env
   APP_NAME="ICT Service Request System"
   APP_ENV=local
   APP_KEY=
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ict_service_request
   DB_USERNAME=root
   DB_PASSWORD=

   FRONTEND_URL=http://localhost:5173
   ```

5. **Generate application key**:
   ```bash
   php artisan key:generate
   ```

6. **Create the database**:
   - If using Laravel Herd, the database will be automatically managed
   - Otherwise, create a MySQL database named `ict_service_request`

7. **Run database migrations and seeders**:
   ```bash
   php artisan migrate --seed
   ```

   This will create all necessary tables and insert default user accounts.

8. **Start the Laravel development server**:
   ```bash
   php artisan serve
   ```

   The backend API will be running at `http://localhost:8000`

### Step 4: Frontend Setup (Vue.js)

1. **Open a NEW terminal window** and navigate to the frontend directory:
   ```bash
   cd C:\Users\joshy\ict-service-request\frontend
   ```

2. **Install Node.js dependencies**:
   ```bash
   npm install
   ```

   Wait for all packages to download and install (this may take a few minutes).

3. **Start the development server**:
   ```bash
   npm run dev
   ```

   The frontend will be running at `http://localhost:5173`

### Step 5: Access the System

1. **Open your web browser** and go to:
   ```
   http://localhost:5173
   ```

2. **Login with a test account**:

   **Administrator Account:**
   - Email: `admin@ictservice.local`
   - Password: `password123`

   **IT Personnel Account:**
   - Email: `it1@ictservice.local`
   - Password: `password123`

   **Regular User Account:**
   - Email: `user@ictservice.local`
   - Password: `password123`

## Troubleshooting

### Backend Issues

**Problem: "Class not found" error**
```bash
composer dump-autoload
```

**Problem: Database connection error**
- Ensure MySQL is running (Herd manages this automatically)
- Check your `.env` database credentials
- Verify the database exists

**Problem: Permission errors**
```bash
php artisan cache:clear
php artisan config:clear
```

### Frontend Issues

**Problem: "Module not found" error**
```bash
rm -rf node_modules
rm package-lock.json
npm install
```

**Problem: Port already in use**
- Change the port in `frontend/vite.config.js`:
  ```javascript
  server: {
    port: 5174, // Change to a different port
  }
  ```

**Problem: API connection error**
- Ensure the backend server is running
- Check that backend is accessible at `http://localhost:8000`

### General Issues

**Problem: Changes not reflecting**
- Clear browser cache (Ctrl + F5)
- Restart both servers
- Run `php artisan config:clear` and `php artisan cache:clear`

## Email Configuration (Optional)

To enable email notifications:

1. **For Development (Mailtrap)**:
   - Sign up at [https://mailtrap.io](https://mailtrap.io)
   - Get your SMTP credentials
   - Update `backend/.env`:
     ```env
     MAIL_MAILER=smtp
     MAIL_HOST=sandbox.smtp.mailtrap.io
     MAIL_PORT=2525
     MAIL_USERNAME=your_mailtrap_username
     MAIL_PASSWORD=your_mailtrap_password
     ```

2. **For Production (Gmail)**:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=your_email@gmail.com
   MAIL_PASSWORD=your_app_password
   MAIL_ENCRYPTION=tls
   ```

## Next Steps

1. **Change default passwords** for all test accounts
2. **Create real user accounts** for your organization
3. **Configure email notifications** for production use
4. **Customize divisions** if needed in the code
5. **Set up regular database backups**

## Getting Help

If you encounter any issues:

1. Check the Laravel logs: `backend/storage/logs/laravel.log`
2. Check the browser console for JavaScript errors (F12)
3. Ensure both servers (backend and frontend) are running
4. Verify all dependencies are installed correctly

## Commands Reference

### Backend Commands
```bash
# Start server
php artisan serve

# Run migrations
php artisan migrate

# Seed database
php artisan db:seed

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear

# View routes
php artisan route:list
```

### Frontend Commands
```bash
# Install dependencies
npm install

# Start dev server
npm run dev

# Build for production
npm run build

# Preview production build
npm run preview
```

## System Requirements

- **PHP**: 8.2 or higher
- **MySQL**: 5.7 or higher
- **Node.js**: 18 or higher
- **RAM**: 4GB minimum
- **Disk Space**: 500MB minimum

## Default System Access

After installation, the system provides:

- **3 User Roles**: Admin, IT Personnel, Regular User
- **4 Test Accounts**: Ready to use for testing
- **Sample Divisions**: Pre-configured organizational units
- **ICT Task Types**: 10 common request categories

You can now start using the system!
