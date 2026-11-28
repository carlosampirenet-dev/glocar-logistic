</div> <!-- Fermeture de main-content-wrapper -->
<footer>
    <!-- Vous pouvez ajouter votre pied de page ici -->
</footer>

<!-- Bouton WhatsApp flottant -->
<a href="https://wa.me/243843547974" class="whatsapp-float" target="_blank" title="Contactez-nous sur WhatsApp">
    <i class="fa-brands fa-whatsapp"></i>
</a>

<!-- Bouton Retour en haut -->
<button id="backToTop" class="back-to-top" title="Retour en haut">
    <i class="fa-solid fa-arrow-up"></i>
</button>

<script>
const backToTopBtn = document.getElementById("backToTop");

window.addEventListener('scroll', () => {
    // Apparaît après avoir défilé de 100 pixels (plus rapide)
    if (window.scrollY > 100) {
        backToTopBtn.classList.add("show");
    } else {
        backToTopBtn.classList.remove("show");
    }
});

backToTopBtn.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
});
</script>

<script>
const readingProgressBar = document.getElementById("readingProgressBar");

window.addEventListener('scroll', () => {
    const totalHeight = document.documentElement.scrollHeight - window.innerHeight;
    const scrollPosition = window.scrollY;
    
    // Calcul du pourcentage de défilement
    const progress = totalHeight > 0 ? Math.min(100, (scrollPosition / totalHeight) * 100) : 0;
    
    // Mise à jour de la largeur de la barre de progression
    readingProgressBar.style.width = progress + '%';
    // On affiche la barre uniquement si le défilement a commencé
    readingProgressBar.style.opacity = progress > 0 ? '1' : '0';
});
</script>
</body>
</html>