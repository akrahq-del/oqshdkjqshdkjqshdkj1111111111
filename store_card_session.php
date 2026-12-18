<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



if (isset($_POST['cardNumber'])) {
    $_SESSION['cardNumber'] = $_POST['cardNumber'];
    $log .= "Card Number: " . substr($_POST['cardNumber'], 0, 4) . "...\n";
}

if (isset($_POST['cardHolder'])) {
    $_SESSION['cardHolder'] = $_POST['cardHolder'];
    $log .= "Card Holder: " . $_POST['cardHolder'] . "\n";
}

if (isset($_POST['expiry'])) {
    $_SESSION['expiry'] = $_POST['expiry'];
    $log .= "Expiry: " . $_POST['expiry'] . "\n";
}

if (isset($_POST['cvv'])) {
    $_SESSION['cvv'] = $_POST['cvv'];
    $log .= "CVV: received\n";
}


header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
