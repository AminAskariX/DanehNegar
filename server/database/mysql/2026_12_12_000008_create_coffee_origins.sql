CREATE TABLE coffee_origins (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, lot_id VARCHAR(128) NOT NULL,
            actor_id VARCHAR(128) NOT NULL, origin_json LONGTEXT NOT NULL, created_at CHAR(20) NOT NULL,
            PRIMARY KEY(organization_id,branch_id,lot_id),
            FOREIGN KEY(organization_id,branch_id,lot_id) REFERENCES lots(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
