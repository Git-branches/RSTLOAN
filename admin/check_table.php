<?php
require_once "../config/db_connect.php";

// Check employee_loans table structure
$result = $conn->query("DESCRIBE employee_loans");
echo "<h2>Employee Loans Table Structure</h2>";
echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check if there are any records
$result = $conn->query("SELECT COUNT(*) as count FROM employee_loans");
$row = $result->fetch_assoc();
echo "<h2>Total Records: " . $row['count'] . "</h2>";

// Show sample records if any
if ($row['count'] > 0) {
    $result = $conn->query("SELECT * FROM employee_loans LIMIT 5");
    echo "<h2>Sample Records</h2>";
    echo "<table border='1'>";
    echo "<tr>";
    while ($field = $result->fetch_field()) {
        echo "<th>" . $field->name . "</th>";
    }
    echo "</tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . $value . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}
?>