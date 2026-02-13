<?php
$unit_id = $_GET['unit_id'];
$type = $_GET['type'] ?? 'short';

exec("python3 /home/username/python/summarizer.py $unit_id $type");

header("Location: view_content.php?unit_id=$unit_id");
?>
