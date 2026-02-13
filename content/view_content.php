<?php
include("../config/db.php");

$unit_id = $_GET['unit_id'];

$content = $conn->query("
SELECT * FROM content_units WHERE unit_id=$unit_id
")->fetch_assoc();

$summary = $conn->query("
SELECT summary_text FROM content_summaries
WHERE unit_id=$unit_id AND summary_type='short'
")->fetch_assoc();
?>

<h2><?php echo htmlspecialchars($content['unit_title']); ?></h2>

<div>
    <a href="generate_summary.php?unit_id=<?php echo $unit_id; ?>&type=short">Short</a> |
    <a href="generate_summary.php?unit_id=<?php echo $unit_id; ?>&type=medium">Medium</a> |
    <a href="generate_summary.php?unit_id=<?php echo $unit_id; ?>&type=bullet_points">Bullet</a>
</div>

<h3>AI Summary</h3>
<div style="background:#f5f5f5;padding:15px;border-radius:6px;">
<?php echo nl2br(htmlspecialchars($summary['summary_text'] ?? "Generate summary first.")); ?>
</div>

<hr>

<h3>Original Content</h3>
<p><?php echo nl2br(htmlspecialchars($content['content_text'])); ?></p>
