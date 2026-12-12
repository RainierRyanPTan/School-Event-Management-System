<?php

require_once __DIR__ . '/../config/auth-guard.php';
requireRole('student');
// Redirect visitors to the Student Events page.

header('Location: events.php');
exit;
