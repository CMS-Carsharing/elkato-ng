<?php

#
# For every carsharing club (or group) participating in your system,
# copy this file to <club>.inc.php and configure parameters appropriately.
#

$club_name = 'Carsharing-Verein Hintertupfingen e.V.';
$club_home = 'http://www.carsharing-hintertupfingen.de/';

# hard-coded admin users (at least one)
# (if club participates in external booking business,
# define this in config file <club>-user.inc.php instead)
$auth['admin'][] = 'MUELLER';   # e-mail address here (just for documentation)
$auth['admin'][] = 'MEIER';     # e-mail address here (just for documentation)
#...

# list of privileged bookers (optional)
# (if club participates in external booking business,
# define this in config file <club>-user.inc.php instead)
#$auth['privileged'][] = 'SCHULZE';
#$auth['privileged'][] = 'SCHMIDT';
#...

# external access for members of other clubs (optional)
#$auth['ext']['zat'] = true;

#
# You may add here definitions of parameters already defined in
# inc/confic.inc.php, to override those default settings with
# your preferred configuration.
#
# Parameters commonly mentioned here include:
#

# Storno allowed before (number of seconds)
# if set to -1, no storno at all is considered
#$storno_allowed_before =  3600 * 12;

# Maximal duration of booking period (number of seconds)
#$max_booking_period    = 86400 *  4;

# Default period for accounting reports (number of months)
#$accounting_period     = 3;

# During pre-production phase, a corresponding banner is displayed
# 0 = in production
# 1 = before production
# 2 = first production phase
#$production_status = 0;

?>
