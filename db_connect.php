 <?php
// Database connection details
$host = "sql213.infinityfree.com";  // MySQL Host Name
$username = "if0_39706637";        // MySQL User Name
$password = "Joy110804"; // Replace with your InfinityFree vPanel password
$database = "if0_39706637_payroll_db"; // MySQL Database Name

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Confirm connection
// echo "Connected successfully";
?>