let tooltipTimeout;

// Gestion du thème Sombre/Clair
function toggleTheme() {
    document.body.classList.toggle('dark-theme');
    const theme = document.body.classList.contains('dark-theme') ? 'dark' : 'light';
    localStorage.setItem('glocar_theme_explicit', theme); // Enregistrer le choix explicite de l'utilisateur
}

// Fonction pour basculer la visibilité du mot de passe
function togglePasswordVisibility() {
    // On récupère les éléments relativement au bouton cliqué
    const toggleBtn = event.currentTarget;
    const wrapper = toggleBtn.closest('.password-wrapper');
    const inputTarget = wrapper.querySelector('input');
    const tooltip = wrapper.querySelector('.password-tooltip');
    
    // Animation de flou sur l'input
    inputTarget.classList.remove('password-reveal-animation');
    void inputTarget.offsetWidth; // Force le redémarrage de l'animation
    inputTarget.classList.add('password-reveal-animation');

    if (inputTarget.type === 'password') {
        inputTarget.type = 'text';
        toggleBtn.classList.add('is-active'); // Déclenche l'animation du SVG
        if (tooltip) tooltip.textContent = 'Masquer';
    } else {
        inputTarget.type = 'password';
        toggleBtn.classList.remove('is-active');
        if (tooltip) tooltip.textContent = 'Afficher';
    }
    
    // On met à jour le texte après le basculement
    updateTooltipText(inputTarget, tooltip);
}

// Nouvelle fonction pour gérer le texte du tooltip dynamiquement
function updateTooltipText(input, tooltip) {
    if (!tooltip) return;

    // On annule le timer en cours et on réaffiche le tooltip par défaut
    clearTimeout(tooltipTimeout);
    tooltip.classList.remove('is-hidden');

    const value = input.value;
    const isVisible = input.type === 'text';

    // Si le champ est vide
    if (value.length === 0) {
        tooltip.textContent = 'Afficher';
        return;
    }

    // Pour le champ confirmation ou autre, on affiche juste l'action
    if (input.id === 'confirm_password') {
        tooltip.textContent = isVisible ? 'Masquer' : 'Afficher';
        return;
    } else if (value.length < 8) {
        tooltip.textContent = '8 caractères min.';
    } else if (!/[A-Z]/.test(value)) {
        tooltip.textContent = 'Majuscule manquante';
    } else if (!/[a-z]/.test(value)) {
        tooltip.textContent = 'Minuscule manquante';
    } else if (!/\d/.test(value)) {
        tooltip.textContent = 'Chiffre manquant';
    } else if (!/[^A-Za-z0-9\s]/.test(value)) {
        tooltip.textContent = 'Symbole manquant';
    } else {
        // Si valide, on affiche l'action possible
        tooltip.textContent = isVisible ? 'Masquer' : 'Afficher';
        
        // On lance le délai de 2 secondes pour faire disparaître le tooltip
        tooltipTimeout = setTimeout(() => {
            tooltip.classList.add('is-hidden');
        }, 2000);
    }
}

