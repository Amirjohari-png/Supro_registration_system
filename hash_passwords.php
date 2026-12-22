<?php
// Run ONCE after backing up:  php hash_passwords.php
$conn = mysqli_connect('localhost', 'root', '', 'supro');
foreach (['users', 'admins'] as $t) {
    $conn->query("ALTER TABLE $t MODIFY password VARCHAR(255) NOT NULL");
    $n = 0;
    $st = $conn->prepare("UPDATE $t SET password = ? WHERE id = ?");
    foreach ($conn->query("SELECT id, password FROM $t")->fetch_all(MYSQLI_ASSOC) as $r) {
        if (password_get_info($r['password'])['algoName'] !== 'unknown') continue;
        $h = password_hash($r['password'], PASSWORD_DEFAULT);
        $st->bind_param('si', $h, $r['id']);
        $st->execute();
        $n++;
    }
    echo "$t: $n passwords hashed\n";
}
