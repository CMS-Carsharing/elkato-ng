<?php
#
# JavaScript code for warning at unintended page leaving
#
$unloadMessage = $lang['leave_page_warning'];

$javascript = <<<EOT
  /* not, for the time being ...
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
