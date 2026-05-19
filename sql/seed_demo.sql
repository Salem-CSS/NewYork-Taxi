-- Optional: minimal zones + two trips for local testing without TLC CSV.
-- Run after schema.sql. Uses high location_ids to avoid clashes with imported zones.

INSERT INTO taxi_zones (location_id, borough, zone, service_zone) VALUES
  (99901, 'Manhattan', 'Demo Pickup Zone', 'Yellow Zone'),
  (99902, 'Brooklyn', 'Demo Dropoff Zone', 'Yellow Zone')
ON CONFLICT (location_id) DO NOTHING;

INSERT INTO trips (
  vendor_id, pickup_datetime, dropoff_datetime, passenger_count, trip_distance,
  pu_location_id, do_location_id, rate_code_id, payment_type_id,
  fare_amount, tip_amount, total_amount
) VALUES
  (1, '2024-01-15 10:00:00', '2024-01-15 10:25:00', 2, 3.50,
   99901, 99902, 1, 1, 12.50, 3.00, 16.00),
  (2, '2024-01-16 14:30:00', '2024-01-16 15:00:00', 1, 5.20,
   99902, 99901, 1, 2, 18.00, 0, 18.00);
