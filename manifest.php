
<?php

header('Content-Type: application/manifest+json; charset=utf-8');

echo file_get_contents(__DIR__ . '/manifest.json');
