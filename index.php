<?php include('config.php'); ?>
<?php
// Récupération du nombre total de colis livrés pour les statistiques en direct
$stmt_all = $pdo->query("SELECT COUNT(*) FROM orders");
$total_all_orders = $stmt_all->fetchColumn() ?: 0;

$stmt_delivered = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'reçu'");
$total_delivered = $stmt_delivered->fetchColumn() ?: 0;

$stmt_transit = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'en cours'");
$total_transit = $stmt_transit->fetchColumn() ?: 0;

$stmt_quantity = $pdo->query("SELECT SUM(quantity) FROM orders");
$total_quantity = $stmt_quantity->fetchColumn() ?: 0;
?>
<?php include('header.php'); ?>

<section class="animate hero-parallax" style="text-align: center;">
    <!-- Emplacement LOGO -->
    <div class="logo-wrapper logo-neon-animate">
        <img src="img/glocar.jpeg" alt="Logo GLOCAR" class="logo-img">
        <span class="certified-badge">Certifié</span>
    </div>
    
    <h1 class="hero-title">L'importation simplifiée <br><span>Chine — Est de la RDC</span></h1>
    <p style="font-size: 1.25rem; color: var(--text-color-secondary); max-width: 700px; margin: 0 auto 40px auto; line-height: 1.6;">Expertise logistique de bout en bout pour vos marchandises à destination de Bukavu et Goma. Sécurité, rapidité et transparence.</p>
    
    <!-- Cases de connexion distinctes -->
    <div style="display: flex; justify-content: center; gap: 30px; margin-top: 50px; flex-wrap: wrap;">
        <!-- Case Client -->
        <a href="login.php?type=client" class="card animate" style="width: 320px; padding: 45px 30px; text-decoration: none; color: inherit; border: 1px solid var(--border-color); background: var(--ios-bg-secondary); animation-delay: 0.1s;">
            <div style="width: 70px; height: 70px; background: rgba(0, 122, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;">
                <i class="fa-solid fa-user" style="font-size: 2rem; color: var(--ios-blue);"></i> 
            </div>
            <h3 style="font-size: 1.25rem; margin-bottom: 10px;">Espace Client</h3>
            <p style="color: var(--text-color-secondary); font-size: 14px;">Suivez vos colis et consultez vos factures en un clic.</p>
            <span class="btn" style="padding: 10px 25px; margin-top: 15px;">Accès Client</span>
        </a>

        <!-- Case Admin (Accès Protégé) -->
        <a href="login.php?type=admin" class="card animate" style="width: 320px; padding: 45px 30px; text-decoration: none; color: inherit; border: 1px solid rgba(255, 59, 48, 0.3); background: var(--ios-bg-secondary); animation-delay: 0.2s;">
            <div style="width: 70px; height: 70px; background: rgba(255, 59, 48, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;">
                <i class="fa-solid fa-user-shield" style="font-size: 2rem; color: var(--ios-red);"></i>
            </div>
            <h3 style="font-size: 1.25rem; margin-bottom: 10px;">Espace Admin</h3>
            <p style="color: var(--text-color-secondary); font-size: 14px;">Gestion des stocks, des clients et des rapports logistiques.</p>
            <span class="btn" style="padding: 10px 25px; margin-top: 15px; background-color: var(--ios-red);">Portail Direction</span>
        </a>
    </div>

    <!-- Section: Statistiques en direct -->
    <div style="margin-top: 50px;" class="animate">
        <div class="card stats-live-badge" style="display: inline-block; padding: 15px 35px; border: 1px solid var(--ios-blue); background: rgba(0, 191, 255, 0.05); border-radius: 50px; box-shadow: 0 5px 15px rgba(0, 191, 255, 0.1);">
            <span style="font-size: 1.1rem; font-weight: 600; color: var(--text-color-primary);">
                <i class="fa-solid fa-satellite-dish fa-pulse" style="color: var(--ios-red); margin-right: 10px;"></i>
                Live : <span id="total-orders-counter" style="color: var(--text-color-primary); font-size: 1.4rem; font-weight: 800;" data-target="<?php echo $total_all_orders; ?>">0</span> commandes traitées ( 
                <span id="delivered-counter" style="color: var(--ios-blue); font-size: 1.2rem; font-weight: 700;" data-target="<?php echo $total_delivered; ?>">0</span> reçues, 
                <span id="transit-counter" style="color: #ff9500; font-size: 1.2rem; font-weight: 700;" data-target="<?php echo $total_transit; ?>">0</span> en cours ) | 
                <span id="quantity-counter" style="color: var(--ios-blue); font-size: 1.4rem; font-weight: 800;" data-target="<?php echo $total_quantity; ?>">0</span> articles transportés
            </span>
        </div>
    </div>

    <!-- Section: Pourquoi nous choisir -->
    <div style="margin-top: 100px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 40px;" class="animate">
        <div style="text-align: center;">
            <h4 style="font-size: 1.8rem; color: var(--ios-red); margin-bottom: 5px;">15 Jours</h4>
            <p style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-color-secondary);">Fret Aérien Express</p>
        </div>
        <div style="text-align: center;">
            <h4 style="font-size: 1.8rem; color: var(--ios-red); margin-bottom: 5px;">2 Mois</h4>
            <p style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-color-secondary);">Fret Maritime Fiable</p>
        </div>
        <div style="text-align: center;">
            <h4 style="font-size: 1.8rem; color: var(--ios-red); margin-bottom: 5px;">Suivi 24/7</h4>
            <p style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-color-secondary);">Visibilité Totale</p>
        </div>
    </div>

    <!-- Section: Nos Valeurs -->
    <div style="margin-top: 80px;" class="animate">
        <h2 style="text-align: center; margin-bottom: 40px; font-size: 2.2rem;">Nos Valeurs Fondamentales</h2>
        <div style="display: flex; gap: 25px; flex-wrap: wrap; justify-content: center;">
            <div class="card" style="flex: 1; min-width: 250px; text-align: center; padding: 30px; border-top: 4px solid var(--ios-blue);">
                <i class="fa-solid fa-shield-halved" style="font-size: 2.5rem; color: var(--ios-blue); margin-bottom: 20px;"></i>
                <h3 style="font-size: 1.4rem; margin-bottom: 15px;">Sécurité</h3>
                <p style="font-size: 14px; color: var(--text-color-secondary); margin-bottom: 20px;">Vos marchandises sont précieuses. Nous garantissons une manipulation soignée et un stockage hautement sécurisé à chaque étape de l'importation.</p>
            </div>
            <div class="card" style="flex: 1; min-width: 250px; text-align: center; padding: 30px; border-top: 4px solid var(--ios-red);">
                <i class="fa-solid fa-bolt" style="font-size: 2.5rem; color: var(--ios-red); margin-bottom: 20px;"></i>
                <h3 style="font-size: 1.4rem; margin-bottom: 15px;">Rapidité</h3>
                <p style="font-size: 14px; color: var(--text-color-secondary); margin-bottom: 20px;">Le temps, c'est de l'argent. Nos processus logistiques optimisés assurent les meilleurs délais de livraison vers Bukavu et Goma.</p>
            </div>
            <div class="card" style="flex: 1; min-width: 250px; text-align: center; padding: 30px; border-top: 4px solid #34c759;">
                <i class="fa-solid fa-magnifying-glass-chart" style="font-size: 2.5rem; color: #34c759; margin-bottom: 20px;"></i>
                <h3 style="font-size: 1.4rem; margin-bottom: 15px;">Transparence</h3>
                <p style="font-size: 14px; color: var(--text-color-secondary); margin-bottom: 20px;">Pas de frais cachés. Suivez vos colis en temps réel et recevez des informations claires sur vos facturations et le dédouanement.</p>
            </div>
        </div>
    </div>

    <!-- Section Nos Services -->
    <h2 style="margin-top: 100px; font-size: 2.5rem;" class="animate">Nos Services Premium</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 30px;">
        <div class="card animate" style="padding: 0; overflow: hidden; animation-delay: 0.3s;">
            <div class="service-img-wrapper">
                <img src="https://images.unsplash.com/photo-1570710891163-6d3b5c47248b?auto=format&fit=crop&w=600&q=80" alt="Fret Aérien" class="service-img">
            </div>
            <div style="padding: 25px; text-align: left;">
                <h3 style="color: var(--ios-red);"><i class="fa-solid fa-plane-up"></i> Fret Aérien Express</h3>
                <p style="font-size: 14px; color: var(--text-color-secondary);">Expéditions prioritaires pour vos colis urgents. Livraison sécurisée vers le Kivu.<br><strong>Délai garanti : 15 jours.</strong></p>
                <div style="text-align: center;">
                    <a href="https://wa.me/243843547974?text=Bonjour,%20j'aimerais%20plus%20d'informations%20sur%20le%20service%20de%20Fret%20Aérien" class="btn whatsapp-pulse" style="padding: 10px 20px; background-color: #25D366; margin-top: 10px;" target="_blank">
                        <i class="fa-brands fa-whatsapp"></i> Contact WhatsApp
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card animate" style="padding: 0; overflow: hidden; animation-delay: 0.4s;">
            <div class="service-img-wrapper">
                <img src="https://images.unsplash.com/photo-1494412574643-ff11b0a5c1c3?auto=format&fit=crop&w=600&q=80" alt="Fret Maritime" class="service-img">
            </div>
            <div style="padding: 25px; text-align: left;">
                <h3 style="color: var(--ios-red);"><i class="fa-solid fa-ship"></i> Fret Maritime</h3>
                <p style="font-size: 14px; color: var(--text-color-secondary);">Optimisation des coûts pour vos gros volumes et conteneurs.<br><strong>Délai moyen : 2 mois.</strong></p>
                <div style="text-align: center;">
                    <a href="https://wa.me/243843547974?text=Bonjour,%20j'aimerais%20plus%20d'informations%20sur%20le%20service%20de%20Fret%20Maritime" class="btn whatsapp-pulse" style="padding: 10px 20px; background-color: #25D366; margin-top: 10px;" target="_blank">
                        <i class="fa-brands fa-whatsapp"></i> Contact WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <div class="card animate" style="padding: 0; overflow: hidden; animation-delay: 0.5s;">
            <div class="service-img-wrapper">
                <img src="https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=600&q=80" alt="Logistique RDC" class="service-img">
            </div>
            <div style="padding: 25px; text-align: left;">
                <h3 style="color: var(--ios-red);"><i class="fa-solid fa-truck-fast"></i> Logistique Locale</h3>
                <p style="font-size: 14px; color: var(--text-color-secondary);">Entreposage sécurisé et livraison finale dans toute la région du Kivu avec un suivi rigoureux.</p>
                <div style="text-align: center;">
                    <a href="https://wa.me/243843547974?text=Bonjour,%20j'aimerais%20plus%20d'informations%20sur%20le%20service%20de%20Logistique%20Locale" class="btn whatsapp-pulse" style="padding: 10px 20px; background-color: #25D366; margin-top: 10px;" target="_blank">
                        <i class="fa-brands fa-whatsapp"></i> Contact WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Témoignages -->
    <h2 style="margin-top: 80px; font-size: 2.5rem;" class="animate">Ce que disent nos clients</h2>
    <div class="testimonial-grid animate">
        <!-- Témoignage 1 -->
        <div class="testimonial-card animate" style="animation-delay: 0.6s;">
            <div class="client-info" style="margin-bottom: 20px; margin-top: 0;">
                <img src="https://images.unsplash.com/photo-1506277886164-e25aa3f4ef7f?crop=faces&fit=crop&h=150&w=150" class="client-avatar" alt="Jean-Pierre K.">
                <div class="client-details">
                    <h4 style="margin:0; font-size:18px;">Jean-Pierre K.</h4>
                    <div class="star-rating" style="margin-bottom:0; font-size: 14px; margin-top: 5px;">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    </div>
                </div>
            </div>
            <p style="font-style: italic; color: var(--text-color-primary);">"Service impeccable ! Mes colis de Guangzhou à Bukavu sont arrivés en un temps record. Le suivi en temps réel est un vrai soulagement."</p>
            <span style="font-size:12px; color:var(--text-color-secondary);">Importateur, Bukavu</span>
        </div>

        <!-- Témoignage 2 -->
        <div class="testimonial-card animate" style="animation-delay: 0.7s;">
            <div class="client-info" style="margin-bottom: 20px; margin-top: 0;">
                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?crop=faces&fit=crop&h=150&w=150" class="client-avatar" alt="Avatar">
                <div class="client-details">
                    <h4 style="margin:0; font-size:18px;">Maman Esther</h4>
                    <div class="star-rating" style="margin-bottom:0; font-size: 14px; margin-top: 5px;">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    </div>
                </div>
            </div>
            <p style="font-style: italic; color: var(--text-color-primary);">"L'équipe est très professionnelle. Ils ont géré toute la douane pour mon conteneur de Goma. Je recommande GLOCAR sans hésiter."</p>
            <span style="font-size:12px; color:var(--text-color-secondary);">Commerçante, Goma</span>
        </div>

        <!-- Témoignage 3 -->
        <div class="testimonial-card animate" style="animation-delay: 0.8s;">
            <div class="client-info" style="margin-bottom: 20px; margin-top: 0;">
                <img src="https://images.unsplash.com/photo-1531384441138-2736e62e0919?crop=faces&fit=crop&h=150&w=150" class="client-avatar" alt="Dieudonné B.">
                <div class="client-details">
                    <h4 style="margin:0; font-size:18px;">Dieudonné B.</h4>
                    <div class="star-rating" style="margin-bottom:0; font-size: 14px; margin-top: 5px;">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star-half-stroke"></i>
                    </div>
                </div>
            </div>
            <p style="font-style: italic; color: var(--text-color-primary);">"Enfin une agence sérieuse pour le fret maritime. Prix compétitifs et transparence totale sur les frais."</p>
            <span style="font-size:12px; color:var(--text-color-secondary);">Entrepreneur, Bukavu</span>
        </div>
    </div>

    <!-- Section: À Propos (Cible du bouton menu) -->
    <div id="about" style="margin-top: 100px; text-align: left; scroll-margin-top: 90px;" class="animate">
        <div class="card" style="display: flex; gap: 40px; align-items: center; flex-wrap: wrap; padding: 50px;">
            <div style="flex: 1; min-width: 300px;">
                <h2 style="font-size: 2.2rem; color: var(--text-color-primary); margin-bottom: 20px;">À propos de GLOCAR Logistics</h2>
                <p style="font-size: 1.1rem; color: var(--text-color-secondary);">
                    Fondée avec la mission de briser les barrières logistiques entre l'Asie et l'Afrique centrale, <strong>GLOCAR Logistics</strong> est devenue la référence pour le transport de marchandises de la Chine vers l'Est de la République Démocratique du Congo.
                </p>
                <p style="font-size: 1.1rem; color: var(--text-color-secondary);">
                    Spécialisés dans le fret aérien express et le fret maritime, nous nous engageons à offrir une transparence totale, une sécurité inégalée et des délais respectés pour les entrepreneurs de Bukavu et Goma.
                </p>
                <a href="about_us.php" class="btn" style="margin-top: 20px; display: inline-flex; align-self: flex-start;"><i class="fa-solid fa-arrow-right" style="margin-right: 8px;"></i> En savoir plus sur nous</a>
            </div>
            <div style="flex: 0.8; min-width: 300px; position: relative;">
                <img src="https://images.unsplash.com/photo-1578575437130-527eed3abbec?auto=format&fit=crop&w=800&q=80" alt="Logistique" style="width: 100%; border-radius: 15px; box-shadow: var(--shadow-lg);">
                <div style="position: absolute; bottom: -20px; right: -20px; background: var(--ios-blue); color: white; padding: 20px; border-radius: 15px; box-shadow: var(--shadow-md);">
                    <span style="font-size: 2rem; font-weight: 800; display: block;">+5 ans</span>
                    <span style="font-size: 0.9rem; text-transform: uppercase;">D'expertise</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Appel à l'Action (CTA) -->
    <div class="card animate" style="max-width: 900px; margin: 60px auto; background: linear-gradient(135deg, var(--ios-blue) 0%, #007aff 100%); color: white; border: none; text-align: center; padding: 60px 40px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0, 122, 255, 0.2);">
        <i class="fa-solid fa-paper-plane" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.8;"></i>
        <h2 style="color: white; font-size: 2.2rem; margin-bottom: 20px;">Prêt à expédier vos marchandises ?</h2>
        <p style="font-size: 1.1rem; opacity: 0.9; margin-bottom: 35px; max-width: 600px; margin-left: auto; margin-right: auto;">Obtenez une cotation gratuite en moins de 24h et rejoignez les entrepreneurs qui réussissent avec GLOCAR Logistics.</p>
        <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
            <a href="<?php echo isset($_SESSION['user_id']) ? 'dashboard.php' : 'register.php'; ?>" class="btn" style="background: white; color: var(--ios-blue); padding: 18px 45px; font-size: 1.2rem; border-radius: 15px; font-weight: 700; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">Commencer maintenant</a>
            <a href="https://wa.me/243843547974" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid white; padding: 18px 45px; font-size: 1.2rem; border-radius: 15px; backdrop-filter: blur(5px);">Nous contacter</a>
        </div>
    </div>
</section>

<?php include('footer.php'); ?>
