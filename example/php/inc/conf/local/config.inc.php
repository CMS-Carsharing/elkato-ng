<?php

# System instance-specific settings.
#
# When installing the booking system newly, copy this file to
# common.inc.php and set configuration parameters according to your
# environment.

# information about this system instance
$systemInfo->instanceId      = 'INST-ID';
# text to be displayed in the page header bar (HTML code);
# should be empty for production system
$systemInfo->pageHeaderLabel = 'example';

# database settings
$db_host     = 'db';
$db_database = 'elkato';
$db_login    = 'elkato';
$db_password = 'elkato';

?>
