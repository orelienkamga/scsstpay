<?php
// config/routes.php - Configuration des routes pour les actions

return [
    'admin_actions' => [
        'generate_badge' => [
            'label' => 'Générer le badge',
            'icon' => 'fa-id-card',
            'class' => 'btn-success',
            'condition' => function($participant) {
                return $participant['statut_paiement'] === 'Succès' && !$participant['badge_generated'];
            }
        ],
        'send_invitation' => [
            'label' => 'Envoyer invitation',
            'icon' => 'fa-envelope',
            'class' => 'btn-warning',
            'condition' => function($participant) {
                return $participant['statut_paiement'] === 'Succès';
            }
        ],
        'generate_invitation_pdf' => [
            'label' => 'PDF invitation',
            'icon' => 'fa-file-pdf',
            'class' => 'btn-info',
            'condition' => function($participant) {
                return $participant['statut_paiement'] === 'Succès';
            }
        ],
        'send_payment_link' => [
            'label' => 'Renvoyer lien paiement',
            'icon' => 'fa-credit-card',
            'class' => 'btn-primary',
            'condition' => function($participant) {
                return $participant['statut_paiement'] !== 'Succès';
            }
        ],
        'mark_paid' => [
            'label' => 'Valider paiement',
            'icon' => 'fa-check',
            'class' => 'btn-success',
            'condition' => function($participant) {
                return $participant['statut_paiement'] !== 'Succès';
            }
        ],
        'resend_confirmation' => [
            'label' => 'Renvoyer confirmation',
            'icon' => 'fa-redo',
            'class' => 'btn-secondary',
            'condition' => function($participant) {
                return true;
            }
        ],
        'delete_participant' => [
            'label' => 'Supprimer',
            'icon' => 'fa-trash',
            'class' => 'btn-danger',
            'condition' => function($participant) {
                return true;
            }
        ]
    ]
];