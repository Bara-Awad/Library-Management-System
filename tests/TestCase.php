<?php
/**
 * A tiny unit-test base class written from scratch (no PHPUnit or other
 * framework). Every public method whose name starts with "test_" is one test.
 */
declare(strict_types=1);

abstract class TestCase
{
    protected function set_up(): void
    {
    }

    protected function tear_down(): void
    {
    }

    protected function assert_true(bool $value, string $message = 'expected true'): void
    {
        if (!$value) {
            throw new AssertionError($message);
        }
    }

    protected function assert_false(bool $value, string $message = 'expected false'): void
    {
        $this->assert_true(!$value, $message);
    }

    protected function assert_equal(mixed $expected, mixed $actual): void
    {
        if ($expected !== $actual) {
            throw new AssertionError('expected ' . var_export($expected, true) . ' but got ' . var_export($actual, true));
        }
    }

    protected function assert_not_equal(mixed $a, mixed $b): void
    {
        if ($a === $b) {
            throw new AssertionError('values are equal: ' . var_export($a, true));
        }
    }

    /** The callable must throw an exception of the given class. */
    protected function assert_throws(string $class, callable $code): void
    {
        try {
            $code();
        } catch (Throwable $error) {
            if ($error instanceof $class) {
                return;
            }
            throw new AssertionError("expected $class but got " . get_class($error));
        }
        throw new AssertionError("expected $class but nothing was thrown");
    }

    /** Run all tests of a class; return [tests, passed] and print failures. */
    public static function run_class(string $class): array
    {
        $tests = 0;
        $passed = 0;
        foreach (get_class_methods($class) as $method) {
            if (strncmp($method, 'test_', 5) !== 0) {
                continue;
            }
            $tests++;
            $case = new $class();
            try {
                $case->set_up();
                $case->$method();
                $passed++;
            } catch (Throwable $error) {
                echo "  FAIL $class::$method - " . $error->getMessage() . "\n";
            } finally {
                $case->tear_down();
            }
        }
        return ['tests' => $tests, 'passed' => $passed];
    }
}
