CREATE TABLE cafe_orders (
            organization_id VARCHAR(128) NOT NULL, branch_id VARCHAR(128) NOT NULL, id VARCHAR(128) NOT NULL,
            actor_id VARCHAR(128) NOT NULL, request_hash CHAR(64) NOT NULL, result_json LONGTEXT NOT NULL, created_at CHAR(20) NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,id) REFERENCES operations(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
        CREATE INDEX cafe_orders_date ON cafe_orders(organization_id,branch_id,created_at,id);
