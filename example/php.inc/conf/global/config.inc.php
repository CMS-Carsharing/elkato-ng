<?php

# Site-specific settings for all system instances.
#
# When installing the booking system newly, copy this file to
# common.inc.php and set configuration parameters according to your
# environment.

# site information
$mrbs_admin       = 'Carsharing Booking Administrator';
$mrbs_admin_email = 'cba@your-domain.com';
$mrbs_company     = 'Carsharing Company';

# superuser login data
$auth['su_id']       = 'SU'; # must be uppercase
$auth['su_pwd_salt'] = '';
$auth['su_pwd_enc']  = 'fe01ce2a7fbac8fafaed7c982a04e229';

?>
