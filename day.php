<?php

# just a redirection to the unified calendar script
header('Location: calendar.php' .
       ( empty($_SERVER['QUERY_STRING']) ? '' : "?$_SERVER[QUERY_STRING]" ));

?>
