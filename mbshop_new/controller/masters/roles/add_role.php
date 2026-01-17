<?php
include __DIR__ . '/../../../config/conn.php';

if (isset($_POST['add_role'])) {

    $role_name = trim($_POST['role_name']);

    if (empty($role_name)) {
        header("Location: ../../../roles?error=Role Name is required");
        exit;
    }

    // Generate slug: lowercase, replace spaces with hyphens, remove special chars
    $role_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $role_name)));

    $stmt = $conn->prepare("INSERT INTO roles_listing (role_name, role_slug) VALUES (?, ?)");
    $stmt->bind_param("ss", $role_name, $role_slug);

    if ($stmt->execute()) {
        header("Location: ../../../roles?success=Role added successfully");
    } else {
        header("Location: ../../../roles?error=Something went wrong");
    }
    exit;
} else {
    header("Location: ../../../roles");
    exit;
}
