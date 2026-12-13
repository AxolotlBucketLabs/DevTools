# Dependencies and private bundled virions

DevTools supports local folder and PHAR virions and explicit preparation of supported locked Composer libraries. Server startup and `build` never download or update dependencies. Composer remains responsible for solving its own graph and creating `composer.lock`.

## Local packages

Composer is the recommended source for new project dependencies. The action and BedrockNexus build path use the same explicit preparation and provenance checks. Existing local packages remain supported for compatibility and development.

Keep existing `virion.yml` packages in the selected virions directory. A plugin declares direct requirements in `devtools.yml`, `composer.json` `extra.devtools.virions`, or matching legacy `.poggit.yml` project libraries. No additional configuration is needed for a plugin without dependencies.

```yaml
virions:
  - name: SharedGreeting
    version: ^1.0.0
```

A local virion can declare its own dependencies using the same `virions` list in **its `virion.yml`**. Both shared development loading and builds follow these transitive requirements. Missing packages, unsatisfied constraints and duplicate copies of the selected version fail with the requesting manifest in the diagnostic. The highest compatible installed version is selected. This is a deterministic local selection policy. It does not search alternative historical dependency graphs or replace Composer's solver. Pin a compatible local set if selection fails or does not converge. A transitive shared-graph failure prevents registration of that discovered graph. Fix the diagnostic before restarting.

Only dependencies reachable from the final selected roots belong to a build. Dependencies of discarded versions, including their now-orphaned cycles, are removed. Compatible reachable cycles are selected once. A graph whose highest-compatible choices oscillate fails with a request to pin versions, rather than searching alternative graphs.

For a package supplied from Git outside Composer, use the repository and full commit supplied by its author, check out that commit explicitly, and place the documented package subdirectory in `virions/`. DevTools does not infer repository URLs from package names, fetch Git revisions, or maintain a second Git lockfile. Source acquisition for these packages remains an external, explicit step. `.poggit.yml` library names and constraints remain a migration input, not a download instruction.

When `.poggit.yml` is retained for Poggit but the reviewed Composer lock supplies all libraries for the DevTools build, set `import-poggit-libraries` to `false` in `devtools.yml`.

```yaml
import-poggit-libraries: false
```

This affects only DevTools dependency selection. It leaves `.poggit.yml` untouched and still imports explicit `virions` from `devtools.yml` and `extra.devtools.virions` from Composer. The default is to import matching `.poggit.yml` libraries except for root classmap builds, where you can opt in with `import-poggit-libraries: true`. An invalid value fails before building.

## Composer preparation

Run Composer in the plugin project, with a reviewed lockfile. Dependency install scripts and plugins are not needed for the supported formats.

```sh
composer install --no-dev --no-scripts --no-plugins --no-autoloader --no-interaction
php /path/to/DevTools/bin/devtools.php prepare --project=. --virions=virions-prepared --json
php -d phar.readonly=0 /path/to/DevTools/bin/devtools.php build --project=. --virions=virions-prepared --out=build --json
```

`prepare` reads `composer.json`, `composer.lock`, `vendor/composer/installed.json` and package metadata as data. It does not execute `vendor/autoload.php`, package code, Composer scripts or Composer plugins. The action also skips Composer's generated autoloader because DevTools reads the installed metadata directly. `build` and `doctor` infer the exact locked runtime graph from the same files. Do not repeat Composer dependencies in `devtools.yml`. `require-dev` packages are excluded. The Axolotl-PM server package is a runtime platform input and is not copied into a plugin.

Preparation requires a **new destination directory**. All selected packages are staged and checked before that directory is installed. An existing destination is never overwritten. For an update, prepare into a new directory and switch `--virions` after success. With no Composer runtime dependencies, preparation returns an empty result without creating a directory. To use prepared packages in shared development loading, place the resulting package folders in the server's configured virions directory. They have ordinary `virion.yml` manifests and therefore use the existing loader.

For plugins that keep multiple classes in one file or use filenames such as `src/plugin.php`, declare the following root mapping in `composer.json` and commit the lockfile.

```json
{
    "autoload": {
        "classmap": ["src"]
    }
}
```

DevTools scans the declarations without executing the source. It stages the main class at its manifest path and creates `require_once` loaders for other types in the same file. Each mapped PHP file must declare at least one class, interface, trait or enum in a single namespace. Duplicate names, including case differences, fail. This layout applies to standalone builds. Folder loading still needs the native server layout.

Supported libraries meet the following requirements.

