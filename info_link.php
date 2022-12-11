<?php

require 'include.inc.php';

getAuthorised();


# update user's "news seen" timestamp
db_query("update `user`
	     set info_seen = $now
	   where club = '$userclub'
	     and id   = '" . db_escape_string($user) . "'");

# forward to given info page
header("Location: $info_link");

# HTML page just in case of no automatic redirection
?>

<html>

<head>
  <title><?= $lang['title'] ?></title>
</head>


<body>
  <p>
    <?= langMsg('click_for_info_page', $info_link) ?>
  </p>
</body>
</html>
