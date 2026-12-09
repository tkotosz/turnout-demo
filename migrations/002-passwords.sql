-- Each user's password, as a hash (password_hash()).
CREATE TABLE passwords (
    user TEXT PRIMARY KEY REFERENCES users (name) ON DELETE CASCADE,
    hash TEXT NOT NULL
);
