<?php

declare(strict_types=1);

namespace kim\present\factory\banner\tests;

use kim\present\factory\banner\BannerFactory;
use kim\present\factory\banner\data\BannerColorSet;
use kim\present\factory\banner\data\BannerPattern;
use kim\present\factory\banner\DefaultPatternIds;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\block\utils\BannerPatternType;
use pocketmine\block\utils\DyeColor;
use pocketmine\data\bedrock\BannerPatternTypeIdMap;
use pocketmine\item\Banner;
use pocketmine\world\format\io\GlobalItemDataHandlers;

final class BannerFactoryTest extends TestCase{

    /** @return array<string, array{string, list<string>}> */
    public static function defaultBanners() : array{
        $data = [];
        foreach(DefaultPatternIds::DEFAULTS_DATA_MAP as $name => $hashes){
            $data[$name] = [$name, $hashes];
        }
        return $data;
    }

    /** @param list<string> $hashes */
    #[DataProvider('defaultBanners')]
    public function testEveryDefaultPatternResolvesToAnExistingBedrockPattern(string $name, array $hashes) : void{
        $factory = BannerFactory::getInstance();
        $patterns = $factory->getBanner($name);
        self::assertNotNull($patterns);
        self::assertCount(count($hashes), $patterns);
        foreach($patterns as $i => $pattern){
            self::assertSame($hashes[$i], $pattern->toHash());
        }
    }

    public function testEveryPatternIdUsedByTheDefaultsIsKnownToTheServer() : void{
        $idMap = BannerPatternTypeIdMap::getInstance();
        $used = [];
        foreach(DefaultPatternIds::DEFAULTS_DATA_MAP as $hashes){
            foreach($hashes as $hash){
                self::assertSame(1, preg_match('/^([a-z]+)\d+$/', $hash, $m), $hash);
                $used[$m[1]] = true;
            }
        }
        foreach(array_keys($used) as $id){
            self::assertInstanceOf(BannerPatternType::class, $idMap->fromId($id), "unknown pattern id $id");
        }
    }

    public function testNamedConstantListsAreRegistered() : void{
        $factory = BannerFactory::getInstance();
        foreach([...DefaultPatternIds::PATTERN_NUM_LIST, ...DefaultPatternIds::PATTERN_ARROW_LIST,
                    DefaultPatternIds::PATTERN_EMPTY, DefaultPatternIds::PATTERN_FOX, DefaultPatternIds::PATTERN_DUCK,
                    DefaultPatternIds::PATTERN_GRADATION_BRICKS, DefaultPatternIds::PATTERN_GRADATION_PVP] as $name){
            self::assertNotNull($factory->getBanner($name), $name);
        }
    }

    public function testBannerItemHasBaseColorAndLayerColors() : void{
        $set = new BannerColorSet(DyeColor::RED(), DyeColor::WHITE());
        $banner = BannerFactory::getInstance()->getBannerItem(DefaultPatternIds::PATTERN_NUM_7, $set);
        self::assertInstanceOf(Banner::class, $banner);
        self::assertSame(DyeColor::RED, $banner->getColor());

        $layers = $banner->getPatterns();
        self::assertCount(3, $layers);
        self::assertSame(BannerPatternType::STRIPE_DOWNLEFT, $layers[0]->getType());
        self::assertSame(DyeColor::WHITE, $layers[0]->getColor());
        self::assertSame(BannerPatternType::STRIPE_TOP, $layers[1]->getType());
        self::assertSame(DyeColor::WHITE, $layers[1]->getColor());
        self::assertSame(BannerPatternType::BORDER, $layers[2]->getType());
        self::assertSame(DyeColor::RED, $layers[2]->getColor(), "layer 0 uses the base color");
    }

    public function testBannerItemSurvivesSaveAndLoad() : void{
        $set = new BannerColorSet(DyeColor::RED(), DyeColor::WHITE(), DyeColor::LIGHT_BLUE());
        $banner = BannerFactory::getInstance()->getBannerItem(DefaultPatternIds::PATTERN_ARROW_R, $set);

        $data = GlobalItemDataHandlers::getSerializer()->serializeStack($banner, null);
        $loaded = GlobalItemDataHandlers::getDeserializer()->deserializeStack($data);

        self::assertInstanceOf(Banner::class, $loaded);
        self::assertSame(DyeColor::RED, $loaded->getColor());
        self::assertCount(count($banner->getPatterns()), $loaded->getPatterns());
        foreach($banner->getPatterns() as $i => $layer){
            self::assertSame($layer->getType(), $loaded->getPatterns()[$i]->getType());
            self::assertSame($layer->getColor(), $loaded->getPatterns()[$i]->getColor());
        }
    }

    public function testMissingExtraColorFallsBackToTheBaseColor() : void{
        $banner = BannerFactory::getInstance()->getBannerItem(DefaultPatternIds::PATTERN_NUM_7, new BannerColorSet(DyeColor::BLUE()));
        foreach($banner->getPatterns() as $layer){
            self::assertSame(DyeColor::BLUE, $layer->getColor());
        }
    }

