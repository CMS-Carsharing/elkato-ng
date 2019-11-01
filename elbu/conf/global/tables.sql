#
# MySQL MRBS table creation script
#

#
# Bei Strukturänderungen mitberücksichtigen:
#   - Anmeldeprüfung für interne Gruppenbereiche von VAT, ZAT, CSU
#   - tägliches Backup gesamt und für ZAT
#   - ZAT-Abrechnungs-Anwendung
#

CREATE TABLE `param`
(
  club   varchar(10)          NOT NULL,
  name   varchar(20)          NOT NULL,
  value  varchar(255),

  PRIMARY KEY (club, name)
);

CREATE TABLE `area`
(
  club          varchar(10)   NOT NULL,
  id            int           NOT NULL,
  area_name     varchar(30)   NOT NULL,
  
  display_order int           DEFAULT 0,

  table_font_spacing
		char(1)       default 'p', # (p)roportional or (m)onospace
  table_align   char(1)       default 'c', # (l)eft, (c)enter, (r)ight

  PRIMARY KEY   (club, id)
);

CREATE TABLE `room`
(
  club          varchar(10)   NOT NULL,
  id            int           NOT NULL,
  area_id       int           NOT NULL,
  
  room_name     varchar(25)   NOT NULL,
  description   varchar(60)   default '',
  info_url      varchar(100)  default '',
  
  active_from   int           DEFAULT 0,
  inactive_from int           DEFAULT 0,

  # capacity    int           DEFAULT 0,
  display_order int           DEFAULT 0,

  fg_color      char(6)       DEFAULT '',
  bg_color      char(6)       DEFAULT '',
  hover_color   char(6)       DEFAULT '',
  
  zemtu_id      int           DEFAULT 0,

  PRIMARY KEY   (club, id),
  KEY idxArea   (club, area_id)
);

CREATE TABLE `entry`
(
  club        varchar(10)      NOT NULL,
  id          int              NOT NULL,
  start_time  int              NOT NULL,
  # später, wenn keine Altbuchungen mehr existieren, auch NOT NULL
  trip_end    int,
  end_time    int              NOT NULL,
  
  entry_type  int              DEFAULT 0,
  repeat_id   int              DEFAULT 0,
  
  room_id     int              NOT NULL,
  # the timestamp field is set to the current time when a booking is
  #   (1) created
  #   (2) cancelled without deletion
  timestamp   timestamp,
  
  create_by   varchar(25)      NOT NULL,
  name        varchar(80)      NOT NULL,
  type        char             DEFAULT 'E',
  description varchar(80)      DEFAULT '',

  storno      int              DEFAULT 0,

  userclub    char(10)         NOT NULL,

  zemtu_id    int              DEFAULT 0,

  PRIMARY KEY      (club, id),
  
  # den brauchen wir unbedingt für Buchungskonfliktprüfung und
  # Stornogebührenberechnung
  KEY idxRoomTime  (club, room_id, start_time, end_time, storno),

  # die restlichen sind nur für die verschiedenen Suchmöglichkeiten
  # und daher vielleicht entbehrlich
  KEY idxStartTime (club, start_time),
  KEY idxEndTime   (club, end_time),
  KEY idxUser      (club, name),
  KEY idxDescr     (club, description)
);

CREATE TABLE `repeat`
(
  club        varchar(10)     NOT NULL,
  id          int             NOT NULL,
  start_time  int             DEFAULT 0,
  end_time    int             DEFAULT 0,
  
  rep_type    int             DEFAULT 0,
  end_date    int             DEFAULT 0,
  rep_opt     varchar(32)     DEFAULT '',
  
  room_id     int             DEFAULT 1,
  timestamp   timestamp,
  
  create_by   varchar(25)     DEFAULT '',
  name        varchar(80)     DEFAULT '',
  type        char            DEFAULT 'E',
  description varchar(80)     DEFAULT '',
  
  PRIMARY KEY (club, id)
);

CREATE TABLE `user`
(
  club             varchar(10)   NOT NULL,
  id               varchar(16)   NOT NULL,
  password         varchar(40)   DEFAULT '',
  description      varchar(40)   DEFAULT '',
  account          int           DEFAULT 0,
  viewtype         int           DEFAULT 1,
  info_seen        int           DEFAULT 0,

  active_from      int           DEFAULT 0,
  inactive_from    int           DEFAULT 0,

  zemtu_auth_token varchar(40)   DEFAULT '',

  PRIMARY KEY (club, id)
);

CREATE TABLE `lock`
(
  club        varchar(10)     NOT NULL,
  object      varchar(40)     NOT NULL,
  object_key  varchar(40)     NOT NULL,
  
  user        varchar(16)     NOT NULL,
  userclub    char(10)        NOT NULL,
  timestamp   timestamp,

  PRIMARY KEY (club, object, object_key)
);

CREATE TABLE `number_range`
(
  club        varchar(10)     NOT NULL,
  name        varchar(40)     NOT NULL,
  number      int             DEFAULT 0,

  PRIMARY KEY (club, name)
);

# zusammenfassende Sicht auf Buchungen mit Beschreibungstexten
# zu Ressourcen, Nutzern und Bereichen
CREATE VIEW `entry_complete`
    AS SELECT e.club,
	      e.id,
	      e.userclub,
	      e.name,
	      e.entry_type,
	      e.repeat_id,
	      e.start_time,
	      e.trip_end,
	      e.end_time,
	      e.create_by,
	      unix_timestamp(e.timestamp) as updated,
	      e.storno,
	      e.description,
	      e.room_id,
	      e.zemtu_id,
	      r.room_name,
	      r.description as room_descr,
	      r.area_id,
	      a.area_name,
	      u.description as user_descr,
	      u.account
	 FROM      `entry` as e
	 LEFT JOIN `room`  as r ON e.club     = r.club AND e.room_id  = r.id
	 LEFT JOIN `area`  as a ON r.club     = a.club AND r.area_id  = a.id
	 LEFT JOIN `user`  as u ON e.userclub = u.club AND e.name     = u.id;


# Views für die Benutzeranmeldung zu Mitgliederbereichen
# in den Websites bestimmter Gruppen

# zugeordneter DB-User: vat00_user1
CREATE VIEW `vat_user` 
    AS SELECT `id`, `password` from `user`
	WHERE club = 'vat';

# deaktiviert am 14.04.2015
## zugeordneter DB-User: vat00_user2
#CREATE VIEW `csu_user` 
#    AS SELECT `id`, `password` from `user`
#	WHERE club = 'csu';

# zugeordneter DB-User: vat00_user3
CREATE VIEW `zat_user` 
    AS SELECT `id`, `password` from `user`
	WHERE club = 'zat';
CREATE VIEW `zat_entry` 
    AS SELECT * from `entry`
	WHERE club = 'zat';

# DB-User: vat00_user4 - was machte der noch gleich?
