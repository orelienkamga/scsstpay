<?php
// cron_emails.php - Script à exécuter via cron pour traiter la queue d'emails

require_once 'db.php';
require_once 'email_config.php';

$emailManager = new EmailManager($pdo);
$results = $emailManager->processQueue();

// Journaliser l'exécution
$log = date('Y-m-d H:i:s') . " - " . count($results) . " emails traités\n";
file_put_contents('logs/cron_emails.log', $log, FILE_APPEND);

// Afficher en JSON si appelé via web
if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json');
    echo json_encode(['processed' => count($results), 'results' => $results]);
}
?>