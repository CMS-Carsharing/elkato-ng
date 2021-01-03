<a name=top></a>
<h2>Hilfe</h2>

<h3>Diese Hilfeseite lebt von Ihren Fragen!</h3>

<p>
F&uuml;r die Bedienung des Carsharing-Buchungssystems wird im Idealfall
wenig Hilfe n&ouml;tig sein. Anstatt an dieser Stelle einen umfangreichen
Hilfetext zu erstellen, den niemand liest, lade ich Sie ein,
<a href="mailto:<?= $mrbs_admin_email ?>?subject=Carsharing-Buchungssystem">sich
mit Ihren Fragen direkt an mich zu wenden.</a>
Ihre Fragen und meine Antworten werde ich dann auf dieser
Seite sammeln, um sie allen Nutzern des Systems zur Verf&uuml;gung zu
stellen. Auf diese Weise wird eine Hilfe entstehen, die sich an den
konkreten Fragen und Problemen der Nutzer orientiert.
</p>


<h3>Inhalt</h3>

<h4>An- und abmelden am Buchungssystem</h4>

<ul>
  <li><a href=#create_bookmark>Wie erstelle ich ein Lesezeichen
      (Bookmark, Favorit), um direkt in die Kalenderansicht zu springen?</a>
  <li><a href=#logoff>Wie melde ich mich vom Buchungssystem ab?</a>
</ul>


<h4>Arbeiten in der Kalender&uuml;bersicht</h4>

<ul>
  <li><a href=#why_two_weekviews>Warum gibt es zwei verschiedene
      Wochensichten (Text + Grafik)?</a>
</ul>


<h4>Arbeiten mit Buchungen</h4>

<ul>
  <li><a href=#create_booking_dayview>Wie lege ich eine Buchung in der
      Tagessicht an?</a>
  <li><a href=#extend_booking>Wie verl&auml;ngere (oder
      verk&uuml;rze) ich eine bestehende Buchung?</a>
</ul>


<h4>Probleme</h4>

<ul>
  <li><a href=#fixed_date>Der Kalender beginnt immer mit einem
      bestimmten Datum, anstatt zuerst das jeweils aktuelle Datum
      anzuzeigen.</a>
  <li><a href=#booking_shifted>Meine neue Buchung erscheint im
      Kalender zu einer anderen Tageszeit, als ich sie gebucht habe.</a>
  <li><a href=#search_cancelled>Die erweiterte Suchfunktion zeigt meine
      gel&ouml;schten Buchungen nicht an, obwohl ich die Suchoption
      "Storniert oder ersetzt" ausgew&auml;hlt habe.</a>
</ul>




<hr>

<a name=create_bookmark><h4>Wie erstelle ich ein Lesezeichen
(Bookmark, Favorit), um direkt in die Kalenderansicht zu
springen?</h4></a>

<ol>
  <li>&Ouml;ffnen Sie die bevorzugte Kalenderseite (Wochen- oder
      Tagessicht).
  <li>Wenn die Ressourcen Ihrer Gruppe in mehrere Bereiche eingeteilt
      sind (aufgelistet oben links &uuml;ber der Kalendertabelle), w&auml;hlen
      Sie denjenigen Bereich, der beim Aufrufen des Lesezeichens
      zuerst angezeigt werden soll.
  <li>Folgen Sie dann dem Link <strong>Diese Woche</strong>
      (bzw. <strong>Heute</strong> in der Tagessicht) in der Mitte
      &uuml;ber der Kalendertabelle.
  <li>Benutzen Sie dann die Lesezeichen-Funktion Ihres Browsers, um
      ein Lesezeichen auf die angezeigte Kalenderseite anzulegen.
</ol>

Nur so ist gew&auml;hrleistet, dass der Kalender bei
jedem Betreten des Systems zun&auml;chst das jeweils aktuelle Datum zeigt.
<p>
<a href=#top>Nach oben</a><hr>


<a name=logoff><h4>Wie melde ich mich vom Buchungssystem ab?</h4></a>

