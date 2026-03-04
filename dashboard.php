<?php include("db.php"); ?>

<!DOCTYPE html>
<html>
<head>
    <title>Auto Summarization System</title>
</head>
<body>

<h2>Auto Summarization System</h2>

<form method="POST" action="process.php">

    <label>Content:</label><br>
    <textarea name="content_text" rows="10" cols="60" required></textarea><br><br>

    <button type="submit">Generate Summary</button>

</form>

<hr>

<h3>Saved Summaries</h3>

<?php
$sql = "SELECT cu.unit_id, cu.content_text, cs.summary_text
        FROM content_units cu
        LEFT JOIN content_summaries cs 
        ON cu.unit_id = cs.unit_id
        ORDER BY cu.unit_id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Query Failed: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($result)) {

    echo "<p><b>Original Content:</b><br>" . $row['content_text'] . "</p>";

    if ($row['summary_text']) {
        echo "<p><b>Summary:</b><br>" . $row['summary_text'] . "</p>";
    }

    echo "<hr>";
}
?>

</body>
</html>