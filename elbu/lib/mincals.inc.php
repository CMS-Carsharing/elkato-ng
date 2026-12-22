<?php
function minicals() {
  global $year, $month, $day, $area;

// PHP Calendar Class
//  
// Copyright David Wilkinson 2000. All Rights reserved.
// 
// This software may be used, modified and distributed freely
// providing this copyright notice remains intact at the head 
// of the file.
//
// This software is freeware. The author accepts no liability for
// any loss or damages whatsoever incurred directly or indirectly 
// from the use of this script.
//
// URL:   http://www.cascade.org.uk/software/php/calendar/
// Email: davidw@cascade.org.uk

class Calendar
{
    var $month;
    var $year;
    var $day;
    var $h;


    # since PHP 7 on the development system (2016-12-29) no longer this ...    
    #function Calendar($day, $month, $year, $h)
    # ... but that way
    function __construct($day, $month, $year, $h)
    {
        $this->day   = $day;
        $this->month = $month;
        $this->year  = $year;
        $this->h     = $h;
    }
   
    
    function getCalendarLink($month, $year)
    {
        return "";
    }
    
   function getDateLink($day, $month, $year) {
      global $club_url, $area_url;
      
      return "calendar.php$club_url$area_url&year=$year&month=$month&day=$day";
   }
    

    function getDaysInMonth($month, $year)
    {
        if ($month < 1 || $month > 12)
        {
            return 0;
        }
    
        $days = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
   
        $d = $days[$month - 1];
   
        if ($month == 2)
        {
            // Check for leap year
            // Forget the 4000 rule, I doubt I'll be around then...
        
            if ($year%4 == 0)
            {
                if ($year%100 == 0)
                {
                    if ($year%400 == 0)
                    {
                        $d = 29;
                    }
                }
                else
                {
                    $d = 29;
                }
            }
        }
    
        return $d;
    }

    function getFirstDays()
    {
      global $weekstarts;

//      $basetime = mktime(12,0,0,6,11,2000);
      $basetime = mktime(12,0,0,6,11 + ($weekstarts == 1),2000);

      # this initialization of a static variable by a non-constant expression
      # works as of PHP 8.1 (although the PHP doc says it's as of 8.3,
      # see https://www.php.net/manual/en/language.variables.scope.php#language.variables.scope.static)
      static $oDateFormatter = new IntlDateFormatter(NULL,
                                                     IntlDateFormatter::FULL,
                                                     IntlDateFormatter::FULL,
                                                     NULL, NULL,
                                                     'ccccc');
      
      for($i = 0, $s = ""; $i < 7; $i++)
      {
         $show = $basetime + ($i * 24 * 60 * 60);
         #$fl = mb_substr(strftime('%a',$show),0,1);
         $fl = $oDateFormatter->format($show);
        	$s .= "<td align=center valign=top class=calendarHeader>$fl</td>\n";
      }
      return $s;
    }

    function getHTML()
    {
        global $weekstarts;
        $s = "";
        
    	$daysInMonth = $this->getDaysInMonth($this->month, $this->year);
    	$date = mktime(12, 0, 0, $this->month, 1, $this->year);
    	
        # this initialization of a static variable by a non-constant
        # expression works as of PHP 8.1 (although the PHP doc says it's
        # as of 8.3, see https://www.php.net/manual/en/language.variables.scope.php#language.variables.scope.static)
        static $oDateFmtDayOfWeek =
            new IntlDateFormatter(NULL,
                                  IntlDateFormatter::FULL,
                                  IntlDateFormatter::FULL,
                                  NULL, NULL,
                                  'c');
	  	#$first = strftime("%w",$date); # PHP < 8.0
                # IntlDateFormatter sets Sunday = 7,
                # thus modulo 7 to mimic strftime's day-of-week counting mode
                $first = $oDateFmtDayOfWeek->format($date) % 7;
//    	$first = strftime("%u",$date);
//		$first = ($weekstarts == 1) ? strftime("%w", $date) : strftime("%u", $date);

        static $oDateFmtMonthName =
            new IntlDateFormatter(NULL,
                                  IntlDateFormatter::FULL,
                                  IntlDateFormatter::FULL,
                                  NULL, NULL,
                                  'MMMM');
    	#$monthName = strftime("%B",$date); # PHP < 8.0
    	$monthName = $oDateFmtMonthName->format($date);
    	
    	$prevMonth = $this->getCalendarLink($this->month - 1 >   0 ? $this->month - 1 : 12, $this->month - 1 >   0 ? $this->year : $this->year - 1);
    	$nextMonth = $this->getCalendarLink($this->month + 1 <= 12 ? $this->month + 1 :  1, $this->month + 1 <= 12 ? $this->year : $this->year + 1);
    	
    	$s .= "<table class=calendar>\n";
    	$s .= "<tr>\n";
    	//$s .= "<td align=center valign=top>" . (($prevMonth == "") ? "&nbsp;" : "<a href=\"$prevMonth\">&lt;&lt;</a>")  . "</td>\n";
    	$s .= "<td align=center valign=top class=calendarHeader colspan=7>$monthName&nbsp;$this->year</td>\n"; 
    	//$s .= "<td align=center valign=top>" . (($nextMonth == "") ? "&nbsp;" : "<a href=\"$nextMonth\">&gt;&gt;</a>")  . "</td>\n";
    	$s .= "</tr>\n";
    	
    	$s .= "<tr>\n";
        $s .= $this->getFirstDays();
    	$s .= "</tr>\n";
    	
//    	$d = 1 - $first;
//    	$d = ((($weekstarts == 1) ? -6 : -7 ) - $first) % 7;
		$starts = array ( 0 => array ( 0 => 1,
		                               1 => 0,
									   2 => -1,
									   3 => -2,
									   4 => -3,
									   5 => -4,
									   6 => -5
									 ),
						  1 => array ( 0 => -5,
						               1 => 1,
									   2 => 0,
									   3 => -1,
									   4 => -2,
									   5 => -3,
									   6 => -4
									  )
		                 );
									   
		$d = $starts[$weekstarts][$first];
    	while ($d <= $daysInMonth)
    	{
	  $s .= "<tr>\n";       
	  
	  for ($i = 0; $i < 7; $i++)
	  {
	    $s .= "<td class=calendar align=right valign=top>";       
	    if ($d > 0 && $d <= $daysInMonth)
	    {
	      $link = $this->getDateLink($d, $this->month, $this->year);

	      if ( $link == "" )
	        $s .= $d;
	      else {
		$s .= "<a href=\"$link\">";
		# special color for current day
		if ( $d == $this->day && $this->h )
		  $s .= "<font color=red>";
		# today underlined
		if ( $d == date("d") && $this->month == date("m")
				     && $this->year  == date("Y") )
		  $s .= "<u>";
	      
		$s .= "$d</a>";
	      }
	    }
	    else
	    {
		$s .= "&nbsp;";
	    }
	    $s .= "</td>\n";       
		$d++;
	  }
	  $s .= "</tr>\n";    
    	}
    	
    	$s .= "</table>\n";
    	
    	return $s;
    }
}

$lastmonth       = mktime(0, 0, 0, $month - 1, 1,    $year);
$thismonth       = mktime(0, 0, 0, $month,     $day, $year);
$nextmonth       = mktime(0, 0, 0, $month + 1, 1,    $year);
$secondnextmonth = mktime(0, 0, 0, $month + 2, 1,    $year);

# don't show last month if requested date lies in current month
if ( date("m") != $month ) {
  echo "<td>";
  $cal = new Calendar(date("d", $lastmonth),
		      date("m", $lastmonth),
		      date("Y", $lastmonth), 0);
  echo $cal->getHTML();
  echo "</td>";
}

echo "<td>";
$cal = new Calendar(date("d", $thismonth),
		    date("m", $thismonth),
		    date("Y", $thismonth), 1);
echo $cal->getHTML();
echo "</td>";

echo "<td>";
$cal = new Calendar(date("d", $nextmonth),
		    date("m", $nextmonth),
		    date("Y", $nextmonth), 0);
echo $cal->getHTML();
echo "</td>";

# show second-next month instead of last month
# if requested date lies in current month
if ( date("m") == $month ) {
  echo "<td>";
  $cal = new Calendar(date("d", $secondnextmonth),
		      date("m", $secondnextmonth),
		      date("Y", $secondnextmonth), 0);
  echo $cal->getHTML();
  echo "</td>";
}

}
?>
