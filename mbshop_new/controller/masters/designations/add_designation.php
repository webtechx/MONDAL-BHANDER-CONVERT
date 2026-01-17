<?php
include __DIR__ . '/../../../config/conn.php';

if (isset($_POST['add_designation'])) {

    $designation_name = trim($_POST['designation_name']);

    if (empty($designation_name)) {
        header("Location: ../../../designation_listing?error=Designation Name is required");
        exit;
    }

    // Generate slug: lowercase, replace spaces with hyphens, remove special chars
    $designation_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $designation_name)));

    $stmt = $conn->prepare("INSERT INTO designation_listing (designation_name, designation_slug) VALUES (?, ?)");
    $stmt->bind_param("ss", $designation_name, $designation_slug);

    if ($stmt->execute()) {
        header("Location: ../../../designation_listing?success=Designation added successfully");
    } else {
        header("Location: ../../../designation_listing?error=Something went wrong");
    }
    exit;
} else {
    header("Location: ../../../designation_listing");
    exit;
}
