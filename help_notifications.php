<?php
include('config.php');
include('header.php');
?>

<div class="animate" style="max-width: 800px; margin: 40px auto; padding: 0 20px;">
    <div class="card">
        <h2 style="margin-bottom: 25px;"><i class="fa-solid fa-bell"></i> Aide : Activer les Notifications</h2>
        <p style="color: var(--text-color-secondary); margin-bottom: 20px;">
            Pour ne manquer aucune mise à jour importante concernant vos commandes, nous vous recommandons d'activer les notifications de GLOCAR Logistics sur votre navigateur. Voici comment faire :
        </p>

        <h3 style="margin-top: 30px; margin-bottom: 15px;"><i class="fa-solid fa-globe"></i> Étape 1 : Demander la permission</h3>
        <p>
            Lorsque vous visitez notre site, votre navigateur peut vous demander si vous souhaitez autoriser les notifications. Cliquez sur **"Autoriser"** ou **"Allow"** dans la petite fenêtre qui apparaît.
        </p>
        <div style="background: var(--card-bg-secondary-tint); padding: 15px; border-radius: 12px; border: 1px solid var(--border-color); margin-top: 15px; margin-bottom: 30px;">
            <p style="font-size: 14px; color: var(--text-color-secondary); text-align: center;">
                <i class="fa-solid fa-circle-info" style="color: var(--ios-blue); margin-right: 5px;"></i>
                Si vous avez accidentellement bloqué les notifications, suivez les étapes ci-dessous pour les réactiver manuellement.
            </p>
        </div>

        <h3 style="margin-top: 30px; margin-bottom: 15px;"><i class="fa-solid fa-gear"></i> Étape 2 : Réactiver manuellement (si nécessaire)</h3>

        <h4 style="margin-top: 20px; color: var(--ios-blue);"><i class="fa-brands fa-chrome"></i> Google Chrome</h4>
        <ol style="margin-left: 20px; color: var(--text-color-primary);">
            <li style="margin-bottom: 10px;">Cliquez sur l'icône de **cadenas** <i class="fa-solid fa-lock" style="color: var(--text-color-secondary);"></i> à gauche de l'adresse du site (<code>glocar.com</code>) dans la barre d'adresse.</li>
            <li style="margin-bottom: 10px;">Sélectionnez **"Paramètres du site"** ou **"Site settings"**.</li>
            <li style="margin-bottom: 10px;">Trouvez la section **"Notifications"** et changez le paramètre en **"Autoriser"** ou **"Allow"**.</li>
            <li>Rechargez la page.</li>
        </ol>

        <h4 style="margin-top: 20px; color: var(--ios-blue);"><i class="fa-brands fa-firefox-browser"></i> Mozilla Firefox</h4>
        <ol style="margin-left: 20px; color: var(--text-color-primary);">
            <li style="margin-bottom: 10px;">Cliquez sur l l'icône de **cadenas** <i class="fa-solid fa-lock" style="color: var(--text-color-secondary);"></i> à gauche de l'adresse du site dans la barre d'adresse.</li>
            <li style="margin-bottom: 10px;">Cliquez sur la flèche **">"** à côté de "Connexion sécurisée".</li>
            <li style="margin-bottom: 10px;">Cliquez sur **"Plus d'informations"** ou **"More information"**.</li>
            <li style="margin-bottom: 10px;">Allez dans l'onglet **"Permissions"**.</li>
            <li style="margin-bottom: 10px;">Trouvez **"Recevoir des notifications"** et assurez-vous que la case **"Autoriser"** est cochée.</li>
            <li>Rechargez la page.</li>
        </ol>

        <h4 style="margin-top: 20px; color: var(--ios-blue);"><i class="fa-brands fa-edge"></i> Microsoft Edge</h4>
        <ol style="margin-left: 20px; color: var(--text-color-primary);">
            <li style="margin-bottom: 10px;">Cliquez sur l'icône de **cadenas** <i class="fa-solid fa-lock" style="color: var(--text-color-secondary);"></i> à gauche de l'adresse du site dans la barre d'adresse.</li>
            <li style="margin-bottom: 10px;">Sélectionnez **"Autorisations pour ce site"** ou **"Permissions for this site"**.</li>
            <li style="margin-bottom: 10px;">Trouvez **"Notifications"** et changez le paramètre en **"Autoriser"** ou **"Allow"**.</li>
            <li>Rechargez la page.</li>
        </ol>

        <h4 style="margin-top: 20px; color: var(--ios-blue);"><i class="fa-brands fa-safari"></i> Safari (macOS)</h4>
        <ol style="margin-left: 20px; color: var(--text-color-primary);">
            <li style="margin-bottom: 10px;">Dans la barre de menu Safari, allez dans **"Safari" > "Préférences"**.</li>
            <li style="margin-bottom: 10px;">Cliquez sur l'onglet **"Sites web"**.</li>
            <li style="margin-bottom: 10px;">Dans la barre latérale gauche, sélectionnez **"Notifications"**.</li>
            <li style="margin-bottom: 10px;">Trouvez <code>glocar.com</code> dans la liste et changez son paramètre en **"Autoriser"**.</li>
            <li>Rechargez la page.</li>
        </ol>

        <h3 style="margin-top: 40px; margin-bottom: 15px;"><i class="fa-solid fa-circle-question"></i> Toujours pas de notifications ?</h3>
        <p>
            Si vous rencontrez toujours des problèmes, assurez-vous que les notifications ne sont pas désactivées au niveau de votre système d'exploitation (Windows, macOS, Android, iOS).
        </p>
        <p style="margin-bottom: 30px;">
            N'hésitez pas à contacter notre support client si vous avez besoin d'aide supplémentaire.
        </p>

        <div style="text-align: center;">
            <a href="dashboard.php" class="btn" style="background-color: var(--ios-blue);"><i class="fa-solid fa-arrow-left"></i> Retour au Tableau de Bord</a>
        </div>
    </div>
</div>

<?php include('footer.php'); ?>