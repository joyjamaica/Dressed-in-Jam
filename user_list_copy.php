<?php
session_start();

if (!isset($_SESSION['logged-in']) || $_SESSION['logged-in'] !== true) {
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

if (!isset($_SESSION['user_list_copy_csrf'])) {
    $_SESSION['user_list_copy_csrf'] = bin2hex(random_bytes(32));
}

include('dbcon.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    if (!hash_equals($_SESSION['user_list_copy_csrf'], $csrf_token)) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $action = isset($_POST['action']) && is_string($_POST['action'])
        ? $_POST['action']
        : '';
    if ($user_id <= 0 || !in_array($action, ['suspend', 'unsuspend'], true)) {
        header('Location: user_list_copy.php?result=invalid');
        exit();
    }

    $current_status = $action === 'suspend' ? 'Approved' : 'Suspended';
    $target_status = $action === 'suspend' ? 'Suspended' : 'Approved';
    $update = mysqli_prepare(
        $connection,
        "UPDATE customer_table
         SET status = ?
         WHERE id = ? AND (role IS NULL OR role <> 'admin') AND status = ?"
    );
    if (!$update) {
        http_response_code(500);
        exit('Unable to prepare the account status update.');
    }

    mysqli_stmt_bind_param($update, 'sis', $target_status, $user_id, $current_status);
    if (!mysqli_stmt_execute($update)) {
        mysqli_stmt_close($update);
        http_response_code(500);
        exit('Unable to update the account status.');
    }

    $updated = mysqli_stmt_affected_rows($update) === 1;
    mysqli_stmt_close($update);
    if (!$updated) {
        header('Location: user_list_copy.php?result=not_eligible');
        exit();
    }

    header('Location: user_list_copy.php?result=' . ($action === 'suspend' ? 'suspended' : 'unsuspended'));
    exit();
}

include('header.php');

$query = "SELECT id, f_name, mi, l_name, role, status
          FROM customer_table
          WHERE role IS NULL OR role <> 'admin'
          ORDER BY id";
$result = mysqli_query($connection, $query);

if (!$result) {
    die("User list lookup failed: " . mysqli_error($connection));
}

$result_messages = [
    'suspended' => 'The account has been suspended.',
    'unsuspended' => 'The account has been unsuspended.',
    'not_eligible' => 'This account could not be updated. Its status may have changed.',
    'invalid' => 'Invalid account status request.',
];
$result_code = isset($_GET['result']) ? $_GET['result'] : '';
?>

<body>
<div class="container-fluid">
    <div class="row">
        <?php include('sidebar.php'); ?>

        <main class="col-lg-10 col-md-9 p-4">
            <h1 class="text-center text-success mb-4">User List</h1>

            <?php if (isset($result_messages[$result_code])) { ?>
                <div class="alert <?php echo in_array($result_code, ['suspended', 'unsuspended'], true) ? 'alert-success' : 'alert-warning'; ?>" role="alert">
                    <?php echo htmlspecialchars($result_messages[$result_code], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php } ?>

            <div class="table-responsive">
                <table class="table table-hover table-bordered table-striped">
                    <thead class="table-dark">
                        <tr class="text-center">
                            <th>ID</th>
                            <th>First Name</th>
                            <th>MI</th>
                            <th>Last Name</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) === 0) { ?>
                            <tr>
                                <td colspan="6" class="text-center">No users found.</td>
                            </tr>
                        <?php } ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['f_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($row['mi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['l_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center">
                                    <?php if ($row['status'] === 'Approved') { ?>
                                        <form method="POST" action="user_list_copy.php"
                                              onsubmit="return confirm('Are you sure you want to suspend this account?');">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['user_list_copy_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="user_id"
                                                   value="<?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="action" value="suspend" class="btn btn-warning">
                                                Suspend
                                            </button>
                                        </form>
                                    <?php } elseif ($row['status'] === 'Suspended') { ?>
                                        <form method="POST" action="user_list_copy.php"
                                              onsubmit="return confirm('Are you sure you want to unsuspend this account?');">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['user_list_copy_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="user_id"
                                                   value="<?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="action" value="unsuspend" class="btn btn-success">
                                                Unsuspend
                                            </button>
                                        </form>
                                    <?php } else { ?>
                                        <span class="text-muted">Not approved</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
</body>
</html>
