PRAGMA foreign_keys = ON;
CREATE TABLE organizations (id TEXT PRIMARY KEY NOT NULL);
CREATE TABLE branches (
    organization_id TEXT NOT NULL REFERENCES organizations(id),
    id TEXT NOT NULL,
    PRIMARY KEY (organization_id,id)
);
CREATE TABLE members (
    organization_id TEXT NOT NULL REFERENCES organizations(id),
    user_id TEXT NOT NULL,
    branch_id TEXT,
    role TEXT NOT NULL CHECK(role IN ('owner','manager','roaster','barista','viewer')),
    active INTEGER NOT NULL CHECK(active IN (0,1)),
    PRIMARY KEY(organization_id,user_id),
    FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
    CHECK(branch_id IS NOT NULL OR role='owner')
);
CREATE TABLE lots (
    organization_id TEXT NOT NULL,
    branch_id TEXT NOT NULL,
    id TEXT NOT NULL,
    name TEXT NOT NULL,
    kind TEXT NOT NULL CHECK(kind IN ('green','roasted')),
    quantity_mg INTEGER NOT NULL CHECK(typeof(quantity_mg)='integer' AND quantity_mg BETWEEN 0 AND 9007199254740991),
    value_rial INTEGER NOT NULL CHECK(typeof(value_rial)='integer' AND value_rial BETWEEN 0 AND 9007199254740991),
    PRIMARY KEY(organization_id,branch_id,id),
    FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
    CHECK(quantity_mg>0 OR value_rial=0)
);
CREATE TABLE operations (
    organization_id TEXT NOT NULL,
    branch_id TEXT NOT NULL,
    id TEXT NOT NULL,
    actor_id TEXT NOT NULL,
    action TEXT NOT NULL CHECK(action IN ('receive','roast','blend','brew','waste')),
    request_hash TEXT NOT NULL,
    recorded_at TEXT NOT NULL,
    result_json TEXT NOT NULL,
    PRIMARY KEY(organization_id,branch_id,id),
    FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
    FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
);
CREATE TABLE movements (
    organization_id TEXT NOT NULL,
    branch_id TEXT NOT NULL,
    operation_id TEXT NOT NULL,
    lot_id TEXT NOT NULL,
    direction TEXT NOT NULL CHECK(direction IN ('in','out')),
    quantity_mg INTEGER NOT NULL CHECK(typeof(quantity_mg)='integer' AND quantity_mg BETWEEN 1 AND 9007199254740991),
    value_rial INTEGER NOT NULL CHECK(typeof(value_rial)='integer' AND value_rial BETWEEN 0 AND 9007199254740991),
    PRIMARY KEY(organization_id,branch_id,operation_id,lot_id,direction),
    FOREIGN KEY(organization_id,branch_id,operation_id) REFERENCES operations(organization_id,branch_id,id),
    FOREIGN KEY(organization_id,branch_id,lot_id) REFERENCES lots(organization_id,branch_id,id)
);
CREATE INDEX movement_lot ON movements(organization_id,branch_id,lot_id);
