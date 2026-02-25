<?php
$conn = mysqli_connect("localhost", "root", "root", "astraal_lxp");
mysqli_set_charset($conn, "utf8mb4"); 
$unit_id = 1; 
$msg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // FIX: Exact path based on your VS Code subfolder
    $py_script = "C:/Users/Hp/Downloads/autoSummarization/python/summarizer.py";
    
    if (isset($_POST['process_paste']) && !empty($_POST['pasted_text'])) {
        $txt = mysqli_real_escape_string($conn, $_POST['pasted_text']);
        mysqli_query($conn, "UPDATE content_units SET content_text='$txt' WHERE unit_id=$unit_id");
        
        // Changed 'py' to 'python' as requested
        $command = "python " . escapeshellarg($py_script) . " " . $unit_id . " 2>&1";
        $msg = "System: " . shell_exec($command);
    } 
    elseif (isset($_FILES['study_file']) && $_FILES['study_file']['error'] == 0) {
        $up_dir = "uploads/";
        if (!file_exists($up_dir)) mkdir($up_dir, 0777, true); 
        
        $target = $up_dir . basename($_FILES["study_file"]["name"]);
        if (move_uploaded_file($_FILES["study_file"]["tmp_name"], $target)) {
            $full_path = realpath($target);
            
            // Changed 'py' to 'python' and used escapeshellarg for path safety
            $command = "python " . escapeshellarg($py_script) . " " . $unit_id . " " . escapeshellarg($full_path) . " 2>&1";
            $msg = "System: " . shell_exec($command);
        }
    }
}

// Fetch display data
$short = mysqli_fetch_assoc(mysqli_query($conn, "SELECT summary_text FROM content_summaries WHERE unit_id=$unit_id AND summary_type='short'"));
$bullet = mysqli_fetch_assoc(mysqli_query($conn, "SELECT summary_text FROM content_summaries WHERE unit_id=$unit_id AND summary_type='bullet'"));
?>

<!DOCTYPE html>
<html>
<head>
    <title>AI Student Revision Tool</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 40px; }
        .card { max-width: 800px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .grid { display: flex; gap: 20px; margin: 20px 0; }
        .box { flex: 1; border: 1px solid #ddd; padding: 15px; border-radius: 8px; }
        .result { background: #eef6ff; padding: 20px; border-radius: 8px; border-left: 5px solid #007bff; margin-top: 20px; }
    </style>
</head>
<body>
<div class="card">
    <h2>🚀 AI Revision Tool</h2>
    <?php if($msg) echo "<div style='background:#d4edda; padding:10px; border-radius:5px;'>$msg</div>"; ?>

    <div class="grid">
        <div class="box">
            <h4>1. Paste Notes</h4>
            <form method="post">
                <textarea name="pasted_text" rows="4" style="width:100%"></textarea><br><br>
                <button type="submit" name="process_paste">Summarize Paste</button>
            </form>
        </div>
        <div class="box">
            <h4>2. Upload Document</h4>
            <form method="post" enctype="multipart/form-data">
                <input type="file" name="study_file" required><br><br>
                <button type="submit">Analyze File</button>
            </form>
        </div>
    </div>

    <?php if($short): ?>
        <div class="result">
            <h4>✨ Key Summary</h4>
            <p><?php echo $short['summary_text']; ?></p>
            <hr>
            <h4>📝 Revision Notes</h4>
            <div style="white-space: pre-wrap;"><?php echo $bullet['summary_text']; ?></div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>