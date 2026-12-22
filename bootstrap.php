<?php

require_once __DIR__ . '/autoloader.php';
$composer = __DIR__ . '/vendor/autoload.php';
if (file_exists($composer)) require_once $composer;

/* Declare global path variables */

const DOCUMENT_ROOT = __DIR__;                              // The default path
const APP_DIRECTORY = DOCUMENT_ROOT . '/app';               // The path where app.php is
const APP_ASSETS = APP_DIRECTORY . '/asset';                // The path which contains all default assets
const APP_SCRIPTS = APP_DIRECTORY . '/script';              // The path which contains all default scripts

const MEDIA_DIRECTORY = APP_DIRECTORY . '/media';           // The path which contains media data
const MEDIA_APP_DIRECTORY = MEDIA_DIRECTORY . '/app';       // The path which contains default media needed for app
const MEDIA_ADMIN_DIRECTORY = MEDIA_DIRECTORY . '/admin';   // The path which contains data uploaded by administrators
const MEDIA_USER_DIRECTORY = MEDIA_APP_DIRECTORY . '/user'; // The path which contains data unloaded by normal users

// Everything else should be done in the App

