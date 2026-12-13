CREATE TABLE cafe_menu_retirements (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, menu_id VARCHAR(128) NOT NULL,
            successor_id VARCHAR(128), actor_id VARCHAR(128) NOT NULL, created_at CHAR(20) NOT NULL,
            PRIMARY KEY(organization_id,branch_id,menu_id),
            UNIQUE(organization_id,branch_id,successor_id),
            FOREIGN KEY(organization_id,branch_id,menu_id) REFERENCES cafe_menu(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,successor_id) REFERENCES cafe_menu(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
