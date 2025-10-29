-- Migration to separate companies from users table
-- This script moves company information from users table to separate companies table

-- Step 1: Create companies table if it doesn't exist
CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255) NOT NULL,
    company_address TEXT,
    capacity INT DEFAULT NULL,
    supervisor_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_companies_supervisor FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_supervisor_company (supervisor_id) -- One company per supervisor
);

-- Step 2: Migrate existing company data from users table to companies table
INSERT INTO companies (company_name, company_address, capacity, supervisor_id)
SELECT 
    company_name, 
    company_address, 
    company_capacity, 
    id
FROM users 
WHERE user_role = 'supervisor' 
AND company_name IS NOT NULL 
AND company_name != ''
ON DUPLICATE KEY UPDATE 
    company_name = VALUES(company_name),
    company_address = VALUES(company_address),
    capacity = VALUES(capacity);

-- Step 3: Remove company columns from users table
-- Note: We'll keep these columns for now and set them to NULL to avoid breaking existing code
-- The actual column removal will be done after all code is updated
UPDATE users SET 
    company_name = NULL,
    company_address = NULL, 
    company_capacity = NULL
WHERE user_role = 'supervisor';

-- Step 4: Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_companies_supervisor ON companies(supervisor_id);
CREATE INDEX IF NOT EXISTS idx_companies_name ON companies(company_name);

-- Step 5: Update immersion_placements table if it references company info incorrectly
-- This ensures student placements point to the companies table, not users table