<?php
// Началната страница на сайта е content/view/index.html.
// (Преди тук имаше phpinfo(), което показва публично настройките на сървъра.)
header('Location: content/view/index.html', true, 302);
exit;
