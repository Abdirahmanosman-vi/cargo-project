import React, { useState, useEffect } from 'react';
import { useAuth } from '../auth/AuthProvider';
import { useNavigate } from 'react-router-dom';
import api from '../api/axios';
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer, PieChart, Pie, Cell } from 'recharts';

const Dashboard = () => {
  const { user } = useAuth();
  const navigate = useNavigate();
  const [kpis, setKpis] = useState(null);
  const [statusData, setStatusData] = useState([]);
  const [revenueData, setRevenueData] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchDashboardData();
  }, []);

  const fetchDashboardData = async () => {
    try {
      if (user?.role === 'admin') {
        const [kpisRes, statusRes, revenueRes] = await Promise.all([
          api.get('/api/v1/reports/kpis'),
          api.get('/api/v1/reports/shipments-status'),
          api.get('/api/v1/reports/revenue?from=' + new Date(new Date().setDate(1)).toISOString().split('T')[0])
        ]);
        setKpis(kpisRes.data.data);
        setStatusData(statusRes.data.data);
        setRevenueData(revenueRes.data.data);
      } else {
        const shipmentsRes = await api.get('/api/v1/shipments?limit=10');
        setKpis({ shipments: shipmentsRes.data.data.shipments });
      }
    } catch (error) {
      console.error('Failed to fetch dashboard data:', error);
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return <div className="flex items-center justify-center h-64">Loading...</div>;
  }

  const COLORS = ['#0088FE', '#00C49F', '#FFBB28', '#FF8042', '#8884d8'];

  return (
    <div>
      <h1 className="text-2xl font-bold mb-6">Dashboard</h1>
      
      {user?.role === 'admin' && kpis && (
        <>
          <div className="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div className="bg-white p-6 rounded-lg shadow">
              <div className="text-gray-600 text-sm">Total Shipments</div>
              <div className="text-3xl font-bold mt-2">{kpis.total_shipments || 0}</div>
            </div>
            <div className="bg-white p-6 rounded-lg shadow">
              <div className="text-gray-600 text-sm">Delivered</div>
              <div className="text-3xl font-bold mt-2 text-green-600">{kpis.delivered || 0}</div>
            </div>
            <div className="bg-white p-6 rounded-lg shadow">
              <div className="text-gray-600 text-sm">In Transit</div>
              <div className="text-3xl font-bold mt-2 text-blue-600">{kpis.in_transit || 0}</div>
            </div>
            <div className="bg-white p-6 rounded-lg shadow">
              <div className="text-gray-600 text-sm">Total Revenue</div>
              <div className="text-3xl font-bold mt-2 text-green-600">${(kpis.total_revenue || 0).toFixed(2)}</div>
            </div>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div className="bg-white p-6 rounded-lg shadow">
              <h3 className="text-lg font-semibold mb-4">Shipments by Status</h3>
              <ResponsiveContainer width="100%" height={300}>
                <PieChart>
                  <Pie
                    data={statusData}
                    dataKey="count"
                    nameKey="status"
                    cx="50%"
                    cy="50%"
                    outerRadius={80}
                    label
                  >
                    {statusData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                    ))}
                  </Pie>
                  <Tooltip />
                  <Legend />
                </PieChart>
              </ResponsiveContainer>
            </div>

            <div className="bg-white p-6 rounded-lg shadow">
              <h3 className="text-lg font-semibold mb-4">Revenue Trend</h3>
              <ResponsiveContainer width="100%" height={300}>
                <BarChart data={revenueData}>
                  <CartesianGrid strokeDasharray="3 3" />
                  <XAxis dataKey="date" />
                  <YAxis />
                  <Tooltip />
                  <Legend />
                  <Bar dataKey="revenue" fill="#8884d8" />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>
        </>
      )}

      {(user?.role === 'staff' || user?.role === 'driver' || user?.role === 'customer') && (
        <div className="bg-white p-6 rounded-lg shadow">
          <h2 className="text-xl font-semibold mb-4">Recent Shipments</h2>
          <button
            onClick={() => navigate('/shipments')}
            className="mb-4 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600"
          >
            View All Shipments
          </button>
          {kpis?.shipments && kpis.shipments.length > 0 ? (
            <div className="overflow-x-auto">
              <table className="min-w-full">
                <thead>
                  <tr className="border-b">
                    <th className="text-left p-2">Tracking #</th>
                    <th className="text-left p-2">Origin</th>
                    <th className="text-left p-2">Destination</th>
                    <th className="text-left p-2">Status</th>
                  </tr>
                </thead>
                <tbody>
                  {kpis.shipments.map((shipment) => (
                    <tr key={shipment.id} className="border-b hover:bg-gray-50">
                      <td className="p-2">
                        <a
                          href={`/shipments/${shipment.id}`}
                          className="text-blue-500 hover:underline"
                        >
                          {shipment.tracking_number}
                        </a>
                      </td>
                      <td className="p-2">{shipment.origin}</td>
                      <td className="p-2">{shipment.destination}</td>
                      <td className="p-2">
                        <span className={`px-2 py-1 rounded text-xs ${
                          shipment.status === 'delivered' ? 'bg-green-100 text-green-800' :
                          shipment.status === 'in_transit' ? 'bg-blue-100 text-blue-800' :
                          'bg-yellow-100 text-yellow-800'
                        }`}>
                          {shipment.status}
                        </span>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <p className="text-gray-500">No shipments found</p>
          )}
        </div>
      )}
    </div>
  );
};

export default Dashboard;
