ALTER TABLE comptes_clients
    ADD COLUMN password_change_required TINYINT(1) NOT NULL DEFAULT 0
    AFTER mot_de_passe;
