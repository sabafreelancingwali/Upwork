<?php
require_once 'db.php';

if ($auth->logout()) {
    echo "<script>
        alert('You have been logged out successfully.');
        window.location.href = 'index.php';
    </script>";
} else {
    echo "<script>
        alert('Error logging out. Please try again.');
        window.location.href = 'index.php';
    </script>";
}
?>
