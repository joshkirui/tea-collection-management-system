-- =====================================================================
--  Tea Collection Management System
--  PostgreSQL / Supabase schema and seed data
--
--  Run this in the Supabase SQL editor or with psql:
--    psql "$DATABASE_URL" -f database/tea_collection_postgres.sql
--
--  Default administrator:
--    username: admin
--    password: Admin@123   (change immediately after first login)
-- =====================================================================

DROP TABLE IF EXISTS activity_logs CASCADE;
DROP TABLE IF EXISTS deductions CASCADE;
DROP TABLE IF EXISTS payments CASCADE;
DROP TABLE IF EXISTS tea_quality CASCADE;
DROP TABLE IF EXISTS tea_collections CASCADE;
DROP TABLE IF EXISTS farmers CASCADE;
DROP TABLE IF EXISTS collection_centers CASCADE;
DROP TABLE IF EXISTS system_settings CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- ---------------------------------------------------------------------
-- Users and access control
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(120) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(120) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'clerk'
                  CHECK (role IN ('admin','clerk','accountant')),
    phone         VARCHAR(20),
    status        VARCHAR(20)  NOT NULL DEFAULT 'active'
                  CHECK (status IN ('active','inactive')),
    last_login    TIMESTAMP,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_users_role_status ON users (role, status);

