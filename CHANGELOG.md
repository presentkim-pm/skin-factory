# Changelog

## 2.0.0 (2026-11-27)

The Poggit virion version for PocketMine-MP API 3 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/skin-factory/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) and **PHP 8.4+**, and requires `ext-gd`.
- Distributed with Composer: the Poggit virion files (`.poggit.yml`, `virion.yml`) are removed.
- Depends on `presentkim/png-converter` `^2.0`; the `singleton-trait` virion is replaced by `pocketmine\utils\SingletonTrait`.
  `SkinFactory::getInstance()` now creates the instance on first use (the `onLoad()` method is removed).
- Skins are the protocol's `SkinData` / `SkinImage` (`pocketmine\network\mcpe\protocol\types\skin`).
- `registerImageFromFile()` and `registerGeometryFromFile()` throw a `RuntimeException` for an unreadable file.
- `get()` throws `InvalidSkinException` for geometry data that is not valid JSON, or that has no geometry identifier.

### 🐛 Fixes
- Re-registering an image or a geometry dropped only the first cached skin data that used it; all of them are dropped now.
- The geometry name of a legacy geometry file (`format_version` below `1.12.0`) was read as `format_version`
  when that key came first.
- A skin image or geometry key that is an empty string was treated as missing.

### 🧪 Tests
- PHPUnit tests and GitHub Actions CI on PHP 8.4 / 8.5.
