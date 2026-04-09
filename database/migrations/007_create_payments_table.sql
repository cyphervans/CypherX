CREATE TABLE IF NOT EXISTS payments (
    id                UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    invoice_id        UUID NOT NULL REFERENCES invoices(id) ON DELETE RESTRICT,
    client_id         UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    amount_kes        NUMERIC(12,2) NOT NULL,
    method            VARCHAR(30) NOT NULL DEFAULT 'mpesa'
                      CHECK (method IN ('mpesa','bank_transfer','cash','card','other')),
    status            VARCHAR(20) NOT NULL DEFAULT 'pending'
                      CHECK (status IN ('pending','completed','failed','refunded')),
    mpesa_checkout_id VARCHAR(100) UNIQUE,
    mpesa_receipt     VARCHAR(50) UNIQUE,
    mpesa_phone       VARCHAR(20),
    mpesa_raw         JSONB,
    reference         VARCHAR(100),
    notes             TEXT,
    confirmed_at      TIMESTAMPTZ,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_payments_invoice_id     ON payments(invoice_id);
CREATE INDEX idx_payments_client_id      ON payments(client_id);
CREATE INDEX idx_payments_status         ON payments(status);
CREATE INDEX idx_payments_mpesa_checkout ON payments(mpesa_checkout_id);
CREATE INDEX idx_payments_mpesa_receipt  ON payments(mpesa_receipt);
