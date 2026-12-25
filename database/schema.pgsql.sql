CREATE TABLE IF NOT EXISTS users (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name          VARCHAR(80)  NOT NULL,
    email         VARCHAR(254) NOT NULL UNIQUE,
    phone         VARCHAR(11),
    car           VARCHAR(60),
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL
);

CREATE TABLE IF NOT EXISTS rides (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    driver_id   BIGINT       NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    origin      VARCHAR(80)  NOT NULL,
    destination VARCHAR(80)  NOT NULL,
    search_text VARCHAR(200) NOT NULL,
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
