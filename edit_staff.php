 <?php
include 'db_connect.php';

if (!isset($_GET['id'])) {
    echo "Invalid request.";
    exit;
}

$id = intval($_GET['id']);

// Fetch staff info
$stmt = $conn->prepare("SELECT * FROM staff WHERE staff_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$staff = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $department = $_POST['department'];
    $role = $_POST['role'];
    $employment_type = $_POST['employment_type'];
    $basic_salary = $_POST['basic_salary'];
    $date_hired = $_POST['date_hired'];

    $update = $conn->prepare("UPDATE staff SET full_name=?, department=?, role=?, employment_type=?, basic_salary=?, date_hired=? WHERE staff_id=?");
    $update->bind_param("ssssisi", $full_name, $department, $role, $employment_type, $basic_salary, $date_hired, $id);
    if ($update->execute()) {
        header("Location: view_staff.php?msg=updated");
        exit;
    } else {
        echo "Error updating: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Staff</title>
    <style>
        body { font-family: Arial; background: #f5f7fa; }
        form { width: 400px; margin: 30px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);}
        label { display:block; margin:10px 0 5px; }
        input, select { width:100%; padding:8px; margin-bottom:10px; }
        button { background:#006699; color:white; padding:10px; border:none; border-radius:6px; cursor:pointer; }
    </style>
</head>
<body>

<h2 style="text-align:center;">Edit Staff Information</h2>

<form method="post">
    <label>Full Name:</label>
    <input type="text" name="full_name" value="<?php echo htmlspecialchars($staff['full_name']); ?>" required>

    <label>Department:</label>
    <input type="text" name="department" value="<?php echo htmlspecialchars($staff['department']); ?>" required>

    <label>Role:</label>
    <input type="text" name="role" value="<?php echo htmlspecialchars($staff['role']); ?>" required>

    <label>Employment Type:</label>
    <select name="employment_type">
        <option value="Permanent" <?php if ($staff['employment_type'] == 'Permanent') echo 'selected'; ?>>Permanent</option>
        <option value="Locum" <?php if ($staff['employment_type'] == 'Locum') echo 'selected'; ?>>Locum</option>
    </select>

    <label>Basic Salary (KES):</label>
    <input type="number" name="basic_salary" value="<?php echo (float)$staff['basic_salary']; ?>">

    <label>Date Hired:</label>
    <input type="date" name="date_hired" value="<?php echo htmlspecialchars($staff['date_hired']); ?>">

    <button type="submit">Update Staff</button>
</form>

</body>
</html>