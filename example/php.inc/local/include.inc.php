<?php

#
# When newly installing elkato-Buchung, copy this file to
# include.inc.php and maintain the path to the non-public
# system base directory according to your directory structure.
#
$basepath_raw = '/var/www/html/elkato-buchung/elbu';

#
# don't change this, however
#
$basepath = realpath($basepath_raw);
require "$basepath/lib/include.inc.php";

?>
