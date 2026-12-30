# HookInvalidArgs

The callback is a function that is built into PHP and takes no arguments, but WordPress calls it with one. Since PHP 8 this is a fatal error (`ArgumentCountError`). Before, PHP only showed a warning and didn't run the function.

The argument is an empty string. WordPress passes it when an action has no arguments, such as `do_action( 'shutdown' )`. Your own functions without parameters ignore it.

## Example

The comment shows what Psalm prints:

```php
// HookInvalidArgs: Hook "shutdown" does not accept any args, but WordPress passes an empty
// string to the callback and the built-in function "session_write_close" throws on it.
// Please pass 0 as 4th argument
add_action( 'shutdown', 'session_write_close' );
```

The 4th argument is the number of arguments that WordPress passes. The 3rd one is the priority, 10 is its default:

```php
add_action( 'shutdown', 'session_write_close', 10, 0 );
```

## When it is not a mistake

The action is a cron event without arguments. WordPress then calls the function without an argument, so the code works. Adding `10, 0` is still the best way to satisfy Psalm, and changes nothing else. You can also silence the issue:

```php
if ( wp_next_scheduled( 'shop_free_memory' ) === false ) {
    wp_schedule_event( time(), 'daily', 'shop_free_memory' );
}

/** @psalm-suppress HookInvalidArgs */
add_action( 'shop_free_memory', 'gc_collect_cycles' );
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.
