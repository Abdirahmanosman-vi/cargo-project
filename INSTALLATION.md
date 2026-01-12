# CPMS Installation Guide

## Quick Start (Windows with XAMPP)

### Step 1: Database Setup
1. Start XAMPP Control Panel
2. Start MySQL service
3. Open phpMyAdmin: http://localhost/phpmyadmin
4. Click "New" to create a database
5. Name it: `cargo_cpms`
6. Click "Import" tab
7. Select `database/schema.sql` → Click "Go"
8. Select `database/seed.sql` → Click "Go"

### Step 2: Backend Setup
1. Copy the entire `backend` folder to: `C:\xampp\htdocs\cargo-cpms\backend`
2. Navigate to `backend` folder
3. Copy `.env.example` to `.env`
4. Edit `.env` file:
   ```
   DB_HOST=localhost
   DB_NAME=cargo_cpms
   DB_USER=root
   DB_PASS=          (leave empty if no password)
   JWT_SECRET=change-this-to-random-string-in-production
   ```
5. Create `uploads` folder in `backend` directory
6. Start Apache in XAMPP

### Step 3: Frontend Setup
1. Open Command Prompt or PowerShell
2. Navigate to `frontend` folder:
   ```bash
   cd frontend
   ```
3. Install dependencies:
   ```bash
   npm install
   ```
4. Copy `.env.example` to `.env`
5. Edit `.env` if needed (usually default is fine)
6. Start development server:
   ```bash
   npm run dev
   ```

### Step 4: Access Application
- Frontend: http://localhost:3000
- Backend API: http://localhost/cargo-cpms/backend/public/api/v1/auth/login

### Step 5: Login
Use these credentials (all passwords are `password123`):
- **Admin**: admin@cpms.com
- **Staff**: staff1@cpms.com  
- **Driver**: driver1@cpms.com
- **Customer**: customer1@example.com

## Troubleshooting

### Database Connection Error
- Check MySQL is running in XAMPP
- Verify database name in `.env` matches created database
- Check DB_USER and DB_PASS in `.env`

### 404 Errors on API
- Ensure Apache mod_rewrite is enabled
- Check `.htaccess` file exists in `backend/public/`
- Verify backend path: `C:\xampp\htdocs\cargo-cpms\backend`

### Frontend Can't Connect to API
- Check backend is running (Apache started)
- Verify `VITE_API_URL` in `frontend/.env`
- Check browser console for CORS errors

### File Upload Errors
- Ensure `backend/uploads` folder exists
- Check folder has write permissions
- Verify MAX_FILE_SIZE in backend config (default: 10MB)

## Verification

Test the API:
```bash
curl -X POST http://localhost/cargo-cpms/backend/public/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"admin@cpms.com\",\"password\":\"password123\"}"
```

You should receive a JSON response with access_token.

## Next Steps

1. Change default passwords
2. Update JWT_SECRET in production
3. Configure proper CORS origins
4. Set up SSL/HTTPS for production
5. Configure proper file upload limits
6. Set up backup for database

## Support

See `backend/README.md` and `frontend/README.md` for detailed documentation.
