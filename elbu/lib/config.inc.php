<?php

# These are default settings.
#
# You shouldn't edit this file; to maintain your own settings,
# do so in file conf/common.inc.php - settings in that file
# override those made here, and they will not be overwritten
# by a software upgrade or reinstallation.
#
# To maintain club-specific settings, create a file conf/<club>.inc.php.


# this is necessary only unless this option is already set to this value
# in php.ini
ini_set('default_charset', 'UTF-8');

# should not be necessary unless mbstring.internal_encoding is set in php.ini
# to something different; we set it here for safety
mb_internal_encoding('UTF-8');


# These PHP standard objects will be filled with attributes later on in the
# diverse config files. Since creating such objects implicity raises a PHP
# warning and our own error handler is not yet active at that time,
# rather explicitly create these objects here in advance in order to
# suppress that PHP warning in the default PHP logfile
# (see also http://stackoverflow.com/questions/13323993/php-5-4-disable-warning-creating-default-object-from-empty-value)
$systemInfo            = new stdClass();
$extAccess             = new stdClass();
$extAccess->usageCond  = new stdClass();
$extAccess->usageNotes = new stdClass();
$zemtu                 = new stdClass();

#
# System-wide settings
#

# Log type switches
$logtype['adm'] = 1;
$logtype['aut'] = 1;
$logtype['dbg'] = 0;
$logtype['dbs'] = 1;
$logtype['ent'] = 1;
$logtype['err'] = 1;
$logtype['inf'] = 1;
$logtype['lck'] = 0;
$logtype['log'] = 1;
$logtype['php'] = 1;

$debug_concurrent_booking_check = 0;

# Start and end of day, NOTE: this is an hour value only (0-24).
$morningstarts = 0;
$eveningends   = 24;

# Show dates as "Jul 10" (default) or "10 Jul" ($dateformat = 1)
$dateformat = 1;

# begin week with Sunday (0) or Monday (1)
$weekstarts = 1;

# default start and end hours for new bookings (week view)
$default_start_hour = 10;
$default_end_hour   = 18;

# Searching parameters
$search['count'] = 20;

# Authentication settings - read AUTHENTICATION
$auth['realm'] = 'Carsharing Booking Center ' . mb_strtoupper($userclub) . ' ';
$auth['type']  = 'sql';

# Read Access: who may access the calendar
# 	every one without identification    = 0
#	only valid user with identification = 1
$auth['read_access']  = 1;

# Write Access: Change or delete right for calendar entries
#	only own entries (user=create_by)                    = 0
#	only belonging entries (user=create_by or user=name) = 1
#	every entry                                          = 2
#	admin rooms and areas: administrator                 = 3
# Comment: This permission control approach is conceptually nonsense
#          (setting admin rights as global constant?!) and obsolete,
#          as is function getWritable() in mrbs_auth.inc.php.
#          Both should be removed completely whenever the whole
#          permission concept is thoroughly revised.
$auth['write_access'] = 0;

# initialize empty arrays for certain lists
$auth['admin']      = array();
$auth['privileged'] = array();
$auth['ext']        = array();

# Resolution - ie what blocks can be booked.
# Default is half an hour - 1800 seconds
$resolution = 60 * 15;

# Maximum repeating entrys (max needed +1)
#$max_rep_entrys = 365 + 1;

#
# our own language and locale selection mechanism
#
$locale_list['de'] = array('de_DE.UTF-8', 'de_DE.UTF8', 'de_DE');
$locale_list['en'] = array('en_US.UTF-8', 'en_US.UTF8', 'en_US', 'C');

# this is the default language
$lang_set['tag'] = 'de';
#$lang_set['tag'] = 'en';

if ( ! empty($_SERVER['HTTP_ACCEPT_LANGUAGE']) )
  # sift through list of preferred languages and pick first supported one
  foreach ( explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']) as $lang_spec ) {
    # strip off all but the main language tag itself
    $main_lang_spec_lc
       = mb_strtolower(preg_replace('/[^a-z].*/ui', '', $lang_spec));

    # select supported languages  
    switch ( $main_lang_spec_lc ) {
      case 'en':
      case 'de':
        $lang_set['tag'] = $main_lang_spec_lc; break 2;
    }
  }

