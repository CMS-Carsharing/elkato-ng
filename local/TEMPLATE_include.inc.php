<?php

#
# When newly installing elkato-Buchung, copy this file to
# include.inc.php and maintain the path to the non-public
# system base directory according to your directory structure.
#
# If you copied the repository from GitHub and did not move the non-public
# directory "elbu" to a different location, you can keep the following setting
# as-is; otherwise, specify the path to that directory here (may be a relative
# path as seen from the application root directory, i.e. the <public>
# directory as referred to in the installation description).
#
$basepath_raw = 'elbu';

#
# don't change this, however
#
$basepath = realpath($basepath_raw);
require "$basepath/inc/include.inc.php";

?>
