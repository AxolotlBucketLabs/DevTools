# DevTools ecosystem audit, 2026-12-27

This snapshot records the changes found while refreshing the [canonical inventory](ecosystem.json). The inventory remains the source for current totals and repository membership.

## Method

GitHub API searches for `AxolotlBucketLabs/DevTools` and `NhanAZ/DevTools` identified additional owners. The audit enumerated public, non-archived repositories for the existing owners and the discovered owners, then inspected 388 default-branch workflow files across 384 repositories. GitHub code search is incomplete and this is not a census of all GitHub repositories.

A repository qualifies when a workflow invokes the DevTools action or a reusable workflow, or checks out DevTools and invokes its CLI for a build. DevTools itself, archived repositories, documentation-only references and release downloads without a build invocation are excluded. Forks qualify when their own default-branch workflows meet the rule.

## Newly recorded consumers

| Repository | Workflow evidence |
| --- | --- |
| [Akari-my/FriendsX](https://github.com/Akari-my/FriendsX) | [.github/workflows/bedrocknexus-publish.yml](https://github.com/Akari-my/FriendsX/blob/main/.github/workflows/bedrocknexus-publish.yml) |
| [Akari-my/PurePermsX](https://github.com/Akari-my/PurePermsX) | [.github/workflows/bedrocknexus-publish.yml](https://github.com/Akari-my/PurePermsX/blob/main/.github/workflows/bedrocknexus-publish.yml) |
| [Akari-my/Shoppu](https://github.com/Akari-my/Shoppu) | [.github/workflows/bedrocknexus-publish.yml](https://github.com/Akari-my/Shoppu/blob/main/.github/workflows/bedrocknexus-publish.yml) |
| [AxolotlBucketLabs/await-generator](https://github.com/AxolotlBucketLabs/await-generator) | [.github/workflows/devtools.yml](https://github.com/AxolotlBucketLabs/await-generator/blob/main/.github/workflows/devtools.yml) |
| [AxolotlBucketLabs/BedrockEconomy](https://github.com/AxolotlBucketLabs/BedrockEconomy) | [.github/workflows/build.yml](https://github.com/AxolotlBucketLabs/BedrockEconomy/blob/main/.github/workflows/build.yml) |
| [AxolotlBucketLabs/libSQL](https://github.com/AxolotlBucketLabs/libSQL) | [.github/workflows/ci.yml](https://github.com/AxolotlBucketLabs/libSQL/blob/main/.github/workflows/ci.yml) |
| [Cosmoverse/NpcDialogue](https://github.com/Cosmoverse/NpcDialogue) | [.github/workflows/ci.yaml](https://github.com/Cosmoverse/NpcDialogue/blob/master/.github/workflows/ci.yaml) |
| [Muqsit/InvMenu](https://github.com/Muqsit/InvMenu) | [.github/workflows/ci.yaml](https://github.com/Muqsit/InvMenu/blob/pm5/.github/workflows/ci.yaml) |
| [NhanAZ-Plugins/AddFoods](https://github.com/NhanAZ-Plugins/AddFoods) | [.github/workflows/quality.yml](https://github.com/NhanAZ-Plugins/AddFoods/blob/main/.github/workflows/quality.yml) |
| [NhanAZ-Plugins/CopperVanillaMods](https://github.com/NhanAZ-Plugins/CopperVanillaMods) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/CopperVanillaMods/blob/main/.github/workflows/build.yml) |
| [NhanAZ-Plugins/Lifesteal](https://github.com/NhanAZ-Plugins/Lifesteal) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/Lifesteal/blob/main/.github/workflows/build.yml) |
| [NhanAZ-Plugins/LittleBrother](https://github.com/NhanAZ-Plugins/LittleBrother) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/LittleBrother/blob/stable/.github/workflows/build.yml) |
| [NhanAZ-Plugins/MagicCrates](https://github.com/NhanAZ-Plugins/MagicCrates) | [.github/workflows/quality.yml](https://github.com/NhanAZ-Plugins/MagicCrates/blob/main/.github/workflows/quality.yml) |
| [NhanAZ-Plugins/NoBedrockBridging](https://github.com/NhanAZ-Plugins/NoBedrockBridging) | [.github/workflows/ci.yml](https://github.com/NhanAZ-Plugins/NoBedrockBridging/blob/master/.github/workflows/ci.yml) |
| [NhanAZ-Plugins/Oceanite](https://github.com/NhanAZ-Plugins/Oceanite) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/Oceanite/blob/master/.github/workflows/build.yml) |
| [NhanAZ-Plugins/SimplySickles](https://github.com/NhanAZ-Plugins/SimplySickles) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/SimplySickles/blob/API-5/.github/workflows/build.yml) |
| [NhanAZ-Plugins/SpectreZone](https://github.com/NhanAZ-Plugins/SpectreZone) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/SpectreZone/blob/API5/.github/workflows/build.yml) |
| [NhanAZ-Plugins/TopStats](https://github.com/NhanAZ-Plugins/TopStats) | [.github/workflows/build.yml](https://github.com/NhanAZ-Plugins/TopStats/blob/stable/.github/workflows/build.yml) |
| [NhanAZ-Plugins/WindChimes](https://github.com/NhanAZ-Plugins/WindChimes) | [.github/workflows/quality.yml](https://github.com/NhanAZ-Plugins/WindChimes/blob/main/.github/workflows/quality.yml) |
| [nicholass003/LittleBrother](https://github.com/nicholass003/LittleBrother) | [.github/workflows/bedrocknexus-publish.yml](https://github.com/nicholass003/LittleBrother/blob/stable/.github/workflows/bedrocknexus-publish.yml) |
| [pupggers/CustomEnchants](https://github.com/pupggers/CustomEnchants) | [.github/workflows/bedrocknexus-publish.yml](https://github.com/pupggers/CustomEnchants/blob/main/.github/workflows/bedrocknexus-publish.yml), [.github/workflows/ci.yml](https://github.com/pupggers/CustomEnchants/blob/main/.github/workflows/ci.yml) |
| [pupggers/CustomEnchantsSouls](https://github.com/pupggers/CustomEnchantsSouls) | [.github/workflows/bedrocknexus-publish.yml](https://github.com/pupggers/CustomEnchantsSouls/blob/master/.github/workflows/bedrocknexus-publish.yml), [.github/workflows/ci.yml](https://github.com/pupggers/CustomEnchantsSouls/blob/master/.github/workflows/ci.yml) |

## Other findings

- [GolemAgent](https://github.com/NhanAZ-Plugins/GolemAgent) is archived and was removed from the inventory.
- [await-generator](https://github.com/AxolotlBucketLabs/await-generator) now invokes the reusable virion workflow for its `await-generator` subdirectory.
- MagicCrates and WindChimes invoke the checked-out DevTools CLI. Their workflows qualify under the expanded counting rule.
- The BedrockEconomy workflow checks out await-generator from a subdirectory. Its compatibility profile uses the published 3.6.4 PHAR, pinned by SHA-256. The compared source revisions differ only in the root changelog.
- The stable DevTools metadata now points to v4.3.0. Individual consumer pins are not updated by this audit.

The compatibility profiles describe packaging inputs. This audit did not run the hosted compatibility workflow or verify runtime behavior on each project.
