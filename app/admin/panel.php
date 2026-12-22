<?php

require_once __DIR__ . '/../../bootstrap.php';

$app = new App();
if (!$app::initializeService()) {
    try { HTTPErrorException::abort(500, 'Unable to initialize service'); }
    catch (HTTPErrorException $e) { HTTPErrorException::handleHttpException($e); }
}
$app::finishPage();





