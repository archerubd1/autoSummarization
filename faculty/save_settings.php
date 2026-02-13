<?php
include("../config/db.php");

$course_id = $_POST['course_id'];
$enabled = isset($_POST['enabled']) ? 1 : 0;
$revision = isset($_POST['allow_revision_mode']) ? 1 : 0;

$stmt = $conn->prepare("
REPLACE INTO summarization_settings
VALUES (?, ?, ?, NOW())
");

$stmt->bind_param("iii", $course_id, $enabled, $revision);
$stmt->execute();

echo "Settings Saved";
?>
