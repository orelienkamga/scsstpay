<?php
/**
 * Webhook de capture et mise à jour automatique de la BDD
 */
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json_raw = file_get_contents('php://input');
    $data = json_decode($json_raw, true);

    if ($data && isset($data['status'])) {
        $businessId  = $data['businessId'] ?? '';
        $paymentId   = $data['paymentId'] ?? '';
        $productId   = $data['productId'] ?? ''; // La référence unique transmise (ex: SCSST-...)
        $status      = $data['status'] ?? ''; 

        if ($businessId !== "JMrYJQieuU") {
            http_response_code(400);
            die("Invalide");
        }

        $statut_bdd = ($status === 'SUCCESS') ? 'Succès' : 'Échec';

        // Mise à jour sécurisée en BDD
        $stmt = $pdo->prepare("UPDATE inscriptions SET statut_paiement = ?, tara_payment_id = ? WHERE reference_unique = ?");
        $stmt->execute([$statut_bdd, $paymentId, $productId]);

        http_response_code(200);
        echo json_encode(["status" => "updated"]);
        exit;
    }
}
http_response_code(400);