<a name=top></a>
<h2>Help</h2>

<h3>This help page is driven by your questions!</h3>

<p>
Ideally, little help will be necessary for using the carsharing
booking system. Instead of assembling at this place a voluminous help
text that nobody reads, I invite you to
<a href="mailto:<?= $mrbs_admin_email
?>?subject=Carsharing Booking System">contact me directly with your
questions.</a>
I will collect your questions and my answers on this page in order to
make them available for all system users. This way, a help will arise
that is oriented at the very questions and problems of the users.
</p>


<h3>Contents</h3>

<h4>Logging on to / off from the system</h4>

<ul>
  <li><a href=#create_bookmark>How do I create a bookmark pointing
      directly to the calendar view?</a>
  <li><a href=#logoff>How do I log off from the booking system?</a>
</ul>


<h4>Working in the calendar view</h4>

<ul>
  <li><a href=#why_two_weekviews>Why are there two different week
      views (text + graphic)?</a>
</ul>


<h4>Working with bookings</h4>

<ul>
  <li><a href=#create_booking_dayview>How do I create a booking in day
      view?</a>
  <li><a href=#extend_booking>How do I extend (or shorten) an existing
      booking?</a>
</ul>


<h4>Problems</h4>

<ul>
  <li><a href=#fixed_date>The calendar always starts at a fixed date
      instead of displaying the current date first.</a>
  <li><a href=#booking_shifted>In the calendar, my new booking appears
      at a different period of time than where I've actually booked
      it.</a>
  <li><a href=#search_cancelled>The advanced search does not display
      my deleted bookings, although I have chosen the "cancelled or
      replaced" search option.</a>
</ul>




<hr>

<a name=create_bookmark><h4>How do I create a bookmark pointing
directly to the calendar view?</h4></a>

<ol>
  <li>Open the preferred calendar page (week or day view).
  <li>If your group's resources are sorted into several areas (listed
      on the left side above the calendar table), then choose the area
      which shall be displayed first when calling the bookmark.
  <li>Then follow the link <strong>Go to this week</strong>
      (or <strong>Go to today</strong>, respectively, in day view) in
      the middle above the calendar table.
  <li>Now use your browser's bookmark function in order to create a
      bookmark pointing to the currently displayed calendar page.
</ol>

This way only, it is granted that the calendar displays the current
date each time directly after entering the system.
<p>
<a href=#top>Back to top</a><hr>


<a name=logoff><h4>How do I log off from the booking system?</h4></a>

You don't! Simply finish working in the booking system by dealing
with something else, e.g.&nbsp;opening another WWW page in the browser
or closing the browser.
<p>
You do not have to fear that a session which is not propery finished
"hangs" and prevents access to the booking system for you or other users.
<br>
<font size=2>(Explanation for advanced Internet users: There is no
connection to the booking server kept open throughout your booking
session. From the server's point of view, you log on to the system at
each page request separately and log off again immediately
afterwards.)</font>
<p>
<b>Nevertheless, pay attention to the following:</b>
<ul>
  <li>If - as most users - you work from home using a temporary
      Internet connection (modem, ISDN, DSL), you have to disconnect
      it after working in the booking system (unless you want to keep
      working in the Internet afterwards). Do this the same way as
      always when you disconnect an Internet session.
  <li>If, on the other hand, you use a computer that <b>other people have
      access to</b> as well (e.g.&nbsp;workplace, Internet caf&eacute;), then
      you have to make sure that subsequent computer users do not get
      access to the booking system. Do this by <b>closing the
      browser</b> (i.e.&nbsp;all of its open windows).
</ul>
<p>
<a href=#top>Back to top</a><hr>


<a name=why_two_weekviews><h4>Why are there two different week
views (text + graphic)?</h4></a>

Both views display the same information. Basically, the text view
should therefore be sufficient. Some WWW browsers, however, do not
display the week table correctly; in this case, bookings appear
shifted off of the time axis, i.e.&nbsp;they seem to start and end
earlier or later than they have been booked.
<p>
The graphical week view is supplied as solution to this problem; it
displays the week table correctly. Nevertheless, there are also browser
types known to have problems with the graphical view so that the
text-based week view is not obsolete.

<p><b>Which week view should I thus use?</b>
In any case you should use one that displays the week table correctly
in your browser. (All known browsers show at least one of the two
week views correctly.)
<p>
Most browsers, however, cope with both views without any problems. If
this is the case for you, you have the free choice and may use the
view that you like better. Please consider, however, that the
graphical view is more complicated internally and thus causes longer
download time (especially on a modem-based Internet connection). In
short: The graphical view is more elegant, the text view is faster.
<p>
<a href=#top>Back to top</a><hr>


<a name=create_booking_dayview><h4>How do I create a booking in day
view?</h4></a>

Creating a booking requires the desired resource to be free at the
time in question. You recognize this by the white table cell
background and by the <img src="img/new.gif" border=0 alt="plus"> icon
appearing there. Simply click this icon in the table row corresponding
to the desired booking start time and be guided through the booking
entry dialogs.
<p>
If the <img src="img/new.gif" border=0 alt="plus"> icon is not displayed at
the desired place and the table background is light green, then the
resource in question is already booked; you cannot create a new
booking here.
<p>
<a href=#top>Back to top</a><hr>


<a name=extend_booking><h4>How do I extend (or shorten) an existing
booking?</h4></a>

Edit the existing booking accordingly. For this:
<ul>
  <li><b>In week view:</b> Click the existing booking.
  <li><b>In day view:</b> Click the <i>user name</i> that is displayed
      in the top row of the green booking time block. (Maybe you
      have to scroll up the display first until the name becomes
      visible.)
</ul>
This opens the booking detail view. Choose there <b>Edit
Booking</b>. You can then edit the booking according to your needs and
save it again.
<p>
<b>Remark:</b> Please <b>do not create a new booking</b>
("append") in order to alter the time period of an existing booking;
instead, edit the existing booking as described above!

<p>
<a href=#top>Back to top</a><hr>


<a name=fixed_date><h4>The calendar always starts at a fixed date
instead of displaying the current date first.</h4></a>

Presumably you enter the booking system via a self-defined
bookmark. This bookmark falsely orders the system to start the
calendar display with a fixed date.
<br>
<font size=2>(For advanced Internet users: You recognize this by the
fact that the bookmark URL contains a string like
<code>day=05&amp;month=10&amp;year=2002</code>.)</font>
<p>
Obey <a href=#create_bookmark>this note</a> in order to correct this
misbehaviour.

<p>
<a href=#top>Back to top</a><hr>


<a name=booking_shifted><h4>In the calendar, my new booking appears
at a different period of time than where I've actually booked it.</h4></a>

Presumably you are using the text-based week calendar view. See help
entry <a href=#why_two_weekviews>Why are there two different week
views (text + graphic)?</a> for a solution.

<p>
<a href=#top>Back to top</a><hr>


<a name=search_cancelled><h4>The advanced search does not display
      my deleted bookings, although I have chosen the "cancelled or
      replaced" search option.</h4></a>

The booking system distinguishes whether a booking was cancelled
within or outside the <i>period of chargeable
cancellation</i>. Chargeably cancelled bookings are displayed in the
advanced search if requested. On the other hand, bookings that are
cancelled free of charge are completely removed from the database;
therefore, they do no longer appear in search result lists.

<p>
<a href=#top>Back to top</a>
