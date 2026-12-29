



CREATE DATABASE IF NOT EXISTS smartstop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartstop;
SET NAMES utf8mb4;


CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(8) NOT NULL DEFAULT '',
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin','driver','security') NOT NULL DEFAULT 'user',
    account_status ENUM('active','pending','blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT IGNORE INTO users (username,email,phone,password,role) VALUES
('admin','admin@smartstop.tn','00000001','$2y$12$s9V8vmiaGq3RCq6R4nSW8O9TI4Apa3IEyvFEcsoLn2rMF2fR7lnQe','admin'),
('utilisateur','utilisateur@smartstop.tn','00000002','$2y$12$s9V8vmiaGq3RCq6R4nSW8O9TI4Apa3IEyvFEcsoLn2rMF2fR7lnQe','user'),
('chauffeur','chauffeur@smartstop.tn','00000003','$2y$12$s9V8vmiaGq3RCq6R4nSW8O9TI4Apa3IEyvFEcsoLn2rMF2fR7lnQe','driver'),
('agent','agent@smartstop.tn','00000004','$2y$12$s9V8vmiaGq3RCq6R4nSW8O9TI4Apa3IEyvFEcsoLn2rMF2fR7lnQe','security');

CREATE TABLE IF NOT EXISTS stations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    localisation VARCHAR(200) NOT NULL,
    source ENUM('iot','demo','weather') NOT NULL DEFAULT 'weather',
    api_hash CHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    statut ENUM('operational','maintenance','fault') NOT NULL DEFAULT 'operational',
    meteo_essai DATETIME NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reglages (
    station_id INT UNSIGNED NOT NULL,
    seuil DECIMAL(4,1) NOT NULL DEFAULT 35,
    seuil_chauffage DECIMAL(4,1) NOT NULL DEFAULT 15,
    PRIMARY KEY (station_id),
    CONSTRAINT fk_reglages_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mesures (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    station_id INT UNSIGNED NOT NULL,
    temperature DECIMAL(5,2) NOT NULL,
    humidite DECIMAL(5,2) NOT NULL,
    climatisation TINYINT NOT NULL,
    commande TINYINT NOT NULL,
    date_mesure DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    chauffage TINYINT NULL,
    origine ENUM('demo','iot','weather') NULL,
    date_reference DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_mesures_station_id (station_id,id),
    CONSTRAINT fk_mesures_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS favoris (
    user_id INT NOT NULL,
    station_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id,station_id),
    CONSTRAINT fk_favoris_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_favoris_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trajets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    depart INT UNSIGNED NOT NULL,
    destination INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_trajets_depart_destination (depart,destination),
    CONSTRAINT fk_trajets_depart FOREIGN KEY (depart) REFERENCES stations(id) ON DELETE CASCADE,
    CONSTRAINT fk_trajets_destination FOREIGN KEY (destination) REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO stations(nom,localisation,source,latitude,longitude,statut)
SELECT 'Bab Alioua','Tunis – gare routière sud','weather',36.787830,10.179700,'operational'
WHERE NOT EXISTS (SELECT 1 FROM stations WHERE nom='Bab Alioua');
INSERT INTO stations(nom,localisation,source,latitude,longitude,statut)
SELECT 'Souk El Ahad','Sousse – gare routière','weather',35.814440,10.630710,'operational'
WHERE NOT EXISTS (SELECT 1 FROM stations WHERE nom='Souk El Ahad');
INSERT INTO stations(nom,localisation,source,latitude,longitude,statut)
SELECT 'Sfax 2000','Sfax – boulevard de Bizerte','weather',34.742403,10.759681,'operational'
WHERE NOT EXISTS (SELECT 1 FROM stations WHERE nom='Sfax 2000');
INSERT INTO stations(nom,localisation,source,latitude,longitude,statut)
SELECT 'Station STS','Monastir – Bab Al Gharbi','weather',35.773180,10.826050,'operational'
WHERE NOT EXISTS (SELECT 1 FROM stations WHERE nom='Station STS');
INSERT INTO stations(nom,localisation,source,latitude,longitude,statut)
SELECT 'Gare routière de Kairouan','Kairouan','weather',35.681450,10.086560,'operational'
WHERE NOT EXISTS (SELECT 1 FROM stations WHERE nom='Gare routière de Kairouan');
INSERT INTO stations(nom,localisation,source,latitude,longitude,statut)
SELECT 'Gare Mateur','Bizerte','weather',37.268040,9.858400,'operational'
WHERE NOT EXISTS (SELECT 1 FROM stations WHERE nom='Gare Mateur');
INSERT IGNORE INTO reglages(station_id,seuil,seuil_chauffage) SELECT id,35,15 FROM stations;

CREATE TABLE IF NOT EXISTS buses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_bus VARCHAR(50) NOT NULL,
    immatriculation VARCHAR(30) NULL,
    ligne VARCHAR(100) NULL,
    statut ENUM('actif','maintenance','hors_service') NOT NULL DEFAULT 'actif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_buses_code (code_bus),
    UNIQUE KEY uq_buses_immatriculation (immatriculation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alertes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    station_id INT UNSIGNED NOT NULL,
    bus_id INT UNSIGNED NULL,
    agent_securite_id BIGINT UNSIGNED NULL,
    chauffeur_resolution_id BIGINT UNSIGNED NULL,
    type_incident ENUM('accident','panne','securite','equipement','autre') NOT NULL DEFAULT 'autre',
    lieu VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    statut ENUM('en_attente','resolu','non_resolu') NOT NULL DEFAULT 'en_attente',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_at DATETIME NULL,
    resolved_at DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alertes_user (user_id),
    KEY idx_alertes_station (station_id),
    KEY idx_alertes_bus (bus_id),
    KEY idx_alertes_agent (agent_securite_id),
    KEY idx_alertes_status_date (statut,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS incident_partenaires (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    categorie ENUM('reparation','medical') NOT NULL,
    convention_ref VARCHAR(100) NOT NULL,
    debut DATE NOT NULL,
    fin DATE NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    actif TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_partenaire_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS incident_photos (
    alerte_id BIGINT UNSIGNED NOT NULL,
    mime VARCHAR(32) NOT NULL,
    contenu MEDIUMBLOB NOT NULL,
    PRIMARY KEY (alerte_id),
    CONSTRAINT fk_incident_photos_alerte FOREIGN KEY (alerte_id) REFERENCES alertes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS interventions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    alerte_id BIGINT UNSIGNED NOT NULL,
    partenaire_id BIGINT UNSIGNED NOT NULL,
    etat ENUM('attente','acceptee','refusee','en_cours','terminee') NOT NULL DEFAULT 'attente',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_intervention_alerte (alerte_id),
    KEY idx_intervention_partenaire (partenaire_id,etat),
    CONSTRAINT fk_intervention_alerte FOREIGN KEY (alerte_id) REFERENCES alertes(id) ON DELETE CASCADE,
    CONSTRAINT fk_intervention_partenaire FOREIGN KEY (partenaire_id) REFERENCES incident_partenaires(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evaluations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    alerte_id BIGINT UNSIGNED NOT NULL,
    user_id INT NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire VARCHAR(1000) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_evaluation_alerte (alerte_id),
    KEY idx_evaluation_user (user_id),
    CONSTRAINT fk_evaluation_alerte FOREIGN KEY (alerte_id) REFERENCES alertes(id) ON DELETE CASCADE,
    CONSTRAINT fk_evaluation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_evaluation_note CHECK (note BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservations_speciales (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    type_assistance ENUM('livraison','touristique','prioritaire') NOT NULL,
    categorie_priorite ENUM('femme_enceinte','handicap','personne_agee') NULL,
    station_depart_id INT UNSIGNED NULL,
    station_arrivee_id INT UNSIGNED NULL,
    poids_grammes INT UNSIGNED NULL,
    nombre_membres SMALLINT UNSIGNED NULL,
    stations_touristiques TEXT NULL,
    montant DECIMAL(10,3) NOT NULL,
    statut ENUM('confirmed','cancelled','completed','not_completed') NOT NULL DEFAULT 'confirmed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reservations_speciales_user (user_id),
    KEY idx_reservations_speciales_type (type_assistance),
    KEY idx_reservations_speciales_date (created_at),
    CONSTRAINT fk_reservations_speciales_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reservations_speciales_depart FOREIGN KEY (station_depart_id) REFERENCES stations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_speciales_arrivee FOREIGN KEY (station_arrivee_id) REFERENCES stations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS reservation_speciale_places (
    place_numero TINYINT UNSIGNED NOT NULL,
    reservation_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (place_numero),
    KEY idx_reservation_speciale_place_reservation (reservation_id),
    CONSTRAINT fk_reservation_speciale_place_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations_speciales(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('incident','reservation_speciale') NOT NULL,
    alerte_id BIGINT UNSIGNED NULL,
    reservation_id BIGINT UNSIGNED NULL,
    destinataire INT NOT NULL,
    priorite ENUM('normale','haute','urgente') NULL,
    message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notification_incident_dest (alerte_id,destinataire),
    UNIQUE KEY uq_notification_reservation_dest (reservation_id,destinataire),
    KEY idx_notification_dest_read (destinataire,lu_at),
    CONSTRAINT fk_notification_incident FOREIGN KEY (alerte_id) REFERENCES alertes(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_reservation FOREIGN KEY (reservation_id) REFERENCES reservations_speciales(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_destinataire FOREIGN KEY (destinataire) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS types_abonnements (
    id INT NOT NULL,
    nom VARCHAR(80) NOT NULL,
    mois INT NOT NULL,
    prix DECIMAL(10,3) NOT NULL,
    actif TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO types_abonnements(id,nom,mois,prix,actif) VALUES (1,'Mensuel',1,90,1),(2,'Annuel',12,1000,1);

CREATE TABLE IF NOT EXISTS offres (
    code VARCHAR(20) NOT NULL,
    nom VARCHAR(80) NOT NULL,
    reduction INT NOT NULL,
    actif TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO offres(code,nom,reduction,actif) VALUES ('BIENVENUE','Offre de bienvenue',15,1),('FIDELITE','Offre fidélité',10,1);

CREATE TABLE IF NOT EXISTS abonnements (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    type_id INT NOT NULL,
    nom VARCHAR(80) NOT NULL,
    debut DATETIME NOT NULL,
    fin DATETIME NOT NULL,
    statut ENUM('active','suspended','cancelled') NOT NULL DEFAULT 'active',
    token CHAR(64) NOT NULL,
    offre VARCHAR(20) NULL,
    montant DECIMAL(10,3) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_abonnements_token (token),
    CONSTRAINT fk_abonnements_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_abonnements_type FOREIGN KEY (type_id) REFERENCES types_abonnements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paiements (
    id INT NOT NULL AUTO_INCREMENT,
    abonnement_id INT NOT NULL,
    reference CHAR(32) NOT NULL,
    montant DECIMAL(10,3) NOT NULL,
    mode VARCHAR(20) NOT NULL,
    date_paiement DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_paiements_abonnement (abonnement_id),
    UNIQUE KEY uq_paiements_reference (reference),
    CONSTRAINT fk_paiements_abonnement FOREIGN KEY (abonnement_id) REFERENCES abonnements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stripe_checkout_pending (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    stripe_session_id VARCHAR(255) NOT NULL,
    user_id INT NOT NULL,
    type_id INT NOT NULL,
    plan_name VARCHAR(80) NOT NULL,
    duration_months INT NOT NULL,
    amount_tnd DECIMAL(10,3) NOT NULL,
    amount_usd_cents INT NOT NULL,
    offer_code VARCHAR(20) NULL,
    discount_percent INT NOT NULL DEFAULT 0,
    status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
    abonnement_id INT NULL,
    payment_intent_id VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stripe_session_id (stripe_session_id),
    UNIQUE KEY uq_stripe_pending_abonnement (abonnement_id),
    KEY idx_stripe_pending_user_status (user_id,status),
    CONSTRAINT fk_stripe_pending_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_stripe_pending_type FOREIGN KEY (type_id) REFERENCES types_abonnements(id),
    CONSTRAINT fk_stripe_pending_abonnement FOREIGN KEY (abonnement_id) REFERENCES abonnements(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historique_acces (
    id INT NOT NULL AUTO_INCREMENT,
    abonnement_id INT NULL,
    station_id INT UNSIGNED NOT NULL,
    agent_id INT NOT NULL,
    date_acces DATETIME NOT NULL,
    autorise TINYINT NOT NULL,
    motif VARCHAR(120) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_historique_abonnement FOREIGN KEY (abonnement_id) REFERENCES abonnements(id) ON DELETE SET NULL,
    CONSTRAINT fk_historique_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE,
    CONSTRAINT fk_historique_agent FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS observation_config (
    id INT NOT NULL,
    date_simulation DATE NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO observation_config(id,date_simulation) VALUES (1,NULL);

CREATE TABLE IF NOT EXISTS observation_events (
    id INT NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    titre VARCHAR(80) NOT NULL,
    debut CHAR(5) NOT NULL,
    fin CHAR(5) NOT NULL,
    reduction INT NOT NULL,
    theme VARCHAR(20) NOT NULL,
    actif TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_observation_events_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO observation_events(code,titre,debut,fin,reduction,theme) VALUES
('BLACK','BLACK FRIDAY','11-27','11-27',15,'black'),
('WHITE','WHITE FRIDAY','11-30','11-30',20,'white'),
('SUMMER','SUMMER SALE','08-07','08-14',15,'summer'),
('WINTER','WINTER SALE','01-29','02-05',50,'winter');

CREATE TABLE IF NOT EXISTS observation_ads (
    id INT NOT NULL AUTO_INCREMENT,
    marque VARCHAR(80) NOT NULL,
    texte VARCHAR(200) NOT NULL,
    lien VARCHAR(255) NOT NULL,
    debut DATE NULL,
    fin DATE NULL,
    actif TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_observation_ads_marque (marque)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO observation_ads(marque,texte,lien) VALUES
('SAMSUNG','Innovation et confort thermique','https://www.samsung.com/'),
('LG','Le confort au quotidien','https://www.lg.com/');

CREATE TABLE IF NOT EXISTS observation_sales (
    abonnement_id INT NOT NULL,
    event_id INT NULL,
    titre VARCHAR(80) NOT NULL,
    reduction INT NOT NULL,
    montant DECIMAL(10,3) NOT NULL,
    date_campagne DATE NOT NULL,
    PRIMARY KEY (abonnement_id),
    CONSTRAINT fk_observation_sales_abonnement FOREIGN KEY (abonnement_id) REFERENCES abonnements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_events (
    id INT NOT NULL AUTO_INCREMENT,
    theme VARCHAR(20) NOT NULL,
    title VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    active TINYINT NOT NULL DEFAULT 1,
    goal INT NOT NULL DEFAULT 0,
    planted INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_community_theme_start (theme,start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO community_events(theme,title,start_date,end_date,goal) VALUES
('fitr','Aïd el-Fitr','2027-03-09','2027-03-09',0),
('adha','Aïd el-Adha','2027-05-16','2027-05-16',0),
('tree','SmartStop Green Day','2027-11-14','2027-11-14',500);

CREATE TABLE IF NOT EXISTS community_zones (
    id INT NOT NULL AUTO_INCREMENT,
    event_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    governorate VARCHAR(40) NOT NULL,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_community_zones_event FOREIGN KEY (event_id) REFERENCES community_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_participants (
    id INT NOT NULL AUTO_INCREMENT,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    zone_id INT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    governorate VARCHAR(40) NOT NULL,
    activity VARCHAR(30) NOT NULL,
    trees INT NOT NULL DEFAULT 0,
    comment VARCHAR(500) NOT NULL DEFAULT '',
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_community_event_user (event_id,user_id),
    CONSTRAINT fk_community_participants_event FOREIGN KEY (event_id) REFERENCES community_events(id) ON DELETE CASCADE,
    CONSTRAINT fk_community_participants_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_community_participants_zone FOREIGN KEY (zone_id) REFERENCES community_zones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registration_limits (
    email_key CHAR(64) NOT NULL,
    requested_at BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (email_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_codes (
    user_id INT NOT NULL,
    code_hash CHAR(64) NOT NULL,
    password_fingerprint CHAR(64) NOT NULL,
    email VARCHAR(150) NOT NULL,
    expires_at DATETIME NOT NULL,
    requested_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_login_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;






CREATE TABLE IF NOT EXISTS ss_preferences (
  user_id INT NOT NULL PRIMARY KEY,
  language CHAR(2) NULL,
  photo MEDIUMBLOB NULL,
  photo_mime VARCHAR(32) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ss_presence (
  token CHAR(64) NOT NULL PRIMARY KEY,
  user_id INT NULL,
  last_seen DATETIME NOT NULL,
  KEY idx_seen (last_seen),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ss_visites (
  day DATE NOT NULL,
  token CHAR(64) NOT NULL,
  PRIMARY KEY (day,token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ss_avis (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  note TINYINT UNSIGNED NOT NULL,
  commentaire VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY idx_user_date (user_id,created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CHECK (note BETWEEN 1 AND 4)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
