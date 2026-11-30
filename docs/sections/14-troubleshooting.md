## Troubleshooting

### "The field [x] is required to create [...]"

`fromArray()` did not find a key for a constructor parameter that has no default. A nullable type does not make a field optional. Give the parameter a default (`public ?string $nickname = null`) or include the key. When the field uses `MapName`, the message shows the external name first: send that key.

### TypeError when building a Data object

Values are not coerced. A form field `"2"` does not fit an `int` parameter. Cast the value before building the object, or validate and convert it in your FormRequest.

### A mapped field stays empty

Input is matched by the `MapName` name only. `['firstName' => ...]` does not fill a field mapped to `first_name`. In `with()`, it is the other way around: use the PHP name.

### "[...] has no constructor parameter [...]" from with()

`with()` takes PHP property names and rejects unknown keys. Check for a typo or a `MapName` name.

### "[...] maps the fields [a] and [b] to the same name [b]"

Two fields would read and write the same key. Change one of the `MapName` values.

### "No autoload.psr-4 path of composer.json contains [...]"

The generator cannot tell the namespace of the destination folder. Add a PSR-4 mapping for it in `composer.json`, run `composer dump-autoload`, and run the command again.

### "[...] already exists. Use --force to overwrite it."

Generators never replace a file silently. Pass `--force` to overwrite it.

### My published stub is ignored

Published stubs must be in `stubs/architecture` at the project root, with the original file name, such as `action.stub`. A stub that is missing from that folder falls back to the package's.

### A pipeline stops early

A pipe that returns without calling `$next($payload)` ends the pipeline, and its return value becomes the result. Make sure every pipeline Task returns `$next($payload)`.

### make:action runs another package's command

Another package registered the same command name after this one. Artisan keeps the last registration. Check `php artisan list make` and the order of your service providers.
