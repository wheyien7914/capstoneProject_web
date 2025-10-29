        -- Final cleanup script to remove company columns from users table
        -- Run this ONLY after confirming all pages work correctly with companies table

        -- Step 1: Verify companies table exists and has data
        SELECT COUNT(*) as companies_count FROM companies;

        -- Step 2: Show current users table structure
        DESCRIBE users;

        -- Step 3: Remove company columns from users table (if they exist)
        -- Note: These commands may fail if columns don't exist, that's expected

        SET sql_mode = '';

        ALTER TABLE users DROP COLUMN IF EXISTS company_name;
        ALTER TABLE users DROP COLUMN IF EXISTS company_address; 
        ALTER TABLE users DROP COLUMN IF EXISTS company_capacity;

        -- Step 4: Show final users table structure
        DESCRIBE users;

        -- Step 5: Verify companies table structure and data
        DESCRIBE companies;
        SELECT u.username, u.firstname, u.lastname, c.company_name, c.company_address, c.capacity 
        FROM users u 
        LEFT JOIN companies c ON u.id = c.supervisor_id 
        WHERE u.user_role = 'supervisor';

        -- Step 6: Verification queries to ensure everything works
        -- Test users fetch with company data
        SELECT u.*, s.strand_name, c.company_name, c.company_address, c.capacity as company_capacity
        FROM users u 
        LEFT JOIN strands s ON u.strand_id = s.id 
        LEFT JOIN companies c ON u.id = c.supervisor_id
        ORDER BY user_role, lastname;

        -- Test company management query
        SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity,
            0 as total_placements, 0 as active_placements
        FROM users u 
        LEFT JOIN companies c ON u.id = c.supervisor_id
        WHERE u.user_role = 'supervisor' 
        ORDER BY u.is_active DESC, c.company_name ASC, u.lastname ASC;