-- CPMS Seed Data
USE `cargo_cpms`;

-- Insert Users
-- Password for all: password123 (hashed with password_hash)
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `phone`, `status`) VALUES
('admin', 'admin@cpms.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'admin', 'Admin', 'User', '+1234567890', 'active'),
('staff1', 'staff1@cpms.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'staff', 'John', 'Staff', '+1234567891', 'active'),
('staff2', 'staff2@cpms.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'staff', 'Jane', 'Operator', '+1234567892', 'active'),
('driver1', 'driver1@cpms.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'driver', 'Mike', 'Driver', '+1234567893', 'active'),
('driver2', 'driver2@cpms.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'driver', 'Tom', 'Smith', '+1234567894', 'active'),
('customer1', 'customer1@example.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'customer', 'Alice', 'Customer', '+1234567895', 'active'),
('customer2', 'customer2@example.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'customer', 'Bob', 'Buyer', '+1234567896', 'active'),
('customer3', 'customer3@example.com', '$2y$10$FQnkQWKZZaaQrrXfBHYhqeFzPjuxZpq1D58Ri1swElLBdBJOQKEf2', 'customer', 'Charlie', 'Client', '+1234567897', 'active');

-- Insert Customer Profiles
INSERT INTO `customer_profiles` (`user_id`, `company_name`, `address`, `city`, `country`, `tax_id`) VALUES
(6, 'ABC Trading Co.', '123 Main St', 'New York', 'USA', 'TAX123456'),
(7, 'XYZ Logistics', '456 Commerce Ave', 'Los Angeles', 'USA', 'TAX789012'),
(8, 'Global Imports Ltd', '789 Business Blvd', 'Chicago', 'USA', 'TAX345678');

-- Insert Routes
INSERT INTO `routes` (`name`, `origin_city`, `destination_city`, `distance_km`, `estimated_days`, `status`) VALUES
('NYC-LA Express', 'New York', 'Los Angeles', 4500.00, 5, 'active'),
('LA-Chicago Route', 'Los Angeles', 'Chicago', 2800.00, 3, 'active'),
('NYC-Chicago Direct', 'New York', 'Chicago', 1200.00, 2, 'active'),
('Chicago-Miami', 'Chicago', 'Miami', 2000.00, 3, 'active'),
('NYC-Boston', 'New York', 'Boston', 350.00, 1, 'active');

-- Insert Vehicles
INSERT INTO `vehicles` (`plate_no`, `model`, `capacity_weight_kg`, `capacity_volume_m3`, `status`) VALUES
('TRUCK-001', 'Freightliner Cascadia', 25000.00, 80.00, 'available'),
('TRUCK-002', 'Volvo VNL', 22000.00, 75.00, 'in_use'),
('TRUCK-003', 'Peterbilt 579', 20000.00, 70.00, 'available'),
('TRUCK-004', 'Kenworth T680', 23000.00, 78.00, 'available'),
('TRUCK-005', 'Mack Anthem', 21000.00, 72.00, 'maintenance');

-- Insert Warehouses
INSERT INTO `warehouses` (`name`, `city`, `address`, `capacity_note`, `status`) VALUES
('Main Warehouse NYC', 'New York', '100 Warehouse St, New York, NY', 'Large capacity, 24/7 access', 'active'),
('West Coast Hub', 'Los Angeles', '200 Storage Ave, Los Angeles, CA', 'Climate controlled', 'active'),
('Midwest Distribution', 'Chicago', '300 Logistics Blvd, Chicago, IL', 'High security', 'active');

-- Insert Pricing Rules
INSERT INTO `pricing_rules` (`base_price`, `price_per_kg`, `price_per_km`, `insurance_rate_percent`, `is_active`) VALUES
(50.00, 0.50, 0.15, 2.50, 1);

-- Insert Shipments
INSERT INTO `shipments` (`tracking_number`, `customer_id`, `origin`, `destination`, `cargo_type`, `weight_kg`, `volume_m3`, `declared_value`, `notes`, `status`, `assigned_driver_id`, `assigned_vehicle_id`, `route_id`, `pickup_date_est`, `delivery_date_est`, `shipment_cost`, `created_by_staff_id`) VALUES
('TRK001', 6, 'New York, NY', 'Los Angeles, CA', 'Electronics', 5000.00, 15.00, 50000.00, 'Fragile items', 'delivered', 4, 1, 1, '2024-01-15', '2024-01-20', 875.00, 2),
('TRK002', 7, 'Los Angeles, CA', 'Chicago, IL', 'Furniture', 8000.00, 25.00, 30000.00, 'Handle with care', 'in_transit', 4, 2, 2, '2024-01-20', '2024-01-23', 680.00, 2),
('TRK003', 8, 'New York, NY', 'Chicago, IL', 'Clothing', 2000.00, 10.00, 15000.00, 'Standard shipment', 'assigned', 5, 3, 3, '2024-01-22', '2024-01-24', 280.00, 3),
('TRK004', 6, 'Chicago, IL', 'Miami, FL', 'Food Products', 3000.00, 12.00, 20000.00, 'Refrigerated', 'picked_up', 5, 3, 4, '2024-01-23', '2024-01-26', 380.00, 2),
('TRK005', 7, 'New York, NY', 'Boston, MA', 'Documents', 100.00, 1.00, 5000.00, 'Express delivery', 'approved', NULL, NULL, 5, '2024-01-24', '2024-01-25', 102.50, 3),
('TRK006', 8, 'Los Angeles, CA', 'New York, NY', 'Machinery', 12000.00, 35.00, 100000.00, 'Heavy equipment', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
('TRK007', 6, 'Chicago, IL', 'Los Angeles, CA', 'Automotive Parts', 6000.00, 18.00, 45000.00, 'Priority shipment', 'at_warehouse', 4, 1, 1, '2024-01-18', '2024-01-23', 750.00, 2),
('TRK008', 7, 'New York, NY', 'Miami, FL', 'Textiles', 4000.00, 14.00, 25000.00, 'Standard', 'cancelled', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
('TRK009', 8, 'Boston, MA', 'Chicago, IL', 'Electronics', 3500.00, 11.00, 35000.00, 'Fragile', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
('TRK010', 6, 'Miami, FL', 'New York, NY', 'Medical Supplies', 2500.00, 8.00, 40000.00, 'Urgent', 'approved', NULL, NULL, NULL, '2024-01-25', '2024-01-27', 312.50, 3);

-- Insert Shipment Status Logs
INSERT INTO `shipment_status_logs` (`shipment_id`, `status`, `location_text`, `note`, `changed_by_user_id`) VALUES
(1, 'pending', 'New York, NY', 'Shipment created', 2),
(1, 'approved', 'New York, NY', 'Shipment approved', 2),
(1, 'assigned', 'New York, NY', 'Assigned to driver and vehicle', 2),
(1, 'picked_up', 'New York, NY', 'Picked up from origin', 4),
(1, 'in_transit', 'Cleveland, OH', 'In transit', 4),
(1, 'at_warehouse', 'Chicago, IL', 'Stopped at warehouse', 4),
(1, 'in_transit', 'Denver, CO', 'Resumed transit', 4),
(1, 'delivered', 'Los Angeles, CA', 'Delivered successfully', 4),
(2, 'pending', 'Los Angeles, CA', 'Shipment created', 2),
(2, 'approved', 'Los Angeles, CA', 'Shipment approved', 2),
(2, 'assigned', 'Los Angeles, CA', 'Assigned to driver and vehicle', 2),
(2, 'picked_up', 'Los Angeles, CA', 'Picked up', 4),
(2, 'in_transit', 'Las Vegas, NV', 'In transit', 4),
(3, 'pending', 'New York, NY', 'Shipment created', 3),
(3, 'approved', 'New York, NY', 'Shipment approved', 3),
(3, 'assigned', 'New York, NY', 'Assigned to driver and vehicle', 3),
(4, 'pending', 'Chicago, IL', 'Shipment created', 2),
(4, 'approved', 'Chicago, IL', 'Shipment approved', 2),
(4, 'assigned', 'Chicago, IL', 'Assigned', 2),
(4, 'picked_up', 'Chicago, IL', 'Picked up', 5),
(5, 'pending', 'New York, NY', 'Shipment created', 3),
(5, 'approved', 'New York, NY', 'Shipment approved', 3),
(7, 'pending', 'Chicago, IL', 'Shipment created', 2),
(7, 'approved', 'Chicago, IL', 'Shipment approved', 2),
(7, 'assigned', 'Chicago, IL', 'Assigned', 2),
(7, 'picked_up', 'Chicago, IL', 'Picked up', 4),
(7, 'in_transit', 'St. Louis, MO', 'In transit', 4),
(7, 'at_warehouse', 'Kansas City, MO', 'At warehouse', 4),
(8, 'pending', 'New York, NY', 'Shipment created', 2),
(8, 'cancelled', 'New York, NY', 'Cancelled by customer', 2),
(10, 'pending', 'Miami, FL', 'Shipment created', 3),
(10, 'approved', 'Miami, FL', 'Shipment approved', 3);

-- Insert Invoices
INSERT INTO `invoices` (`invoice_number`, `shipment_id`, `amount`, `status`, `issued_at`, `due_date`) VALUES
('INV-001', 1, 875.00, 'paid', '2024-01-15 10:00:00', '2024-02-15'),
('INV-002', 2, 680.00, 'partial', '2024-01-20 11:00:00', '2024-02-20'),
('INV-003', 3, 280.00, 'unpaid', '2024-01-22 09:00:00', '2024-02-22'),
('INV-004', 4, 380.00, 'unpaid', '2024-01-23 10:30:00', '2024-02-23'),
('INV-005', 7, 750.00, 'unpaid', '2024-01-18 14:00:00', '2024-02-18');

-- Insert Payments
INSERT INTO `payments` (`invoice_id`, `amount_paid`, `method`, `reference`, `paid_at`, `recorded_by_user_id`) VALUES
(1, 875.00, 'bank', 'BANK-TXN-001', '2024-01-16 15:00:00', 2),
(2, 300.00, 'cash', 'CASH-001', '2024-01-21 10:00:00', 2);

-- Insert Notifications
INSERT INTO `notifications` (`user_id`, `title`, `message`, `is_read`) VALUES
(6, 'Shipment Approved', 'Your shipment TRK001 has been approved', 1),
(6, 'Shipment Delivered', 'Your shipment TRK001 has been delivered', 1),
(7, 'Shipment Approved', 'Your shipment TRK002 has been approved', 0),
(7, 'Payment Received', 'Payment of $300.00 received for invoice INV-002', 0),
(8, 'Shipment Approved', 'Your shipment TRK003 has been approved', 0),
(4, 'New Assignment', 'You have been assigned to shipment TRK002', 0),
(5, 'New Assignment', 'You have been assigned to shipment TRK003', 1);

-- Insert Audit Logs
INSERT INTO `audit_logs` (`action`, `entity_type`, `entity_id`, `performed_by`, `ip_address`, `meta_json`) VALUES
('login_success', 'user', 1, 1, '127.0.0.1', '{"username":"admin"}'),
('shipment_create', 'shipment', 1, 2, '127.0.0.1', '{"tracking_number":"TRK001"}'),
('shipment_approve', 'shipment', 1, 2, '127.0.0.1', '{"status":"approved"}'),
('shipment_assign', 'shipment', 1, 2, '127.0.0.1', '{"driver_id":4,"vehicle_id":1}'),
('status_update', 'shipment', 1, 4, '127.0.0.1', '{"status":"picked_up"}'),
('payment_create', 'payment', 1, 2, '127.0.0.1', '{"invoice_id":1,"amount":875.00}'),
('user_create', 'user', 6, 1, '127.0.0.1', '{"username":"customer1","role":"customer"}');
