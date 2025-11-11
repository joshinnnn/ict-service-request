# ICT Service Request System

A comprehensive web-based ICT service request management system built with Laravel (Backend) and Vue.js (Frontend).

## Features

### User Features
- User registration and authentication
- Submit ICT service requests with detailed information
- Track request status (Pending, In Progress, Resolved, Closed)
- View request history
- Email notifications for status updates

### IT Personnel Features
- View all service requests
- Assign requests to IT staff
- Update request status and priority
- Add notes to requests
- Filter and search requests
- View activity logs
- Access reports and analytics

### System Administrator Features
- All IT Personnel features
- User management (Create, Read, Update, Delete)
- Role-based access control
- Manage user permissions
- System-wide analytics

## Technology Stack

### Backend
- **Framework**: Laravel 11.x
- **Database**: MySQL (via Laravel Herd)
- **Authentication**: Laravel Sanctum
- **Email**: Laravel Mail

### Frontend
- **Framework**: Vue.js 3
- **State Management**: Pinia
- **Routing**: Vue Router
- **HTTP Client**: Axios
- **Build Tool**: Vite

## Installation

### Prerequisites
- PHP 8.2 or higher
- Composer
- Node.js 18 or higher
- npm or yarn
- Laravel Herd (or MySQL server)

### Backend Setup

1. Navigate to the backend directory:
```bash
cd backend
```

2. Install dependencies:
```bash
composer install
```

3. Copy the environment file:
```bash
cp .env.example .env
```

4. Configure your database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ict_service_request
DB_USERNAME=root
DB_PASSWORD=
```

5. Generate application key:
```bash
php artisan key:generate
```

6. Run migrations and seed the database:
```bash
php artisan migrate --seed
```

7. Start the Laravel development server:
```bash
php artisan serve
```

The backend will be available at `http://localhost:8000`

### Frontend Setup

1. Navigate to the frontend directory:
```bash
cd frontend
```

2. Install dependencies:
```bash
npm install
```

3. Start the development server:
```bash
npm run dev
```

The frontend will be available at `http://localhost:5173`

## Default User Accounts

After seeding the database, you can login with these test accounts:

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@ictservice.local | password123 |
| IT Personnel | it1@ictservice.local | password123 |
| IT Personnel | it2@ictservice.local | password123 |
| User | user@ictservice.local | password123 |

## System Configuration

### Division Options
The system includes the following divisions:
- AD-Proper
- AD-Personnel Section
- AD-AMS
- AD-GSU
- AD-Procurement
- AD-Payroll
- CLMD
- COA
- ESSD
- FD
- FTAD
- QAD
- ORD-Proper
- ORD-ICTU
- ORD-Legal
- ORD-PAU
- PPRD

### ICT Task Types
Available task/problem categories:
- ICT Device/Equipment Inspection
- IT Hardware Installation
- IT Hardware Troubleshooting
- IT Software Installation
- IT Software Troubleshooting
- IT Technical Support/Assistance
- IT Network Troubleshooting
- Printer Troubleshooting
- Virus/Malware Removal
- Others

## Email Configuration

To enable email notifications, configure your mail settings in `backend/.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@ictservice.local"
MAIL_FROM_NAME="ICT Service Request System"
```

For production, use a proper SMTP service like:
- Gmail SMTP
- SendGrid
- Mailgun
- Amazon SES

## API Endpoints

### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - User login
- `POST /api/logout` - User logout
- `GET /api/me` - Get authenticated user

### Service Requests
- `GET /api/service-requests` - List all requests (with filters)
- `POST /api/service-requests` - Create new request
- `GET /api/service-requests/{id}` - Get request details
- `PUT /api/service-requests/{id}` - Update request (IT/Admin only)
- `DELETE /api/service-requests/{id}` - Delete request (Admin only)
- `GET /api/service-requests/statistics` - Get statistics
- `POST /api/service-requests/{id}/notes` - Add note to request

### User Management (Admin Only)
- `GET /api/users` - List all users
- `POST /api/users` - Create new user
- `GET /api/users/{id}` - Get user details
- `PUT /api/users/{id}` - Update user
- `DELETE /api/users/{id}` - Delete user
- `GET /api/users/it-personnel` - Get IT personnel list

## Database Schema

### Tables
- **roles** - User roles (admin, it_personnel, user)
- **users** - User accounts
- **service_requests** - ICT service requests
- **request_activities** - Activity logs for requests

### Key Relationships
- User belongs to a Role
- ServiceRequest belongs to a User (requester)
- ServiceRequest belongs to a User (assigned IT personnel)
- RequestActivity belongs to ServiceRequest
- RequestActivity belongs to User (who performed the action)

## User Roles & Permissions

### User (Regular)
- Submit service requests
- View own requests
- Track request status

### IT Personnel
- All User permissions
- View all service requests
- Assign requests to self or others
- Update request status and priority
- Add notes to requests
- View reports and analytics

### Admin
- All IT Personnel permissions
- User management (CRUD)
- Delete service requests
- Access all system features

## Features Overview

### Request Management
- Automatic ticket number generation (format: ICT-YYYYMMDD-####)
- Status tracking (Pending → In Progress → Resolved → Closed)
- Priority levels (Low, Medium, High, Urgent)
- Assignment to IT personnel
- Activity logging

### Notifications
- Email notifications on request creation
- Status change notifications
- Assignment notifications
- Resolution notifications

### Reports & Analytics
- Total requests overview
- Status breakdown
- Priority distribution
- Task type statistics
- Division-wise analysis
- Customizable date ranges

### Search & Filtering
- Search by ticket number, name, email, description
- Filter by status, priority, division
- Filter by assigned personnel
- IT Personnel can view only assigned requests

## Security Features

- Password hashing using bcrypt
- API authentication using Laravel Sanctum
- Role-based access control
- CORS protection
- SQL injection prevention
- XSS protection
- CSRF protection

## Development

### Backend Structure
```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Models/
│   ├── Notifications/
│   └── Observers/
├── database/
│   ├── migrations/
│   └── seeders/
└── routes/
    └── api.php
```

### Frontend Structure
```
frontend/
├── src/
│   ├── assets/
│   ├── components/
│   ├── router/
│   ├── services/
│   ├── stores/
│   └── views/
└── package.json
```

## Production Deployment

### Backend
1. Set `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure proper database credentials
4. Run `php artisan config:cache`
5. Run `php artisan route:cache`
6. Set up proper web server (Apache/Nginx)
7. Configure SSL certificate

### Frontend
1. Update API base URL in production
2. Run `npm run build`
3. Deploy the `dist` folder to your web server
4. Configure proper routing for SPA

## Troubleshooting

### Common Issues

**Database connection error**
- Ensure MySQL is running
- Check database credentials in `.env`
- Verify database exists

**CORS errors**
- Check Laravel CORS configuration
- Ensure frontend URL is in allowed origins

**Email not sending**
- Verify SMTP credentials
- Check mail queue if using queues
- Test with Mailtrap for development

**API 401 Unauthorized**
- Check if token is valid
- Verify Sanctum configuration
- Clear browser cache/localStorage

## Support & Maintenance

### Logs
- Laravel logs: `backend/storage/logs/`
- Browser console for frontend errors

### Database Backup
```bash
php artisan backup:run
```

### Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

## License

This project is proprietary software developed for internal use.

## Contact

For technical support or inquiries, please contact the ICT Unit.