// Ajout d'un écouteur d'événement pour réagir à la saisie au clavier
document.addEventListener('DOMContentLoaded', () => {
    // Initialisation du thème
    const userExplicitTheme = localStorage.getItem('glocar_theme_explicit');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    if (userExplicitTheme === 'dark' || (userExplicitTheme === null && prefersDark)) {
        document.body.classList.add('dark-theme');
    } else if (userExplicitTheme === 'light' || (userExplicitTheme === null && !prefersDark)) {
        document.body.classList.remove('dark-theme');
    }

    // Écoute des changements de préférence système en temps réel
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
        if (localStorage.getItem('glocar_theme_explicit') === null) { // Si l'utilisateur n'a pas fait de choix explicite
            toggleTheme(); // Bascule le thème pour s'aligner avec la préférence système
        }
    });

    const inputs = document.querySelectorAll('input[type="password"]');
    inputs.forEach(input => {
        const wrapper = input.parentElement;
        const tooltip = wrapper.querySelector('.password-tooltip');
        if (tooltip) {
            input.addEventListener('input', () => { // Écouteur pour la saisie
                updateTooltipText(input, tooltip);
                if (input.id === 'confirm_password' || input.id === 'password') {
                    validatePasswordConfirmation();
                }
            });
            input.addEventListener('focus', () => updateTooltipText(input, tooltip));
        }
        // Pour la page reset_password, on veut aussi la validation de confirmation
        if (input.id === 'confirm_password' && document.getElementById('password')) {
            input.addEventListener('input', validatePasswordConfirmation);
        }
    });

    const addOrderForm = document.getElementById('addOrderForm');
    const submitAddOrderBtn = document.getElementById('submitAddOrderBtn');
    const formMessage = document.getElementById('form-message');
    const uploadProgressBarContainer = document.getElementById('uploadProgressBarContainer');
    const uploadProgressBar = document.getElementById('uploadProgressBar');

    // Fonction pour afficher les messages
    function displayMessage(element, msg, type) {
        let icon = '';
        if (type === 'success') {
            icon = '<i class="fa-solid fa-circle-check pulse-icon" style="margin-right: 8px;"></i>';
            element.style.backgroundColor = 'rgba(52, 199, 89, 0.1)';
            element.style.color = '#34c759';
        } else if (type === 'error') {
            icon = '<i class="fa-solid fa-circle-xmark shake-icon" style="margin-right: 8px;"></i>';
            element.style.backgroundColor = 'rgba(255, 59, 48, 0.1)';
            element.style.color = 'var(--ios-red)';
        } else { // info
            icon = '<i class="fa-solid fa-circle-info" style="margin-right: 8px;"></i>';
            element.style.backgroundColor = 'rgba(0, 122, 255, 0.1)';
            element.style.color = 'var(--ios-blue)';
        }
        element.innerHTML = icon + msg;
        element.style.display = 'block';
    }

    // Gestion du formulaire d'ajout de commande
    if (addOrderForm && formMessage) {
        addOrderForm.addEventListener('submit', function(event) {
            event.preventDefault(); // Empêche l'action par défaut du bouton

            // Effacer les messages précédents
            formMessage.style.display = 'none';
            formMessage.innerHTML = '';

            // Désactiver le bouton pour éviter les envois multiples
            if (submitAddOrderBtn) submitAddOrderBtn.disabled = true;

            const formData = new FormData(addOrderForm);

            // Validation côté client (peut être étendue)
            if (!formData.get('client_id') || !formData.get('product_name') || !formData.get('quantity') || !formData.get('category') || !formData.get('price_paid') || !formData.get('destination')) {
                displayMessage(formMessage, "Veuillez remplir tous les champs obligatoires.", "error");
                formMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (submitAddOrderBtn) submitAddOrderBtn.disabled = false;
                return;
            }

            // Afficher la barre de progression
            if (uploadProgressBarContainer) {
                uploadProgressBarContainer.style.display = 'block';
                uploadProgressBar.style.width = '0%';
            }

            fetch(addOrderForm.action, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (uploadProgressBar) {
                    uploadProgressBar.style.width = '100%'; // Mettre à jour à 100% une fois la réponse reçue
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    displayMessage(formMessage, data.message, "success");
                    addOrderForm.reset(); // Effacer le formulaire
                    // Réinitialiser l'aperçu de l'image
                    const previewImg = addOrderForm.querySelector('.file-upload-preview');
                    if (previewImg) {
                        previewImg.src = '#';
                        previewImg.style.display = 'none';
                    }

                    // Initialisation du compte à rebours
                    let timeLeft = 3;
                    const originalMessage = data.message;
                    
                    // Injection du message avec la structure de la barre de progression
                    formMessage.innerHTML = `
                        <i class="fa-solid fa-circle-check pulse-icon" style="margin-right: 8px;"></i>${originalMessage}<br>
                        <small id="countdown-text">Redirection vers le tableau de bord dans ${timeLeft} secondes...</small>
                        <div style="width: 100%; height: 4px; background: rgba(52, 199, 89, 0.2); border-radius: 2px; margin-top: 10px; overflow: hidden;">
                            <div id="countdown-bar" style="width: 100%; height: 100%; background: #34c759; transition: width 1s linear;"></div>
                        </div>
                    `;

                    const countdownBar = document.getElementById('countdown-bar');
                    const countdownText = document.getElementById('countdown-text');

                    const countdownInterval = setInterval(() => {
                        timeLeft--;
                        if (timeLeft > 0) {
                            countdownText.innerHTML = `Redirection vers le tableau de bord dans ${timeLeft} seconde${timeLeft > 1 ? 's' : ''}...`;
                            countdownBar.style.width = (timeLeft / 3 * 100) + '%';
                        } else {
                            countdownBar.style.width = '0%';
                            clearInterval(countdownInterval);
                            window.location.href = 'dashboard.php';
                        }
                    }, 1000);

                } else {
                    displayMessage(formMessage, data.message, "error");
                }
                formMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
            })
            .catch(error => {
                console.error('Erreur:', error);
                displayMessage(formMessage, "Une erreur de communication est survenue.", "error");
            })
            .finally(() => {
                if (uploadProgressBarContainer) {
                    uploadProgressBarContainer.style.display = 'none';
                }
                if (submitAddOrderBtn) submitAddOrderBtn.disabled = false;
            });
        });
    }

    // Bouton pour vider le formulaire
    const clearFormBtn = document.getElementById('clearFormBtn');
    if (clearFormBtn && addOrderForm) {
        clearFormBtn.addEventListener('click', () => {
            if (confirm('Voulez-vous vraiment vider tout le formulaire ?')) {
                addOrderForm.reset();
                formMessage.style.display = 'none';
                formMessage.innerHTML = '';
                // Réinitialiser l'aperçu de l'image via la fonction existante
                const fileInput = addOrderForm.querySelector('input[type="file"]');
                if (fileInput) previewImage(fileInput);
            }
        });
    }

    // Gestion du formulaire de modification de commande (similaire à l'ajout)
    const editOrderForm = document.getElementById('editOrderForm');
    const submitEditOrderBtn = document.getElementById('submitEditOrderBtn');

    if (submitEditOrderBtn && editOrderForm && formMessage) {
        submitEditOrderBtn.addEventListener('click', function(event) {
            event.preventDefault();

            formMessage.style.display = 'none';
            formMessage.innerHTML = '';

            const formData = new FormData(editOrderForm);

            // Afficher la barre de progression
            if (uploadProgressBarContainer) {
                uploadProgressBarContainer.style.display = 'block';
                uploadProgressBar.style.width = '0%';
            }

            fetch(editOrderForm.action, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (uploadProgressBar) {
                    uploadProgressBar.style.width = '100%';
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    displayMessage(formMessage, data.message, "success");
                    // Pour la modification, on peut recharger la page ou rediriger après un court délai
                    setTimeout(() => {
                        window.location.href = 'dashboard.php'; // Rediriger vers le tableau de bord
                    }, 1500);
                } else {
                    displayMessage(formMessage, data.message, "error");
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                displayMessage(formMessage, "Une erreur de communication est survenue.", "error");
            })
            .finally(() => {
                if (uploadProgressBarContainer) {
                    uploadProgressBarContainer.style.display = 'none';
                }
            });
        });
    }

    // --- Notification sonore pour les nouveaux messages ---
    const unreadBadge = document.getElementById('unread-badge');
    let lastUnreadCount = unreadBadge ? parseInt(unreadBadge.textContent.trim() || 0) : 0;

    // Demander la permission pour les notifications de bureau au chargement
    if ("Notification" in window && Notification.permission === "default") {
        Notification.requestPermission();
    }

    function checkNewMessages() {
        fetch('check_unread_messages.php')
            .then(response => response.json())
            .then(data => {
                const badge = document.getElementById('unread-badge');
                const sound = document.getElementById('notification-sound');
                
                if (badge) {
                    if (data.unread_count > 0) {
                        badge.textContent = data.unread_count;
                        badge.style.display = 'inline-block';
                        
                        // Si le nombre a augmenté, on joue le son
                        if (data.unread_count > lastUnreadCount && sound && data.sound_enabled) {
                            sound.play().catch(e => console.warn("L'auto-play audio nécessite une interaction utilisateur préalable."));
                            
                            // Afficher la notification Push Desktop
                            if (data.push_enabled && "Notification" in window && Notification.permission === "granted") {
                                const notification = new Notification("GLOCAR Logistics", {
                                    body: `Vous avez reçu un nouveau message (${data.unread_count} non lu${data.unread_count > 1 ? 's' : ''}).`,
                                    icon: "img/glocar.jpeg"
                                });

                                // Fermeture automatique de la notification après 5 secondes
                                setTimeout(() => notification.close(), 5000);

                                notification.onclick = function(event) {
                                    event.preventDefault(); // Empêche le comportement par défaut du navigateur
                                    window.focus(); // Tente de ramener la fenêtre au premier plan
                                    const messagesLink = document.getElementById('nav-messages-link');
                                    if (messagesLink) {
                                        window.location.href = messagesLink.href;
                                    }
                                };
                            }
                        }
                    } else {
                        badge.style.display = 'none';
                    }
                    lastUnreadCount = data.unread_count;
                }
            })
            .catch(err => console.error('Erreur de vérification des messages:', err));
    }

    // Gestion intelligente de la fréquence (Polling) pour économiser le serveur
    if (document.getElementById('nav-messages-link')) {
        const POLLING_DELAY = 60000; // Fréquence en millisecondes (ex: 60000 = 1 minute)
        let messageTimer = setInterval(checkNewMessages, POLLING_DELAY);

        // Optimisation : On stoppe les requêtes si l'onglet est en arrière-plan
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                // L'utilisateur revient sur la page : on vérifie immédiatement et on relance le timer
                checkNewMessages();
                if (!messageTimer) {
                    messageTimer = setInterval(checkNewMessages, POLLING_DELAY);
                }
            } else {
                // L'onglet est masqué : on arrête le timer pour libérer le serveur
                clearInterval(messageTimer);
                messageTimer = null;
            }
        });
    }

    // Fonction générique pour animer les chiffres
    function animateValue(id, target) {
        const el = document.getElementById(id);
        if (!el) return;
        const currentVal = parseInt(el.textContent.replace(/\s/g, '') || 0);
        if (currentVal === target) return;

        const duration = 2000;
        const stepTime = 30;
        const steps = duration / stepTime;
        const increment = (target - currentVal) / steps;
        let current = currentVal;

        const timer = setInterval(() => {
            current += increment;
            if ((increment > 0 && current >= target) || (increment < 0 && current <= target)) {
                el.textContent = target.toLocaleString('fr-FR');
                clearInterval(timer);
            } else {
                el.textContent = Math.floor(current).toLocaleString('fr-FR');
            }
        }, stepTime);
    }

    // Lancement initial des animations sur index.php
    const statsElements = ['total-orders-counter', 'delivered-counter', 'transit-counter', 'quantity-counter'];
    statsElements.forEach(id => {
        const el = document.getElementById(id);
        if (el) animateValue(id, parseInt(el.getAttribute('data-target')));
    });

    // Automatisation : Polling des stats toutes les 30 secondes
    if (document.getElementById('delivered-counter')) {
        setInterval(() => {
            fetch('get_live_stats.php')
                .then(r => r.json())
                .then(data => {
                    animateValue('total-orders-counter', data.total_all_orders);
                    animateValue('delivered-counter', data.total_delivered);
                    animateValue('transit-counter', data.total_transit);
                    animateValue('quantity-counter', data.total_quantity);
                });
        }, 30000);
    }

    // Feedback visuel pour le téléchargement PDF
    document.querySelectorAll('.btn-pdf').forEach(btn => {
        btn.addEventListener('click', function() {
            const originalHTML = this.innerHTML;
            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Préparation...';
            setTimeout(() => {
                this.innerHTML = originalHTML;
            }, 2000);
        });
    });
});

