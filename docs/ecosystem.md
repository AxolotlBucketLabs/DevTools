# DevTools ecosystem inventory

This page gives a short human-readable summary of active public projects whose default-branch workflows reference DevTools. The inventory was refreshed on 2026-12-28 by inspecting 381 repositories and 372 workflow files. The complete inventory and its counts are stored in [`ecosystem.json`](ecosystem.json). The data contract is described by [`ecosystem.schema.json`](ecosystem.schema.json).

The latest stable release version and source commit represented by this inventory are stored in the `devtools` object in [`ecosystem.json`](ecosystem.json). The inventory records the current stable release, not each project's selected pin.

The [December 28 follow-up](ecosystem-audit-2026-12-28.md#follow-up-updates) recorded 159 of 166 repositories referencing `v4.3.0` through `@latest` or `@v4` after the `NhanAZ-Plugins` updates.

## Inventory

The table below summarizes the repository totals stored in `ecosystem.json`.

| GitHub owner | Repositories |
| --- | ---: |
| [AxolotlBucketLabs](https://github.com/AxolotlBucketLabs) | 23 |
| [NhanAZ-Plugins](https://github.com/NhanAZ-Plugins) | 102 |
| [NhanAZ-Libraries](https://github.com/NhanAZ-Libraries) | 5 |
| [thebigcrafter](https://github.com/thebigcrafter) | 13 |
| [ReinfyTeam](https://github.com/ReinfyTeam) | 14 |
| [Akari-my](https://github.com/Akari-my) | 3 |
| [Cosmoverse](https://github.com/Cosmoverse) | 1 |
| [Muqsit](https://github.com/Muqsit) | 1 |
| [nicholass003](https://github.com/nicholass003) | 1 |
| [pupggers](https://github.com/pupggers) | 2 |
| [ninjaknights](https://github.com/ninjaknights) | 1 |
| **Total** | **166** |

## Using the data

Use [`ecosystem.json`](ecosystem.json) when a script or report needs the full repository list or organization totals. Use this page when a person only needs the scope, method, or current summary.

Run `composer ecosystem` after changing the JSON or schema. After a stable release is published and its tag is available locally, run `composer ecosystem:sync-release` to update the stable version and commit from the latest stable Git tag. The check validates the inventory structure, release metadata, repository URLs, organization totals, duplicate entries, and the relationship between the two repository groups.

## Scope and method

A repository is counted when its public, non-archived default-branch workflow invokes the DevTools action or a reusable workflow, or checks out DevTools and invokes its CLI for a build. Forks qualify when their own workflows meet this rule. DevTools itself and documentation-only mentions are excluded.

The [December 28 audit](ecosystem-audit-2026-12-28.md) records the latest findings. The [December 27 audit](ecosystem-audit-2026-12-27.md) records the previous discovery method and exclusions. BedrockNexus maintains a [workflow template](https://github.com/BedrockNexus/plugin-workflows/blob/main/templates/axolotl.yml) separately. Templates are not consumer projects.

## Limitations

This inventory is maintained documentation, not telemetry. It can become stale when a project changes its workflow or archive status. Refresh [`ecosystem.json`](ecosystem.json) when the inventory needs to reflect a later state.

The [ecosystem compatibility check](development.md#ecosystem-compatibility-check) builds every listed repository for each recorded artifact role. It uses a separate build profile so the inventory remains a simple repository list.
