<?php

#
# experimental, unfinished, and non-functional approach to a
# booking data dump function
#

#
# retrieve logon data
#
if ( isset($_SERVER['HTTP_CGI_AUTHORIZATION']) ) {
  list($user, $pass) =
    explode(':', base64_decode(preg_replace('/Basic\s+/ui', '',
			       $_SERVER['HTTP_CGI_AUTHORIZATION'])), 2);
  $user = toUpperCaseGermanDoubleS(trim($user));
} else {
  $user = toUpperCaseGermanDoubleS(trim($_SERVER['PHP_AUTH_USER']));
  $pass = $_SERVER['PHP_AUTH_PW'];
}

#
# check logon data
#
if ( $user == 'ABC' and $pass == 'asdf' )
  $isUserAuthenticated = TRUE;
else
  $isUserAuthenticated = FALSE;

#
# show logon error page and request logon unless logon data valid
#
if ( ! $isUserAuthenticated ) {
  Header("WWW-Authenticate: Basic realm=\"$realm\"");
  Header("Status: 401 Unauthorized");
  ?>
    <html>
      <body>
        Login failed!
      </body>
    </html>
  <?php

  exit;
}


#
# deliver booking data as XML
#
header('Content-type: text/xml');

$writer = new XMLWriter(); 
$writer->openURI('php://output'); 
$writer->startDocument('1.0'); 
$writer->setIndent(TRUE); 
$writer->startElement('booking'); 
$writer->writeAttribute('version', '0.1'); 
$writer->writeAttribute('specialchars', '<&>"\\'); 
$writer->writeElement('action', 'create'); 
$writer->writeElement('number', '12345'); 
$writer->writeElement('user', 'MUELLER'); 
$writer->writeElement('from', '2013-11-28 08:45:00'); 
$writer->writeElement('to', '2013-11-28 11:15:00'); 
$writer->writeElement('specialchars', '<&>"\\'); 
$writer->startElement('description');
$writer->writeCData('<&>"\\ Hello]]'); 
$writer->writeCData('>World!'); 
$writer->endElement(); 
$writer->endElement(); 
$writer->endDocument(); 
$writer->flush();
exit;



$writer = new XMLWriter(); 
// Output directly to the user 

$writer->openURI('php://output'); 
$writer->startDocument('1.0'); 

$writer->setIndent(4); 

// declare it as an rss document 
$writer->startElement('rss'); 
$writer->writeAttribute('version', '2.0'); 
$writer->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom'); 


$writer->startElement("channel"); 
//---------------------------------------------------- 
//$writer->writeElement('ttl', '0'); 
$writer->writeElement('title', 'Latest Products'); 
$writer->writeElement('description', 'This is the latest products from our website.'); 
$writer->writeElement('link', 'http://www.domain.com/link.htm'); 
$writer->writeElement('pubDate', date("D, d M Y H:i:s e")); 
    $writer->startElement('image'); 
        $writer->writeElement('title', 'Latest Products'); 
        $writer->writeElement('link', 'http://www.domain.com/link.htm'); 
        $writer->writeElement('url', 'http://www.iab.net/media/image/120x60.gif'); 
        $writer->writeElement('width', '120'); 
        $writer->writeElement('height', '60'); 
    $writer->endElement(); 
//---------------------------------------------------- 



//---------------------------------------------------- 
$writer->startElement("item"); 
$writer->writeElement('title', 'New Product 8'); 
$writer->writeElement('link', 'http://www.domain.com/link.htm'); 
$writer->writeElement('description', 'Description 8 Yeah!'); 
$writer->writeElement('guid', 'http://www.domain.com/link.htm?tiem=1234'); 

$writer->writeElement('pubDate', date("D, d M Y H:i:s e")); 

$writer->startElement('category'); 
    $writer->writeAttribute('domain', 'http://www.domain.com/link.htm'); 
    $writer->text('May 2008'); 
$writer->endElement(); // Category 

// End Item 
$writer->endElement(); 
//---------------------------------------------------- 


// End channel 
$writer->endElement(); 

// End rss 
$writer->endElement(); 

$writer->endDocument(); 

$writer->flush();

?>
