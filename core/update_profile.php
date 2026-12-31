<?php
include('../connection/connection.php');

requireLogin('../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../profile.php');
    exit();
}

verifyCsrf(false, '../profile.php', $conn);

// Always take user ID from session to prevent IDOR
$id_user = (int)$_SESSION['user_id'];
$nama = trim($_POST['nama'] ?? '');

if ($nama === '') {
    $_SESSION['notification'] = 'Name cannot be empty.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}

$updateData = ['nama' => $nama];
$currentUser = null;

try {
    $currentUser = $db->fetchRow('SELECT image FROM mst_user WHERE id_user = ? LIMIT 1', [$id_user]);
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Failed to load profile data.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}

if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $validation = validateUploadedFile($_FILES['foto'], ['jpg', 'jpeg', 'png', 'gif', 'webp'], 2 * 1024 * 1024, true);
    if (!$validation['valid']) {
        $_SESSION['notification'] = $validation['error'];
        $_SESSION['notification_type'] = 'error';
        header('Location: ../profile.php');
        exit();
    }

    $uploadDir = __DIR__ . '/foto_profile/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fotoFileName = $validation['safe_name'];
    $destination = $uploadDir . $fotoFileName;

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $destination)) {
        $_SESSION['notification'] = 'Failed to upload profile photo.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../profile.php');
        exit();
    }

    // Remove previous custom photo if it exists
    if ($currentUser && !empty($currentUser['image']) && $currentUser['image'] !== 'default.png') {
        $oldPath = __DIR__ . '/' . ltrim($currentUser['image'], '/\\');
        $realCore = realpath(__DIR__);
        $realOld = realpath($oldPath);
        if ($realCore && $realOld && strpos($realOld, $realCore) === 0 && is_file($realOld)) {
            @unlink($realOld);
        }
    }

    $updateData['image'] = 'foto_profile/' . $fotoFileName;
}

try {
    $db->update('mst_user', $updateData, 'id_user = ?', [$id_user]);
    $_SESSION['username'] = $nama;
    if (isset($updateData['image'])) {
        $_SESSION['image'] = $updateData['image'];
    }
    $_SESSION['notification'] = 'Profile updated successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating profile.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../profile.php');
exit();
