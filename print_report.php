<?php

require 'include.inc.php';


#
# helper function: transcode text to Latin-1
# if that legacy charset is requested for the report file
#
function reportEncode($text) {
  global $reporting_legacy_charset;

  if ( $reporting_legacy_charset )
    # Latin-1 requested
    return UConverter::transcode($text, 'ISO-8859-15', 'UTF-8',
                                        # replacement for non-latin-1 chars
                                        ['to_subst' => '?']);
    
  else
    # UTF-8 requested -> since that is our internal encoding anyway,
    # no transcoding is necessary
    return $text;
} # function reportEncode()


#
# helper function: print out a single report line for given booking $b
#
function print_report_line($b, $charge_time_flag = ' ') {
  global $reporting_format, $reporting_ext_user, $report_line_sep,
         $reporting_descr_maxlen,
         $club, $room_id, $external_member_no;

  #
  # preprocess booking description if requested by configuration
  #
  $descriptionCooked = $b['description'];
  
  if ( $reporting_ext_user && $b['userclub'] != $club )
    # external booking: prepend external user login to description
    $descriptionCooked = $b['name']
                         # insert space unless description empty
                       . ( $descriptionCooked != ''
                              ? " $descriptionCooked" : '' );

  if ( $reporting_descr_maxlen > 0 &&
       $reporting_descr_maxlen < mb_strlen($descriptionCooked) )
    # truncate description (as to avoid further truncation during later
    # processing) and append ellipsis
    $descriptionCooked = mb_substr($descriptionCooked, 0,
                                   $reporting_descr_maxlen - 3) . '...';


  #
  # assemble booking entry for report
  #
  switch ( $reporting_format ) {
    case 4:  # XML-based (NO LONGER USED NOR MAINTAINED)
      echo '  <buchung' .
	   ' fahrzeug="'          . myQuote($b['room_name']) .
	   '" fahrzeugId="'       . $b['room_id'] .
	   '" fahrzeugVerein="'   . mb_strtoupper($club) .
	   '" buchungsID="'       . $b['id'] .
	   '" datumVon="'         . date('Y-m-d H:i:s', $b['start_time']) .
	   '" datumBis="'         . date('Y-m-d H:i:s', $b['trip_end']) .
	   '" nutzer="'           . $b['name'] .
	   '" nutzerVerein="'     . mb_strtoupper($b['userclub']);
      if ( $b['create_by'] != $b['name'] )
	echo '" bucher="'         . $b['create_by'] .
	     '" bucherVerein="'   . mb_strtoupper($b['userclub']);
      if ( $b['storno'] )
	echo '" status="'         . ( $b['storno'] == 1 ? 'S' : 'E' )
				  . $charge_time_flag;
      if ( $descriptionCooked != '' )
	echo '" bemerkung="'      . myQuote($descriptionCooked);
      echo "\"/>$report_line_sep";
      break;

    case 3:  # formerly used by CSU (now CMS)
      # NOTE: since neither str_pad() nor str_pad() support multibyte encoding,
      # this has to be reworked completely if ever used again
      echo str_pad('BUCHDAT',   7) . ',' .
	   #strftime('%d.%m.%y,%H:%M:%S,', $b['updated']) . # PHP < 8.0
           timeString($b['updated'], 'dd.MM.yy,HH:mm:ss,') .
	   str_fit(mb_strtoupper($club), 15) . ',' .
	   str_fit($b['create_by'],      15) . ',' .
	   str_fit($b['name'],           15) . ',' .
	   str_fit(toUpperCaseGermanDoubleS($b['room_name']), 10) . ',' .
	   ( $b['storno'] > 0 ? 'X' : ' ' ) . ',' .
	   #strftime('%d.%m.%y,%H:%M:%S', $b['start_time']) . ',' . # PHP < 8.0
	   #strftime('%d.%m.%y,%H:%M:%S', $b['trip_end'])   . ',' . # PHP < 8.0
           timeString($b['start_time'], 'dd.MM.yy,HH:mm:ss') . 
           timeString($b['trip_end'],   'dd.MM.yy,HH:mm:ss') .
	   str_pad($b['id'], 6, '0', STR_PAD_LEFT) . ',' .
	   '"' . str_fit($descriptionCooked,     25) . '"' .
	   $report_line_sep;
      break;

    case 2:  # used by WAT
      #if ( $room_id == 'all' )
      #  # NOTE: since str_pad() does not support multibyte encoding,
      #  # this has to be reworked if ever used again
      #  echo str_pad(toUpperCaseGermanDoubleS($room_name), 10);
      echo reportEncode(
             implode(';', [ # the booking table columns
                            $b['name'],
                            ( $b['storno'] > 0 ? 'X' : '' ),
                            # PHP < 8.0
                            #strftime('%d.%m.%y;%H:%M', $b['start_time']),
                            #strftime('%d.%m.%y;%H:%M', $b['trip_end']),
                            timeString($b['start_time'], 'dd.MM.yy;HH:mm'),
                            timeString($b['trip_end'],   'dd.MM.yy;HH:mm'),
                            $descriptionCooked ])) .
	   $report_line_sep;
      break;

    case 1:  # used by VAT, new format
      echo reportEncode(
             implode("\t",
                     [ # the booking table columns
                       toUpperCaseGermanDoubleS($b['room_name']),
                       sprintf('%d', $b['room_id']),
                       #strftime('%d.%m.%y %H:%M:%S', $b['updated']) .
                       #     '               ',
                       sprintf('%d', $b['id']),
                       # PHP < 8.0
                       #strftime('%d.%m.%y %H:%M:%S', $b['start_time']),
                       #strftime('%d.%m.%y %H:%M:%S', $b['trip_end']),
                       timeString($b['start_time'], 'dd.MM.yy HH:mm:ss'),
                       timeString($b['trip_end'],   'dd.MM.yy HH:mm:ss'),
                       ( $b['userclub'] == $club
                           ? '' : mb_strtoupper($b['userclub']) ),
                       $b['name'],
                       ( $b['userclub'] == $club
                           ? $b['account']
                           : ( ($ext_member_no =
                                   $external_member_no[$b['userclub']]) != NULL
                                 ? $ext_member_no
                                 : '' ) ),
                       ( $b['storno']
                          ? ( $b['storno'] == 1 ? 'S' : 'E' ) .
                            $charge_time_flag
                          : '' ),
                       $b['create_by'],
                       '0',
                       $descriptionCooked ])) .
           $report_line_sep;
      break;

    case 999:  # formerly used by VAT
      if ( $room_id == 'all' )
        # NOTE: since str_pad() does not support multibyte encoding,
        # this has to be reworked if ever used again
	echo str_pad(toUpperCaseGermanDoubleS($b['room_name']), 10) . ' ' .
	     sprintf('%3d ', $b['room_id']);
      #echo strftime('%d.%m.%y %H:%M:%S', $b['updated']) .
      #     '               ';
      echo sprintf('%6d ', $b['id']) .
	   #strftime('%d.%m.%y %H:%M:%S ', $b['start_time']) . # PHP < 8.0
	   #strftime('%d.%m.%y %H:%M:%S ', $b['trip_end'])   . # PHP < 8.0
           timeString($b['start_time'], 'dd.MM.yy HH:mm:ss ') .
           timeString($b['trip_end'],   'dd.MM.yy HH:mm:ss ') .
	   str_fit($b['name'],   14) . ' ' .
	   ( $b['storno'] > 0 ? 'X' : ' ' ) . ' ' .
	   str_fit($descriptionCooked,   24) . ' ' .
	   str_fit($b['create_by'], 14) .
	   $report_line_sep;
      break;

    default:  # dummy format as fallback (YET TO BE TESTED)
      echo reportEncode(
             implode("\t",
                     [ # the booking table columns
                       #strftime('%c', $b['start_time']), # PHP < 8.0
                       #strftime('%c', $b['trip_end']),   # PHP < 8.0
                       #strftime('%c', $b['updated']),    # PHP < 8.0
                       timeString($b['start_time'], 'dd.MM.yy HH:mm:ss'),
                       timeString($b['trip_end'],   'dd.MM.yy HH:mm:ss'),
                       timeString($b['updated'],    'dd.MM.yy HH:mm:ss'),
                       $b['name'],
                       $b['description'],
                       ( $b['storno'] > 0 ? 'X' : ' ' ) ])) .
           $report_line_sep;
  }
} # function print_report_line


