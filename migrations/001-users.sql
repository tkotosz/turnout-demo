-- The users: a name each, an email address no two share.
CREATE TABLE users (
    name TEXT PRIMARY KEY,
    email TEXT NOT NULL UNIQUE
);
