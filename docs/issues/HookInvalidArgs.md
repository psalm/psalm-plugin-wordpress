# HookInvalidArgs

The callback is a function of PHP itself that takes no arguments, but WordPress calls it with one. Since PHP 8 this is a fatal error (`ArgumentCountError`). Before, PHP only showed a warning and didn't run the function.

The argument is an empty string. WordPress passes it when an action has no arguments, such as `do_action( 'shutdown' )`. Functions that are written in PHP, such as your own, ignore it.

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

The call without `0` is never right, so correct it. If you have to leave it for later, you can [silence the issue](index.md#silence-an-issue).