#
# processing starts here
#
getAuthorised(USER_LEVEL_ADMIN);


# compute start and end time
$report_start
  = mktime(0, 0, 0, check_arg('start_month', '/^\d+$/',    1),
		    check_arg('start_day',   '/^\d+$/',    1),
		    check_arg('start_year',  '/^\d+$/', 1970));
$report_end_inclusive
  = mktime(0, 0, 0, check_arg('end_month',   '/^\d+$/',    1),
		    check_arg('end_day',     '/^\d+$/',    1),
		    check_arg('end_year',    '/^\d+$/', 1970));
$report_end  = $report_end_inclusive + 86400;


# retrieve room and owner selection
      $room_id   = check_arg('room_id',   '/^\d+$/');
if ( ($sel_owner = check_arg('sel_owner')) == 'all' ) $sel_owner = NULL;


#
# gather booking entries
#
switch ( mb_strtolower($club) ) {
  case 'vat':
    $order_by = 'id, start_time';
    break;
  default:
    $order_by = 'start_time, end_time';
}
# choose booking selection for accounting period by either start time or
# end time
if ( $reporting_by_end_time )
  $startOrEndTimeField = 'end_time';
else
  $startOrEndTimeField = 'start_time'; # Default

$res =
  db_query("select * from `entry_complete`
	     where club                  = '$club'
	       and $startOrEndTimeField >= $report_start
	       and $startOrEndTimeField <  $report_end" .
	       ( $room_id   ? " and room_id =  $room_id"    : '' ) .
	       ( $sel_owner ? " and name    = '" .
                                db_escape_string($sel_owner) . "'"
			    : '' ) .
	   " order by $order_by");

