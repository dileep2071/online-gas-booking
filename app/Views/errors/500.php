<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GasConnect - Temporary error</title>
    <style>body{font:16px system-ui;background:#f1f5f9;color:#0f172a;display:grid;place-items:center;min-height:100vh;margin:0}.card{max-width:620px;background:white;padding:40px;border-radius:20px;box-shadow:0 20px 60px #0f172a18}h1{color:#0f766e}p{line-height:1.7}code{background:#f1f5f9;padding:3px 7px;border-radius:5px}</style>
</head>
<body><main class="card"><h1>GasConnect needs a quick check</h1><p><?= e($errorMessage ?? 'The application could not complete this request.') ?></p><p>For a new installation, import <code>database/schema.sql</code>, verify <code>config/database.php</code>, and make the <code>storage</code> folder writable.</p><p><a href="index.php">Return to the home page</a></p></main></body>
</html>
