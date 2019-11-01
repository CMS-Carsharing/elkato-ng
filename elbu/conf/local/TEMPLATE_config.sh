#
# Local configuration used by administration scripts,
# not by the PHP application itself.
#
# When installing the booking system newly, copy this file to
# config.sh and set configuration parameters according to your
# environment.
#

# web document root directory path of this ELBU instance; example:
# LOCAL_WEBDIR="/srv/www/htdocs"
LOCAL_WEBDIR="<path to ELBU web directory>"

# rsync transmission medium and target directories of next destination
# in system chain (development -> test -> production); example:
# public directory:
# TRANS_TRG_WEB=ssh_user@mydomain.tld:/srv/www/htdocs
# hidden directory:
# TRANS_TRG_BASE=ssh_user@mydomain.tld:/opt/elbu
TRANS_TRG_WEB="<rsync transmission medium and target>"
TRANS_TRG_BASE="<rsync transmission medium and target>"
