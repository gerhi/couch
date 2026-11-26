-- COUCH database schema (SQLite 3)
-- {{prefix}} is replaced by the installer.

CREATE TABLE {{prefix}}meta (
  k TEXT NOT NULL PRIMARY KEY,
  v TEXT NOT NULL
);

CREATE TABLE {{prefix}}settings (
  k TEXT NOT NULL PRIMARY KEY,
  v TEXT NOT NULL
);

CREATE TABLE {{prefix}}admins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  created_at TEXT NOT NULL
);

CREATE TABLE {{prefix}}login_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ip_hash TEXT NOT NULL,
  attempted_at TEXT NOT NULL
);
CREATE INDEX {{prefix}}idx_login_ip ON {{prefix}}login_attempts (ip_hash, attempted_at);

CREATE TABLE {{prefix}}participants (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  token_hash TEXT NOT NULL UNIQUE,
  external_id TEXT NULL,
  mapping TEXT NULL,
  created_at TEXT NOT NULL,
  last_seen_at TEXT NOT NULL
);

CREATE TABLE {{prefix}}conversations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  participant_id INTEGER NOT NULL,
  sys TEXT NOT NULL,
  mode TEXT NOT NULL,
  group_key TEXT NULL,
  state TEXT NULL,
  turns INTEGER NOT NULL DEFAULT 0,
  started_at TEXT NOT NULL,
  ended_at TEXT NULL
);
CREATE INDEX {{prefix}}idx_conv_participant ON {{prefix}}conversations (participant_id);
CREATE INDEX {{prefix}}idx_conv_group ON {{prefix}}conversations (group_key);

CREATE TABLE {{prefix}}messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  conversation_id INTEGER NOT NULL,
  role TEXT NOT NULL,
  text TEXT NOT NULL,
  safety TEXT NULL,
  model TEXT NULL,
  latency_ms INTEGER NULL,
  created_at TEXT NOT NULL
);
CREATE INDEX {{prefix}}idx_msg_conversation ON {{prefix}}messages (conversation_id);
