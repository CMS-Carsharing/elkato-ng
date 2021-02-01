<?php

#
# first check whether the system is available at all
#

$lockfile = "$libpath/system.lock";

if ( file_exists($lockfile) ) {
  if ( check_arg('override_lock') ) {
    logmsg(log, 1, "System locked, but lock overridden");

    # keep override in subsequent requests
    $club_url   .= '&override_lock=1';
    $club_input .= "\n<INPUT TYPE=HIDDEN NAME=override_lock VALUE=1>";
  } else {
    set_date_if_unset();
    $area = 1;
    print_header(['infohighlight' => false]);

    echo "<H1>" . $lang["accessdenied"] . "</H1>\n";

    # TODO: make the file contents language-aware
    readfile($lockfile);

    echo "</BODY></HTML>\n";
    logmsg(err, 1, "System locked");
    exit;
  }
}

?>
