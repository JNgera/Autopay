 <?php
include 'db_connect.php';

$sql = "SELECT s.specialist_id, s.full_name, SUM(ss.session_rate) as total_pay, SUM(ss.session_rate)*0.05 as tax, SUM(ss.session_rate)*0.95 as net_pay
        FROM specialists s
        LEFT JOIN specialist_sessions ss ON s.specialist_id = ss.specialist_id
        GROUP BY s.specialist_id ORDER BY s.full_name ASC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Specialist Payroll</title>
    <style>
        body { font-family: Arial, sans-serif; margin:20px; background:#f4f6f9; }
        table { border-collapse: collapse; width: 100%; background:white; border-radius:8px; overflow:hidden; box-shadow:0 4px 8px rgba(0,0,0,0.05); margin-top:20px;}
        th, td { padding:12px; text-align:center; border-bottom:1px solid #ddd; }
        th { background:#006699; color:white; }
        tr:nth-child(even) { background:#f9f9f9; }
        tr:hover { background:#f1f1f1; }
        h2 { color:#006699; }
    </style>
</head>
<body>
    <h2>Specialist Payroll Summary</h2>
    <table>
        <tr>
            <th>Specialist</th>
            <th>Total Pay</th>
            <th>Withholding Tax (5%)</th>
            <th>Net Pay</th>
        </tr>
        <?php while($row=$result->fetch_assoc()){ ?>
            <tr>
                <td><?php echo $row['full_name']; ?></td>
                <td><?php echo number_format($row['total_pay'],2); ?></td>
                <td><?php echo number_format($row['tax'],2); ?></td>
                <td><?php echo number_format($row['net_pay'],2); ?></td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>