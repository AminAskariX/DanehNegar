CREATE TABLE cafe_menu (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, id VARCHAR(128) NOT NULL,
            actor_id VARCHAR(128) NOT NULL, name TEXT NOT NULL, lot_id VARCHAR(128) NOT NULL,
            dose_mg BIGINT NOT NULL CHECK(dose_mg BETWEEN 1 AND 1000000),
            price_rial BIGINT NOT NULL CHECK(price_rial BETWEEN 0 AND 9007199254740991),
            extra_rial BIGINT NOT NULL CHECK(extra_rial BETWEEN 0 AND 9007199254740991),
            created_at CHAR(20) NOT NULL, PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,lot_id) REFERENCES lots(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
        CREATE TABLE cafe_sales (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, id VARCHAR(128) NOT NULL,
            menu_id VARCHAR(128) NOT NULL, actor_id VARCHAR(128) NOT NULL, cups BIGINT NOT NULL CHECK(cups BETWEEN 1 AND 1000),
            result_json LONGTEXT NOT NULL, created_at CHAR(20) NOT NULL, PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,id) REFERENCES operations(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,menu_id) REFERENCES cafe_menu(organization_id,branch_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
