# Migrations

Files are named `NNN.mysql.sql` and `NNN.sqlite.sql`, where `NNN` is the schema
version they upgrade *to* (e.g. `002.mysql.sql`). `{{prefix}}` is replaced with the
table prefix. Pending migrations are offered on the admin overview after an update.

Schema version 1 is created by the installer; there are no migrations yet.
