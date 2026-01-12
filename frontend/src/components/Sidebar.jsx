import React from 'react';
import { Link, useLocation } from 'react-router-dom';
import { useAuth } from '../auth/AuthProvider';

const Sidebar = () => {
  const { user } = useAuth();
  const location = useLocation();

  const isActive = (path) => location.pathname === path;

  const menuItems = [
    { path: '/dashboard', label: 'Dashboard', icon: '📊', roles: ['admin', 'staff', 'driver', 'customer'] },
    { path: '/shipments', label: 'Shipments', icon: '📦', roles: ['admin', 'staff', 'driver', 'customer'] },
    { path: '/users', label: 'Users', icon: '👥', roles: ['admin'] },
    { path: '/vehicles', label: 'Vehicles', icon: '🚚', roles: ['admin', 'staff'] },
    { path: '/routes', label: 'Routes', icon: '🗺️', roles: ['admin', 'staff'] },
    { path: '/invoices', label: 'Invoices', icon: '💰', roles: ['admin', 'staff', 'customer'] },
    { path: '/reports', label: 'Reports', icon: '📈', roles: ['admin'] },
    { path: '/profile', label: 'Profile', icon: '⚙️', roles: ['admin', 'staff', 'driver', 'customer'] },
  ];

  const filteredMenuItems = menuItems.filter(item => item.roles.includes(user?.role));

  return (
    <div className="w-64 bg-gray-800 text-white flex flex-col">
      <div className="p-6 border-b border-gray-700">
        <h1 className="text-xl font-bold">Cargo CPMS</h1>
      </div>
      <nav className="flex-1 p-4">
        <ul className="space-y-2">
          {filteredMenuItems.map((item) => (
            <li key={item.path}>
              <Link
                to={item.path}
                className={`flex items-center px-4 py-3 rounded-lg transition-colors ${
                  isActive(item.path)
                    ? 'bg-gray-700 text-white'
                    : 'text-gray-300 hover:bg-gray-700 hover:text-white'
                }`}
              >
                <span className="mr-3">{item.icon}</span>
                <span>{item.label}</span>
              </Link>
            </li>
          ))}
        </ul>
      </nav>
      <div className="p-4 border-t border-gray-700">
        <div className="text-sm text-gray-400">
          <div className="font-semibold text-white">{user?.first_name} {user?.last_name}</div>
          <div className="text-xs mt-1 capitalize">{user?.role}</div>
        </div>
      </div>
    </div>
  );
};

export default Sidebar;
