export const DEMO_SCHEMA_VERSION = '2026-12-26-v1'

export const SCHEMA_SQL = `
CREATE TABLE users (
  id BIGSERIAL PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  wallet NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
  password VARCHAR(255) NOT NULL,
  register_date TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE personal_access_tokens (
  id BIGSERIAL PRIMARY KEY,
  tokenable_type VARCHAR(255) NOT NULL,
  tokenable_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  name TEXT NOT NULL,
  token VARCHAR(64) NOT NULL UNIQUE,
  abilities TEXT,
  last_used_at TIMESTAMPTZ,
  expires_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX personal_access_tokens_tokenable_idx ON personal_access_tokens (tokenable_type, tokenable_id);
CREATE INDEX personal_access_tokens_expires_at_idx ON personal_access_tokens (expires_at);

CREATE TABLE players (
  user_id BIGINT PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
  name VARCHAR(255) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE merchants (
  id BIGSERIAL PRIMARY KEY,
  manager_id BIGINT NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  region VARCHAR(255),
  found_date DATE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE merchant_members (
  user_id BIGINT PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
  merchant_id BIGINT NOT NULL REFERENCES merchants(id) ON DELETE CASCADE,
  name VARCHAR(255) NOT NULL,
  join_date TIMESTAMPTZ NOT NULL,
  level VARCHAR(50) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT merchant_members_user_merchant_unique UNIQUE (user_id, merchant_id)
);

ALTER TABLE merchants
  ADD CONSTRAINT merchants_manager_member_foreign
  FOREIGN KEY (manager_id, id)
  REFERENCES merchant_members (user_id, merchant_id)
  DEFERRABLE INITIALLY DEFERRED;

CREATE TABLE admins (
  user_id BIGINT PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
  name VARCHAR(255) NOT NULL,
  level VARCHAR(50) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id BIGSERIAL PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE,
  description TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tags (
  id BIGSERIAL PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE,
  description TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE games (
  id BIGSERIAL PRIMARY KEY,
  category_id BIGINT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  merchant_id BIGINT NOT NULL REFERENCES merchants(id) ON DELETE RESTRICT,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  publish_at TIMESTAMPTZ NOT NULL,
  is_listed BOOLEAN NOT NULL DEFAULT TRUE,
  version VARCHAR(50) NOT NULL,
  price NUMERIC(12, 2) NOT NULL,
  age_rate VARCHAR(20) NOT NULL,
  last_update TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT games_price_nonnegative CHECK (price >= 0)
);

CREATE TABLE game_languages (
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  language VARCHAR(50) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (game_id, language)
);

CREATE TABLE game_platforms (
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  platform VARCHAR(50) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (game_id, platform)
);

CREATE TABLE orders (
  id BIGSERIAL PRIMARY KEY,
  player_id BIGINT NOT NULL REFERENCES players(user_id) ON DELETE CASCADE,
  datetime TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_items (
  order_id BIGINT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  id BIGINT NOT NULL,
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE RESTRICT,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (order_id, id)
);

CREATE TABLE carts (
  player_id BIGINT PRIMARY KEY REFERENCES players(user_id) ON DELETE CASCADE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE libraries (
  player_id BIGINT PRIMARY KEY REFERENCES players(user_id) ON DELETE CASCADE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE FUNCTION create_player_library() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO libraries (player_id, created_at, updated_at)
  VALUES (NEW.user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
  ON CONFLICT (player_id) DO NOTHING;
  RETURN NEW;
END;
$$;

CREATE TRIGGER create_player_library_after_insert
AFTER INSERT ON players
FOR EACH ROW EXECUTE FUNCTION create_player_library();

ALTER TABLE players
  ADD CONSTRAINT players_library_foreign
  FOREIGN KEY (user_id)
  REFERENCES libraries (player_id)
  DEFERRABLE INITIALLY DEFERRED;

CREATE FUNCTION create_player_cart() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO carts (player_id, created_at, updated_at)
  VALUES (NEW.user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
  ON CONFLICT (player_id) DO NOTHING;
  RETURN NEW;
END;
$$;

CREATE TRIGGER create_player_cart_after_insert
AFTER INSERT ON players
FOR EACH ROW EXECUTE FUNCTION create_player_cart();

ALTER TABLE players
  ADD CONSTRAINT players_cart_foreign
  FOREIGN KEY (user_id)
  REFERENCES carts (player_id)
  DEFERRABLE INITIALLY DEFERRED;

CREATE TABLE reviews (
  id BIGSERIAL PRIMARY KEY,
  player_id BIGINT NOT NULL REFERENCES players(user_id) ON DELETE CASCADE,
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  datetime TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  content TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT reviews_player_game_unique UNIQUE (player_id, game_id)
);

CREATE TABLE requirements (
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  requirement_id BIGINT NOT NULL,
  type VARCHAR(20) NOT NULL,
  os VARCHAR(255) NOT NULL,
  cpu VARCHAR(255) NOT NULL,
  ram VARCHAR(255) NOT NULL,
  gpu VARCHAR(255) NOT NULL,
  storage VARCHAR(255) NOT NULL,
  others JSONB,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (game_id, requirement_id)
);

CREATE TABLE media (
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  url_no BIGINT NOT NULL,
  type VARCHAR(50) NOT NULL,
  url TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (game_id, url_no)
);

CREATE TABLE reporters (
  id BIGSERIAL PRIMARY KEY,
  player_id BIGINT UNIQUE REFERENCES players(user_id) ON DELETE RESTRICT,
  merchant_member_id BIGINT UNIQUE REFERENCES merchant_members(user_id) ON DELETE RESTRICT,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT reporters_source_check CHECK ((player_id IS NOT NULL) <> (merchant_member_id IS NOT NULL))
);

CREATE TABLE reports (
  id BIGSERIAL PRIMARY KEY,
  reporter_id BIGINT NOT NULL REFERENCES reporters(id) ON DELETE RESTRICT,
  datetime TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status VARCHAR(50) NOT NULL,
  result TEXT,
  content TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX reports_reporter_id_idx ON reports (reporter_id);

CREATE TABLE admin_report (
  admin_id BIGINT NOT NULL REFERENCES admins(user_id) ON DELETE CASCADE,
  report_id BIGINT NOT NULL REFERENCES reports(id) ON DELETE CASCADE,
  PRIMARY KEY (admin_id, report_id)
);
CREATE INDEX admin_report_report_id_idx ON admin_report (report_id);

CREATE FUNCTION ensure_report_has_handler() RETURNS trigger
LANGUAGE plpgsql
SET search_path FROM CURRENT
AS $$
DECLARE
  affected_report_id bigint;
BEGIN
  IF TG_TABLE_NAME = 'reports' THEN
    affected_report_id := NEW.id;
  ELSE
    affected_report_id := OLD.report_id;
    UPDATE reports SET id = id WHERE id = affected_report_id;
  END IF;

  IF EXISTS (
    SELECT 1 FROM reports
    WHERE id = affected_report_id
      AND NOT EXISTS (
        SELECT 1 FROM admin_report WHERE report_id = affected_report_id
      )
  ) THEN
    RAISE EXCEPTION USING
      ERRCODE = '23514',
      CONSTRAINT = 'reports_require_handler',
      MESSAGE = format('Report %s requires at least one handler', affected_report_id);
  END IF;

  RETURN NULL;
END;
$$;

CREATE CONSTRAINT TRIGGER reports_require_handler
AFTER INSERT ON reports
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION ensure_report_has_handler();

CREATE CONSTRAINT TRIGGER admin_report_preserve_handler
AFTER DELETE OR UPDATE OF report_id ON admin_report
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION ensure_report_has_handler();

CREATE TABLE operate_records (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  report_id BIGINT REFERENCES reports(id) ON DELETE SET NULL,
  datetime TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  log TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX operate_records_report_id_idx ON operate_records (report_id);

CREATE TABLE admin_operate_record (
  admin_id BIGINT NOT NULL REFERENCES admins(user_id) ON DELETE CASCADE,
  operate_record_id BIGINT NOT NULL REFERENCES operate_records(id) ON DELETE CASCADE,
  viewed_at TIMESTAMPTZ,
  PRIMARY KEY (admin_id, operate_record_id)
);

CREATE TABLE cart_game (
  player_id BIGINT NOT NULL REFERENCES carts(player_id) ON DELETE CASCADE,
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  PRIMARY KEY (player_id, game_id)
);

CREATE TABLE library_game (
  player_id BIGINT NOT NULL REFERENCES libraries(player_id) ON DELETE CASCADE,
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  PRIMARY KEY (player_id, game_id)
);

CREATE TABLE game_tag (
  game_id BIGINT NOT NULL REFERENCES games(id) ON DELETE CASCADE,
  tag_id BIGINT NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
  PRIMARY KEY (game_id, tag_id)
);

CREATE TABLE friend (
  requester_id BIGINT NOT NULL REFERENCES players(user_id) ON DELETE CASCADE,
  receiver_id BIGINT NOT NULL REFERENCES players(user_id) ON DELETE CASCADE,
  PRIMARY KEY (requester_id, receiver_id),
  CONSTRAINT friend_no_self_reference_check CHECK (requester_id <> receiver_id)
);

CREATE TABLE demo_meta (
  key TEXT PRIMARY KEY,
  value TEXT NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
`
