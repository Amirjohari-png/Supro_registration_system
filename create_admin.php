<?php
$password = $argv[1] ?? exit("Usage: php create_admin.php YourPassword\n");

$conn = mysqli_connect('localhost', 'root', '', 'supro');
$conn->query("ALTER TABLE admins MODIFY password VARCHAR(255) NOT NULL");
$hash = password_hash($password, PASSWORD_DEFAULT);

$found = $conn->query("SELECT id FROM admins WHERE name = 'admin'")->num_rows;
$sql = $found
    ? "UPDATE admins SET password = ? WHERE name = 'admin'"
    : "INSERT INTO admins (name, password) VALUES ('admin', ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $hash);
$stmt->execute();

echo "Admin is ready. Name: admin\n";