CREATE TABLE ingredient_waste (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, id VARCHAR(128) NOT NULL,
            ingredient_id VARCHAR(128) NOT NULL, actor_id VARCHAR(128) NOT NULL,
            quantity BIGINT NOT NULL CHECK(quantity BETWEEN 1 AND 9007199254740991),
            value_rial BIGINT NOT NULL CHECK(value_rial BETWEEN 0 AND 9007199254740991),
            reason VARCHAR(24) NOT NULL CHECK(reason IN ('expired','spill','damage','preparation','other')),
            notes TEXT NOT NULL, created_at CHAR(20) NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
        CREATE INDEX ingredient_waste_date ON ingredient_waste(organization_id,branch_id,created_at,id);
