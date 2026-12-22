// Please, be very careful when using this script in production.
// This script is meant to disable the confirm dialog for form resubmitting on an attempt for refreshing in browsers.
// However, the traceback is that on refreshing is "redirects" the user to another page which seems okay,
// until you realize that clicking "back" only brings you on the same page, and you have to click it many times
// to actually do something.

// TLDR: If you don't want to click "back" in browsers too many times, do not use this script.

if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);


