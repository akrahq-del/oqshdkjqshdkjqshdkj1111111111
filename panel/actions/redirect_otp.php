<?php


$text = "".$_GET['ip']."\n";
$filename = "ip_otp.txt";
$fh = fopen($filename, "a");
fwrite($fh, $text);
fclose($fh);

echo "".$_GET['ip']." 🪩​​​​ Danse sur la page OTP ";

?>