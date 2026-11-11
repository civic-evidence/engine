#!/bin/sh
set -e
for f in schema.sql schema_pec.sql migrate_v3.sql migration_v4_email_log.sql migration_v5_expiry_stats.sql migration_v6_admin_users.sql migration_v7_luogo.sql migration_v8_enti_email.sql; do
  echo "linfa: $f"; mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" linfa < /schemas/linfa/$f || echo "FAILED linfa $f"
done
echo "segnala: schema.sql"; mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" segnala < /schemas/segnala/schema.sql || echo "FAILED segnala schema.sql"
