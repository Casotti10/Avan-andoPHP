<?php

$caminhoBanco = __DIR__ . '/banco.sqlite';
$pdo = new PDO ('sqlite:banco.sqlite');

echo 'Conectei';