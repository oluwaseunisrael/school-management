<?php
session_start();

$timeout = isset($_GET['timeout']) ? true : false;
session_unset();
session_destroy();

if ($timeout) {
    header("Location: ../index.php?timeout=1");
} else {
    header("Location: ../index.php");
}
exit();
?>