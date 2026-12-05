<?php
    session_start();

    if (!isset($_SESSION['logged-in'])) {
        header("Location: index.php");
        exit();
    }

    include('dbcon.php');
    include('header.php');

    $id = $_SESSION['id'];
?>

<body>

<div class="container-fluid">
    <div class="row">

        <?php include('sidebar.php'); ?>

        <main class="col-lg-10 col-md-9 p-4">

            <h2 class="text-center mb-4">MY PURCHASES</h2>

            <table class="table table-bordered table-striped table-hover">

                <thead class="table-dark">
                    <tr class="text-center">
                        <th>Purchase ID</th>
                        <th>Date</th>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total Amount</th>
                        <th>Image</th>
                        <th>Purchase Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php

                    $query = "SELECT
                                m.purchase_id,
                                m.pdate,
                                d.prod_id,
                                d.pqty,
                                d.purchase_status,
                                p.prod_name,
                                p.price,
                                p.image
                              FROM purchase_master AS m
                              INNER JOIN purchase_details AS d
                              ON m.purchase_id = d.purchase_id
                              INNER JOIN product_table AS p
                              ON d.prod_id = p.prod_id
                              WHERE m.id = '$id'
                              ORDER BY m.purchase_id DESC";

                    $result = mysqli_query($connection, $query);

                    if (!$result) {
                        die("Select failed: " . mysqli_error($connection));
                    }

                    if (mysqli_num_rows($result) == 0) {
                        echo "<tr>
                                <td colspan='9' class='text-center'>
                                    You have no purchases yet.
                                </td>
                              </tr>";
                    }

                    // Initialize grand total accumulator
                    $grand_total = 0;

                    while ($row = mysqli_fetch_assoc($result)) {
                        $total_amount = $row['pqty'] * $row['price'];
                        // Add each row's total amount to the grand total
                        $grand_total += $total_amount;
                    ?>

                    <tr class="text-center">

                        <td><?php echo $row['purchase_id']; ?></td>

                        <td><?php echo $row['pdate']; ?></td>

                        <td><?php echo $row['prod_id']; ?></td>

                        <td><?php echo $row['prod_name']; ?></td>

                        <td><?php echo $row['pqty']; ?></td>

                        <td>₱<?php echo number_format($row['price'], 2); ?></td>

                        <td><strong>₱<?php echo number_format($total_amount, 2); ?></strong></td>

                        <td>
                            <img src="images/<?php echo $row['image']; ?>"
                                 width="70" height="70"
                                 style="object-fit: contain;">
                        </td>

                        <td><?php echo htmlspecialchars($row['purchase_status'], ENT_QUOTES, 'UTF-8'); ?></td>

                    </tr>

                    <?php
                    }
                    ?>

                </tbody>

                <?php if (mysqli_num_rows($result) > 0) { ?>
                <!-- Grand Total Footer Row -->
                <tfoot class="table-light">
                    <tr>
                        <td colspan="7" class="text-end fw-bold">Total of All Purchases:</td>
                        <td colspan="2" class="text-center fw-bold text-success fs-5">
                            ₱<?php echo number_format($grand_total, 2); ?>
                        </td>
                    </tr>
                </tfoot>
                <?php } ?>

            </table>

        </main>

    </div>
</div>

</body>
</html>