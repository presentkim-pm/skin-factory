<?php

/*
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */

declare(strict_types=1);

namespace kim\present\factory\skin;

use kim\present\converter\png\PngConverter;
use pocketmine\entity\InvalidSkinException;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\VersionString;
use function file_get_contents;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function key;
use function reset;
use const JSON_THROW_ON_ERROR;

/**
 * Creates {@link SkinData} from registered skin images and geometry data, and caches the result.
 * Use {@link SkinFactory::getInstance()} for a shared instance, or create your own with `new SkinFactory()`.
 */
class SkinFactory{
    use SingletonTrait;

    /** @var array<string, SkinImage> key => skin image */
    private array $skinImages = [];

    /** @var array<string, string> key => geometry data */
    private array $geometryDatas = [];

    /** @var array<string, array<string, SkinData>> skin image key => geometry key => cached skin data */
    private array $cachedSkinData = [];

    public function registerImage(string $key, SkinImage $skinImage) : void{
        $this->skinImages[$key] = $skinImage;

        //Remove cached skin data
        unset($this->cachedSkinData[$key]);
    }

    /** @throws \RuntimeException if the file is not a readable PNG */
    public function registerImageFromFile(string $key, string $filepath) : void{
        $this->registerImage($key, PngConverter::toSkinImageFromFile($filepath));
    }

    public function getImage(string $key) : ?SkinImage{
        return $this->skinImages[$key] ?? null;
    }

    public function registerGeometry(string $key, string $geometryData) : void{
        $this->geometryDatas[$key] = $geometryData;

        //Remove cached skin data
        foreach($this->cachedSkinData as $imageKey => $_){
            unset($this->cachedSkinData[$imageKey][$key]);
        }
    }

    /** @throws \RuntimeException if the file cannot be read */
    public function registerGeometryFromFile(string $key, string $filepath) : void{
        $geometryData = @file_get_contents($filepath);
        if($geometryData === false){
            throw new \RuntimeException("Failed to read $filepath");
        }
        $this->registerGeometry($key, $geometryData);
    }

    public function getGeometry(string $key) : ?string{
        return $this->geometryDatas[$key] ?? null;
    }

    /**
     * Returns the skin data for the registered skin image and geometry data (cached, a copy is returned).
     * When $geometryDataKey is omitted, the geometry data registered with the same key as the image is used.
     * Returns null when the image or the geometry data is not registered.
     *
     * @throws InvalidSkinException if the geometry data is invalid
     */
    public function get(string $skinImageKey, ?string $geometryDataKey = null) : ?SkinData{
        $skinImage = $this->skinImages[$skinImageKey] ?? null;
        if($skinImage === null){
            return null;
        }

        $geometryDataKey ??= $skinImageKey;
        $geometryData = $this->geometryDatas[$geometryDataKey] ?? null;
        if($geometryData === null){
            return null;
        }

        $skinData = $this->cachedSkinData[$skinImageKey][$geometryDataKey] ?? null;
        if($skinData === null){
            try{
                $decoded = json_decode($geometryData, true, 512, JSON_THROW_ON_ERROR);
            }catch(\JsonException $e){
                throw new InvalidSkinException("Invalid geometry data (" . $e->getMessage() . ")", 0, $e);
            }
            if(!is_array($decoded)){
                throw new InvalidSkinException("Invalid geometry data (not a JSON object)");
            }
            $resourcePatch = json_encode(["geometry" => ["default" => self::getGeometryNameFromData($decoded)]], JSON_THROW_ON_ERROR);
            $skinData = $this->cachedSkinData[$skinImageKey][$geometryDataKey] = new SkinData($skinImageKey, $resourcePatch, $skinImage, [], null, $geometryData);
        }
        return clone $skinData;
    }

    /**
     * Returns the geometry identifier of decoded geometry data.
     *
     * @param array<array-key, mixed> $data
     *
     * @throws InvalidSkinException
     */
    public static function getGeometryNameFromData(array $data) : string{
        $formatVersion = $data["format_version"] ?? null;
        if($formatVersion === null){
            $key = key($data);
            return $key !== null ? (string) $key : "undefined";
        }
        unset($data["format_version"]);

        try{
            $version = new VersionString((string) $formatVersion);
        }catch(\InvalidArgumentException $e){
            throw new InvalidSkinException("Invalid geometry data (format_version: $formatVersion)", 0, $e);
        }

        if($version->getNumber() < (new VersionString("1.12.0"))->getNumber()){
            //The geometry name is the key of the geometry
            reset($data);
            $key = key($data);
            if($key === null){
                throw new InvalidSkinException("Invalid geometry data (no geometry)");
            }
            return (string) $key;
        }

        $identifier = $data["minecraft:geometry"][0]["description"]["identifier"] ?? null;
        if(!is_string($identifier)){
            throw new InvalidSkinException("Invalid geometry data (no geometry identifier, format_version: $formatVersion)");
        }
        return $identifier;
    }
}
