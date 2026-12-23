<?php
[, $name, $password] = $argv;
$c = mysqli_connect('localhost', 'root', '', 'supro');
$c->query("ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL");
$hash = password_hash($password, PASSWORD_DEFAULT);
$s = $c->prepare("UPDATE users SET password = ? WHERE name = ?");
$s->bind_param('ss', $hash, $name);
$s->execute();
echo $s->affected_rows . " account updated\n";