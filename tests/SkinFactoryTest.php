<?php

declare(strict_types=1);

namespace kim\present\factory\skin\tests;

use kim\present\factory\skin\SkinFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\entity\InvalidSkinException;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use function file_put_contents;
use function imagecolorallocate;
use function imagecreatetruecolor;
use function imagefill;
use function imagepng;
use function json_decode;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class SkinFactoryTest extends TestCase{
    private const MODERN = '{"format_version":"1.12.0","minecraft:geometry":[{"description":{"identifier":"geometry.modern"},"bones":[]}]}';
    private const LEGACY = '{"format_version":"1.8.0","geometry.legacy":{"bones":[]}}';

    private static function image() : SkinImage{
        return new SkinImage(64, 64, str_repeat("\xff", 64 * 64 * 4));
    }

    /** @return iterable<string, array{string, string}> */
    public static function geometryNameProvider() : iterable{
        yield "modern format" => [self::MODERN, "geometry.modern"];
        yield "legacy format" => [self::LEGACY, "geometry.legacy"];
        yield "legacy format, geometry first" => ['{"geometry.first":{},"format_version":"1.8.0"}', "geometry.first"];
        yield "no format version" => ['{"geometry.humanoid":{}}', "geometry.humanoid"];
        yield "empty without format version" => ['{}', "undefined"];
        yield "1.21 format" => ['{"format_version":"1.21.0","minecraft:geometry":[{"description":{"identifier":"geometry.new"}}]}', "geometry.new"];
    }

    #[DataProvider('geometryNameProvider')]
    public function testGeometryName(string $json, string $expected) : void{
        self::assertSame($expected, SkinFactory::getGeometryNameFromData(json_decode($json, true)));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidGeometryProvider() : iterable{
        yield "bad format version" => ['{"format_version":"abc"}'];
        yield "legacy without geometry" => ['{"format_version":"1.8.0"}'];
        yield "modern without identifier" => ['{"format_version":"1.12.0","minecraft:geometry":[]}'];
    }

    #[DataProvider('invalidGeometryProvider')]
    public function testInvalidGeometry(string $json) : void{
        $this->expectException(InvalidSkinException::class);
        SkinFactory::getGeometryNameFromData(json_decode($json, true));
    }

    public function testGetReturnsNullWhenNotRegistered() : void{
        $factory = new SkinFactory();
        self::assertNull($factory->get("steve"));

        $factory->registerImage("steve", self::image());
        self::assertNull($factory->get("steve"), "geometry is missing");
        self::assertNull($factory->get("steve", "other"));

        $factory->registerGeometry("steve", self::MODERN);
        self::assertNotNull($factory->get("steve"));
        self::assertNull((new SkinFactory())->get("steve"));
    }

    public function testGetBuildsSkinData() : void{
        $factory = new SkinFactory();
        $image = self::image();
        $factory->registerImage("steve", $image);
        $factory->registerGeometry("steve", self::MODERN);
        $factory->registerGeometry("legacy", self::LEGACY);

        $skin = $factory->get("steve");
        self::assertNotNull($skin);
        self::assertSame("steve", $skin->getSkinId());
        self::assertSame($image, $skin->getSkinImage());
        self::assertSame(self::MODERN, $skin->getGeometryDataJson());
        self::assertSame(["geometry" => ["default" => "geometry.modern"]], json_decode($skin->getResourcePatch(), true));

        $other = $factory->get("steve", "legacy");
        self::assertNotNull($other);
        self::assertSame(["geometry" => ["default" => "geometry.legacy"]], json_decode($other->getResourcePatch(), true));
    }

    public function testGetThrowsForBrokenGeometryJson() : void{
        $factory = new SkinFactory();
        $factory->registerImage("steve", self::image());
        $factory->registerGeometry("steve", "{not json");

        $this->expectException(InvalidSkinException::class);
        $factory->get("steve");
    }

    public function testCacheIsInvalidatedByRegistering() : void{
        $factory = new SkinFactory();
        $factory->registerImage("a", self::image());
        $factory->registerImage("b", self::image());
        $factory->registerGeometry("a", self::MODERN);
        $factory->registerGeometry("b", self::MODERN);

        $first = $factory->get("a");
        $second = $factory->get("a");
        self::assertNotSame($first, $second, "a copy is returned");
        self::assertSame($first->getFullSkinId(), $second->getFullSkinId(), "but it is cached");

        // every cached entry that uses the geometry is dropped, not only the first
        $factory->get("a", "b");
        $factory->get("b", "b");
        $cached = [$factory->get("a")->getFullSkinId(), $factory->get("a", "b")->getFullSkinId(), $factory->get("b", "b")->getFullSkinId()];
        $factory->registerGeometry("b", self::LEGACY);
        self::assertSame($cached[0], $factory->get("a")->getFullSkinId());
        self::assertNotSame($cached[1], $factory->get("a", "b")->getFullSkinId());
        self::assertNotSame($cached[2], $factory->get("b", "b")->getFullSkinId());

        // replacing the image drops the cache of that image
        $factory->registerImage("a", self::image());
        self::assertNotSame($cached[0], $factory->get("a")->getFullSkinId());
    }

    public function testRegisterFromFile() : void{
        $png = tempnam(sys_get_temp_dir(), "skin");
        $json = tempnam(sys_get_temp_dir(), "geo");
        try{
            $gd = imagecreatetruecolor(64, 64);
            imagefill($gd, 0, 0, imagecolorallocate($gd, 10, 20, 30));
            imagepng($gd, $png);
            file_put_contents($json, self::MODERN);

            $factory = new SkinFactory();
            $factory->registerImageFromFile("file", $png);
            $factory->registerGeometryFromFile("file", $json);

            self::assertSame(64 * 64 * 4, strlen($factory->getImage("file")->getData()));
            self::assertSame(self::MODERN, $factory->getGeometry("file"));
            self::assertNotNull($factory->get("file"));
        }finally{
            @unlink($png);
            @unlink($json);
        }
    }

    public function testRegisterFromMissingFileThrows() : void{
        $factory = new SkinFactory();
        try{
            $factory->registerImageFromFile("x", "/nonexistent/skin.png");
            self::fail("expected exception");
        }catch(\RuntimeException){
        }
        $this->expectException(\RuntimeException::class);
        $factory->registerGeometryFromFile("x", "/nonexistent/geometry.json");
    }

    public function testSingleton() : void{
        SkinFactory::reset();
        self::assertSame(SkinFactory::getInstance(), SkinFactory::getInstance());
        SkinFactory::reset();
    }
}
