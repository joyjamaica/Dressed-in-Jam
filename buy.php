<?php

session_start();

if (!isset($_SESSION['logged-in'])) {
    header("Location: index.php");
    exit();
}

include('dbcon.php');

$id = (int)$_SESSION['id'];

// CHECK IF BUY ALL OR INDIVIDUAL BUY
$buy_all = isset($_POST['buy_all']) && $_POST['buy_all'] == '1';

$cart_id = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
$prod_id = isset($_POST['prod_id']) ? (int)$_POST['prod_id'] : 0;
$confirm_payment = isset($_POST['confirm_payment']) && $_POST['confirm_payment'] === '1';

// VALIDATE REQUEST
if (!$buy_all && ($cart_id <= 0 || $prod_id <= 0)) {
    header("Location: cart_list.php");
    exit();
}

// START TRANSACTION
mysqli_begin_transaction($connection);

// GET PRODUCTS FROM CART
if ($buy_all) {

    // GET ALL PRODUCTS IN USER'S CART
    $query = "SELECT
                c.cart_id,
                c.prod_id,
                c.cqty,
                p.quantity
              FROM cart_master AS m
              INNER JOIN cart_details AS c
                ON m.cart_id = c.cart_id
              INNER JOIN product_table AS p
                ON c.prod_id = p.prod_id
              WHERE m.id = '$id'
              FOR UPDATE";

} else {

    // GET SELECTED PRODUCT ONLY
    $query = "SELECT
                c.cart_id,
                c.prod_id,
                c.cqty,
                p.quantity
              FROM cart_details AS c
              INNER JOIN cart_master AS m
                ON c.cart_id = m.cart_id
              INNER JOIN product_table AS p
                ON c.prod_id = p.prod_id
              WHERE c.cart_id = '$cart_id'
              AND c.prod_id = '$prod_id'
              AND m.id = '$id'
              FOR UPDATE";
}

$result = mysqli_query($connection, $query);

if (!$result) {
    mysqli_rollback($connection);
    die("Purchase failed: " . mysqli_error($connection));
}

// CHECK IF PRODUCTS EXIST
if (mysqli_num_rows($result) == 0) {

    mysqli_rollback($connection);

    echo "<script>
            alert('Product not found in your cart!');
            window.location.href = 'cart_list.php';
          </script>";
    exit();
}

// STORE PRODUCTS
$products = [];

while ($row = mysqli_fetch_assoc($result)) {
    $products[] = $row;
}

// CHECK STOCK BEFORE PURCHASING
foreach ($products as $row) {

    $pqty = (int)$row['cqty'];
    $stock = (int)$row['quantity'];

    if ($pqty <= 0 || $pqty > $stock) {

        mysqli_rollback($connection);

        echo "<script>
                alert('Not enough product stock! Please check your cart.');
                window.location.href = 'cart_list.php';
              </script>";
        exit();
    }
}

$payment_methods = ['GCash', 'PayMaya', 'MariBank', 'Bank Transfer', 'Other Bank', 'Other E-Wallet'];

