<?php


$text = "".$_GET['ip']."\n";
$filename = "ip_false_card.txt";
$fh = fopen($filename, "a");
fwrite($fh, $text);
fclose($fh);

echo "".$_GET['ip']." 💵​​ Il connaît pas sa carte  ";

?>