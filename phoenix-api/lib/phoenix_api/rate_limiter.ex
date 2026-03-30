defmodule PhoenixApi.RateLimiter do
  @moduledoc """
  OTP-based rate limiter using a public ETS table for lock-free reads.

  The GenServer owns the ETS table and runs periodic cleanup.
  Rate checks happen directly via ETS without going through the GenServer,
  avoiding serialization bottlenecks under high concurrency.
  """

  use GenServer

  @table :rate_limiter_table

  # Client API

  def start_link(opts \\ []) do
    name = Keyword.get(opts, :name, __MODULE__)
    GenServer.start_link(__MODULE__, opts, name: name)
  end

  @doc """
  Check if a request is allowed for the given key.

  Returns `:ok` if within limits, or `{:error, :rate_limited}` if exceeded.
  Reads and writes directly to ETS without GenServer serialization.
  """
  @spec check_rate(String.t(), %{max: pos_integer(), window_ms: pos_integer()}) ::
          :ok | {:error, :rate_limited}
  def check_rate(key, %{max: max, window_ms: window_ms}) do
    now = System.monotonic_time(:millisecond)
    cutoff = now - window_ms

    timestamps =
      case :ets.lookup(@table, key) do
        [{^key, ts}] -> Enum.filter(ts, &(&1 > cutoff))
        [] -> []
      end

    if length(timestamps) >= max do
      {:error, :rate_limited}
    else
      :ets.insert(@table, {key, [now | timestamps]})
      :ok
    end
  end

  # Server Callbacks

  @impl true
  def init(opts) do
    table =
      :ets.new(@table, [
        :set,
        :public,
        :named_table,
        read_concurrency: true,
        write_concurrency: true
      ])

    cleanup_interval = Keyword.get(opts, :cleanup_interval, :timer.minutes(1))
    schedule_cleanup(cleanup_interval)
    {:ok, %{table: table, cleanup_interval: cleanup_interval}}
  end

  @impl true
  def handle_info(:cleanup, state) do
    now = System.monotonic_time(:millisecond)
    max_window = :timer.hours(1)
    cutoff = now - max_window

    keys_to_process =
      :ets.tab2list(state.table)
      |> Enum.map(fn {key, timestamps} -> {key, Enum.filter(timestamps, &(&1 > cutoff))} end)

    Enum.each(keys_to_process, fn
      {key, []} -> :ets.delete(state.table, key)
      {key, filtered} -> :ets.insert(state.table, {key, filtered})
    end)

    schedule_cleanup(state.cleanup_interval)
    {:noreply, state}
  end

  defp schedule_cleanup(interval) do
    Process.send_after(self(), :cleanup, interval)
  end
end
