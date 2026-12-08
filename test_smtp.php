<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$mailService = new App\Application\Services\MailService();

try {
    $mailService->send(
        $_ENV['SMTP_USERNAME'],
        'Flash Food - SMTP Test',
        'Hello! Your Flash Food SMTP connection works.'
    );

    echo "SUCCESS: Email sent successfully!\n";
} catch (Throwable $e) {
    echo "ERROR: Email could not be sent.\n";
}
