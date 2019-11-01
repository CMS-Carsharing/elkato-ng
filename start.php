<?php
# Start is just a stub to redirect to the appropriate day view

require 'include.inc.php';

getAuthorised();


# start calendar without specific date for the sake of easier bookmarking,
# but respect area if given
$loc_string = "$viewphp$club_url" . ( isset($area) ? "&area=$area" : '' );

header("Location: $loc_string");

?>

<html>

<head>
  <title>
    Carsharing-Buchungszentrale
  </title>
</head>


<body>

Wenn Ihr Browser Sie nicht automatisch zur Buchungs-Startseite
weiterleitet, klicken Sie bitte <a href="<?=$loc_string?>">hier</a>.

</body>
</html>
