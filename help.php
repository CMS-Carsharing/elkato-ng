<?php

require 'include.inc.php';

getAuthorised();

set_area_if_unset();
set_date_if_unset();


print_header();

require 'site_faq_' . $lang_set['tag'] . '.inc.php';

require 'trailer.inc.php';

?>

</BODY>
</HTML>

