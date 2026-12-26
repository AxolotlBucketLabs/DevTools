# Architecture

DevTools is one Axolotl-PM plugin and one Composer project. Its boundaries follow the three user workflows.

## System overview

The runtime loader and the artifact builder share validation and virion metadata, but they serve different purposes. Runtime loading keeps development folders available on a server. Building packages the same project into a standalone PHAR.

```mermaid
flowchart TB
    subgraph Inputs["Project inputs"]
        Plugin["Plugin project<br/>plugin.yml + src/"]
        Config["Optional devtools.yml"]
        Virions["Prepared virions/<br/>folders or PHARs"]
    end

    subgraph EntryPoints["Entry points"]
        Server["Axolotl-PM server"]
        Commands["Server commands"]
        CLI["CLI"]
        Actions["GitHub Actions"]
    end

    subgraph DevTools["DevTools services"]
        Loader["FolderPluginLoader"]
        Validation["PluginProjectValidator"]
        Manager["VirionManager"]
        Selection["VirionSelectionPlanner"]
        Preflight["VirionGraphPreflight"]
        Doctor["ProjectDoctor"]
        Resolver["BuildConfigResolver<br/>and VirionResolver"]
        Builder["PharBuilder"]
        Shader["NamespaceShader"]
        Extractor["PharExtractor"]
    end

    subgraph Outputs["Outputs"]
        ClassLoader["Shared thread-safe<br/>class loader"]
        PluginPhar["Standalone plugin PHAR"]
        VirionPhar["Standalone virion PHAR"]
        Extracted["Folder or ZIP"]
    end

    Server --> Loader
    Server --> Manager
    Plugin --> Loader
    Plugin --> Validation
    Loader --> Validation
    Validation --> Builder
    Virions --> Manager
    Virions --> Resolver
    Plugin --> Resolver
    Config --> Resolver
    Manager --> ClassLoader
    Manager --> Selection
    Manager --> Preflight
    Commands --> Doctor
    CLI --> Doctor
    Commands --> Builder
    CLI --> Builder
    Actions --> CLI
    Builder --> Resolver
    Builder --> Shader
    Resolver --> Shader
    Shader --> PluginPhar
    Builder --> VirionPhar
    Commands --> Extractor
    CLI --> Extractor
    Extractor --> Extracted
```

The server path registers folder plugins and shared virions with Axolotl-PM. The build path uses local project inputs and prepared virions, shades declared virions into plugin-private namespaces when needed, and verifies the resulting PHAR. Composer installs dependencies before DevTools prepares their local build inputs. Normal loading and building do not download external code.

`SharedVirionConfigResolver` adapts locked Composer requirements for server development. It validates local source metadata and maps package identities to local manifest names before shared graph selection. Prepared dependencies retain their provenance checks. The manager applies the same aliases to transitive edges in memory. Build and doctor continue to use `BuildConfigResolver` directly and require prepared Composer packages.

## Folder loading at startup

Axolotl-PM loads `DevTools.phar` at `STARTUP`. `DevTools::onLoad()` registers `FolderPluginLoader`. Axolotl-PM's plugin manager detects the new loader and re-triages the same plugin directory, so folder plugins participate in normal duplicate, API, dependency, main-class, resource, and enable-order handling. The loader excludes the matching source directory (`plugins/DevTools`) so the development checkout is not loaded a second time beside the DevTools PHAR.

The loader validates the project first, then maps either the manifest's `src-namespace-prefix` or the legacy fallback root onto `src/`. It never includes plugin source to inspect metadata.

## Shared virions at startup

Before the folder loader is registered, `PluginDependencyCollector` resolves each folder project's requirements and records manifest or configuration warnings. It returns a `PluginDependencyIndex` with normalized project keys. The same index provides requirements to shared virion loading and checks each plugin against the populated registry during discovery and direct loading. Collection stays in Runtime so Loader does not depend on Build declarations.

`VirionManager` scans root `virions/`. `VirionProjectFactory` normalizes source and PHAR layouts. The manifest reader checks `name`, semantic `version` and `antigen`. `VirionClassScanner` validates declaration uniqueness, antigen membership and source layout without executing source. Builders and the runtime manager rely on that contract for source validation.