-- ---------------------------------------------------------------------
-- Collection centres
-- ---------------------------------------------------------------------
CREATE TABLE collection_centers (
    id              SERIAL PRIMARY KEY,
    center_code     VARCHAR(30)  NOT NULL UNIQUE,
    center_name     VARCHAR(120) NOT NULL,
    location        VARCHAR(150),
    clerk_in_charge VARCHAR(120),
    status          VARCHAR(20)  NOT NULL DEFAULT 'active'
                    CHECK (status IN ('active','inactive')),
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_centers_status ON collection_centers (status);

-- ---------------------------------------------------------------------
-- Farmers
-- ---------------------------------------------------------------------
CREATE TABLE farmers (
    id                   SERIAL PRIMARY KEY,
    farmer_code          VARCHAR(30)  NOT NULL UNIQUE,
    full_name            VARCHAR(120) NOT NULL,
    national_id          VARCHAR(30),
    phone                VARCHAR(20),
    gender               VARCHAR(10) CHECK (gender IN ('male','female','other')),
    village              VARCHAR(150),
    collection_center_id INTEGER REFERENCES collection_centers (id)
                         ON DELETE SET NULL ON UPDATE CASCADE,
    date_registered      DATE NOT NULL,
    status               VARCHAR(20) NOT NULL DEFAULT 'active'
                         CHECK (status IN ('active','inactive')),
    created_by           INTEGER REFERENCES users (id)
                         ON DELETE SET NULL ON UPDATE CASCADE,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_farmers_center ON farmers (collection_center_id);
CREATE INDEX idx_farmers_status ON farmers (status);
CREATE INDEX idx_farmers_name ON farmers (full_name);

-- ---------------------------------------------------------------------
-- Daily green-leaf collections
-- ---------------------------------------------------------------------
CREATE TABLE tea_collections (
    id                   SERIAL PRIMARY KEY,
    farmer_id            INTEGER NOT NULL REFERENCES farmers (id)
                         ON DELETE RESTRICT ON UPDATE CASCADE,
    collection_center_id INTEGER REFERENCES collection_centers (id)
                         ON DELETE SET NULL ON UPDATE CASCADE,
    collection_date      DATE NOT NULL,
    collection_time      TIME,
    quantity_kg          NUMERIC(10,2) NOT NULL CHECK (quantity_kg > 0),
    rate_per_kg          NUMERIC(10,2) NOT NULL CHECK (rate_per_kg >= 0),
    gross_amount         NUMERIC(12,2) NOT NULL,
    quality_grade        VARCHAR(2),
    remarks              TEXT,
    status               VARCHAR(20) NOT NULL DEFAULT 'pending'
                         CHECK (status IN ('pending','accepted','rejected')),
    recorded_by          INTEGER REFERENCES users (id)
                         ON DELETE SET NULL ON UPDATE CASCADE,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_collections_farmer ON tea_collections (farmer_id);
CREATE INDEX idx_collections_center ON tea_collections (collection_center_id);
CREATE INDEX idx_collections_date ON tea_collections (collection_date);
CREATE INDEX idx_collections_status ON tea_collections (status);

-- ---------------------------------------------------------------------
-- Quality inspection (one record per delivery)
-- ---------------------------------------------------------------------
CREATE TABLE tea_quality (
    id                 SERIAL PRIMARY KEY,
    collection_id      INTEGER NOT NULL UNIQUE REFERENCES tea_collections (id)
                       ON DELETE CASCADE ON UPDATE CASCADE,
    farmer_id          INTEGER NOT NULL REFERENCES farmers (id)
                       ON DELETE RESTRICT ON UPDATE CASCADE,
    quality_status     VARCHAR(20) NOT NULL DEFAULT 'pending'
                       CHECK (quality_status IN ('pending','accepted','rejected')),
    grade              VARCHAR(2),
    moisture_percent   NUMERIC(5,2) CHECK (moisture_percent IS NULL OR (moisture_percent >= 0 AND moisture_percent <= 100)),
    leaf_quality_notes TEXT,
    deduction_reason   TEXT,
    inspected_by       INTEGER REFERENCES users (id)
                       ON DELETE SET NULL ON UPDATE CASCADE,
    inspection_date    DATE,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_quality_farmer ON tea_quality (farmer_id);
CREATE INDEX idx_quality_status ON tea_quality (quality_status);

-- ---------------------------------------------------------------------
-- Farmer payments
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    id               SERIAL PRIMARY KEY,
    farmer_id        INTEGER NOT NULL REFERENCES farmers (id)
                     ON DELETE RESTRICT ON UPDATE CASCADE,
    period_start     DATE NOT NULL,
    period_end       DATE NOT NULL,
    total_kg         NUMERIC(10,2) NOT NULL DEFAULT 0,
    gross_amount     NUMERIC(12,2) NOT NULL DEFAULT 0,
    total_deductions NUMERIC(12,2) NOT NULL DEFAULT 0,
    net_payable      NUMERIC(12,2) NOT NULL DEFAULT 0,
    amount_paid      NUMERIC(12,2) NOT NULL CHECK (amount_paid > 0),
    balance          NUMERIC(12,2) NOT NULL DEFAULT 0,
    payment_date     DATE NOT NULL,
    method           VARCHAR(20) NOT NULL DEFAULT 'cash'
                     CHECK (method IN ('cash','mpesa','bank','cheque')),
    reference        VARCHAR(100),
    notes            TEXT,
    recorded_by      INTEGER REFERENCES users (id)
                     ON DELETE SET NULL ON UPDATE CASCADE,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_payments_period CHECK (period_end >= period_start)
);

CREATE INDEX idx_payments_farmer ON payments (farmer_id);
CREATE INDEX idx_payments_date ON payments (payment_date);
CREATE INDEX idx_payments_period ON payments (period_start, period_end);

-- ---------------------------------------------------------------------
-- Deductions (optionally applied to a payment)
-- ---------------------------------------------------------------------
CREATE TABLE deductions (
    id             SERIAL PRIMARY KEY,
    farmer_id      INTEGER NOT NULL REFERENCES farmers (id)
                   ON DELETE RESTRICT ON UPDATE CASCADE,
    deduction_date DATE NOT NULL,
    deduction_type VARCHAR(20) NOT NULL DEFAULT 'other'
                   CHECK (deduction_type IN ('transport','fertilizer','loan','other')),
    amount         NUMERIC(12,2) NOT NULL CHECK (amount > 0),
    description    VARCHAR(255) NOT NULL,
    payment_id     INTEGER REFERENCES payments (id)
                   ON DELETE SET NULL ON UPDATE CASCADE,
    recorded_by    INTEGER REFERENCES users (id)
                   ON DELETE SET NULL ON UPDATE CASCADE,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_deductions_farmer ON deductions (farmer_id);
CREATE INDEX idx_deductions_date ON deductions (deduction_date);
CREATE INDEX idx_deductions_payment ON deductions (payment_id);

-- ---------------------------------------------------------------------
-- Activity audit trail
-- ---------------------------------------------------------------------
CREATE TABLE activity_logs (
    id         BIGSERIAL PRIMARY KEY,
    user_id    INTEGER REFERENCES users (id)
               ON DELETE SET NULL ON UPDATE CASCADE,
    action     VARCHAR(50) NOT NULL,
    module     VARCHAR(50) NOT NULL,
    details    TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_logs_user ON activity_logs (user_id);
CREATE INDEX idx_logs_created ON activity_logs (created_at);
CREATE INDEX idx_logs_module ON activity_logs (module);

-- ---------------------------------------------------------------------
-- System settings
-- ---------------------------------------------------------------------
CREATE TABLE system_settings (
    id            SERIAL PRIMARY KEY,
    setting_key   VARCHAR(60) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- Seed data: administrator and settings only (no fake business data).
-- =====================================================================
INSERT INTO users (username, email, password_hash, full_name, role, status) VALUES
('admin', 'admin@teacollection.local',
 '$2b$10$SVhm/Y8ApZA6LMjnNiBOf.64hezkajUPzV5WzGUG2rapPnNWvE2U2',
 'System Administrator', 'admin', 'active');

INSERT INTO system_settings (setting_key, setting_value) VALUES
('system_name',      'Tea Collection Management System'),
('cooperative_name', 'Green Leaf Tea Cooperative'),
('address',          'Kericho, Kenya'),
('phone',            '+254 700 000 000'),
('email',            'info@greenleaftea.co.ke'),
('currency',         'KES'),
('default_rate',     '25.00'),
('logo',             ''),
('receipt_footer',    'Thank you for your continued service to the cooperative.');
