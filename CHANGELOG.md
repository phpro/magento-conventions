# Changelog
## [0.4.3]
### Added
- Added the architecture test `Phpro\MagentoConventions\Architecture\Test\ArchitectureTest` and its module scanner. It is opt-in: it adds no findings for projects that do not collect `vendor/phpro/magento-conventions/src/Architecture/Test` in their `phpunit.xml`. Any violation fails the test. The environment variables `MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS`, `MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT` and `MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY` set the vendors, the project root and a mode that lists the violations on stderr without failing
- The package now requires `ext-json`, `ext-simplexml` and `ext-tokenizer`, maps `Phpro\MagentoConventions\` to `src/`, and keeps `tests/` and `phpunit.xml.dist` out of the dist archive
- Added `configs/architecture.neon` and `configs/architecture-phpat.neon`, opt-in PHPStan configs that register nothing yet and are not included by any shipped config
- Added a `suggest` and a `conflict` entry for `phpat/phpat`, which only allows 0.12.5 up to 0.13
- A `core-preference` finding is skipped when the class docblock of the replacement class has a `@preference-reason` tag with a reason, the same way `@around-reason` documents an around plugin
- Added `configs/performance.neon`, an opt-in PHPStan config with the rule `Phpro\MagentoConventions\Performance\LoadInLoopRule` (identifier `phpro.loadInLoop`). It reports a model `load()`, a repository `get()`, `getById()` or `getList()`, and a collection `load()` or `getItems()` inside a `foreach`, `for`, `while` or `do` body. It adds no findings for projects that do not include the file

## [0.4.2]
### Added
- Added `treatPhpDocTypesAsCertain: false` to the PHPStan config
- Added `configs/phpcs.xml` ruleset with the excluded sniffs and ignored paths (now also `*/Test/*`)
- Added `excludePaths` to the PHPStan config

### Changed
- Raised the default PHPStan level from 5 to 9 and moved it to `configs/phpstan.neon`
- `phpcs.standard` now points to `configs/phpcs.xml`
- Raised the default `clover_coverage.minimum_level` from 0 to 20
- Moved the PHPStan ignored paths to `excludePaths` in `configs/phpstan.neon` (now also `*/app/bootstrap.php` and `*/.php-cs-fixer.php`)

### Removed
- Removed the `phpstan.level`, `phpstan.ignore_patterns`, `phpcs.exclude`, `phpcs.ignore_patterns`, `phpcs.whitelist_patterns`, `phpcsfixer.allow_risky`, `phpcsfixer.rules` and `phpcsfixer.using_cache` parameters; these settings live in the files in `configs/`. Projects that set these parameters must move them to their own config files

## [0.4.1]
### Fixed
- Fixed php-cs-fixer config to only search in existing directories

## [0.4.0]
### Added
- Updated php-cs-fixer finder directories to use both `./app/code` and `./src`

## [0.3.0]
### Added
- Added ParallelConfig to php-cs-fixer

## [0.2.0]
### Added
- Fixed some dependencies

## [0.1.0]
### Added
- Added GrumPHP conventions used on Magento projects 
