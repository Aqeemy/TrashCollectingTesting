<?php
// Include after config.php on any page that requires a student to be logged in.
if (empty($_SESSION['student_id'])) {
    header('Location: login.php');
    exit;
}