#$lang_set['tag'] = 'en'; # FOR TESTING ONLY

require "lang.$lang_set[tag]"; # import language-dependent texts

setlocale(LC_ALL, $locale_list[$lang_set['tag']]);
ini_set('intl.default_locale', setlocale(LC_ALL, 0)); # for IntlDateFormatter

$gl->lang_set = $lang_set;
$gl->lang     = $lang; # no reference possible, but a copy is okay here, too


# set global "action number" for filtering concurrent log messages
# across different log files
# use seconds and tenths of seconds; this should suffice
list($msec, $sec) = explode(' ', microtime());
$thread_num = date('s', $sec) . (int)($msec * 10);
unset($msec); unset($sec);


#
# Settings overridable per club
#
$confirm_booking = 1;

# Storno allowed before (number of seconds)
# Defines the amount of time in seconds, which must exist before 
# start_time of entry, to allow a storno-free delete/change of booking
# Default is 8 h
# if set to -1, no storno at all is considered
$storno_allowed_before =  3600 *  8;

# if set, the charged storno time of a deleted/changed booking is truncated
# to the storno period duration (i.e. $storno_allowed_before), counting
# from the point of time of the deletion/cancellation; if unset, the whole
# booking period is charged for storno
$truncate_storno = 0;

# Maximal duration of booking period         (number of seconds)
# Default 4 days
$max_booking_period    = 86400 *  4;

# Warn if booking lies too far in the future (number of days)
$warn_future_days      = 30;

# Default period for accounting reports      (number of months)
$accounting_period     = 3;

# default accounting period selection: 0 = last, 1 = current
$acct_period_offset = 0;

# permissions for actions on bookings that are not your own ones
# default: everybody's allowed to do everything
$auth['create_for_others'] = 1; # 0 = only for yourself
				# 1 = for all users
$auth['delete_for_others'] = 2; # 0 = only for own bookings
				# 1 = for bookings created by yourself
				# 2 = for all bookings
$auth['change_for_others'] = 2; # 0 = only for own bookings
				# 1 = for bookings created by yourself
				# 2 = for all bookings
$auth['read_details']      = 3; # 0 = only for own bookings
				# 1 = for bookings created by yourself
				# 2 = for all bookings of your club
				# 3 = for all bookings

# during pre-production phase, a corresponding banner is displayed
# 0 = in production
# 1 = before production
# 2 = first production phase
$production_status = 0;

# different reporting and logging formats according to admins' taste
$logging_format           = 1;
$reporting_format         = 1;
$reporting_legacy_charset = TRUE;   # ISO-8859-15; FALSE -> UTF-8
$reporting_by_end_time    = FALSE;
$reporting_ext_user       = FALSE;  # for external bookings, prepend user login
                                    # to description field in booking report
$reporting_descr_maxlen   = 0;      # if > 0, truncate booking description
                                    # in report to that many characters
                                    # including a trailing "..."
#$report_line_sep         = "\r\n"; # to enforce Windows-style line endings
			 	    # independent of used browser platform

# club's official name and homepage URL
$club_name = 'Default Carsharing Club';
$club_home = '';

# info link; implies per-user "news seen" timestamp maintenance
$info_link = FALSE;


#
# Inclusion of more specific configuration files
# (Would be nice to have a function for that recurring
# "if ( file_exists(...) ) include ...", but that way, all config variables set
# within the file would be local, and there's no easy way to circumvent
# this--alas!
# The loop over the config files is only second choice but hopefully still more
# elegant and efficient than writing out the conditional include for every file
# separately.)
#
foreach ([# settings for all system instances, may override default settings
	  "$cfg_path_global/config.inc.php",
	  # instance-specific settings, may override global settings
	  "$cfg_path_local/config.inc.php",
	  # club-specific settings, may override system settings
	  "$cfg_path_clubs/$club.inc.php",
	  # userclub-specific settings, may override all other settings
	  "$cfg_path_clubs/$userclub-user.inc.php"]
	  as $configFile ) {
  if ( file_exists($configFile) ) include $configFile;
}
unset($configFile);

#
# Settings depending on individual configuration
#

# superuser has admin rights for all clubs
$auth['admin'][] = $auth['su_id'];

?>
