<?php

/**
 * Overrides wordpress-globals, which gives fixed values to constants that a site
 * configures or that are true only in some requests. An inline `@var` inside
 * `define()` is ignored, so the types are declared on `const` statements.
 */

/** @var bool */
const WP_DEBUG = true,
    WP_CACHE = true,
    SCRIPT_DEBUG = true,
    MEDIA_TRASH = true,
    SHORTINIT = true,
    MULTISITE = true,
    SUBDOMAIN_INSTALL = true,
    WP_ADMIN = true,
    WP_NETWORK_ADMIN = true,
    WP_USER_ADMIN = true,
    WP_BLOG_ADMIN = true,
    WP_LOAD_IMPORTERS = true,
    WP_IMPORTING = true,
    WP_REPAIRING = true,
    WP_INSTALLING = true,
    WP_INSTALLING_NETWORK = true,
    WP_SANDBOX_SCRAPING = true,
    WP_USE_THEMES = true,
    IS_PROFILE_PAGE = true,
    IFRAME_REQUEST = true,
    DOING_AJAX = true,
    DOING_CRON = true,
    DOING_AUTOSAVE = true,
    REST_REQUEST = true,
    XMLRPC_REQUEST = true,
    COMMENTS_TEMPLATE = true,
    FORCE_SSL_ADMIN = true,
    CONCATENATE_SCRIPTS = true,
    COMPRESS_SCRIPTS = true,
    COMPRESS_CSS = true,
    ENFORCE_GZIP = true,
    WPMU_SENDFILE = true,
    WPMU_ACCEL_REDIRECT = true,
    NO_HEADER_TEXT = true,
    CUSTOM_TAGS = true;

/** @var bool|null */
const WP_DEBUG_DISPLAY = true;

/** @var bool|non-falsy-string */
const WP_DEBUG_LOG = true;

/** @var bool|int */
const WP_POST_REVISIONS = true;

/** @var string */
const ABSPATH = '',
    WP_CONTENT_DIR = '',
    WP_CONTENT_URL = '',
    WP_PLUGIN_DIR = '',
    WP_PLUGIN_URL = '',
    WPMU_PLUGIN_DIR = '',
    WPMU_PLUGIN_URL = '',
    PLUGINDIR = '',
    MUPLUGINDIR = '',
    WP_LANG_DIR = '',
    LANGDIR = '',
    TEMPLATEPATH = '',
    STYLESHEETPATH = '',
    UPLOADBLOGSDIR = '',
    UPLOADS = '',
    BLOGUPLOADDIR = '',
    WP_UNINSTALL_PLUGIN = '',
    WP_DEFAULT_THEME = '',
    WP_DEVELOPMENT_MODE = '',
    WP_MEMORY_LIMIT = '',
    WP_MAX_MEMORY_LIMIT = '',
    DOMAIN_CURRENT_SITE = '',
    PATH_CURRENT_SITE = '',
    DB_NAME = '',
    DB_USER = '',
    DB_PASSWORD = '',
    DB_HOST = '',
    DB_CHARSET = '',
    DB_COLLATE = '',
    AUTH_KEY = '',
    SECURE_AUTH_KEY = '',
    LOGGED_IN_KEY = '',
    NONCE_KEY = '',
    AUTH_SALT = '',
    SECURE_AUTH_SALT = '',
    LOGGED_IN_SALT = '',
    NONCE_SALT = '',
    WP_PROXY_HOST = '',
    WP_PROXY_PORT = '',
    WP_PROXY_BYPASS_HOSTS = '',
    COOKIEHASH = '',
    USER_COOKIE = '',
    PASS_COOKIE = '',
    AUTH_COOKIE = '',
    SECURE_AUTH_COOKIE = '',
    LOGGED_IN_COOKIE = '',
    TEST_COOKIE = '',
    RECOVERY_MODE_COOKIE = '',
    COOKIEPATH = '',
    SITECOOKIEPATH = '',
    ADMIN_COOKIE_PATH = '',
    PLUGINS_COOKIE_PATH = '',
    COOKIE_DOMAIN = '',
    HEADER_TEXTCOLOR = '',
    HEADER_IMAGE = '',
    BACKGROUND_COLOR = '',
    BACKGROUND_IMAGE = '',
    VHOST = '';

/** @var int */
const AUTOSAVE_INTERVAL = 0,
    WP_CRON_LOCK_TIMEOUT = 0,
    WP_MAIL_INTERVAL = 0,
    SITE_ID_CURRENT_SITE = 0,
    BLOG_ID_CURRENT_SITE = 0,
    HEADER_IMAGE_WIDTH = 0,
    HEADER_IMAGE_HEIGHT = 0,
    FS_CHMOD_DIR = 0,
    FS_CHMOD_FILE = 0;

/** @var int<0, max> */
const EMPTY_TRASH_DAYS = 30,
    FS_CONNECT_TIMEOUT = 30,
    FS_TIMEOUT = 30;

/** @var float */
const WP_START_TIMESTAMP = 0.0;

// Missing from wordpress-globals. ZB and YB overflow int.
const PB_IN_BYTES = 1125899906842624;
const EB_IN_BYTES = 1152921504606846976;
const ZB_IN_BYTES = 1180591620717411303424.0;
const YB_IN_BYTES = 1208925819614629174706176.0;
