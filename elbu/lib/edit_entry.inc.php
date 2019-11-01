<?php
#
# JavaScript-Code für Warnung beim unvorgesehenen Seitenverlassen
#
if ( browserType('MSIE|Firefox\/[1-3]\.') )
  $unloadMessage
    = "Buchung ist noch nicht gespeichert!\\n"
    . "Wenn Sie \"OK\" wählen, verlassen Sie die Seite"
    . " und die Buchung wird NICHT gespeichert!\\n"
    . "Wählen Sie \"Abbrechen\", wenn Sie auf der Seite bleiben"
    . " und die Buchung noch speichern wollen.\\n\\n"
    . "(Der nachfolgende Text ist etwas irreführend,"
    . " lässt sich jedoch nicht unterdrücken;"
    . " Tatsache ist: Um die Buchung noch speichern zu können, müssen Sie"
    . " hier \"Abbrechen\" wählen.)";
else # alle anderen Browser, v.a. Chrome und Safari
  $unloadMessage
    = 'Wenn Sie die Seite jetzt verlassen, wird die Buchung NICHT gespeichert!';

$javascript = <<<EOT
  /* erstmal nicht ...
  function warnMsgOnPageTop() {
    var div_unload = document.createElement("div");
    div_unload.innerHTML
	= "<h1 style='text-align:center'><blink>\\n"
	+ "  Buchung ist noch nicht gespeichert!\\n"
	+ "</blink></h1>\\n"
	+ "<p><blink>Wenn Sie die Seite jetzt verlassen, wird die Buchung "
	+ '"' + document.form1.elements["arg1"].value + '"'
	+ " <strong>nicht</strong> gespeichert!</blink></p>";
	      //document.body.appendChild(div_unload, document.body.firstChild);
	      document.body.insertBefore(div_unload, document.body.firstChild);
  }
  */
  
  function preventUnload(state) {
    unloadMessage = '$unloadMessage';
    window.onbeforeunload = 
      state ? function() {
		//if ( /Firefox[\/\s](\d+)/.test(navigator.userAgent) &&
		//     new Number(RegExp.\$1) >= 4 ) {
		//  warnMsgOnPageTop();
		//}
		return unloadMessage; 
	      }
	    : null;
  }
  
  preventUnload(true);
EOT
;

?>
