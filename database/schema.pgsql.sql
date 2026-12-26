CREATE TABLE IF NOT EXISTS users (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name          VARCHAR(80)  NOT NULL,
    email         VARCHAR(254) NOT NULL UNIQUE,
    phone         VARCHAR(11),
    car           VARCHAR(60),
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL,
    verified_at   TIMESTAMP,
    suspended_at  TIMESTAMP
);

CREATE TABLE IF NOT EXISTS rides (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    driver_id   BIGINT       NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    origin      VARCHAR(80)  NOT NULL,
    destination VARCHAR(80)  NOT NULL,
    departs_at  TIMESTAMP    NOT NULL,
    car         VARCHAR(60)  NOT NULL,
    notes       VARCHAR(280) NOT NULL DEFAULT '',
    seats       SMALLINT     NOT NULL CHECK (seats BETWEEN 1 AND 6),
    seats_taken SMALLINT     NOT NULL DEFAULT 0,
    status      VARCHAR(10)  NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'cancelled')),
    created_at  TIMESTAMP    NOT NULL,
    CHECK (seats_taken BETWEEN 0 AND seats)
);

CREATE TABLE IF NOT EXISTS bookings (
    ride_id      BIGINT    NOT NULL REFERENCES rides(id) ON DELETE CASCADE,
    passenger_id BIGINT    NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at   TIMESTAMP NOT NULL,
    PRIMARY KEY (ride_id, passenger_id)
);

-- Links de uso único: confirmação de e-mail e nova senha.
CREATE TABLE IF NOT EXISTS tokens (
    id         CHAR(64)    PRIMARY KEY,
    user_id    BIGINT      NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    purpose    VARCHAR(10) NOT NULL,
    expires_at BIGINT      NOT NULL
);

CREATE TABLE IF NOT EXISTS reports (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    reporter_id BIGINT       REFERENCES users(id) ON DELETE SET NULL,
    reported_id BIGINT       NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    ride_id     BIGINT       REFERENCES rides(id) ON DELETE SET NULL,
    reason      VARCHAR(20)  NOT NULL,
    details     VARCHAR(500) NOT NULL,
    created_at  TIMESTAMP    NOT NULL,
    resolved_at TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sessions (
    id         CHAR(64) PRIMARY KEY,
    data       TEXT     NOT NULL,
    expires_at BIGINT   NOT NULL
);

CREATE TABLE IF NOT EXISTS rate_limits (
    id       CHAR(64) PRIMARY KEY,
    hits     INTEGER  NOT NULL,
    reset_at BIGINT   NOT NULL
);

CREATE INDEX IF NOT EXISTS rides_status_departs_idx ON rides (status, departs_at);
CREATE INDEX IF NOT EXISTS rides_driver_idx ON rides (driver_id);
CREATE INDEX IF NOT EXISTS bookings_passenger_idx ON bookings (passenger_id);
CREATE INDEX IF NOT EXISTS tokens_user_idx ON tokens (user_id);
CREATE INDEX IF NOT EXISTS reports_open_idx ON reports (resolved_at, created_at);
