# Cargo Project Management System (CPMS)

A complete, production-ready cargo shipment management system built with PHP (Backend) + React (Frontend) + MySQL.

## Features

- **Role-Based Access Control**: Admin, Staff, Driver, and Customer roles with appropriate permissions
- **Shipment Management**: Complete lifecycle from creation to delivery
- **Vehicle & Route Management**: Assign drivers, vehicles, and routes to shipments
- **Billing & Invoicing**: Automatic invoice generation and payment tracking
- **Document Management**: Upload and download shipment documents
- **Real-time Notifications**: In-app notifications for important events
- **Reports & Analytics**: Dashboard with KPIs, charts, and performance metrics
- **Audit Logging**: Track all critical actions

## Tech Stack

### Backend
- PHP 8+ (Vanilla PHP, no framework)
- MySQL 8.0+
- JWT Authentication
- REST API (JSON)

### Frontend
- React 18
- Vite
- React Router
- Tailwind CSS
- Recharts (for charts)
- Axios

## Quick Start

### Prerequisites
- XAMPP (Apache + MySQL)
- Node.js 16+ and npm
- PHP 8.0+

### Installation Steps

1. **Clone/Download the project**
   ```
   Place the cargo-cpms folder in your desired location
   ```

2. **Database Setup**
   - Start XAMPP MySQL service
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create database: `cargo_cpms`
   - Import `database/schema.sql`
   - Import `database/seed.sql`

3. **Backend Setup**
   ```bash
   cd backend
   cp .env.example .env
   # Edit .env with your database credentials
   ```
   - Place backend folder in XAMPP htdocs: `C:\xampp\htdocs\cargo-cpms\backend`
   - Create `uploads` folder in backend root
   - Start Apache in XAMPP

4. **Frontend Setup**
   ```bash
   cd frontend
   npm install
   cp .env.example .env
   # Edit .env if needed
   npm run dev
   ```

5. **Access the Application**
   - Frontend: http://localhost:3000
   - Backend API: http://localhost/cargo-cpms/backend/public

## Default Login Credentials

All passwords are: `password123`

- **Admin**: admin@cpms.com
- **Staff**: staff1@cpms.com
- **Driver**: driver1@cpms.com
- **Customer**: customer1@example.com

## Project Structure

```
cargo-cpms/
├── backend/
│   ├── public/          # Entry point (index.php)
│   ├── src/
│   │   ├── config/      # Database & environment config
│   │   ├── controllers/ # API controllers
│   │   ├── models/      # Data models
│   │   ├── middleware/  # Auth & RBAC middleware
│   │   └── utils/       # Utilities (JWT, response, validator, upload)
│   ├── uploads/         # File uploads directory
│   └── .env            # Environment configuration
├── frontend/
│   ├── src/
│   │   ├── api/        # API client
│   │   ├── auth/       # Auth provider & protected routes
│   │   ├── components/ # Reusable components
│   │   └── pages/      # Page components
│   └── package.json
└── database/
    ├── schema.sql      # Database schema
    └── seed.sql        # Sample data
```

## User Roles & Permissions

### Admin
- Full system access
- User management
- System settings
- All reports and analytics

### Staff
- Create and approve shipments
- Assign drivers/vehicles/routes
- Manage invoices and payments
- View all shipments

### Driver
- View assigned shipments only
- Update shipment status
- Upload proof of delivery

### Customer
- Create shipment requests
- Track own shipments
- View invoices and receipts
- Download documents

## API Documentation

See `backend/README.md` for complete API documentation.

## Development

### Backend
- All API endpoints are under `/api/v1/`
- JWT tokens expire after 1 hour (refresh tokens: 7 days)
- File uploads limited to 10MB
- All responses are JSON format

### Frontend
- Uses React Router for navigation
- Protected routes based on user role
- Axios interceptors handle authentication
- Tailwind CSS for styling

## Security Features

- JWT-based authentication
- Password hashing with PHP password_hash()
- Role-based access control (RBAC)
- Input validation and sanitization
- SQL injection prevention (PDO prepared statements)
- File upload validation
- CORS configuration

## License

This project is provided as-is for educational and commercial use.

## Support

For issues or questions, please refer to the README files in backend/ and frontend/ directories.
