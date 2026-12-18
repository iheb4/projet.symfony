<?php

namespace App\Tests;

use App\Entity\Equipe;
use App\Repository\EquipeRepository;
use App\Entity\Message;
use App\Entity\Projet;
use App\Entity\Review;
use App\Entity\Subvention;
use App\Entity\TypeEquipe;
use App\Entity\User;
use App\Enum\StatutProjet;
use App\Enum\TypeSubvention;
use App\Security\Jeton;
use App\Security\PolitiqueMotDePasse;
use App\Security\VerrouConnexion;
use App\Service\ComptesDemo;
use App\Service\Money;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/**
 * Chaque test rejoue un cas d'utilisation du cahier des charges, sur une base
 * remplie avec les données de démonstration.
 */
class CasUtilisationTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        // Base neuve à chaque test : la vraie migration, puis les données de démonstration.
        @unlink(\dirname(__DIR__).'/var/test.db');
        $this->client = static::createClient();
        // Remet à zéro le compteur des essais de connexion.
        static::getContainer()->get('cache.app')->clear();

        $application = new Application($this->client->getKernel());
        $application->setAutoExit(false);
        foreach (['doctrine:migrations:migrate', 'app:seed'] as $commande) {
            $entree = new ArrayInput(['command' => $commande]);
            $entree->setInteractive(false);
            self::assertSame(0, $application->run($entree, new NullOutput()), $commande);
        }
        $this->em()->clear();
    }

    public function testVisiteurConsulteLesProjetsApprouves(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Financez les projets');

        $this->client->request('GET', '/projets');
        self::assertSelectorTextContains('body', 'Station solaire');
        self::assertSelectorTextNotContains('body', 'Club de robotique');

        $this->client->request('GET', '/projets?q=poterie');
        self::assertSelectorTextContains('body', 'Atelier de poterie');
        self::assertSelectorTextNotContains('body', 'Station solaire');

        // Un projet en attente n'est pas public.
        $this->client->request('GET', '/projets/'.$this->projet('Club de robotique')->getId());
        self::assertResponseRedirects();
    }

    public function testInscriptionDonneur(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'inscription[profil]' => 'donneur',
            'inscription[prenom]' => 'Test',
            'inscription[nom]' => 'Donneur',
            'inscription[email]' => 'nouveau@exemple.tn',
            'inscription[motDePasse][first]' => 'Olivier#Sable-2027',
            'inscription[motDePasse][second]' => 'Olivier#Sable-2027',
        ]);
        self::assertResponseRedirects('/tableau-de-bord');

        $user = $this->user('nouveau@exemple.tn');
        self::assertSame(TypeEquipe::DONNEUR, $user->getRoleCode());
        self::assertContains('ROLE_DONNEUR', $user->getRoles());
        self::assertNotSame('Olivier#Sable-2027', $user->getPassword());
    }

    public function testInscriptionDeveloppeurAvecNouvelleEquipe(): void
    {
        $this->client->request('GET', '/inscription?profil=developpeur');
        $this->client->submitForm('Créer mon compte', [
            'inscription[profil]' => 'developpeur',
            'inscription[nouvelleEquipe]' => 'Équipe Test',
            'inscription[prenom]' => 'Dev',
            'inscription[nom]' => 'Test',
            'inscription[email]' => 'devtest@exemple.tn',
            'inscription[motDePasse][first]' => 'Olivier#Sable-2027',
            'inscription[motDePasse][second]' => 'Olivier#Sable-2027',
        ]);
        self::assertResponseRedirects('/tableau-de-bord');

        $user = $this->user('devtest@exemple.tn');
        self::assertSame('Équipe Test', $user->getEquipe()->getNom());
        self::assertContains('ROLE_DEV', $user->getRoles());
    }

    public function testConnexionRefuseeAvecMauvaisMotDePasse(): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'dev@crowdfund.local', '_password' => 'faux']);
        $this->client->followRedirect();
        self::assertSelectorExists('.alerte, .flash, [role="alert"]');

        $this->client->submitForm('Se connecter', ['_username' => 'dev@crowdfund.local', '_password' => $this->motDePasse('dev@crowdfund.local')]);
        self::assertResponseRedirects();
    }

    public function testDeveloppeurCreeEtSoumetUnProjet(): void
    {
        $this->connecter('dev');
        $this->client->request('GET', '/projets/nouveau');
        $this->client->submitForm('Envoyer au jury', [
            'projet[titre]' => 'Compostage à la cantine',
            'projet[description]' => 'Un composteur collectif pour transformer les restes de la cantine en engrais pour le jardin.',
            'projet[montant]' => '800',
            'projet[duree]' => '30',
        ]);
        self::assertResponseRedirects();

        $projet = $this->projet('Compostage');
        self::assertSame(StatutProjet::EN_ATTENTE, $projet->getStatus());
        self::assertFalse($projet->isApprouved());
        self::assertSame('Équipe Soleil', $projet->getEquipe()->getNom());
    }

    public function testDescriptionTropCourteRefusee(): void
    {
        $this->connecter('dev');
        $this->client->request('GET', '/projets/nouveau');
        $this->client->submitForm('Enregistrer le brouillon', [
            'projet[titre]' => 'X',
            'projet[description]' => 'court',
            'projet[montant]' => '5',
            'projet[duree]' => '1000',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testJuryApprouveUnProjet(): void
    {
        $id = $this->projet('Club de robotique')->getId();
        $this->connecter('jury');
        $this->client->request('GET', '/jury/'.$id);
        $this->client->submitForm('Approuver le projet', [
            'evaluation[note]' => '5',
            'evaluation[commentaire]' => 'Très bon projet pour le collège.',
        ]);
        self::assertResponseRedirects('/jury');

        $projet = $this->projet('Club de robotique');
        self::assertSame(StatutProjet::APPROUVE, $projet->getStatus());
        self::assertTrue($projet->isApprouved());
        self::assertNotNull($projet->getApprouvedAt());
        self::assertSame('Jury académique', $projet->getJury()->getNom());
    }

    public function testJuryRefusePuisLeDeveloppeurRenvoie(): void
    {
        $id = $this->projet('Club de robotique')->getId();
        $this->connecter('jury');
        $this->client->request('GET', '/jury/'.$id);
        $this->client->submitForm('Refuser le projet', [
            'evaluation[note]' => '2',
            'evaluation[commentaire]' => 'Précisez le budget des kits.',
        ]);
        self::assertSame(StatutProjet::REJETE, $this->projet('Club de robotique')->getStatus());

        $this->connecter('dev');
        $this->client->request('GET', '/projets/'.$id.'/modifier');
        $this->client->submitForm('Envoyer au jury');
        self::assertSame(StatutProjet::EN_ATTENTE, $this->projet('Club de robotique')->getStatus());
    }

    public function testDonneurSubventionneEnCreditEtPaie(): void
    {
        $projet = $this->projet('Bibliothèque mobile');
        $avant = $projet->getMontantCollecte();

        $this->connecter('donneur');
        $this->client->request('GET', '/projets/'.$projet->getId());
        $this->client->submitForm('Continuer vers le paiement', [
            'subvention[typeSubvention]' => 'credit',
            'subvention[montant]' => '300',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        $this->client->submitForm("Payer 300\u{00A0}TND", ['paiement[methode]' => 'd17']);
        self::assertResponseRedirects();

        $projet = $this->projet('Bibliothèque mobile');
        self::assertSame($avant + 300.0, $projet->getMontantCollecte());
        $subvention = $this->em()->getRepository(Subvention::class)->findOneBy(['montant' => '300.00', 'projet' => $projet->getId()]);
        self::assertSame(TypeSubvention::CREDIT, $subvention->getTypeSubvention());
        self::assertNotNull($subvention->getPaiement());
    }

    public function testMontantSuperieurAuResteRefuse(): void
    {
        $projet = $this->projet('Bibliothèque mobile');
        $this->connecter('donneur');
        $this->client->request('GET', '/projets/'.$projet->getId());
        $this->client->submitForm('Continuer vers le paiement', [
            'subvention[typeSubvention]' => 'gratuit',
            'subvention[montant]' => '999999',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testObjectifAtteintFermeLaCollecte(): void
    {
        $projet = $this->projet('Bibliothèque mobile');
        $reste = $projet->getResteAFinancer();

        $this->connecter('donneur');
        $this->client->request('GET', '/projets/'.$projet->getId());
        $this->client->submitForm('Continuer vers le paiement', [
            'subvention[typeSubvention]' => 'gratuit',
            'subvention[montant]' => (string) $reste,
        ]);
        $this->client->followRedirect();
        $this->client->submitForm('Payer '.Money::format($reste), ['paiement[methode]' => 'carte']);

        self::assertSame(StatutProjet::FINANCE, $this->projet('Bibliothèque mobile')->getStatus());
        $this->client->followRedirect();
        self::assertSelectorNotExists('[name="subvention[montant]"]');
    }

    public function testEquipeRembourseUnCreditParReglements(): void
    {
        $this->connecter('dev');
        $crawler = $this->client->request('GET', '/remboursements');
        self::assertResponseIsSuccessful();
        $formulaire = $crawler->filter('form[action^="/remboursements/"]')->first();
        $url = $formulaire->attr('action');
        $jeton = $formulaire->filter('input[name="_token"]')->attr('value');
        $id = (int) basename($url);
        $montant = (float) $this->em()->find(Subvention::class, $id)->getMontant();

        $this->client->request('POST', $url, ['_token' => $jeton, 'montant' => '1000']);
        $this->em()->clear();
        self::assertSame(1000.0, $this->em()->find(Subvention::class, $id)->getMontantRembourse());

        // Impossible de rembourser plus que ce qui reste.
        $this->client->request('POST', $url, ['_token' => $jeton, 'montant' => (string) $montant]);
        $this->em()->clear();
        self::assertSame(1000.0, $this->em()->find(Subvention::class, $id)->getMontantRembourse());
    }

    public function testDonneurPublieUnSeulAvis(): void
    {
        $sansSoutien = $this->projet('Bibliothèque mobile')->getId();
        $id = $this->projet('Irrigation')->getId();
        $this->connecter('donneur');
        // Sans subvention payée sur un projet, pas de formulaire d'avis.
        $this->client->request('GET', '/projets/'.$sansSoutien);
        self::assertSelectorNotExists('[name="review[contenu]"]');
        $this->client->request('GET', '/projets/'.$id);
        $this->client->submitForm('Publier mon avis', ['review[note]' => '4', 'review[contenu]' => 'Belle initiative pour les enfants.']);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Belle initiative');
        self::assertSelectorNotExists('[name="review[contenu]"]');
    }

    public function testMessagerie(): void
    {
        $dev = $this->user('dev@crowdfund.local');
        $this->connecter('donneur');
        $this->client->request('GET', '/messages/nouveau?a='.$dev->getId());
        $this->client->submitForm('Envoyer', ['message[sujet]' => 'Une question', 'message[contenu]' => 'Quand commencez-vous ?']);
        self::assertResponseRedirects();

        $message = $this->em()->getRepository(Message::class)->findOneBy(['sujet' => 'Une question']);
        self::assertFalse($message->isLu());

        $this->connecter('dev');
        $this->client->request('GET', '/messages/'.$message->getId());
        self::assertSelectorTextContains('body', 'Quand commencez-vous');
        $this->em()->clear();
        self::assertTrue($this->em()->find(Message::class, $message->getId())->isLu());

        // Une autre personne ne peut pas lire ce message.
        $this->connecter('jury');
        $this->client->request('GET', '/messages/'.$message->getId());
        self::assertResponseStatusCodeSame(404);
    }

    public function testBadgeMessagesDisparaitQuandOnOuvreReçus(): void
    {
        $dev = $this->user('dev@crowdfund.local');
        $this->connecter('donneur');
        $this->client->request('GET', '/messages/nouveau?a='.$dev->getId());
        $this->client->submitForm('Envoyer', ['message[sujet]' => 'Badge', 'message[contenu]' => 'Un message pour tester le badge.']);

        $this->connecter('dev');
        $this->client->request('GET', '/projets');
        self::assertSelectorExists('.bouton-icone .badge');

        // Ouvrir « Reçus » : le badge disparaît, le nouveau message reste surligné cette fois-ci.
        $this->client->request('GET', '/messages');
        self::assertSelectorNotExists('.bouton-icone .badge');
        self::assertSelectorExists('.liste-messages li.non-lu');

        $this->client->request('GET', '/messages');
        self::assertSelectorNotExists('.liste-messages li.non-lu');
        self::assertSelectorNotExists('.bouton-icone .badge');
    }

    public function testModifierSonProfilEtSonMotDePasse(): void
    {
        $this->connecter('donneur');
        $this->client->request('GET', '/profil');
        $this->client->submitForm('Enregistrer', ['profil[prenom]' => 'Salima']);
        self::assertResponseRedirects('/profil');
        self::assertSame('Salima', $this->user('donneur@crowdfund.local')->getPrenom());

        $this->client->request('GET', '/profil');
        $this->client->submitForm('Changer le mot de passe', [
            'mot_de_passe[actuel]' => $this->motDePasse('donneur@crowdfund.local'),
            'mot_de_passe[nouveau][first]' => 'Cedre#Plume-4821',
            'mot_de_passe[nouveau][second]' => 'Cedre#Plume-4821',
        ]);
        self::assertResponseRedirects('/profil');
    }

    public function testAdminGereEquipesUtilisateursEtAvis(): void
    {
        $this->connecter('admin');
        $this->client->request('GET', '/admin/equipes');
        $type = $this->em()->getRepository(TypeEquipe::class)->findOneBy(['code' => TypeEquipe::JURY]);
        $this->client->submitForm('Créer l’équipe', ['equipe[nom]' => 'Jury industriel', 'equipe[typeEquipe]' => (string) $type->getId()]);
        self::assertResponseRedirects('/admin/equipes');
        $equipe = $this->em()->getRepository(Equipe::class)->findOneBy(['nom' => 'Jury industriel']);
        self::assertNotNull($equipe);

        $crawler = $this->client->request('GET', '/admin/utilisateurs');
        $youssef = $this->user('youssef@crowdfund.local');
        $jeton = $crawler->filter('input[name="_token"]')->first()->attr('value');
        $this->client->request('POST', '/admin/utilisateurs/'.$youssef->getId().'/equipe', ['_token' => $jeton, 'equipe' => $equipe->getId()]);
        self::assertContains('ROLE_JURY', $this->user('youssef@crowdfund.local')->getRoles());

        $avis = $this->em()->getRepository(Review::class)->findOneBy([]);
        $this->client->request('POST', '/admin/avis/'.$avis->getId().'/visibilite', ['_token' => $jeton]);
        $this->em()->clear();
        self::assertFalse($this->em()->find(Review::class, $avis->getId())->isVisible());
    }

    public function testAdminSupprimeUneEquipe(): void
    {
        $this->connecter('admin');
        $jury = $this->em()->getRepository(TypeEquipe::class)->findOneBy(['code' => TypeEquipe::JURY]);
        foreach (['Jury A', 'Jury B'] as $nom) {
            $this->client->request('GET', '/admin/equipes');
            $this->client->submitForm('Créer l’équipe', ['equipe[nom]' => $nom, 'equipe[typeEquipe]' => (string) $jury->getId()]);
        }
        $equipes = $this->em()->getRepository(Equipe::class);
        $a = $equipes->findOneBy(['nom' => 'Jury A']);
        $b = $equipes->findOneBy(['nom' => 'Jury B']);

        // Youssef rejoint « Jury A ».
        $crawler = $this->client->request('GET', '/admin/equipes');
        $jeton = $crawler->filter('input[name="_token"]')->first()->attr('value');
        $youssef = $this->user('youssef@crowdfund.local');
        $this->client->request('POST', '/admin/utilisateurs/'.$youssef->getId().'/equipe', ['_token' => $jeton, 'equipe' => $a->getId()]);

        // Avec des membres : il faut choisir une équipe du même type.
        $this->client->request('POST', '/admin/equipes/'.$a->getId().'/supprimer', ['_token' => $jeton]);
        self::assertResponseRedirects('/admin/equipes/'.$a->getId().'/modifier');
        self::assertNotNull($equipes->find($a->getId()));

        $this->client->request('GET', '/admin/equipes/'.$a->getId().'/modifier');
        $this->client->submitForm('Supprimer l’équipe', ['destination' => (string) $b->getId()]);
        self::assertResponseRedirects('/admin/equipes');
        $this->em()->clear();
        self::assertNull($this->em()->getRepository(Equipe::class)->find($a->getId()));
        $youssef = $this->user('youssef@crowdfund.local');
        self::assertSame('Jury B', $youssef->getEquipe()->getNom());
        self::assertContains('ROLE_JURY', $youssef->getRoles());

        // Interdit : la communauté des donneurs, une équipe avec des projets, l'équipe de l'admin.
        $admin = $this->user('admin@crowdfund.local');
        $avecProjets = $this->projet('Station solaire')->getEquipe();
        $communaute = $this->em()->getRepository(Equipe::class)->findOneBy(['nom' => EquipeRepository::COMMUNAUTE]);
        foreach ([$communaute, $avecProjets, $admin->getEquipe()] as $equipe) {
            $id = $equipe->getId();
            $this->client->request('POST', '/admin/equipes/'.$id.'/supprimer', ['_token' => $jeton, 'destination' => $id]);
            $this->em()->clear();
            self::assertNotNull($this->em()->getRepository(Equipe::class)->find($id), $equipe->getNom());
        }
    }

    public function testAdminClotureUnProjet(): void
    {
        $projet = $this->projet('Station solaire');
        $this->connecter('admin');
        $crawler = $this->client->request('GET', '/admin/projets');
        $jeton = $crawler->filter('input[name="_token"]')->first()->attr('value');
        $this->client->request('POST', '/admin/projets/'.$projet->getId().'/cloturer', ['_token' => $jeton]);
        self::assertSame(StatutProjet::CLOTURE, $this->projet('Station solaire')->getStatus());
    }

    public function testChaqueRoleResteDansSonEspace(): void
    {
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects();

        $this->connecter('donneur');
        foreach (['/admin', '/jury', '/remboursements', '/projets/nouveau'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }

        $this->connecter('dev');
        foreach (['/admin', '/jury', '/subventions'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }
    }

    public function testFormulaireSansJetonCsrfRefuse(): void
    {
        $this->connecter('admin');
        $projet = $this->projet('Station solaire');
        $this->client->request('POST', '/admin/projets/'.$projet->getId().'/cloturer', [], [], ['HTTP_ORIGIN' => 'http://autre-site.example', 'HTTP_REFERER' => 'http://autre-site.example/']);
        self::assertNotSame(StatutProjet::CLOTURE, $this->projet('Station solaire')->getStatus());
    }

    /* ----------------------------------------------------------------------- */

    public function testMotsDePasseDeDemonstrationForts(): void
    {
        $mots = [];
        foreach (ComptesDemo::EMAILS as $email) {
            $mot = $this->motDePasse($email);
            self::assertGreaterThanOrEqual(PolitiqueMotDePasse::LONGUEUR_MINIMALE, \strlen($mot));
            self::assertSame([], PolitiqueMotDePasse::erreurs($mot, $this->user($email)));
            $mots[] = $mot;
        }
        self::assertCount(\count($mots), array_unique($mots), 'Chaque compte a son propre mot de passe.');

        $this->client->request('GET', '/connexion');
        self::assertSelectorTextNotContains('body', 'demo1234');
        $this->client->submitForm('Se connecter', ['_username' => 'admin@crowdfund.local', '_password' => 'demo1234']);
        $this->client->followRedirect();
        self::assertSelectorExists('.flash-error');
    }

    public function testInscriptionRefuseLesMotsDePasseFaibles(): void
    {
        foreach (['court#A1', 'motdepasse1', 'Password#2027abc', 'Zied#Gharbi-2027', 'toutenminuscules', 'SansSymbole2027'] as $faible) {
            $this->client->request('GET', '/inscription');
            $this->client->submitForm('Créer mon compte', [
                'inscription[profil]' => 'donneur',
                'inscription[prenom]' => 'Zied',
                'inscription[nom]' => 'Gharbi',
                'inscription[email]' => 'zied@exemple.tn',
                'inscription[motDePasse][first]' => $faible,
                'inscription[motDePasse][second]' => $faible,
            ]);
            self::assertResponseStatusCodeSame(422, $faible);
        }
        self::assertNull($this->em()->getRepository(User::class)->findOneBy(['email' => 'zied@exemple.tn']));
    }

    public function testConnexionBloqueeApresCinqEchecs(): void
    {
        $essayer = function (string $motDePasse): void {
            $this->client->request('GET', '/connexion');
            $this->client->submitForm('Se connecter', ['_username' => 'jury@crowdfund.local', '_password' => $motDePasse]);
            $this->client->followRedirect();
        };
        for ($i = 0; $i < VerrouConnexion::ESSAIS_PAR_COMPTE; ++$i) {
            $essayer('mauvais-'.$i);
        }

        // Même le bon mot de passe est refusé pendant le blocage.
        $essayer($this->motDePasse('jury@crowdfund.local'));
        self::assertSelectorTextContains('.flash-error', 'Trop de tentatives');
    }

    public function testPagesConnecteesJamaisGardeesParLeNavigateur(): void
    {
        $this->connecter('admin');
        foreach (['/profil', '/messages', '/projets', '/admin/utilisateurs'] as $url) {
            $this->client->request('GET', $url);
            self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'), $url);
        }
    }

    public function testEnTetesDeSecurite(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Referrer-Policy', 'same-origin');
    }

    public function testApiJetonDonneAccesPuisRevocation(): void
    {
        $this->client->request('GET', '/api/moi');
        self::assertResponseStatusCodeSame(401, 'Sans jeton.');

        $jeton = $this->jeton('jury@crowdfund.local');
        self::assertCount(3, explode('.', $jeton));
        self::assertSame('jury@crowdfund.local', $this->api('GET', '/api/moi', $jeton)['email']);
        self::assertResponseIsSuccessful();

        $this->api('GET', '/api/moi', substr($jeton, 0, -3).'abc');
        self::assertResponseStatusCodeSame(401, 'Signature falsifiée.');

        $this->api('POST', '/api/deconnexion', $jeton);
        self::assertResponseIsSuccessful();
        $this->api('GET', '/api/moi', $jeton);
        self::assertResponseStatusCodeSame(401, 'Jeton révoqué.');
    }

    public function testApiRefuseLesJetonsExpiresOuAnterieursAuNouveauMotDePasse(): void
    {
        $jetons = static::getContainer()->get(Jeton::class);
        $this->api('GET', '/api/moi', $jetons->creer($this->user('dev@crowdfund.local'), time() - Jeton::DUREE - 1));
        self::assertResponseStatusCodeSame(401, 'Jeton expiré.');

        $ancien = $jetons->creer($this->user('dev@crowdfund.local'));
        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'dev@crowdfund.local']);
        $user->setPassword('un-autre-hash');
        $this->em()->flush();
        $this->api('GET', '/api/moi', $ancien);
        self::assertResponseStatusCodeSame(401, 'Mot de passe changé.');
    }

    public function testCompteBloqueAussiPourLApiEtUneAutreAdresse(): void
    {
        $email = 'walid@crowdfund.local';
        for ($i = 0; $i < VerrouConnexion::ESSAIS_PAR_COMPTE; ++$i) {
            $this->api('POST', '/api/connexion', null, ['email' => $email, 'motDePasse' => 'faux-'.$i]);
            self::assertResponseStatusCodeSame(401);
        }
        $this->client->setServerParameter('REMOTE_ADDR', '10.0.0.9');
        $this->api('POST', '/api/connexion', null, ['email' => $email, 'motDePasse' => $this->motDePasse($email)]);
        self::assertResponseStatusCodeSame(429);
    }

    public function testDeconnecterTousLesAppareils(): void
    {
        $email = 'dev@crowdfund.local';
        $this->seConnecterParLeFormulaire($email);
        $jeton = $this->jeton($email);

        $this->client->request('GET', '/profil');
        $this->client->submitForm('Déconnecter tous les appareils');
        self::assertResponseRedirects('/connexion');
        $this->client->request('GET', '/profil');
        self::assertResponseRedirects();
        $this->api('GET', '/api/moi', $jeton);
        self::assertResponseStatusCodeSame(401);
    }

    public function testAdminFermeLesSessions(): void
    {
        $this->seConnecterParLeFormulaire('karim@crowdfund.local');
        $this->client->request('GET', '/profil');
        self::assertResponseIsSuccessful();

        // Une révocation faite ailleurs ferme la session en cours à la requête suivante.
        $this->em()->clear();
        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'karim@crowdfund.local']);
        $user->revoquerSessions();
        $this->em()->flush();
        $this->client->request('GET', '/profil');
        self::assertResponseRedirects('/connexion');

        $this->seConnecterParLeFormulaire('admin@crowdfund.local');
        $this->client->request('GET', '/admin/utilisateurs');
        $this->client->submitForm('Déconnecter tout le monde');
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/connexion');
        self::assertSame(2, $this->user('karim@crowdfund.local')->getVersionSession());
    }

    private function seConnecterParLeFormulaire(string $email): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => $email, '_password' => $this->motDePasse($email)]);
        $this->client->followRedirect();
    }

    private function jeton(string $email): string
    {
        $reponse = $this->api('POST', '/api/connexion', null, ['email' => $email, 'motDePasse' => $this->motDePasse($email)]);
        self::assertResponseIsSuccessful();

        return $reponse['jeton'];
    }

    /** @return array<string, mixed> */
    private function api(string $methode, string $url, ?string $jeton, ?array $corps = null): array
    {
        $serveur = ['CONTENT_TYPE' => 'application/json'];
        if (null !== $jeton) {
            $serveur['HTTP_AUTHORIZATION'] = 'Bearer '.$jeton;
        }
        $this->client->request($methode, $url, [], [], $serveur, null === $corps ? null : json_encode($corps));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    private function motDePasse(string $email): string
    {
        $fichier = file_get_contents(static::getContainer()->getParameter('app.fichier_comptes'));
        self::assertSame(1, preg_match('/^'.preg_quote($email, '/').'\s+\S+\s+(\S+)/m', $fichier, $trouve), $email);

        return $trouve[1];
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function connecter(string $compte): void
    {
        $this->client->loginUser($this->user($compte.'@crowdfund.local'));
    }

    private function user(string $email): User
    {
        $this->em()->clear();

        return $this->em()->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function projet(string $debutDuTitre): Projet
    {
        $this->em()->clear();

        return $this->em()->getRepository(Projet::class)->createQueryBuilder('p')
            ->andWhere('p.titre LIKE :t')->setParameter('t', $debutDuTitre.'%')
            ->getQuery()->getSingleResult();
    }
}
