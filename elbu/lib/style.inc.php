<?php

if ( ! isset($noss) ) {
  ?>
    <LINK REL="stylesheet" href="elbu.css" type="text/css">
  <?php

  # Windows's "Courier New" font is wider than Adobe's Courier, therefore:
  if ( browserType("Windows") ) {
    ?>
      <style type="text/css"> .wv, .wv A { font-size: 11px } </style>
    <?php
  }
}

?>
  
<META HTTP-EQUIV="Content-Type" content="text/html; charset=<?= $lang["charset"]?>">
<?php
  # for this, Firefox for Android insists on HTTP instead of HTTPS;
  # some time, take this into account here as Browser dependency
?>
<link rel="shortcut icon" href="favicon.ico">
<!-- alle 32 Bit/Pixel, ZIP-Kompression, 72 dpi -->
<link rel="apple-touch-icon" href="img/touch-icon-iphone.png"><!-- 57x57 -->
<link rel="apple-touch-icon" sizes="72x72" href="img/touch-icon-ipad.png">
<link rel="apple-touch-icon" sizes="114x114" href="img/touch-icon-iphone-retina.png">
<link rel="apple-touch-icon" sizes="144x144" href="img/touch-icon-ipad-retina.png">

<?php
  # for the scrolling week calendar table;
  # hopefully, this does not disturb in other contexts
?>
<meta name="viewport" content="initial-scale=1">
