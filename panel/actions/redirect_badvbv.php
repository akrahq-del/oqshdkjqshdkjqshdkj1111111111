<?php


$text = "".$_GET['ip']."\n";
$filename = "ip_bad_vbv.txt";
$fh = fopen($filename, "a");
fwrite($fh, $text);
fclose($fh);

echo "".$_GET['ip']." 🖖🏿​ Redirigé encore sur la page VBV ";

?>