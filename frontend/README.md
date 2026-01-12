# Cargo CPMS - Frontend

React + Vite frontend for the Cargo Project Management System.

## Requirements

- Node.js 16+ and npm
- Backend API running (see backend README)

## Installation

1. **Navigate to frontend directory**
   ```bash
   cd frontend
   ```

2. **Install dependencies**
   ```bash
   npm install
   ```

3. **Configure environment**
   - Copy `.env.example` to `.env`
   - Update `VITE_API_URL` if backend is running on a different URL:
     ```
     VITE_API_URL=http://localhost/cargo-cpms/backend/public
     ```

4. **Start development server**
   ```bash
   npm run dev
   ```

5. **Open browser**
   - Navigate to `http://localhost:3000`
   - Login with default credentials (see backend README)

## Build for Production

```bash
npm run build
```

The built files will be in the `dist` directory.

## Project Structure

```
frontend/
├── src/
│   ├── api/          # API client (axios)
│   ├── auth/         # Authentication provider & protected routes
│   ├── components/   # Reusable components (Layout, Sidebar, Topbar)
│   ├── pages/        # Page components
│   ├── App.jsx       # Main app component with routing
│   └── main.jsx      # Entry point
├── index.html
├── vite.config.js
├── tailwind.config.js
└── package.json
```

## Features

- **Role-Based Access Control**: Different views for Admin, Staff, Driver, and Customer
- **Dashboard**: Role-specific dashboards with KPIs and charts
- **Shipment Management**: Create, view, track, and manage shipments
- **User Management**: Admin can manage users (Admin only)
- **Vehicle & Route Management**: Staff can manage vehicles and routes
- **Invoice Management**: View and manage invoices
- **Reports**: Admin dashboard with analytics
- **Notifications**: Real-time notifications for important events

## Available Scripts

- `npm run dev` - Start development server
- `npm run build` - Build for production
- `npm run preview` - Preview production build

## Default Login Credentials

- **Admin**: admin@cpms.com / password123
- **Staff**: staff1@cpms.com / password123
- **Driver**: driver1@cpms.com / password123
- **Customer**: customer1@example.com / password123

## Troubleshooting

1. **API Connection Issues**: Check that backend is running and VITE_API_URL is correct
2. **CORS Errors**: Ensure backend CORS headers are configured
3. **Build Errors**: Clear node_modules and reinstall: `rm -rf node_modules && npm install`
