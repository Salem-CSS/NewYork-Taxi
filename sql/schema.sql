-- NYC TaxiTrack — PostgreSQL schema (PRD §4.5)
-- Run in pgAdmin Query Tool against database: taxitrack

CREATE TABLE IF NOT EXISTS payment_types (
  payment_type_id INTEGER PRIMARY KEY,
  description VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS rate_codes (
  rate_code_id INTEGER PRIMARY KEY,
  description VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS taxi_zones (
  location_id INTEGER PRIMARY KEY,
  borough VARCHAR(50),
  zone VARCHAR(100),
  service_zone VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS trips (
  trip_id SERIAL PRIMARY KEY,
  vendor_id INTEGER,
  pickup_datetime TIMESTAMP,
  dropoff_datetime TIMESTAMP,
  passenger_count INTEGER,
  trip_distance NUMERIC(8, 2),
  pu_location_id INTEGER REFERENCES taxi_zones (location_id),
  do_location_id INTEGER REFERENCES taxi_zones (location_id),
  rate_code_id INTEGER REFERENCES rate_codes (rate_code_id),
  payment_type_id INTEGER REFERENCES payment_types (payment_type_id),
  fare_amount NUMERIC(8, 2),
  tip_amount NUMERIC(8, 2),
  total_amount NUMERIC(8, 2)
);

CREATE INDEX IF NOT EXISTS idx_trips_pickup_datetime ON trips (pickup_datetime);
CREATE INDEX IF NOT EXISTS idx_trips_pu_location ON trips (pu_location_id);
CREATE INDEX IF NOT EXISTS idx_trips_do_location ON trips (do_location_id);

-- Reference data (TLC Yellow taxi data dictionary)
INSERT INTO payment_types (payment_type_id, description) VALUES
  (1, 'Credit card'),
  (2, 'Cash'),
  (3, 'No charge'),
  (4, 'Dispute'),
  (5, 'Unknown'),
  (6, 'Voided trip')
ON CONFLICT (payment_type_id) DO NOTHING;

INSERT INTO rate_codes (rate_code_id, description) VALUES
  (1, 'Standard rate'),
  (2, 'JFK'),
  (3, 'Newark'),
  (4, 'Nassau or Westchester'),
  (5, 'Negotiated fare'),
  (6, 'Group ride')
ON CONFLICT (rate_code_id) DO NOTHING;
