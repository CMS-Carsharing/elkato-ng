<?php


# format a table for displaying a booking dataset
function showBooking($b, $show_creation_data = FALSE) {
  global $club, $lang, $storno_allowed_before,
	 $truncate_storno, $resolution, $htmlEntit;

  $detailsAllowed = authCheckBookingReadDetails($b);
  
  echo "<table border cellpadding=4 cellspacing =0><tr><td><table>\n";
  showTableRow($lang['room'],
	       $htmlEntit($b['room_name'])  . ' (' .
	       $htmlEntit($b['room_descr']) . ')');
  showTableRow($lang['namebooker'],
	       $htmlEntit(printBookedFor($b) .
			    ' (' . $b['user_descr'] . ')'),
	       $detailsAllowed);
  showTableRow($lang['start_date'], timeString($b['start_time'], 3));
  showTableRow($lang['end_date'],   timeString($b['trip_end'],   3));
  showTableRow($lang['duration'],
	       durationString($b['trip_end'] - $b['start_time']));
  if ( $b['trip_end'] != $b['end_time'] )
    # Ladezeit geplant -> diese nun ausgeben
    showTableRow($lang['charge_to'], timeString($b['end_time'],   3));
  showTableRow($lang['description'],
	       $htmlEntit($b['description']),
	       $detailsAllowed);
  showTableRow($lang['booking_no'], $b['id']);
  if ( $b['zemtu_id'] && authGetUserLevel(true) >= USER_LEVEL_ADMIN )
    # Zemtu booking ID is shown to internal administrators only
    showTableRow('Zemtu-ID', $b['zemtu_id']);

  if ( $show_creation_data ) {
    echo '<tr><td>&nbsp;</td></tr>
	  <tr><td colspan=2><b>' .
	  ( $b['storno']
	    ? '<font color=red>' .
	      ( $b['storno'] == 2 ? $lang['booking_replaced']
				  : $lang['booking_cancelled'] ) . '</font>'
	    : $lang['created_hd'] ) .
	 "</b></td></tr>\n";
    showTableRow($lang['createdby'],  $htmlEntit($b['create_by']),
		 $detailsAllowed);
    showTableRow($lang['lastupdate'], timeString($b['updated'], 3));
  }

  echo "</table></td></tr>\n";

  # detail info about cancellation fee
  #
  if ( $b['storno'] && $detailsAllowed ) {
    ?>
      <tr><td>
	<table>
	  <tr><td colspan=4>
		<h4 style="margin-top: 0">
                  <?= $lang['cancel_fee_info_header'] ?>:</h4></td></tr>
	  <tr><td><b><?= $lang['cancel_fee_info_from_hd'] ?></b></td>
	      <td><b><?= $lang['cancel_fee_info_to_hd'] ?></b></td>
	      <td><b><?= $lang['cancel_fee_info_status_hd'] ?>&nbsp;&nbsp;
                     </b></td>
	      <td><b><?= $lang['cancel_fee_info_duration_hd'] ?></b></td></tr>
	  <!-- doesn't really look great in IE ...
	  <tr><td colspan=4><hr></td></tr>
	  -->
    <?php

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
      
    # retrieve overlapping bookings
    $overlap_res =
      db_query("SELECT *
		  FROM `entry`
		 WHERE club    = '$club'
		   AND id      > $b[id]
		   AND room_id = $b[room_id]
		   AND NOT ( $b[start_time] >=         end_time OR
				start_time  >= $storno_end_time )
		 ORDER BY start_time, end_time");

    # walk through overlapping bookings and compute overlap periods
    $start_run = $b['start_time'];
    $charged_duration = 0;
    
    while ( $ob = $overlap_res->fetch_assoc() ) {
      if ( $ob['start_time'] > $start_run ) {
	# we've passed a non-covered period, entering a covered period
	#
	# flush preceding covered period row, if present
	if ( $start_run > $b['start_time'] ) {
	  ?>
	    <tr>
	      <td><?= timeString($covered_start, 6) ?>&nbsp;&nbsp;</td>
	      <td><?= timeString($start_run,     6) ?>&nbsp;&nbsp;</td>
	      <td><?= $overlap_list ?>
	      </td>
	      <td></td>
	    </tr>
	  <?php
	}

	# output non-covered period row	
	$this_duration     = $ob['start_time'] - $start_run;
	$charged_duration += $this_duration;
	?>
	  <tr>
	    <td><?= timeString($start_run,        6) ?>&nbsp;&nbsp;</td>
	    <td><?= timeString($ob['start_time'], 6) ?>&nbsp;&nbsp;</td>
	    <td><?= $lang['cancel_fee_info_no_overlap'] ?></td>
	    <td><?= durationString($this_duration, 1) ?></td>
	  </tr>
	<?php

	# start memorizing output for new covered period row
	$covered_start = $ob['start_time'];
	$overlap_list  = print_overlap_ref($ob);

      } else { # $ob['start_time'] <= $start_run, i.e. in mid of overlap
	if ( $start_run == $b['start_time'] ) {
	  # start memorizing output for first covered period row
	  $covered_start = $start_run;
	  $overlap_list  = print_overlap_ref($ob);
	} else
	  # only add overlapping booking to output list
	  $overlap_list .= '<br>' . print_overlap_ref($ob) . "\n";
      } # overlap distinction

      # advance start time of next period to examine
      # only if overlapping booking ends farther in the future
      if ( $start_run < $ob['end_time'] ) $start_run = $ob['end_time'];
    } # loop over overlapping bookings

    # flush preceding covered period row, if any present at all
    if ( $start_run > $b['start_time'] ) {
      ?>
	<tr>
	  <td><?= timeString($covered_start,        6) ?>&nbsp;&nbsp;</td>
	  <td><?= timeString(min($start_run,
				 $storno_end_time), 6) ?>&nbsp;&nbsp;</td>
	  <td><?= $overlap_list ?>
	  </td>
	  <td></td>
	</tr>
      <?php
    }

    # add non-covered period row if booking ends non-overlapped
    if ( $start_run < $storno_end_time ) {
      $this_duration     = $storno_end_time - $start_run;
      $charged_duration += $this_duration;
      ?>
	<tr>
	  <td><?= timeString($start_run,       6) ?>&nbsp;&nbsp;</td>
	  <td><?= timeString($storno_end_time, 6) ?>&nbsp;&nbsp;</td>
	  <td><?= $lang['cancel_fee_info_no_overlap'] ?></td>
	  <td><?= durationString($this_duration, 1) ?></td>
	</tr>
      <?php
    }

    # add trailing storno-free row if booking exceeds storno period
    if ( $storno_end_time < $b['trip_end'] ) {
      ?>
	<tr>
	  <td><?= timeString($storno_end_time, 6) ?>&nbsp;&nbsp;</td>
	  <td><?= timeString($b['trip_end'],   6) ?>&nbsp;&nbsp;</td>
	  <td><?= $lang['cancel_fee_info_not_billable'] ?>&nbsp;&nbsp;</td>
	  <td></td>
	</tr>
      <?php
    }

    ?>
	  <tr>
	    <td colspan=3></td><td><hr></td>
	  </tr>
	  <tr>
	    <td colspan=3 align=right><b>
                <?= $lang['cancel_fee_info_total_hd'] ?>:&nbsp;&nbsp;</b></td>
	    <td><b><?= durationString($charged_duration, 1) ?></b></td>
	  </tr>
	</table>
      </td></tr>
    <?php
  } # detail info about cancellation fee

  echo "</table>\n";
}


function showTableRow($header, $contents, $isAllowed = true) {
  global $lang;

  echo "<tr><td nowrap><b>$header:</b></td>
	    <td nowrap>" . ( $isAllowed ? $contents
					: $lang['not_available'] ) .
	    "</td></tr>\n";
}


# helper for cancellation fee table: output booking reference with link
function print_overlap_ref($ob) {
  global $url_args, $htmlEntit;

  return "<a href=\"view_entry.php$url_args&id=" . $ob['id'] . "\">" .
	   timeString($ob['start_time'], 6) . '&nbsp;-&nbsp;' .
	   timeString($ob['end_time'], 6) . '&nbsp;&nbsp;' .
	   "(Nr.&nbsp;$ob[id])" .
	   (authCheckBookingReadDetails($ob)
	      ? '&nbsp;&nbsp;' . $htmlEntit(printBookedFor($ob))
	      : '') .
	 '</a>&nbsp;';
}


?>
