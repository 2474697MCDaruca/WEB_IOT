ALTER TABLE password_resets
    MODIFY token_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL;
