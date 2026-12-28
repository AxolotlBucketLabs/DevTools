# DevTools ecosystem audit, 2026-12-28

The [inventory](ecosystem.json) now records 166 public repositories, up from 159. No previously recorded repositories were removed.

## Method

The audit enumerated public, non-archived repositories for the recorded owners and searched GitHub code for `AxolotlBucketLabs/DevTools` and `NhanAZ/DevTools` to find additional consumers. It inspected 372 default-branch workflow files across 381 repositories. GitHub code search is incomplete, so this is not a census of all GitHub repositories.

The [inventory counting rule](ecosystem.md#scope-and-method) includes workflows that invoke a checked-out DevTools action locally. Each repository is counted once, even when it has multiple workflows or version references.

## Added repositories

| Repository | Workflow evidence |
| --- | --- |
| [EasyEdit](https://github.com/AxolotlBucketLabs/EasyEdit) | [Build](https://github.com/AxolotlBucketLabs/EasyEdit/blob/main/.github/workflows/build.yml) |
| [Sell](https://github.com/NhanAZ-Plugins/Sell) | [Build](https://github.com/NhanAZ-Plugins/Sell/blob/main/.github/workflows/build.yml) |
| [Spawner](https://github.com/NhanAZ-Plugins/Spawner) | [Build](https://github.com/NhanAZ-Plugins/Spawner/blob/main/.github/workflows/build.yml) |
| [SpawnParticles](https://github.com/NhanAZ-Plugins/SpawnParticles) | [Build](https://github.com/NhanAZ-Plugins/SpawnParticles/blob/main/.github/workflows/build.yml) |
| [TopIS](https://github.com/NhanAZ-Plugins/TopIS) | [Build](https://github.com/NhanAZ-Plugins/TopIS/blob/main/.github/workflows/build.yml) |
| [XYZ](https://github.com/NhanAZ-Plugins/XYZ) | [Build](https://github.com/NhanAZ-Plugins/XYZ/blob/main/.github/workflows/build.yml) |
| [nk-cosmetics-pmmp](https://github.com/ninjaknights/nk-cosmetics-pmmp) | [Publish](https://github.com/ninjaknights/nk-cosmetics-pmmp/blob/main/.github/workflows/bedrocknexus-publish.yml) |

The [compatibility profiles](ecosystem-compatibility.json) include each new plugin. EasyEdit requires its Git submodule to be checked out.

## Version references

At audit time, 150 repositories referenced `v4.3.0` through `@latest` or `@v4`. The remaining 16 referenced older releases or a development commit. Two repositories referenced both `v4.0.4` and `v4.1.1` in different workflows. Two `v4.1.3` references use the annotated tag object SHA, which should be checked when updating those pins.

The inventory's stable version describes the DevTools release. It does not store individual workflow pins. The audit checks references, and does not establish that every consumer builds or runs successfully.

## Follow-up updates

Nine `NhanAZ-Plugins` repositories were updated to `@latest` or the `latest` checkout ref. Their GitHub Actions runs completed successfully on the updated commits.

| Repository | Successful CI |
| --- | --- |
| [AddFoods](https://github.com/NhanAZ-Plugins/AddFoods) | [Quality and build](https://github.com/NhanAZ-Plugins/AddFoods/actions/runs/52324569578) |
| [LittleBrother](https://github.com/NhanAZ-Plugins/LittleBrother) | [Build](https://github.com/NhanAZ-Plugins/LittleBrother/actions/runs/52324578090) |
| [MagicCrates](https://github.com/NhanAZ-Plugins/MagicCrates) | [Quality and build](https://github.com/NhanAZ-Plugins/MagicCrates/actions/runs/52324587433) |
| [NoBedrockBridging](https://github.com/NhanAZ-Plugins/NoBedrockBridging) | [Manually dispatched build](https://github.com/NhanAZ-Plugins/NoBedrockBridging/actions/runs/52324835208) |
| [Oceanite](https://github.com/NhanAZ-Plugins/Oceanite) | [Build](https://github.com/NhanAZ-Plugins/Oceanite/actions/runs/52324609226) |
| [SimplySickles](https://github.com/NhanAZ-Plugins/SimplySickles) | [Build](https://github.com/NhanAZ-Plugins/SimplySickles/actions/runs/52324620596) |
| [SpectreZone](https://github.com/NhanAZ-Plugins/SpectreZone) | [Build and analysis](https://github.com/NhanAZ-Plugins/SpectreZone/actions/runs/52324631566) |
| [TopStats](https://github.com/NhanAZ-Plugins/TopStats) | [Build](https://github.com/NhanAZ-Plugins/TopStats/actions/runs/52325339164), [API docs](https://github.com/NhanAZ-Plugins/TopStats/actions/runs/52325339232) |
| [WindChimes](https://github.com/NhanAZ-Plugins/WindChimes) | [Quality and build](https://github.com/NhanAZ-Plugins/WindChimes/actions/runs/52324648869) |

After these updates, 159 of 166 repositories reference `v4.3.0` through `@latest` or `@v4`. Seven still reference older versions. This count reflects the audited workflow references at the time of the updates.
