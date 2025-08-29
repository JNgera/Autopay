 <?php
include 'db_connect.php';

// Get the specialist ID from query parameter
if (!isset($_GET['id'])) {
    header("Location: specialist_portal.php");
    exit;
}
$specialist_id = $_GET['id'];

// Fetch current specialist data
$stmt = $conn->prepare("SELECT * FROM specialists WHERE specialist_id = ?");
$stmt->bind_param("i", $specialist_id);
$stmt->execute();
$result = $stmt->get_result();
$specialist = $result->fetch_assoc();
$stmt->close();

if (!$specialist) {
    header("Location: specialist_portal.php");
    exit;
}

// Handle form submission
if (isset($_POST['update_specialist'])) {
    $full_name = $_POST['full_name'];
    $specialist_type = $_POST['specialist_type'];

    $stmt = $conn->prepare("UPDATE specialists SET full_name = ?, specialist_type = ? WHERE specialist_id = ?");
    $stmt->bind_param("ssi", $full_name, $specialist_type, $specialist_id);
    $stmt->execute();
    $stmt->close();

    header("Location: specialist_portal.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Specialist</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; background: #f4f6f9; }
        header { background: #006699; color: white; padding: 15px; text-align: center; }
        h2 { color: #006699; margin-top: 20px; text-align: center; }
        .container { max-width: 500px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 6px 15px rgba(0,0,0,0.1); }
        form { display: flex; flex-direction: column; gap: 15px; }
        label { font-weight: bold; color: #333; }
        input, select { padding: 10px; border-radius: 6px; border: 1px solid #ccc; font-size: 14px; width: 100%; }
        button, .btn { padding: 10px 16px; background: #006699; color: white; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-weight: bold; transition: 0.2s; text-align: center; }
        button:hover, .btn:hover { background: #004d66; }
        .button-group { display: flex; justify-content: space-between; margin-top: 10px; }
    </style>
</head>
<body>
    <header>
        <h1>Edit Specialist</h1>
    </header>

    <div class="container">
        <form method="POST">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($specialist['full_name']); ?>" required>

            <label>Specialist Type</label>
            <select name="specialist_type" required>
                <option value="">--Select Type--</option>
                <option value="Consultant" <?php if($specialist['specialist_type']=='Consultant') echo 'selected'; ?>>Consultant</option>
                <option value="Surgeon" <?php if($specialist['specialist_type']=='Surgeon') echo 'selected'; ?>>Surgeon</option>
                <option value="Physician" <?php if($specialist['specialist_type']=='Physician') echo 'selected'; ?>>Physician</option>
                <option value="General" <?php if($specialist['specialist_type']=='General') echo 'selected'; ?>>General</option>
            </select>

            <div class="button-group">
                <button type="submit" name="update_specialist">Update</button>
                <a href="specialist_portal.php" class="btn">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>