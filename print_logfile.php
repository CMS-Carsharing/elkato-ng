<?php

require 'include.inc.php';

getAuthorised(USER_LEVEL_ADMIN);


# parse arguments
$from = check_arg('from', '/^\d+$/', time());
$to   = check_arg('to',   '/^\d+$/', time());
$from_month = date('m', $from);
$from_year  = date('Y', $from);
$to_month   = date('m', $to  );
$to_year    = date('Y', $to  );


header('Content-type: text/plain');
#header('Content-Disposition: attachment; ' .
#       'filename=' . $logfile['booking_prefix']
#		   . $logfile['booking_suffix']);
header('Content-Disposition: attachment; filename=logfile.txt');


# determine type of line break appropriate for client OS
if ( browserType('Windows') )
  $line_sep = "\r\n";
else
  $line_sep = "\n";


#
# printout header
#
$timeFormatPattern =
    (new IntlDatePatternGenerator)->getBestPattern('eeeYYYYMMMddjmmss');

echo '# ' . mb_strtoupper($club) . ' activity log, '
     . timeString($from, 'MM.y') . ' to ' . timeString($to, 'MM.y') . $line_sep;
echo '# Printout started: ' .
     # strftime('%c') . # PHP < 8.0
     timeString(time(), $timeFormatPattern) . $line_sep;
echo str_repeat('#', 80) . $line_sep;

#
# concatenation of logfiles
#
$month_count = $from_month;
$year_count  = $from_year;
while (      $year_count  <= $to_year
	&& ( $year_count  <  $to_year ||
	     $month_count <= $to_month ) ) {
  if ( file_exists($f = booking_logfile($year_count, $month_count)) ) {
    # here, a client OS newline type distinction would be elegant
    if ( $line_sep == "\n" )
      # Unix-style client -> transmit file unchanged
      readfile($f);
    else {
      # DOS-style client -> replace line breaks by ones expected by client
      if ( $f = fopen($f, 'r') ) {
	while ( $line = fgets ($f) )
	  echo mb_substr($line, 0, -1) , $line_sep;
	fclose($f);
      } else
	logmsg(err, 1, "Could not open booking logfile \"$f\" for reading");
    }
  }
  else
    echo str_repeat('#', 80) . $line_sep .
	 "#$line_sep" .
	 "# Logfile for $month_count.$year_count is missing!\n" .
	 "#$line_sep" .
	 str_repeat('#', 80) . $line_sep;
  
  if ( $month_count < 12 )
    $month_count++;
  else {
    $month_count = 1;
    $year_count++;
  }
}


#
# trailer
#
echo str_repeat('#', 80) . $line_sep;
echo '# Printout finished: ' .
     # strftime('%c') . # PHP < 8.0
     timeString(time(), $timeFormatPattern) . $line_sep;
