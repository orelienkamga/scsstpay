<?php
// footer.php - Pied de page commun
?>
</main>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="footer-container">
        <div class="footer-grid">
            <div class="footer-brand">
                <h3>COSST 2026</h3>
                <p>
                    5e Congrès International de la Société Camerounaise de 
                    Chirurgie Thoracique et Cardio-Vasculaire (SCSST)
                </p>
                <div class="footer-social">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-links">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="admin.php">Participants</a></li>
                    <li><a href="checkin.php">Contrôle d'accès</a></li>
                    <li><a href="admin_emails.php">Emails</a></li>
                </ul>
            </div>
            
            <div class="footer-links">
                <h4>Ressources</h4>
                <ul>
                    <li><a href="export_badges.php">Exporter les badges</a></li>
                    <li><a href="export_participants.php">Exporter les participants</a></li>
                    <li><a href="stats.php">Statistiques</a></li>
                    <li><a href="activity_logs.php">Journal d'activité</a></li>
                </ul>
            </div>
            
            <div class="footer-links">
                <h4>Contact</h4>
                <ul>
                    <li><a href="mailto:contact@scsst.cm"><i class="fas fa-envelope"></i> contact@scsst.cm</a></li>
                    <li><a href="tel:+237699999999"><i class="fas fa-phone"></i> +237 699 999 999</a></li>
                    <li><a href="#"><i class="fas fa-map-marker-alt"></i> Douala, Cameroun</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> SCSST. Tous droits réservés.</span>
            <span>
                <a href="#" style="color:rgba(255,255,255,0.7);text-decoration:none;">Mentions légales</a>
                &nbsp;|&nbsp;
                <a href="#" style="color:rgba(255,255,255,0.7);text-decoration:none;">Politique de confidentialité</a>
            </span>
        </div>
    </div>
</footer>

<!-- Script commun pour toutes les pages -->
<script>
// Ajout automatique de la classe active sur les liens de navigation
document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname;
    const links = document.querySelectorAll('.nav-links a:not([href="#"])');
    
    links.forEach(link => {
        if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
            link.classList.add('active');
        }
    });
});
</script>

</body>
</html>