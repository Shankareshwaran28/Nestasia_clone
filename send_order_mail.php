<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer-mai/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

if (!isset($_POST['email'], $_POST['name'], $_POST['order_id'], $_POST['items'], $_POST['total'])) {
    die("Missing parameters.");
}

$customer_email = $_POST['email'];
$customer_name  = $_POST['name'];
$order_id       = $_POST['order_id'];
$items_list     = $_POST['items'];
$total_amount   = $_POST['total'];

$mail = new PHPMailer(true);

try {
    // SMTP settings
    $mail->isSMTP();
    $mail->Host       = "smtp.gmail.com";
    $mail->SMTPAuth   = true;
    $mail->Username   = "mrx172025@gmail.com"; // your email
    $mail->Password   = "ojmxhovbwllilryj";    // your app password
    $mail->SMTPSecure = "tls";
    $mail->Port       = 587;

    // Sender & Recipient
    $mail->setFrom("your-email@gmail.com", "SilverStore");
    $mail->addAddress($customer_email, $customer_name);

    // Email Content
    $mail->isHTML(true);
    $mail->Subject = "Order Confirmation - $order_id";

    $mail->Body = "
        <h2>Hello $customer_name,</h2>
        <p>Thank you for your order!</p>
        <h3>Your Order <strong>$order_id</strong> has been placed successfully.</h3>
        <h4>Order Details:</h4>
        <p>$items_list</p>
        <p><strong>Total Amount:</strong> ₹$total_amount</p>
        <p><strong>Estimated Delivery:</strong> 4–6 Business Days</p>
        <br>
        <p>Warm regards,<br>SilverStore Support</p>
    ";

    $mail->send();
    echo "Mail Sent";

} catch (Exception $e) {
    echo "Mailer Error: " . $mail->ErrorInfo;
}
?>
