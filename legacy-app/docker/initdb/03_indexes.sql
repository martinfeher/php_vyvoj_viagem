-- Performance indexes for list/search hot paths (safe to re-run on fresh DB only).
-- For existing volumes, run these ALTER statements manually once.

ALTER TABLE ownerships ADD KEY idx_ownerships_owner (owner_id);
ALTER TABLE owners ADD KEY idx_owners_municipality (municipality_id);
ALTER TABLE owners ADD KEY idx_owners_ico (ico);
ALTER TABLE owners ADD KEY idx_owners_name (last_name, first_name);
ALTER TABLE municipalities ADD KEY idx_municipalities_name (name);
ALTER TABLE parcels ADD KEY idx_parcels_land_type (land_type);