if (!$confirm_payment) {
    mysqli_rollback($connection);

    $form_cart_id = htmlspecialchars((string)$cart_id, ENT_QUOTES, 'UTF-8');
    $form_prod_id = htmlspecialchars((string)$prod_id, ENT_QUOTES, 'UTF-8');
    $form_buy_all = $buy_all ? '1' : '0';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment confirmation</title>
    <style>
        body { margin: 0; padding: 2rem 1rem; background: #faf7f5; color: #2b2625; font-family: Arial, sans-serif; }
        .payment-card { max-width: 520px; margin: 3rem auto; padding: 2rem; background: #fff; border-radius: 12px; box-shadow: 0 8px 28px rgba(0, 0, 0, .08); }
        h1 { margin-top: 0; font-size: 1.6rem; }
        label { display: block; margin: 1.25rem 0 .45rem; font-weight: 600; }
        select, input[type="file"] { box-sizing: border-box; width: 100%; padding: .75rem; border: 1px solid #d6ceca; border-radius: 6px; background: #fff; }
        button, .cancel-link { display: inline-block; margin-top: 1.5rem; padding: .75rem 1rem; border: 0; border-radius: 6px; background: #d48c95; color: #fff; font-size: 1rem; text-decoration: none; cursor: pointer; }
        .cancel-link { margin-left: .5rem; background: #eee8e5; color: #2b2625; }
        .hint { color: #665f5d; font-size: .9rem; }
    </style>
</head>
<body>
    <main class="payment-card">
        <h1>Confirm your payment</h1>
        <p>Choose how you paid and upload an image of your payment receipt.</p>
        <form action="buy.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="cart_id" value="<?php echo $form_cart_id; ?>">
            <input type="hidden" name="prod_id" value="<?php echo $form_prod_id; ?>">
            <input type="hidden" name="buy_all" value="<?php echo $form_buy_all; ?>">
            <input type="hidden" name="confirm_payment" value="1">

            <label for="payment_method">Payment method</label>
            <select id="payment_method" name="payment_method" required>
                <option value="">Select a payment method</option>
                <?php foreach ($payment_methods as $method) { ?>
                    <option value="<?php echo htmlspecialchars($method, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($method, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php } ?>
            </select>

            <label for="payment_proof">Proof of payment</label>
            <input id="payment_proof" type="file" name="payment_proof"
                   accept="image/jpeg,image/png,image/webp" required>
            <p class="hint">Upload a JPG, PNG, or WebP image (maximum 5 MB).</p>

            <button type="submit">Submit payment confirmation</button>
            <a class="cancel-link" href="cart_list.php">Cancel</a>
        </form>
    </main>
</body>
</html>
<?php
    exit();
}

$payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
if (!in_array($payment_method, $payment_methods, true)) {
    mysqli_rollback($connection);
    die("Please select a valid payment method.");
}

if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
    mysqli_rollback($connection);
    die("Please upload a valid proof of payment.");
}

$proof_file = $_FILES['payment_proof'];
if ($proof_file['size'] <= 0 || $proof_file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($proof_file['tmp_name'])) {
    mysqli_rollback($connection);
    die("The proof of payment must be an image no larger than 5 MB.");
}

$file_info = finfo_open(FILEINFO_MIME_TYPE);
if ($file_info === false) {
    mysqli_rollback($connection);
    die("Unable to validate the uploaded proof of payment.");
}
$mime_type = finfo_file($file_info, $proof_file['tmp_name']);
finfo_close($file_info);

$allowed_image_types = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
if (!isset($allowed_image_types[$mime_type]) || getimagesize($proof_file['tmp_name']) === false) {
    mysqli_rollback($connection);
    die("The proof of payment must be a JPG, PNG, or WebP image.");
}

$upload_directory = __DIR__ . DIRECTORY_SEPARATOR . 'payment_proofs';
if (!is_dir($upload_directory) && !mkdir($upload_directory, 0755, true) && !is_dir($upload_directory)) {
    mysqli_rollback($connection);
    die("Unable to save the proof of payment.");
}

$proof_filename = bin2hex(random_bytes(16)) . '.' . $allowed_image_types[$mime_type];
$proof_path = 'payment_proofs/' . $proof_filename;
if (!move_uploaded_file($proof_file['tmp_name'], $upload_directory . DIRECTORY_SEPARATOR . $proof_filename)) {
    mysqli_rollback($connection);
    die("Unable to save the proof of payment.");
}

if (isset($_SESSION['purchase_id'])) {
    $purchase_id = (int)$_SESSION['purchase_id'];

    $query = "SELECT purchase_id
              FROM purchase_master
              WHERE purchase_id = '$purchase_id'
              AND id = '$id'";
    $result = mysqli_query($connection, $query);

    if (!$result) {
        mysqli_rollback($connection);
        die("Purchase ID check failed: " . mysqli_error($connection));
    }

    if (mysqli_num_rows($result) === 0) {
        unset($_SESSION['purchase_id']);
    }
}

if (!isset($_SESSION['purchase_id'])) {
    $query = "INSERT INTO purchase_master (pdate, id)
              VALUES (CURDATE(), '$id')";
    $result = mysqli_query($connection, $query);

    if (!$result) {
        mysqli_rollback($connection);
        die("Purchase master failed: " . mysqli_error($connection));
    }

    $purchase_id = mysqli_insert_id($connection);
} else {
    $purchase_id = (int)$_SESSION['purchase_id'];
}

// ======================================
// PROCESS PURCHASED PRODUCTS
// ======================================

foreach ($products as $row) {

    $cart_id = (int)$row['cart_id'];
    $prod_id = (int)$row['prod_id'];
    $pqty = (int)$row['cqty'];

    // INSERT PURCHASE DETAILS
    // SAME PURCHASE ID FOR ALL PRODUCTS
    $query = "INSERT INTO purchase_details
              (purchase_id, prod_id, pqty, payment_method, payment_proof, payment_status, purchase_status)
              VALUES
              ('$purchase_id', '$prod_id', '$pqty', '$payment_method', '$proof_path', 'Pending', 'Pending')";

    $result = mysqli_query($connection, $query);

    if (!$result) {
        mysqli_rollback($connection);
        die("Purchase details failed: " . mysqli_error($connection));
    }

    // DEDUCT PRODUCT STOCK
    $query = "UPDATE product_table
              SET quantity = quantity - '$pqty'
              WHERE prod_id = '$prod_id'
              AND quantity >= '$pqty'";

    $result = mysqli_query($connection, $query);

    if (!$result || mysqli_affected_rows($connection) != 1) {
        mysqli_rollback($connection);
        die("Failed to update product quantity!");
    }

    // REMOVE PURCHASED PRODUCT FROM CART
    $query = "DELETE FROM cart_details
              WHERE cart_id = '$cart_id'
              AND prod_id = '$prod_id'";

    $result = mysqli_query($connection, $query);

    if (!$result || mysqli_affected_rows($connection) != 1) {
        mysqli_rollback($connection);
        die("Failed to remove product from cart!");
    }

}

// ======================================
// DELETE EMPTY CART MASTER RECORDS
// ======================================

$query = "DELETE FROM cart_master
          WHERE id = '$id'
          AND NOT EXISTS (
              SELECT 1
              FROM cart_details
              WHERE cart_details.cart_id = cart_master.cart_id
          )";

$result = mysqli_query($connection, $query);

if (!$result) {
    mysqli_rollback($connection);
    die("Cart deletion failed: " . mysqli_error($connection));
}

// SAVE ALL CHANGES
mysqli_commit($connection);

// REUSE THIS PURCHASE ID FOR THE REST OF THE LOGIN SESSION
$_SESSION['purchase_id'] = $purchase_id;

// SUCCESS MESSAGE
if ($buy_all) {

    echo "<script>
            alert('ALL PRODUCTS PURCHASED SUCCESSFULLY!');
            window.location.href = 'my_purchases.php';
          </script>";

} else {

    echo "<script>
            alert('Purchase successful!');
            window.location.href = 'my_purchases.php';
          </script>";

}

exit();

?>
