<?php

declare(strict_types=1);

/** @var array $viewData */
$status = $viewData['status'] ?? 'error';
$title = $viewData['title'] ?? 'Esito annullamento';
$message = $viewData['message'] ?? '';
$details = $viewData['details'] ?? null;
$eventName = $viewData['eventName'] ?? null;

$isCancelled = $status === 'cancelled';
$variant = $isCancelled
    ? [
        'alertClass' => 'warning',
        'icon' => 'bi-x-circle-fill',
    ]
    : [
        'alertClass' => 'danger',
        'icon' => 'bi-exclamation-triangle-fill',
    ];

$normalizedStatus = $isCancelled ? 'cancelled' : 'error';
$headline = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
$bodyMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
$detailsText = $details !== null ? htmlspecialchars((string) $details, ENT_QUOTES, 'UTF-8') : null;
$bodyClass = 'registration-status status-' . $normalizedStatus;
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $headline; ?></title>
    <link rel="stylesheet" href="/views/assets/bootstrap.min.css">
    <link rel="stylesheet" href="/views/assets/bootstrap-icons.css">
    <link rel="stylesheet" href="/views/assets/adnkronos-style.css">
</head>
<body class="<?php echo htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8'); ?> bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 text-center">
                    <div class="mb-3 text-<?php echo htmlspecialchars($variant['alertClass'], ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="bi <?php echo htmlspecialchars($variant['icon'], ENT_QUOTES, 'UTF-8'); ?>" style="font-size: 3rem;"></i>
                    </div>
                    <h1 class="h3 mb-3"><?php echo $headline; ?></h1>
                    
                    <?php if ($eventName !== null) : ?>
                        <p class="text-muted mb-4">Evento: <?php echo htmlspecialchars($eventName, ENT_QUOTES, 'UTF-8'); ?></p>
												<p class="lead mb-2"><?php echo $bodyMessage; ?></p>
                    <?php else : ?>
                        <div class="mb-4"></div>
                    <?php endif; ?>
                    <?php if ($detailsText !== null) : ?>
                        <div class="alert alert-<?php echo htmlspecialchars($variant['alertClass'], ENT_QUOTES, 'UTF-8'); ?> text-start" role="alert">
                            <?php echo $detailsText; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="/views/assets/bootstrap.bundle.min.js"></script>
</body>
</html>
