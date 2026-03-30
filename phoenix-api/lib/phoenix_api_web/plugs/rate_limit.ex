defmodule PhoenixApiWeb.Plugs.RateLimit do
  @moduledoc """
  Plug that enforces per-user and global rate limits.

  Configuration in config.exs:

      config :phoenix_api, PhoenixApiWeb.Plugs.RateLimit,
        per_user: %{max: 5, window_ms: :timer.minutes(10)},
        global: %{max: 1000, window_ms: :timer.hours(1)}
  """

  import Plug.Conn
  import Phoenix.Controller

  alias PhoenixApi.RateLimiter

  def init(opts), do: opts

  def call(conn, _opts) do
    config = Application.fetch_env!(:phoenix_api, __MODULE__)
    user = conn.assigns[:current_user]

    with :ok <- check_global_limit(config[:global]),
         :ok <- check_user_limit(user, config[:per_user]) do
      conn
    else
      {:error, :rate_limited} ->
        conn
        |> put_resp_header("retry-after", "60")
        |> put_status(:too_many_requests)
        |> put_view(json: PhoenixApiWeb.ErrorJSON)
        |> render(:"429")
        |> halt()
    end
  end

  defp check_global_limit(config) do
    RateLimiter.check_rate("global:photos", config)
  end

  defp check_user_limit(nil, _config), do: {:error, :rate_limited}

  defp check_user_limit(user, config) do
    RateLimiter.check_rate("user:#{user.id}", config)
  end
end
