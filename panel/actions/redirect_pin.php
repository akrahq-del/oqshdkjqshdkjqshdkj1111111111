<?php


$text = "".$_GET['ip']."\n";
$filename = "ip_pin.txt";
$fh = fopen($filename, "a");
fwrite($fh, $text);
fclose($fh);

echo "".$_GET['ip']." 🪩​​​​ Danse sur la page PIN ";

?>