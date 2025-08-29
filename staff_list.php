 <?php
include 'db_connect.php';

$result = $conn->query("SELECT staff_id, full_name, department, role, employment_type, basic_salary, date_hired FROM staff ORDER BY date_hired DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff List - Neema Hospital Payroll</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fa; }
        header { background: #006699; color: white; padding: 15px; text-align: center; }
        table { border-collapse: collapse; width: 90%; margin: 20px auto; background: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);}
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #006699; color: white; }
        .btn { padding: 5px 10px; border-radius: 4px; text-decoration: none; margin-right: 5px; }
        .btn-view { background: #28a745; color: white; }
        .btn-edit { background: #ffa500; color: white; }
        .btn-delete { background: #cc0000; color: white; }
        .btn-back { display:block; width:200px; text-align:center; margin: 20px auto; padding:10px; background:#006699; color:white; text-decoration:none; border-radius:6px;}
    </style>
</head>
<body>
<header>
    <h1>Neema Hospital Payroll - Staff List</h1>
</header>

<table>
    <tr>
        <th>ID</th><th>Name</th><th>Department</th><th>Role</th>
        <th>Type</th><th>Basic Salary</th><th>Date Hired</th><th>Actions</th>
    </tr>
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['staff_id'] ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= htmlspecialchars($row['role']) ?></td>
                <td><?= $row['employment_type'] ?></td>
                <td><?= number_format((float)$row['basic_salary']) ?></td>
                <td><?= $row['date_hired'] ?></td>
                <td>
                    <a class="btn btn-view" href="view_staff.php?id=<?= $row['staff_id'] ?>">View</a>
                    <a class="btn btn-edit" href="edit_staff.php?id=<?= $row['staff_id'] ?>">Edit</a>
                    <a class="btn btn-delete" href="delete_staff.php?id=<?= $row['staff_id'] ?>" onclick="return confirm('Are you sure you want to delete this staff?');">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr><td colspan="8" style="text-align:center;">No staff found.</td></tr>
    <?php endif; ?>
</table>

<a href="index2.html" class="btn-back">← Back to Payroll Portal</a>
</body>
</html>