<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? htmlspecialchars($title) . ' - ' : ''; ?>ADNKronos Eventi</title>
    <link href="/views/assets/bootstrap.min.css" rel="stylesheet">
    <link href="/views/assets/bootstrap-icons.css" rel="stylesheet">
    <link href="/views/assets/adnkronos-style.css" rel="stylesheet">
</head>
<body>
    <?php $this->partial('navbar'); ?>

    <main class="container-fluid py-4">
        <?php echo $content ?? ''; ?>
    </main>

    <script src="/views/assets/bootstrap.bundle.min.js"></script>
    <?php if (isset($scripts)): ?>
        <?php foreach ($scripts as $script): ?>
            <script><?php echo $script; ?></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
