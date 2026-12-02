<?php
require_once __DIR__ . '/../core/Database.php';

$db = Database::connect();
echo "Database connected!";