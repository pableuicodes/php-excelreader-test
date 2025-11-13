<?php
require_once __DIR__ . '\simplexlsx.php';

if (class_exists('SimpleXLSX')) {
    echo "SimpleXLSX loaded successfully!";
} else {
    echo "Failed to load SimpleXLSX.";
}
