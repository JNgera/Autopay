 <?php
include 'db_connect.php';

// Get the session ID from query parameter
if (!isset($_GET['id'])) {
    header("Location: specialist_portal.php");
    exit;
}
$session_id = $_GET['id'];

// Fetch current session data
$stmt = $conn->prepare("
    SELECT ss.*, s.full_name, s.specialist_type
    FROM specialist_sessions ss
    JOIN specialists s ON ss.specialist_id = s.specialist_id
    WHERE ss.session_id = ?
");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$result = $stmt->get_result();
$session = $result->fetch_assoc();
$stmt->close();

if (!$session) {
    header("Location: specialist_portal.php");
    exit;
}

// Handle form submission
if (isset($_POST['update_session'])) {
    $specialist_id = $_POST['specialist_id'];
    $session_date = $_POST['session_date'];
    $session_rate = $_POST['session_rate'];
    $patient_name = $_POST['patient_name'];
    $procedure_done = $_POST['procedure_done'];

    $stmt = $conn->prepare("
        UPDATE specialist_sessions 
        SET specialist_id = ?, session_date = ?, session_rate = ?, patient_name = ?, procedure_done = ? 
        WHERE session_id = ?
    ");
    $stmt->bind_param("idsisi", $specialist_id, $session_date, $session_rate, $patient_name, $procedure_done, $session_id);
    $stmt->execute();
    $stmt->close();

    header("Location: specialist_portal.php");
    exit;
}

// Fetch specialists for dropdown
$spec_result = $conn->query("SELECT * FROM specialists ORDER BY full_name ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Specialist Session</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f9; }
        h2 { color: #006699; }
        form { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); display:flex; flex-direction:column; gap:10px; width: 450px; }
        input, select { padding:6px 10px; border-radius:4px; border:1px solid #ccc; }
        button, .btn { padding:8px 14px; background:#006699; color:white; border:none; border-radius:4px; cursor:pointer; text-decoration:none; width:120px; transition:0.2s; }
        button:hover, .btn:hover { background:#004d66; }
    </style>
</head>
<body>
    <h2>Edit Specialist Session</h2>
    <form method="POST">
        <label>Specialist:</label>
        <select name="specialist_id" required>
            <option value="">--Choose Specialist--</option>
            <?php while($r = $spec_result->fetch_assoc()) { 
                $selected = ($r['specialist_id'] == $session['specialist_id']) ? 'selected' : '';
                echo "<option value='{$r['specialist_id']}' $selected>{$r['full_name']} ({$r['specialist_type']})</option>";
            } ?>
        </select>

        <label>Session Date:</label>
        <input type="date" name="session_date" value="<?php echo $session['session_date']; ?>" required>

        <label>Session Rate:</label>
        <input type="number" name="session_rate" step="0.01" value="<?php echo $session['session_rate']; ?>" required>

        <label>Patient Name:</label>
        <input type="text" name="patient_name" value="<?php echo htmlspecialchars($session['patient_name']); ?>" required>

        <label>Procedure Done:</label>
        <input type="text" name="procedure_done" value="<?php echo htmlspecialchars($session['procedure_done']); ?>" required>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" name="update_session">Update</button>
            <a href="specialist_portal.php" class="btn">Cancel</a>
        </div>
    </form>
</body>
</html>