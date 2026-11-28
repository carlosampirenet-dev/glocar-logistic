<?php
include('config.php');
include('header.php');
?>

<div class="animate" style="max-width: 1000px; margin: 40px auto; padding: 0 20px;">
    <!-- Section Entête -->
    <div class="card" style="text-align: center; padding: 60px 40px;">
        <img src="img/glocar.jpeg" alt="Logo GLOCAR" style="width: 180px; border-radius: 20px; margin-bottom: 30px; box-shadow: var(--shadow-lg);">
        <h1 style="font-size: 3rem; margin-bottom: 20px;">À Propos de GLOCAR Logistics</h1>
        <p style="font-size: 1.2rem; color: var(--text-color-secondary); line-height: 1.6; max-width: 800px; margin: 0 auto;">
            GLOCAR LOGISTICS est une entreprise spécialisée dans l'accompagnement des particuliers, commerçants et grossistes souhaitant effectuer des achats en Chine et recevoir leurs marchandises en République Démocratique du Congo.
        </p>
    </div>

    <!-- Section Mission & Vision -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 40px;">
        <div class="card animate" style="animation-delay: 0.2s;">
            <h3 style="color: var(--ios-blue);"><i class="fa-solid fa-bullseye"></i> Notre Mission</h3>
            <p style="color: var(--text-color-secondary); line-height: 1.6;">
                Notre mission est de faciliter l'accès aux produits du marché chinois en offrant un service fiable, transparent et professionnel. Nous accompagnons nos clients à chaque étape du processus, depuis la recherche et la commande des produits jusqu'à leur réception à Bukavu et à Goma.
            </p>
        </div>
        <div class="card animate" style="animation-delay: 0.4s;">
            <h3 style="color: var(--ios-blue);"><i class="fa-solid fa-crosshairs"></i> Notre Objectif</h3>
            <p style="color: var(--text-color-secondary); line-height: 1.6;">
                Notre objectif est simple : rendre les achats internationaux accessibles à tous et garantir une expérience d'importation sécurisée et efficace.
            </p>
        </div>
    </div>

    <!-- Section Expertise & Engagement -->
    <div class="card animate" style="margin-top: 40px; padding: 40px; animation-delay: 0.6s;">
        <h2 style="margin-bottom: 25px;"><i class="fa-solid fa-award"></i> Expertise & Engagement</h2>
        <p style="color: var(--text-color-primary); line-height: 1.8;">
            Grâce à notre réseau logistique et à notre expertise, nous permettons à nos clients de bénéficier de prix compétitifs tout en profitant d'un suivi rigoureux de leurs commandes.
        </p>
        <p style="color: var(--text-color-primary); line-height: 1.8; margin-top: 15px;">
            Chez GLOCAR LOGISTICS, nous mettons un point d'honneur à offrir un service de qualité basé sur la confiance, la satisfaction client et le respect de nos engagements.
        </p>
    </div>

    <!-- Section Nos Valeurs -->
    <div style="margin-top: 40px;">
        <h2 style="text-align: center; margin-bottom: 30px;">Nos Valeurs Fondamentales</h2>
        <div style="display: flex; gap: 20px; flex-wrap: wrap; justify-content: center;">
            <div class="card" style="flex: 1; min-width: 200px; text-align: center; padding: 20px;">
                <i class="fa-solid fa-shield-halved" style="font-size: 2rem; color: var(--ios-blue); margin-bottom: 15px;"></i>
                <h4 style="margin: 0;">Sécurité</h4>
            </div>
            <div class="card" style="flex: 1; min-width: 200px; text-align: center; padding: 20px;">
                <i class="fa-solid fa-handshake" style="font-size: 2rem; color: var(--ios-blue); margin-bottom: 15px;"></i>
                <h4 style="margin: 0;">Intégrité</h4>
            </div>
            <div class="card" style="flex: 1; min-width: 200px; text-align: center; padding: 20px;">
                <i class="fa-solid fa-bolt" style="font-size: 2rem; color: var(--ios-blue); margin-bottom: 15px;"></i>
                <h4 style="margin: 0;">Rapidité</h4>
            </div>
            <div class="card" style="flex: 1; min-width: 200px; text-align: center; padding: 20px;">
                <i class="fa-solid fa-magnifying-glass-chart" style="font-size: 2rem; color: var(--ios-blue); margin-bottom: 15px;"></i>
                <h4 style="margin: 0;">Transparence</h4>
            </div>
        </div>
    </div>

    <!-- Appel à l'action -->
    <div class="card animate" style="margin-top: 60px; text-align: center; background: var(--card-bg-secondary-tint); border: 1px dashed var(--ios-blue); animation-delay: 0.8s;">
        <h2 style="margin-bottom: 15px;">Prêt à expédier avec GLOCAR ?</h2>
        <p style="color: var(--text-color-secondary); margin-bottom: 25px;">GLOCAR LOGISTICS – Votre partenaire de confiance pour vos commandes depuis la Chine.</p>
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <a href="register.php" class="btn">Créer un compte</a>
            <a href="https://wa.me/243843547974" class="btn" style="background-color: #25D366;" target="_blank"><i class="fa-brands fa-whatsapp"></i> Nous contacter</a>
        </div>
    </div>
</div>

<?php include('footer.php'); ?>