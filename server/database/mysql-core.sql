CREATE TABLE organizations (id VARCHAR(128) PRIMARY KEY NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE branches (
    organization_id VARCHAR(128) NOT NULL,
    id VARCHAR(128) NOT NULL,
    PRIMARY KEY (organization_id,id),
    FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE members (
    organization_id VARCHAR(128) NOT NULL,
    user_id VARCHAR(128) NOT NULL,
    branch_id VARCHAR(128),
    role VARCHAR(16) NOT NULL CHECK(role IN ('owner','manager','roaster','barista','viewer')),
    active BIGINT NOT NULL CHECK(active IN (0,1)),
    PRIMARY KEY(organization_id,user_id),
    FOREIGN KEY(organization_id) REFERENCES organizations(id),
    FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
    CHECK(branch_id IS NOT NULL OR role='owner')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE lots (
    organization_id VARCHAR(128) NOT NULL,
    branch_id VARCHAR(128) NOT NULL,
    id VARCHAR(128) NOT NULL,
    name TEXT NOT NULL,
    kind VARCHAR(16) NOT NULL CHECK(kind IN ('green','roasted')),
    quantity_mg BIGINT NOT NULL CHECK(quantity_mg BETWEEN 0 AND 9007199254740991),
    value_rial BIGINT NOT NULL CHECK(value_rial BETWEEN 0 AND 9007199254740991),
    PRIMARY KEY(organization_id,branch_id,id),
    FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
    CHECK(quantity_mg>0 OR value_rial=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE operations (
    organization_id VARCHAR(128) NOT NULL,
    branch_id VARCHAR(128) NOT NULL,
    id VARCHAR(128) NOT NULL,
    actor_id VARCHAR(128) NOT NULL,
    action VARCHAR(16) NOT NULL CHECK(action IN ('receive','roast','blend','brew','waste')),
    request_hash CHAR(64) NOT NULL,
    recorded_at CHAR(20) NOT NULL,
    result_json LONGTEXT NOT NULL,
    PRIMARY KEY(organization_id,branch_id,id),
    FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
    FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE movements (
    organization_id VARCHAR(128) NOT NULL,
    branch_id VARCHAR(128) NOT NULL,
    operation_id VARCHAR(128) NOT NULL,
    lot_id VARCHAR(128) NOT NULL,
    direction VARCHAR(16) NOT NULL CHECK(direction IN ('in','out')),
    quantity_mg BIGINT NOT NULL CHECK(quantity_mg BETWEEN 1 AND 9007199254740991),
    value_rial BIGINT NOT NULL CHECK(value_rial BETWEEN 0 AND 9007199254740991),
    PRIMARY KEY(organization_id,branch_id,operation_id,lot_id,direction),
    FOREIGN KEY(organization_id,branch_id,operation_id) REFERENCES operations(organization_id,branch_id,id),
    FOREIGN KEY(organization_id,branch_id,lot_id) REFERENCES lots(organization_id,branch_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE INDEX movement_lot ON movements(organization_id,branch_id,lot_id);
