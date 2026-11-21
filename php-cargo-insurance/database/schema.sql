CREATE DATABASE IF NOT EXISTS cargo_insurance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cargo_insurance;

CREATE TABLE cargo_insurance_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_no VARCHAR(50) NOT NULL UNIQUE,
  shipper_name VARCHAR(150) NOT NULL, shipper_national_id CHAR(10) NOT NULL, shipper_phone VARCHAR(20) NOT NULL,
  consignee_name VARCHAR(150) NOT NULL, consignee_phone VARCHAR(20) NOT NULL,
  origin_city VARCHAR(100) NOT NULL, destination_city VARCHAR(100) NOT NULL,
  goods_type ENUM('general','fragile','perishable','electronics','hazardous','liquid','bulk') NOT NULL,
  goods_description TEXT NOT NULL,
  packaging ENUM('standard','wooden_crate','pallet','bulk','container') NOT NULL,
  vehicle_type ENUM('truck','trailer','refrigerated','container_carrier','pickup') NOT NULL,
  declared_value DECIMAL(18,2) NOT NULL, freight_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  expected_profit_percent DECIMAL(6,2) NOT NULL DEFAULT 0, insured_amount DECIMAL(18,2) NULL,
  route_distance_km DECIMAL(10,2) NOT NULL, has_route_risk TINYINT(1) NOT NULL DEFAULT 0,
  risk_surcharge_percent DECIMAL(6,2) NULL, base_rate_percent DECIMAL(6,2) NULL, final_rate_percent DECIMAL(6,2) NULL,
  premium_amount DECIMAL(18,2) NULL, franchise_percent DECIMAL(6,2) NOT NULL DEFAULT 10,
  coverage_clauses JSON NULL,
  status ENUM('draft','submitted','quoted','issued','cancelled') NOT NULL DEFAULT 'draft',
  policy_no VARCHAR(30) NULL UNIQUE, issued_at DATETIME NULL, starts_at DATETIME NULL, ends_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  notes TEXT NULL,
  INDEX idx_requests_status (status), INDEX idx_requests_shipper (shipper_national_id), INDEX idx_requests_route (origin_city,destination_city)
) ENGINE=InnoDB;

CREATE TABLE cargo_insurance_tariffs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  goods_type ENUM('general','fragile','perishable','electronics','hazardous','liquid','bulk') NOT NULL,
  min_value DECIMAL(18,2) NOT NULL, max_value DECIMAL(18,2) NULL,
  base_rate_percent DECIMAL(6,2) NOT NULL, min_premium DECIMAL(18,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tariffs_lookup (goods_type,is_active,min_value,max_value)
) ENGINE=InnoDB;

CREATE TABLE cargo_insurance_claims (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_id BIGINT UNSIGNED NOT NULL,
  claim_no VARCHAR(30) NOT NULL UNIQUE, incident_date DATE NOT NULL, incident_type VARCHAR(40) NOT NULL,
  description TEXT NOT NULL, claimed_amount DECIMAL(18,2) NOT NULL, franchise_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  approved_amount DECIMAL(18,2) NOT NULL DEFAULT 0, status ENUM('registered','under_review','approved','rejected','paid') NOT NULL DEFAULT 'registered',
  attachments JSON NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_claim_request FOREIGN KEY (request_id) REFERENCES cargo_insurance_requests(id) ON DELETE RESTRICT,
  INDEX idx_claim_request_status (request_id,status)
) ENGINE=InnoDB;

CREATE TABLE cargo_insurance_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(50) NOT NULL, actor VARCHAR(100) NOT NULL DEFAULT 'system', payload JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_request FOREIGN KEY (request_id) REFERENCES cargo_insurance_requests(id) ON DELETE CASCADE,
  INDEX idx_audit_request_date (request_id,created_at)
) ENGINE=InnoDB;

INSERT INTO cargo_insurance_tariffs (goods_type,min_value,max_value,base_rate_percent,min_premium) VALUES
('general',0,1000000000,0.35,50000),('fragile',0,1000000000,0.65,80000),('perishable',0,1000000000,0.75,100000),('electronics',0,1000000000,0.85,120000),('hazardous',0,1000000000,1.20,200000),('liquid',0,1000000000,0.95,150000),('bulk',0,1000000000,0.55,70000);
