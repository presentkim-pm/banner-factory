# Changelog

## 4.0.0 (2026-11-27)

The Poggit virion version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/banner-factory/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) and **PHP 8.4+**.
- Distributed with Composer as `presentkim/banner-factory`: the Poggit virion files (`.poggit.yml`, `virion.yml`) are
  removed.
- `BannerColorSet::hash()` now writes one hexadecimal digit per color (it used to write the decimal id, so the ids
  `10`-`15` took two characters). The hash is `@internal`, it is only used as the cache key.
- `BannerPattern::fromHash()` and `BannerColorSet::fromHash()` throw (`RuntimeException` /
  `InvalidArgumentException`) for a hash that is malformed or empty instead of accepting it or failing with a
  `TypeError`.

### 🐛 Fixes
- `BannerColorSet::fromHash()` split the hash into single characters, so a color set that contained one of the dye
  colors with id 10-15 (purple, blue, brown, green, red, black) came back as different colors.
- `BannerPattern::fromHash()` passed `null` to the constructor (`TypeError`) for a pattern id the server does not know,
  and its unanchored regular expression accepted an empty string or trailing garbage. It now throws a `RuntimeException`
  naming the id.
- `BannerFactory::getBannerItem()` filled its cache but never read it, so every call rebuilt the banner. It now returns a
  clone of the cached item. The cache is keyed by banner name and color set, so a banner name containing `:` can no
  longer collide with another one.
- Re-registering a banner name invalidates only that banner's cached items.

### 🧪 Tests
- PHPUnit tests (every default pattern against the server's `BannerPatternTypeIdMap`, the built-in banners, caching,
  hash round trips for all 16 dye colors, and a save / load round trip of the item) and GitHub Actions CI on
  PHP 8.4 / 8.5.
