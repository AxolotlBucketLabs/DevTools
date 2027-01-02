# DevTools 4.3.1

This patch updates the Axolotl-PM source repository URLs and the development and compatibility baseline to 5.53.1.

## Changes and compatibility

- GitHub Actions and Composer now use the renamed Axolotl-PM repository.
- Development dependencies use the JsonMapper security patch pinned by Axolotl-PM 5.53.1. The shipped DevTools PHAR does not bundle the server or JsonMapper.
- PHP 8.4 remains the minimum supported version. CI also covers PHP 8.5.

Download `DevTools-4.3.1.phar` and `SHA256SUMS.txt` from the release. Verify `SHA256SUMS.txt.asc` with the maintainer's GPG key before checking the asset hashes.
