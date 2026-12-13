CREATE TABLE ingredients (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, id VARCHAR(128) NOT NULL,
            name TEXT NOT NULL, unit VARCHAR(24) NOT NULL CHECK(unit IN ('g','ml','piece')),
            quantity BIGINT NOT NULL CHECK(quantity BETWEEN 0 AND 9007199254740991),
            value_rial BIGINT NOT NULL CHECK(value_rial BETWEEN 0 AND 9007199254740991),
            CHECK(quantity > 0 OR value_rial = 0),
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
        CREATE TABLE ingredient_receipts (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, id VARCHAR(128) NOT NULL,
            ingredient_id VARCHAR(128) NOT NULL, actor_id VARCHAR(128) NOT NULL, quantity BIGINT NOT NULL CHECK(quantity > 0),
            value_rial BIGINT NOT NULL CHECK(value_rial >= 0), created_at CHAR(20) NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
        CREATE TABLE cafe_menu_ingredients (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, menu_id VARCHAR(128) NOT NULL,
            ingredient_id VARCHAR(128) NOT NULL, quantity BIGINT NOT NULL CHECK(quantity BETWEEN 1 AND 9007199254740991),
            PRIMARY KEY(organization_id,branch_id,menu_id,ingredient_id),
            FOREIGN KEY(organization_id,branch_id,menu_id) REFERENCES cafe_menu(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
        CREATE TABLE ingredient_consumption (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, order_id VARCHAR(128) NOT NULL,
            ingredient_id VARCHAR(128) NOT NULL, quantity BIGINT NOT NULL CHECK(quantity > 0), value_rial BIGINT NOT NULL CHECK(value_rial >= 0),
            PRIMARY KEY(organization_id,branch_id,order_id,ingredient_id),
            FOREIGN KEY(organization_id,branch_id,order_id) REFERENCES cafe_orders(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
