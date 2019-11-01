<?php

# System instance-specific settings.
#
# When installing the booking system newly, copy this file to
# common.inc.php and set configuration parameters according to your
# environment.

#
# information about this system instance
#
$systemInfo->instanceId      = 'INST-ID';
# text to be displayed in the page header bar (HTML code);
# should be empty for production system
$systemInfo->pageHeaderLabel = '';

# database settings
$db_host     = 'localhost';
$db_database = 'db_name';
$db_login    = 'db_login';
$db_password = 'db_passwd';
#$db_admin   = 'db_admin_login';      # for admin/db.conf only

# settings for real-time backup via e-mail
# (backup will be made only if set)
#$realtime_backup['sender']         = 'sender@domain.tld';
#$realtime_backup['recipient']      = 'recipient@domain.tld';
$realtime_backup['subject_booking'] = 'elkato-Buchung: booking action';
$realtime_backup['subject_admin']   = 'elkato-Buchung: admin action';

#
# You may add here definitions of parameters already defined in
# conf/global/config.inc.php, to override those default settings with
# your preferred configuration.
#

?>
