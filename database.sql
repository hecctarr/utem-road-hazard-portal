CREATE DATABASE IF NOT EXISTS utem_hazard_db CHARACTER SET utf8mb4;
USE utem_hazard_db;

CREATE TABLE IF NOT EXISTS users (
    id            VARCHAR(20)  PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(20),
    role          VARCHAR(20)  NOT NULL DEFAULT 'reporter',
    password_hash VARCHAR(255) NOT NULL,
    active        TINYINT(1)   NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS hazards (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     VARCHAR(20) NULL,
    title       VARCHAR(255) NOT NULL,
    location    VARCHAR(255),
    lat         DOUBLE NULL,
    lng         DOUBLE NULL,
    description LONGTEXT,
    status      VARCHAR(50) NOT NULL DEFAULT 'Reported',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at  DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Akaun demo (password sama macam dalam auth.php). Untuk testing sahaja.
INSERT IGNORE INTO users (id, name, email, phone, role, password_hash, active) VALUES
('D032510226','Muhammad Ammar Hariz Bin Yazid Hamdi','d032510226@student.utem.edu.my','012-3456789','reporter','$2y$10$HIMwZWqGcwCJfD9LzVAs.em2/K7CYM3qX4VCHJrMLlKjcTwGxZKfO',1),
('PPP-PIC-01','Ir. Ts. Hjh Azlianor / PPP PIC','ppp.admin@utem.edu.my','06-2702000','admin','$2y$10$1gQZz1EKpPh8gn6caTjmBuI3L5NGCEyr1MuAjJQoTkwmS.PguLZA6',1),
('CON-UTEM-01','Syarikat Pembinaan Jalan Melaka Sdn. Bhd.','dispatch@spjmelaka.com.my','06-2882211','contractor','$2y$10$1oJQ1xNLoLvjPfToOAoJW.HlsLMiQ32cYsBy6BwTEEaL8hlHdEHQe',1),
('CON-UTEM-02','Melaka Civil & Asphalt Engineering Sdn. Bhd.','ops@melakacivil.com.my','06-2883322','contractor','!',1),
('CON-UTEM-03','Tuah Infra Maintenance Enterprise','hello@tuahinfra.my','06-2884433','contractor','!',1),
('CON-UTEM-04','Hang Tuah Paving & Civil Works (Legacy)','admin@htpaving.my','06-2885544','contractor','!',0);

-- Paparan berasingan ikut role
CREATE OR REPLACE VIEW reporters AS
SELECT id, name, email, phone, active FROM users WHERE role = 'reporter';

CREATE OR REPLACE VIEW admins AS
SELECT id, name, email, phone, active FROM users WHERE role = 'admin';

CREATE OR REPLACE VIEW contractors AS
SELECT id, name, email, phone, active FROM users WHERE role = 'contractor';
