<?php
  # in case this script is included within a function
  global $lang, $club_url, $area_url, $day, $month, $year;


  if ( ! $gl->isScrollingWeekView ) {
    # container for page "body", i.e. contents without header,
    # opened in print_header()
    ?>
      </div><!-- end of page body -->
    <?php
  }
?>
</div><!-- the whole page contents, incl. header and footer -->
<?php
  # this DIV lines up the trailer within the vertical flex layout of the
  # whole page (active only in mobile-friendly calendar view)
?>
<div class=mobileHidden>
<P>
<HR CLEAR="all">
<B><?= ( $gl->viewType == 'legacyDay' ? $lang['viewday']
                                      : $lang['viewweekfrom'] ) ?>:</B>
<?php

define("SECONDS_PER_WEEK", 7 * 86400);

# decide the starting date according to whether we're looking into
# the past, present, or future
# start a 2 o'clock to avoid DST switch problems
$todaystart   = mktime(2, 0, 0, date("m"), date("d"), date("Y"));
$viewdaystart = mktime(2, 0, 0, $month,    $day,      $year);
if ( $viewdaystart < $todaystart ||
     $viewdaystart > $todaystart + SECONDS_PER_WEEK )
  $ctime = $viewdaystart - SECONDS_PER_WEEK;
else
  $ctime = $todaystart;

$sep = ",";

for ( $i = -7; $i <= 7; $i++ )
{
  if ( $i == 7 ) $sep = "";
  echo "<a href=calendar.php$club_url$area_url" .
       "&year="  . date("Y", $ctime) .
       "&month=" . date("m", $ctime) .
       "&day="   . date("d", $ctime) . ">" .
       timeString($ctime, 2) . "</a>$sep\n";
  $ctime += 86400;
}

?>
<HR>
</P>
</div>
