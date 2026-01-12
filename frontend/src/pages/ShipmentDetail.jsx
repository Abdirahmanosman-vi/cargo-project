import React, { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth/AuthProvider';
import api from '../api/axios';

const ShipmentDetail = () => {
  const { id } = useParams();
  const { user } = useAuth();
  const navigate = useNavigate();
  const [shipment, setShipment] = useState(null);
  const [timeline, setTimeline] = useState([]);
  const [loading, setLoading] = useState(true);
  const [statusUpdate, setStatusUpdate] = useState({ status: '', location_text: '', note: '' });
  const [showStatusModal, setShowStatusModal] = useState(false);

  useEffect(() => {
    fetchShipment();
    fetchTimeline();
  }, [id]);

  const fetchShipment = async () => {
    try {
      const response = await api.get(`/api/v1/shipments/${id}`);
      setShipment(response.data.data);
    } catch (error) {
      console.error('Failed to fetch shipment:', error);
    } finally {
      setLoading(false);
    }
  };

  const fetchTimeline = async () => {
    try {
      const response = await api.get(`/api/v1/shipments/${id}/timeline`);
      setTimeline(response.data.data || []);
    } catch (error) {
      console.error('Failed to fetch timeline:', error);
    }
  };

  const handleStatusUpdate = async () => {
    try {
      await api.post(`/api/v1/shipments/${id}/status`, statusUpdate);
      setShowStatusModal(false);
      setStatusUpdate({ status: '', location_text: '', note: '' });
      fetchShipment();
      fetchTimeline();
    } catch (error) {
      alert(error.response?.data?.message || 'Failed to update status');
    }
  };

  const handleApprove = async () => {
    if (!confirm('Approve this shipment?')) return;
    try {
      await api.post(`/api/v1/shipments/${id}/approve`);
      fetchShipment();
      fetchTimeline();
    } catch (error) {
      alert(error.response?.data?.message || 'Failed to approve');
    }
  };

  if (loading) {
    return <div className="flex items-center justify-center h-64">Loading...</div>;
  }

  if (!shipment) {
    return <div className="text-center">Shipment not found</div>;
  }

  return (
    <div>
      <div className="flex justify-between items-center mb-6">
        <h1 className="text-2xl font-bold">Shipment Details</h1>
        <button
          onClick={() => navigate('/shipments')}
          className="px-4 py-2 border rounded-lg hover:bg-gray-50"
        >
          Back to List
        </button>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div className="bg-white p-6 rounded-lg shadow">
          <h2 className="text-lg font-semibold mb-4">Shipment Information</h2>
          <div className="space-y-2">
            <div><strong>Tracking Number:</strong> {shipment.tracking_number}</div>
            <div><strong>Status:</strong> <span className="px-2 py-1 bg-blue-100 text-blue-800 rounded">{shipment.status}</span></div>
            <div><strong>Origin:</strong> {shipment.origin}</div>
            <div><strong>Destination:</strong> {shipment.destination}</div>
            <div><strong>Cargo Type:</strong> {shipment.cargo_type}</div>
            <div><strong>Weight:</strong> {shipment.weight_kg} kg</div>
            <div><strong>Volume:</strong> {shipment.volume_m3} m³</div>
            {shipment.shipment_cost && <div><strong>Cost:</strong> ${shipment.shipment_cost}</div>}
          </div>
        </div>

        <div className="bg-white p-6 rounded-lg shadow">
          <h2 className="text-lg font-semibold mb-4">Assignment</h2>
          <div className="space-y-2">
            {shipment.assigned_driver_id ? (
              <>
                <div><strong>Driver:</strong> {shipment.driver_first_name} {shipment.driver_last_name}</div>
                <div><strong>Vehicle:</strong> {shipment.vehicle_plate_no} ({shipment.vehicle_model})</div>
                <div><strong>Route:</strong> {shipment.route_name}</div>
              </>
            ) : (
              <div className="text-gray-500">Not assigned</div>
            )}
          </div>
        </div>
      </div>

      {(user?.role === 'staff' || user?.role === 'admin') && shipment.status === 'pending' && (
        <div className="mb-6">
          <button
            onClick={handleApprove}
            className="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 mr-2"
          >
            Approve Shipment
          </button>
        </div>
      )}

      {(user?.role === 'driver' || user?.role === 'staff' || user?.role === 'admin') && 
       ['assigned', 'picked_up', 'in_transit', 'at_warehouse'].includes(shipment.status) && (
        <div className="mb-6">
          <button
            onClick={() => setShowStatusModal(true)}
            className="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600"
          >
            Update Status
          </button>
        </div>
      )}

      <div className="bg-white p-6 rounded-lg shadow">
        <h2 className="text-lg font-semibold mb-4">Timeline</h2>
        <div className="space-y-4">
          {timeline.map((item, index) => (
            <div key={item.id} className="flex items-start">
              <div className="flex-shrink-0 w-2 h-2 bg-blue-500 rounded-full mt-2"></div>
              <div className="ml-4 flex-1">
                <div className="font-semibold">{item.status}</div>
                <div className="text-sm text-gray-600">{item.note}</div>
                {item.location_text && <div className="text-sm text-gray-500">Location: {item.location_text}</div>}
                <div className="text-xs text-gray-400 mt-1">
                  {new Date(item.created_at).toLocaleString()} by {item.first_name} {item.last_name}
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      {showStatusModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
          <div className="bg-white p-6 rounded-lg w-full max-w-md">
            <h3 className="text-lg font-semibold mb-4">Update Status</h3>
            <div className="space-y-4">
              <select
                value={statusUpdate.status}
                onChange={(e) => setStatusUpdate({ ...statusUpdate, status: e.target.value })}
                className="w-full px-3 py-2 border rounded-lg"
              >
                <option value="">Select Status</option>
                <option value="picked_up">Picked Up</option>
                <option value="in_transit">In Transit</option>
                <option value="at_warehouse">At Warehouse</option>
                <option value="delivered">Delivered</option>
              </select>
              <input
                type="text"
                placeholder="Location"
                value={statusUpdate.location_text}
                onChange={(e) => setStatusUpdate({ ...statusUpdate, location_text: e.target.value })}
                className="w-full px-3 py-2 border rounded-lg"
              />
              <textarea
                placeholder="Note"
                value={statusUpdate.note}
                onChange={(e) => setStatusUpdate({ ...statusUpdate, note: e.target.value })}
                className="w-full px-3 py-2 border rounded-lg"
                rows="3"
              />
              <div className="flex justify-end space-x-2">
                <button
                  onClick={() => setShowStatusModal(false)}
                  className="px-4 py-2 border rounded-lg"
                >
                  Cancel
                </button>
                <button
                  onClick={handleStatusUpdate}
                  className="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600"
                >
                  Update
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default ShipmentDetail;
