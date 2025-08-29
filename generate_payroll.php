 <?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connect.php';

$current_month = date("Y-m");
$message = "";

// --- Download Payroll CSV ---
if (isset($_GET['download'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payroll_' . $current_month . '.csv"');
    $output = fopen("php://output", "w");
    fputcsv($output, ['Staff ID', 'Full Name', 'Month', 'Basic Salary', 'Allowances', 'Overtime', 'Specialist Pay', 'Locum Pay', 'Deductions', 'Net Salary']);

    $result = $conn->query("SELECT p.*, s.full_name FROM payroll p 
                            JOIN staff s ON p.staff_id = s.staff_id 
                            WHERE month = '$current_month'");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['staff_id'],
            $row['full_name'],
            $row['month'],
            $row['basic_salary'],
            $row['allowances'],
            $row['overtime_pay'],
            $row['specialist_pay'],
            $row['locum_pay'],
            $row['deductions'],
            $row['net_salary']
        ]);
    }
    fclose($output);
    exit;
}

// --- Step 1: Load staff list for form ---
$staff_list = $conn->query("SELECT staff_id, full_name, role, basic_salary, employment_type, hourly_rate 
                            FROM staff 
                            ORDER BY full_name");

// --- Step 2: Handle payroll form submission ---
if (isset($_POST['save_payroll'])) {
    foreach ($_POST['staff_id'] as $index => $staff_id) {
        $basic_salary = (float)$_POST['basic_salary'][$index];
        $allowances = (float)$_POST['allowances'][$index];
        $overtime_pay = (float)$_POST['overtime'][$index];
        $specialist_pay = (float)$_POST['specialist'][$index];
        $custom_deductions = (float)$_POST['deductions'][$index];
        $staff_type = $_POST['staff_type'][$index];

        $locum_rate = (float)$_POST['locum_rate'][$index];
        $locum_hours = (float)$_POST['locum_hours'][$index];
        $locum_pay = ($staff_type === "Locum") ? $locum_rate * $locum_hours : 0;

        $gross_salary = $basic_salary + $allowances + $overtime_pay + $specialist_pay + $locum_pay;

        // Statutory deductions (example based on Kenya 2025)
        if ($gross_salary <= 24000) {
            $paye = $gross_salary * 0.10;
        } elseif ($gross_salary <= 32333) {
            $paye = (24000 * 0.10) + (($gross_salary - 24000) * 0.25);
        } else {
            $paye = (24000 * 0.10) + ((32333 - 24000) * 0.25) + (($gross_salary - 32333) * 0.30);
        }
        $nssf = min(0.06 * $gross_salary, 2160);
        $nhif = 1200;
        $housing_levy = 0.015 * $gross_salary;
        $pension = 0.05 * $basic_salary;

        $total_deductions = $paye + $nssf + $nhif + $housing_levy + $pension + $custom_deductions;
        $net_salary = $gross_salary - $total_deductions;

        // Save payroll record
        $stmt = $conn->prepare("INSERT INTO payroll 
            (staff_id, month, basic_salary, allowances, overtime_pay, specialist_pay, locum_pay, deductions, net_salary, processed_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("isddddddd", $staff_id, $current_month, $basic_salary, $allowances, $overtime_pay, $specialist_pay, $locum_pay, $total_deductions, $net_salary);
        $stmt->execute();
        $payroll_id = $stmt->insert_id;
        $stmt->close();

        // Save deduction breakdown
        $items = [
            ["PAYE", $paye],
            ["NSSF", $nssf],
            ["NHIF", $nhif],
            ["Housing Levy", $housing_levy],
            ["Pension", $pension],
            ["Custom Deductions", $custom_deductions]
        ];
        $insert_breakdown = $conn->prepare("INSERT INTO payroll_breakdown (payroll_id, type, amount) VALUES (?, ?, ?)");
        foreach ($items as $item) {
            $insert_breakdown->bind_param("isd", $payroll_id, $item[0], $item[1]);
            $insert_breakdown->execute();
        }
        $insert_breakdown->close();
    }

    $message = "✅ Payroll saved successfully for $current_month.";
}

// --- Step 3: Delete payroll record ---
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $conn->query("DELETE FROM payroll_breakdown WHERE payroll_id = $delete_id");
    $conn->query("DELETE FROM payroll WHERE payroll_id = $delete_id");
    header("Location: generate_payroll.php");
    exit;
}

// --- Step 4: Load existing payroll ---
$existing_payroll = $conn->query("SELECT p.*, s.full_name 
                                  FROM payroll p 
                                  JOIN staff s ON p.staff_id=s.staff_id 
                                  WHERE p.month='$current_month'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Generate Payroll</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f5f7fa; }
        header { background:#006699; color:white; padding:15px; text-align:center; }
        .container { max-width: 95%; background:white; margin: 20px auto; padding:20px; box-shadow:0 4px 8px rgba(0,0,0,0.1); border-radius:8px; }
        h2 { text-align:center; }
        table { width:100%; border-collapse: collapse; margin-top:20px; }
        table th, table td { border:1px solid #ddd; padding:8px; text-align:center; }
        table th { background:#006699; color:white; }
        input[type="number"] { width:90px; }
        button, a.btn { padding:6px 12px; background:#006699; color:white; text-decoration:none; border:none; border-radius:4px; }
        button:hover, a.btn:hover { background:#004d66; }
        .message { text-align:center; color:green; font-size:18px; margin-top:10px; }
        .actions { text-align:center; margin:20px 0; }
    </style>
</head>
<body>

<header>
    <h1>Neema Hospital Payroll</h1>
</header>

<div class="container">
    <h2>Payroll for <?php echo $current_month; ?></h2>

    <?php if ($message) echo "<p class='message'>$message</p>"; ?>

    <!-- Action Buttons -->
    <div class="actions">
        <a href="?download=1" class="btn">Download Payroll (CSV)</a>
        <a href="view_payroll.php" class="btn">View Payroll</a>
        <a href="index.php" class="btn">Back to Home</a>
    </div>

    <form method="post">
        <table>
            <tr>
                <th>Name</th>
                <th>Role</th>
                <th>Basic Salary</th>
                <th>Allowances</th>
                <th>Overtime</th>
                <th>Specialist Pay</th>
                <th>Locum Rate</th>
                <th>Locum Hours</th>
                <th>Custom Deductions</th>
            </tr>
            <?php while ($row = $staff_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['role']); ?></td>
                    <td>
                        <input type="hidden" name="staff_id[]" value="<?php echo $row['staff_id']; ?>">
                        <input type="hidden" name="staff_type[]" value="<?php echo $row['employment_type']; ?>">
                        <input type="number" name="basic_salary[]" value="<?php echo $row['basic_salary']; ?>" readonly>
                    </td>
                    <td><input type="number" name="allowances[]" step="0.01" value="0"></td>
                    <td><input type="number" name="overtime[]" step="0.01" value="0"></td>
                    <td><input type="number" name="specialist[]" step="0.01" value="0"></td>
                    <td>
                        <?php if ($row['employment_type'] === "Locum"): ?>
                            <input type="number" name="locum_rate[]" step="0.01" value="<?php echo $row['hourly_rate']; ?>">
                        <?php else: ?>
                            <input type="number" name="locum_rate[]" value="0" readonly>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row['employment_type'] === "Locum"): ?>
                            <input type="number" name="locum_hours[]" step="0.01" value="0">
                        <?php else: ?>
                            <input type="number" name="locum_hours[]" value="0" readonly>
                        <?php endif; ?>
                    </td>
                    <td><input type="number" name="deductions[]" step="0.01" value="0"></td>
                </tr>
            <?php endwhile; ?>
        </table>
        <div style="text-align:center; margin-top:20px;">
            <button type="submit" name="save_payroll">Save Payroll</button>
        </div>
    </form>

    <h3>Existing Payroll for <?php echo $current_month; ?></h3>
    <table>
        <tr>
            <th>Name</th><th>Net Salary</th><th>Action</th>
        </tr>
        <?php while ($p = $existing_payroll->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                <td><?php echo number_format($p['net_salary'], 2); ?></td>
                <td>
                    <a href="?delete=<?php echo $p['payroll_id']; ?>" class="btn" onclick="return confirm('Delete this payroll?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>