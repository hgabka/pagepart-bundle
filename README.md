# hgabka/pagepart-bundle

Oldalrész- (pagepart) alapú tartalomszerkesztés: egy oldal tartalma előre definiált típusú, tetszőlegesen sorrendezhető blokkokból áll (szöveg, fejléc, kép, link, nyers HTML, …), amelyeket a szerkesztők az admin felületen adhatnak hozzá. Az oldalsablonok (page template) sorokra/régiókra osztják az oldalt, és minden régióhoz külön lehet megadni, milyen oldalrészek vehetők fel. A Kunstmaan PagePartBundle koncepcióján alapul; a [`hgabka/node-bundle`](https://github.com/hgabka/node-bundle) oldalaihoz készült, de bármely entitáshoz használható, ami megvalósítja a `HasPagePartsInterface`-t.

Régebbi, angol nyelvű leírás: [src/Resources/doc/PagePartBundle.md](src/Resources/doc/PagePartBundle.md).

## Telepítés

```bash
composer require hgabka/pagepart-bundle
```

```php
// config/bundles.php
Hgabka\PagePartBundle\HgabkaPagePartBundle::class => ['all' => true],
```

```yaml
# config/routes.yaml
hgabka_pagepart:
    resource: '@HgabkaPagePartBundle/Resources/config/routing.yaml'
```

Függőség: `hgabka/utils-bundle`. Táblák: `hg_page_part_page_part_refs`, `hg_page_part_page_template_configuration` + az egyes oldalrész-típusok táblái (migrációval hozd létre).

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/utils-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/acl-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/security-acl.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/pagepart-bundle.git"}
]
```

## Konfiguráció

```yaml
# config/packages/hgabka_page_part.yaml
hgabka_page_part:
    extended_pagepart_chooser: false   # bővített oldalrész-választó az adminban
    pageparts: []                      # opcionális: inline preset-ek (ugyanaz, mint a config/pageparts/*.yaml)
    pagetemplates: []                  # opcionális: inline sablon-preset-ek
```

### Oldalrész-konfigurációk (`config/pageparts/<név>.yaml`)

Egy *context* (pl. `main`, `banners`, `footer`) beállítása: mely típusok vehetők fel.

```yaml
# config/pageparts/main.yaml
name: Main
context: main
config: { viewCss: '/css/admin/cms/content.css', editorCss: '/css/admin/cms/content_edit.css' }
types:
    - { name: Szöveg,  class: Hgabka\PagePartBundle\Entity\TextPagePart }
    - { name: Fejléc,  class: Hgabka\PagePartBundle\Entity\HeaderPagePart }
    - { name: Kép,     class: Hgabka\PagePartBundle\Entity\ImagePagePart }
    - { name: Videó,   class: App\Entity\PageParts\VideoPagePart, pagelimit: 1 }
# további kulcsok: extends (másik konfig kiterjesztése), widget_template, types[].preview, types[].description (tooltip a pagepart-választó modálban, fordítható kulcs is lehet), types[].pagelimit
```

A konfigurációt a projekt `config/pageparts/` mappájából, vagy `Bundle:név` hivatkozással bundle `Resources/config/pageparts/` mappájából tölti be a `PagePartConfigurationParser`.

### Oldalsablonok (`config/pagetemplates/<név>.yaml`)

```yaml
# config/pagetemplates/contentpage.yaml
name: "Content page"
rows:
    - regions:
        - { name: "main", span: 12 }
template: "Pages\\ContentPage\\pagetemplate.html.twig"
```

A sorok és régiók (`PageTemplate\Row`, `Region`, `span` a 12 oszlopos rácsban) az adminban a sablon szerint jelennek meg, a `template` Twig fájl pedig a front-end megjelenítést adja.

## Használat

### Az oldal-entitás

```php
class ContentPage extends AbstractPage implements HasPageTemplateInterface
{
    public function getPagePartAdminConfigurations(): array
    {
        return ['main'];            // config/pageparts/main.yaml
    }

