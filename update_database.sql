-- Add invoice_path column to orders table
ALTER TABLE orders ADD COLUMN invoice_path VARCHAR(255) AFTER shipping_address;

-- Create invoices directory if needed
-- This will be created automatically by the PDF generator