Gar nicht! Beenden Sie einfach Ihre Arbeit im Buchungssystem, indem
Sie sich anderen Dingen zuwenden, z.B.&nbsp;eine andere WWW-Seite in Ihrem
Browser aufrufen oder den Browser schlie&szlig;en.
<p>
Sie brauchen nicht zu bef&uuml;rchten, dass eine nicht ordnungsgem&auml;&szlig;
beendete Sitzung "h&auml;ngenbleibt" und Ihnen oder anderen Nutzern den
Zugang zum Buchungssystem versperrt.
<br>
<font size=2>(F&uuml;r fortgeschrittene Internet-Benutzer zum Verst&auml;ndnis:
W&auml;hrend Sie mit dem Buchungssystem arbeiten, existiert keine "stehende
Verbindung" zum Buchungsserver, die Sie ausdr&uuml;cklich beenden
m&uuml;ssten. F&uuml;r den Server ist es so, als ob Sie sich bei jedem einzelnen
Seitenaufruf kurz an- und danach sofort wieder abmelden.)</font>
<p>
<b>Beachten Sie jedoch:</b>
<ul>
  <li>Wenn Sie - wie die meisten Nutzer - von zuhause aus &uuml;ber eine
      vor&uuml;bergehende Internerverbindung (Modem, ISDN, DSL) arbeiten,
      m&uuml;ssen Sie diese nach der Arbeit im Buchungssystem
      wieder trennen (es sei denn, Sie wollen danach im Internet
      weiterarbeiten). Tun Sie dies auf dieselbe Weise wie immer, wenn
      Sie eine Internet-Sitzung beenden.
  <li>Wenn Sie dagegen von einem Computer aus buchen, zu dem auch
      <b>andere Personen Zugang haben</b> (z.B.&nbsp;Arbeitsstelle,
      Internet-Caf&eacute;), dann m&uuml;ssen Sie daf&uuml;r sorgen, dass
      nachfolgende Computerbenutzer keinen Zugang zum Buchungssystem bekommen.
      Tun Sie dies, indem Sie den <b>Browser schlie&szlig;en</b> (und zwar alle
      offenen Fenster davon).
</ul>
<p>
<a href=#top>Nach oben</a><hr>


<a name=why_two_weekviews><h4>Warum gibt es zwei verschiedene
Wochensichten (Text + Grafik)?</h4></a>

Beide Sichten zeigen dieselbe Information. Prinzipiell sollte daher
die Text-Wochensicht ausreichen. Es hat sich jedoch gezeigt, dass die
Wochentabelle auf manchen WWW-Browsern nicht korrekt dargestellt wird;
Buchungen erscheinen dann gegen&uuml;ber der Zeitachse verschoben, scheinen
also fr&uuml;her oder sp&auml;ter zu liegen, als sie gebucht wurden.
<p>
Als L&ouml;sung f&uuml;r dieses Problem ist die grafische Wochensicht verf&uuml;gbar,
die die Buchungen korrekt anzeigt. Allerdings sind auch Browsertypen
bekannt, die diese Sicht nicht korrekt anzeigen, so da&szlig; die
Text-Wochensicht auch weiterhin notwendig ist.

<p><b>Welche Sicht sollte ich also verwenden?</b>
Auf jeden Fall eine, die auf Ihrem Browser die Wochentabelle korrekt
anzeigt. (Alle bekannten Browser stellen zumindest eine der beiden
Sichten richtig dar.)
<p>
Die meisten Browser kommen jedoch mit beiden Sichten
problemlos zurecht. Wenn dies f&uuml;r Sie zutrifft, haben Sie die freie Wahl
und k&ouml;nnen die Sicht verwenden, die Ihnen besser gef&auml;llt. Bedenken Sie
jedoch, dass die grafische Wochensicht aufwendiger ist und daher
(insbesondere bei Internetverbindung via Modem) eine l&auml;ngere Ladezeit
ben&ouml;tigt. Kurzum: Die grafische Sicht ist eleganter, die
Text-Sicht hingegen schneller.
<p>
<a href=#top>Nach oben</a><hr>


<a name=create_booking_dayview><h4>Wie lege ich eine Buchung in der
Tagessicht an?</h4></a>

