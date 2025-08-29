 <?php
include 'db_connect.php';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM staff WHERE staff_id=?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: staff_portal.php?msg=deleted");
        exit();
    }
}

// Handle staff addition
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $department = $conn->real_escape_string($_POST['department']);
    $role = $conn->real_escape_string($_POST['role']);
    $employment_type = $conn->real_escape_string($_POST['employment_type']);
    $basic_salary = isset($_POST['basic_salary']) ? (float)$_POST['basic_salary'] : 0;
    $hourly_rate = isset($_POST['hourly_rate']) ? (float)$_POST['hourly_rate'] : 0;
    $date_hired = $conn->real_escape_string($_POST['date_hired']);
    $paye = isset($_POST['paye']) ? (float)$_POST['paye'] : 0;
    $nhif = isset($_POST['nhif']) ? (float)$_POST['nhif'] : 0;
    $nssf = isset($_POST['nssf']) ? (float)$_POST['nssf'] : 0;
    $other_deductions = isset($_POST['other_deductions']) ? (float)$_POST['other_deductions'] : 0;

    // Allowances
    $allowances = [];
    if (!empty($_POST['allowance_name'])) {
        foreach ($_POST['allowance_name'] as $key => $name) {
            $amount = isset($_POST['allowance_amount'][$key]) ? (float)$_POST['allowance_amount'][$key] : 0;
            if (!empty(trim($name))) {
                $allowances[] = ['name' => trim($name), 'amount' => $amount];
            }
        }
    }
    $allowances_json = $conn->real_escape_string(json_encode($allowances));

    $sql = "INSERT INTO staff 
            (full_name, department, role, employment_type, basic_salary, hourly_rate, date_hired, allowances, paye, nhif, nssf, other_deductions)
            VALUES 
            ('$full_name', '$department', '$role', '$employment_type', '$basic_salary', '$hourly_rate', '$date_hired', '$allowances_json', '$paye', '$nhif', '$nssf', '$other_deductions')";
    $message = $conn->query($sql) 
        ? "<p style='color:green; text-align:center;'>✅ Staff added successfully!</p>"
        : "<p style='color:red; text-align:center;'>❌ Error: " . $conn->error . "</p>";
}

