<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213162929 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE equipe (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, description CLOB DEFAULT NULL, date_creation DATETIME NOT NULL, type_equipe_id INTEGER NOT NULL, CONSTRAINT FK_2449BA15D9405A99 FOREIGN KEY (type_equipe_id) REFERENCES type_equipe (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2449BA156C6E55B5 ON equipe (nom)');
        $this->addSql('CREATE INDEX IDX_2449BA15D9405A99 ON equipe (type_equipe_id)');
        $this->addSql('CREATE TABLE message (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, sujet VARCHAR(150) NOT NULL, contenu CLOB NOT NULL, date_envoi DATETIME NOT NULL, lu BOOLEAN NOT NULL, expediteur_id INTEGER NOT NULL, destinataire_id INTEGER NOT NULL, CONSTRAINT FK_B6BD307F10335F61 FOREIGN KEY (expediteur_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_B6BD307FA4F84F6E FOREIGN KEY (destinataire_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_B6BD307F10335F61 ON message (expediteur_id)');
        $this->addSql('CREATE INDEX IDX_B6BD307FA4F84F6E ON message (destinataire_id)');
        $this->addSql('CREATE TABLE paiement (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, montant NUMERIC(12, 2) NOT NULL, methode VARCHAR(20) NOT NULL, reference VARCHAR(40) NOT NULL, date_paiement DATETIME NOT NULL, subvention_id INTEGER NOT NULL, CONSTRAINT FK_B1DC7A1EFA9EDA4C FOREIGN KEY (subvention_id) REFERENCES subvention (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B1DC7A1EAEA34913 ON paiement (reference)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B1DC7A1EFA9EDA4C ON paiement (subvention_id)');
        $this->addSql('CREATE TABLE projet (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, description CLOB NOT NULL, montant NUMERIC(12, 2) NOT NULL, duree INTEGER NOT NULL, status VARCHAR(20) NOT NULL, approuved BOOLEAN NOT NULL, approuved_at DATETIME DEFAULT NULL, date_creation DATETIME NOT NULL, image VARCHAR(255) DEFAULT NULL, createur_id INTEGER NOT NULL, equipe_id INTEGER NOT NULL, jury_id INTEGER DEFAULT NULL, CONSTRAINT FK_50159CA973A201E5 FOREIGN KEY (createur_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_50159CA96D861B89 FOREIGN KEY (equipe_id) REFERENCES equipe (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_50159CA9E560103C FOREIGN KEY (jury_id) REFERENCES equipe (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_50159CA973A201E5 ON projet (createur_id)');
        $this->addSql('CREATE INDEX IDX_50159CA96D861B89 ON projet (equipe_id)');
        $this->addSql('CREATE INDEX IDX_50159CA9E560103C ON projet (jury_id)');
        $this->addSql('CREATE TABLE reglement (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, montant_reg NUMERIC(12, 2) NOT NULL, date_reglement DATETIME NOT NULL, reference VARCHAR(40) NOT NULL, subvention_id INTEGER NOT NULL, equipe_id INTEGER NOT NULL, CONSTRAINT FK_EBE4C14CFA9EDA4C FOREIGN KEY (subvention_id) REFERENCES subvention (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_EBE4C14C6D861B89 FOREIGN KEY (equipe_id) REFERENCES equipe (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EBE4C14CAEA34913 ON reglement (reference)');
        $this->addSql('CREATE INDEX IDX_EBE4C14CFA9EDA4C ON reglement (subvention_id)');
        $this->addSql('CREATE INDEX IDX_EBE4C14C6D861B89 ON reglement (equipe_id)');
        $this->addSql('CREATE TABLE review (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, note SMALLINT NOT NULL, contenu CLOB NOT NULL, date_review DATETIME NOT NULL, visible BOOLEAN NOT NULL, projet_id INTEGER NOT NULL, auteur_id INTEGER NOT NULL, CONSTRAINT FK_794381C6C18272 FOREIGN KEY (projet_id) REFERENCES projet (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_794381C660BB6FE6 FOREIGN KEY (auteur_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_794381C6C18272 ON review (projet_id)');
        $this->addSql('CREATE INDEX IDX_794381C660BB6FE6 ON review (auteur_id)');
        $this->addSql('CREATE TABLE subvention (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, montant NUMERIC(12, 2) NOT NULL, type_subvention VARCHAR(10) NOT NULL, date_subvention DATETIME NOT NULL, user_id INTEGER NOT NULL, projet_id INTEGER NOT NULL, CONSTRAINT FK_CCB93936A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_CCB93936C18272 FOREIGN KEY (projet_id) REFERENCES projet (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_CCB93936A76ED395 ON subvention (user_id)');
        $this->addSql('CREATE INDEX IDX_CCB93936C18272 ON subvention (projet_id)');
        $this->addSql('CREATE TABLE type_equipe (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, code VARCHAR(20) NOT NULL, libelle VARCHAR(60) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_79ED12D77153098 ON type_equipe (code)');
        $this->addSql('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, prenom VARCHAR(80) NOT NULL, nom VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, date_inscription DATETIME NOT NULL, equipe_id INTEGER NOT NULL, CONSTRAINT FK_1483A5E96D861B89 FOREIGN KEY (equipe_id) REFERENCES equipe (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');
        $this->addSql('CREATE INDEX IDX_1483A5E96D861B89 ON users (equipe_id)');
        $this->addSql('CREATE TABLE messenger_messages (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, body CLOB NOT NULL, headers CLOB NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL)');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE equipe');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP TABLE paiement');
        $this->addSql('DROP TABLE projet');
        $this->addSql('DROP TABLE reglement');
        $this->addSql('DROP TABLE review');
        $this->addSql('DROP TABLE subvention');
        $this->addSql('DROP TABLE type_equipe');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
