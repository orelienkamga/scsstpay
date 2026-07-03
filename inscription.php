<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Officielle - 5e Congrès SCSST 2026</title>
    <style>
        :root {
            --primary: #0b7a3b;
            --primary-dark: #085c2c;
            --secondary: #2c3e50;
            --accent: #e67e22;
            --light-bg: #f8f9fa;
            --border: #ced4da;
        }

        body {
            background-color: #f1f3f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            margin: 0;
            padding: 20px;
        }

        .scsst-top-navigation {
            max-width: 750px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: flex-start;
        }

        .btn-back-to-site {
            display: inline-flex;
            align-items: center;
            background-color: #ffffff;
            color: var(--secondary);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }

        .btn-back-to-site:hover {
            background-color: #f8f9fa;
            color: var(--primary);
            border-color: var(--primary);
        }

        .scsst-container {
            max-width: 750px;
            margin: 0 auto 20px auto;
            background: #fff;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .scsst-logo-wrapper {
            text-align: center;
            margin-bottom: 20px;
        }

        .scsst-logo-wrapper img {
            max-width: 180px;
            height: auto;
        }

        .scsst-header {
            text-align: center;
            border-bottom: 3px solid var(--primary);
            padding-bottom: 15px;
            margin-bottom: 30px;
        }

        .scsst-header h2 {
            color: var(--primary);
            margin: 10px 0 0 0;
            font-size: 24px;
            text-transform: uppercase;
        }

        .scsst-header p {
            color: #666;
            margin-top: 5px;
            font-size: 14px;
        }

        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
        }

        .step-title {
            color: var(--secondary);
            font-size: 18px;
            border-left: 4px solid var(--accent);
            padding-left: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .full-width {
            grid-column: span 2;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 14px;
            color: #495057;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(11, 122, 59, 0.15);
        }

        /* Cadre Récapitulatif */
        .summary-box {
            background-color: #f4fbf7;
            border: 1px solid #c3e6cb;
            padding: 20px;
            border-radius: 6px;
            text-align: center;
            margin-top: 20px;
        }

        .summary-price {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary);
            margin: 10px 0;
        }

        .badge-info-text {
            font-size: 12px;
            color: #6c757d;
            font-style: italic;
        }

        /* Boutons de navigation */
        .btn-row {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #edf2f7;
        }

        .btn {
            padding: 11px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            transition: background 0.2s;
        }

        .btn-next {
            background-color: var(--primary);
            color: white;
            margin-left: auto;
        }

        .btn-next:hover { background-color: var(--primary-dark); }

        .btn-prev {
            background-color: #6c757d;
            color: white;
        }

        .btn-prev:hover { background-color: #5a6268; }

        .btn-submit {
            background-color: var(--accent);
            color: white;
        }

        .btn-submit:hover { background-color: #d35400; }

        .hidden { display: none; }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="scsst-top-navigation">
    <a href="https://scsst.cm/inscription-5eme-cosst/" class="btn-back-to-site">
        ← Retour au site
    </a>
</div>

<div class="scsst-container">
    <div class="scsst-logo-wrapper">
        <img src="https://scsst.cm/wp-content/uploads/2026/05/ChatGPT-Image-20-mai-2026-09_17_13.png" alt="Logo SCSST">
    </div>

    <div class="scsst-header">
        <h2>Formulaire d'Inscription Dynamique</h2>
        <p>5e Congrès International de la SCSST — Douala 2026</p>
    </div>

    <form id="congressForm" action="traitement.php" method="POST" enctype="multipart/form-data">
        
        <div class="form-step active" id="step1">
            <div class="step-title">Étape 1 : Profil & Catégorie de participation</div>
            
            <div class="form-group">
                <label for="qualite">Qualité du postulant *</label>
                <select id="qualite" name="qualite" required onchange="handleProfileChange()">
                    <option value="" disabled selected>-- Sélectionnez votre profil --</option>
                    <option value="membre_scsst">Membre SCSST</option>
                    <option value="medecin_specialisation">Médecin en cours de spécialisation</option>
                    <option value="institution_partenaire">Institution partenaire</option>
                    <option value="non_membre">Non membre</option>
                    <option value="etudiant_medecine">Étudiant en médecine</option>
                    <option value="membre_sopsast">Membre adhérent de la SOPSAST</option>
                    <option value="cours_pre_congres">Cours pré-congrès uniquement</option>
                    <option value="groupe">Inscription de groupe</option>
                    <option value="exposant">Stand d’exposition (Exposant)</option>
                </select>
            </div>

            <div class="btn-row">
                <button type="button" class="btn btn-next" onclick="navigateStep(1, 2)">Continuer</button>
            </div>
        </div>

        <div class="form-step" id="step2">
            <div class="step-title">Étape 2 : Vos Informations Personnelles</div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="titre">Titre *</label>
                    <select id="titre" name="titre" required>
                        <option value="" disabled selected>***</option>
                        <option value="M.">M.</option>
                        <option value="Mme">Mme</option>
                        <option value="Mlle">Mlle</option>
                        <option value="Dr.">Dr.</option>
                        <option value="Pr.">Pr.</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="profession">Profession (Notifiée sur votre badge) *</label>
                    <select id="profession" name="profession" required>
                        <option value="" disabled selected>***</option>
                        <option value="Médecin">Médecin</option>
                        <option value="Collaborateur médecin">Collaborateur/trice médecin</option>
                        <option value="Consultant">Consultant(e)</option>
                        <option value="Chef d'entreprise">Chef(fe) d'entreprise</option>
                        <option value="Directeur service">Président(e) / Directeur de service</option>
                        <option value="Responsable RH">Responsable RH</option>
                        <option value="Juriste">Juriste</option>
                        <option value="Pharmacien">Pharmacien(ne)</option>
                        <option value="Interne / Etudiant">Interne / Étudiant</option>
                        <option value="Autre cadre">Autres fonctions cadres</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" required>
                </div>

                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" required>
                </div>

                <div class="form-group">
                    <label for="mode_exercice">Mode d'exercice *</label>
                    <select id="mode_exercice" name="mode_exercice" required>
                        <option value="" disabled selected>***</option>
                        <option value="Secteur privé">Exercice salarié en secteur privé</option>
                        <option value="Secteur public">Exercice salarié en secteur public</option>
                        <option value="Mixte">Exercice mixte</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="telephone">Téléphone *</label>
                    <input type="tel" id="telephone" name="telephone" required placeholder="+237 ...">
                </div>

                <div class="form-group">
                    <label for="email">Email du participant *</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="email_verify">Vérification de l'email *</label>
                    <input type="email" id="email_verify" required>
                </div>

                <div class="form-group full-width">
                    <label for="email_cc">Email en copie (CC)</label>
                    <input type="email" id="email_cc" name="email_cc">
                </div>
            </div>

            <div class="btn-row">
                <button type="button" class="btn btn-prev" onclick="navigateStep(2, 1)">Retour</button>
                <button type="button" class="btn btn-next" onclick="navigateStep(2, 3)">Continuer</button>
            </div>
        </div>

        <div class="form-step" id="step3">
            <div class="step-title">Étape 3 : Coordonnées Professionnelles</div>
            
            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="institution">Hôpital / Institution / Entreprise *</label>
                    <input type="text" id="institution" name="institution" required>
                </div>

                <div class="form-group">
                    <label for="service">Service *</label>
                    <input type="text" id="service" name="service" required>
                </div>

                <div class="form-group">
                    <label for="adresse">Adresse *</label>
                    <input type="text" id="adresse" name="adresse" required>
                </div>

                <div class="form-group">
                    <label for="code_postal">Code postal</label>
                    <input type="text" id="code_postal" name="code_postal" placeholder="Ex: BP 4758">
                </div>

                <div class="form-group">
                    <label for="ville">Ville *</label>
                    <input type="text" id="ville" name="ville" required>
                </div>

                <div class="form-group">
                    <label for="pays">Pays *</label>
                    <select id="pays" name="pays" required>
                        <option value="CAMEROUN" selected>CAMEROUN</option>
                        <option value="BENIN">BENIN</option>
                        <option value="BURKINA FASO">BURKINA FASO</option>
                        <option value="CONGO">REPUBLIQUE DU CONGO</option>
                        <option value="RDC">REPUBLIQUE DEMOCRATIQUE DU CONGO</option>
                        <option value="COTE D'IVOIRE">COTE D'IVOIRE</option>
                        <option value="GABON">GABON</option>
                        <option value="FRANCE">FRANCE</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="region">Région *</label>
                    <select id="region" name="region" required>
                        <option value="" disabled selected>***</option>
                        <option value="Littoral">Littoral (Douala)</option>
                        <option value="Centre">Centre (Yaoundé)</option>
                        <option value="Adamaoua">Adamaoua</option>
                        <option value="Est">Est</option>
                        <option value="Extrême-Nord">Extrême-Nord</option>
                        <option value="Nord">Nord</option>
                        <option value="Nord-Ouest">Nord-Ouest</option>
                        <option value="Ouest">Ouest</option>
                        <option value="Sud">Sud</option>
                        <option value="Sud-Ouest">Sud-Ouest</option>
                        <option value="Etranger">Étranger / Hors Cameroun</option>
                    </select>
                </div>

                <div class="form-group full-width hidden" id="upload-wrapper">
                    <label id="upload-label" for="justificatif">Pièce justificative requise *</label>
                    <input type="file" id="justificatif" name="justificatif" accept=".pdf,.jpg,.jpeg,.png">
                    <p class="badge-info-text" id="upload-instruction">Veuillez joindre votre document officiel au format PDF ou Image.</p>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Informations complémentaires</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Particularités, allergies alimentaires pour les déjeuners, etc."></textarea>
                </div>
            </div>

            <div class="btn-row">
                <button type="button" class="btn btn-prev" onclick="navigateStep(3, 2)">Retour</button>
                <button type="button" class="btn btn-next" onclick="navigateStep(3, 4)">Continuer</button>
            </div>
        </div>

        <div class="form-step" id="step4">
            <div class="step-title">Étape 4 : Récapitulatif et Validation Financière</div>
            
            <div class="summary-box">
                <p style="margin:0; font-weight:600; color:#555;">Montant total de vos droits d'accès :</p>
                <div class="summary-price" id="priceDisplay">0 XAF</div>
                <input type="hidden" id="finalPrice" name="final_price" value="0">
                <p class="badge-info-text" id="datePolicyText"></p>
            </div>

            <div style="margin-top:20px; background:#fffdf3; border:1px solid #f1e6be; padding:15px; border-radius:4px; font-size:13px; color:#7d6608;">
                <strong>Rappel des droits :</strong> Cette confirmation donne droit à l'accès complet aux sessions scientifiques, à la documentation du congressiste, aux actes, ainsi qu'aux pauses-café et déjeuners pendant les 3 jours.
            </div>

            <div class="btn-row">
                <button type="button" class="btn btn-prev" onclick="navigateStep(4, 3)">Retour</button>
                <button type="submit" class="btn btn-submit">Confirmer et passer au Paiement</button>
            </div>
        </div>

    </form>
</div>

<script>
    const pricingMatrix = {
        membre_scsst: { avant: 80000, apres: 110000 },
        medecin_specialisation: { avant: 80000, apres: 110000 },
        institution_partenaire: { avant: 200000, apres: 230000 },
        non_membre: { avant: 220000, apres: 250000 },
        etudiant_medecine: { avant: 50000, apres: 80000 },
        membre_sopsast: { avant: 80000, apres: 110000 },
        cours_pre_congres: { avant: 120000, apres: 150000 },
        groupe: { avant: 180000, apres: 210000 },
        exposant: { avant: 500000, apres: 600000 }
    };

    function getActivePeriod() {
        const deadline = new Date('2026-08-30T23:59:59');
        return (new Date() <= deadline) ? 'avant' : 'apres';
    }

    function handleProfileChange() {
        const profil = document.getElementById('qualite').value;
        const uploadWrapper = document.getElementById('upload-wrapper');
        const fileInput = document.getElementById('justificatif');
        const uploadLabel = document.getElementById('upload-label');
        const uploadInstruction = document.getElementById('upload-instruction');

        uploadWrapper.classList.add('hidden');
        fileInput.removeAttribute('required');

        if (profil === 'etudiant_medecine' || profil === 'medecin_specialisation') {
            uploadWrapper.classList.remove('hidden');
            fileInput.setAttribute('required', 'required');
            uploadLabel.innerText = "Attestation d'inscription ou Carte d'étudiant valide *";
            uploadInstruction.innerText = "Veuillez téléverser un justificatif académique pour l'année en cours (PDF, PNG, JPG).";
        } else if (profil === 'membre_scsst' || profil === 'membre_sopsast') {
            uploadWrapper.classList.remove('hidden');
            fileInput.setAttribute('required', 'required');
            uploadLabel.innerText = "Justificatif d'adhésion / Carte de membre active *";
            uploadInstruction.innerText = "Veuillez fournir votre justificatif d'adhésion ou reçu de cotisation.";
        }

        if (profil && pricingMatrix[profil]) {
            const period = getActivePeriod();
            const calculatedCost = pricingMatrix[profil][period];
            
            document.getElementById('priceDisplay').innerText = calculatedCost.toLocaleString('fr-FR') + " XAF";
            document.getElementById('finalPrice').value = calculatedCost;
            
            document.getElementById('datePolicyText').innerText = (period === 'avant') 
                ? "Bénéficie du Tarif Préférentiel (Validé avant le 30 Août 2026)" 
                : "Application du Tarif Majoré Régulier (Depuis le 1er Septembre 2026)";
        }
    }

    function navigateStep(from, to) {
        if (to > from) {
            const activeStepContainer = document.getElementById('step' + from);
            const fields = activeStepContainer.querySelectorAll('[required]');
            let isStepValid = true;

            fields.forEach(f => {
                if (!f.value) {
                    isStepValid = false;
                    f.reportValidity();
                }
            });

            if (from === 2) {
                const em1 = document.getElementById('email').value;
                const em2 = document.getElementById('email_verify').value;
                if (em1 !== em2) {
                    isStepValid = false;
                    document.getElementById('email_verify').setCustomValidity("Les adresses emails saisies ne correspondent pas.");
                    document.getElementById('email_verify').reportValidity();
                } else {
                    document.getElementById('email_verify').setCustomValidity("");
                }
            }

            if (!isStepValid) return;
        }

        document.getElementById('step' + from).classList.remove('active');
        document.getElementById('step' + to).classList.add('active');
        window.scrollTo(0,0);
    }
</script>

</body>
</html>