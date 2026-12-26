# DevTools 4.3.0

DevTools now preserves the original virion antigen namespace when shading libraries into standalone plugin PHARs. The shaded namespace format changes from `<base>\_DevTools\<virion>_<hash>` to `<base>\_DevTools\_<hash>\<antigen>`, matching Poggit and Pharynx while keeping the deterministic 12-character SHA-256 hash input unchanged.

## Changes and compatibility

- Shaded classes, stack traces, and thread names keep the original virion namespace suffix after `_<hash>`.
- External checks that scan shaded PHP source with raw substring matching for an antigen should use an AST or boundary-aware check.
- PHP 8.4 remains the minimum supported version. CI covers PHP 8.4 and 8.5.
- Development and compatibility checks target Axolotl-PM 5.53.0.

Verify `SHA256SUMS.txt.asc` with the maintainer's GPG key before checking release assets against `SHA256SUMS.txt`.
