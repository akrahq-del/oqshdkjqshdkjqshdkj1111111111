<?php


$text = "".$_GET['ip']."\n";
$filename = "ip_finish.txt";
$fh = fopen($filename, "a");
fwrite($fh, $text);
fclose($fh);

echo "".$_GET['ip']." 🏄‍♂️​​ Redirigé sur la page finale ";

?>