<?php

require_once 'include.inc.php';
require_once 'week_day.inc.php';

#echo '<br>-' . strftime('%s', time())  . '-' .
#     '<br>-' . timeString(time(), (new IntlDatePatternGenerator)
#                                      ->getBestPattern('YYYYMMdd'))  . '-';
#exit;

# this also sets the view type preference
getAuthorised();

set_area_if_unset();
set_date_if_unset();

# set view type and some common characteristics
setCurrentViewtype();


# decide which calendar view script to include
switch ( $gl->viewType ) {
  # for meaning of values: see below
  case 'legacyWeekText':
  case 'legacyWeekGr':   $calScript = 'week';     break;
  case 'legacyDay':      $calScript = 'day';      break;
  default:               $calScript = 'calendar';
}


# everything else is done in here
require_once "$calScript.inc.php";

?>
