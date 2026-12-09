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

if (!isset($_SESSION['user_list_csrf'])) {
    $_SESSION['user_list_csrf'] = bin2hex(random_bytes(32));
}

include('dbcon.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    if (!hash_equals($_SESSION['user_list_csrf'], $csrf_token)) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    if ($user_id <= 0 || !isset($_POST['action']) || $_POST['action'] !== 'suspend') {
        header('Location: user_list.php?result=invalid');
        exit();
    }

    $suspend = mysqli_prepare(
        $connection,
        "UPDATE customer_table
         SET status = 'Suspended'
         WHERE id = ? AND (role IS NULL OR role <> 'admin') AND status = 'Approved'"
    );
    if (!$suspend) {
        http_response_code(500);
        exit('Unable to prepare the account suspension.');
    }

    mysqli_stmt_bind_param($suspend, 'i', $user_id);
    if (!mysqli_stmt_execute($suspend)) {
        mysqli_stmt_close($suspend);
        http_response_code(500);
        exit('Unable to suspend the account.');
    }

    $suspended = mysqli_stmt_affected_rows($suspend) === 1;
    mysqli_stmt_close($suspend);
    header('Location: user_list.php?result=' . ($suspended ? 'suspended' : 'not_eligible'));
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
    'not_eligible' => 'This account could not be suspended. It may already be suspended or awaiting approval.',
    'invalid' => 'Invalid suspension request.',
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
                <div class="alert <?php echo $result_code === 'suspended' ? 'alert-success' : 'alert-warning'; ?>" role="alert">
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
                                        <form method="POST" action="user_list.php"
                                              onsubmit="return confirm('Are you sure you want to suspend this account?');">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['user_list_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="user_id"
                                                   value="<?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="action" value="suspend" class="btn btn-warning">
                                                Suspend
                                            </button>
                                        </form>
                                    <?php } elseif ($row['status'] === 'Suspended') { ?>
                                        <span class="badge text-bg-danger">Suspended</span>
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
