<?php
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $content = mysqli_real_escape_string($conn, $_POST['content_text']);

    if (empty($content)) {
        die("Content is required.");
    }

    // Simple Summary Logic
    $summary = substr($content, 0, 200);

    // Insert into content_units
    $sql = "INSERT INTO content_units (content_text) 
            VALUES ('$content')";

    if (!mysqli_query($conn, $sql)) {
        die("Insert Failed: " . mysqli_error($conn));
    }

    $unit_id = mysqli_insert_id($conn);

    // Insert into content_summaries
    $sql2 = "INSERT INTO content_summaries (unit_id, summary_text) 
             VALUES ('$unit_id', '$summary')";

    if (!mysqli_query($conn, $sql2)) {
        die("Summary Insert Failed: " . mysqli_error($conn));
    }

    header("Location: dashboard.php");
    exit();
}
?>