`VirionSelectionPlanner` applies folder precedence and compatibility checks, resolves transitive constraints and delegates unique version selection to `VirionProjectSelector`. Its plan separates diagnostics recorded before preflight from load decisions and missing requirements reported afterward. It does not mutate the registry or register classes. The manager preserves discovery errors, alias mapping, diagnostic order and repeated-discovery state when applying the plan.

The registry records loaded, skipped, failed and conflicting candidates. Duplicate selected versions, antigen overlap and class conflicts are rejected deterministically. Valid antigen and source paths are added to the server's shared `ThreadSafeClassLoader`. Compatible servers supply the same thread-safe object to async workers, including workers created later, so no separate per-worker SPL loader or worker-start task is needed when that capability is present.

`VirionGraphPreflight` owns dependency traversal, failure propagation, cycle analysis and selected-symbol conflict checks. It receives runtime symbol inspection from the manager and returns readiness plus ordered failures. `VirionManager` retains process-level checks, registry mutation and class-loader registration. Preflight caches retain the manager's lifetime, and compatible cycles remain supported.

## Standalone PHAR builds

`ProjectDoctor` owns the structure, manifest and dependency checks shared by CLI preflight and the worker's doctor operation. Its result retains validation issues, resolved virions and the original dependency exception. Each adapter formats that result for its existing output contract. Worker requests remain serialized data, while the worker application constructs and accesses its dependencies through typed properties.

`BuildConfigResolver` reads only local metadata. `PharBuilder` validates the project and stages selected input in `build/.devtools-stage-*`. Default project roots are explicit (`plugin.yml`, `src/`, `resources/`). Additional runtime paths and virions must be declared.

For each virion, a deterministic plugin-private namespace is derived in the form `<base>\_DevTools\_<hash>\<antigen>`. The base is the plugin's `src-namespace-prefix`, its `main` namespace, or `DevToolsShade\<PluginName>` when the main class has no namespace. The 12-character SHA-256 hash is derived from plugin name, virion name, and antigen, and the original antigen namespace is preserved after the hash segment. `NamespaceShader` parses every staged PHP file, resolves names, rejects unsafe dynamic references and ambiguous grouped imports, and rewrites static references. A second AST pass rejects any remaining locally available virion namespace, including undeclared dependencies. Virion code, resources and legal notices are copied into the artifact. Source is never modified.

The builder writes a temporary SHA-256 PHAR, reopens it and verifies the manifest, main class path, shaded roots and signature. `ArtifactSetInstaller` owns destination checks, replacement, backup and rollback for single and paired artifacts. Builders retain staging, content validation and cleanup.

`PreparedVirionProvenance` verifies prepared manifest and source hashes for both dependency selection and virion packaging. Composer-pinned selection also checks the expected package fingerprint. Ordinary local virions without provenance keep their existing loading and packaging behavior.

For dual-role builds, `DualArtifactBuilder::prepare()` verifies that both manifests exist and parses their identities into a `DualArtifactProject`. The CLI and server worker pass that value to `build()`. The module owns the `-plugin` and `-virion` output names, staging and paired installation. The CLI performs dependency checks between preparation and building so malformed manifests remain structure failures, missing dependencies remain dependency failures and build errors remain artifact failures in JSON output.

The GitHub Action has a separate opt-in pre-build gate. With no `phpstan` input it performs no analysis. When enabled, `PhpStanConfigGenerator` creates an isolated configuration that analyzes only the plugin source and discovers types from an explicitly checked-out server plus declared virions. The action does not select or download a server itself. Composer plugins and scripts are disabled while installing the selected server's production dependencies.

## Extraction

`PharArchiveReader` adapts a real PHAR to the small archive boundary. `PharExtractor` preflights every entry before writing. It checks portable normalized relative path, containment, duplicate casing, file and directory prefix conflicts, symlink parents, destination type, and overwrite permission. It prepares a sibling staging directory, then swaps it into place with backup and restore. This boundary also allows malicious-path tests without relying on PHAR implementations accepting invalid member names.

## Dependency direction

Loader depends on Validation, Virion metadata and Support. Runtime collects Build declarations into the loader's dependency index. Virion depends on Support. Build depends on Validation, Virion metadata, Support and the PHP parser. Command and the composition root connect these services. Support has no dependency on a business module.

No module calls Command or the composition root. Build has no `Server` dependency.
