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

if (!isset($_SESSION['purchase_status_csrf'])) {
    $_SESSION['purchase_status_csrf'] = bin2hex(random_bytes(32));
}

include('dbcon.php');
include('header.php');

$query = "SELECT
            m.purchase_id,
            m.pdate,
            c.f_name,
            c.l_name,
            d.prod_id,
            d.pqty,
            d.payment_method,
            d.payment_proof,
            d.purchase_status,
            p.prod_name
          FROM purchase_master AS m
          INNER JOIN customer_table AS c
            ON m.id = c.id
          INNER JOIN purchase_details AS d
            ON m.purchase_id = d.purchase_id
          INNER JOIN product_table AS p
            ON d.prod_id = p.prod_id
          ORDER BY m.purchase_id DESC, d.p_id ASC";

$result = mysqli_query($connection, $query);
if (!$result) {
    die("Purchase lookup failed: " . mysqli_error($connection));
}

$result_messages = [
    'updated' => 'Purchase status updated.',
    'invalid' => 'Invalid purchase status request.',
    'not_found' => 'Purchase not found.',
    'already_reviewed' => 'This purchase has already been reviewed.',
    'update_failed' => 'The purchase status could not be updated.',
];
$result_code = isset($_GET['result']) ? $_GET['result'] : '';
?>

<body>
<div class="container-fluid">
    <div class="row">
        <?php include('sidebar.php'); ?>

        <main class="col-lg-10 col-md-9 p-4">
            <h2 class="text-center mb-4">MANAGE PURCHASES</h2>

            <?php if (isset($result_messages[$result_code])) { ?>
                <div class="alert <?php echo $result_code === 'updated' ? 'alert-success' : 'alert-warning'; ?>" role="alert">
                    <?php echo htmlspecialchars($result_messages[$result_code], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php } ?>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr class="text-center">
                            <th>Purchase ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Payment Method</th>
                            <th>Proof of Payment</th>
                            <th>Purchase Status</th>
                            <th>Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) === 0) { ?>
                            <tr>
                                <td colspan="9" class="text-center">There are no purchases to review.</td>
                            </tr>
                        <?php } ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) {
                            $proof_filename = basename($row['payment_proof']);
                        ?>
                            <tr class="text-center">
                                <td><?php echo (int)$row['purchase_id']; ?></td>
                                <td><?php echo htmlspecialchars($row['pdate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['f_name'] . ' ' . $row['l_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['prod_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int)$row['pqty']; ?></td>
                                <td><?php echo htmlspecialchars($row['payment_method'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php if ($proof_filename !== '') { ?>
                                        <a href="payment_proofs/<?php echo rawurlencode($proof_filename); ?>"
                                           target="_blank" rel="noopener noreferrer">View image</a>
                                    <?php } else { ?>
                                        Not provided
                                    <?php } ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['purchase_status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-nowrap">
                                    <?php if ($row['purchase_status'] === 'Pending') { ?>
                                        <form action="update_purchase_status.php" method="POST"
                                              class="d-flex justify-content-center align-items-center gap-1 flex-nowrap m-0">
                                            <input type="hidden" name="purchase_id" value="<?php echo (int)$row['purchase_id']; ?>">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['purchase_status_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="purchase_status" value="Approved"
                                                    class="btn btn-success btn-sm">Approve</button>
                                            <button type="submit" name="purchase_status" value="Declined"
                                                    class="btn btn-danger btn-sm">Decline</button>
                                        </form>
                                    <?php } else { ?>
                                        Reviewed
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
