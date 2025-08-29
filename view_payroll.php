 <?php
// Include database connection
include 'db_connect.php';

// Fetch staff for dropdown
$staff_sql = "SELECT staff_id, full_name FROM staff ORDER BY full_name ASC";
$staff_result = $conn->query($staff_sql);

// Initialize variables
$payrolls = [];
$breakdowns = [];
$selected_staff = "";
$selected_month = "";

// --- Handle CSV download ---
if (isset($_GET['download']) && isset($_GET['month']) && isset($_GET['staff_id'])) {
    $selected_staff = $_GET['staff_id'];
    $selected_month = $_GET['month'];

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payroll_' . $selected_month . '.csv"');
    $output = fopen("php://output", "w");

    fputcsv($output, ['Staff ID', 'Full Name', 'Month', 'Basic Salary', 'Overtime', 'Specialist Pay', 'Total Deductions', 'Net Salary', 'Processed At']);

    if ($selected_staff == "all") {
        $sql = "SELECT p.*, s.full_name FROM payroll p JOIN staff s ON p.staff_id = s.staff_id WHERE p.month = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $selected_month);
        $stmt->execute();
        $results = $stmt->get_result();
        while ($row = $results->fetch_assoc()) {
            fputcsv($output, [
                $row['staff_id'],
                $row['full_name'],
                $row['month'],
                $row['basic_salary'],
                $row['overtime_pay'],
                $row['specialist_pay'],
                $row['deductions'],
                $row['net_salary'],
                $row['processed_at']
            ]);
        }
        $stmt->close();
    } else {
        $sql = "SELECT p.*, s.full_name FROM payroll p JOIN staff s ON p.staff_id = s.staff_id WHERE p.staff_id = ? AND p.month = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $selected_staff, $selected_month);
        $stmt->execute();
        $results = $stmt->get_result();
        while ($row = $results->fetch_assoc()) {
            fputcsv($output, [
                $row['staff_id'],
                $row['full_name'],
                $row['month'],
                $row['basic_salary'],
                $row['overtime_pay'],
                $row['specialist_pay'],
                $row['deductions'],
                $row['net_salary'],
                $row['processed_at']
            ]);
        }
        $stmt->close();
    }

    fclose($output);
    exit;
}

