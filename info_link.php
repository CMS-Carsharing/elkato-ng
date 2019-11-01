<?php

require 'include.inc.php';

getAuthorised();


# update user's "news seen" timestamp
db_query("update `user`
	     set info_seen = $now
	   where club = '$userclub'
	     and id   = '" . addslashes($user) . "'");

# forward to given info page
header("Location: $info_link");

# HTML page just in case of no automatic redirection
?>

<html>

<head>
  <title>
    Carsharing-Buchungszentrale
  </title>
</head>


<body>

Wenn Ihr Browser Sie nicht automatisch zur Infoseite
weiterleitet, klicken Sie bitte <a href="<?= $info_link ?>">hier</a>.

</body>
</html>
