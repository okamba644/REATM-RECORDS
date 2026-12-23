-- REATM Records — schéma de la base (StackCP / MySQL)
-- À exécuter une seule fois (phpMyAdmin de StackCP, ou `mysql < schema.sql`).

CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS store_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  section ENUM('achat','location') NOT NULL,
  nom VARCHAR(190) NOT NULL,
  categorie VARCHAR(120) DEFAULT '',
  reference VARCHAR(120) DEFAULT '',
  affichage_entier TINYINT(1) DEFAULT 0,
  etat ENUM('disponible','reserve','maintenance') DEFAULT 'disponible',
  couverture VARCHAR(255) DEFAULT NULL,
  vues INT DEFAULT 0,
  ordre INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS store_item_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  store_item_id INT NOT NULL,
  chemin VARCHAR(255) NOT NULL,
  position INT DEFAULT 0,
  FOREIGN KEY (store_item_id) REFERENCES store_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Liste "Instruments repris" (reprise / vente d'occasion), sans photo : juste un nom + une icône.
CREATE TABLE IF NOT EXISTS store_buyback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(190) NOT NULL,
  icone VARCHAR(60) DEFAULT 'music',
  ordre INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(190) NOT NULL,
  tagline VARCHAR(190) DEFAULT '',
  description TEXT,
  etat VARCHAR(190) DEFAULT '',
  bouton_texte VARCHAR(120) DEFAULT 'En savoir plus',
  photo VARCHAR(255) DEFAULT '',
  inscription_active TINYINT(1) DEFAULT 0,
  ordre INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS academy_enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prenom VARCHAR(120) NOT NULL,
  nom VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  telephone VARCHAR(60) DEFAULT '',
  formation VARCHAR(190) DEFAULT '',
  duree VARCHAR(190) DEFAULT '',
  statut ENUM('en_attente','confirme','annule') DEFAULT 'en_attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bibliothèque de documents PDF (page bibliotheque), alimentée par l'admin.
CREATE TABLE IF NOT EXISTS bibliotheque_docs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(190) NOT NULL,
  auteur VARCHAR(190) DEFAULT '',
  type ENUM('accords','paroles') DEFAULT 'accords',
  gamme VARCHAR(190) DEFAULT '',
  fichier_pdf VARCHAR(255) NOT NULL,
  vignette VARCHAR(255) NOT NULL,
  pages INT DEFAULT 1,
  taille_octets INT DEFAULT 0,
  cle VARCHAR(255) DEFAULT '',
  ordre INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Images de l'aperçu « feuilleter » : une par page rendue. Un nouveau document
-- ajouté depuis l'admin n'en a qu'une (sa vignette, faute de rendu PDF→image
-- disponible sur l'hébergement), les documents migrés gardent toutes les leurs.
CREATE TABLE IF NOT EXISTS bibliotheque_doc_pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doc_id INT NOT NULL,
  chemin VARCHAR(255) NOT NULL,
  position INT DEFAULT 0,
  FOREIGN KEY (doc_id) REFERENCES bibliotheque_docs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Mur de photos « Aperçu en images » (page Production), alimenté par l'admin.
CREATE TABLE IF NOT EXISTS production_gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chemin VARCHAR(255) NOT NULL,
  ordre INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NULL,
  nom VARCHAR(190) NOT NULL,
  email VARCHAR(190) NOT NULL,
  telephone VARCHAR(60) DEFAULT '',
  message TEXT,
  statut ENUM('en_attente','confirme','annule') DEFAULT 'en_attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
