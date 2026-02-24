<?php
session_start();
include '../config/conn.php';



$invoice_id = isset($_GET['invoice_id']) ? intval($_GET['invoice_id']) : 0;
$already_paid = isset($_GET['already_paid']) ? true : false;

// Get invoice details
$invoice_query = "SELECT i.*, s.full_name, s.student_id 
                 FROM invoices i 
                 JOIN students s ON i.student_id = s.id 
                 WHERE i.id = $invoice_id";
$invoice_result = mysqli_query($conn, $invoice_query);
$invoice = mysqli_fetch_assoc($invoice_result);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful</title>
    <style>
        .success-container { text-align: center; padding: 50px; }
        .success-icon { color: #4CAF50; font-size: 48px; }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✓</div>
        <h1>Payment Successful</h1>
        <?php if ($already_paid): ?>
            <p>This invoice was already paid previously.</p>
        <?php else: ?>
            <p>Your payment has been processed successfully.</p>
        <?php endif; ?>
        <p>Invoice #: <?php echo $invoice['invoice_number']; ?></p>
        <p>Amount: ₦<?php echo number_format($invoice['amount'], 2); ?></p>
        <p>Student: <?php echo $invoice['full_name']; ?></p>

    </div>
</body>
</html>