// Petites interactions de l'interface (aucune dépendance).
document.documentElement.classList.add('js');

// Photos : si une photo en ligne ne charge pas (pas d'internet), on affiche
// l'illustration locale prévue (data-secours), ou on retire l'image du fond.
const secourir = (img) => {
    if (img.dataset.secouru) return;
    img.dataset.secouru = '1';
    img.removeAttribute('srcset');
    if (img.dataset.secours) {
        img.classList.add('photo-secours');
        img.src = img.dataset.secours;
    } else {
        img.hidden = true;
    }
};
document.querySelectorAll('img[data-secours]').forEach((img) => {
    if (img.complete && img.naturalWidth === 0) secourir(img);
});
document.addEventListener('error', (e) => {
    if (e.target instanceof HTMLImageElement && e.target.hasAttribute('data-secours')) secourir(e.target);
}, true);

// En-tête : ombre légère dès que la page défile.
const entete = document.querySelector('[data-entete]');
if (entete) {
    const ombrer = () => entete.classList.toggle('defile', window.scrollY > 8);
    window.addEventListener('scroll', ombrer, { passive: true });
    ombrer();
}

// Menu mobile
const boutonMenu = document.querySelector('[data-menu]');
if (boutonMenu) {
    const menu = document.getElementById(boutonMenu.getAttribute('aria-controls'));
    boutonMenu.addEventListener('click', () => {
        const ouvert = menu.classList.toggle('ouvert');
        boutonMenu.setAttribute('aria-expanded', String(ouvert));
    });
}

// Messages flash : sortie animée, et fermeture automatique sauf pour les erreurs.
function retirerFlash(flash) {
    flash.classList.add('part');
    setTimeout(() => flash.remove(), 260);
}

document.querySelectorAll('.flash-temps').forEach((barre) => {
    const flash = barre.closest('.flash');
    let reste = 6000;
    let depart;
    let minuterie;
    const lancer = () => {
        clearTimeout(minuterie);
        depart = Date.now();
        minuterie = setTimeout(() => retirerFlash(flash), reste);
    };
    const suspendre = () => {
        if (!minuterie) return;
        clearTimeout(minuterie);
        minuterie = undefined;
        reste -= Date.now() - depart;
    };
    // En pause tant que la souris ou le clavier est dessus.
    const reprendre = () => {
        if (!flash.matches(':hover, :focus-within')) lancer();
    };
    flash.addEventListener('mouseenter', suspendre);
    flash.addEventListener('focusin', suspendre);
    flash.addEventListener('mouseleave', reprendre);
    flash.addEventListener('focusout', () => setTimeout(reprendre));
    lancer();
});

document.addEventListener('click', (e) => {
    // Fermer le menu du compte en cliquant à côté
    document.querySelectorAll('details[data-fermer-dehors][open]').forEach((d) => {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });

    // Fermer un message flash
    const fermer = e.target.closest('[data-fermer]');
    if (fermer) retirerFlash(fermer.closest('.flash'));

    // Montants proposés
    const rapide = e.target.closest('[data-montant]');
    if (rapide) {
        const champ = document.getElementById(rapide.parentElement.dataset.cible);
        champ.value = rapide.dataset.montant;
        champ.focus();
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('details[data-fermer-dehors][open]').forEach((d) => d.removeAttribute('open'));
    }
});

// Confirmation avant les actions irréversibles : fenêtre aux couleurs du site
// (à la place de window.confirm, dont le style ne peut pas être modifié).
const creer = (balise, classe, texte) => {
    const element = document.createElement(balise);
    element.className = classe;
    if (texte) element.textContent = texte;
    return element;
};