- Lock a semantic tag such as `1.2.3` or `v1.2.3`, or a `dev-` branch pinned to a full 40-character Git commit in `source.reference`. A supplied `dist.reference` must match that commit.
- Use a single named PSR-4 or namespace-based PSR-0 prefix with one directory. A one-element directory array is accepted. Virion metadata is optional for these packages. A declared `extra.virion` must use spec `3.0` or `3.1` and supply a `namespace-root`.
- Virions can also use a PSR-4 fallback prefix with a namespace tree, or classmap directories. A single classmap with its existing namespace tree retains that layout. For a flat classmap or multiple classmap directories, DevTools relocates classes by declaration. Use these layouts for PHP classes only. Relocation changes `__DIR__` and does not relocate library data files.
- Each runtime dependency must have a locked implementation. If a package is absent, DevTools follows one unambiguous locked `replace` entry. It never creates placeholder manifests. Axolotl-PM, its direct requirements and packages it replaces stay external. The native `ext-encoding` required by Axolotl-PM supplies the encoding polyfill API.
- PHP platform constraints using caret versions or comparison ranges, optionally separated by `||`, `php-64bit` with `*`, and `ext-*` requirements with `*`. These are preserved in generated metadata and checked during preparation, build selection and shared loading. Composer checks `composer-runtime-api` during installation, so DevTools omits it from the generated runtime manifest. Other platform expressions fail explicitly. The generated manifest also retains DevTools' PHP 8.4 baseline. This does not override the package's stricter Composer constraint.
- Resources colocated under the selected source directory when code relies on `__DIR__` relative paths. Their bytes and relative layout are preserved. A package whose root `resources/` belongs to the consuming plugin may explicitly set `extra.virion.exclude-root-resources: true`. Those package-root files are intentionally not imported, while source-relative resources remain supported.

Composer `autoload.files`, custom vendor directories, multiple PSR directories and plugin source roots outside `src/` remain unsupported. DevTools does not register a Composer loader.

A classmapped Virion can declare `extra.virion.shared-namespace-root` alongside its private namespace. DevTools verifies the prepared shared files separately and keeps those types at their public names in the plugin PHAR. This requires a plugin without `src-namespace-prefix`. Ensure all installed plugins agree on the shared API. Two incompatible definitions cannot coexist under one class name.

Root mappings must also resolve each namespace to exactly the directory used by Axolotl-PM, including case. For example, with `src-namespace-prefix: MyPlugin`, `MyPlugin\\Extra\\` must map to `src/Extra/`. Mapping it to `src/extra/` or a namespace outside that plugin prefix is rejected, even though the directory lies under `src/`.

The existing DevTools self-build explicitly packages its PHP parser source and license. Composer preparation recognizes that self-build configuration and returns no imported virions. The workflow still installs the locked packages so `include-paths` can package PHP Parser. DevTools rewrites that bundled source into its private `AxolotlBucketLabs\DevTools\Vendor\PhpParser` namespace at load time, isolating the builder from other plugins that use another PHP-Parser release. That narrow self-packaging path is retained. Arbitrary `include-paths` on a user plugin do not turn off Composer validation or imply that a copied vendor directory will autoload.

## Provenance and output safety

The Composer content hash must match the current root configuration. Installed package version, source and distribution metadata, autoload, requirements and virion metadata must agree with the lock. A locked `dev-` branch receives the internal virion version `0.0.0-commit.<full SHA>` so two commits are distinct during selection. This identifies a source revision, not an upstream semantic release or a compatibility claim. Preparation records the original Composer version, source and distribution references, complete lock SHA-256, canonical package metadata SHA-256, generated manifest SHA-256, and a deterministic hash of prepared source paths and bytes in `devtools-provenance.json`.

Build selection and shared loading of prepared Composer packages check the **package** metadata fingerprint, prepared manifest and source hashes. Two plugins with different lockfiles may share the same prepared package when that package's locked metadata is identical. Changing a tag's revision, prepared manifest or prepared source requires preparation again. Prepared packages from an older version without `manifestSha256` must be prepared again into a new directory. Provenance also accompanies the PHAR under `META-INF/virions/`. Dependency metadata appears in the build JSON result. These checks detect drift against reviewed local Composer inputs. They are not independent cryptographic authentication of upstream source.

During server development, matching [local Composer sources](shared-virions.md#local-composer-sources) can satisfy semantic locked versions without provenance. This runtime option checks metadata and compatibility rather than upstream source identity. It does not apply to build or doctor verification.

Source input is not modified. Symlinks in package paths or staged content are rejected. A failed build preserves any previously successful output. Keep the package's license and notice obligations when distributing the result. Standard license and notice files are copied into the artifact.

## Shared source and private PHAR behavior

Shared development loading registers one selected namespace and version in the server process. Objects and static state from that namespace can be shared across plugins. Incompatible requirements for that shared graph fail instead of creating hidden per-plugin loaders.

A build shades the private namespaces of the selected graph into the plugin's private namespace. Separate plugins can bundle separate versions, but their library types are distinct and static state is separate. Do not exchange objects of a privately bundled library as a cross-plugin API. Define that API in an intentionally external plugin dependency instead.

The AST shader rewrites namespaces and supported static PHP class references. Dynamic references must satisfy the [shading rules](building.md#what-the-builder-validates). Test async worker behavior on the pinned server runtime. Ordinary PHP unit execution does not cover it.

## Compatibility limits

Preparation, shading and runtime loading are separate checks. Valid Composer metadata does not guarantee that a package's dynamic class references can be shaded or that it boots on Axolotl-PM.

The dedicated Composer fixtures test a transitive dependency graph, execution of shaded classes, colocated resources, licenses and provenance. Failure cases cover stale locks, changed prepared source, unsupported autoload layouts and preservation of existing output. These tests do not establish compatibility with every Composer package.

See [migration](migration.md) for the workflows supported when moving from other tools.