# retrieve set of bookings overlapping each other
$overlap_res =
  db_query("SELECT old.id         AS old_id,
		   new.id         AS id,         new.name     AS name,
		   new.start_time AS start_time, new.end_time AS end_time,
                   new.trip_end   AS trip_end
	      FROM `entry` AS old
	      JOIN `entry` AS new
		ON old.club       = new.club
	       AND old.room_id    = new.room_id
	       AND old.id         < new.id
	       AND old.start_time < new.end_time
               AND old.end_time   > new.start_time
	     WHERE old.club                  = '$club'
	       AND old.$startOrEndTimeField >= $report_start
	       AND old.$startOrEndTimeField <  $report_end
	     ORDER BY old.id, new.start_time, new.end_time");

# create data structure for later access
$overlap = array();
while ( $row = $overlap_res->fetch_assoc() ) {
  # this special action on an empty trip_end value
  # can be dropped as soon as no old bookings exist any longer
  if ( empty($row['trip_end']) )
    # no separate booking end time specified -> set to e-charging end time
    $row['trip_end'] = $row['end_time'];

  $overlap[$row['old_id']][] = $row;
}

logmsg(dbg, 2, 'Overlap: ' . logArray($overlap));


header('Content-type: text/plain' .
       ($reporting_legacy_charset ? '; charset=ISO-8859-15' : ''));
header('Content-Disposition: attachment; ' .
       'filename="' .
       ( $room_id   ? getRoomName($room_id) . '_' : '' ) .
       ( $sel_owner ? "{$sel_owner}_"             : '' ) .
       #strftime('%Y%m%d', $report_start) . '_' .   # PHP < 8.0
       #strftime('%Y%m%d', $report_end_inclusive) . # PHP < 8.0
       timeString($report_start,         'yMMdd') . '_' .
       timeString($report_end_inclusive, 'yMMdd') .
       '.txt"');


if ( ! isset($report_line_sep) ) {
  # determine type of line break appropriate for client OS
  if ( browserType('Windows') )
    $report_line_sep = "\r\n";
  else
    $report_line_sep = "\n";
}


#
# report header
#
switch ( $reporting_format ) {
  case 4:  # XML-based (NO LONGER USED NOR MAINTAINED)
    echo '<export verein="' . mb_strtoupper($club) .
	 '" datum="'        . date('Y-m-d H:i:s', $now) .
	 '" datumVon="'     . date('Y-m-d H:i:s', $report_start) .
	 '" datumBis="'     . date('Y-m-d H:i:s', $report_end) .
	 '"';
    if ( $room_id   ) echo " fahrzeugId=\"$room_id\" fahrzeug=\"" .
				    reportEncode(getRoomName($room_id)) . '"';
    if ( $sel_owner ) echo " nutzer=\"$sel_owner\"";
    echo ">$report_line_sep";
    break;

  default:
    echo '# Accounting data: ';
    if ( $room_id )    echo reportEncode(getRoomName($room_id));
    else               echo 'all ' . mb_strtoupper($club) . ' rooms';
    echo ' / ';
    if ( $sel_owner )  echo reportEncode($sel_owner);
    else               echo 'all ' . mb_strtoupper($club) . ' users';
    
    $odatePatGen = new IntlDatePatternGenerator;
    $dateFormatPattern = $odatePatGen->getBestPattern('YYYYMMdd');
    $timeFormatPattern = $odatePatGen->getBestPattern('eeeYYYYMMMddjmmssz');
        
    echo ', ' .
	 #strftime('%x', $report_start) . # PHP < 8.0
         timeString($report_start, $dateFormatPattern) .
	 ' to ' .
	 #strftime('%x', $report_end_inclusive) . # PHP < 8.0
         timeString($report_end_inclusive, $dateFormatPattern) .
	 $report_line_sep;
    echo '# Report started: ' .
         #strftime('%c') . # PHP < 8.0
         timeString(time(), $timeFormatPattern) . $report_line_sep;
    echo str_repeat('#', 80) . $report_line_sep;
}


#
# report body
#
while ( $b = $res->fetch_assoc() ) {
  # this special action on an empty trip_end value
  # can be dropped as soon as no old bookings exist any longer
  if ( empty($b['trip_end']) )
    # no separate booking end time specified -> set to e-charging end time
    $b['trip_end'] = $b['end_time'];

  if ( in_array($club, array('csu', 'eat')) )
    # "raw" report format, no overlap processing
    print_report_line($b);

  else {
    # report format with booking overlap processing
    if ( $b['storno'] ) {
      # determine whether booking duration has to be truncated to
      # storno period duration; put result in $storno_end_time
      if ( $truncate_storno )
	# retrieve cancellation fee ending time
	# (i.e. cancellation time + cancellation fee duration), rounded up
	# to the time resolution grid
	# (here we assume that the MySQL timestamp data value - i.e. the
	# number of seconds since the Unix epoch - ignores leap seconds,
	# so that when we round to whole multiples of the resolution value
	# we exactly hit the time grid)
	$storno_end_time =
	  min($b['trip_end'], # truncate only if booking is longer
	      ceil(($b['updated'] + $storno_allowed_before) / $resolution)
	      * $resolution);
      else # don't truncate storno time
	$storno_end_time = $b['trip_end'];
	
      # analyze booking overlaps
      if ( isset($overlap[$b['id']]) ) {
	$b_run = $b; # booking copy for passing data to output function
	
	# walk through overlapping bookings and detect non-overlapped periods
	$start_run = $b['start_time'];
	foreach ( $overlap[$b['id']] as $ob ) {
	  if ( $ob['start_time'] >= $storno_end_time )
	    # already passed the end time of storno calculation
	    # --> finish overlap processing
	    break;
	  
	  if ( $ob['start_time'] > $start_run ) {
	    # we've passed a non-overlapped period
	    # output non-overlapped period row
	    $b_run['start_time'] = $start_run;
	    $b_run['trip_end']   = min($ob['start_time'], $storno_end_time);
	    print_report_line($b_run, 'T');
	  } # non-overlapped period processing
	
	  # advance start time of next period to examine
	  # only if overlapping booking ends farther in the future
	  if ( $start_run < $ob['trip_end'] ) $start_run = $ob['trip_end'];
	} # loop over overlapping bookings
    
	# add non-overlapped period row if booking ends non-overlapped
	if ( $start_run < $storno_end_time ) {
	  $b_run['start_time'] = $start_run;
	  $b_run['trip_end']   = $storno_end_time;
	  print_report_line($b_run, 'T');
	}
      } # if overlaps exist
      
      else
	# booking cancelled, but no overlaps
	if ( $storno_end_time < $b['trip_end'] ) {
	  # truncated to storno period
	  $b_run = $b; # booking copy for passing data to output function
	  $b_run['trip_end'] = $storno_end_time;
	  print_report_line($b_run, 'T'); # 'T' = part of booking time only
	}
	else # no truncation -> output original booking
	  print_report_line($b, 'Z');
    } # if booking cancelled
    
    else
      # active booking, simply output it
      print_report_line($b);
  } # report format with processing of booking overlaps
} # report body (= loop over selected bookings)



#
# report trailer
#
switch ( $reporting_format ) {
  case 4:  # XML-based (NO LONGER USED NOR MAINTAINED)
    echo "</export>$report_line_sep";
    break;
  default:
    echo str_repeat('#', 80) . $report_line_sep;
    echo '# Report finished: ' .
         #strftime('%c') . # PHP < 8.0
         timeString(time(), $timeFormatPattern) . $report_line_sep;
}

?>
