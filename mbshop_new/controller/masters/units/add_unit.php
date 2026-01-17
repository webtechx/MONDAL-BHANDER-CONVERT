<?php
include __DIR__ . '/../../../config/conn.php';

if (isset($_POST['add_unit'])) {

    $unit_name = trim($_POST['unit_name']);

    if (empty($unit_name)) {
        header("Location: ../../../units?error=Unit Name is required");
        exit;
    }

    // Generate slug
    $unit_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $unit_name)));

    $stmt = $conn->prepare("INSERT INTO units_listing (unit_name, unit_slug) VALUES (?, ?)");
    $stmt->bind_param("ss", $unit_name, $unit_slug);

    if ($stmt->execute()) {
        header("Location: ../../../units?success=Unit added successfully");
    } else {
        header("Location: ../../../units?error=Something went wrong");
    }
    exit;
} else {
    header("Location: ../../../units");
    exit;
}
