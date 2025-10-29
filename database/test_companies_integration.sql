-- Test script to verify companies table integration is working
-- This script tests all the key queries that were updated

-- Test 1: Basic companies table functionality
SELECT '=== TEST 1: Companies Table Structure ===' AS test_section;
DESCRIBE companies;

-- Test 2: Join test between users and companies
SELECT '=== TEST 2: Users-Companies Join Test ===' AS test_section;
SELECT u.username, u.firstname, u.lastname, u.user_role, c.company_name, c.company_address, c.capacity
FROM users u 
LEFT JOIN companies c ON u.id = c.supervisor_id 
WHERE u.user_role = 'supervisor'
LIMIT 5;

-- Test 3: Test manage_users query (Admin)
SELECT '=== TEST 3: Manage Users Query Test ===' AS test_section;
SELECT u.*, s.strand_name, c.company_name, c.company_address, c.capacity as company_capacity
FROM users u 
LEFT JOIN strands s ON u.strand_id = s.id 
LEFT JOIN companies c ON u.id = c.supervisor_id
WHERE u.user_role = 'supervisor'
ORDER BY u.lastname
LIMIT 3;

-- Test 4: Test company management query (Adviser)
SELECT '=== TEST 4: Company Management Query Test ===' AS test_section;
SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity,
       0 as total_placements, 0 as active_placements
FROM users u 
LEFT JOIN companies c ON u.id = c.supervisor_id
WHERE u.user_role = 'supervisor' 
ORDER BY u.is_active DESC, c.company_name ASC, u.lastname ASC
LIMIT 3;

-- Test 5: Test attendance monitoring query (Adviser)
SELECT '=== TEST 5: Attendance Monitoring Query Test ===' AS test_section;
SELECT 'Would join with student_attendance, immersion_placements, strands, users sup, companies c' AS note;
-- Actual complex query would be too long for this test

-- Test 6: Test supervisor task monitoring query
SELECT '=== TEST 6: Supervisor Task Monitoring Query Test ===' AS test_section;
SELECT u.*, c.company_name, c.company_address, c.capacity as company_capacity 
FROM users u 
LEFT JOIN companies c ON u.id = c.supervisor_id 
WHERE u.user_role = 'supervisor'
LIMIT 2;

-- Test 7: Verify no orphaned company records
SELECT '=== TEST 7: Data Integrity Check ===' AS test_section;
SELECT 
    COUNT(*) as total_companies,
    COUNT(u.id) as companies_with_valid_supervisors,
    (COUNT(*) - COUNT(u.id)) as orphaned_companies
FROM companies c
LEFT JOIN users u ON c.supervisor_id = u.id AND u.user_role = 'supervisor';

-- Test 8: Check for supervisors without companies
SELECT '=== TEST 8: Supervisors Without Companies ===' AS test_section;
SELECT 
    COUNT(*) as total_supervisors,
    COUNT(c.id) as supervisors_with_companies,
    (COUNT(*) - COUNT(c.id)) as supervisors_without_companies
FROM users u
LEFT JOIN companies c ON u.id = c.supervisor_id
WHERE u.user_role = 'supervisor';

SELECT '=== ALL TESTS COMPLETED ===' AS test_section;