// If form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $selected_staff = $_POST['staff_id'];
    $selected_month = $_POST['month'];

    if ($selected_staff == "all") {
        $sql = "SELECT p.*, s.full_name 
                FROM payroll p 
                JOIN staff s ON p.staff_id = s.staff_id
                WHERE p.month = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $selected_month);
        $stmt->execute();
        $payrolls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $sql = "SELECT p.*, s.full_name 
                FROM payroll p 
                JOIN staff s ON p.staff_id = s.staff_id
                WHERE p.staff_id = ? AND p.month = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $selected_staff, $selected_month);
        $stmt->execute();
        $payrolls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (!empty($payrolls)) {
            $payroll_id = $payrolls[0]['payroll_id'];
            $sql = "SELECT * FROM payroll_breakdown WHERE payroll_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $payroll_id);
            $stmt->execute();
            $breakdowns = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Payroll - Neema Payroll</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 20px; background: #f4f6f9; }
        h2 { color: #006699; margin-bottom: 20px; }
        form { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); margin-bottom: 20px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        form label { margin-right: 10px; font-weight: bold; }
        form select, form input[type="month"] { padding: 6px 10px; border-radius: 4px; border: 1px solid #ccc; }
        button, .btn { padding: 8px 14px; background:#006699; color:white; text-decoration:none; border:none; border-radius:4px; cursor:pointer; transition: 0.2s; }
        button:hover, .btn:hover { background:#004d66; }
        table { border-collapse: collapse; width: 100%; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 8px rgba(0,0,0,0.05); }
        th, td { padding: 12px; text-align: center; border-bottom: 1px solid #ddd; }
        th { background: #006699; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:hover { background: #f1f1f1; }
        h3, h4 { margin-top: 30px; color: #006699; }
        p { font-size: 16px; }
    </style>
</head>
<body>
    <h2>View Payroll</h2>

    <form method="POST">
        <label for="staff_id">Select Staff:</label>
        <select name="staff_id" required>
            <option value="">--Choose--</option>
            <option value="all" <?php if ($selected_staff=="all") echo "selected"; ?>>All Staff</option>
            <?php 
            $staff_result->data_seek(0); 
            while ($row = $staff_result->fetch_assoc()) { ?>
                <option value="<?php echo $row['staff_id']; ?>" 
                    <?php if ($selected_staff == $row['staff_id']) echo "selected"; ?>>
                    <?php echo $row['full_name']; ?>
                </option>
            <?php } ?>
        </select>

        <label for="month">Month:</label>
        <input type="month" name="month" value="<?php echo $selected_month; ?>" required>

        <button type="submit">View Payroll</button>
        <a href="index2.html" class="btn">Back to Home</a>
        <?php if (!empty($payrolls)) { ?>
            <a href="?download=1&staff_id=<?php echo $selected_staff; ?>&month=<?php echo $selected_month; ?>" class="btn">Download Payroll (CSV)</a>
        <?php } ?>
    </form>

    <?php if (!empty($payrolls)) { ?>
        <?php if ($selected_staff == "all") { ?>
            <h3>Payroll for All Staff (<?php echo $selected_month; ?>)</h3>
            <table>
                <tr>
                    <th>Staff</th>
                    <th>Basic Salary</th>
                    <th>Overtime Pay</th>
                    <th>Specialist Pay</th>
                    <th>Total Deductions</th>
                    <th>Net Salary</th>
                    <th>Processed At</th>
                </tr>
                <?php foreach ($payrolls as $p) { ?>
                    <tr>
                        <td><?php echo $p['full_name']; ?></td>
                        <td><?php echo number_format($p['basic_salary']); ?></td>
                        <td><?php echo number_format($p['overtime_pay']); ?></td>
                        <td><?php echo number_format($p['specialist_pay']); ?></td>
                        <td><?php echo number_format($p['deductions']); ?></td>
                        <td><strong><?php echo number_format($p['net_salary']); ?></strong></td>
                        <td><?php echo $p['processed_at']; ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <h3>Payroll for <?php echo $payrolls[0]['full_name']; ?> (<?php echo $selected_month; ?>)</h3>
            <table>
                <tr><th>Basic Salary</th><td><?php echo number_format($payrolls[0]['basic_salary']); ?></td></tr>
                <tr><th>Overtime Pay</th><td><?php echo number_format($payrolls[0]['overtime_pay']); ?></td></tr>
                <tr><th>Specialist Pay</th><td><?php echo number_format($payrolls[0]['specialist_pay']); ?></td></tr>
                <tr><th>Total Deductions</th><td><?php echo number_format($payrolls[0]['deductions']); ?></td></tr>
                <tr><th>Net Salary</th><td><strong><?php echo number_format($payrolls[0]['net_salary']); ?></strong></td></tr>
                <tr><th>Processed At</th><td><?php echo $payrolls[0]['processed_at']; ?></td></tr>
            </table>

            <h4>Deduction Breakdown</h4>
            <table>
                <tr>
                    <th>Type</th>
                    <th>Amount</th>
                </tr>
                <?php if (!empty($breakdowns)) { 
                    foreach ($breakdowns as $b) { ?>
                        <tr>
                            <td><?php echo $b['type']; ?></td>
                            <td><?php echo number_format($b['amount']); ?></td>
                        </tr>
                    <?php } 
                } else { ?>
                    <tr><td colspan="2" style="text-align:center;">No breakdown available</td></tr>
                <?php } ?>
            </table>
        <?php } ?>
    <?php } elseif ($_SERVER['REQUEST_METHOD'] == 'POST') { ?>
        <p style="color:red;">No payroll found for that selection.</p>
    <?php } ?>
</body>
</html>