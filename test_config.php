<?php
// Simple test to see the actual error
try {
    include 'config.php';
    echo "Config loaded successfully!";
} catch (Error $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}
?>
