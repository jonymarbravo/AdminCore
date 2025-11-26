<!--settings.php-->

<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Get current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Check if user exists (safety check)
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle account deletion
if (isset($_POST['delete_account'])) {
    $password = isset($_POST['delete_password']) ? $_POST['delete_password'] : '';

    if (empty($password)) {
        $error = 'Please enter your password to confirm account deletion.';
    } elseif (!password_verify($password, $user['password'])) {
        $error = 'Incorrect password. Account deletion cancelled.';
    } else {
        // Password verified - proceed with account deletion
        $user_id = $_SESSION['user_id'];

        // Start output buffering to prevent any output before redirect
        ob_start();

        // Start transaction for data integrity
        $conn->begin_transaction();

        try {
            // Log the deletion before deleting
            log_activity($user_id, 'account_deletion', 'User account permanently deleted');

            // Delete all related data (cascading should handle this, but being explicit)

            // 1. Delete people records
            $stmt = $conn->prepare("DELETE FROM people WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            // 2. Delete password reset requests
            $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            // 3. Delete activity logs
            $stmt = $conn->prepare("DELETE FROM activity_logs WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            // 4. Finally, delete the user account
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            // Commit transaction
            $conn->commit();

            // Clear output buffer
            ob_end_clean();

            // Destroy session completely
            session_unset();
            session_destroy();

            // Redirect immediately to login page (no success message)
            header('Location: login.php');
            exit;
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            ob_end_clean();
            $error = 'An error occurred while deleting your account. Please try again or contact support.';
        }
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $org_type = trim($_POST['org_type']);
    $org_name = trim($_POST['org_name']);

    if (empty($fullname) || empty($email) || empty($org_type) || empty($org_name)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if email is taken by another user
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = 'Email already in use by another account.';
        } else {
            $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, org_type=?, org_name=? WHERE id=?");
            $stmt->bind_param("ssssi", $fullname, $email, $org_type, $org_name, $_SESSION['user_id']);

            if ($stmt->execute()) {
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $_SESSION['org_name'] = $org_name;
                $message = 'Profile updated successfully!';

                // Refresh user data
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
            } else {
                $error = 'Error updating profile.';
            }
        }
        $stmt->close();
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);

        if ($stmt->execute()) {
            $message = 'Password changed successfully!';
            // Refresh user data to get new password hash
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        } else {
            $error = 'Error changing password.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - AdminCore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .content-wrapper {
            padding: 2rem 0;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .card-header {
            background: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
        }

        .danger-zone {
            border: 2px solid #dc2626;
            border-radius: 10px;
            padding: 1.5rem;
            background: #fef2f2;
        }

        .danger-zone h5 {
            color: #dc2626;
        }

        @media screen and (max-width: 767px) {
            .container {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-shield-check"></i> AdminCore
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="people.php">
                            <i class="bi bi-people"></i> People Management
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="settings.php">
                            <i class="bi bi-gear"></i> Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container content-wrapper">
        <h2 class="mb-4"><i class="bi bi-gear"></i> Account Settings</h2>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-6">
                <!-- Profile Information -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="fullname" required value="<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Organization Type</label>
                                <select class="form-select" name="org_type" required>
                                    <option value="Business" <?php echo (isset($user['org_type']) && $user['org_type'] === 'Business') ? 'selected' : ''; ?>>Business</option>
                                    <option value="Education" <?php echo (isset($user['org_type']) && $user['org_type'] === 'Education') ? 'selected' : ''; ?>>Education</option>
                                    <option value="Non-Profit" <?php echo (isset($user['org_type']) && $user['org_type'] === 'Non-Profit') ? 'selected' : ''; ?>>Non-Profit</option>
                                    <option value="Government" <?php echo (isset($user['org_type']) && $user['org_type'] === 'Government') ? 'selected' : ''; ?>>Government</option>
                                    <option value="Healthcare" <?php echo (isset($user['org_type']) && $user['org_type'] === 'Healthcare') ? 'selected' : ''; ?>>Healthcare</option>
                                    <option value="Other" <?php echo (isset($user['org_type']) && $user['org_type'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Organization Name</label>
                                <input type="text" class="form-control" name="org_name" required value="<?php echo htmlspecialchars($user['org_name'] ?? ''); ?>">
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="bi bi-save"></i> Update Profile
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <!-- Change Password -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-lock"></i> Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" required minlength="6">
                                <small class="form-text text-muted">At least 6 characters</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" required minlength="6">
                            </div>
                            <button type="submit" name="change_password" class="btn btn-primary">
                                <i class="bi bi-key"></i> Change Password
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Account Info -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Account Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Account Created:</strong> <?php echo isset($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : 'N/A'; ?></p>
                        <p><strong>User ID:</strong> <?php echo htmlspecialchars($user['id'] ?? 'N/A'); ?></p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge bg-success">Active</span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Danger Zone - Delete Account -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="danger-zone">
                    <h5><i class="bi bi-exclamation-triangle-fill"></i> Danger Zone</h5>
                    <p class="text-muted mb-3">Once you delete your account, there is no going back. All your data including people records will be permanently deleted.</p>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                        <i class="bi bi-trash"></i> Delete My Account
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Account Confirmation Modal -->
    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteAccountModalLabel">
                        <i class="bi bi-exclamation-triangle-fill"></i> Confirm Account Deletion
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" id="deleteAccountForm">
                    <div class="modal-body">
                        <div class="alert alert-danger">
                            <strong>Warning!</strong> This action cannot be undone. All your data will be permanently deleted:
                            <ul class="mb-0 mt-2">
                                <li>Your profile information</li>
                                <li>All people records</li>
                                <li>Password reset history</li>
                                <li>Activity logs</li>
                            </ul>
                        </div>

                        <p class="fw-bold">Please enter your password to confirm account deletion:</p>
                        <div class="mb-3">
                            <label class="form-label">Your Password</label>
                            <input type="password" class="form-control" name="delete_password" id="deletePassword" required placeholder="Enter your password" autocomplete="current-password">
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirmDelete" required>
                            <label class="form-check-label" for="confirmDelete">
                                I understand that this action is permanent and cannot be undone
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="submit" name="delete_account" class="btn btn-danger" id="confirmDeleteBtn" disabled>
                            <i class="bi bi-trash"></i> Yes, Delete My Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enable delete button only when checkbox is checked
        const confirmCheckbox = document.getElementById('confirmDelete');
        const deleteBtn = document.getElementById('confirmDeleteBtn');

        if (confirmCheckbox && deleteBtn) {
            confirmCheckbox.addEventListener('change', function() {
                deleteBtn.disabled = !this.checked;
            });
        }

        // Clear password field when modal is closed
        const deleteModal = document.getElementById('deleteAccountModal');
        if (deleteModal) {
            deleteModal.addEventListener('hidden.bs.modal', function() {
                const passwordField = document.getElementById('deletePassword');
                if (passwordField) {
                    passwordField.value = '';
                }
                if (confirmCheckbox) {
                    confirmCheckbox.checked = false;
                }
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                }
            });
        }

        // Confirm before submitting
        const deleteForm = document.getElementById('deleteAccountForm');
        if (deleteForm) {
            deleteForm.addEventListener('submit', function(e) {
                if (!confirm('Are you absolutely sure? This is your last chance to cancel!')) {
                    e.preventDefault();
                }
            });
        }
    </script>
</body>

</html>