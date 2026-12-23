CREATE TABLE users (
  id {PK},
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  pass VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'com',
  totp_secret VARCHAR(64) NULL,
  country_id INTEGER NULL,
  active INTEGER NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE countries (
  id {PK},
  iso2 VARCHAR(6) NOT NULL UNIQUE,
  name_fr VARCHAR(120) NOT NULL,
  name_en VARCHAR(120) NULL,
  region VARCHAR(20) NOT NULL DEFAULT 'ouest',
  status VARCHAR(20) NOT NULL DEFAULT 'member',
  verification VARCHAR(10) NOT NULL DEFAULT 'todo',
  ambassador VARCHAR(160) NULL,
  amb_role VARCHAR(160) NULL,
  amb_bio TEXT NULL,
  amb_photo VARCHAR(200) NULL,
  structure VARCHAR(200) NULL,
  legal_status VARCHAR(120) NULL,
  city VARCHAR(120) NULL,
  contact VARCHAR(200) NULL,
  deleted_at DATETIME NULL
){ENGINE};

CREATE TABLE editions (
  id {PK},
  year INTEGER NOT NULL UNIQUE,
  title VARCHAR(160) NULL,
  city VARCHAR(120) NOT NULL,
  host_country VARCHAR(120) NULL,
  format VARCHAR(10) NOT NULL DEFAULT 'onsite',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft',
  attendance INTEGER NULL,
  attendance_basis VARCHAR(120) NULL,
  countries_count INTEGER NULL,
  dates_label VARCHAR(120) NULL,
  description_fr TEXT NULL,
  description_en TEXT NULL
){ENGINE};

CREATE TABLE candidates (
  id {PK},
  country_id INTEGER NOT NULL,
  full_name VARCHAR(160) NOT NULL,
  stage_name VARCHAR(120) NULL,
  bio TEXT NULL,
  photo VARCHAR(200) NULL,
  video_url VARCHAR(250) NULL,
  ai_consent INTEGER NOT NULL DEFAULT 0,
  consent_at DATETIME NULL,
  verification VARCHAR(10) NOT NULL DEFAULT 'todo',
  deleted_at DATETIME NULL
){ENGINE};

CREATE TABLE participations (
  id {PK},
  edition_id INTEGER NOT NULL,
  country_id INTEGER NOT NULL,
  candidate_id INTEGER NULL,
  result VARCHAR(60) NULL,
  rank_final INTEGER NULL,
  UNIQUE (edition_id, country_id)
){ENGINE};

CREATE TABLE rounds (
  id {PK},
  edition_id INTEGER NOT NULL,
  kind VARCHAR(10) NOT NULL,
  label VARCHAR(120) NOT NULL,
  position INTEGER NOT NULL DEFAULT 1,
  rule_json TEXT NULL,
  qualify INTEGER NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'planned'
){ENGINE};

CREATE TABLE criteria (
  id {PK},
  name_fr VARCHAR(80) NOT NULL,
  name_en VARCHAR(80) NULL,
  weight REAL NOT NULL DEFAULT 1,
  max_value REAL NOT NULL DEFAULT 10,
  position INTEGER NOT NULL DEFAULT 1,
  active INTEGER NOT NULL DEFAULT 1
){ENGINE};

CREATE TABLE jurors (
  id {PK},
  user_id INTEGER NULL,
  edition_id INTEGER NOT NULL,
  name VARCHAR(120) NOT NULL,
  country_id INTEGER NULL,
  active INTEGER NOT NULL DEFAULT 1
){ENGINE};

CREATE TABLE performances (
  id {PK},
  round_id INTEGER NOT NULL,
  candidate_id INTEGER NOT NULL,
  grp VARCHAR(4) NULL,
  stage_order INTEGER NOT NULL DEFAULT 1,
  scheduled_at DATETIME NULL,
  started_at DATETIME NULL,
  ended_at DATETIME NULL,
  duration_sec INTEGER NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'upcoming',
  final_score REAL NULL,
  penalty REAL NULL,
  video_ref VARCHAR(250) NULL,
  text_body TEXT NULL,
  text_consent INTEGER NOT NULL DEFAULT 0,
  ai_summary TEXT NULL,
  UNIQUE (round_id, candidate_id)
){ENGINE};

CREATE TABLE scores (
  id {PK},
  performance_id INTEGER NOT NULL,
  juror_id INTEGER NOT NULL,
  criterion_id INTEGER NOT NULL,
  value REAL NOT NULL,
  request_key VARCHAR(64) NULL,
  locked INTEGER NOT NULL DEFAULT 0,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (performance_id, juror_id, criterion_id)
){ENGINE};

CREATE TABLE score_audit (
  id {PK},
  performance_id INTEGER NOT NULL,
  juror_id INTEGER NULL,
  criterion_id INTEGER NULL,
  old_value REAL NULL,
  new_value REAL NULL,
  user_id INTEGER NULL,
  note VARCHAR(200) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE live_state (
  id INTEGER PRIMARY KEY,
  edition_id INTEGER NULL,
  performance_id INTEGER NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'idle',
  timer_start BIGINT NULL,
  max_sec INTEGER NOT NULL DEFAULT 180,
  version INTEGER NOT NULL DEFAULT 1,
  ticker TEXT NULL,
  last_published INTEGER NULL,
  reveal_at BIGINT NULL
){ENGINE};

CREATE TABLE streams (
  id {PK},
  edition_id INTEGER NULL,
  title VARCHAR(160) NOT NULL,
  provider VARCHAR(12) NOT NULL DEFAULT 'youtube',
  ref VARCHAR(300) NOT NULL,
  audio_ref VARCHAR(300) NULL,
  scene VARCHAR(80) NULL,
  starts_at DATETIME NULL,
  active INTEGER NOT NULL DEFAULT 0,
  replay_ref VARCHAR(300) NULL
){ENGINE};

CREATE TABLE schedule_items (
  id {PK},
  edition_id INTEGER NOT NULL,
  title VARCHAR(200) NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'slam',
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NULL,
  location VARCHAR(160) NULL,
  description TEXT NULL
){ENGINE};

CREATE TABLE chat_messages (
  id {PK},
  nick VARCHAR(40) NOT NULL,
  body VARCHAR(300) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'ok',
  ai_flag VARCHAR(60) NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE reactions (
  id {PK},
  kind VARCHAR(12) NOT NULL UNIQUE,
  cnt INTEGER NOT NULL DEFAULT 0
){ENGINE};

CREATE TABLE votes (
  id {PK},
  edition_id INTEGER NOT NULL,
  candidate_id INTEGER NOT NULL,
  device_hash VARCHAR(64) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (edition_id, device_hash)
){ENGINE};

CREATE TABLE predictions (
  id {PK},
  edition_id INTEGER NOT NULL,
  nick VARCHAR(40) NOT NULL,
  device_hash VARCHAR(64) NOT NULL,
  picks TEXT NOT NULL,
  points INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (edition_id, device_hash)
){ENGINE};

CREATE TABLE news (
  id {PK},
  lang VARCHAR(2) NOT NULL DEFAULT 'fr',
  slug VARCHAR(190) NOT NULL,
  title VARCHAR(250) NOT NULL,
  excerpt TEXT NULL,
  body TEXT NULL,
  cover VARCHAR(250) NULL,
  category VARCHAR(40) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  translation_of INTEGER NULL,
  ai_generated INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (slug, lang)
){ENGINE};

CREATE TABLE pages (
  id {PK},
  slug VARCHAR(80) NOT NULL UNIQUE,
  title_fr VARCHAR(200) NOT NULL,
  title_en VARCHAR(200) NULL,
  body_fr TEXT NULL,
  body_en TEXT NULL
){ENGINE};

CREATE TABLE media (
  id {PK},
  path VARCHAR(250) NOT NULL,
  title VARCHAR(200) NULL,
  alt VARCHAR(250) NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'image',
  album VARCHAR(80) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE partners (
  id {PK},
  name VARCHAR(160) NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'partner',
  url VARCHAR(250) NULL,
  description TEXT NULL,
  logo VARCHAR(200) NULL,
  position INTEGER NOT NULL DEFAULT 1
){ENGINE};

CREATE TABLE projects (
  id {PK},
  slug VARCHAR(80) NOT NULL UNIQUE,
  kind VARCHAR(12) NOT NULL DEFAULT 'culture',
  title_fr VARCHAR(200) NOT NULL,
  title_en VARCHAR(200) NULL,
  body_fr TEXT NULL,
  body_en TEXT NULL,
  donors VARCHAR(300) NULL,
  budget VARCHAR(60) NULL,
  status VARCHAR(20) NULL,
  position INTEGER NOT NULL DEFAULT 1
){ENGINE};

CREATE TABLE team (
  id {PK},
  name VARCHAR(160) NOT NULL,
  role VARCHAR(160) NULL,
  level INTEGER NOT NULL DEFAULT 1,
  bio TEXT NULL,
  photo VARCHAR(200) NULL,
  position INTEGER NOT NULL DEFAULT 1
){ENGINE};

CREATE TABLE jobs (
  id {PK},
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open'
){ENGINE};

CREATE TABLE applications (
  id {PK},
  job_id INTEGER NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'job',
  name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  country VARCHAR(80) NULL,
  message TEXT NULL,
  file VARCHAR(250) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'new',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE contact_messages (
  id {PK},
  topic VARCHAR(30) NOT NULL DEFAULT 'general',
  name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'new',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE subscribers (
  id {PK},
  email VARCHAR(190) NOT NULL UNIQUE,
  lang VARCHAR(2) NOT NULL DEFAULT 'fr',
  prefs TEXT NULL,
  token VARCHAR(64) NOT NULL,
  confirmed_at DATETIME NULL,
  unsub_at DATETIME NULL,
  consent_ip_hash VARCHAR(64) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE campaigns (
  id {PK},
  subject VARCHAR(250) NOT NULL,
  body_html TEXT NOT NULL,
  lang VARCHAR(4) NOT NULL DEFAULT 'all',
  segment VARCHAR(60) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  scheduled_at DATETIME NULL,
  total INTEGER NOT NULL DEFAULT 0,
  sent INTEGER NOT NULL DEFAULT 0,
  opens INTEGER NOT NULL DEFAULT 0,
  clicks INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE campaign_sends (
  id {PK},
  campaign_id INTEGER NOT NULL,
  subscriber_id INTEGER NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  sent_at DATETIME NULL,
  UNIQUE (campaign_id, subscriber_id)
){ENGINE};

CREATE TABLE push_subs (
  id {PK},
  endpoint VARCHAR(500) NOT NULL,
  endpoint_hash VARCHAR(64) NOT NULL UNIQUE,
  country VARCHAR(6) NULL,
  types VARCHAR(120) NULL,
  lang VARCHAR(2) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE settings (
  k VARCHAR(80) PRIMARY KEY,
  v TEXT NULL
){ENGINE};

CREATE TABLE ai_requests (
  id {PK},
  feature VARCHAR(40) NOT NULL,
  model VARCHAR(60) NULL,
  tokens_in INTEGER NOT NULL DEFAULT 0,
  tokens_out INTEGER NOT NULL DEFAULT 0,
  latency_ms INTEGER NULL,
  cache_hit INTEGER NOT NULL DEFAULT 0,
  ok INTEGER NOT NULL DEFAULT 1,
  actor VARCHAR(64) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE ai_cache (
  h VARCHAR(64) PRIMARY KEY,
  response TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE ai_feedback (
  id {PK},
  feature VARCHAR(40) NOT NULL,
  note VARCHAR(400) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE audit_log (
  id {PK},
  user_id INTEGER NULL,
  action VARCHAR(60) NOT NULL,
  entity VARCHAR(60) NOT NULL,
  entity_id VARCHAR(40) NULL,
  detail TEXT NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE rate_limits (
  k VARCHAR(120) PRIMARY KEY,
  hits INTEGER NOT NULL DEFAULT 0,
  reset_at BIGINT NOT NULL
){ENGINE};

CREATE TABLE jobs_queue (
  id {PK},
  type VARCHAR(30) NOT NULL,
  payload TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts INTEGER NOT NULL DEFAULT 0,
  run_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  result TEXT NULL
){ENGINE};

CREATE TABLE data_issues (
  id {PK},
  entity VARCHAR(30) NOT NULL,
  entity_id INTEGER NULL,
  issue VARCHAR(250) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
){ENGINE};

CREATE TABLE page_hits (
  d VARCHAR(10) NOT NULL,
  path VARCHAR(120) NOT NULL,
  hits INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (d, path)
){ENGINE};

CREATE INDEX idx_perf_round ON performances (round_id);
CREATE INDEX idx_scores_perf ON scores (performance_id);
CREATE INDEX idx_news_pub ON news (status, published_at);
CREATE INDEX idx_ai_feat ON ai_requests (feature, created_at);
CREATE INDEX idx_queue ON jobs_queue (status, run_at);
CREATE INDEX idx_part_ed ON participations (edition_id);
