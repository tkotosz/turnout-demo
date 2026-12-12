-- Each user given an id: the users by id, their names still unique; the passwords by user id.
-- The users kept are kept, each given a random id (a UUID, version 4); the sample users, ada and
-- alan, the ids db:seed gives them, so the demo's API token (alan's) still works.
CREATE TABLE users_with_ids (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL UNIQUE
);
INSERT INTO users_with_ids (id, name, email)
SELECT
    CASE name
        WHEN 'ada' THEN '4ba06277-23a7-4c8d-9c93-50ef5572784e'
        WHEN 'alan' THEN '3548e970-162d-4a62-b74c-d1f39a1c92bc'
        ELSE lower(
            hex(randomblob(4)) || '-' || hex(randomblob(2)) || '-4' || substr(hex(randomblob(2)), 2)
            || '-' || substr('89ab', 1 + abs(random() % 4), 1) || substr(hex(randomblob(2)), 2)
            || '-' || hex(randomblob(6))
        )
    END,
    name,
    email
FROM users;

CREATE TABLE passwords_by_id (
    user_id TEXT PRIMARY KEY REFERENCES users_with_ids (id) ON DELETE CASCADE,
    hash TEXT NOT NULL
);
INSERT INTO passwords_by_id (user_id, hash)
SELECT users_with_ids.id, passwords.hash FROM passwords JOIN users_with_ids ON users_with_ids.name = passwords.user;

-- the old tables dropped, the passwords first: they refer to the users
DROP TABLE passwords;
DROP TABLE users;
ALTER TABLE users_with_ids RENAME TO users;
ALTER TABLE passwords_by_id RENAME TO passwords;
