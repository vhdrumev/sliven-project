<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title><?= $code ?? 'Error' ?> - <?= htmlspecialchars($text ?? 'Undefined message') ?></title>
</head>
<body>

    <h1><?= htmlspecialchars($code ?? 'Error') . ' - ' . htmlspecialchars($text ?? 'Undefined message') ?></h1>

    <p><?= htmlspecialchars($message ?? 'Undefined message.') ?></p>
    <p>Severity: <?= htmlspecialchars($severity ?? 'Unknown') ?></p>

    <a href="javascript:document.location.reload()">Reload page</a>

</body>
</html>