    public function testUnknownBannerReturnsNull() : void{
        self::assertNull(BannerFactory::getInstance()->getBannerItem("does_not_exist", new BannerColorSet(DyeColor::RED())));
        self::assertNull(BannerFactory::getInstance()->getBanner("does_not_exist"));
    }

    public function testEmptyBannerHasNoPatterns() : void{
        $banner = BannerFactory::getInstance()->getBannerItem(DefaultPatternIds::PATTERN_EMPTY, new BannerColorSet(DyeColor::GREEN()));
        self::assertSame([], $banner->getPatterns());
        self::assertSame(DyeColor::GREEN, $banner->getColor());
    }

    public function testCachedItemsAreIndependentClones() : void{
        $factory = BannerFactory::getInstance();
        $set = new BannerColorSet(DyeColor::RED(), DyeColor::WHITE());
        $a = $factory->getBannerItem(DefaultPatternIds::PATTERN_FOX, $set);
        $a->setCount(5);
        $a->setPatterns([]);
        $a->setColor(DyeColor::BLACK());

        $b = $factory->getBannerItem(DefaultPatternIds::PATTERN_FOX, $set);
        self::assertNotSame($a, $b);
        self::assertSame(1, $b->getCount());
        self::assertSame(DyeColor::RED, $b->getColor());
        self::assertNotSame([], $b->getPatterns());
    }

    public function testRegisteringAgainReplacesPatternsAndDropsCachedItems() : void{
        $factory = BannerFactory::getInstance();
        $name = "test_replace";
        $set = new BannerColorSet(DyeColor::RED(), DyeColor::WHITE());
        $factory->registerBanner($name, [BannerPattern::fromHash("ts1")]);
        self::assertCount(1, $factory->getBannerItem($name, $set)->getPatterns());

        $factory->registerBanner($name, [BannerPattern::fromHash("ts1"), BannerPattern::fromHash("bs1")]);
        self::assertCount(2, $factory->getBannerItem($name, $set)->getPatterns());
    }

    public function testSimilarBannerNamesDoNotShareCache() : void{
        $factory = BannerFactory::getInstance();
        $set = new BannerColorSet(DyeColor::RED(), DyeColor::WHITE());
        $factory->registerBanner("test_a", [BannerPattern::fromHash("ts1")]);
        $factory->registerBanner("test_a:0", [BannerPattern::fromHash("bs1")]);
        $factory->getBannerItem("test_a", $set);
        $item = $factory->getBannerItem("test_a:0", $set);
        self::assertSame(BannerPatternType::STRIPE_BOTTOM, $item->getPatterns()[0]->getType());
    }

    public function testPatternHashRoundTrip() : void{
        foreach(BannerPatternType::cases() as $type){
            $pattern = new BannerPattern($type, 2);
            $copy = BannerPattern::fromHash($pattern->toHash());
            self::assertSame($type, $copy->type);
            self::assertSame(2, $copy->layer);
        }
    }

    /** @return array<string, array{string}> */
    public static function invalidPatternHashes() : array{
        return ["empty" => [""], "no layer" => ["ls"], "no id" => ["1"], "unknown id" => ["zzz1"], "garbage" => ["LS 1"], "trailing" => ["ls1x"]];
    }

    #[DataProvider('invalidPatternHashes')]
    public function testInvalidPatternHashThrowsRuntimeException(string $hash) : void{
        $this->expectException(\RuntimeException::class);
        BannerPattern::fromHash($hash);
    }

    public function testColorSetHashRoundTripsEveryDyeColor() : void{
        foreach(DyeColor::cases() as $a){
            foreach(DyeColor::cases() as $b){
                $set = new BannerColorSet($a, $b, DyeColor::BLACK);
                $hash = $set->hash();
                self::assertSame(3, strlen($hash), "one character per color");
                self::assertSame([$a, $b, DyeColor::BLACK], BannerColorSet::fromHash($hash)->colors);
            }
        }
    }

    public function testColorSetHashesAreUnique() : void{
        $seen = [];
        foreach(DyeColor::cases() as $a){
            foreach(DyeColor::cases() as $b){
                $hash = (new BannerColorSet($a, $b))->hash();
                self::assertArrayNotHasKey($hash, $seen);
                $seen[$hash] = true;
            }
        }
    }

    /** @return array<string, array{string}> */
    public static function invalidColorHashes() : array{
        return ["empty" => [""], "non hex" => ["xyz"], "upper" => ["A"], "space" => ["1 2"], "dash" => ["-1"]];
    }

    #[DataProvider('invalidColorHashes')]
    public function testInvalidColorSetHashThrows(string $hash) : void{
        $this->expectException(\InvalidArgumentException::class);
        BannerColorSet::fromHash($hash);
    }
}
