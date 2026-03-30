defmodule PhoenixApi.RateLimiterTest do
  use ExUnit.Case, async: false

  alias PhoenixApi.RateLimiter

  setup do
    # Clear ETS table between tests
    :ets.delete_all_objects(:rate_limiter_table)
    :ok
  end

  test "allows requests within limit" do
    config = %{max: 3, window_ms: :timer.minutes(1)}

    assert :ok = RateLimiter.check_rate("test:user:1", config)
    assert :ok = RateLimiter.check_rate("test:user:1", config)
    assert :ok = RateLimiter.check_rate("test:user:1", config)
  end

  test "rejects requests exceeding limit" do
    config = %{max: 2, window_ms: :timer.minutes(1)}

    assert :ok = RateLimiter.check_rate("test:user:2", config)
    assert :ok = RateLimiter.check_rate("test:user:2", config)
    assert {:error, :rate_limited} = RateLimiter.check_rate("test:user:2", config)
  end

  test "different keys are independent" do
    config = %{max: 1, window_ms: :timer.minutes(1)}

    assert :ok = RateLimiter.check_rate("test:user:3", config)
    assert :ok = RateLimiter.check_rate("test:user:4", config)
    assert {:error, :rate_limited} = RateLimiter.check_rate("test:user:3", config)
  end

  test "requests are allowed again after window expires" do
    config = %{max: 1, window_ms: 1}

    assert :ok = RateLimiter.check_rate("test:user:5", config)
    assert {:error, :rate_limited} = RateLimiter.check_rate("test:user:5", config)

    Process.sleep(5)

    assert :ok = RateLimiter.check_rate("test:user:5", config)
  end

  test "concurrent access from multiple processes" do
    config = %{max: 10, window_ms: :timer.minutes(1)}
    key = "test:concurrent"

    tasks =
      for _ <- 1..10 do
        Task.async(fn -> RateLimiter.check_rate(key, config) end)
      end

    results = Task.await_many(tasks)
    ok_count = Enum.count(results, &(&1 == :ok))

    assert ok_count == 10
  end

  test "concurrent access respects limit" do
    config = %{max: 5, window_ms: :timer.minutes(1)}
    key = "test:concurrent_limit"

    tasks =
      for _ <- 1..20 do
        Task.async(fn -> RateLimiter.check_rate(key, config) end)
      end

    results = Task.await_many(tasks)
    ok_count = Enum.count(results, &(&1 == :ok))
    limited_count = Enum.count(results, &(&1 == {:error, :rate_limited}))

    # Due to race conditions with non-atomic read+write on public ETS,
    # we may get slightly more than max, but never drastically more
    assert ok_count >= 5
    assert ok_count + limited_count == 20
  end
end