    public function getPageTemplates(): array
    {
        return ['contentpage'];     // config/pagetemplates/contentpage.yaml
    }
}
```

- `HasPagePartsInterface` – `getId()`, `getPagePartAdminConfigurations()` (konfig-nevek vagy `PagePartAdminConfiguratorInterface` példányok)
- `HasPageTemplateInterface` – ezen felül `getPageTemplates()`

Az entitás és az oldalrész között a `PagePartRef` (`page_id`, `page_entityname`, `context`, `sequencenumber`, `page_part_id`, `page_part_entityname`) rekord teremt kapcsolatot, a sablon-választást a `PageTemplateConfiguration` tárolja.

### Megjelenítés Twigben

```twig
{{ render_pagetemplate(page) }}           {# a kiválasztott oldalsablon #}
{{ render_pageparts(page, 'main') }}      {# egy context oldalrészei sorrendben #}
{{ getpageparts(page, 'main') }}          {# a nyers oldalrész-entitások #}
```

További függvények: `getpagetemplate`, `render_pagetemplate_configuration`, `pagepartadmin_widget` (admin).

### Időzített megjelenés

Minden oldalrészhez (a `PagePartRef`-en) megadható egy megjelenési időszak: `visible_from` (inkluzív) és `visible_until` (exkluzív), bármelyik üresen hagyható. Az admin oldalrész-kártyáján az óra ikon nyitja a szerkesztőt; az érték az **oldal mentésekor** lép életbe.

- A `render_pageparts` / `getpageparts` Twig-függvények és a headless API csak az éppen látható oldalrészeket adják. Az előnézet (`preview` kérésattribútum vagy az API `preview` tokenje) mindent mutat.
- Kódból: `PagePartRefRepository::getPageParts($page, $context, onlyVisible: true)`, `getVisiblePagePartRefs()`, `getNextVisibilityChange()`. Az oldal másolása / verziómentés átviszi az időzítést.
- A http-cache-bundle-lel: a következő változásig hátralévő időt a `PagePartVisibilityResolver` a `_http_cache_max_age_cap` kérésattribútumba írja, és a `CacheHeaderListener` ennél tovább nem engedi tárolni az oldalt (ehhez a `MAX_AGE_CAP` támogatással kiadott http-cache-bundle kell; nélküle a kérésattribútum hatástalan).
- Adatbázis: két nullable oszlop a `hg_page_part_page_part_refs` táblán (`visible_from`, `visible_until`), projektenként migráció kell hozzá.

### Saját oldalrész-típus

```php
use Hgabka\PagePartBundle\Entity\AbstractPagePart;

#[ORM\Entity]
#[ORM\Table(name: 'app_video_page_parts')]
class VideoPagePart extends AbstractPagePart
{
    #[ORM\Column(type: 'string')]
    private ?string $url = null;

    public function getDefaultView(): string      { return 'PageParts/VideoPagePart/view.html.twig'; }
    public function getAdminView(): string        { return 'PageParts/VideoPagePart/admin-view.html.twig'; }
    public function getDefaultAdminType(): string { return VideoPagePartAdminType::class; }
}
```

(`PagePartInterface`: `getDefaultView`, `getAdminView`, `getView(?HasPagePartsInterface $page)`, `getDefaultAdminType`.) Az admin űrlap `AbstractPagePartAdminType`-ból származzon.

### Beépített oldalrészek

| Entitás | Tartalom |
|---|---|
| `TextPagePart` | szöveg (WYSIWYG) |
| `HeaderPagePart` | fejléc (szint + szöveg) |
| `ImagePagePart` | kép a `media-bundle`-ből, alt szöveg, link |
| `LinkPagePart` | link (URL, szöveg, új ablak) |
| `LinePagePart` | vízszintes vonal |
| `RawHTMLPagePart` | nyers HTML |
| `TocPagePart` | tartalomjegyzék |
| `ToTopPagePart` | „oldal tetejére” link |

### Kód alapú létrehozás

A `Helper\Services\PagePartCreatorService` (`addPagePartToPage()`, `addPagePartsToPage()`) oldalrészek programozott felvételére szolgál (pl. fixture-ökben, importokban).

## Új pagepart készítése: `make:hgabka:pagepart`

Ha a projektben van `symfony/maker-bundle` (fejlesztői függőség), a bundle egy makert ad egy új pagepart váz elkészítéséhez, a kézi másolgatás helyett:

```bash
bin/console make:hgabka:pagepart Hero
```

A név a „PagePart” nélkül értendő (`Hero`, `ProjectHero`; a `hero` és a `HeroPagePart` is jó). A parancs, mint a `make:entity`, egyenként kérdezi a mezőket (név, típus, kötelező-e, fordítandó-e), vagy megadhatók az `--field` kapcsolóval, ilyenkor nem kérdez:

```bash
bin/console make:hgabka:pagepart ProjectHero \
    --field=heading:string:required:translate --field=body:wysiwyg:translate \
    --field=image:media --field=link:url --field=featured:boolean \
    --config=config/pageparts/main.yml --title="Projekt fejléc" --api
```

A mező: `név:típus[:required][:translate]`. Típusok: `string`, `text`, `wysiwyg`, `integer`, `boolean`, `decimal`, `datetime`, `url` (`URLChooserType`), `media` (`Media` kapcsolat, `MediaType`). A `translate` az auto-translation `#[Translate]` attribútumát teszi a szöveges mezőre. Alapból minden mező opcionális.

Létrehozza:

- `src/Entity/PageParts/<Név>PagePart.php`: attribútum-mapping, getter/setter, `getDefaultView()`, `getDefaultAdminType()`. A tábla neve `app_page_part_<név>_page_parts` (a `--table-prefix` állítja),
- `src/Form/PageParts/<Név>PagePartAdminType.php`: a mezők, a címkék kulcsa `pagepart.<név>.<mező>`,
- `templates/PageParts/<Név>/view.html.twig`: a mezők egy `<section>`-ben (csak váz, a kinézet a tiéd),
- `--api`: `src/Api/<Név>PagePartNormalizer.php`, ha van média-mező. A skaláris mezőket a `FallbackPagePartNormalizer` már kiadja, ezért csak a média-mezők (`{url}`) miatt kell normalizer.

A `--config` megadott pagepart-konfigurációba (pl. `config/pageparts/main.yml`) felveszi a típust: egyetlen sort szúr be a `types:` lista végére a fájl stílusában, a többihez nem nyúl. Ha nem találja a listát, kiírja a beteendő sort. Meglévő fájlt soha nem ír felül: ha egy létrehozandó fájl már megvan, hibával megáll, mielőtt bármit írna.

A parancs végén kiírja a teendőket: a migráció (`make:migration`), és a címkék YAML-blokkja a fordításokhoz (ezt nem írja a fordítófájlba, mert egy meglévő YAML szerkesztése elronthatná).

## Események és integráció

- `Event\Events::POST_PERSIST` (`hgabka_pagepart.postPersist`, `PagePartEvent`) – oldalrész mentése után.
- `EventListener\NodeListener` – a node-bundle `AdaptFormEvent`-jére kiegészíti az oldal szerkesztő űrlapját az oldalrész- és oldalsablon-widgetekkel; `EventListener\CloneListener` – az utils-bundle `DeepCloneAndSaveEvent`-jére klónozáskor lemásolja az oldalrészeket is.

## Headless API

A `Hgabka\PagePartBundle\Api\PagePartSerializer` egy oldal oldalrészeit JSON-ba szerializálható tömbökké alakítja
(`serializeAll($page, $locale)` → `['main' => [['type' => 'text', 'id' => 1, ...], ...], ...]`), a pagepart-contextek szerint
csoportosítva; az oldalsablon régiói is benne vannak.

* A `type` alapértelmezetten az osztálynév snake_case alakja a `PagePart` végződés nélkül (`ProjectListPagePart` → `project_list`).
* Az a pagepart, amelynek nincs saját normalizere, a `FallbackPagePartNormalizer`-en keresztül jelenik meg: minden skalár
  `getXxx()` / `isXxx()` / `hasXxx()` érték.
* Saját normalizer a `PagePartNormalizerInterface`-t valósítja meg (autoconfigure, `hgabka_pagepart.normalizer` tag); az első, amelyik
  `supports()`-olja a pagepartot, nyer. A normalizer megkapja az oldalt is, így a listázó pagepartok az oldalból olvashatják az adataikat.
* A `PagePartNormalizeEvent` (`hgabka_pagepart.normalize`) bármelyik eredményt módosíthatja.

## Kép pagepart alt szövege

Az `ImagePagePart` alt mezője csak az adott beillesztésre vonatkozik. Ha üres, a kép a média saját alt szövegét kapja az aktuális nyelven (`hgabka/media-bundle` ^8.17, a média adatlapján adható meg). Egy szöveg így egyszer kell, a pagepart mezője csak akkor, ha ezen a helyen mást kell mondani.

## Tesztek

A bundle tesztjei PHPUnittal futnak. A `require-dev` tartalmazza a szükséges csomagokat, a többi hgabka bundle VCS repóit pedig a `composer.json` `repositories` szekciója adja, így önmagában is telepíthető. A repók nyilvánosak; a `git@github.com:hgabka/...` url-ek SSH kulcsot kérnek (ez elkerüli az anonim GitHub API kérés-limitet). Kulcs nélkül a `repositories` url-jeit `https://github.com/hgabka/...`-ra kell cserélni:

```bash
composer install
vendor/bin/phpunit
```

A PHPUnit verziója a PHP verziótól függ (a 12–13-as ág PHP 8.4-et kér). A tesztek a `PagePartAdmin` oldalrész-sorrendezését és törlését (`tests/PagePartAdmin`), a `PagePartRefRepository`-t (`tests/Repository`), az entitásokat, a konfiguráció-olvasót és a DI kiterjesztést fedik le.

## 8.2.0: `\DateTimeImmutable` (nem visszafelé kompatibilis)

A Doctrine DBAL 4.6 elavultnak jelölte a módosítható `datetime` típust, ezért a mezők `datetime_immutable` típusúak lettek (az SQL oszloptípus ugyanaz, migráció nem kell). Az `Entity\PagePartRef` `getCreated()`/`setCreated()` és `getUpdated()`/`setUpdated()` metódusa `\DateTimeImmutable`-t ad, illetve vár. A `hgabka/utils-bundle` és a `hgabka/media-bundle` minimum verziója `^8.2`.

## 8.3.0: visszatérési típusok (az interfészeken is)

- A korábban típus nélküli metódusok közül 50 natív visszatérési típust kapott (63 → 13 típus nélküli), az interfészeken is. **Aki ezeket az interfészeket implementálja vagy az osztályokat örökli és felülírja, annak a metódusnak kompatibilis visszatérési típust kell adnia.** A hgabka projektekben ilyen implementáció csak a `HasPageTemplateInterface::getPageTemplates()` és a `HasPagePartsInterface::getPagePartAdminConfigurations()` oldal-osztályokban van, ezek mind `: array`-t adnak (48 osztály a portfolio-ban, bap-sf8-ban, autowallis-sf8-ban, tranzit-sf8-ban és sf8scratch-ben).
- Új interfész-típusok: `HasPageTemplateInterface::getPageTemplates(): array`, `HasPagePartsInterface::getPagePartAdminConfigurations(): array`, `PageTemplateConfigurationReaderInterface::getPageTemplates(): array`, `PageTemplateConfigurationParserInterface::parse(): PageTemplateInterface`, `PagePartConfigurationParserInterface::parse(): PagePartAdminConfiguratorInterface`, `PagePartConfigurationReaderInterface::getPagePartAdminConfigurators()` és `getPagePartContexts(): array`.
- Nullable, mert a mögöttes tulajdonság beállításig `null`: `PageTemplateInterface::getName(): ?string`, `getRows(): ?array`, `getTemplate(): ?string`, `PagePartAdminConfiguratorInterface::getPossiblePagePartTypes(): ?array`, `getName(): ?string`, `getContext(): ?string`, `getConfig(): ?array` (a docblock tévesen `string`-et írt), `getWidgetTemplate(): ?string`, ugyanígy `PagePartAdmin::getName(): ?string` és `getConfig(): ?array`.
- `PagePartAdmin::getPage()` mostantól `HasPagePartsInterface`-t ad (a docblock `EntityInterface`-t írt, a tulajdonság viszont `HasPagePartsInterface`).
- A típusok a docblockokból jönnek, de csak ahol a PHPStan (9-es szint, Doctrine-bővítménnyel) nem talált ellentmondást a kóddal.

## 8.4.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.5.

## 8.5.0: natív típusok a visszatérési értékeken, paramétereken, property-ken

- Újabb natív visszatérési típusok (a kódból, PHPStan-nal levezetve), paramétertípusok (a nem felülírt metódusokon) és property-típusok.
- BC: ha egy osztály felülír egy ilyen metódust vagy property-t, a deklarációnak kompatibilisnek kell lennie (a property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.6.

## 8.6.0: paramétertípusok az öröklési családokon

- A bundle-ek belső felülírási családjainak paraméterei egyszerre kaptak natív típust (a tagok docblockjából), néhány metódus visszatérési típusa is (`LayoutVarInterface::getValue(): ?string`, `getI18nPrefix(): string`).
- BC: a felülíró osztályok paraméterei nem lehetnek szűkebbek a szülőnél. Minimum `hgabka/utils-bundle` ^8.7.

## 8.7.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.8.

## 8.8.0: további típusok, hibajavítások

- Docblock- és típusjavítások (`setPageTemplate(Node|string)`).
- BC: lásd a fentieket; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.9.

## 8.8.1

- Hét osztály `readonly class` lett.

## 8.9.4

- A bővített pagepart-választó modál (`extended_pagepart_chooser: true`) a Kunstmaan 7 kinézetét kapta: kereső a fejlécben (a JS a `hgabka/utils-bundle`-ben van), kártyás elrendezés. A „hozzáadás" gomb nem használ `data-toggle`-t (az admin több Bootstrapet is betölt), a modált a szerkesztő JS nyitja.
- A bundle pagepartjai alapértelmezett leírást is kapnak (`hg_pagepart.type_description.*` fordítási kulcsok, az admin nyelve szerint), ha a configban nincs `description`; a configban megadott érték felülírja. Ha nincs leírás, nincs tooltip.
- A bundle pagepartjai alapértelmezett előnézeti képet kapnak (`bundles/hgabkapagepart/images/pageparts/*.svg`), ha a configban nincs `preview`; a configban megadott `preview` felülírja.
- Új pagepartok: `AudioPagePart`, `VideoPagePart` (feltöltött fájl lejátszó vagy távoli beágyazás), `DownloadPagePart`, `IntroTextPagePart` (WYSIWYG) és `ButtonPagePart` (link, felirat, új ablak, típus/méret/pozíció). Új táblák: `hg_page_part_{audio,video,download,intro_text,button}_page_parts` – a projektben migráció kell (`doctrine:migrations:diff`).
- Minimum: `hgabka/utils-bundle` ^8.9.4, `hgabka/media-bundle` ^8.9.4.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes, `AbstractWysiwygPagePartAdminType`, a kérésből csak `PagePartInterface` példányosítható.

## 8.11.0

- Új: `DiscardDraftListener`: ha a `node-bundle` (8.15-től) elvet egy piszkozatot, törli az oldal pagepartjait, a hivatkozásaikat és az oldalsablon-beállítást.

## 8.11.1

- Javítás: a `DiscardDraftListener` felesleges null-vizsgálata kikerült (PHPStan 7-es szint).
- Új: GitHub Actions CI (tesztek és PHPStan 7-es szint), a fejlesztői függőségek között a vizsgált csomagokkal.

## 8.12.0

- Új: `make:hgabka:pagepart` (MakerBundle): új pagepart váza (entitás, admin űrlap, sablon, opcionálisan API-normalizer és bejegyzés a pagepart-konfigurációba). Lásd fent.
- Új: `Maker\FieldDefinition`, `Maker\FieldType`, `Maker\FieldPrompter`: a mezők megadása és kikérdezése, az oldal-maker (node-bundle) is ezt használja.

## 8.12.4

- Új: időzített megjelenés (`visible_from`, `visible_until` a `PagePartRef`-en), admin óra ikonnal és modállal. **Adatbázis-migráció kell** (két nullable oszlop a `hg_page_part_page_part_refs` táblán). Lásd: „Időzített megjelenés”.
- Új: a pagepart-választó típusai kaphatnak `description`-t (hover-réteg a modálban), a bundle saját típusainak fordított alapértelmezett leírása van (`hg_pagepart.type_description.*`).
- Új: a „hozzáadás” gomb ikont és elsődleges színt kapott.

## 8.12.5

- Az időzítő modál dátummezői az admin nyelvén írják a hónapot (formátum: `hg_pagepart.schedule.date_format`), naptár ikonnal, és az üres mező jelentését mondják placeholderként („Azonnal” / „Nem jár le”). A szerver továbbra is a rejtett `YYYY-MM-DDTHH:mm` mezőket olvassa.

## 8.12.6

- A kép pagepart a kép saját alt szövegét használja (`hgabka/media-bundle` ^8.17, az aktuális nyelven), ha a pagepart alt mezője üres.

## 8.13.0

- Az oldalrészek időzítésének dátumai a `hgabka/utils-bundle` 8.21 közös formátumában (a nyelv hosszú dátuma) jelennek meg.

## Licenc

MIT, lásd: [LICENSE](LICENSE).
