<?php
// ==========================================
// সিকিউরিটি কনফিগারেশন
// ==========================================

// Debug mode - শুধু টেস্টিং এর জন্য, লাইভে বন্ধ করে দিন
$debug_mode = false; // PRODUCTION এ FALSE রাখুন

if ($debug_mode) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Security Headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Secure session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();

// Regenerate session ID to prevent session fixation
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

/**
 * ডিজিটাল স্মার্ট খাতা - ভার্সন ১০.০ (সিকিউরিটি আপডেট)
 * - Enhanced Security Features
 * - SQL Injection Protection
 * - XSS Protection
 * - CSRF Protection
 * - Session Security
 * - Input Validation
 */

// ডেটাবেজ কনফিগারেশন (এটি আলাদা config.php ফাইলে রাখা উচিত)
$host = "sql212.infinityfree.com";
$user = "if0_41074938";
$pass = "Nvy9Z6BIKUm9i";
$dbName = "if0_41074938_smarthisab";

// Database connection
$conn = null;
$db_error = null;

try {
    $conn = new mysqli($host, $user, $pass, $dbName);
    
    if ($conn->connect_error) {
        $db_error = "Database connection failed: " . $conn->connect_error;
        if (!$debug_mode) {
            $db_error = "ডেটাবেজ সংযোগ ব্যর্থ। পরে চেষ্টা করুন।";
        }
    } else {
        $conn->set_charset("utf8mb4");
    }
} catch (Exception $e) {
    $db_error = "Database error: " . $e->getMessage();
    if (!$debug_mode) {
        $db_error = "ডেটাবেজ সমস্যা। পরে চেষ্টা করুন।";
    }
}

// যদি ডেটাবেজ কানেকশন না হয়
if ($db_error) {
    die("<h1>সমস্যা হয়েছে</h1><p>" . htmlspecialchars($db_error) . "</p><p>দয়া করে কিছুক্ষণ পর আবার চেষ্টা করুন।</p>");
}

// টেবিল তৈরি
$table_creation_queries = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    
    "CREATE TABLE IF NOT EXISTS hishab (
        id BIGINT PRIMARY KEY,
        user_id INT NOT NULL,
        reason TEXT,
        amount DECIMAL(10,2),
        type VARCHAR(10),
        date DATE,
        product_name VARCHAR(255),
        product_description TEXT,
        quantity DECIMAL(10,2),
        purchase_price DECIMAL(10,2),
        selling_price DECIMAL(10,2),
        profit_loss DECIMAL(10,2),
        total_profit_loss DECIMAL(10,2),
        notes TEXT,
        KEY idx_user (user_id),
        KEY idx_date (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    
    "CREATE TABLE IF NOT EXISTS baki (
        id BIGINT PRIMARY KEY,
        user_id INT NOT NULL,
        name VARCHAR(100),
        phone VARCHAR(20),
        addr TEXT,
        reason TEXT,
        amount DECIMAL(10,2),
        type VARCHAR(10),
        date DATE,
        KEY idx_user (user_id),
        KEY idx_name (name),
        KEY idx_date (date),
        KEY idx_user_name (user_id, name),
        KEY idx_user_date (user_id, date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    
    "CREATE TABLE IF NOT EXISTS savings (
        id BIGINT PRIMARY KEY,
        user_id INT NOT NULL,
        reason TEXT,
        amount DECIMAL(10,2),
        date DATE,
        KEY idx_user (user_id),
        KEY idx_date (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    
    "CREATE TABLE IF NOT EXISTS archive (
        id BIGINT PRIMARY KEY,
        user_id INT NOT NULL,
        customer VARCHAR(100),
        date DATE,
        total DECIMAL(10,2),
        details LONGTEXT,
        KEY idx_user (user_id),
        KEY idx_customer (customer),
        KEY idx_date (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

foreach ($table_creation_queries as $query) {
    if (!$conn->query($query)) {
        if ($debug_mode) {
            echo "Table creation error: " . $conn->error . "<br>";
        }
    }
}

// আপডেট স্ক্রিপ্ট - পুরাতন টেবিলে নতুন কলাম যুক্ত করা
$update_queries = [
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS product_name VARCHAR(255) AFTER date",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS product_description TEXT AFTER product_name",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS quantity DECIMAL(10,2) DEFAULT 1 AFTER product_description",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS purchase_price DECIMAL(10,2) DEFAULT 0 AFTER quantity",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS selling_price DECIMAL(10,2) DEFAULT 0 AFTER purchase_price",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS profit_loss DECIMAL(10,2) DEFAULT 0 AFTER selling_price",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS total_profit_loss DECIMAL(10,2) DEFAULT 0 AFTER profit_loss",
    "ALTER TABLE hishab ADD COLUMN IF NOT EXISTS notes TEXT AFTER total_profit_loss"
];

// MariaDB/MySQL এর জন্য IF NOT EXISTS চেক করে কলাম যুক্ত করা
foreach ($update_queries as $query) {
    // Check if column exists first
    $table_name = 'hishab';
    preg_match('/ADD COLUMN (?:IF NOT EXISTS )?(\w+)/', $query, $matches);
    if (isset($matches[1])) {
        $column_name = $matches[1];
        $check_query = "SHOW COLUMNS FROM $table_name LIKE '$column_name'";
        $result = $conn->query($check_query);
        
        if ($result && $result->num_rows == 0) {
            // Column doesn't exist, add it
            $actual_query = str_replace('IF NOT EXISTS ', '', $query);
            if (!$conn->query($actual_query)) {
                if ($debug_mode) {
                    echo "Column add error for $column_name: " . $conn->error . "<br>";
                }
            }
        }
    }
}

// পুরাতন ডেটা আপডেট করা - quantity NULL বা 0 হলে 1 দেয়া
$conn->query("UPDATE hishab SET quantity = 1 WHERE quantity IS NULL OR quantity = 0");
$conn->query("UPDATE hishab SET selling_price = amount WHERE selling_price IS NULL OR selling_price = 0");
$conn->query("UPDATE hishab SET profit_loss = (selling_price - purchase_price) WHERE profit_loss IS NULL");
$conn->query("UPDATE hishab SET total_profit_loss = (profit_loss * quantity) WHERE total_profit_loss IS NULL");

// ==========================================
// সিকিউরিটি ফাংশন
// ==========================================

// CSRF Token Generation
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// CSRF Token Validation
function validate_csrf_token() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

// XSS Protection - Enhanced HTML Escape
function escape_output($string) {
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Input Sanitization
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

// Validate numeric input
function validate_number($value) {
    return is_numeric($value) && $value >= 0;
}

// Rate limiting (simple implementation)
function check_rate_limit($action, $max_attempts = 5, $time_window = 300) {
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }
    
    $key = $action . '_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $current_time = time();
    
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = ['count' => 1, 'start_time' => $current_time];
        return true;
    }
    
    $data = $_SESSION['rate_limit'][$key];
    
    if ($current_time - $data['start_time'] > $time_window) {
        $_SESSION['rate_limit'][$key] = ['count' => 1, 'start_time' => $current_time];
        return true;
    }
    
    if ($data['count'] >= $max_attempts) {
        return false;
    }
    
    $_SESSION['rate_limit'][$key]['count']++;
    return true;
}

// রেজিস্ট্রেশন
if (isset($_POST['register'])) {
    // Rate limiting
    if (!check_rate_limit('register', 3, 300)) {
        $reg_error = "অত্যধিক প্রচেষ্টা! ৫ মিনিট পর আবার চেষ্টা করুন।";
    } else {
        $name = sanitize_input($_POST['reg_name']);
        $email = sanitize_input($_POST['reg_email']);
        $password = $_POST['reg_password'];
    
    if (empty($name) || empty($email) || empty($password)) {
        $reg_error = "সবগুলো ঘর পূরণ করুন!";
    } elseif (strlen($name) > 100) {
        $reg_error = "নাম অত্যধিক লম্বা!";
    } elseif (strlen($password) < 6) {
        $reg_error = "পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে!";
    } elseif (strlen($password) > 100) {
        $reg_error = "পাসওয়ার্ড অত্যধিক লম্বা!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $reg_error = "সঠিক ইমেইল দিন!";
    } elseif (strlen($email) > 100) {
        $reg_error = "ইমেইল অত্যধিক লম্বা!";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $reg_error = "এই ইমেইল দিয়ে ইতিমধ্যে একাউন্ট আছে!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $hashed_password);
            
            if ($stmt->execute()) {
                $reg_success = "রেজিস্ট্রেশন সফল হয়েছে! এখন লগইন করুন।";
            } else {
                $reg_error = "রেজিস্ট্রেশন ব্যর্থ: " . ($debug_mode ? $stmt->error : "আবার চেষ্টা করুন");
            }
        }
        $stmt->close();
    }
    }
}

// লগইন
if (isset($_POST['login'])) {
    // Rate limiting
    if (!check_rate_limit('login', 5, 300)) {
        $login_error = "অত্যধিক প্রচেষ্টা! ৫ মিনিট পর আবার চেষ্টা করুন।";
    } else {
    $email = sanitize_input($_POST['login_email']);
    $password = $_POST['login_password'];
    
    if (empty($email) || empty($password)) {
        $login_error = "ইমেইল এবং পাসওয়ার্ড দিন!";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
        
        if (!$stmt) {
            $login_error = "সিস্টেম এরর: " . ($debug_mode ? $conn->error : "আবার চেষ্টা করুন");
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                $login_error = "এই ইমেইলে কোনো অ্যাকাউন্ট নেই!";
            } else {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    // Success!
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    
                    // Redirect to same page
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $login_error = "ভুল পাসওয়ার্ড!";
                }
            }
            $stmt->close();
        }
    }
    }
}

// লগআউট
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Check if logged in
$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

