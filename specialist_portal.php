 <?php
include 'db_connect.php';

// Handle adding a new specialist
if (isset($_POST['add_specialist'])) {
    $full_name = $_POST['full_name'];
    $specialist_type = $_POST['specialist_type'];
    $stmt = $conn->prepare("INSERT INTO specialists (full_name, specialist_type) VALUES (?, ?)");
    $stmt->bind_param("ss", $full_name, $specialist_type);
    $stmt->execute();
    $stmt->close();
    header("Location: specialist_portal.php");
    exit;
}

// Handle deletion
if (isset($_GET['delete_spec'])) {
    $id = $_GET['delete_spec'];
    $conn->query("DELETE FROM specialists WHERE specialist_id=$id");
    header("Location: specialist_portal.php");
    exit;
}

// Fetch specialists
$spec_result = $conn->query("SELECT * FROM specialists ORDER BY full_name ASC");

// Monthly payroll calculation
$month = date('Y-m');
$payroll_res = $conn->query("
    SELECT s.full_name, s.specialist_type, SUM(ss.session_rate) as total_pay
    FROM specialist_sessions ss
    JOIN specialists s ON ss.specialist_id = s.specialist_id
    WHERE DATE_FORMAT(ss.session_date,'%Y-%m')='$month'
    GROUP BY ss.specialist_id
");

// Handle CSV download
if (isset($_GET['download_payroll'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="specialist_payroll_'.date('Y-m').'.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Specialist', 'Type', 'Total Pay', 'Withholding Tax (5%)', 'Net Pay']);

    $pay_res = $conn->query("
        SELECT s.full_name, s.specialist_type, SUM(ss.session_rate) as total_pay
        FROM specialist_sessions ss
        JOIN specialists s ON ss.specialist_id = s.specialist_id
        WHERE DATE_FORMAT(ss.session_date,'%Y-%m')='$month'
        GROUP BY ss.specialist_id
    ");

    while ($row = $pay_res->fetch_assoc()) {
        $tax = $row['total_pay'] * 0.05;
        $net = $row['total_pay'] - $tax;
        fputcsv($output, [$row['full_name'], $row['specialist_type'], number_format($row['total_pay'],2), number_format($tax,2), number_format($net,2)]);
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Specialist Portal</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background:#f4f6f9; line-height:1.6; }
        h2 { color: #006699; margin-top:40px; }
        table { border-collapse: collapse; width: 100%; background:white; border-radius:8px; overflow:hidden; box-shadow:0 4px 8px rgba(0,0,0,0.05); margin-top:10px; }
        th, td { padding:12px; text-align:center; border-bottom:1px solid #ddd; }
        th { background:#006699; color:white; }
        form { background:white; padding:20px; border-radius:8px; box-shadow:0 4px 8px rgba(0,0,0,0.1); margin-top:20px; display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
        input, select { padding:6px 10px; border-radius:4px; border:1px solid #ccc; }
        button, .btn { padding:8px 14px; background:#006699; color:white; border:none; border-radius:4px; cursor:pointer; text-decoration:none; transition:0.2s; }
        button:hover, .btn:hover { background:#004d66; }
        .actions a { margin: 0 5px; }
        .section { margin-bottom:50px; }
    </style>
</head>
<body>

    <div class="section">
        <h2>Add Specialist</h2>
        <form method="POST">
            <input type="text" name="full_name" placeholder="Specialist Full Name" required>
            <select name="specialist_type" required>
                <option value="">--Select Type--</option>
                <option value="Consultant">Consultant</option>
                <option value="Surgeon">Surgeon</option>
                <option value="Physician">Physician</option>
                <option value="General">General</option>
            </select>
            <button type="submit" name="add_specialist">Add Specialist</button>
        </form>
    </div>

    <div class="section">
        <h2>All Specialists</h2>
        <table>
            <tr><th>Full Name</th><th>Type</th><th>Actions</th></tr>
            <?php while($row = $spec_result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $row['full_name']; ?></td>
                    <td><?php echo $row['specialist_type']; ?></td>
                    <td class="actions">
                        <a href="edit_specialist.php?id=<?php echo $row['specialist_id']; ?>" class="btn">Edit</a>
                        <a href="?delete_spec=<?php echo $row['specialist_id']; ?>" class="btn" onclick="return confirm('Delete this specialist?');">Delete</a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div class="section">
        <h2>Specialist Sessions</h2>
        <a href="specialist_sessions.php" class="btn">Go to Specialist Sessions</a>
    </div>

    <div class="section">
        <h2>Monthly Payroll for <?php echo date('F Y'); ?></h2>
        <a href="?download_payroll=1" class="btn" style="margin-bottom:10px;">Download Payroll (CSV)</a>
        <table>
            <tr><th>Specialist</th><th>Type</th><th>Total Pay</th><th>Withholding Tax (5%)</th><th>Net Pay</th></tr>
            <?php
            while($pay = $payroll_res->fetch_assoc()){
                $tax = $pay['total_pay'] * 0.05;
                $net = $pay['total_pay'] - $tax;
                echo "<tr>
                        <td>{$pay['full_name']}</td>
                        <td>{$pay['specialist_type']}</td>
                        <td>".number_format($pay['total_pay'],2)."</td>
                        <td>".number_format($tax,2)."</td>
                        <td>".number_format($net,2)."</td>
                      </tr>";
            }
            ?>
        </table>
    </div>

</body>
</html>