const demanderConfirmation = (message, surAccord) => {
    const verbe = message.split(' ')[0];
    const reglage = {
        Supprimer: { titre: 'Confirmer la suppression', oui: 'Supprimer', non: 'Annuler', style: 'btn-danger' },
        Clôturer: { titre: 'Clôturer la collecte', oui: 'Clôturer', non: 'Annuler', style: 'btn-primaire' },
        Déconnecter: { titre: 'Fermer les sessions', oui: 'Déconnecter', non: 'Annuler', style: 'btn-danger' },
        Annuler: { titre: 'Annuler l’engagement', oui: 'Oui, annuler', non: 'Non, garder', style: 'btn-danger' },
    }[verbe] || { titre: 'Confirmation', oui: 'Confirmer', non: 'Annuler', style: 'btn-primaire' };

    const fenetre = creer('dialog', 'confirmation');
    fenetre.setAttribute('aria-labelledby', 'confirmation-titre');
    fenetre.setAttribute('aria-describedby', 'confirmation-message');
    const titre = creer('h2', '', reglage.titre);
    titre.id = 'confirmation-titre';
    const texte = creer('p', '', message);
    texte.id = 'confirmation-message';
    const non = creer('button', 'btn btn-secondaire', reglage.non);
    const oui = creer('button', 'btn ' + reglage.style, reglage.oui);
    non.type = oui.type = 'button';
    non.autofocus = true; // Entrée ne supprime rien par accident
    const actions = creer('div', 'confirmation-actions');
    actions.append(non, oui);
    const corps = creer('div', 'confirmation-corps');
    corps.append(titre, texte, actions);
    const symbole = creer('div', 'confirmation-symbole', '!');
    symbole.setAttribute('aria-hidden', 'true');
    fenetre.append(symbole, corps);

    non.addEventListener('click', () => fenetre.close());
    oui.addEventListener('click', () => {
        fenetre.close();
        surAccord();
    });
    // Un clic sur le fond sombre ferme la fenêtre.
    fenetre.addEventListener('click', (e) => e.target === fenetre && fenetre.close());
    fenetre.addEventListener('close', () => fenetre.remove());
    document.body.appendChild(fenetre);
    fenetre.showModal();
};

document.addEventListener('submit', (e) => {
    const formulaire = e.target;
    const message = formulaire.dataset.confirmer;
    if (!message || formulaire.dataset.accord) return;
    e.preventDefault();
    const bouton = e.submitter;
    demanderConfirmation(message, () => {
        formulaire.dataset.accord = '1';
        formulaire.requestSubmit(bouton);
        delete formulaire.dataset.accord;
    });
});

// Inscription : les champs d'équipe ne concernent que les développeurs
const blocEquipe = document.querySelector('[data-equipe]');
if (blocEquipe) {
    const choix = document.querySelectorAll('input[name="inscription[profil]"]');
    const actualiser = () => {
        const selection = document.querySelector('input[name="inscription[profil]"]:checked');
        blocEquipe.hidden = !selection || selection.value !== 'developpeur';
    };
    choix.forEach((c) => c.addEventListener('change', actualiser));
    actualiser();
}

// Info-bulles des graphiques
let bulle = null;
const montrer = (cible, x, y) => {
    if (!bulle) {
        bulle = document.createElement('div');
        bulle.className = 'bulle';
        bulle.setAttribute('role', 'tooltip');
        document.body.appendChild(bulle);
    }
    bulle.textContent = cible.dataset.bulle;
    const { offsetWidth: l, offsetHeight: h } = bulle;
    bulle.style.left = Math.max(8, Math.min(window.innerWidth - l - 8, x - l / 2)) + 'px';
    bulle.style.top = Math.max(8, y - h - 12) + 'px';
};
const cacher = () => {
    if (bulle) {
        bulle.remove();
        bulle = null;
    }
};
document.addEventListener('pointermove', (e) => {
    const cible = e.target.closest('[data-bulle]');
    if (cible) montrer(cible, e.clientX, e.clientY);
    else cacher();
});
document.addEventListener('focusin', (e) => {
    const cible = e.target.closest('[data-bulle]');
    if (cible) {
        const r = cible.getBoundingClientRect();
        montrer(cible, r.left + r.width / 2, r.top);
    }
});
document.addEventListener('focusout', cacher);
window.addEventListener('scroll', cacher, { passive: true });

