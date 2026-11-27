<!-- PROJECT BADGES -->
<div align="center">

[![Packagist][packagist-badge]][packagist-url]
[![CI][ci-badge]][ci-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>skin-factory</h3>
  <p align="center">
    Create and cache Bedrock <code>SkinData</code> from PNG images and geometry data.

[Packagist][packagist-url] · [Changelog](CHANGELOG.md) · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>

```php
$factory = SkinFactory::getInstance();
$factory->registerImageFromFile("grave", $dataFolder . "grave.png");
$factory->registerGeometryFromFile("grave", $dataFolder . "grave.geo.json");
$skinData = $factory->get("grave");
```

-----

## 🌟 Why skin-factory?

A skin of a custom entity needs a skin image, geometry data and a resource patch that names the geometry.
This library keeps them by key, builds the `SkinData` once and hands out copies.

- **Built on png-converter** : register PNG files directly
- **Geometry name detection** : the geometry identifier is read from both the legacy (`< 1.12.0`) and the modern geometry format
- **Cached** : the `SkinData` of an image / geometry pair is built once, and the cache is dropped when either is re-registered
- **Tested** : on PHP 8.4 / 8.5

-----

## 📦 Installation

```sh
composer require presentkim/skin-factory
```

| Requirement | Version                                                           |
|-------------|-------------------------------------------------------------------|
| Server      | [axolotl-pm/PocketMine-MP][axolotl-url] (fork of PocketMine-MP 5) |
| PHP         | **8.4** or newer, with `ext-gd`                                   |

> The Poggit virion for PocketMine-MP API 3 is kept on the
> [`legacy/pmmp-5.44`][legacy-url] branch (no longer maintained).

-----

## 🚀 Quick start

```php
use kim\present\factory\skin\SkinFactory;

$factory = SkinFactory::getInstance(); // or `new SkinFactory()` for a private instance

// register by key
$factory->registerImageFromFile("grave", $plugin->getDataFolder() . "grave.png");
$factory->registerGeometryFromFile("grave", $plugin->getDataFolder() . "grave.geo.json");

// SkinData of the image and geometry registered with the same key (a copy of the cached one)
$skinData = $factory->get("grave");

// combine another geometry with the image
$skinData = $factory->get("grave", "other_geometry");
```

-----

## 📖 API reference

| Method                                                      | Description                                                         |
|-------------------------------------------------------------|---------------------------------------------------------------------|
| `registerImage(string $key, SkinImage $image)`              | Register a skin image                                               |
| `registerImageFromFile(string $key, string $filepath)`      | Register a PNG file (throws `RuntimeException` if unreadable)       |
| `getImage(string $key) : ?SkinImage`                        | The registered skin image                                           |
| `registerGeometry(string $key, string $json)`               | Register geometry data (JSON)                                       |
| `registerGeometryFromFile(string $key, string $filepath)`   | Register a geometry file (throws `RuntimeException` if unreadable)  |
| `getGeometry(string $key) : ?string`                        | The registered geometry data                                        |
| `get(string $imageKey, ?string $geometryKey = null) : ?SkinData` | Build the skin data, `null` if the image or geometry is not registered; throws `InvalidSkinException` for invalid geometry data |
| `SkinFactory::getGeometryNameFromData(array $data) : string`| The geometry identifier of decoded geometry data                    |

-----

## 🧪 Development

```sh
composer install --ignore-platform-req='ext-*'
composer test
```

-----

## 📄 License

Distributed under the **LGPL-3.0** License. See [LICENSE][license-url] for more information.


[packagist-badge]][packagist-url]
[![CI][ci-badge]][ci-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>skin-factory</h3>
  <p align="center">
    Convert PNG files and GD images to Bedrock <code>SkinImage</code>, and back.

[Packagist][packagist-url] · [Changelog](CHANGELOG.md) · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>

```php
$skinImage = PngConverter::toSkinImageFromFile("skin.png");
```

-----

## 🌟 Why skin-factory?

Skins travel as raw RGBA bytes (`SkinImage`), while artists work with PNG files.
This library does the pixel conversion, including the alpha channel, which GD and Bedrock store differently.

- **Both directions** : PNG file / GD image to `SkinImage`, `SkinImage` / `SkinData` to a GD image
- **Correct alpha** : GD alpha `0..127` (0 is opaque) is mapped to `0..255`, so an opaque pixel is `255`, not `254`
- **Palette PNGs** : read through the palette instead of treating the index as a color
- **Tested** : on PHP 8.4 / 8.5

-----

## 📦 Installation

```sh
composer require presentkim/skin-factory
```

| Requirement | Version                                                           |
|-------------|-------------------------------------------------------------------|
| Server      | [axolotl-pm/PocketMine-MP][axolotl-url] (fork of PocketMine-MP 5) |
| PHP         | **8.4** or newer, with `ext-gd`                                   |

> The Poggit virion for PocketMine-MP API 4 is kept on the
> [`legacy/pmmp-5.44`][legacy-url] branch (no longer maintained).

-----

## 🚀 Quick start

```php
use kim\present\converter\png\PngConverter;

// PNG file -> SkinImage (throws RuntimeException when the file cannot be read)
$skinImage = PngConverter::toSkinImageFromFile($plugin->getDataFolder() . "skin.png");

// GD image -> SkinImage
$skinImage = PngConverter::toSkinImage($gdImage);

// SkinImage / SkinData -> GD image, e.g. to save it as a PNG file
$gdImage = PngConverter::toPng($skinImage);
$gdImage = PngConverter::toPngFromSkinData($skinData);
imagepng($gdImage, "skin.png");
```

-----

## 📖 API reference

| Method                                           | Description                                 |
|--------------------------------------------------|---------------------------------------------|
| `toSkinImage(GdImage $image) : SkinImage`        | Convert a GD image (it is not destroyed)    |
| `toSkinImageFromFile(string $filepath) : SkinImage` | Read a PNG file                          |
| `toPng(SkinImage $skinImage) : GdImage`          | Convert to a true color GD image with alpha |
| `toPngFromSkinData(SkinData $skinData) : GdImage`| Convert the skin image of a `SkinData`      |

-----

## 🧪 Development

```sh
composer install --ignore-platform-req='ext-*'
composer test
```

-----

## 📄 License

Distributed under the **MIT** License. See [LICENSE][license-url] for more information.


[packagist-badge]: https://img.shields.io/packagist/v/presentkim/skin-factory.svg?style=for-the-badge

[packagist-url]: https://packagist.org/packages/presentkim/skin-factory

[ci-badge]: https://img.shields.io/github/actions/workflow/status/presentkim-pm/skin-factory/ci.yml?branch=main&style=for-the-badge

[ci-url]: https://github.com/presentkim-pm/skin-factory/actions/workflows/ci.yml

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/skin-factory.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/skin-factory.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/skin-factory/stargazers

[issues-url]: https://github.com/presentkim-pm/skin-factory/issues

[license-url]: https://github.com/presentkim-pm/skin-factory/blob/main/LICENSE

[legacy-url]: https://github.com/presentkim-pm/skin-factory/tree/legacy/pmmp-5.44

[axolotl-url]: https://github.com/axolotl-pm/PocketMine-MP
