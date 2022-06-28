#! /bin/sh

set -e

# set paths and read DB config
ELBU_BASEDIR="`readlink -m $0/../..`"
. "$ELBU_BASEDIR/admin/db.conf"
DB_DEF_FILE="$ELBU_BASEDIR/conf/global/tables.sql"

#
# database actions
#
mysql -u $DBADMIN -p <<EOT
  # first remove old database
  drop database if exists $DBNAME;

  # create new database
  create database $DBNAME character set utf8mb4 collate utf8mb4_unicode_ci;

  connect $DBNAME;

  # create tables
  source $DB_DEF_FILE

  exit
EOT
