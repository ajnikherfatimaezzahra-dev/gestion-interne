<?php
require_once 'config/database.php';

$stmt = $pdo->query('SELECT id, code, name, price_ttc, ccis_part FROM financial_designations ORDER BY code');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Code</th><th>Nom</th><th>Prix TTC</th><th>Part CCIS HT</th></tr>";
foreach ($rows as $row) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['code']}</td>";
    echo "<td>{$row['name']}</td>";
    echo "<td>{$row['price_ttc']}</td>";
    echo "<td>{$row['ccis_part']}</td>";
    echo "</tr>";
}
echo "</table>";
?>
