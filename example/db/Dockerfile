FROM docker.io/library/mariadb:10.3

COPY example/db/conf/ /etc/mysql/conf.d/

COPY elbu/conf/global/tables.sql /docker-entrypoint-initdb.d/010-create-tables.sql
COPY elbu/admin/demo_init_de.sql /docker-entrypoint-initdb.d/020-insert-demo-data.sql