Voraussetzung f&uuml;r das Anlegen einer Buchung ist, dass die gew&uuml;nschte
Ressource zur fraglichen Zeit frei ist. Dies erkennen Sie am wei&szlig;en
Hintergrund der jeweiligen Tabellenzelle und am dort gezeigten
<img src="img/new.gif" border=0 alt="Plus">-Symbol. Klicken Sie dann
einfach auf dieses Symbol in der Zeile, die der gew&uuml;nschten
Anfangszeit der Buchung entspricht, und lassen Sie sich durch die
Buchungseingabe f&uuml;hren.
<p>
Wenn das <img src="img/new.gif" border=0 alt="Plus">-Symbol an der
gew&uuml;nschten Stelle nicht sichtbar und der Tabellenhintergrund hellgr&uuml;n
ist, dann ist die fragliche Ressource bereits anderweitig gebucht;
hier k&ouml;nnen Sie keine neue Buchung anlegen.
<p>
<a href=#top>Nach oben</a><hr>


<a name=extend_booking><h4>Wie verl&auml;ngere (oder
verk&uuml;rze) ich eine bestehende Buchung?</h4></a>

Bearbeiten Sie die bestehende Buchung entsprechend. Hierzu:
<ul>
  <li><b>In der Wochensicht:</b> Klicken Sie auf die bestehende
      Buchung.
  <li><b>In der Tagessicht:</b> Klicken Sie auf den
      <i>Nutzernamen</i>, der in der obersten Zeile des gr&uuml;nen
      Buchungs-Zeitblocks angezeigt wird. (Ggf. m&uuml;ssen Sie
      hierf&uuml;r die Anzeige nach oben bl&auml;ttern, bis der Name
      sichtbar wird.)
</ul>
Dies bringt Sie in die Buchungs-Detailansicht. W&auml;hlen Sie dort
<b>Buchung &auml;ndern</b>. Danach k&ouml;nnen Sie die
Buchung nach Bedarf bearbeiten und erneut speichern.
<p>
<b>Hinweis:</b> Bitte <b>legen Sie keine neue Buchung an</b>
("anh&auml;ngen"), um die Zeitspanne einer bestehenden Buchung zu
ver&auml;ndern; bearbeiten Sie stattdessen die bestehende Buchung wie
oben beschrieben!

<p>
<a href=#top>Nach oben</a><hr>


<a name=fixed_date><h4>Der Kalender beginnt immer mit einem bestimmten
Datum, anstatt zuerst das jeweils aktuelle Datum anzuzeigen.</h4></a>

Wahrscheinlich rufen Sie das Buchungssystem &uuml;ber ein Lesezeichen
(oder Bookmark oder Favorit) auf, das Sie selbst vorher definiert
haben. Dieses Lesezeichen weist das System f&auml;lschlicherweise an, mit
dem Kalender an einem bestimmten Tag zu beginnen.
<br>
<font size=2>(F&uuml;r fortgeschrittene Internet-Benutzer: Sie erkennen
dies daran, dass die URL des Lesezeichens eine Zeichenfolge &auml;hnlich wie
<code>day=05&amp;month=10&amp;year=2002</code> enth&auml;lt.)</font>
<p>
Folgen Sie <a href=#create_bookmark>diesem Hinweis,</a> um dieses
Fehlverhalten zu korrigieren.

<p>
<a href=#top>Nach oben</a><hr>


<a name=booking_shifted><h4>Meine neue Buchung erscheint im
Kalender zu einer anderen Tageszeit, als ich sie gebucht habe.</h4></a>

Wahrscheinlich benutzen Sie die Text-Wochensicht als Kalender. Siehe
Hilfeartikel <a href=#why_two_weekviews>Warum gibt es zwei verschiedene
Wochensichten (Text + Grafik)?</a> als L&ouml;sung hierf&uuml;r.

<p>
<a href=#top>Nach oben</a><hr>


<a name=search_cancelled><h4>Die erweiterte Suchfunktion zeigt meine
      stornierten Buchungen nicht an, obwohl ich die Suchoption
      "Storniert oder ersetzt" ausgew&auml;hlt habe.</h4></a>

Das Buchungssystem unterscheidet, ob eine Buchung innerhalb oder
au&szlig;erhalb der <i>Karenzzeit</i> storniert wurde, d.h.&nbsp;ob die
stornierte Buchung weiterhin geb&uuml;hrenpflichtig ist oder
nicht. Geb&uuml;hrenpflichtig stornierte Buchungen werden in der
erweiterten Suche angezeigt; geb&uuml;hrenfrei stornierte Buchungen dagegen
werden aus der Datenbank vollst&auml;ndig gel&ouml;scht, so dass sie auch
in Suchergebnislisten nicht mehr erscheinen.

<p>
<a href=#top>Nach oben</a>