// Fetch staff grouped
$permanent = $conn->query("SELECT * FROM staff WHERE employment_type='Permanent' ORDER BY date_hired DESC");
$locum = $conn->query("SELECT * FROM staff WHERE employment_type='Locum' ORDER BY date_hired DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff Management - Neema Hospital Payroll</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fa; margin: 0; }
        header { background: #006699; color: white; padding: 15px; text-align: center; }
        h2 { color: #333; text-align: center; margin-top: 30px; }
        .container { width: 90%; margin: 20px auto; }
        .form-container, .staff-section { background: white; padding: 20px; border-radius: 10px; margin-bottom: 40px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #444; }
        input, select { width: 100%; padding: 8px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 6px; }
        button { background: #006699; color: white; padding: 8px 15px; border: none; border-radius: 6px; cursor: pointer; }
        button:hover { background: #004d66; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #006699; color: white; }
        .actions a { margin-right: 8px; padding: 4px 8px; background: #eee; border-radius: 4px; text-decoration: none; font-size: 0.9em; }
        .actions a:hover { background: #ddd; }
        .add-allowance { margin-bottom: 10px; display: inline-block; }
    </style>
    <script>
        function toggleFields() {
            const type = document.querySelector('select[name="employment_type"]').value;
            document.getElementById('salary-section').style.display = (type === 'Permanent') ? 'block' : 'none';
            document.getElementById('locum-section').style.display = (type === 'Locum') ? 'block' : 'none';
        }
        function addAllowanceField() {
            const container = document.getElementById('allowance-fields');
            const div = document.createElement('div');
            div.innerHTML = `
                <input type="text" name="allowance_name[]" placeholder="Allowance name">
                <input type="number" name="allowance_amount[]" placeholder="Amount" step="0.01">`;
            container.appendChild(div);
        }
    </script>
</head>
<body onload="toggleFields()">

<header>
    <h1>Neema Hospital Payroll - Staff Management</h1>
</header>

<div class="container">
    <?php if (!empty($message)) echo $message; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg']=='deleted') echo "<p style='color:red;text-align:center;'>Staff deleted.</p>"; ?>

    <div class="form-container">
        <h2>Add New Staff</h2>
        <form method="post">
            <label>Full Name:</label>
            <input type="text" name="full_name" required>

            <label>Department:</label>
            <input type="text" name="department" required>

            <label>Role:</label>
            <input type="text" name="role" required>

            <label>Employment Type:</label>
            <select name="employment_type" onchange="toggleFields()">
                <option value="Permanent">Permanent</option>
                <option value="Locum">Locum</option>
            </select>

            <div id="salary-section" style="display:none;">
                <label>Basic Salary (KES):</label>
                <input type="number" name="basic_salary" step="0.01">

                <label>Allowances:</label>
                <div id="allowance-fields"></div>
                <button type="button" class="add-allowance" onclick="addAllowanceField()">+ Add Allowance</button>

                <label>PAYE:</label><input type="number" name="paye" step="0.01">
                <label>NHIF:</label><input type="number" name="nhif" step="0.01">
                <label>NSSF:</label><input type="number" name="nssf" step="0.01">
                <label>Other Deductions:</label><input type="number" name="other_deductions" step="0.01">
            </div>

            <div id="locum-section" style="display:none;">
                <label>Rate per Hour (KES):</label>
                <input type="number" name="hourly_rate" step="0.01">
            </div>

            <label>Date Hired:</label>
            <input type="date" name="date_hired" required>

            <button type="submit">Save Staff</button>
        </form>
    </div>

    <div class="staff-section">
        <h2>Permanent Staff</h2>
        <table>
            <tr>
                <th>ID</th><th>Name</th><th>Dept</th><th>Role</th><th>Net Pay</th><th>Actions</th>
            </tr>
            <?php
            if ($permanent && $permanent->num_rows > 0) {
                while ($row = $permanent->fetch_assoc()) {
                    $allowances = json_decode($row['allowances'], true) ?: [];
                    $allow_total = 0;
                    foreach ($allowances as $a) $allow_total += (float)$a['amount'];
                    $net = (float)$row['basic_salary'] + $allow_total - ((float)$row['paye'] + (float)$row['nhif'] + (float)$row['nssf'] + (float)$row['other_deductions']);
                    echo "<tr>
                            <td>{$row['staff_id']}</td>
                            <td>{$row['full_name']}</td>
                            <td>{$row['department']}</td>
                            <td>{$row['role']}</td>
                            <td>" . number_format($net, 2) . "</td>
                            <td class='actions'>
                                <a href='view_staff.php?id={$row['staff_id']}'>View</a>
                                <a href='edit_staff.php?id={$row['staff_id']}'>Edit</a>
                                <a href='staff_portal.php?delete={$row['staff_id']}' onclick=\"return confirm('Delete this staff?')\">Delete</a>
                            </td>
                        </tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No permanent staff found.</td></tr>";
            }
            ?>
        </table>
    </div>

    <div class="staff-section">
        <h2>Locum Staff</h2>
        <table>
            <tr>
                <th>ID</th><th>Name</th><th>Dept</th><th>Role</th><th>Rate/Hour</th><th>Actions</th>
            </tr>
            <?php
            if ($locum && $locum->num_rows > 0) {
                while ($row = $locum->fetch_assoc()) {
                    echo "<tr>
                            <td>{$row['staff_id']}</td>
                            <td>{$row['full_name']}</td>
                            <td>{$row['department']}</td>
                            <td>{$row['role']}</td>
                            <td>" . number_format((float)$row['hourly_rate'], 2) . "</td>
                            <td class='actions'>
                                <a href='view_staff.php?id={$row['staff_id']}'>View</a>
                                <a href='edit_staff.php?id={$row['staff_id']}'>Edit</a>
                                <a href='staff_portal.php?delete={$row['staff_id']}' onclick=\"return confirm('Delete this staff?')\">Delete</a>
                            </td>
                        </tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No locum staff found.</td></tr>";
            }
            ?>
        </table>
    </div>

    <div style="text-align:center; margin:20px;">
        <a href="index2.html">← Back to Payroll Portal</a>
    </div>
</div>
</body>
</html>