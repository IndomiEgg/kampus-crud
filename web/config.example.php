<?php
// Salin menjadi config.php lalu isi password. config.php TIDAK di-push ke GitHub.
// Pakai 127.0.0.1 (bukan "localhost") agar PHP memakai TCP port 3307, bukan socket.
return [
    'host' => '127.0.0.1',
    'port' => 3307,
    'name' => 'kampus_db',
    'user' => 'kampus_app',
    'pass' => 'GANTI_PASSWORD',
];
