 <?php
include 'db_connect.php';
if (!isset($_GET['id'])) {
    die("Staff ID missing.");
}
$id = (int)$_GET['id'];
$result = $conn->query("SELECT * FROM staff WHERE staff_id = $id");
if ($result->num_rows == 0) {
    die("Staff not found.");
}
$staff = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff Details</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fa; }
        .container { width: 60%; margin: 40px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);}
        h2 { color: #006699; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; }
        th { width: 30%; color: #333; }
        .btn { display:inline-block; padding:10px 15px; margin-top:15px; border-radius:5px; text-decoration:none; }
        .btn-edit { background: #ffa500; color: white; }
        .btn-back { background: #006699; color: white; }
    </style>
</head>
<body>
<div class="container">
    <h2>Staff Details</h2>
    <table>
        <tr><th>ID</th><td><?= $staff['staff_id'] ?></td></tr>
        <tr><th>Full Name</th><td><?= htmlspecialchars($staff['full_name']) ?></td></tr>
        <tr><th>Department</th><td><?= htmlspecialchars($staff['department']) ?></td></tr>
        <tr><th>Role</th><td><?= htmlspecialchars($staff['role']) ?></td></tr>
        <tr><th>Employment Type</th><td><?= $staff['employment_type'] ?></td></tr>
        <tr><th>Basic Salary</th><td><?= number_format((float)$staff['basic_salary']) ?></td></tr>
        <tr><th>Date Hired</th><td><?= $staff['date_hired'] ?></td></tr>
        <tr><th>Allowances</th><td><?= number_format((float)$staff['allowances']) ?></td></tr>
        <tr><th>Deductions</th><td><?= number_format((float)$staff['deductions']) ?></td></tr>
    </table>

    <a href="edit_staff.php?id=<?= $staff['staff_id'] ?>" class="btn btn-edit">Edit Staff</a>
    <a href="staff_list.php" class="btn btn-back">Back to Staff List</a>
</div>
</body>
</html>