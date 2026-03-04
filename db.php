<?php
$conn = mysqli_connect("localhost", "root", "root", "astraal_lxp");

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
?>