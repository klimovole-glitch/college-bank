-- Схема БД «Колледж.Банк» (SQLite)
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    bio           TEXT NOT NULL DEFAULT '',
    skills        TEXT NOT NULL DEFAULT '',
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE offers (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id INTEGER NOT NULL REFERENCES categories(id),
    title       TEXT NOT NULL,
    description TEXT NOT NULL,
    type        TEXT NOT NULL DEFAULT 'help' CHECK (type IN ('help','skill','request')),
    status      TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','closed')),
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TEXT
);

CREATE INDEX idx_offers_user_status ON offers (user_id, status);
CREATE INDEX idx_offers_category ON offers (category_id);
CREATE INDEX idx_offers_user ON offers (user_id);
CREATE INDEX idx_offers_status ON offers (status, id);

CREATE TABLE requests (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    offer_id    INTEGER NOT NULL REFERENCES offers(id) ON DELETE CASCADE,
    sender_id   INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    receiver_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message     TEXT NOT NULL,
    status      TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','accepted','rejected','cancelled')),
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TEXT,
    UNIQUE (offer_id, sender_id)
);

CREATE INDEX idx_requests_offer ON requests (offer_id);
CREATE INDEX idx_requests_sender ON requests (sender_id);
CREATE INDEX idx_requests_receiver ON requests (receiver_id, status);

INSERT INTO categories (name) VALUES
 ('Программирование'), ('Математика'), ('Базы данных'),
 ('Английский язык'), ('Дизайн'), ('Другое');
