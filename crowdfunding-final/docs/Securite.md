# Sécurité : les quatre mesures

| Mesure | Comment c'est fait | Fichiers |
| --- | --- | --- |
| Authentification par jeton (JWT) | API : jeton signé HS256, valable 1 heure | `src/Security/Jeton.php`, `JetonHandler.php`, `src/Controller/Api/ApiController.php` |
| Blocage du compte | 5 mots de passe faux : 15 minutes de blocage (site et API) | `src/Security/VerrouConnexion.php` |
| Révocation des jetons | `POST /api/deconnexion` : les jetons du compte sont refusés | `User::revoquerSessions()` |
| Invalidation des sessions | Profil : « Déconnecter tous les appareils » ; admin : un compte ou tout le monde | `src/EventSubscriber/VersionSession.php` |

Le site web garde sa session Symfony (cookie) ; le JWT sert à l'API.

## Démonstration de l'API (PowerShell, application lancée)

Le mot de passe est celui de `comptes-demo.txt`.

```powershell
$corps = @{ email = "admin@crowdfund.local"; motDePasse = Read-Host "Mot de passe" } | ConvertTo-Json
$jeton = (Invoke-RestMethod -Method Post -Uri http://localhost:8000/api/connexion -ContentType "application/json" -Body $corps).jeton
$jeton                                   # le JWT
$entete = @{ Authorization = "Bearer $jeton" }

Invoke-RestMethod -Uri http://localhost:8000/api/moi -Headers $entete            # qui suis-je ?
Invoke-RestMethod -Method Post -Uri http://localhost:8000/api/deconnexion -Headers $entete   # révocation
Invoke-RestMethod -Uri http://localhost:8000/api/moi -Headers $entete            # erreur 401
```
