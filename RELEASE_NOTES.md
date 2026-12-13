# DevTools 4.2.0

DevTools can now build plugins whose Composer classmap points to `src/`, even when the main class lives in `src/plugin.php`. Standalone builds map declarations to the paths Axolotl-PM loads. Folder loading still requires the server's native layout.

## Composer builds

Commit `composer.lock` and enable `prepare-dependencies: true` in the action. A library with one named PSR-4 or namespace-based PSR-0 mapping can be bundled without Virion metadata. DevTools follows locked replacements without writing placeholder files in `vendor/`. Composer scripts, plugins and bootstrap files remain disabled.

Classmap builds skip legacy Poggit declarations by default. Set `import-poggit-libraries: true` to include them. Test runtime class names and resource paths on a clean server, especially when using dynamic dispatch or a library with a shared namespace.

## Artifacts and compatibility

PHAR builds compress each payload file and sign the archive with SHA-256. PHP 8.4 remains the minimum version. The development server baseline is Axolotl-PM 5.52.0.

Verify `SHA256SUMS.txt.asc` with the maintainer's GPG key before checking release assets against `SHA256SUMS.txt`.
