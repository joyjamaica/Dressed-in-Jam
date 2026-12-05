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

include('dbcon.php');
include('header.php');

$query = "SELECT id, f_name, mi, l_name, role
          FROM customer_table
          WHERE role IS NULL OR role <> 'admin'
          ORDER BY id";
$result = mysqli_query($connection, $query);

if (!$result) {
    die("User list lookup failed: " . mysqli_error($connection));
}
?>

<body>
<div class="container-fluid">
    <div class="row">
        <?php include('sidebar.php'); ?>

        <main class="col-lg-10 col-md-9 p-4">
            <h1 class="text-center text-success mb-4">User List</h1>

            <div class="table-responsive">
                <table class="table table-hover table-bordered table-striped">
                    <thead class="table-dark">
                        <tr class="text-center">
                            <th>ID</th>
                            <th>First Name</th>
                            <th>MI</th>
                            <th>Last Name</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) === 0) { ?>
                            <tr>
                                <td colspan="5" class="text-center">No users found.</td>
                            </tr>
                        <?php } ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['f_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($row['mi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['l_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8'); ?></td>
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
