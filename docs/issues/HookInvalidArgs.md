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

If only WP-Cron fires the action, and the event has no arguments, WordPress passes nothing and the code works. Psalm doesn't report this when it sees the call that schedules the event, such as `wp_schedule_event()`. When it doesn't see that call, add `10, 0`: it satisfies Psalm and changes nothing else. You can also [silence the issue](index.md#silence-an-issue).
