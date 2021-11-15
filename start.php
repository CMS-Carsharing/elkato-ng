<?php
# Start is just a stub to redirect to the appropriate day view

require 'include.inc.php';

getAuthorised();


# start calendar without specific date for the sake of easier bookmarking,
# but respect area if given
$loc_string = "calendar.php$club_url" . ( isset($area) ? "&area=$area" : '' );

header("Location: $loc_string");

?>

<html>

<head>
  <title><?= $lang['title'] ?></title>
</head>


<body>
  <p>
    <?= langMsg('click_for_homepage', $loc_string) ?>
  </p>
</body>
</html>
