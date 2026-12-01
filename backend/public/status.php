<?php

header('Content-Type: application/json; charset=UTF-8');

echo json_encode([
    'status' => 'ok',
    'service' => 'winvo',
    'timestamp' => gmdate('c'),
]);
