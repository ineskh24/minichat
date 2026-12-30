-- À importer une seule fois dans phpMyAdmin sur une base MiniChat déjà existante.
-- Cette migration conserve les comptes et place les anciens messages dans Salon général.
USE minichat;

CREATE TABLE IF NOT EXISTS rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(40) NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_name (name),
  CONSTRAINT fk_rooms_creator FOREIGN KEY (created_by)
    REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO rooms (name, created_by)
VALUES ('Salon général', NULL)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);

ALTER TABLE messages
  ADD COLUMN room_id INT UNSIGNED NULL AFTER user_id;

UPDATE messages
SET room_id = (SELECT id FROM rooms WHERE name = 'Salon général')
WHERE room_id IS NULL;

ALTER TABLE messages
  MODIFY room_id INT UNSIGNED NOT NULL,
  ADD KEY idx_messages_room_id_id (room_id, id),
  ADD CONSTRAINT fk_messages_room FOREIGN KEY (room_id)
    REFERENCES rooms (id) ON DELETE CASCADE;
