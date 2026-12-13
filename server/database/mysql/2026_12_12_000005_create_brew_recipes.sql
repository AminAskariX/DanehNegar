CREATE TABLE brew_recipes (
            organization_id VARCHAR(128) NOT NULL,
            branch_id VARCHAR(128) NOT NULL,
            source_operation_id VARCHAR(128) NOT NULL,
            actor_id VARCHAR(128) NOT NULL,
            title TEXT NOT NULL,
            instructions TEXT NOT NULL,
            created_at CHAR(20) NOT NULL,
            PRIMARY KEY(organization_id,branch_id,source_operation_id),
            FOREIGN KEY(organization_id,branch_id,source_operation_id) REFERENCES brew_sessions(organization_id,branch_id,operation_id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
