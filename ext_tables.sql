#
# Raw redirect tracking data
# Each row represents a single redirect hit
#
CREATE TABLE tx_redirect_tracker_count (
	redirect_uid int(11),
	redirect_type varchar(100) DEFAULT 'default' NOT NULL,
	source_host varchar(255) DEFAULT '' NOT NULL,
	source_path varchar(2048) DEFAULT '' NOT NULL,
	target_url varchar(2048) DEFAULT '' NOT NULL,
	status_code int(11) DEFAULT 0,
	timestamp int(11),
	language varchar(10) DEFAULT '' NOT NULL,
	browser varchar(50) DEFAULT '' NOT NULL,
	os varchar(50) DEFAULT '' NOT NULL,
	device_type varchar(20) DEFAULT '' NOT NULL,
	country varchar(10) DEFAULT '' NOT NULL,
	referrer varchar(255) DEFAULT '' NOT NULL,
	KEY redirect_uid (redirect_uid),
	KEY redirect_time (redirect_uid, timestamp),
	KEY redirect_type (redirect_type),
	KEY timestamp (timestamp)
);

#
# Hourly aggregated redirect hit counts
# Raw data older than 8 days should be aggregated here
#
CREATE TABLE tx_redirect_tracker_hourly (
	redirect_uid int(11),
	hour int(11),
	hits int(11) DEFAULT 0,
	PRIMARY KEY (redirect_uid, hour),
	KEY redirect_uid (redirect_uid),
	KEY hour (hour)
);

#
# Daily aggregated redirect hit counts
# Hourly data older than 32 days should be aggregated here
#
CREATE TABLE tx_redirect_tracker_daily (
	redirect_uid int(11),
	day int(11),
	hits int(11) DEFAULT 0,
	PRIMARY KEY (redirect_uid, day),
	KEY redirect_uid (redirect_uid),
	KEY day (day)
);

#
# Monthly aggregated redirect hit counts
# Daily data older than 400 days should be aggregated here
#
CREATE TABLE tx_redirect_tracker_monthly (
	redirect_uid int(11),
	month int(11),
	hits int(11) DEFAULT 0,
	PRIMARY KEY (redirect_uid, month),
	KEY redirect_uid (redirect_uid),
	KEY month (month)
);

#
# Hourly aggregated dimension stats (EAV-style)
# Tracks device_type, language, browser, os, country, referrer per hour per redirect
#
CREATE TABLE tx_redirect_tracker_hourly_stats (
	dimension varchar(20) DEFAULT '' NOT NULL,
	value varchar(100) DEFAULT '' NOT NULL,
	redirect_uid int(11) DEFAULT 0,
	hour int(11),
	hits int(11) DEFAULT 0,
	PRIMARY KEY (dimension, value, redirect_uid, hour),
	KEY hour (hour),
	KEY redirect_uid (redirect_uid)
);

#
# Daily aggregated dimension stats
# Rolled up from hourly stats
#
CREATE TABLE tx_redirect_tracker_daily_stats (
	dimension varchar(20) DEFAULT '' NOT NULL,
	value varchar(100) DEFAULT '' NOT NULL,
	redirect_uid int(11) DEFAULT 0,
	day int(11),
	hits int(11) DEFAULT 0,
	PRIMARY KEY (dimension, value, redirect_uid, day),
	KEY day (day),
	KEY redirect_uid (redirect_uid)
);

#
# Monthly aggregated dimension stats
# Rolled up from daily stats
#
CREATE TABLE tx_redirect_tracker_monthly_stats (
	dimension varchar(20) DEFAULT '' NOT NULL,
	value varchar(100) DEFAULT '' NOT NULL,
	redirect_uid int(11) DEFAULT 0,
	month int(11),
	hits int(11) DEFAULT 0,
	PRIMARY KEY (dimension, value, redirect_uid, month),
	KEY month (month),
	KEY redirect_uid (redirect_uid)
);

#
# Add tracking toggle to sys_redirect
#
CREATE TABLE sys_redirect (
	tx_redirecttracker_enable tinyint(1) DEFAULT 0 NOT NULL
);
