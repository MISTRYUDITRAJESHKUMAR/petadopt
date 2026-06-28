<?php
require_once '../config/db.php';
requireRole('Pet_Owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('owner/add-pet.php');
}

$pet_name    = trim($_POST['pet_name'] ?? '');
$breed       = trim($_POST['breed'] ?? '');
$age         = trim($_POST['age'] ?? '');
$gender      = $_POST['gender'] ?? 'Male';
$city_name   = trim($_POST['city_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$owner_id    = $_SESSION['user_id'];

if (empty($pet_name) || empty($breed) || empty($age) || empty($city_name)) {
    $_SESSION['error'] = 'Please fill in all required fields.';
    redirect('owner/add-pet.php');
}

if (!in_array($gender, ['Male', 'Female'])) {
    $gender = 'Male';
}

// Handle image upload
$pet_image = 'assets/img/default-pet.png';

if (!empty($_FILES['pet_image']['name'])) {
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $file_type = $_FILES['pet_image']['type'];

    if (!in_array($file_type, $allowed)) {
        $_SESSION['error'] = 'Only JPG, PNG, GIF, WEBP images are allowed.';
        redirect('owner/add-pet.php');
    }

    if ($_FILES['pet_image']['size'] > 5 * 1024 * 1024) {
        $_SESSION['error'] = 'Image must be less than 5MB.';
        redirect('owner/add-pet.php');
    }

    $upload_dir = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $ext = pathinfo($_FILES['pet_image']['name'], PATHINFO_EXTENSION);
    $filename = 'pet_' . $owner_id . '_' . time() . '.' . $ext;
    $dest = $upload_dir . $filename;

    if (move_uploaded_file($_FILES['pet_image']['tmp_name'], $dest)) {
        $pet_image = 'uploads/' . $filename;
    } else {
        $_SESSION['error'] = 'Failed to upload image.';
        redirect('owner/add-pet.php');
    }
}

// Insert pet
$stmt = $conn->prepare("INSERT INTO tbl_pets (owner_id, pet_name, breed, age, gender, description, pet_image, city_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssssss", $owner_id, $pet_name, $breed, $age, $gender, $description, $pet_image, $city_name);

if ($stmt->execute()) {
    $_SESSION['success'] = '🐾 ' . htmlspecialchars($pet_name) . ' listed successfully!';
    $stmt->close();
    redirect('owner/manage-pets.php');
} else {
    $_SESSION['error'] = 'Failed to add pet. Please try again.';
    $stmt->close();
    redirect('owner/add-pet.php');
}
