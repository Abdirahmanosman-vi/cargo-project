# Cargo CPMS - Backend API

PHP 8+ REST API backend for the Cargo Project Management System.

## Requirements

- PHP 8.0 or higher
- XAMPP (Apache + MySQL)
- MySQL 8.0 or higher
- Composer (optional, for JWT library if needed)

## Installation

1. **Place backend folder in XAMPP htdocs**
   ```
   Copy the backend folder to: C:\xampp\htdocs\cargo-cpms\backend
   ```

2. **Create Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `cargo_cpms`
   - Import `database/schema.sql`
   - Import `database/seed.sql`

3. **Configure Environment**
   - Copy `.env.example` to `.env` in the backend root directory
   - Update database credentials if needed:
     ```
     DB_HOST=localhost
     DB_NAME=cargo_cpms
     DB_USER=root
     DB_PASS=your_password_if_set
     ```
   - Set a strong JWT_SECRET (random string)

4. **Create Uploads Directory**
   - Create `uploads` folder in backend root
   - Set permissions: `chmod 755 uploads` (Linux/Mac) or ensure write permissions (Windows)

5. **Start XAMPP**
   - Start Apache
   - Start MySQL

## API Endpoints

Base URL: `http://localhost/cargo-cpms/backend/public`

### Authentication
- `POST /api/v1/auth/login` - Login
- `POST /api/v1/auth/register` - Register (customer only)
- `POST /api/v1/auth/refresh` - Refresh token
- `POST /api/v1/auth/logout` - Logout

### Shipments
- `GET /api/v1/shipments` - List shipments (with filters)
- `POST /api/v1/shipments` - Create shipment
- `GET /api/v1/shipments/:id` - Get shipment details
- `PATCH /api/v1/shipments/:id` - Update shipment
- `POST /api/v1/shipments/:id/approve` - Approve shipment (staff/admin)
- `POST /api/v1/shipments/:id/assign` - Assign driver/vehicle/route (staff/admin)
- `POST /api/v1/shipments/:id/status` - Update status
- `GET /api/v1/shipments/:id/timeline` - Get status timeline

### Users (Admin only)
- `GET /api/v1/users` - List users
- `POST /api/v1/users` - Create user
- `GET /api/v1/users/:id` - Get user
- `PATCH /api/v1/users/:id` - Update user
- `DELETE /api/v1/users/:id` - Delete user

### Vehicles (Staff/Admin)
- `GET /api/v1/vehicles` - List vehicles
- `POST /api/v1/vehicles` - Create vehicle
- `GET /api/v1/vehicles/:id` - Get vehicle
- `PATCH /api/v1/vehicles/:id` - Update vehicle
- `DELETE /api/v1/vehicles/:id` - Delete vehicle (admin only)

### Routes (Staff/Admin)
- `GET /api/v1/routes` - List routes
- `POST /api/v1/routes` - Create route
- `GET /api/v1/routes/:id` - Get route
- `PATCH /api/v1/routes/:id` - Update route
- `DELETE /api/v1/routes/:id` - Delete route (admin only)

### Invoices
- `GET /api/v1/invoices` - List invoices
- `GET /api/v1/invoices/:id` - Get invoice
- `POST /api/v1/shipments/:id/invoice` - Create invoice (staff/admin)

### Payments (Staff/Admin)
- `GET /api/v1/invoices/:id/payments` - List payments
- `POST /api/v1/invoices/:id/payments` - Record payment

### Documents
- `GET /api/v1/shipments/:id/documents` - List documents
- `POST /api/v1/shipments/:id/documents` - Upload document
- `GET /api/v1/documents/:id/download` - Download document

### Notifications
- `GET /api/v1/notifications` - List notifications
- `POST /api/v1/notifications/:id/read` - Mark as read

### Reports (Admin only)
- `GET /api/v1/reports/kpis` - Get KPIs
- `GET /api/v1/reports/revenue` - Revenue report
- `GET /api/v1/reports/shipments-status` - Status distribution
- `GET /api/v1/reports/performance` - Performance metrics

### Export (Staff/Admin)
- `GET /api/v1/shipments/export/csv` - Export shipments to CSV

## Authentication

All protected endpoints require a Bearer token in the Authorization header:
```
Authorization: Bearer <access_token>
```

## Response Format

All responses follow this format:
```json
{
  "success": true,
  "message": "Success message",
  "data": { ... }
}
```

Error responses:
```json
{
  "success": false,
  "message": "Error message",
  "errors": { ... }
}
```

## Default Login Credentials

From seed data:
- **Admin**: admin@cpms.com / password123
- **Staff**: staff1@cpms.com / password123
- **Driver**: driver1@cpms.com / password123
- **Customer**: customer1@example.com / password123

## Troubleshooting

1. **CORS Issues**: Ensure Apache mod_rewrite is enabled
2. **Database Connection**: Check .env file and MySQL service
3. **File Uploads**: Ensure uploads directory has write permissions
4. **JWT Errors**: Verify JWT_SECRET is set in .env

## Notes

- All passwords in seed data are: `password123`
- JWT tokens expire after 1 hour (access) or 7 days (refresh)
- File uploads are limited to 10MB
- All timestamps are in UTC
