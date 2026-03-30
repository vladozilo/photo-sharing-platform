import Config

config :phoenix_api, PhoenixApi.Repo,
  username: "postgres",
  password: "postgres",
  hostname: System.get_env("DB_HOST", "localhost"),
  database: "phoenix_api_test#{System.get_env("MIX_TEST_PARTITION")}",
  pool: Ecto.Adapters.SQL.Sandbox,
  pool_size: 10

config :phoenix_api, PhoenixApiWeb.Endpoint,
  http: [ip: {127, 0, 0, 1}, port: 4002],
  secret_key_base: String.duplicate("a", 64),
  server: false

config :logger, level: :warn

# High limits for tests to avoid interference
config :phoenix_api, PhoenixApiWeb.Plugs.RateLimit,
  per_user: %{max: 1000, window_ms: :timer.minutes(10)},
  global: %{max: 10000, window_ms: :timer.hours(1)}
