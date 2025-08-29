 <?php
include 'db_connect.php';

// Handle adding a new session
if (isset($_POST['add_session'])) {
    $specialist_id = $_POST['specialist_id'];
    $session_date = $_POST['session_date'];
    $session_rate = $_POST['session_rate'];
    $patient_name = $_POST['patient_name'];
    $procedure_done = $_POST['procedure_done'];

    $stmt = $conn->prepare("
        INSERT INTO specialist_sessions 
        (specialist_id, patient_name, procedure_done, session_date, session_rate) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("isssd", $specialist_id, $patient_name, $procedure_done, $session_date, $session_rate);
    $stmt->execute();
    $stmt->close();
    header("Location: specialist_sessions.php");
    exit;
}

// Handle deletion
if (isset($_GET['delete_session'])) {
    $id = $_GET['delete_session'];
    $conn->query("DELETE FROM specialist_sessions WHERE session_id=$id");
    header("Location: specialist_sessions.php");
    exit;
}

// Handle file upload for patient session
if (isset($_POST['upload_file']) && isset($_POST['session_id'])) {
    $session_id = $_POST['session_id'];
    if(isset($_FILES['patient_file']) && $_FILES['patient_file']['error']==0){
        $target_dir = "uploads/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = basename($_FILES["patient_file"]["name"]);
        $target_file = $target_dir . time() . "_" . $file_name;
        if(move_uploaded_file($_FILES["patient_file"]["tmp_name"], $target_file)){
            $conn->query("UPDATE specialist_sessions SET uploaded_file='$target_file' WHERE session_id=$session_id");
        }
    }
}

// Fetch specialists for dropdown
$spec_result = $conn->query("SELECT * FROM specialists ORDER BY full_name ASC");

// Fetch all individual sessions
$sessions_res = $conn->query("
    SELECT ss.session_id, s.full_name, s.specialist_type, ss.patient_name, ss.procedure_done, ss.session_date, ss.session_rate, ss.uploaded_file
    FROM specialist_sessions ss
    JOIN specialists s ON ss.specialist_id = s.specialist_id
    ORDER BY ss.session_date DESC
");

// Fetch patients for dropdown
$patient_result = $conn->query("SELECT DISTINCT patient_name FROM specialist_sessions ORDER BY patient_name ASC");

// Handle viewing patient details
$selected_patient = '';
$patient_sessions = [];
if (isset($_POST['view_patient']) && !empty($_POST['patient_name'])) {
    $selected_patient = $_POST['patient_name'];
    $stmt = $conn->prepare("
        SELECT ss.*, s.full_name, s.specialist_type 
        FROM specialist_sessions ss 
        JOIN specialists s ON ss.specialist_id = s.specialist_id 
        WHERE ss.patient_name=? 
        ORDER BY ss.session_date DESC
    ");
    $stmt->bind_param("s", $selected_patient);
    $stmt->execute();
    $patient_sessions = $stmt->get_result();
    $stmt->close();
}

// Handle generating payroll
$generate_payroll = isset($_POST['generate_payroll']);
if ($generate_payroll) {
    $summary_res = $conn->query("
        SELECT 
            s.specialist_id,
            s.full_name, 
            s.specialist_type, 
            MIN(ss.session_date) AS start_date,
            MAX(ss.session_date) AS end_date,
            SUM(ss.session_rate) AS gross_amount
        FROM specialist_sessions ss
        JOIN specialists s ON ss.specialist_id = s.specialist_id
        GROUP BY ss.specialist_id
        ORDER BY s.full_name ASC
    ");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Specialist Sessions Portal</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background:#f4f6f9; }
        h2, h3 { color: #006699; }
        table { border-collapse: collapse; width: 100%; background:white; border-radius:8px; overflow:hidden; box-shadow:0 4px 8px rgba(0,0,0,0.05); margin-top:20px; }
        th, td { padding:12px; text-align:center; border-bottom:1px solid #ddd; }
        th { background:#006699; color:white; }
        form { background:white; padding:20px; border-radius:8px; box-shadow:0 4px 8px rgba(0,0,0,0.1); margin-top:20px; display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
        input, select { padding:6px 10px; border-radius:4px; border:1px solid #ccc; }
        button, .btn { padding:8px 14px; background:#006699; color:white; border:none; border-radius:4px; cursor:pointer; text-decoration:none; transition:0.2s; }
        button:hover, .btn:hover { background:#004d66; }
        .actions a { margin: 0 5px; }
        .section { margin-bottom:40px; }
    </style>
</head>
<body>

<div class="section">
    <h2>Add Specialist Session</h2>
    <form method="POST" enctype="multipart/form-data">
        <select name="specialist_id" required>
            <option value="">--Choose Specialist--</option>
            <?php while($r = $spec_result->fetch_assoc()) {
                echo "<option value='{$r['specialist_id']}'>{$r['full_name']} ({$r['specialist_type']})</option>";
            } ?>
        </select>
        <input type="text" name="patient_name" placeholder="Patient Name" required>
        <input type="text" name="procedure_done" placeholder="Procedure Done" required>
        <input type="date" name="session_date" required>
        <input type="number" name="session_rate" step="0.01" placeholder="Rate" required>
        <button type="submit" name="add_session">Add Session</button>
    </form>
</div>

<div class="section">
    <h2>All Individual Specialist Sessions</h2>
    <table>
        <tr>
            <th>Specialist</th>
            <th>Type</th>
            <th>Patient</th>
            <th>Procedure</th>
            <th>Date</th>
            <th>Rate</th>
            <th>Uploaded File</th>
            <th>Actions</th>
        </tr>
        <?php while($s = $sessions_res->fetch_assoc()) { ?>
            <tr>
                <td><?php echo $s['full_name']; ?></td>
                <td><?php echo $s['specialist_type']; ?></td>
                <td><?php echo $s['patient_name']; ?></td>
                <td><?php echo $s['procedure_done']; ?></td>
                <td><?php echo date("d-m-Y", strtotime($s['session_date'])); ?></td>
                <td><?php echo number_format($s['session_rate'],2); ?></td>
                <td>
                    <?php if(!empty($s['uploaded_file'])) { 
                        echo "<a href='{$s['uploaded_file']}' target='_blank'>View</a>";
                    } ?>
                </td>
                <td class="actions">
                    <a href="edit_session.php?id=<?php echo $s['session_id']; ?>" class="btn">Edit</a>
                    <a href="?delete_session=<?php echo $s['session_id']; ?>" class="btn" onclick="return confirm('Delete this session?');">Delete</a>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<!-- Patient Details Section -->
<div class="section">
    <h2>View Patient Details</h2>
    <form method="POST">
        <select name="patient_name" required>
            <option value="">--Select Patient--</option>
            <?php while($p = $patient_result->fetch_assoc()) {
                $selected = ($p['patient_name']==$selected_patient) ? "selected" : "";
                echo "<option value='{$p['patient_name']}' $selected>{$p['patient_name']}</option>";
            } ?>
        </select>
        <button type="submit" name="view_patient">View Patient</button>
    </form>

    <?php if(!empty($selected_patient)) { ?>
        <h3>Sessions for <?php echo htmlspecialchars($selected_patient); ?></h3>
        <table>
            <tr>
                <th>Specialist</th>
                <th>Type</th>
                <th>Procedure</th>
                <th>Date</th>
                <th>Rate</th>
                <th>Uploaded File</th>
                <th>Upload New File</th>
            </tr>
            <?php while($s = $patient_sessions->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $s['full_name']; ?></td>
                    <td><?php echo $s['specialist_type']; ?></td>
                    <td><?php echo $s['procedure_done']; ?></td>
                    <td><?php echo date("d-m-Y", strtotime($s['session_date'])); ?></td>
                    <td><?php echo number_format($s['session_rate'],2); ?></td>
                    <td>
                        <?php if(!empty($s['uploaded_file'])) { 
                            echo "<a href='{$s['uploaded_file']}' target='_blank'>View</a>";
                        } ?>
                    </td>
                    <td>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="file" name="patient_file" required>
                            <input type="hidden" name="session_id" value="<?php echo $s['session_id']; ?>">
                            <button type="submit" name="upload_file">Upload</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</div>

<div class="section">
    <form method="POST">
        <button type="submit" name="generate_payroll">Generate Payroll Portal</button>
    </form>
</div>

<?php if($generate_payroll) { ?>
    <div class="section">
        <h2>Specialist Payroll Portal</h2>
        <table>
            <tr>
                <th>Specialist</th>
                <th>Sessions From</th>
                <th>Sessions To</th>
                <th>Gross Amount</th>
                <th>Withholding Tax (5%)</th>
                <th>Net Amount</th>
            </tr>
            <?php while($row = $summary_res->fetch_assoc()) {
                $tax = $row['gross_amount']*0.05;
                $net = $row['gross_amount']-$tax;
                echo "<tr>
                    <td>{$row['full_name']} ({$row['specialist_type']})</td>
                    <td>".date("d-m-Y", strtotime($row['start_date']))."</td>
                    <td>".date("d-m-Y", strtotime($row['end_date']))."</td>
                    <td>".number_format($row['gross_amount'],2)."</td>
                    <td>".number_format($tax,2)."</td>
                    <td>".number_format($net,2)."</td>
                </tr>";
            } ?>
        </table>
    </div>
<?php } ?>

</body>
</html>