// Animations : apparition au défilement et compteurs.
// Rien n'est masqué sans JavaScript ou si l'utilisateur demande moins d'animations.
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
    const blocs = document.querySelectorAll(
        '.carte-projet, .etapes li, .ligne-projet, .credit, .tableau-cadre, .graphique, .decision, .avis, .section-tete, .mode, .appel-contenu, '
        + '.stats > div, .liste > *, .liste-messages li, .carte, .formulaire, .vide, .panneau'
    );
    const apparition = new IntersectionObserver((entrees) => {
        entrees.filter((e) => e.isIntersecting).forEach((e, i) => {
            apparition.unobserve(e.target);
            e.target.style.transitionDelay = i * 90 + 'ms';
            e.target.classList.add('visible');
            // Une fois affiché, le bloc reprend ses effets de survol habituels.
            setTimeout(() => {
                e.target.classList.remove('apparait', 'visible');
                e.target.style.transitionDelay = '';
            }, 700 + i * 90);
        });
    }, { threshold: 0.08 });
    blocs.forEach((bloc) => {
        if (!bloc.closest('details') && bloc.getBoundingClientRect().top > window.innerHeight * 0.92) {
            bloc.classList.add('apparait');
            apparition.observe(bloc);
        }
    });

    // Compteurs : le premier nombre du texte monte de 0 à sa valeur.
    const compter = (element) => {
        const texte = element.textContent;
        const trouve = texte.match(/\d+(?:[\s  ]\d{3})*/);
        if (!trouve) return;
        const cible = Number(trouve[0].replace(/\D/g, ''));
        if (!cible) return;
        const debut = performance.now();
        const image = (maintenant) => {
            const t = Math.min(1, (maintenant - debut) / 900);
            const valeur = Math.round(cible * (1 - Math.pow(1 - t, 3))).toLocaleString('fr-FR');
            element.textContent = t < 1 ? texte.replace(trouve[0], valeur) : texte;
            if (t < 1) requestAnimationFrame(image);
        };
        requestAnimationFrame(image);
    };
    document.querySelectorAll('.stats dd, .panneau-montant, .hero-chiffres dd').forEach(compter);
}

// Bouton « retour » : la page revient tout de suite de la mémoire du navigateur.
// On ne la redemande au serveur que si la connexion a changé depuis (déconnexion,
// connexion, autre compte), pour ne jamais remontrer une page d'une autre session.
const sessionPage = document.documentElement.dataset.session || '';
const lireSession = () => { try { return localStorage.getItem('cf-session'); } catch { return null; } };
window.addEventListener('pageshow', (e) => {
    if (e.persisted && lireSession() !== null && lireSession() !== sessionPage) {
        window.location.reload();
        return;
    }
    try { localStorage.setItem('cf-session', sessionPage); } catch { /* stockage indisponible */ }
});

// Bouton « Afficher / Masquer » des champs de mot de passe.
document.querySelectorAll('input[data-afficher], [data-mot-de-passe] input[type="password"]').forEach((champ) => {
    const cadre = document.createElement('div');
    cadre.className = 'champ-mdp';
    champ.before(cadre);
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.textContent = 'Afficher';
    bouton.addEventListener('click', () => {
        const cache = champ.type === 'password';
        champ.type = cache ? 'text' : 'password';
        bouton.textContent = cache ? 'Masquer' : 'Afficher';
    });
    cadre.append(champ, bouton);
});

// Inscription : règles du mot de passe cochées en direct.
const zoneMotDePasse = document.querySelector('[data-mot-de-passe]');
if (zoneMotDePasse) {
    const [saisie, confirmation] = zoneMotDePasse.querySelectorAll('input[type="password"]');

    // Mêmes règles que sur le serveur (PolitiqueMotDePasse).
    const regles = {
        longueur: (v) => [...v].length >= 12,
        majuscule: (v) => /\p{Lu}/u.test(v),
        minuscule: (v) => /\p{Ll}/u.test(v),
        chiffre: (v) => /\d/.test(v),
        symbole: (v) => /[^\p{L}\d]/u.test(v),
    };
    const message = zoneMotDePasse.querySelector('[data-correspondance]');
    const verifier = () => {
        zoneMotDePasse.querySelectorAll('[data-regle]').forEach((li) => {
            li.classList.toggle('ok', regles[li.dataset.regle](saisie.value));
        });
        const pareil = saisie.value === confirmation.value;
        message.textContent = confirmation.value === '' ? '' : (pareil ? 'Les deux mots de passe sont identiques.' : 'Les deux mots de passe sont différents.');
        message.classList.toggle('ok', pareil);
    };
    zoneMotDePasse.addEventListener('input', verifier);
    verifier();
}

// Onglets (Reçus / Envoyés…) : même pilule glissante que les menus.
if (window.cfPilule) document.querySelectorAll('.onglets').forEach((onglets) => window.cfPilule(onglets, 'onglets'));