// Fonction pour valider la confirmation du mot de passe
function validatePasswordConfirmation() {
    const password = document.getElementById('password');
    const confirm_password = document.getElementById('confirm_password');
    const error_message = document.getElementById('password_match_error');

    if (password.value === confirm_password.value) {
        confirm_password.setCustomValidity(''); // Efface toute erreur de validation native
        error_message.textContent = ''; // Efface le message d'erreur
        confirm_password.classList.remove('invalid-match'); // Supprime la classe visuelle d'erreur
    } else {
        confirm_password.setCustomValidity("Les mots de passe ne correspondent pas."); // Définit une erreur de validation native
        error_message.textContent = "Les mots de passe ne correspondent pas."; // Affiche le message d'erreur
        confirm_password.classList.add('invalid-match'); // Ajoute la classe visuelle d'erreur
    }
}

// Fonction pour supprimer un message
function deleteMessage(messageId) {
    if (!confirm('Voulez-vous vraiment supprimer ce message ?')) return;
    
    const formData = new FormData();
    formData.append('message_id', messageId);

    fetch('delete_message.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success && typeof refreshChat === 'function') {
            refreshChat();
        }
    }).catch(err => console.error('Erreur suppression:', err));
}

// Fonction pour l'aperçu de l'image lors de l'upload
function previewImage(input) {
    const wrapper = input.parentElement;
    const preview = wrapper.querySelector('.file-upload-preview');
    const text = wrapper.querySelector('span');
    const icon = wrapper.querySelector('i');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            text.textContent = input.files[0].name;
            icon.style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = "#";
        preview.style.display = 'none';
        text.textContent = 'Cliquez ou glissez une photo ici';
        if (input.name === 'product_image') wrapper.querySelector('.progress-container').style.display = 'none'; // Hide progress bar
        icon.style.display = 'block';
    }
}

// Vous pouvez ajouter ici d'autres fonctions JavaScript ou des écouteurs d'événements
// par exemple, pour valider le formulaire avant soumission.