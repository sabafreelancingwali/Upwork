<?php
// Database connection configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'upwork_clone';
    private $username = 'root';
    private $password = ''; // Change this to your MySQL password
    private $password = 'your_password_here';
    private $conn;

    public function __construct() {
        $this->detectEnvironment();
    }

    private function detectEnvironment() {
        // Check for XAMPP/WAMP environment
        if (file_exists('C:/xampp') || file_exists('C:/wamp') || file_exists('C:/wamp64')) {
            $this->password = ''; // XAMPP default has no password
        }
        
        // Check for MAMP environment (Mac)
        if (file_exists('/Applications/MAMP')) {
            $this->password = 'root'; // MAMP default password
        }
        
        // You can manually set your password here:
        // $this->password = 'your_mysql_password_here';
    }

    // Get database connection
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false
                )
            );
            
        } catch(PDOException $exception) {
            $error_message = $this->getDetailedError($exception);
            die($error_message);
        }
        
        return $this->conn;
    }
    
    private function getDetailedError($exception) {
        $error_code = $exception->getCode();
        $error_msg = $exception->getMessage();
        
        $html = "
        <div style='font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #d32f2f;'>Database Connection Error</h2>
            <p><strong>Error:</strong> {$error_msg}</p>
            
            <div style='background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <h3>Quick Setup Instructions:</h3>
                
                <h4>1. Create the Database:</h4>
                <p>Open your MySQL client (phpMyAdmin, MySQL Workbench, or command line) and run:</p>
                <code style='background: #333; color: #fff; padding: 10px; display: block; border-radius: 3px;'>
                CREATE DATABASE upwork_clone;
                </code>
                
                <h4>2. Import the Database Structure:</h4>
                <p>Run the SQL commands from <strong>database.sql</strong> file in your MySQL client.</p>
                
                <h4>3. Fix Password Issue:</h4>";
        
        if ($error_code == 1045) {
            $html .= "
                <p>Your MySQL server requires a password. Update the password in <strong>db.php</strong>:</p>
                <ul>
                    <li><strong>XAMPP:</strong> Usually no password (leave empty) or 'root'</li>
                    <li><strong>WAMP:</strong> Usually no password (leave empty)</li>
                    <li><strong>MAMP:</strong> Usually 'root'</li>
                    <li><strong>Custom:</strong> Use your MySQL root password</li>
                </ul>
                <p>Edit line 8 in db.php: <code>private \$password = 'your_password_here';</code></p>";
        } elseif ($error_code == 1049) {
            $html .= "
                <p>Database 'upwork_clone' doesn't exist. Create it first:</p>
                <code style='background: #333; color: #fff; padding: 10px; display: block; border-radius: 3px;'>
                CREATE DATABASE upwork_clone;
                </code>";
        }
        
        $html .= "
                <h4>4. Test Connection:</h4>
                <p>Refresh this page after making the changes.</p>
            </div>
            
            <div style='background: #e3f2fd; padding: 15px; border-radius: 5px;'>
                <h4>Current Configuration:</h4>
                <p><strong>Host:</strong> {$this->host}</p>
                <p><strong>Database:</strong> {$this->db_name}</p>
                <p><strong>Username:</strong> {$this->username}</p>
                <p><strong>Password:</strong> " . (empty($this->password) ? '(empty)' : '(set)') . "</p>
            </div>
        </div>";
        
        return $html;
    }
    
    // Close connection
    public function closeConnection() {
        $this->conn = null;
    }
}

// Authentication and utility functions
class Auth {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // Register new user
    public function register($username, $email, $password, $first_name, $last_name, $user_type) {
        try {
            // Check if user already exists
            $check_query = "SELECT id FROM users WHERE username = :username OR email = :email";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':username', $username);
            $check_stmt->bindParam(':email', $email);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                return array('success' => false, 'message' => 'Username or email already exists');
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $query = "INSERT INTO users (username, email, password, first_name, last_name, user_type) 
                     VALUES (:username, :email, :password, :first_name, :last_name, :user_type)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':user_type', $user_type);
            
            if ($stmt->execute()) {
                return array('success' => true, 'message' => 'Registration successful');
            } else {
                return array('success' => false, 'message' => 'Registration failed');
            }
            
        } catch(PDOException $e) {
            return array('success' => false, 'message' => 'Database error: ' . $e->getMessage());
        }
    }
    
    // Login user
    public function login($username, $password) {
        try {
            $query = "SELECT id, username, email, password, first_name, last_name, user_type, profile_image 
                     FROM users WHERE (username = :username OR email = :username) AND is_active = 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch();
                
                if (password_verify($password, $user['password'])) {
                    // Start session and store user data
                    session_start();
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['profile_image'] = $user['profile_image'];
                    
                    return array('success' => true, 'message' => 'Login successful', 'user' => $user);
                } else {
                    return array('success' => false, 'message' => 'Invalid password');
                }
            } else {
                return array('success' => false, 'message' => 'User not found');
            }
            
        } catch(PDOException $e) {
            return array('success' => false, 'message' => 'Database error: ' . $e->getMessage());
        }
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        session_start();
        return isset($_SESSION['user_id']);
    }
    
    // Get current user data
    public function getCurrentUser() {
        session_start();
        if (isset($_SESSION['user_id'])) {
            return array(
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'user_type' => $_SESSION['user_type'],
                'first_name' => $_SESSION['first_name'],
                'last_name' => $_SESSION['last_name'],
                'profile_image' => $_SESSION['profile_image']
            );
        }
        return null;
    }
    
    // Logout user
    public function logout() {
        session_start();
        session_destroy();
        return true;
    }
}

// Utility functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function redirect($url) {
    echo "<script>window.location.href = '$url';</script>";
    exit();
}

function showAlert($message, $type = 'info') {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            showNotification('$message', '$type');
        });
    </script>";
}

// Initialize database connection for global use
$database = new Database();
$conn = $database->getConnection();
$auth = new Auth();
?>
