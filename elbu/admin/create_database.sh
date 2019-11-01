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
  create database $DBNAME character set latin1;

  connect $DBNAME;

  # create tables
  source $DB_DEF_FILE

  exit
EOT