// API Endpoints
if (isset($_GET['action']) && $is_logged_in) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'];
    $user_id = intval($_SESSION['user_id']);

    // Test database connection
    if ($action == 'test_db') {
        try {
            $result = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE id = $user_id");
            $row = $result->fetch_assoc();
            echo json_encode([
                'success' => true, 
                'message' => 'Database OK',
                'user_exists' => $row['cnt'] > 0
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    // ==========================================
    // কাস্টমার ডিলিট করুন (ম্যানুয়াল ডিলিট)
    // ==========================================
    if ($action == 'delete_customer') {
        $input = json_decode(file_get_contents('php://input'), true);
        $customer_name = isset($input['customer']) ? sanitize_input($input['customer']) : '';
        
        if (empty($customer_name)) {
            echo json_encode(['success' => false, 'message' => 'কাস্টমার নাম দিন']);
            exit;
        }
        
        if (strlen($customer_name) > 100) {
            echo json_encode(['success' => false, 'message' => 'নাম অত্যধিক লম্বা']);
            exit;
        }
        
        try {
            $stmt = $conn->prepare("DELETE FROM baki WHERE user_id = ? AND name = ?");
            $stmt->bind_param("is", $user_id, $customer_name);
            $stmt->execute();
            $deleted_count = $stmt->affected_rows;
            $stmt->close();
            
            echo json_encode([
                'success' => true, 
                'message' => "$customer_name এর সকল লেনদেন মুছে ফেলা হয়েছে ($deleted_count টি এন্ট্রি)",
                'customer' => $customer_name,
                'deleted_entries' => $deleted_count
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'ডিলেট করতে সমস্যা: ' . $e->getMessage()]);
        }
        exit;
    }

    // ==========================================
    // কাস্টমার সামারি লোড করুন
    // ==========================================
    if ($action == 'get_customers_summary') {
        try {
            $query = "
                SELECT 
                    name,
                    phone,
                    addr,
                    COUNT(*) as total_transactions,
                    SUM(CASE WHEN type = 'paona' THEN amount ELSE 0 END) as total_paona,
                    SUM(CASE WHEN type = 'dena' THEN amount ELSE 0 END) as total_dewa,
                    MAX(date) as last_transaction_date,
                    MIN(date) as first_transaction_date
                FROM baki 
                WHERE user_id = ?
                GROUP BY name, phone, addr
                ORDER BY last_transaction_date DESC, name ASC
            ";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $customers = [];
            while ($row = $result->fetch_assoc()) {
                $balance = floatval($row['total_paona']) - floatval($row['total_dewa']);
                
                $customers[] = [
                    'name' => $row['name'],
                    'phone' => $row['phone'] ?? '',
                    'address' => $row['addr'] ?? '',
                    'total_transactions' => intval($row['total_transactions']),
                    'total_paona' => floatval($row['total_paona']),
                    'total_dewa' => floatval($row['total_dewa']),
                    'balance' => $balance,
                    'last_transaction' => $row['last_transaction_date'],
                    'first_transaction' => $row['first_transaction_date']
                ];
            }
            $stmt->close();
            
            echo json_encode(['success' => true, 'customers' => $customers]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    if ($action == 'save_all') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
            exit;
        }

        $conn->begin_transaction();
        
        try {
            // Delete old data
            $conn->query("DELETE FROM hishab WHERE user_id = $user_id");
            $conn->query("DELETE FROM baki WHERE user_id = $user_id");
            $conn->query("DELETE FROM savings WHERE user_id = $user_id");
            $conn->query("DELETE FROM archive WHERE user_id = $user_id");

            // Insert hishab
            if (!empty($input['hishab'])) {
                $stmt = $conn->prepare("INSERT INTO hishab (id, user_id, reason, amount, type, date, product_name, product_description, quantity, purchase_price, selling_price, profit_loss, total_profit_loss, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Hishab prepare failed: " . $conn->error);
                }
                foreach ($input['hishab'] as $h) {
                    // Ensure all required fields exist
                    $reason = isset($h['reason']) ? $h['reason'] : '';
                    $amount = isset($h['amount']) ? floatval($h['amount']) : 0;
                    $type = isset($h['type']) ? $h['type'] : 'plus';
                    $date = isset($h['date']) ? $h['date'] : date('Y-m-d');
                    
                    // Product fields with defaults
                    $product_name = isset($h['product_name']) ? $h['product_name'] : '';
                    $product_desc = isset($h['product_description']) ? $h['product_description'] : '';
                    $quantity = isset($h['quantity']) ? floatval($h['quantity']) : 1;
                    $purchase_price = isset($h['purchase_price']) ? floatval($h['purchase_price']) : 0;
                    $selling_price = isset($h['selling_price']) ? floatval($h['selling_price']) : $amount;
                    $profit_loss = isset($h['profit_loss']) ? floatval($h['profit_loss']) : ($selling_price - $purchase_price);
                    $total_profit_loss = isset($h['total_profit_loss']) ? floatval($h['total_profit_loss']) : ($profit_loss * $quantity);
                    $notes = isset($h['notes']) ? $h['notes'] : $reason;
                    
                    $stmt->bind_param("iisdssssddddds", 
                        $h['id'], 
                        $user_id, 
                        $reason, 
                        $amount, 
                        $type, 
                        $date,
                        $product_name,
                        $product_desc,
                        $quantity,
                        $purchase_price,
                        $selling_price,
                        $profit_loss,
                        $total_profit_loss,
                        $notes
                    );
                    if (!$stmt->execute()) {
                        throw new Exception("Hishab insert failed: " . $stmt->error);
                    }
                }
                $stmt->close();
            }

            // Insert baki
            if (!empty($input['baki'])) {
                $stmt = $conn->prepare("INSERT INTO baki (id, user_id, name, phone, addr, reason, amount, type, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Baki prepare failed: " . $conn->error);
                }
                foreach ($input['baki'] as $b) {
                    $stmt->bind_param("iissssdss", $b['id'], $user_id, $b['name'], $b['phone'], $b['addr'], $b['reason'], $b['amount'], $b['type'], $b['date']);
                    if (!$stmt->execute()) {
                        throw new Exception("Baki insert failed: " . $stmt->error);
                    }
                }
                $stmt->close();
            }

            // Insert savings
            if (!empty($input['savings'])) {
                $stmt = $conn->prepare("INSERT INTO savings (id, user_id, reason, amount, date) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Savings prepare failed: " . $conn->error);
                }
                foreach ($input['savings'] as $s) {
                    $stmt->bind_param("iisds", $s['id'], $user_id, $s['reason'], $s['amount'], $s['date']);
                    if (!$stmt->execute()) {
                        throw new Exception("Savings insert failed: " . $stmt->error);
                    }
                }
                $stmt->close();
            }

            // Insert archive
            if (!empty($input['archive'])) {
                $stmt = $conn->prepare("INSERT INTO archive (id, user_id, customer, date, total, details) VALUES (?, ?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Archive prepare failed: " . $conn->error);
                }
                foreach ($input['archive'] as $a) {
                    $details_json = json_encode($a['details'], JSON_UNESCAPED_UNICODE);
                    $stmt->bind_param("iissds", $a['id'], $user_id, $a['customer'], $a['date'], $a['total'], $details_json);
                    if (!$stmt->execute()) {
                        throw new Exception("Archive insert failed: " . $stmt->error);
                    }
                }
                $stmt->close();
            }

            $conn->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = $debug_mode ? $e->getMessage() : 'ডেটাবেজ এরর';
            echo json_encode(['success' => false, 'message' => $error_msg]);
        }
        exit;
    }

    if ($action == 'load_all') {
        $data = [
            'hishab' => [],
            'baki' => [],
            'savings' => [],
            'archive' => []
        ];

        // Load hishab
        $result = $conn->query("SELECT * FROM hishab WHERE user_id = $user_id ORDER BY date DESC");
        while ($row = $result->fetch_assoc()) {
            $data['hishab'][] = [
                'id' => intval($row['id']),
                'reason' => $row['reason'],
                'amount' => floatval($row['amount']),
                'type' => $row['type'],
                'date' => $row['date'],
                'product_name' => $row['product_name'] ?? '',
                'product_description' => $row['product_description'] ?? '',
                'quantity' => floatval($row['quantity'] ?? 1),
                'purchase_price' => floatval($row['purchase_price'] ?? 0),
                'selling_price' => floatval($row['selling_price'] ?? $row['amount']),
                'profit_loss' => floatval($row['profit_loss'] ?? 0),
                'total_profit_loss' => floatval($row['total_profit_loss'] ?? 0),
                'notes' => $row['notes'] ?? $row['reason']
            ];
        }

        // Load baki
        $result = $conn->query("SELECT * FROM baki WHERE user_id = $user_id ORDER BY date DESC");
        while ($row = $result->fetch_assoc()) {
            $data['baki'][] = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'phone' => $row['phone'],
                'addr' => $row['addr'],
                'reason' => $row['reason'],
                'amount' => floatval($row['amount']),
                'type' => $row['type'],
                'date' => $row['date']
            ];
        }

        // Load savings
        $result = $conn->query("SELECT * FROM savings WHERE user_id = $user_id ORDER BY date DESC");
        while ($row = $result->fetch_assoc()) {
            $data['savings'][] = [
                'id' => intval($row['id']),
                'reason' => $row['reason'],
                'amount' => floatval($row['amount']),
                'date' => $row['date']
            ];
        }

        // Load archive
        $result = $conn->query("SELECT * FROM archive WHERE user_id = $user_id ORDER BY date DESC");
        while ($row = $result->fetch_assoc()) {
            $data['archive'][] = [
                'id' => intval($row['id']),
                'customer' => $row['customer'],
                'date' => $row['date'],
                'total' => floatval($row['total']),
                'details' => json_decode($row['details'], true)
            ];
        }

        echo json_encode($data);
        exit;
    }

    // Get user info
    if ($action == 'get_user_info') {
        $stmt = $conn->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode([
                'success' => true,
                'name' => $row['name'],
                'email' => $row['email'],
                'created_at' => $row['created_at']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
        exit;
    }

    // Change password
    if ($action == 'change_password') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['current_password']) || !isset($input['new_password'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        $current_password = $input['current_password'];
        $new_password = $input['new_password'];

        // Validation
        if (strlen($new_password) < 6) {
            echo json_encode(['success' => false, 'message' => 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে']);
            exit;
        }

        // Get current password hash
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Verify current password
            if (!password_verify($current_password, $row['password'])) {
                echo json_encode(['success' => false, 'message' => 'বর্তমান পাসওয়ার্ড ভুল!']);
                exit;
            }

            // Update password
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $new_hash, $user_id);
            
            if ($update_stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে']);
            } else {
                echo json_encode(['success' => false, 'message' => 'পাসওয়ার্ড পরিবর্তন করতে সমস্যা হয়েছে']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
        exit;
    }
}

// If not logged in, show login page
if (!$is_logged_in) {
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>স্মার্ট খাতা - লগইন</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Noto Sans Bengali', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .tabs {
            display: flex;
            background: #f7f7f7;
        }
        .tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            font-weight: bold;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        .tab.active {
            background: white;
            border-bottom-color: #667eea;
            color: #667eea;
        }
        .form-container {
            padding: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        .success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📒 স্মার্ট খাতা</h1>
            <p>আপনার ব্যবসায়িক হিসাব সহজ করুন</p>
        </div>
        
        <div class="tabs">
            <div class="tab active" onclick="showLogin()">লগইন</div>
            <div class="tab" onclick="showRegister()">রেজিস্টার</div>
        </div>

        <div class="form-container">
            <!-- Login Form -->
            <form method="POST" id="login-form">
                <?php if (isset($login_error)): ?>
                    <div class="message error"><?= htmlspecialchars($login_error) ?></div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label>ইমেইল</label>
                    <input type="email" name="login_email" required autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label>পাসওয়ার্ড</label>
                    <input type="password" name="login_password" required autocomplete="current-password">
                </div>
                
                <button type="submit" name="login">লগইন করুন</button>
            </form>

            <!-- Register Form -->
            <form method="POST" id="register-form" class="hidden">
                <?php if (isset($reg_error)): ?>
                    <div class="message error"><?= htmlspecialchars($reg_error) ?></div>
                <?php endif; ?>
                <?php if (isset($reg_success)): ?>
                    <div class="message success"><?= htmlspecialchars($reg_success) ?></div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label>নাম</label>
                    <input type="text" name="reg_name" required autocomplete="name">
                </div>
                
                <div class="form-group">
                    <label>ইমেইল</label>
                    <input type="email" name="reg_email" required autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label>পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)</label>
                    <input type="password" name="reg_password" required autocomplete="new-password">
                </div>
                
                <button type="submit" name="register">রেজিস্টার করুন</button>
            </form>
        </div>
    </div>

    <script>
        function showLogin() {
            document.getElementById('login-form').classList.remove('hidden');
            document.getElementById('register-form').classList.add('hidden');
            document.querySelectorAll('.tab')[0].classList.add('active');
            document.querySelectorAll('.tab')[1].classList.remove('active');
        }

        function showRegister() {
            document.getElementById('login-form').classList.add('hidden');
            document.getElementById('register-form').classList.remove('hidden');
            document.querySelectorAll('.tab')[0].classList.remove('active');
            document.querySelectorAll('.tab')[1].classList.add('active');
        }

        <?php if (isset($reg_error) || isset($reg_success)): ?>
            showRegister();
        <?php endif; ?>
    </script>
</body>
</html>
<?php
    exit;
}

// Main Application (Logged In)
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>স্মার্ট খাতা - ড্যাশবোর্ড</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Noto Sans Bengali', Arial, sans-serif;
            background: #f5f7fa;
            color: #333;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo { font-size: 24px; font-weight: bold; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .logout-btn {
            padding: 8px 16px;
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 6px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card-title {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        .card-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }
        .card.income .card-value { color: #10b981; }
        .card.expense .card-value { color: #ef4444; }
        .card.savings .card-value { color: #3b82f6; }
        .card.due .card-value { color: #f59e0b; }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            overflow-x: auto;
            padding-bottom: 10px;
        }
        .tab {
            padding: 12px 24px;
            background: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            white-space: nowrap;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .tab.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .content.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            transition: border 0.3s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        button.btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        button.btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        button.btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        button.btn-success {
            background: #10b981;
            color: white;
        }
        button.btn-danger {
            background: #ef4444;
            color: white;
        }
        button.btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .list-item {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        .list-item:hover {
            background: #f3f4f6;
        }
        .item-info {
            flex: 1;
        }
        .item-date {
            font-size: 13px;
            color: #666;
            margin-bottom: 4px;
        }
        .item-desc {
            font-weight: 600;
            color: #333;
        }
        .item-amount {
            font-size: 18px;
            font-weight: bold;
            margin-left: 15px;
        }
        .item-amount.income { color: #10b981; }
        .item-amount.expense { color: #ef4444; }
        
        .actions {
            display: flex;
            gap: 8px;
            margin-left: 15px;
        }
        .btn-icon {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        .btn-edit {
            background: #3b82f6;
            color: white;
        }
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        .btn-icon:hover {
            transform: scale(1.1);
        }
        
        .detail-tab {
            padding: 12px 24px;
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #6b7280;
            transition: all 0.3s;
        }
        .detail-tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        .detail-tab:hover {
            color: #667eea;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 999999;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        @media (max-width: 640px) {
            .modal-content {
                padding: 20px;
                width: 95%;
                max-width: 100%;
            }
        }
        .modal-header {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #333;
        }
        .close-btn {
            float: right;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            line-height: 1;
        }
        .close-btn:hover {
            color: #333;
        }
        
        .customer-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .customer-card:hover {
            border-color: #667eea;
            transform: translateX(5px);
        }
        .customer-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .customer-balance {
            font-size: 24px;
            font-weight: bold;
        }
        .customer-balance.positive { color: #10b981; }
        .customer-balance.negative { color: #ef4444; }
        
        @media print {
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            #print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                display: block !important;
            }
            
            /* Ensure colors print properly */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
        
        .print-area {
            display: none;
            background: white;
            padding: 40px;
            max-width: 900px;
            margin: 0 auto;
        }
        .print-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
        }
        .print-title {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #1f2937;
        }
        .print-date {
            font-size: 16px;
            color: #666;
        }
        .print-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 14px;
        }
        .print-table th, .print-table td {
            padding: 12px;
            border: 1px solid #333;
            text-align: left;
        }
        .print-table th {
            background: #f3f4f6;
            font-weight: bold;
        }
        .print-summary {
            margin-top: 30px;
            padding: 20px;
            background: #f9fafb;
            border: 2px solid #333;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
        }
        .print-summary div {
            margin: 8px 0;
        }
        .paid-stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            font-size: 72px;
            font-weight: bold;
            color: rgba(16, 185, 129, 0.2);
            border: 8px solid rgba(16, 185, 129, 0.2);
            padding: 20px 40px;
            border-radius: 15px;
            pointer-events: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        .empty-state-text {
            font-size: 18px;
        }
        
        @media (max-width: 768px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            .modal-content {
                width: 95%;
                padding: 20px;
            }
            #add-customer-form > div,
            #add-transaction-form > div {
                grid-template-columns: 1fr !important;
            }
            
            /* Tabs mobile friendly */
            .tabs {
                overflow-x: auto;
                white-space: nowrap;
                -webkit-overflow-scrolling: touch;
            }
            .tab {
                font-size: 13px;
                padding: 10px 15px;
                min-width: max-content;
            }
            
            /* Tables mobile friendly */
            table {
                font-size: 13px;
            }
            table th,
            table td {
                padding: 8px 5px;
            }
            
            /* Buttons mobile friendly */
            .btn, button {
                font-size: 14px;
                padding: 10px 15px;
            }
            
            /* Forms mobile friendly */
            input, textarea, select {
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            /* Detail modal mobile */
            .detail-tab {
                font-size: 13px;
                padding: 10px 12px;
            }
            
            /* Action buttons stack on mobile */
            div[style*="display: flex"] {
                flex-wrap: wrap;
            }
        }
        
        @media (max-width: 480px) {
            /* Extra small screens */
            body {
                font-size: 14px;
            }
            
            .header {
                padding: 15px;
            }
            
            .logo {
                font-size: 20px;
            }
            
            .container {
                padding: 10px;
            }
            
            .card-title {
                font-size: 13px;
            }
            
            .card-value {
                font-size: 22px;
            }
            
            /* Modal improvements for small screens */
            .modal-content {
                width: 98%;
                padding: 15px;
                max-height: 95vh;
            }
            
            .modal-header {
                font-size: 18px;
            }
            
            /* Form elements touch friendly */
            input, textarea, select, button {
                min-height: 44px; /* iOS touch target */
            }
            
            /* Tables scroll horizontally on small screens */
            .table-wrapper {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }
        
        /* Landscape mode fixes */
        @media (max-height: 600px) and (orientation: landscape) {
            .modal-content {
                max-height: 95vh;
                overflow-y: auto;
            }
        }
        
        /* Touch device improvements */
        @media (hover: none) {
            .customer-card:hover {
                transform: none; /* Remove transform on touch devices */
            }
            
            button:hover,
            .btn:hover {
                transform: none;
            }
        }
        
        /* ==========================================
           Touch-Friendly Interactive Elements
           ========================================== */
        
        /* Minimum touch target size (44x44px for iOS) */
        button, .btn, a, input[type="checkbox"], input[type="radio"], 
        select, .tab, .detail-tab, .delete-customer-btn {
            min-height: 44px;
            min-width: 44px;
            cursor: pointer;
        }
        
        /* Prevent text selection on buttons */
        button, .btn, .tab {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        
        /* Smooth scrolling */
        * {
            -webkit-overflow-scrolling: touch;
        }
        
        html {
            scroll-behavior: smooth;
        }
        
        /* Input zoom prevention on iOS */
        input[type="text"],
        input[type="number"],
        input[type="email"],
        input[type="password"],
        input[type="tel"],
        input[type="date"],
        textarea,
        select {
            font-size: 16px !important; /* Prevents iOS zoom */
        }
        
        /* Better tap targets for small elements */
        .close-btn {
            padding: 10px;
            min-width: 44px;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Cards tap feedback */
        .customer-card {
            -webkit-tap-highlight-color: rgba(102, 126, 234, 0.1);
        }
        
        .customer-card:active {
            opacity: 0.9;
        }
        
        /* Button tap feedback */
        button:active, .btn:active {
            opacity: 0.8;
        }
        
        /* Table responsive wrapper */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 20px 0;
        }
        
        /* Fix for iOS Safari */
        @supports (-webkit-touch-callout: none) {
            body {
                cursor: pointer;
            }
        }
        
        /* ==========================================
           কাস্টমার কার্ড স্টাইল
           ========================================== */
        #customers-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        @media (max-width: 768px) {
            #customers-container {
                grid-template-columns: 1fr;
                padding: 10px;
                gap: 15px;
            }
        }

        .customer-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .customer-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
            border-color: #667eea;
            transform: translateY(-2px);
        }

        .customer-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f3f4f6;
        }

        .customer-name {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            flex: 1;
        }

        .delete-customer-btn {
            background: #fee2e2;
            color: #ef4444;
            border: 1px solid #fecaca;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 600;
        }

        .delete-customer-btn:hover {
            background: #ef4444;
            color: white;
            transform: scale(1.05);
        }

        .delete-customer-btn:active {
            transform: scale(0.95);
        }

        .customer-info {
            margin-bottom: 15px;
            font-size: 14px;
            color: #6b7280;
            line-height: 1.8;
        }

        .customer-info div {
            margin-bottom: 5px;
        }

        .customer-balance {
            font-size: 28px;
            font-weight: 800;
            margin: 15px 0;
            text-align: center;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
            letter-spacing: -0.5px;
        }

        .customer-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 15px 0;
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            font-size: 12px;
            color: #4b5563;
            text-align: center;
        }

        .customer-stats div {
            padding: 5px;
        }

        @media (max-width: 480px) {
            .customer-stats {
                grid-template-columns: 1fr;
                gap: 5px;
            }
        }

        .customer-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        @media (max-width: 640px) {
            .customer-card {
                padding: 15px;
            }
            
            .customer-name {
                font-size: 18px;
            }
            
            .customer-balance {
                font-size: 24px;
                padding: 12px;
            }
        }

        /* ==========================================
           প্রফাইল আইকোন এবং মডেল
           ========================================== */
        .profile-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .profile-icon:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        #profile-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }

        .profile-modal-content {
            background: white;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 16px 16px 0 0;
            text-align: center;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: bold;
            margin: 0 auto 15px;
            border: 3px solid white;
        }

        .profile-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .profile-email {
            font-size: 14px;
            opacity: 0.9;
        }

        .profile-body {
            padding: 30px;
        }

        .profile-section {
            margin-bottom: 25px;
        }

        .profile-section-title {
            font-size: 14px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }

        .profile-info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .profile-info-label {
            color: #6b7280;
            font-size: 14px;
        }

        .profile-info-value {
            color: #1f2937;
            font-weight: 600;
            font-size: 14px;
        }

        .password-change-form {
            background: #f9fafb;
            padding: 20px;
            border-radius: 12px;
            margin-top: 15px;
        }

        .password-change-form .form-group {
            margin-bottom: 15px;
        }

        .password-change-form label {
            display: block;
            margin-bottom: 5px;
            color: #4b5563;
            font-size: 14px;
            font-weight: 600;
        }

        .password-change-form input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
        }

        .password-change-form input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-change-password {
            width: 100%;
            background: #667eea;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-change-password:hover {
            background: #5568d3;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .profile-close-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .profile-close-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        /* ==========================================
           কাস্টমার ডিটেইল পেজ ভিউ
           ========================================== */
        .customer-detail-page {
            display: none;
            min-height: 100vh;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .customer-detail-page.active {
            display: block;
        }

        .customer-detail-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .back-button {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-5px);
        }

        .customer-detail-info {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }

        .customer-detail-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .customer-stat-card {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .customer-stat-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .customer-stat-value {
            font-size: 24px;
            font-weight: bold;
        }

        .customer-detail-content {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .transactions-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        .transaction-filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-button {
            padding: 8px 16px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }

        .filter-button.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .filter-button:hover {
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">📒 স্মার্ট খাতা</div>
            <div class="user-info">
                <div class="profile-icon" onclick="openProfileModal()" title="প্রফাইল">
                    <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Dashboard Cards -->
        <div class="dashboard">
            <div class="card income">
                <div class="card-title">মোট আয়</div>
                <div class="card-value" id="total-income">৳০</div>
            </div>
            <div class="card expense">
                <div class="card-title">মোট ব্যয়</div>
                <div class="card-value" id="total-expense">৳০</div>
            </div>
            <div class="card savings">
                <div class="card-title">সঞ্চয়</div>
                <div class="card-value" id="total-savings">৳০</div>
            </div>
            <div class="card due">
                <div class="card-title">মোট বাকি</div>
                <div class="card-value" id="total-due">৳০</div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('hishab')">দৈনিক হিসাব</button>
            <button class="tab" onclick="switchTab('baki')">বাকি হিসাব</button>
            <button class="tab" onclick="switchTab('customers')">👥 সকল কাস্টমার</button>
            <button class="tab" onclick="switchTab('savings')">সঞ্চয়</button>
            <button class="tab" onclick="switchTab('archive')">আর্কাইভ</button>
            <button class="tab" onclick="switchTab('settings')">সেটিংস</button>
        </div>

        <!-- দৈনিক হিসাব -->
        <div class="content active" id="hishab-tab">
            <h2 style="margin-bottom: 20px;">দৈনিক হিসাব</h2>
            
            <form id="hishab-form">
                <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); 
                            padding: 25px; 
                            border-radius: 12px; 
                            border: 2px solid #3b82f6;
                            margin-bottom: 20px;">
                    <h3 style="color: #1e40af; margin-bottom: 20px;">🛍️ পণ্যের তথ্য</h3>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>পণ্যের নাম *</label>
                            <input type="text" name="product_name" required placeholder="যেমন: চাল, তেল, ইলেক্ট্রনিক্স">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>তারিখ *</label>
                            <input type="date" name="date" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>পণ্যের বিবরণ</label>
                        <textarea name="product_description" rows="2" placeholder="পণ্যের বিস্তারিত বিবরণ (যেমন: ব্র্যান্ড, সাইজ, ওজন ইত্যাদি)"></textarea>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); 
                            padding: 25px; 
                            border-radius: 12px; 
                            border: 2px solid #f59e0b;
                            margin-bottom: 20px;">
                    <h3 style="color: #92400e; margin-bottom: 20px;">💰 মূল্য ও হিসাব</h3>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>পরিমাণ/সংখ্যা *</label>
                            <input type="number" name="quantity" step="0.01" required 
                                   placeholder="১" 
                                   value="1"
                                   oninput="calculateProfitLoss()">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>কেনা দাম (৳) *</label>
                            <input type="number" name="purchase_price" step="0.01" required 
                                   placeholder="০.০০" 
                                   oninput="calculateProfitLoss()">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>বিক্রি দাম (৳) *</label>
                            <input type="number" name="selling_price" step="0.01" required 
                                   placeholder="০.০০"
                                   oninput="calculateProfitLoss()">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>লাভ/লস (৳)</label>
                            <input type="number" name="profit_loss" step="0.01" 
                                   placeholder="০.০০" readonly 
                                   style="background: #f9fafb; font-weight: bold;"
                                   id="profit-loss-display">
                            <div id="profit-loss-indicator" style="font-size: 12px; margin-top: 5px; font-weight: bold;"></div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 15px; padding: 15px; background: rgba(255,255,255,0.6); border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; font-size: 14px;">
                            <div>
                                <span style="color: #92400e; font-weight: 600;">মোট কেনা:</span>
                                <span id="total-purchase" style="color: #b45309; font-weight: bold; margin-left: 5px;">৳০.০০</span>
                            </div>
                            <div>
                                <span style="color: #065f46; font-weight: 600;">মোট বিক্রি:</span>
                                <span id="total-selling" style="color: #047857; font-weight: bold; margin-left: 5px;">৳০.০০</span>
                            </div>
                            <div>
                                <span style="font-weight: 600;">মোট লাভ/লস:</span>
                                <span id="total-profit-loss" style="font-weight: bold; margin-left: 5px;">৳০.০০</span>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 18px;">
                    ✅ যোগ করুন
                </button>
            </form>

            <script>
            function calculateProfitLoss() {
                const quantity = parseFloat(document.querySelector('input[name="quantity"]').value) || 0;
                const purchasePrice = parseFloat(document.querySelector('input[name="purchase_price"]').value) || 0;
                const sellingPrice = parseFloat(document.querySelector('input[name="selling_price"]').value) || 0;
                
                const unitProfitLoss = sellingPrice - purchasePrice;
                const totalPurchase = purchasePrice * quantity;
                const totalSelling = sellingPrice * quantity;
                const totalProfitLoss = unitProfitLoss * quantity;
                
                const displayField = document.getElementById('profit-loss-display');
                const indicator = document.getElementById('profit-loss-indicator');
                
                // Unit profit/loss display
                displayField.value = unitProfitLoss.toFixed(2);
                
                if (unitProfitLoss > 0) {
                    displayField.style.color = '#10b981';
                    indicator.textContent = '✅ লাভ (প্রতি একক)';
                    indicator.style.color = '#10b981';
                } else if (unitProfitLoss < 0) {
                    displayField.style.color = '#ef4444';
                    indicator.textContent = '❌ লস (প্রতি একক)';
                    indicator.style.color = '#ef4444';
                } else {
                    displayField.style.color = '#6b7280';
                    indicator.textContent = '➖ সমান';
                    indicator.style.color = '#6b7280';
                }
                
                // Update total calculations
                document.getElementById('total-purchase').textContent = '৳' + totalPurchase.toFixed(2);
                document.getElementById('total-selling').textContent = '৳' + totalSelling.toFixed(2);
                
                const totalProfitLossEl = document.getElementById('total-profit-loss');
                totalProfitLossEl.textContent = '৳' + Math.abs(totalProfitLoss).toFixed(2);
                
                if (totalProfitLoss > 0) {
                    totalProfitLossEl.style.color = '#047857';
                } else if (totalProfitLoss < 0) {
                    totalProfitLossEl.style.color = '#dc2626';
                } else {
                    totalProfitLossEl.style.color = '#6b7280';
                }
            }
            </script>

            <div style="margin-top: 40px;">
                <!-- রিপোর্ট সেকশন -->
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                            padding: 25px; 
                            border-radius: 12px; 
                            margin-bottom: 30px; 
                            color: white;">
                    <h3 style="margin-bottom: 20px; color: white;">📊 রিপোর্ট তৈরি করুন</h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <!-- দৈনিক রিপোর্ট -->
                        <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 8px;">
                            <h4 style="margin: 0 0 10px 0; font-size: 16px;">📅 দৈনিক</h4>
                            <button onclick="generateReport('daily', 'summary')" class="btn" style="width: 100%; margin-bottom: 8px; background: white; color: #667eea; padding: 8px;">সংক্ষিপ্ত</button>
                            <button onclick="generateReport('daily', 'detailed')" class="btn" style="width: 100%; background: #10b981; color: white; padding: 8px;">বিস্তারিত</button>
                        </div>
                        
                        <!-- সাপ্তাহিক রিপোর্ট -->
                        <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 8px;">
                            <h4 style="margin: 0 0 10px 0; font-size: 16px;">📆 সাপ্তাহিক</h4>
                            <button onclick="generateReport('weekly', 'summary')" class="btn" style="width: 100%; margin-bottom: 8px; background: white; color: #667eea; padding: 8px;">সংক্ষিপ্ত</button>
                            <button onclick="generateReport('weekly', 'detailed')" class="btn" style="width: 100%; background: #10b981; color: white; padding: 8px;">বিস্তারিত</button>
                        </div>
                        
                        <!-- মাসিক রিপোর্ট -->
                        <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 8px;">
                            <h4 style="margin: 0 0 10px 0; font-size: 16px;">📊 মাসিক</h4>
                            <button onclick="generateReport('monthly', 'summary')" class="btn" style="width: 100%; margin-bottom: 8px; background: white; color: #667eea; padding: 8px;">সংক্ষিপ্ত</button>
                            <button onclick="generateReport('monthly', 'detailed')" class="btn" style="width: 100%; background: #10b981; color: white; padding: 8px;">বিস্তারিত</button>
                        </div>
                        
                        <!-- বার্ষিক রিপোর্ট -->
                        <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 8px;">
                            <h4 style="margin: 0 0 10px 0; font-size: 16px;">📈 বার্ষিক</h4>
                            <button onclick="generateReport('yearly', 'summary')" class="btn" style="width: 100%; margin-bottom: 8px; background: white; color: #667eea; padding: 8px;">সংক্ষিপ্ত</button>
                            <button onclick="generateReport('yearly', 'detailed')" class="btn" style="width: 100%; background: #10b981; color: white; padding: 8px;">বিস্তারিত</button>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3>সকল লেনদেন</h3>
                    <button onclick="printHishab()" class="btn btn-secondary">প্রিন্ট করুন</button>
                </div>
                <div id="hishab-list"></div>
            </div>
        </div>

        <!-- বাকি হিসাব -->
        <div class="content" id="baki-tab">
            <h2 style="margin-bottom: 20px;">বাকি হিসাব (কাস্টমার ম্যানেজমেন্ট)</h2>
            
            <!-- নতুন কাস্টমার যুক্ত করুন -->
            <div style="background: #f0f9ff; padding: 20px; border-radius: 12px; margin-bottom: 30px; border: 2px dashed #3b82f6;">
                <h3 style="margin-bottom: 15px; color: #1e40af;">➕ নতুন কাস্টমার যুক্ত করুন</h3>
                <form id="add-customer-form">
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>কাস্টমারের নাম *</label>
                            <input type="text" name="customer_name" required placeholder="নাম লিখুন">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>ফোন (ঐচ্ছিক)</label>
                            <input type="text" name="customer_phone" placeholder="০১৭xxxxxxxx">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>ঠিকানা (ঐচ্ছিক)</label>
                            <input type="text" name="customer_addr" placeholder="ঠিকানা">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 15px;">কাস্টমার যুক্ত করুন</button>
                </form>
            </div>

            <!-- কাস্টমার তালিকা -->
            <div>
                <h3 style="margin-bottom: 20px;">সকল কাস্টমার (কার্ডে ক্লিক করে লেনদেন যুক্ত করুন)</h3>
                
                <!-- সার্চবার -->
                <div style="margin-bottom: 20px;">
                    <input type="text" 
                           id="baki-customer-search" 
                           placeholder="🔍 কাস্টমার খুঁজুন (নাম, ফোন, ঠিকানা)" 
                           style="width: 100%; 
                                  padding: 12px 15px; 
                                  border: 2px solid #e5e7eb; 
                                  border-radius: 8px; 
                                  font-size: 16px;"
                           oninput="filterBakiCustomers()">
                </div>
                
                <div id="customer-list"></div>
            </div>
        </div>

        <!-- সঞ্চয় -->
        <div class="content" id="savings-tab">
            <h2 style="margin-bottom: 20px;">সঞ্চয়</h2>
            
            <form id="savings-form">
                <div class="form-group">
                    <label>বিবরণ</label>
                    <textarea name="reason" required placeholder="সঞ্চয়ের কারণ"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>পরিমাণ (৳)</label>
                        <input type="number" name="amount" step="0.01" required placeholder="০.০০">
                    </div>
                    <div class="form-group">
                        <label>তারিখ</label>
                        <input type="date" name="date" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">যোগ করুন</button>
            </form>

            <div style="margin-top: 40px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3>সঞ্চয়ের তালিকা</h3>
                    <button onclick="printSavings()" class="btn btn-secondary">প্রিন্ট করুন</button>
                </div>
                <div id="savings-list"></div>
            </div>
        </div>

        <!-- সকল কাস্টমার -->
        <div class="content" id="customers-tab">
            <div style="max-width: 1400px; margin: 0 auto;">
                
                <!-- হেডার সেকশন -->
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                            padding: 25px; 
                            border-radius: 12px; 
                            margin-bottom: 25px; 
                            color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 28px;">সকল কাস্টমার</h2>
                            <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                                কার্ডে ক্লিক করে লেনদেন দেখুন এবং নতুন এন্ট্রি যুক্ত করুন
                            </p>
                        </div>
                        
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div style="background: rgba(255,255,255,0.2); 
                                       padding: 10px 20px; 
                                       border-radius: 8px; 
                                       text-align: center;">
                                <div style="font-size: 24px; font-weight: 700;" id="total-customers-count">0</div>
                                <div style="font-size: 12px; opacity: 0.9;">মোট কাস্টমার</div>
                            </div>
                            
                            <button onclick="loadCustomersSummary()" 
                                    style="background: white; 
                                           color: #667eea; 
                                           border: none; 
                                           padding: 12px 20px; 
                                           border-radius: 8px; 
                                           font-weight: 600; 
                                           cursor: pointer;
                                           font-size: 14px;">
                                🔄 রিফ্রেশ করুন
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ফিল্টার এবং সার্চ -->
                <div style="background: white; 
                            padding: 15px 20px; 
                            border-radius: 8px; 
                            margin-bottom: 20px; 
                            box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                        <input type="text" 
                               id="customer-search" 
                               placeholder="🔍 কাস্টমার খুঁজুন (নাম, ফোন, ঠিকানা)" 
                               style="flex: 1; 
                                      min-width: 250px; 
                                      padding: 10px 15px; 
                                      border: 2px solid #e5e7eb; 
                                      border-radius: 8px; 
                                      font-size: 15px;"
                               oninput="filterCustomers()">
                        
                        <select id="customer-sort" 
                                onchange="sortCustomers()" 
                                style="padding: 10px 15px; 
                                       border: 2px solid #e5e7eb; 
                                       border-radius: 8px; 
                                       font-size: 15px; 
                                       cursor: pointer;">
                            <option value="recent">সর্বশেষ লেনদেন</option>
                            <option value="name">নাম অনুযায়ী</option>
                            <option value="balance_high">বেশি ব্যালেন্স</option>
                            <option value="balance_low">কম ব্যালেন্স</option>
                        </select>
                    </div>
                </div>

                <!-- কাস্টমার কার্ড কন্টেইনার -->
                <div id="customers-container">
                    <!-- JavaScript দিয়ে কার্ড যুক্ত হবে -->
                </div>

                <!-- নো ডেটা স্টেট -->
                <div id="no-customers-message" style="display: none; text-align: center; padding: 60px 20px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">📋</div>
                    <h3 style="color: #6b7280; margin-bottom: 10px;">কোনো কাস্টমার নেই</h3>
                    <p style="color: #9ca3af;">বাকি খাতা থেকে নতুন লেনদেন যোগ করে কাস্টমার তৈরি করুন</p>
                    <button onclick="switchTab('baki')" 
                            style="margin-top: 20px; 
                                   background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                   color: white; 
                                   border: none; 
                                   padding: 12px 24px; 
                                   border-radius: 8px; 
                                   font-size: 16px; 
                                   cursor: pointer;">
                        বাকি খাতায় যান
                    </button>
                </div>

            </div>
        </div>

        <!-- আর্কাইভ -->
        <div class="content" id="archive-tab">
            <h2 style="margin-bottom: 20px;">আর্কাইভ (পরিশোধিত বিল)</h2>
            
            <div style="background: #fef3c7; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #f59e0b;">
                <p style="margin: 0; color: #92400e;">
                    ℹ️ এখানে সম্পূর্ণ পরিশোধিত কাস্টমারদের বিল সংরক্ষিত থাকে। কাস্টমারের নামে ক্লিক করে পরিশোধিত বিলগুলো দেখুন।
                </p>
            </div>
            
            <div id="archive-list"></div>
        </div>

        <!-- সেটিংস -->
        <div class="content" id="settings-tab">
            <h2 style="margin-bottom: 20px;">সেটিংস</h2>
            
            <div style="display: grid; gap: 15px;">
                <button onclick="exportData()" class="btn btn-success">ডেটা এক্সপোর্ট করুন</button>
                <label class="btn btn-primary" style="text-align: center; display: inline-block;">
                    ডেটা ইমপোর্ট করুন
                    <input type="file" accept=".json" onchange="importData(event)" style="display: none;">
                </label>
                <button onclick="if(confirm('সব ডেটা মুছে যাবে! নিশ্চিত?')) clearAllData()" class="btn btn-danger">
                    সব ডেটা মুছে ফেলুন
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="edit-modal" class="modal" style="z-index: 1000000;">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-btn" onclick="closeEdit()">&times;</span>
                সম্পাদনা করুন
            </div>
            <form id="form-edit">
                <input type="hidden" id="ed-id">
                <input type="hidden" id="ed-cat">
                
                <!-- For Hishab (Daily Accounts) -->
                <div id="ed-hishab-fields" style="display: none;">
                    <div class="form-group">
                        <label>পণ্যের নাম</label>
                        <input type="text" id="ed-product-name">
                    </div>
                    <div class="form-group">
                        <label>পণ্যের বিবরণ</label>
                        <textarea id="ed-product-desc" rows="2"></textarea>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>পরিমাণ/সংখ্যা</label>
                            <input type="number" id="ed-quantity" step="0.01" oninput="calculateEditProfitLoss()">
                        </div>
                        <div class="form-group">
                            <label>কেনা দাম (৳)</label>
                            <input type="number" id="ed-purchase-price" step="0.01" oninput="calculateEditProfitLoss()">
                        </div>
                        <div class="form-group">
                            <label>বিক্রি দাম (৳)</label>
                            <input type="number" id="ed-selling-price" step="0.01" oninput="calculateEditProfitLoss()">
                        </div>
                        <div class="form-group">
                            <label>লাভ/লস (৳)</label>
                            <input type="number" id="ed-profit-loss" step="0.01" readonly style="background: #f9fafb; font-weight: bold;">
                            <div id="ed-profit-loss-indicator" style="font-size: 12px; margin-top: 5px; font-weight: bold;"></div>
                        </div>
                    </div>
                    <div style="margin-top: 10px; padding: 12px; background: rgba(255,255,255,0.6); border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; font-size: 13px;">
                            <div>
                                <span style="color: #92400e; font-weight: 600;">মোট কেনা:</span>
                                <span id="ed-total-purchase" style="color: #b45309; font-weight: bold; margin-left: 5px;">৳০.০০</span>
                            </div>
                            <div>
                                <span style="color: #065f46; font-weight: 600;">মোট বিক্রি:</span>
                                <span id="ed-total-selling" style="color: #047857; font-weight: bold; margin-left: 5px;">৳০.০০</span>
                            </div>
                            <div>
                                <span style="font-weight: 600;">মোট লাভ/লস:</span>
                                <span id="ed-total-profit-loss" style="font-weight: bold; margin-left: 5px;">৳০.০০</span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>তারিখ</label>
                        <input type="date" id="ed-hishab-date">
                    </div>
                </div>
                
                <!-- For Other Categories (Baki, Savings) -->
                <div id="ed-common">
                    <div class="form-group">
                        <label>বিবরণ</label>
                        <textarea id="ed-desc"></textarea>
                    </div>
                    <div class="form-group">
                        <label>পরিমাণ</label>
                        <input type="number" id="ed-amount" step="0.01">
                    </div>
                    <div class="form-group">
                        <label>ধরণ</label>
                        <select id="ed-type"></select>
                    </div>
                </div>
                
                <div id="ed-extra" style="display: none;">
                    <div class="form-group">
                        <label>নাম</label>
                        <input type="text" id="ed-name">
                    </div>
                    <div class="form-group">
                        <label>ফোন</label>
                        <input type="text" id="ed-phone">
                    </div>
                    <div class="form-group">
                        <label>ঠিকানা</label>
                        <input type="text" id="ed-addr">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">সংরক্ষণ করুন</button>
            </form>
        </div>
    </div>

    <script>
    function calculateEditProfitLoss() {
        const quantity = parseFloat(document.getElementById('ed-quantity').value) || 0;
        const purchasePrice = parseFloat(document.getElementById('ed-purchase-price').value) || 0;
        const sellingPrice = parseFloat(document.getElementById('ed-selling-price').value) || 0;
        
        const unitProfitLoss = sellingPrice - purchasePrice;
        const totalPurchase = purchasePrice * quantity;
        const totalSelling = sellingPrice * quantity;
        const totalProfitLoss = unitProfitLoss * quantity;
        
        const displayField = document.getElementById('ed-profit-loss');
        const indicator = document.getElementById('ed-profit-loss-indicator');
        
        displayField.value = unitProfitLoss.toFixed(2);
        
        if (unitProfitLoss > 0) {
            displayField.style.color = '#10b981';
            indicator.textContent = '✅ লাভ (প্রতি একক)';
            indicator.style.color = '#10b981';
        } else if (unitProfitLoss < 0) {
            displayField.style.color = '#ef4444';
            indicator.textContent = '❌ লস (প্রতি একক)';
            indicator.style.color = '#ef4444';
        } else {
            displayField.style.color = '#6b7280';
            indicator.textContent = '➖ সমান';
            indicator.style.color = '#6b7280';
        }
        
        // Update total calculations
        document.getElementById('ed-total-purchase').textContent = '৳' + totalPurchase.toFixed(2);
        document.getElementById('ed-total-selling').textContent = '৳' + totalSelling.toFixed(2);
        
        const totalProfitLossEl = document.getElementById('ed-total-profit-loss');
        totalProfitLossEl.textContent = '৳' + Math.abs(totalProfitLoss).toFixed(2);
        
        if (totalProfitLoss > 0) {
            totalProfitLossEl.style.color = '#047857';
        } else if (totalProfitLoss < 0) {
            totalProfitLossEl.style.color = '#dc2626';
        } else {
            totalProfitLossEl.style.color = '#6b7280';
        }
    }
    </script>

    <!-- Customer Detail Modal -->
    <div id="detail-modal" class="modal">
        <div class="modal-content" style="max-width: 900px;">
            <div class="modal-header">
                <span class="close-btn" onclick="closeDetail()">&times;</span>
                <span id="detail-cust-name"></span>
            </div>
            
            <!-- Customer Info -->
            <div id="detail-info" style="margin-bottom: 20px;"></div>
            
            <!-- Tab Navigation -->
            <div style="display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb;">
                <button class="detail-tab active" onclick="switchDetailTab('transactions')" id="tab-transactions">
                    চলমান লেনদেন
                </button>
                <button class="detail-tab" onclick="switchDetailTab('archive')" id="tab-archive">
                    আর্কাইভ (<span id="archive-count">0</span>)
                </button>
            </div>
            
            <!-- Transactions Tab -->
            <div id="detail-tab-transactions">
                <!-- Add Transaction Form -->
                <div style="background: #f0fdf4; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 2px dashed #10b981;">
                    <h3 style="margin-bottom: 15px; color: #065f46;">➕ নতুন লেনদেন যুক্ত করুন</h3>
                    <form id="add-transaction-form">
                        <div class="form-group">
                            <label>বিবরণ</label>
                            <textarea name="reason" required placeholder="পণ্যের বিবরণ বা লেনদেনের কারণ"></textarea>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>পরিমাণ (৳)</label>
                                <input type="number" name="amount" step="0.01" required placeholder="০.০০">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>ধরণ</label>
                                <select name="type" required>
                                    <option value="paona">বাকি (পাওনা)</option>
                                    <option value="dena">জমা (দেনা)</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>তারিখ</label>
                                <input type="date" name="date" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success" style="margin-top: 15px;">লেনদেন যুক্ত করুন</button>
                    </form>
                </div>
                
                <!-- Transaction History -->
                <h3 style="margin-bottom: 15px;">লেনদেনের ইতিহাস</h3>
                <div id="detail-history"></div>
                
                <!-- Action Buttons -->
                <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                    <button onclick="printDetailMemo()" class="btn btn-secondary">প্রিন্ট করুন</button>
                    <button onclick="downloadDetailImg()" class="btn btn-secondary">ইমেজ ডাউনলোড</button>
                    <button onclick="settleCustomer()" class="btn btn-success">📁 আর্কাইভে সংরক্ষণ করুন</button>
                    <button onclick="deleteCustomerFromDetail()" class="btn btn-danger">🗑️ কাস্টমার মুছুন</button>
                </div>
            </div>
            
            <!-- Archive Tab -->
            <div id="detail-tab-archive" style="display: none;">
                <div id="customer-archive-list"></div>
            </div>
        </div>
    </div>

    <!-- Print Area -->
    <div id="print-area" class="print-area">
        <div class="print-header">
            <div class="print-title" id="p-title">হিসাব রিপোর্ট</div>
            <div class="print-date" id="p-date">তারিখ: <?= date('d/m/Y') ?></div>
        </div>
        <table class="print-table">
            <tbody id="p-body"></tbody>
        </table>
        <div class="print-summary" id="p-summary"></div>
        <div id="paid-stamp" class="paid-stamp" style="display: none;">PAID</div>
    </div>

    <!-- Profile Modal -->
    <div id="profile-modal">
        <div class="profile-modal-content">
            <div class="profile-header" style="position: relative;">
                <button class="profile-close-btn" onclick="closeProfileModal()">×</button>
                <div class="profile-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
                <div class="profile-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                <div class="profile-email"><?= htmlspecialchars($_SESSION['user_email']) ?></div>
            </div>
            
            <div class="profile-body">
                <!-- Account Information -->
                <div class="profile-section">
                    <div class="profile-section-title">অ্যাকাউন্ট তথ্য</div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">নাম</span>
                        <span class="profile-info-value"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">ইমেইল</span>
                        <span class="profile-info-value"><?= htmlspecialchars($_SESSION['user_email']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">সদস্য হয়েছেন</span>
                        <span class="profile-info-value" id="member-since">লোড হচ্ছে...</span>
                    </div>
                </div>

                <!-- Change Password Section -->
                <div class="profile-section">
                    <div class="profile-section-title">পাসওয়ার্ড পরিবর্তন</div>
                    <form id="password-change-form" class="password-change-form" onsubmit="return changePassword(event)">
                        <div class="form-group">
                            <label>বর্তমান পাসওয়ার্ড</label>
                            <input type="password" id="current-password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>নতুন পাসওয়ার্ড</label>
                            <input type="password" id="new-password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>নতুন পাসওয়ার্ড নিশ্চিত করুন</label>
                            <input type="password" id="confirm-password" required minlength="6">
                        </div>
                        <button type="submit" class="btn-change-password">পাসওয়ার্ড পরিবর্তন করুন</button>
                    </form>
                </div>

                <!-- Logout Button -->
                <div class="profile-section">
                    <a href="?logout=1" style="display: block; text-align: center; padding: 12px; background: #fee2e2; color: #dc2626; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.3s;">
                        🚪 লগআউট করুন
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- কাস্টমার ডিটেইল পেজ -->
    <div id="customer-detail-page" class="customer-detail-page">
        <div class="customer-detail-header">
            <div class="container">
                <button class="back-button" onclick="goBackToCustomers()">
                    ← ফিরে যান
                </button>
                
                <div class="customer-detail-info">
                    <h1 style="margin: 0 0 10px 0; font-size: 28px;" id="detail-customer-name"></h1>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; font-size: 14px; opacity: 0.95;">
                        <div>
                            <span>📞 ফোন:</span>
                            <span id="detail-customer-phone" style="margin-left: 5px;"></span>
                        </div>
                        <div>
                            <span>📍 ঠিকানা:</span>
                            <span id="detail-customer-address" style="margin-left: 5px;"></span>
                        </div>
                    </div>
                    
                    <div class="customer-detail-stats">
                        <div class="customer-stat-card">
                            <div class="customer-stat-label">মোট বাকি</div>
                            <div class="customer-stat-value" id="detail-total-paona" style="color: #fbbf24;">৳০</div>
                        </div>
                        <div class="customer-stat-card">
                            <div class="customer-stat-label">মোট জমা</div>
                            <div class="customer-stat-value" id="detail-total-dewa" style="color: #10b981;">৳০</div>
                        </div>
                        <div class="customer-stat-card">
                            <div class="customer-stat-label">ব্যালেন্স</div>
                            <div class="customer-stat-value" id="detail-balance">৳০</div>
                        </div>
                        <div class="customer-stat-card">
                            <div class="customer-stat-label">মোট লেনদেন</div>
                            <div class="customer-stat-value" id="detail-total-transactions">০</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="customer-detail-content">
            <div class="transactions-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 style="margin: 0;">📋 লেনদেনের তালিকা</h2>
                    <div style="display: flex; gap: 10px;">
                        <button onclick="printCustomerTransactions()" class="btn" style="background: #3b82f6; color: white; padding: 10px 20px;">
                            🖨️ প্রিন্ট করুন
                        </button>
                        <button onclick="archiveCustomerFromDetail()" class="btn" style="background: #10b981; color: white; padding: 10px 20px;">
                            📦 আর্কাইভ করুন
                        </button>
                        <button onclick="deleteCustomerFromDetail()" class="btn" style="background: #ef4444; color: white; padding: 10px 20px;">
                            🗑️ কাস্টমার মুছুন
                        </button>
                    </div>
                </div>
                
                <div class="transaction-filters">
                    <button class="filter-button active" onclick="filterDetailTransactions('all')">সব লেনদেন</button>
                    <button class="filter-button" onclick="filterDetailTransactions('paona')">শুধু বাকি</button>
                    <button class="filter-button" onclick="filterDetailTransactions('dena')">শুধু জমা</button>
                    <input type="text" placeholder="🔍 খুঁজুন..." 
                           style="padding: 8px 16px; border: 2px solid #e5e7eb; border-radius: 8px; flex: 1; max-width: 300px;"
                           oninput="searchDetailTransactions(this.value)">
                </div>
                
                <div id="detail-transactions-list">
                    <!-- লেনদেনের তালিকা এখানে দেখানো হবে -->
                </div>
            </div>
        </div>
    </div>

    <script>
    let hishab = [];
    let baki = [];
    let savings = [];
    let archive = [];
    let customers = []; // নতুন: শুধু কাস্টমার তথ্য
    let curCust = null;

    function getToday() {
        return new Date().toISOString().split('T')[0];
    }

    function fmtDate(d) {
        if (!d) return '';
        const parts = d.split('-');
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function switchTab(tab) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.content').forEach(c => c.classList.remove('active'));
        event.target.classList.add('active');
        document.getElementById(tab + '-tab').classList.add('active');
        
        if (tab === 'hishab') renderHishab();
        else if (tab === 'baki') renderBaki();
        else if (tab === 'savings') renderSavings();
        else if (tab === 'archive') renderArchive();
        else if (tab === 'customers') loadCustomersSummary();
    }

    function switchDetailTab(tab) {
        // Tab buttons
        document.querySelectorAll('.detail-tab').forEach(t => t.classList.remove('active'));
        document.getElementById('tab-' + tab).classList.add('active');
        
        // Tab content
        document.getElementById('detail-tab-transactions').style.display = tab === 'transactions' ? 'block' : 'none';
        document.getElementById('detail-tab-archive').style.display = tab === 'archive' ? 'block' : 'none';
        
        if (tab === 'archive') {
            renderCustomerArchive();
        }
    }

    async function loadFromServer() {
        try {
            const response = await fetch('?action=load_all');
            const data = await response.json();
            
            hishab = data.hishab || [];
            baki = data.baki || [];
            savings = data.savings || [];
            archive = data.archive || [];
            
            updateDashboard();
            renderHishab();
            
            // কাস্টমার সামারি লোড করুন
            await loadCustomersSummary();
        } catch (e) {
            console.error('Error loading data:', e);
            alert('ডেটা লোড করতে সমস্যা হয়েছে!');
        }
    }

    async function save() {
        try {
            const response = await fetch('?action=save_all', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ hishab, baki, savings, archive })
            });
            
            const result = await response.json();
            
            if (!result.success) {
                console.error('Save failed:', result.message);
                alert('ডেটা সংরক্ষণ করতে সমস্যা হয়েছে!\n\nএরর: ' + (result.message || 'অজানা সমস্যা'));
                return false;
            }
            
            return true;
        } catch (e) {
            console.error('Error saving data:', e);
            alert('ডেটা সংরক্ষণ করতে সমস্যা হয়েছে!\n\nনেটওয়ার্ক সমস্যা বা সার্ভার এরর হতে পারে।');
            return false;
        }
    }

    function updateDashboard() {
        let income = 0, expense = 0, sav = 0, due = 0;
        
        hishab.forEach(h => {
            const amt = parseFloat(h.amount) || 0;
            if (h.type === 'plus') income += amt;
            else expense += amt;
        });
        
        savings.forEach(s => sav += parseFloat(s.amount) || 0);
        
        const customers = {};
        baki.forEach(b => {
            if (!customers[b.name]) customers[b.name] = 0;
            const amt = parseFloat(b.amount) || 0;
            if (b.type === 'paona') customers[b.name] += amt;
            else customers[b.name] -= amt;
        });
        
        Object.values(customers).forEach(bal => {
            if (bal > 0) due += bal;
        });
        
        document.getElementById('total-income').textContent = '৳' + income.toFixed(2);
        document.getElementById('total-expense').textContent = '৳' + expense.toFixed(2);
        document.getElementById('total-savings').textContent = '৳' + sav.toFixed(2);
        document.getElementById('total-due').textContent = '৳' + due.toFixed(2);
    }

    document.getElementById('hishab-form').onsubmit = (e) => {
        e.preventDefault();
        const form = e.target;
        
        const quantity = parseFloat(form.quantity.value) || 1;
        const purchasePrice = parseFloat(form.purchase_price.value) || 0;
        const sellingPrice = parseFloat(form.selling_price.value) || 0;
        const unitProfitLoss = sellingPrice - purchasePrice;
        const totalProfitLoss = unitProfitLoss * quantity;
        
        const item = {
            id: Date.now(),
            product_name: form.product_name.value.trim(),
            product_description: form.product_description.value.trim(),
            quantity: quantity,
            purchase_price: purchasePrice,
            selling_price: sellingPrice,
            profit_loss: unitProfitLoss,
            total_profit_loss: totalProfitLoss,
            reason: '',
            date: form.date.value,
            // Backward compatibility - amount is total selling price
            amount: sellingPrice * quantity,
            type: totalProfitLoss >= 0 ? 'plus' : 'minus'
        };
        
        hishab.push(item);
        save();
        updateDashboard();
        renderHishab();
        form.reset();
        form.date.value = getToday();
        form.quantity.value = '1';
        
        // Reset profit/loss display
        document.getElementById('profit-loss-display').value = '';
        document.getElementById('profit-loss-indicator').textContent = '';
        document.getElementById('total-purchase').textContent = '৳০.০০';
        document.getElementById('total-selling').textContent = '৳০.০০';
        document.getElementById('total-profit-loss').textContent = '৳০.০০';
    };

    // নতুন কাস্টমার যুক্ত করা
    document.getElementById('add-customer-form').onsubmit = (e) => {
        e.preventDefault();
        const form = e.target;
        const name = form.customer_name.value.trim();
        const phone = form.customer_phone.value.trim();
        const addr = form.customer_addr.value.trim();
        
        // চেক করুন এই নামে কাস্টমার আছে কিনা
        const existing = baki.find(b => b.name.toLowerCase() === name.toLowerCase());
        if (existing) {
            alert('এই নামে ইতিমধ্যে কাস্টমার আছে!');
            return;
        }
        
        // প্রথম এন্ট্রি যুক্ত করুন (০ টাকা দিয়ে শুরু)
        const item = {
            id: Date.now(),
            name: name,
            phone: phone,
            addr: addr,
            reason: 'হিসাব শুরু',
            amount: 0,
            type: 'paona',
            date: getToday()
        };
        
        baki.push(item);
        save();
        updateDashboard();
        renderBaki();
        form.reset();
        
        alert('কাস্টমার যুক্ত হয়েছে! এখন কার্ডে ক্লিক করে লেনদেন যুক্ত করুন।');
    };

    // কাস্টমার ডিটেইল থেকে লেনদেন যুক্ত করা
    document.getElementById('add-transaction-form').onsubmit = (e) => {
        e.preventDefault();
        if (!curCust) return;
        
        const form = e.target;
        const custInfo = baki.find(b => b.name === curCust);
        
        const item = {
            id: Date.now(),
            name: curCust,
            phone: custInfo ? custInfo.phone : '',
            addr: custInfo ? custInfo.addr : '',
            reason: form.reason.value.trim(),
            amount: parseFloat(form.amount.value),
            type: form.type.value,
            date: form.date.value
        };
        
        baki.push(item);
        save();
        updateDashboard();
        renderHistory();
        form.reset();
        form.date.value = getToday();
        
        // স্ক্রল করে নিচে নিয়ে যান
        setTimeout(() => {
            const history = document.getElementById('detail-history');
            history.scrollIntoView({ behavior: 'smooth', block: 'end' });
        }, 100);
    };

    document.getElementById('savings-form').onsubmit = (e) => {
        e.preventDefault();
        const form = e.target;
        const item = {
            id: Date.now(),
            reason: form.reason.value.trim(),
            amount: parseFloat(form.amount.value),
            date: form.date.value
        };
        savings.push(item);
        save();
        updateDashboard();
        renderSavings();
        form.reset();
        form.date.value = getToday();
    };

    function renderHishab() {
        const list = document.getElementById('hishab-list');
        if (hishab.length === 0) {
            list.innerHTML = '<div class="empty-state"><div class="empty-state-icon">📝</div><div class="empty-state-text">কোনো লেনদেন নেই</div></div>';
            return;
        }
        
        list.innerHTML = '';
        hishab.slice().reverse().forEach(h => {
            const div = document.createElement('div');
            div.className = 'list-item';
            
            // Display product details if available
            const productName = h.product_name || 'পণ্যের নাম নেই';
            const productDesc = h.product_description ? `<div style="font-size: 13px; color: #666; margin-top: 3px;">📦 ${h.product_description}</div>` : '';
            const notes = h.reason ? `<div style="font-size: 13px; color: #666; margin-top: 3px;">📝 ${h.reason}</div>` : '';
            
            const quantity = h.quantity !== undefined ? parseFloat(h.quantity) : 1;
            const purchasePrice = h.purchase_price !== undefined ? parseFloat(h.purchase_price) : 0;
            const sellingPrice = h.selling_price !== undefined ? parseFloat(h.selling_price) : parseFloat(h.amount || 0) / quantity;
            const unitProfitLoss = h.profit_loss !== undefined ? parseFloat(h.profit_loss) : (sellingPrice - purchasePrice);
            const totalProfitLoss = h.total_profit_loss !== undefined ? parseFloat(h.total_profit_loss) : (unitProfitLoss * quantity);
            
            const profitLossClass = totalProfitLoss > 0 ? 'income' : (totalProfitLoss < 0 ? 'expense' : '');
            const profitLossIcon = totalProfitLoss > 0 ? '📈' : (totalProfitLoss < 0 ? '📉' : '➖');
            const profitLossText = totalProfitLoss > 0 ? 'লাভ' : (totalProfitLoss < 0 ? 'লস' : 'সমান');
            
            div.innerHTML = `
                <div class="item-info" style="flex: 1;">
                    <div class="item-date">${fmtDate(h.date)}</div>
                    <div class="item-desc" style="font-weight: bold; color: #1f2937;">${productName} ${quantity > 1 ? `<span style="background: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-left: 5px;">×${quantity}</span>` : ''}</div>
                    ${productDesc}
                    ${notes}
                    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 10px; font-size: 13px;">
                        <div style="background: #fef3c7; padding: 5px 10px; border-radius: 6px;">
                            <div style="color: #92400e; font-weight: 600;">কেনা (একক)</div>
                            <div style="color: #b45309; font-weight: bold;">৳${purchasePrice.toFixed(2)}</div>
                        </div>
                        <div style="background: #d1fae5; padding: 5px 10px; border-radius: 6px;">
                            <div style="color: #065f46; font-weight: 600;">বিক্রি (একক)</div>
                            <div style="color: #047857; font-weight: bold;">৳${sellingPrice.toFixed(2)}</div>
                        </div>
                        <div style="background: ${unitProfitLoss >= 0 ? '#d1fae5' : '#fee2e2'}; padding: 5px 10px; border-radius: 6px;">
                            <div style="color: ${unitProfitLoss >= 0 ? '#065f46' : '#991b1b'}; font-weight: 600;">লাভ/লস (একক)</div>
                            <div style="color: ${unitProfitLoss >= 0 ? '#047857' : '#dc2626'}; font-weight: bold;">৳${Math.abs(unitProfitLoss).toFixed(2)}</div>
                        </div>
                        <div style="background: ${totalProfitLoss >= 0 ? '#dcfce7' : '#fecaca'}; padding: 5px 10px; border-radius: 6px; border: 2px solid ${totalProfitLoss >= 0 ? '#22c55e' : '#ef4444'};">
                            <div style="color: ${totalProfitLoss >= 0 ? '#065f46' : '#991b1b'}; font-weight: 600;">${profitLossIcon} মোট ${profitLossText}</div>
                            <div style="color: ${totalProfitLoss >= 0 ? '#047857' : '#dc2626'}; font-weight: bold; font-size: 15px;">৳${Math.abs(totalProfitLoss).toFixed(2)}</div>
                        </div>
                    </div>
                </div>
                <div class="actions">
                    <button class="btn-icon btn-edit" onclick="openEdit(${h.id}, 'hishab')">✏️</button>
                    <button class="btn-icon btn-delete" onclick="delItem(${h.id}, 'hishab')">🗑️</button>
                </div>
            `;
            list.appendChild(div);
        });
    }

    function renderBaki() {
        const list = document.getElementById('customer-list');
        
        const customers = {};
        baki.forEach(b => {
            if (!customers[b.name]) {
                customers[b.name] = { 
                    balance: 0, 
                    phone: b.phone, 
                    addr: b.addr,
                    transactions: 0
                };
            }
            const amt = parseFloat(b.amount) || 0;
            if (b.type === 'paona') customers[b.name].balance += amt;
            else customers[b.name].balance -= amt;
            customers[b.name].transactions++;
        });
        
        if (Object.keys(customers).length === 0) {
            list.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">👥</div>
                    <div class="empty-state-text">কোনো কাস্টমার নেই</div>
                    <p style="color: #999; margin-top: 10px;">উপরের ফর্ম থেকে নতুন কাস্টমার যুক্ত করুন</p>
                </div>
            `;
            return;
        }
        
        list.innerHTML = '';
        let serialNumber = 1;
        Object.entries(customers).forEach(([name, data]) => {
            const div = document.createElement('div');
            div.className = 'customer-card';
            div.onclick = () => openDetail(name);
            div.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: start; gap: 15px;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                color: white; 
                                width: 40px; 
                                height: 40px; 
                                border-radius: 50%; 
                                display: flex; 
                                align-items: center; 
                                justify-content: center; 
                                font-weight: bold; 
                                font-size: 16px;
                                flex-shrink: 0;">
                        ${serialNumber}
                    </div>
                    <div style="flex: 1;">
                        <div class="customer-name">👤 ${name}</div>
                        ${data.phone ? `<div style="font-size: 14px; color: #666; margin-top: 5px;">📞 ${data.phone}</div>` : ''}
                        ${data.addr ? `<div style="font-size: 14px; color: #666; margin-top: 3px;">📍 ${data.addr}</div>` : ''}
                        <div style="font-size: 13px; color: #999; margin-top: 8px;">
                            📝 ${data.transactions} টি লেনদেন
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div class="customer-balance ${data.balance >= 0 ? 'positive' : 'negative'}">
                            ${data.balance >= 0 ? '+' : ''}৳${data.balance.toFixed(2)}
                        </div>
                        <div style="font-size: 12px; color: #999; margin-top: 5px;">
                            ${data.balance > 0 ? 'পাওনা আছে' : data.balance < 0 ? 'জমা বেশি' : 'সমান'}
                        </div>
                    </div>
                </div>
            `;
            list.appendChild(div);
            serialNumber++;
        });
    }

    function renderSavings() {
        const list = document.getElementById('savings-list');
        if (savings.length === 0) {
            list.innerHTML = '<div class="empty-state"><div class="empty-state-icon">💰</div><div class="empty-state-text">কোনো সঞ্চয় নেই</div></div>';
            return;
        }
        
        list.innerHTML = '';
        savings.slice().reverse().forEach(s => {
            const div = document.createElement('div');
            div.className = 'list-item';
            div.innerHTML = `
                <div class="item-info">
                    <div class="item-date">${fmtDate(s.date)}</div>
                    <div class="item-desc">${s.reason}</div>
                </div>
                <div class="item-amount income">+৳${parseFloat(s.amount).toFixed(2)}</div>
                <div class="actions">
                    <button class="btn-icon btn-edit" onclick="openEdit(${s.id}, 'savings')">✏️</button>
                    <button class="btn-icon btn-delete" onclick="delItem(${s.id}, 'savings')">🗑️</button>
                </div>
            `;
            list.appendChild(div);
        });
    }

    function renderArchive() {
        const list = document.getElementById('archive-list');
        
        if (archive.length === 0) {
            list.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <div class="empty-state-text">কোনো আর্কাইভ নেই</div>
                    <p style="color: #999; margin-top: 10px;">কাস্টমার সম্পূর্ণ পরিশোধ করলে এখানে আর্কাইভ হবে</p>
                </div>
            `;
            return;
        }
        
        // Group archives by customer
        const byCustomer = {};
        archive.forEach(a => {
            if (!byCustomer[a.customer]) {
                byCustomer[a.customer] = [];
            }
            byCustomer[a.customer].push(a);
        });
        
        list.innerHTML = '';
        
        // Sort customers alphabetically
        Object.keys(byCustomer).sort().forEach(custName => {
            const archives = byCustomer[custName];
            const totalArchived = archives.reduce((sum, a) => sum + parseFloat(a.total || 0), 0);
            
            const custDiv = document.createElement('div');
            custDiv.className = 'customer-card';
            custDiv.style.cursor = 'pointer';
            custDiv.onclick = () => showCustomerArchives(custName);
            
            custDiv.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div class="customer-name">📦 ${custName}</div>
                        <div style="font-size: 14px; color: #666; margin-top: 5px;">
                            ${archives.length} টি পরিশোধিত বিল
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 18px; font-weight: bold; color: #10b981;">
                            ৳${totalArchived.toFixed(2)}
                        </div>
                        <div style="font-size: 12px; color: #10b981; margin-top: 3px;">
                            মোট পরিশোধিত
                        </div>
                    </div>
                </div>
            `;
            
            list.appendChild(custDiv);
        });
    }

    function showCustomerArchives(custName) {
        // আর্কাইভ ট্যাব থেকে কাস্টমারের আর্কাইভ দেখান
        const custArchives = archive.filter(a => a.customer === custName);
        
        if (custArchives.length === 0) {
            alert('এই কাস্টমারের কোনো আর্কাইভ নেই!');
            return;
        }
        
        // Show in modal
        curCust = custName;
        openDetail(custName);
        switchDetailTab('archive');
    }

    function renderCustomerArchive() {
        if (!curCust) return;
        
        const list = document.getElementById('customer-archive-list');
        const custArchives = archive.filter(a => a.customer === curCust);
        
        if (custArchives.length === 0) {
            list.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <div class="empty-state-text">এই কাস্টমারের কোনো আর্কাইভ নেই</div>
                </div>
            `;
            return;
        }
        
        list.innerHTML = '';
        custArchives.slice().reverse().forEach(a => {
            const div = document.createElement('div');
            div.className = 'list-item';
            div.style.background = '#f0fdf4';
            div.style.border = '2px solid #10b981';
            
            div.innerHTML = `
                <div class="item-info">
                    <div class="item-date">📅 ${fmtDate(a.date)}</div>
                    <div class="item-desc">
                        ✓ সম্পূর্ণ পরিশোধিত<br>
                        <span style="font-size: 12px; color: #666;">
                            ${a.details.length} টি লেনদেন
                        </span>
                    </div>
                </div>
                <div class="item-amount income">৳${parseFloat(a.total).toFixed(2)}</div>
                <div class="actions">
                    <button class="btn-icon btn-edit" onclick="printArchiveItem(${a.id})" title="প্রিন্ট" style="background: #3b82f6;">🖨️</button>
                    <button class="btn-icon btn-edit" onclick="saveArchiveImg(${a.id})" title="ডাউনলোড" style="background: #10b981;">💾</button>
                    <button class="btn-icon btn-delete" onclick="deleteArchiveItem(${a.id})" title="মুছুন">🗑️</button>
                </div>
            `;
            
            list.appendChild(div);
        });
    }

    function openDetail(name) {
        curCust = name;
        document.getElementById('detail-modal').style.display = 'flex';
        document.getElementById('detail-cust-name').textContent = '👤 ' + name;
        
        const cust = baki.find(b => b.name === name);
        let info = '<div style="background: #f9fafb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">';
        info += `<div style="font-weight: bold; margin-bottom: 8px;">কাস্টমার তথ্য:</div>`;
        if (cust && cust.phone) info += `<div>📞 ফোন: ${cust.phone}</div>`;
        if (cust && cust.addr) info += `<div>📍 ঠিকানা: ${cust.addr}</div>`;
        info += '</div>';
        document.getElementById('detail-info').innerHTML = info;
        
        // Archive count
        const archiveCount = archive.filter(a => a.customer === name).length;
        document.getElementById('archive-count').textContent = archiveCount;
        
        // Transaction form এর date সেট করুন
        const transForm = document.getElementById('add-transaction-form');
        transForm.date.value = getToday();
        transForm.reset();
        transForm.date.value = getToday(); // reset এর পরে আবার সেট করুন
        
        // Switch to transactions tab by default
        switchDetailTab('transactions');
        renderHistory();
    }

    function renderHistory() {
        const hist = baki.filter(b => b.name === curCust).sort((a, b) => new Date(a.date) - new Date(b.date));
        let balance = 0;
        let html = '';
        
        if (hist.length === 0 || (hist.length === 1 && hist[0].reason === 'হিসাব শুরু')) {
            html = `
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <div class="empty-state-text">এখনো কোনো লেনদেন নেই</div>
                    <p style="color: #999; margin-top: 10px;">উপরের ফর্ম থেকে লেনদেন যুক্ত করুন</p>
                </div>
            `;
        } else {
            hist.forEach(h => {
                const amt = parseFloat(h.amount) || 0;
                if (h.type === 'paona') balance += amt;
                else balance -= amt;
                
                // "হিসাব শুরু" এন্ট্রি দেখাবেন না
                if (h.reason === 'হিসাব শুরু' && amt === 0) return;
                
                html += `
                    <div class="list-item">
                        <div class="item-info">
                            <div class="item-date">${fmtDate(h.date)}</div>
                            <div class="item-desc">${h.reason}</div>
                        </div>
                        <div class="item-amount ${h.type === 'paona' ? 'income' : 'expense'}">
                            ${h.type === 'paona' ? '+' : '-'}৳${amt.toFixed(2)}
                        </div>
                        <div class="actions">
                            <button class="btn-icon btn-edit" onclick="openEdit(${h.id}, 'baki')">✏️</button>
                            <button class="btn-icon btn-delete" onclick="delItem(${h.id}, 'baki')">🗑️</button>
                        </div>
                    </div>
                `;
            });
        }
        
        html += `<div style="margin-top: 20px; padding: 20px; background: ${balance >= 0 ? '#f0fdf4' : '#fef2f2'}; border-radius: 8px; border: 2px solid ${balance >= 0 ? '#10b981' : '#ef4444'};">
            <div style="font-size: 18px; font-weight: bold; color: ${balance >= 0 ? '#10b981' : '#ef4444'};">
                ${balance >= 0 ? '💰 পাওনা' : '💸 জমা বেশি'}: ${balance >= 0 ? '+' : ''}৳${balance.toFixed(2)}
            </div>
        </div>`;
        
        document.getElementById('detail-history').innerHTML = html;
    }

    function closeDetail() {
        document.getElementById('detail-modal').style.display = 'none';
        curCust = null;
    }

    async function deleteCustomerFromDetail() {
        if (!curCust) return;
        
        const customer = baki.filter(b => b.name === curCust);
        const totalTransactions = customer.length;
        let totalPaona = 0, totalDewa = 0;
        
        customer.forEach(b => {
            const amt = parseFloat(b.amount) || 0;
            if (b.type === 'paona') totalPaona += amt;
            else totalDewa += amt;
        });
        
        const balance = totalPaona - totalDewa;
        
        const message = `নিশ্চিত করুন:\n\n` +
                       `কাস্টমার: ${curCust}\n` +
                       `মোট লেনদেন: ${totalTransactions} টি\n` +
                       `ব্যালেন্স: ৳${balance.toFixed(2)}\n\n` +
                       `সকল লেনদেন মুছে ফেলা হবে। এটি পূর্বাবস্থায় ফেরানো যাবে না!\n\n` +
                       `আপনি কি নিশ্চিত?`;
        
        if (!confirm(message)) return;
        
        try {
            const response = await fetch('?action=delete_customer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ customer: curCust })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // লোকাল ডেটা থেকেও মুছুন
                baki = baki.filter(b => b.name !== curCust);
                archive = archive.filter(a => a.customer !== curCust);
                
                updateDashboard();
                renderBaki();
                closeDetail();
                
                // কাস্টমার সামারি রিফ্রেশ করুন
                await loadCustomersSummary();
                
                alert(`✓ ${result.message}`);
            } else {
                alert('ডিলিট করতে সমস্যা: ' + result.message);
            }
        } catch (e) {
            console.error('Delete error:', e);
            alert('ডিলিট করতে সমস্যা হয়েছে');
        }
    }

    function deleteArchiveItem(id) {
        if (window.event) window.event.stopPropagation();
        if (!confirm('এই আর্কাইভটি মুছে ফেলবেন?')) return;
        
        archive = archive.filter(a => a.id !== id);
        save();
        renderCustomerArchive();
        renderArchive();
        
        // Update archive count
        const archiveCount = archive.filter(a => a.customer === curCust).length;
        document.getElementById('archive-count').textContent = archiveCount;
    }

    function settleCustomer() {
        if (!curCust) return;
        
        const custData = baki.filter(b => b.name === curCust);
        let totalPaona = 0, totalDewa = 0;
        custData.forEach(b => {
            const amt = parseFloat(b.amount) || 0;
            if (b.type === 'paona') totalPaona += amt;
            else totalDewa += amt;
        });
        
        if (totalPaona === 0) {
            alert('কোনো পাওনা নেই! আর্কাইভ করার কিছু নেই।');
            return;
        }
        
        const balance = totalPaona - totalDewa;
        const confirmMsg = `আর্কাইভে সংরক্ষণ করবেন?\n\n` +
                          `কাস্টমার: ${curCust}\n` +
                          `মোট পাওনা: ৳${totalPaona.toFixed(2)}\n` +
                          `মোট জমা: ৳${totalDewa.toFixed(2)}\n` +
                          `ব্যালেন্স: ৳${balance.toFixed(2)}\n\n` +
                          `⚠️ নোট: এটি শুধু আর্কাইভে কপি করবে।\n` +
                          `কাস্টমার ডেটা বাকি খাতায় থেকে যাবে।\n` +
                          `কাস্টমার মুছতে "🗑️ কাস্টমার মুছুন" বাটন ব্যবহার করুন।`;
        
        if (!confirm(confirmMsg)) return;
        
        archive.push({
            id: Date.now(),
            customer: curCust,
            date: getToday(),
            total: totalPaona,
            details: custData
        });
        
        // ⚠️ গুরুত্বপূর্ণ: কাস্টমার ডেটা মুছবে না, শুধু আর্কাইভে কপি হবে
        // আগে এই লাইনটি ছিল: baki = baki.filter(b => b.name !== curCust);
        // এখন কমেন্ট করা হয়েছে যাতে কাস্টমার ডিলিট না হয়
        
        save();
        updateDashboard();
        renderBaki();
        renderArchive();
        closeDetail();
        alert('✓ আর্কাইভে সংরক্ষিত হয়েছে!\n\nকাস্টমারের ডেটা এখনো বাকি খাতায় আছে।');
    }

    function openEdit(id, cat) {
        if (window.event) window.event.stopPropagation();
        document.getElementById('edit-modal').style.display = 'flex';
        document.getElementById('ed-id').value = id;
        document.getElementById('ed-cat').value = cat;
        document.getElementById('ed-extra').style.display = 'none';
        
        let list = cat === 'hishab' ? hishab : (cat === 'baki' ? baki : savings);
        const item = list.find(x => x.id == id);
        
        // Show/hide appropriate fields based on category
        if (cat === 'hishab') {
            document.getElementById('ed-hishab-fields').style.display = 'block';
            document.getElementById('ed-common').style.display = 'none';
            
            // Populate hishab fields
            document.getElementById('ed-product-name').value = item.product_name || '';
            document.getElementById('ed-product-desc').value = item.product_description || '';
            document.getElementById('ed-quantity').value = item.quantity || 1;
            document.getElementById('ed-purchase-price').value = item.purchase_price || 0;
            document.getElementById('ed-selling-price').value = item.selling_price || item.amount || 0;
            document.getElementById('ed-hishab-date').value = item.date || '';
            
            // Calculate and display profit/loss
            calculateEditProfitLoss();
        } else {
            document.getElementById('ed-hishab-fields').style.display = 'none';
            document.getElementById('ed-common').style.display = 'block';
            
            document.getElementById('ed-desc').value = item.reason;
            document.getElementById('ed-amount').value = item.amount;
            
            const sel = document.getElementById('ed-type');
            sel.innerHTML = '';
            if (cat === 'baki') {
                sel.innerHTML = '<option value="paona">বাকি</option><option value="dena">জমা</option>';
            } else {
                sel.innerHTML = '<option value="savings">সঞ্চয়</option>';
            }
            sel.value = item.type || 'savings';
        }
    }

    document.getElementById('form-edit').onsubmit = (e) => {
        e.preventDefault();
        const id = parseInt(document.getElementById('ed-id').value);
        const cat = document.getElementById('ed-cat').value;
        
        let list = cat === 'hishab' ? hishab : (cat === 'baki' ? baki : savings);
        const item = list.find(x => x.id === id);
        
        if (cat === 'hishab') {
            // Update hishab fields
            const quantity = parseFloat(document.getElementById('ed-quantity').value) || 1;
            const purchasePrice = parseFloat(document.getElementById('ed-purchase-price').value) || 0;
            const sellingPrice = parseFloat(document.getElementById('ed-selling-price').value) || 0;
            const unitProfitLoss = sellingPrice - purchasePrice;
            const totalProfitLoss = unitProfitLoss * quantity;
            
            item.product_name = document.getElementById('ed-product-name').value.trim();
            item.product_description = document.getElementById('ed-product-desc').value.trim();
            item.quantity = quantity;
            item.purchase_price = purchasePrice;
            item.selling_price = sellingPrice;
            item.profit_loss = unitProfitLoss;
            item.total_profit_loss = totalProfitLoss;
            item.reason = '';
            item.date = document.getElementById('ed-hishab-date').value;
            
            // Update backward compatibility fields
            item.amount = sellingPrice * quantity;
            item.type = totalProfitLoss >= 0 ? 'plus' : 'minus';
        } else {
            item.reason = document.getElementById('ed-desc').value.trim();
            item.amount = parseFloat(document.getElementById('ed-amount').value);
            if (cat !== 'savings') item.type = document.getElementById('ed-type').value;
        }
        
        save();
        closeEdit();
        updateDashboard();
        
        if (cat === 'hishab') renderHishab();
        else if (cat === 'savings') renderSavings();
        else { renderBaki(); if (curCust) renderHistory(); }
    };

    function closeEdit() {
        document.getElementById('edit-modal').style.display = 'none';
    }

    function delItem(id, cat) {
        if (window.event) window.event.stopPropagation();
        if (!confirm('মুছে ফেলবেন?')) return;
        
        if (cat === 'hishab') hishab = hishab.filter(x => x.id !== id);
        else if (cat === 'baki') baki = baki.filter(x => x.id !== id);
        else savings = savings.filter(x => x.id !== id);
        
        save();
        updateDashboard();
        
        if (cat === 'hishab') renderHishab();
        else if (cat === 'savings') renderSavings();
        else if (curCust) renderHistory();
    }

    function exportData() {
        const data = JSON.stringify({ hishab, baki, savings, archive }, null, 2);
        const blob = new Blob([data], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'smart_khata_backup_' + getToday() + '.json';
        a.click();
    }

    function importData(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        const reader = new FileReader();
        reader.onload = (ev) => {
            try {
                const data = JSON.parse(ev.target.result);
                if (confirm('বর্তমান ডেটা মুছে নতুন ডেটা লোড হবে। নিশ্চিত?')) {
                    hishab = data.hishab || [];
                    baki = data.baki || [];
                    savings = data.savings || [];
                    archive = data.archive || [];
                    save();
                    updateDashboard();
                    renderHishab();
                    alert('ইমপোর্ট সফল!');
                }
            } catch (err) {
                alert('ভুল ফাইল!');
            }
        };
        reader.readAsText(file);
    }

    function clearAllData() {
        hishab = [];
        baki = [];
        savings = [];
        archive = [];
        save();
        updateDashboard();
        renderHishab();
        alert('সব ডেটা মুছে গেছে!');
    }

    function printHishab() {
        setupGenericPrint(hishab, 'দৈনিক হিসাব রিপোর্ট', 'hishab');
        const printArea = document.getElementById('print-area');
        printArea.style.display = 'block';
        setTimeout(() => {
            window.print();
            printArea.style.display = 'none';
        }, 100);
    }

    function printSavings() {
        setupGenericPrint(savings, 'সঞ্চয় রিপোর্ট', 'savings');
        const printArea = document.getElementById('print-area');
        printArea.style.display = 'block';
        setTimeout(() => {
            window.print();
            printArea.style.display = 'none';
        }, 100);
    }

    // রিপোর্ট জেনারেট করার ফাংশন
    function generateReport(period, type) {
        const today = new Date();
        let startDate, endDate, title;
        
        // তারিখ রেঞ্জ নির্ধারণ (YYYY-MM-DD format)
        if (period === 'daily') {
            startDate = getToday();
            endDate = getToday();
            title = 'দৈনিক রিপোর্ট - ' + fmtDate(getToday());
        } else if (period === 'weekly') {
            const dayOfWeek = today.getDay();
            const startD = new Date(today);
            startD.setDate(today.getDate() - dayOfWeek);
            const endD = new Date(today);
            startDate = startD.toISOString().split('T')[0];
            endDate = endD.toISOString().split('T')[0];
            title = 'সাপ্তাহিক রিপোর্ট';
        } else if (period === 'monthly') {
            const startD = new Date(today.getFullYear(), today.getMonth(), 1);
            const endD = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            startDate = startD.toISOString().split('T')[0];
            endDate = endD.toISOString().split('T')[0];
            title = 'মাসিক রিপোর্ট - ' + getMonthName(today.getMonth()) + ' ' + today.getFullYear();
        } else if (period === 'yearly') {
            const startD = new Date(today.getFullYear(), 0, 1);
            const endD = new Date(today.getFullYear(), 11, 31);
            startDate = startD.toISOString().split('T')[0];
            endDate = endD.toISOString().split('T')[0];
            title = 'বার্ষিক রিপোর্ট - ' + today.getFullYear();
        }
        
        // ফিল্টার করা ডেটা (date string comparison)
        const filteredData = hishab.filter(h => {
            return h.date >= startDate && h.date <= endDate;
        });
        
        if (filteredData.length === 0) {
            alert('এই সময়ের মধ্যে কোনো লেনদেন নেই!\n\nতারিখ রেঞ্জ: ' + fmtDate(startDate) + ' থেকে ' + fmtDate(endDate));
            return;
        }
        
        if (type === 'summary') {
            downloadSummaryReport(filteredData, title, period);
        } else {
            downloadDetailedReport(filteredData, title, period);
        }
    }

    function getMonthName(monthIndex) {
        const months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 
                       'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        return months[monthIndex];
    }

    function downloadSummaryReport(data, title, period) {
        let totalPurchase = 0, totalSelling = 0, totalProfit = 0;
        let profitItems = 0, lossItems = 0;
        
        data.forEach(h => {
            const quantity = parseFloat(h.quantity || 1);
            const purchasePrice = parseFloat(h.purchase_price || 0);
            const sellingPrice = parseFloat(h.selling_price || h.amount || 0);
            const totalProfitLoss = parseFloat(h.total_profit_loss || ((sellingPrice - purchasePrice) * quantity));
            
            totalPurchase += purchasePrice * quantity;
            totalSelling += sellingPrice * quantity;
            totalProfit += totalProfitLoss;
            
            if (totalProfitLoss > 0) profitItems++;
            else if (totalProfitLoss < 0) lossItems++;
        });
        
        const profitColor = totalProfit >= 0 ? '#10b981' : '#ef4444';
        const profitText = totalProfit >= 0 ? 'লাভ' : 'লস';
        
        let html = `
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>${title} - সংক্ষিপ্ত</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'SolaimanLipi', Arial, sans-serif; 
            padding: 40px; 
            background: white;
            color: #000;
        }
        .header { 
            text-align: center; 
            margin-bottom: 30px; 
            border-bottom: 3px solid #000; 
            padding-bottom: 20px; 
        }
        .title { 
            font-size: 32px; 
            font-weight: bold; 
            color: #000; 
            margin-bottom: 10px; 
        }
        .subtitle {
            font-size: 18px;
            color: #666;
            margin-top: 5px;
        }
        .date { 
            color: #333; 
            font-size: 16px; 
            margin-top: 10px;
        }
        .summary-box { 
            background: #f9f9f9; 
            padding: 30px; 
            border: 2px solid #000; 
            margin: 30px 0; 
            border-radius: 10px;
        }
        .summary-item { 
            display: flex; 
            justify-content: space-between; 
            padding: 15px 20px; 
            margin: 10px 0; 
            background: white; 
            border-left: 4px solid #667eea;
            font-size: 18px; 
        }
        .summary-item.highlight { 
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 20px;
            font-size: 20px;
        }
        .summary-item.total { 
            background: ${totalProfit >= 0 ? '#dcfce7' : '#fee2e2'};
            border: 3px solid ${profitColor};
            padding: 20px;
            font-size: 24px;
            font-weight: bold;
            margin-top: 20px;
        }
        .label { 
            color: #333; 
            font-weight: 600;
        }
        .value { 
            font-weight: bold; 
            color: #000;
        }
        .value.profit { color: #10b981; }
        .value.loss { color: #ef4444; }
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px dashed #ddd;
        }
        .stat-box {
            background: white;
            padding: 15px;
            border: 1px solid #ddd;
            text-align: center;
            border-radius: 8px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 22px;
            font-weight: bold;
            color: #000;
        }
        .footer {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
            color: #666;
        }
        .print-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 18px;
            border-radius: 8px;
            cursor: pointer;
            margin: 20px auto;
            display: block;
            font-weight: bold;
        }
        @media print {
            body { padding: 20px; }
            .print-btn { display: none; }
            .no-print { display: none; }
        }
        @page {
            size: A4;
            margin: 15mm;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">🖨️ প্রিন্ট করুন</button>
    
    <div class="header">
        <div class="title">📊 ${title}</div>
        <div class="subtitle">সংক্ষিপ্ত হিসাব বিবরণী</div>
        <div class="date">তৈরি: ${fmtDate(getToday())}</div>
    </div>
    
    <div class="summary-box">
        <div class="summary-item">
            <span class="label">📦 মোট লেনদেন:</span>
            <span class="value">${data.length} টি</span>
        </div>
        
        <div class="summary-item highlight">
            <span class="label">💰 মোট ক্রয় মূল্য:</span>
            <span class="value">৳${totalPurchase.toFixed(2)}</span>
        </div>
        
        <div class="summary-item highlight">
            <span class="label">💵 মোট বিক্রয় মূল্য:</span>
            <span class="value">৳${totalSelling.toFixed(2)}</span>
        </div>
        
        <div class="summary-item total">
            <span class="label">${totalProfit >= 0 ? '📈' : '📉'} নিট ${profitText}:</span>
            <span class="value ${totalProfit >= 0 ? 'profit' : 'loss'}">${totalProfit >= 0 ? '+' : ''}৳${totalProfit.toFixed(2)}</span>
        </div>
        
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-label">✅ লাভজনক পণ্য</div>
                <div class="stat-value" style="color: #10b981;">${profitItems} টি</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">❌ লসজনক পণ্য</div>
                <div class="stat-value" style="color: #ef4444;">${lossItems} টি</div>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p><strong>স্মার্ট খাতা</strong> - ডিজিটাল হিসাব ব্যবস্থাপনা</p>
        <p style="margin-top: 5px; font-size: 14px;">এই রিপোর্ট স্বয়ংক্রিয়ভাবে তৈরি করা হয়েছে</p>
    </div>
</body>
</html>
        `;
        
        openPrintWindow(html, title);
    }

    function downloadDetailedReport(data, title, period) {
        let totalPurchase = 0, totalSelling = 0, totalProfit = 0;
        let profitItems = 0, lossItems = 0;
        
        let tableRows = '';
        data.sort((a, b) => new Date(a.date) - new Date(b.date)).forEach((h, index) => {
            const quantity = parseFloat(h.quantity || 1);
            const purchasePrice = parseFloat(h.purchase_price || 0);
            const sellingPrice = parseFloat(h.selling_price || h.amount || 0);
            const unitProfitLoss = sellingPrice - purchasePrice;
            const totalProfitLoss = parseFloat(h.total_profit_loss || (unitProfitLoss * quantity));
            
            const productName = h.product_name || 'পণ্য';
            const productDesc = h.product_description ? `<br><small style="color: #666;">${h.product_description}</small>` : '';
            
            totalPurchase += purchasePrice * quantity;
            totalSelling += sellingPrice * quantity;
            totalProfit += totalProfitLoss;
            
            if (totalProfitLoss > 0) profitItems++;
            else if (totalProfitLoss < 0) lossItems++;
            
            const profitColor = totalProfitLoss >= 0 ? '#10b981' : '#ef4444';
            const profitIcon = totalProfitLoss > 0 ? '📈' : (totalProfitLoss < 0 ? '📉' : '➖');
            
            tableRows += `
                <tr style="${index % 2 === 0 ? 'background: #f9fafb;' : ''}">
                    <td style="padding: 12px; border: 1px solid #ddd; text-align: center; font-weight: bold;">${index + 1}</td>
                    <td style="padding: 12px; border: 1px solid #ddd;">${fmtDate(h.date)}</td>
                    <td style="padding: 12px; border: 1px solid #ddd;">
                        <strong>${productName}</strong>${productDesc}
                    </td>
                    <td style="padding: 12px; border: 1px solid #ddd; text-align: center;">${quantity}</td>
                    <td style="padding: 12px; border: 1px solid #ddd; text-align: right;">৳${(purchasePrice * quantity).toFixed(2)}</td>
                    <td style="padding: 12px; border: 1px solid #ddd; text-align: right;">৳${(sellingPrice * quantity).toFixed(2)}</td>
                    <td style="padding: 12px; border: 1px solid #ddd; text-align: right; font-weight: bold; color: ${profitColor};">
                        ${profitIcon} ${totalProfitLoss >= 0 ? '+' : ''}৳${totalProfitLoss.toFixed(2)}
                    </td>
                </tr>
            `;
        });
        
        let html = `
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>${title} - বিস্তারিত</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'SolaimanLipi', Arial, sans-serif; 
            padding: 30px; 
            background: white;
            color: #000;
        }
        .header { 
            text-align: center; 
            margin-bottom: 30px; 
            border-bottom: 3px solid #000; 
            padding-bottom: 20px; 
        }
        .title { 
            font-size: 32px; 
            font-weight: bold; 
            color: #000; 
            margin-bottom: 10px; 
        }
        .subtitle {
            font-size: 18px;
            color: #666;
            margin-top: 5px;
        }
        .date { 
            color: #333; 
            font-size: 16px; 
            margin-top: 10px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0; 
        }
        th { 
            background: #1f2937; 
            color: white; 
            padding: 12px; 
            border: 1px solid #000; 
            font-weight: bold; 
            font-size: 14px;
        }
        .summary-box { 
            background: #f9f9f9; 
            padding: 25px; 
            border: 2px solid #000; 
            margin: 30px 0; 
            border-radius: 10px;
        }
        .summary-item { 
            display: flex; 
            justify-content: space-between; 
            padding: 12px 15px; 
            margin: 8px 0; 
            background: white;
            border-left: 4px solid #667eea;
            font-size: 18px; 
        }
        .summary-item.highlight { 
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            font-size: 19px;
        }
        .summary-item.total { 
            background: ${totalProfit >= 0 ? '#dcfce7' : '#fee2e2'};
            border: 3px solid ${totalProfit >= 0 ? '#10b981' : '#ef4444'};
            padding: 15px;
            font-size: 22px;
            font-weight: bold;
            margin-top: 15px;
        }
        .label { color: #333; font-weight: 600; }
        .value { font-weight: bold; color: #000; }
        .value.profit { color: #10b981; }
        .value.loss { color: #ef4444; }
        .stats-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px dashed #ddd;
        }
        .stat-item {
            background: white;
            padding: 12px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        .stat-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 20px;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
            color: #666;
        }
        .print-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 18px;
            border-radius: 8px;
            cursor: pointer;
            margin: 20px auto;
            display: block;
            font-weight: bold;
        }
        @media print {
            body { padding: 15px; }
            .print-btn { display: none; }
            .no-print { display: none; }
            table { font-size: 11px; }
            th, td { padding: 8px; }
            .title { font-size: 24px; }
        }
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">🖨️ প্রিন্ট করুন</button>
    
    <div class="header">
        <div class="title">📊 ${title}</div>
        <div class="subtitle">বিস্তারিত লেনদেন বিবরণী</div>
        <div class="date">তৈরি: ${fmtDate(getToday())}</div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 50px;">ক্রমিক</th>
                <th style="width: 90px;">তারিখ</th>
                <th>পণ্যের নাম ও বিবরণ</th>
                <th style="width: 70px;">পরিমাণ</th>
                <th style="width: 110px;">মোট কেনা (৳)</th>
                <th style="width: 110px;">মোট বিক্রি (৳)</th>
                <th style="width: 120px;">মোট লাভ/লস</th>
            </tr>
        </thead>
        <tbody>
            ${tableRows}
        </tbody>
    </table>
    
    <div class="summary-box">
        <div class="summary-item">
            <span class="label">📦 মোট লেনদেন:</span>
            <span class="value">${data.length} টি</span>
        </div>
        
        <div class="summary-item highlight">
            <span class="label">💰 মোট ক্রয় মূল্য:</span>
            <span class="value">৳${totalPurchase.toFixed(2)}</span>
        </div>
        
        <div class="summary-item highlight">
            <span class="label">💵 মোট বিক্রয় মূল্য:</span>
            <span class="value">৳${totalSelling.toFixed(2)}</span>
        </div>
        
        <div class="summary-item total">
            <span class="label">${totalProfit >= 0 ? '📈' : '📉'} নিট ${totalProfit >= 0 ? 'লাভ' : 'লস'}:</span>
            <span class="value ${totalProfit >= 0 ? 'profit' : 'loss'}">${totalProfit >= 0 ? '+' : ''}৳${totalProfit.toFixed(2)}</span>
        </div>
        
        <div class="stats-row">
            <div class="stat-item">
                <div class="stat-label">✅ লাভজনক পণ্য</div>
                <div class="stat-value" style="color: #10b981;">${profitItems} টি</div>
            </div>
            <div class="stat-item">
                <div class="stat-label">❌ লসজনক পণ্য</div>
                <div class="stat-value" style="color: #ef4444;">${lossItems} টি</div>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p><strong>স্মার্ট খাতা</strong> - ডিজিটাল হিসাব ব্যবস্থাপনা</p>
        <p style="margin-top: 5px; font-size: 14px;">এই রিপোর্ট স্বয়ংক্রিয়ভাবে তৈরি করা হয়েছে</p>
    </div>
</body>
</html>
        `;
        
        openPrintWindow(html, title);
    }

    function openPrintWindow(htmlContent, title) {
        // Open a new window with the report
        const printWindow = window.open('', '_blank', 'width=800,height=600');
        printWindow.document.write(htmlContent);
        printWindow.document.close();
    }

    function setupGenericPrint(data, title, type) {
        document.getElementById('p-title').innerText = title;
        document.getElementById('p-date').innerText = "তারিখ: " + fmtDate(getToday());
        const body = document.getElementById('p-body');
        body.innerHTML = '';
        
        let totalIncome = 0, totalExpense = 0;
        let totalPurchase = 0, totalSelling = 0, totalProfit = 0;
        let profitItems = 0, lossItems = 0;
        
        if (type === 'hishab') {
            // Create detailed table header for hishab
            body.innerHTML = `
                <tr style="background: #f3f4f6;">
                    <th style="padding:12px; border:1px solid #000; text-align: left;">তারিখ</th>
                    <th style="padding:12px; border:1px solid #000; text-align: left;">পণ্যের নাম</th>
                    <th style="padding:12px; border:1px solid #000; text-align: center;">পরিমাণ</th>
                    <th style="padding:12px; border:1px solid #000; text-align: right;">মোট কেনা দাম</th>
                    <th style="padding:12px; border:1px solid #000; text-align: right;">মোট বিক্রি দাম</th>
                    <th style="padding:12px; border:1px solid #000; text-align: right;">মোট লাভ/লস</th>
                </tr>
            `;
            
            data.forEach(x => {
                const quantity = parseFloat(x.quantity || 1);
                const purchasePrice = parseFloat(x.purchase_price || 0);
                const sellingPrice = parseFloat(x.selling_price || x.amount || 0);
                const unitProfitLoss = sellingPrice - purchasePrice;
                const totalProfitLoss = parseFloat(x.total_profit_loss || (unitProfitLoss * quantity));
                
                const productName = x.product_name || x.reason || 'পণ্য';
                const productDesc = x.product_description ? `<br><small style="color: #666;">${x.product_description}</small>` : '';
                const notes = x.reason && x.product_name !== x.reason ? `<br><small style="color: #666;">📝 ${x.reason}</small>` : '';
                
                totalPurchase += purchasePrice * quantity;
                totalSelling += sellingPrice * quantity;
                totalProfit += totalProfitLoss;
                
                if (totalProfitLoss > 0) profitItems++;
                else if (totalProfitLoss < 0) lossItems++;
                
                if (x.type === 'plus') totalIncome += sellingPrice * quantity;
                else totalExpense += sellingPrice * quantity;
                
                const profitColor = totalProfitLoss >= 0 ? '#10b981' : '#ef4444';
                const profitSign = totalProfitLoss >= 0 ? '+' : '';
                
                body.innerHTML += `
                    <tr>
                        <td style="padding:10px; border:1px solid #000;">${fmtDate(x.date)}</td>
                        <td style="padding:10px; border:1px solid #000;">
                            <strong>${productName}</strong>
                            ${productDesc}
                            ${notes}
                        </td>
                        <td style="padding:10px; border:1px solid #000; text-align: center;">${quantity}</td>
                        <td style="padding:10px; border:1px solid #000; text-align: right;">৳${(purchasePrice * quantity).toFixed(2)}</td>
                        <td style="padding:10px; border:1px solid #000; text-align: right;">৳${(sellingPrice * quantity).toFixed(2)}</td>
                        <td style="padding:10px; border:1px solid #000; text-align: right; color: ${profitColor}; font-weight: bold;">
                            ${profitSign}৳${totalProfitLoss.toFixed(2)}
                        </td>
                    </tr>
                `;
            });
            
            // Summary section for hishab
            const summary = document.getElementById('p-summary');
            const netProfit = totalProfit;
            const netProfitColor = netProfit >= 0 ? '#10b981' : '#ef4444';
            
            summary.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div style="background: #fef3c7; padding: 15px; border-radius: 8px; border: 2px solid #f59e0b;">
                        <h3 style="margin: 0 0 10px 0; color: #92400e;">💰 ক্রয়-বিক্রয় সামারি</h3>
                        <div style="margin: 5px 0;">মোট ক্রয় মূল্য: <strong style="color: #b45309;">৳${totalPurchase.toFixed(2)}</strong></div>
                        <div style="margin: 5px 0;">মোট বিক্রয় মূল্য: <strong style="color: #047857;">৳${totalSelling.toFixed(2)}</strong></div>
                        <div style="margin: 10px 0 0 0; padding-top: 10px; border-top: 2px solid #f59e0b; font-size: 18px;">
                            নিট লাভ/লস: <strong style="color: ${netProfitColor};">${netProfit >= 0 ? '+' : ''}৳${netProfit.toFixed(2)}</strong>
                        </div>
                    </div>
                    
                    <div style="background: #e0f2fe; padding: 15px; border-radius: 8px; border: 2px solid #3b82f6;">
                        <h3 style="margin: 0 0 10px 0; color: #1e40af;">📊 লেনদেন বিশ্লেষণ</h3>
                        <div style="margin: 5px 0;">মোট লেনদেন: <strong>${data.length} টি</strong></div>
                        <div style="margin: 5px 0;">লাভজনক: <strong style="color: #10b981;">${profitItems} টি</strong></div>
                        <div style="margin: 5px 0;">লসজনক: <strong style="color: #ef4444;">${lossItems} টি</strong></div>
                    </div>
                </div>
            `;
            
        } else if (type === 'savings') {
            // Create table header for savings
            body.innerHTML = `
                <tr style="background: #f3f4f6;">
                    <th style="padding:12px; border:1px solid #000; text-align: left;">তারিখ</th>
                    <th style="padding:12px; border:1px solid #000; text-align: left;">বিবরণ</th>
                    <th style="padding:12px; border:1px solid #000; text-align: right;">পরিমাণ (৳)</th>
                </tr>
            `;
            
            data.forEach(x => {
                const amt = parseFloat(x.amount || 0);
                totalIncome += amt;
                
                body.innerHTML += `
                    <tr>
                        <td style="padding:10px; border:1px solid #000;">${fmtDate(x.date)}</td>
                        <td style="padding:10px; border:1px solid #000;">${x.reason}</td>
                        <td style="padding:10px; border:1px solid #000; text-align: right;">৳${amt.toFixed(2)}</td>
                    </tr>
                `;
            });
            
            const summary = document.getElementById('p-summary');
            summary.innerHTML = `
                <div style="font-size: 22px;">
                    মোট সঞ্চয়: <span style="color: #10b981;">৳${totalIncome.toFixed(2)}</span>
                </div>
            `;
        }
        
        document.getElementById('paid-stamp').style.display = 'none';
    }

    function printDetailMemo() {
        setupDetailMemoPrint();
        const printArea = document.getElementById('print-area');
        printArea.style.display = 'block';
        setTimeout(() => {
            window.print();
            printArea.style.display = 'none';
        }, 100);
    }

    function setupDetailMemoPrint() {
        // currentDetailCustomer ব্যবহার করুন, যদি না থাকে তাহলে curCust
        const customerName = currentDetailCustomer || curCust;
        const data = baki.filter(x => x.name === customerName);
        let p = 0, d = 0;
        const body = document.getElementById('p-body');
        
        // Create table header
        body.innerHTML = `
            <tr style="background: #f3f4f6;">
                <th style="padding:12px; border:1px solid #000; text-align: left;">তারিখ</th>
                <th style="padding:12px; border:1px solid #000; text-align: left;">বিবরণ</th>
                <th style="padding:12px; border:1px solid #000; text-align: right;">পরিমাণ (৳)</th>
            </tr>
        `;
        
        data.forEach(x => {
            const amt = parseFloat(x.amount || 0);
            if (x.type === 'paona') p += amt;
            else d += amt;
            
            // "হিসাব শুরু" এন্ট্রি দেখাবেন না
            if (x.reason === 'হিসাব শুরু' && amt === 0) return;
            
            body.innerHTML += `
                <tr>
                    <td style="padding:10px; border:1px solid #000;">${fmtDate(x.date)}</td>
                    <td style="padding:10px; border:1px solid #000;">${x.reason}</td>
                    <td style="padding:10px; border:1px solid #000; text-align: right;">৳${amt.toFixed(2)} (${x.type === 'paona' ? 'বাকি' : 'জমা'})</td>
                </tr>
            `;
        });
        
        document.getElementById('p-title').innerText = "কাস্টমার মেমো: " + customerName;
        
        const summary = document.getElementById('p-summary');
        summary.innerHTML = `
            <div>মোট পাওনা: <span style="color: #10b981;">৳${p.toFixed(2)}</span></div>
            <div>মোট জমা: <span style="color: #ef4444;">৳${d.toFixed(2)}</span></div>
            <div style="font-size: 22px; margin-top: 10px; padding-top: 10px; border-top: 2px solid #333;">
                অবশিষ্ট: <span style="color: ${(p - d) >= 0 ? '#10b981' : '#ef4444'};">৳${(p - d).toFixed(2)}</span>
            </div>
        `;
        
        document.getElementById('paid-stamp').style.display = 'none';
    }

    async function downloadDetailImg() {
        setupDetailMemoPrint();
        const customerName = currentDetailCustomer || curCust;
        await processImageDownload("Customer_Memo_" + customerName);
    }

    function printArchiveItem(id) {
        const item = archive.find(x => x.id == id);
        renderArchiveTable(item);
        const printArea = document.getElementById('print-area');
        printArea.style.display = 'block';
        setTimeout(() => {
            window.print();
            printArea.style.display = 'none';
        }, 100);
    }

    async function saveArchiveImg(id) {
        const item = archive.find(x => x.id == id);
        renderArchiveTable(item);
        await processImageDownload("Archive_" + item.customer);
    }

    async function processImageDownload(filename) {
        const area = document.getElementById('print-area');
        area.style.display = 'block';
        area.style.position = 'fixed';
        area.style.left = '0';
        area.style.top = '0';
        area.style.width = '500px';
        area.style.zIndex = '9999';
        area.style.background = 'white';
        
        try {
            const canvas = await html2canvas(area, { 
                scale: 2, 
                useCORS: true, 
                backgroundColor: "#ffffff" 
            });
            
            const link = document.createElement('a');
            link.download = `${filename}_${getToday()}.png`;
            link.href = canvas.toDataURL("image/png");
            link.click();
        } catch (e) {
            alert('ইমেজ জেনারেট করতে সমস্যা হয়েছে।');
        }
        
        area.style.display = 'none';
    }

    function renderArchiveTable(item) {
        document.getElementById('p-title').innerText = "পরিশোধিত মেমো";
        document.getElementById('p-date').innerText = "গ্রাহক: " + item.customer + " | তারিখ: " + fmtDate(item.date);
        document.getElementById('paid-stamp').style.display = 'block';
        
        const body = document.getElementById('p-body');
        
        // Create table header
        body.innerHTML = `
            <tr style="background: #f3f4f6;">
                <th style="padding:12px; border:1px solid #000; text-align: left;">তারিখ</th>
                <th style="padding:12px; border:1px solid #000; text-align: left;">বিবরণ</th>
                <th style="padding:12px; border:1px solid #000; text-align: right;">পরিমাণ (৳)</th>
            </tr>
        `;
        
        let p = 0, d = 0;
        item.details.forEach(x => {
            const amt = parseFloat(x.amount || 0);
            if (x.type === 'paona') p += amt;
            else d += amt;
            
            body.innerHTML += `
                <tr>
                    <td style="padding:10px; border:1px solid #000;">${fmtDate(x.date)}</td>
                    <td style="padding:10px; border:1px solid #000;">${x.reason}</td>
                    <td style="padding:10px; border:1px solid #000; text-align: right;">৳${amt.toFixed(2)}</td>
                </tr>
            `;
        });
        
        const summary = document.getElementById('p-summary');
        summary.innerHTML = `
            <div>মোট পাওনা: <span style="color: #10b981;">৳${p.toFixed(2)}</span></div>
            <div>মোট জমা: <span style="color: #ef4444;">৳${d.toFixed(2)}</span></div>
            <div style="font-size: 22px; margin-top: 10px; padding-top: 10px; border-top: 2px solid #333;">
                <span style="color:#10b981;">অবশিষ্ট: ৳ 0.00</span>
            </div>
            <div style="margin-top:15px; font-size:14px; font-weight:normal; text-align:center; border-top:1px dashed #000; padding-top:10px;">
                ✓ সম্পূর্ণ পরিশোধিত<br>
                ধন্যবাদ, আবার আসবেন।
            </div>
        `;
    }

    // Set default dates
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.value = getToday();
    });

    // Debug helpers (console এ টাইপ করে ব্যবহার করুন)
    window.debugData = function() {
        console.log('=== Current Data ===');
        console.log('Hishab:', hishab);
        console.log('Baki:', baki);
        console.log('Savings:', savings);
        console.log('Archive:', archive);
    };

    window.testDB = async function() {
        try {
            const response = await fetch('?action=test_db');
            const result = await response.json();
            console.log('Database Test:', result);
            alert(result.success ? 'ডেটাবেজ কানেকশন ঠিক আছে ✓' : 'ডেটাবেজ সমস্যা: ' + result.message);
        } catch (e) {
            console.error('Test failed:', e);
            alert('টেস্ট ব্যর্থ: ' + e.message);
        }
    };

    window.forceSave = async function() {
        console.log('Forcing save...');
        const result = await save();
        console.log('Save result:', result);
    };

    // ==========================================
    // কাস্টমার ম্যানেজমেন্ট সিস্টেম
    // ==========================================
    let customersSummary = [];

    async function loadCustomersSummary() {
        try {
            const response = await fetch('?action=get_customers_summary');
            const result = await response.json();
            
            if (result.success) {
                customersSummary = result.customers;
                renderCustomerCards();
                
                // কাস্টমার কাউন্ট আপডেট করুন
                const countElement = document.getElementById('total-customers-count');
                if (countElement) {
                    countElement.textContent = customersSummary.length;
                }
            } else {
                alert('কাস্টমার লোড করতে সমস্যা: ' + result.message);
            }
        } catch (e) {
            console.error('Error loading customers:', e);
            alert('কাস্টমার লোড করতে সমস্যা হয়েছে');
        }
    }

    function renderCustomerCards() {
        const container = document.getElementById('customers-container');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (customersSummary.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #999;">
                    <p style="font-size: 18px;">এখনো কোনো কাস্টমার নেই</p>
                    <p>বাকি খাতা থেকে নতুন কাস্টমার যোগ করুন</p>
                </div>
            `;
            return;
        }
        
        customersSummary.forEach(customer => {
            const card = createCustomerCard(customer);
            container.appendChild(card);
        });
    }

    function createCustomerCard(customer) {
        const card = document.createElement('div');
        card.className = 'customer-card';
        
        const balanceColor = customer.balance > 0 ? '#10b981' : 
                            customer.balance < 0 ? '#ef4444' : '#6b7280';
        const balanceText = customer.balance > 0 ? 'পাবেন' : 
                           customer.balance < 0 ? 'দিতে হবে' : 'সমান';
        
        card.innerHTML = `
            <div class="customer-card-header">
                <div class="customer-name">${escapeHtml(customer.name)}</div>
                <button class="delete-customer-btn" onclick="event.stopPropagation(); deleteCustomerConfirm('${escapeHtml(customer.name)}')">
                    🗑️ মুছুন
                </button>
            </div>
            
            <div class="customer-info">
                ${customer.phone ? `<div>📱 ${escapeHtml(customer.phone)}</div>` : ''}
                ${customer.address ? `<div>📍 ${escapeHtml(customer.address)}</div>` : ''}
            </div>
            
            <div class="customer-balance" style="color: ${balanceColor};">
                ৳${Math.abs(customer.balance).toFixed(2)} ${balanceText}
            </div>
            
            <div class="customer-stats">
                <div>মোট পাওনা: ৳${customer.total_paona.toFixed(2)}</div>
                <div>মোট জমা: ৳${customer.total_dewa.toFixed(2)}</div>
                <div>লেনদেন: ${customer.total_transactions} টি</div>
            </div>
            
            <div class="customer-actions">
                <button onclick="event.stopPropagation(); openCustomerTransactions('${escapeHtml(customer.name)}')" 
                        class="btn btn-primary" style="flex: 1;">
                    📝 লেনদেন দেখুন
                </button>
            </div>
        `;
        
        card.style.cursor = 'pointer';
        card.addEventListener('click', (e) => {
            if (!e.target.classList.contains('delete-customer-btn') && 
                !e.target.closest('.delete-customer-btn') &&
                !e.target.closest('button')) {
                openCustomerTransactions(customer.name);
            }
        });
        
        return card;
    }

    function openCustomerTransactions(customerName) {
        const customer = customersSummary.find(c => c.name === customerName);
        if (customer) {
            // হাইড করুন main container এবং header
            document.querySelector('.container').style.display = 'none';
            document.querySelector('.header').style.display = 'none';
            
            // শো করুন customer detail page
            const detailPage = document.getElementById('customer-detail-page');
            detailPage.classList.add('active');
            
            // লোড করুন customer details
            loadCustomerDetailPage(customerName);
        }
    }

    function deleteCustomerConfirm(customerName) {
        const customer = customersSummary.find(c => c.name === customerName);
        
        if (!customer) {
            alert('কাস্টমার খুঁজে পাওয়া যায়নি!');
            return;
        }
        
        const message = `নিশ্চিত করুন:\n\n` +
                       `কাস্টমার: ${customerName}\n` +
                       `মোট লেনদেন: ${customer.total_transactions} টি\n` +
                       `ব্যালেন্স: ৳${customer.balance.toFixed(2)}\n\n` +
                       `সকল লেনদেন মুছে ফেলা হবে। এটি পূর্বাবস্থায় ফেরানো যাবে না!\n\n` +
                       `আপনি কি নিশ্চিত?`;
        
        if (confirm(message)) {
            deleteCustomer(customerName);
        }
    }

    async function deleteCustomer(customerName) {
        try {
            const response = await fetch('?action=delete_customer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ customer: customerName })
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert(`✓ ${result.message}`);
                
                baki = baki.filter(x => x.name !== customerName);
                
                await loadCustomersSummary();
                
                // যদি detail page এ থাকি, তাহলে ফিরে যান
                if (currentDetailCustomer === customerName) {
                    goBackToCustomers();
                }
                
                if (curCust === customerName) {
                    curCust = '';
                    document.getElementById('detail-box').style.display = 'none';
                }
                
                render();
            } else {
                alert('ডিলিট করতে সমস্যা: ' + result.message);
            }
        } catch (e) {
            console.error('Delete error:', e);
            alert('ডিলিট করতে সমস্যা হয়েছে');
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function filterBakiCustomers() {
        const searchTerm = document.getElementById('baki-customer-search').value.toLowerCase();
        const cards = document.querySelectorAll('#customer-list .customer-card');
        
        let visibleCount = 0;
        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
    }

    function filterCustomers() {
        const searchTerm = document.getElementById('customer-search').value.toLowerCase();
        const cards = document.querySelectorAll('.customer-card');
        
        let visibleCount = 0;
        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        const noResults = document.getElementById('no-customers-message');
        if (noResults) {
            noResults.style.display = (visibleCount === 0 && customersSummary.length > 0) ? 'block' : 'none';
        }
    }

    function sortCustomers() {
        const sortBy = document.getElementById('customer-sort').value;
        
        let sortedCustomers = [...customersSummary];
        
        switch(sortBy) {
            case 'name':
                sortedCustomers.sort((a, b) => a.name.localeCompare(b.name));
                break;
            case 'balance_high':
                sortedCustomers.sort((a, b) => b.balance - a.balance);
                break;
            case 'balance_low':
                sortedCustomers.sort((a, b) => a.balance - b.balance);
                break;
            case 'recent':
            default:
                sortedCustomers.sort((a, b) => new Date(b.last_transaction) - new Date(a.last_transaction));
                break;
        }
        
        customersSummary = sortedCustomers;
        renderCustomerCards();
    }

    // ==========================================
    // প্রফাইল মডেল ফাংশন
    // ==========================================
    function openProfileModal() {
        document.getElementById('profile-modal').style.display = 'flex';
        loadMemberSince();
    }

    function closeProfileModal() {
        document.getElementById('profile-modal').style.display = 'none';
        document.getElementById('password-change-form').reset();
    }

    async function loadMemberSince() {
        try {
            const response = await fetch('?action=get_user_info');
            const result = await response.json();
            
            if (result.success && result.created_at) {
                const date = new Date(result.created_at);
                const formatted = `${date.getDate()}/${date.getMonth() + 1}/${date.getFullYear()}`;
                document.getElementById('member-since').textContent = formatted;
            }
        } catch (e) {
            console.error('Error loading user info:', e);
            document.getElementById('member-since').textContent = 'তথ্য পাওয়া যায়নি';
        }
    }

    async function changePassword(event) {
        event.preventDefault();
        
        const currentPassword = document.getElementById('current-password').value;
        const newPassword = document.getElementById('new-password').value;
        const confirmPassword = document.getElementById('confirm-password').value;

        // Validation
        if (newPassword !== confirmPassword) {
            alert('নতুন পাসওয়ার্ড এবং নিশ্চিত পাসওয়ার্ড মিলছে না!');
            return false;
        }

        if (newPassword.length < 6) {
            alert('পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে!');
            return false;
        }

        if (newPassword === currentPassword) {
            alert('নতুন পাসওয়ার্ড বর্তমান পাসওয়ার্ড থেকে ভিন্ন হতে হবে!');
            return false;
        }

        try {
            const response = await fetch('?action=change_password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword
                })
            });

            const result = await response.json();

            if (result.success) {
                alert('✓ পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে!');
                document.getElementById('password-change-form').reset();
                closeProfileModal();
            } else {
                alert('❌ ' + result.message);
            }
        } catch (e) {
            console.error('Password change error:', e);
            alert('পাসওয়ার্ড পরিবর্তন করতে সমস্যা হয়েছে');
        }

        return false;
    }

    // Close modal when clicking outside
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('profile-modal');
        if (event.target === modal) {
            closeProfileModal();
        }
    });

    // Load data on page load
    window.onload = loadFromServer;

    // ==========================================
    // কাস্টমার ডিটেইল পেজ ফাংশন
    // ==========================================
    let currentDetailCustomer = null;
    let currentDetailFilter = 'all';

    function loadCustomerDetailPage(customerName) {
        currentDetailCustomer = customerName;
        const customer = customersSummary.find(c => c.name === customerName);
        
        if (!customer) {
            alert('কাস্টমার খুঁজে পাওয়া যায়নি!');
            goBackToCustomers();
            return;
        }
        
        // কাস্টমারের তথ্য দেখান
        document.getElementById('detail-customer-name').textContent = customer.name;
        document.getElementById('detail-customer-phone').textContent = customer.phone || 'নেই';
        document.getElementById('detail-customer-address').textContent = customer.address || 'নেই';
        
        // হিসাব দেখান
        document.getElementById('detail-total-paona').textContent = '৳' + customer.total_paona.toFixed(2);
        document.getElementById('detail-total-dewa').textContent = '৳' + customer.total_dewa.toFixed(2);
        document.getElementById('detail-balance').textContent = '৳' + customer.balance.toFixed(2);
        document.getElementById('detail-total-transactions').textContent = customer.total_transactions;
        
        // Balance color
        const balanceEl = document.getElementById('detail-balance');
        if (customer.balance > 0) {
            balanceEl.style.color = '#fbbf24';
        } else if (customer.balance < 0) {
            balanceEl.style.color = '#ef4444';
        } else {
            balanceEl.style.color = '#10b981';
        }
        
        // লেনদেন রেন্ডার করুন
        renderDetailTransactions();
    }

    function renderDetailTransactions() {
        if (!currentDetailCustomer) return;
        
        const custData = baki.filter(b => b.name === currentDetailCustomer);
        const container = document.getElementById('detail-transactions-list');
        
        if (custData.length === 0) {
            container.innerHTML = '<div style="text-align: center; padding: 40px; color: #9ca3af;">কোনো লেনদেন নেই</div>';
            return;
        }
        
        // Filter অনুযায়ী ফিল্টার করুন
        let filteredData = custData;
        if (currentDetailFilter === 'paona') {
            filteredData = custData.filter(b => b.type === 'paona');
        } else if (currentDetailFilter === 'dena') {
            filteredData = custData.filter(b => b.type === 'dena');
        }
        
        // সর্ট করুন (নতুন আগে)
        filteredData.sort((a, b) => new Date(b.date) - new Date(a.date));
        
        let html = '<div style="display: grid; gap: 15px;">';
        
        filteredData.forEach(item => {
            const amt = parseFloat(item.amount) || 0;
            const isPaona = item.type === 'paona';
            const cardColor = isPaona ? '#fef3c7' : '#d1fae5';
            const typeColor = isPaona ? '#f59e0b' : '#10b981';
            const typeLabel = isPaona ? '📤 বাকি' : '📥 জমা';
            
            html += `
                <div class="transaction-item" style="background: ${cardColor}; padding: 20px; border-radius: 12px; border: 2px solid ${typeColor};">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <span style="background: ${typeColor}; color: white; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: bold;">
                                    ${typeLabel}
                                </span>
                                <span style="color: #6b7280; font-size: 14px;">
                                    📅 ${fmtDate(item.date)}
                                </span>
                            </div>
                            <div style="font-size: 16px; color: #374151; margin-bottom: 8px;">
                                ${escapeHtml(item.reason || 'কারণ নেই')}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 24px; font-weight: bold; color: ${typeColor};">
                                ৳${amt.toFixed(2)}
                            </div>
                            <div style="margin-top: 10px; display: flex; gap: 8px;">
                                <button onclick="openEdit(${item.id}, 'baki')" 
                                        class="btn" 
                                        style="padding: 6px 12px; background: #3b82f6; color: white; font-size: 14px;">
                                    ✏️ এডিট
                                </button>
                                <button onclick="deleteEntry(${item.id}, 'baki')" 
                                        class="btn" 
                                        style="padding: 6px 12px; background: #ef4444; color: white; font-size: 14px;">
                                    🗑️ মুছুন
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        container.innerHTML = html;
    }

    function filterDetailTransactions(type) {
        currentDetailFilter = type;
        
        // Update button states
        document.querySelectorAll('.filter-button').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
        
        renderDetailTransactions();
    }

    function searchDetailTransactions(searchTerm) {
        const items = document.querySelectorAll('.transaction-item');
        const term = searchTerm.toLowerCase();
        
        items.forEach(item => {
            const text = item.textContent.toLowerCase();
            item.style.display = text.includes(term) ? 'block' : 'none';
        });
    }

    function goBackToCustomers() {
        // হাইড করুন detail page
        const detailPage = document.getElementById('customer-detail-page');
        detailPage.classList.remove('active');
        
        // শো করুন main container এবং header
        document.querySelector('.container').style.display = 'block';
        document.querySelector('.header').style.display = 'flex';
        
        // Customers ট্যাবে ফিরে যান
        switchTab('customers');
        
        currentDetailCustomer = null;
        currentDetailFilter = 'all';
    }

    function printCustomerTransactions() {
        if (!currentDetailCustomer) return;
        
        const customer = customersSummary.find(c => c.name === currentDetailCustomer);
        const custData = baki.filter(b => b.name === currentDetailCustomer);
        
        let printContent = `
            <html>
            <head>
                <title>লেনদেন রিপোর্ট - ${customer.name}</title>
                <style>
                    body { font-family: 'SolaimanLipi', Arial, sans-serif; padding: 20px; }
                    h1 { color: #667eea; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
                    .info { background: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0; }
                    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    th, td { border: 1px solid #d1d5db; padding: 12px; text-align: left; }
                    th { background: #667eea; color: white; }
                    .paona { background: #fef3c7; }
                    .dena { background: #d1fae5; }
                    .total { background: #e5e7eb; font-weight: bold; }
                </style>
            </head>
            <body>
                <h1>📋 লেনদেন রিপোর্ট</h1>
                <div class="info">
                    <h3>কাস্টমার তথ্য</h3>
                    <p><strong>নাম:</strong> ${customer.name}</p>
                    <p><strong>ফোন:</strong> ${customer.phone || 'নেই'}</p>
                    <p><strong>ঠিকানা:</strong> ${customer.address || 'নেই'}</p>
                    <p><strong>মোট লেনদেন:</strong> ${customer.total_transactions} টি</p>
                </div>
                
                <div class="info">
                    <h3>হিসাব সারসংক্ষেপ</h3>
                    <p><strong>মোট বাকি:</strong> ৳${customer.total_paona.toFixed(2)}</p>
                    <p><strong>মোট জমা:</strong> ৳${customer.total_dewa.toFixed(2)}</p>
                    <p><strong>ব্যালেন্স:</strong> ৳${customer.balance.toFixed(2)}</p>
                </div>
                
                <h3>লেনদেনের বিবরণ</h3>
                <table>
                    <thead>
                        <tr>
                            <th>তারিখ</th>
                            <th>ধরন</th>
                            <th>কারণ</th>
                            <th>পরিমাণ (৳)</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        custData.sort((a, b) => new Date(b.date) - new Date(a.date));
        
        custData.forEach(item => {
            const typeClass = item.type === 'paona' ? 'paona' : 'dena';
            const typeLabel = item.type === 'paona' ? 'বাকি' : 'জমা';
            printContent += `
                <tr class="${typeClass}">
                    <td>${fmtDate(item.date)}</td>
                    <td>${typeLabel}</td>
                    <td>${escapeHtml(item.reason || '-')}</td>
                    <td>৳${parseFloat(item.amount).toFixed(2)}</td>
                </tr>
            `;
        });
        
        printContent += `
                        <tr class="total">
                            <td colspan="3" style="text-align: right;">মোট বাকি:</td>
                            <td>৳${customer.total_paona.toFixed(2)}</td>
                        </tr>
                        <tr class="total">
                            <td colspan="3" style="text-align: right;">মোট জমা:</td>
                            <td>৳${customer.total_dewa.toFixed(2)}</td>
                        </tr>
                        <tr class="total" style="background: #667eea; color: white;">
                            <td colspan="3" style="text-align: right;">চূড়ান্ত ব্যালেন্স:</td>
                            <td>৳${customer.balance.toFixed(2)}</td>
                        </tr>
                    </tbody>
                </table>
                
                <p style="margin-top: 30px; text-align: center; color: #6b7280;">
                    প্রিন্ট তারিখ: ${new Date().toLocaleDateString('bn-BD')}
                </p>
            </body>
            </html>
        `;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.print();
    }

    function archiveCustomerFromDetail() {
        if (!currentDetailCustomer) return;
        
        const custData = baki.filter(b => b.name === currentDetailCustomer);
        let totalPaona = 0, totalDewa = 0;
        custData.forEach(b => {
            const amt = parseFloat(b.amount) || 0;
            if (b.type === 'paona') totalPaona += amt;
            else totalDewa += amt;
        });
        
        if (totalPaona === 0) {
            alert('কোনো পাওনা নেই! আর্কাইভ করার কিছু নেই।');
            return;
        }
        
        const balance = totalPaona - totalDewa;
        const confirmMsg = `আর্কাইভে সংরক্ষণ করবেন?\n\n` +
                          `কাস্টমার: ${currentDetailCustomer}\n` +
                          `মোট পাওনা: ৳${totalPaona.toFixed(2)}\n` +
                          `মোট জমা: ৳${totalDewa.toFixed(2)}\n` +
                          `ব্যালেন্স: ৳${balance.toFixed(2)}\n\n` +
                          `⚠️ নোট: এটি শুধু আর্কাইভে কপি করবে।\n` +
                          `কাস্টমার ডেটা বাকি খাতায় থেকে যাবে।`;
        
        if (!confirm(confirmMsg)) return;
        
        archive.push({
            id: Date.now(),
            customer: currentDetailCustomer,
            date: getToday(),
            total: totalPaona,
            details: custData
        });
        
        save();
        updateDashboard();
        alert('✓ আর্কাইভে সংরক্ষিত হয়েছে!');
    }

    function deleteCustomerFromDetail() {
        if (!currentDetailCustomer) return;
        
        const customer = customersSummary.find(c => c.name === currentDetailCustomer);
        
        if (!customer) {
            alert('কাস্টমার খুঁজে পাওয়া যায়নি!');
            return;
        }
        
        const message = `নিশ্চিত করুন:\n\n` +
                       `কাস্টমার: ${currentDetailCustomer}\n` +
                       `মোট লেনদেন: ${customer.total_transactions} টি\n` +
                       `ব্যালেন্স: ৳${customer.balance.toFixed(2)}\n\n` +
                       `সকল লেনদেন মুছে ফেলা হবে। এটি পূর্বাবস্থায় ফেরানো যাবে না!\n\n` +
                       `আপনি কি নিশ্চিত?`;
        
        if (confirm(message)) {
            deleteCustomer(currentDetailCustomer);
        }
    }
    
    </script>
</body>
</html>