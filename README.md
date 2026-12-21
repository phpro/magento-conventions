# GrumPHP Magento Convention

This package is to be required on all PHPro's Magento projects.

## Configuration 
The project `grumphp.yml` should contain at least:
```
imports:
    - { resource: './vendor/phpro/magento-conventions/grumphp-convention.yml' }
    
parameters:
  git.project: (FOO)
```

### Configurable parameters

#### GENERAL
| Parameter                | Default                                       | Info |
|--------------------------|-----------------------------------------------| --- |
| **root_conventions_dir** | vendor/phpro/magento-conventions/configs/     | Relative path to the config directory of the convention installation |

#### PHPCS
The excluded sniffs, ignored paths and the `app/code` whitelist live in `configs/phpcs.xml`, so a direct `vendor/bin/phpcs` run uses the same rules as GrumPHP.

The convention no longer sets `phpcs.exclude`, `phpcs.ignore_patterns` or `phpcs.whitelist_patterns`. Configure project specific sniff exclusions and ignored paths in your own ruleset. Create a `phpcs.xml.dist` in the project root that extends the convention ruleset:
```xml
<?xml version="1.0"?>
<ruleset name="Project">
    <rule ref="./vendor/phpro/magento-conventions/configs/phpcs.xml">
        <exclude name="Magento2.Some.Sniff"/>
    </rule>
    <exclude-pattern>*/Legacy/*</exclude-pattern>
</ruleset>
```
Then point GrumPHP to it in `grumphp.yml`:
```yaml
parameters:
  phpcs.standard: [phpcs.xml.dist]
```
An exclude pattern from the convention ruleset cannot be removed in a ruleset that extends it. A project that needs to check code outside `app/code` needs its own ruleset with the rules copied from `configs/phpcs.xml`.

| Parameter | Default | Info |
| --- | --- | --- |
| **phpcs_ruleset_file** | phpcs.xml | Relative path to the phpcs ruleset |
| **phpcs.standard** | [ '%root_conventions_dir%%phpcs_ruleset_file%' ] | The standards to check code styling |
| **phpcs.severity** | ~ | Global severity level |
| **phpcs.warning_severity** | ~ | Warning severity level |
| **phpcs.error_severity** | ~ | Error severity level |
| **phpcs.triggered_by** | [ php ] | Triggered by |

#### PHP CS FIXER
The rules, risky setting, cache setting and checked paths are defined in `configs/.php-cs-fixer.php`. If you want to change them, create your own `.php-cs-fixer.php` file in your project and point `phpcsfixer.config` to it.

| Parameter | Default | Info |
| --- | --- | --- |
| **phpcs_file** | .php-cs-fixer.php | Relative path to CS config file |
| **phpcsfixer.cache_file** | ~ | Create a .php_cs cache file |
| **phpcsfixer.config** | '%root_conventions_dir%%phpcs_file%' | Path to php CS config file |
| **phpcsfixer.config_contains_finder** | true | Configuration file uses a finder |
| **phpcsfixer.verbose** | true | Verbose |
| **phpcsfixer.diff** | false | Diff |
| **phpcsfixer.triggered_by** | [ 'php' ] | Php triggered by files |

#### PHPLINT
| Parameter | Default | Info |
| --- | --- | --- |
| **phplint.exclude** | [ 'vendor' ] | Excluded directories |
| **phplint.jobs** | ~ | Lint jobs |
| **phplint.short_open_tag** | false | Short open tags |
| **phplint.ignore_patterns** | [ ] | ignore patterns |
| **phplint.triggered_by** | [ 'php', 'phtml' ] | Triggered by files |

#### PHPSTAN
Existing Magento 2 projects should run at least level `5` and work up to the standard level `9` step by step. Set the level in your own `phpstan.neon`.

The ignored paths are defined as `excludePaths` in `configs/phpstan.neon`.

Configure project specific PHPStan settings (level, excluded paths, ignored errors, stubs) in your own `phpstan.neon` that includes the convention config:
```neon
includes:
    - vendor/phpro/magento-conventions/configs/phpstan.neon

parameters:
    excludePaths:
        analyse:
            - */Legacy/*
    ignoreErrors:
        - identifier: missingType.iterableValue
```
Then point GrumPHP to it in `grumphp.yml`. The convention no longer sets `phpstan.level` or `phpstan.ignore_patterns`; the level and excluded paths come from the neon file:
```yaml
parameters:
  phpstan.configuration: ./phpstan.neon
```

| Parameter | Default | Info |  
| --- | --- | --- |
| **phpstan_file** | phpstan.neon | Relative path to PHPStan neon file |
| **phpstan.autoload_file** | ~ | Autoload files |
| **phpstan.configuration** | '%root_conventions_dir%%phpstan_file%' | Path to configuration file |
| **phpstan.triggered_by** | [ 'php' ] | PHPStan triggered files |
| **phpstan.memory_limit** | "-1" | Memory limit PHPStan uses |
| **phpstan.use_grumphp_paths** | true | Use GrumPHP paths |

#### PHPUNIT
Make sure you create a `phpunit.xml` file in your project root.

| Parameter | Default | Info |  
| --- | --- | --- |
| **phpunit.config_file** | ~ | Path to phpunit.xml  |
| **phpunit.testsuite** | ~ | Run tests for certain suite |
| **phpunit.group** | [ ] | Run tests for certain group |
| **phpunit.always_execute** | true | Always run the whole test suite, even if no PHP files were changed |
| **phpunit.order** | null | Run tests in a specific order |

#### COMPOSER
| Parameter | Default | Info |
| --- | --- | --- |
| **composer.file** | ./composer.json | File location |
| **composer.no_check_all** | false | Check all |
| **composer.no_check_lock** | true | Check lock file |
| **composer.no_check_publish** | true | Check publish |
| **composer.no_local_repository** | true | Check for local repo's |
| **composer.with_dependencies** | true | Check dependencies |
| **composer.strict** | false | Set composer to strict |

#### GIT
| Parameter                                | Default | Info                                                                         |
|------------------------------------------| --- |------------------------------------------------------------------------------|
| **git.project**                          | PROJECT| Project abbreviation code used in Jira. Use (FOO\|BAR) for multiple projects |
| **git_commit_message.matchers**          | ['/%git.project%-([0-9]*)/'] | Match commit message to PROJECT-{number}...                                  |
| **git_commit_message.max_subject_width** | 70 | Git commit subject message length                                            |
| **git_commit_message.max_body_width**    | 80 | Git commit body message length                                               |
| **git_commit_message.case_insensitive**  | true | Message is case sensitive                                                    |
| **git_commit_message.multiline**         | true | Message can contain multiple lines                                           |
| **git_branch_name.blacklist**            | [ "development", "production", "staging", "master" ]          | List of non-wanted branch names                                              |
| **git_branch_name.whitelist**            | Check grumphp-convention.yml   | Allowed branch names                                                         |
| **git_blacklist.keywords**               | Check grumphp-convention.yml   | Disallowed words                                                             |
| **git_blacklist.triggered_by**           | ['php', 'js', 'html', 'phtml']| Triggered by files                                                           |
| **git_branch_name.allow_detached_head**  | true | Allow detached head                                                          |

#### FILE SIZE
| Parameter | Default | Info |
| --- | --- | --- |
| **file_size.size** | 5M | The maximum file size |
| **file_size.ignore_patterns** | [ ] | Patterns that will be ignored |

#### CLOVER
| Parameter | Default       | Info                                                     |
| --- |---------------|----------------------------------------------------------|
| **clover_coverage.clover_file** | ./.clover.xml | Path to the clover coverage report                       |
| **clover_coverage.minimum_level** | 20            | Clover minimum level, this will hard fail if not reached |
| **clover_coverage.target_level** | 100           | Clover target level, this will soft fail if not reached  |

#### SECURITYCHECKER COMPOSERAUDIT
| Parameter                                     | Default  | Info                                         |
|-----------------------------------------------| --- |----------------------------------------------|
| **securitychecker_composeraudit.format**      | null     |                                              |
| **securitychecker_composeraudit.locked**      | true     |                                              |
| **securitychecker_composeraudit.no_dev**      | false    |                                              |
| **securitychecker_composeraudit.run_always**  | true     |                                              |
| **securitychecker_composeraudit.working_dir** | null     |                                              |
| **securitychecker_composeraudit.abandoned**   | ignore   | Ignore abandoned packages, Magento uses some |

## Performance rules

`configs/performance.neon` registers `Phpro\MagentoConventions\Performance\LoadInLoopRule`, which reports a database read inside a loop. It is opt-in: `configs/phpstan.neon` and `grumphp-convention.yml` do not include it, so a project that updates gets no new findings until it includes the file from its own `phpstan.neon`:

```neon
includes:
    - vendor/phpro/magento-conventions/configs/phpstan.neon
    - vendor/phpro/magento-conventions/configs/performance.neon
```

The rule reports these calls inside the body of a `foreach`, `for`, `while` or `do`, with the identifier `phpro.loadInLoop`:

- `load()` on a `Magento\Framework\Model\AbstractModel`
- `get()`, `getById()` or `getList()` on a class or interface whose name, or the name of a parent class or interface, ends in `Repository` or `RepositoryInterface`
- `load()` or `getItems()` on a `Magento\Framework\Data\Collection`

The fix is to collect the ids and fetch the set once before the loop. The rule needs the Magento classes to resolve the receiver type, so PHPStan has to run with the project's autoloader. Know its limits before you rely on it:

- A call inside a closure or an arrow function is not reported, even when the closure is called in the loop, because the rule cannot tell how often it runs. Callbacks of `array_map` and the like are not loops for the rule either.
- A call in the condition of the loop itself, such as `while ($collection->load())`, is not reported. A call in the expression of a `foreach` is not reported unless that `foreach` is nested in another loop.
- A `do` or `while` loop that pages through a collection with `setCurPage()` and `load()` is reported although it is bounded. Suppress it with `// @phpstan-ignore phpro.loadInLoop (bounded: pages through the collection)`, with the reason in the brackets.

## Architecture checks

The package ships a PHPUnit test, `Phpro\MagentoConventions\Architecture\Test\ArchitectureTest`, that scans the modules of a project for architecture violations. Any violation fails the test, so a project fixes them when it installs the check. It does nothing until a project collects the test's folder in its `phpunit.xml`.

The scanner reports these findings, each as a key such as `legacy-setup:app/code/Acme/A/Setup/InstallData.php`:

- `missing-sequence`: a module uses another module's classes without listing it in its `module.xml` sequence
- `legacy-setup`: an `InstallSchema`, `UpgradeSchema`, `InstallData` or `UpgradeData` class instead of a setup patch
- `sql-in-plugin-observer`: database access inside a plugin or an observer
- `around-reason`: an around plugin method whose docblock has no `@around-reason` tag with a reason
- `core-preference`: a DI preference that rewrites a concrete `Magento\` class instead of an interface, unless the docblock of the replacement class has a `@preference-reason` tag with a reason
- `cycle`: a dependency cycle between modules

### PHPStan configs for architecture rules

`configs/architecture.neon` and `configs/architecture-phpat.neon` exist for rules that run in PHPStan. They register nothing yet, so including them changes no result, and neither file is included by `configs/phpstan.neon` or by `grumphp-convention.yml`. A project that writes PHPStan architecture rules includes them from its own `phpstan.neon`. phpat tests also need `phpat/phpat` (`suggest`, 0.12.5 up to 0.13) and PHPStan 2.1 or newer, which `composer.json` cannot enforce because the package still allows PHPStan 1.12. Include `vendor/phpat/phpat/extension.neon` yourself only when `phpstan/extension-installer` is not installed. With the installer present, PHPStan reports the file as included twice and exits with an error.

### Installing the architecture checks

1. Require the package: `composer require --dev phpro/magento-conventions`. Allow the two Composer plugins it needs in the root `composer.json`: `phpro/grumphp-shim` and `dealerdirect/phpcodesniffer-composer-installer`. The package's own `allow-plugins` does not apply to the project.
2. Collect the package's test folder in the `phpunit.xml` of the project, next to the project's own test directories: `<directory>vendor/phpro/magento-conventions/src/Architecture/Test</directory>`. The test checks the root package of Composer, which is the project, so phpunit can run from any directory.
3. Run only that test: `vendor/bin/phpunit --no-coverage vendor/phpro/magento-conventions/src/Architecture/Test`. The flag keeps a project whose `phpunit.xml` writes coverage reports from generating them for this one test. The failure lists every violation as a key. Fix them, run it again and expect green.
4. Prove the test bites: add a throwaway violation such as a `Setup/InstallData.php` in one of your modules, confirm the test fails, then remove it.

The vendors to scan are deduced: every folder under the code roots of the project that holds at least one module, except `Magento`. The code roots come from the autoload section of the project `composer.json`, with `app/code` as the fallback. The test fails when it finds no vendor, which usually means the project root is not the one you expect. Set `MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT` then. It also fails with an exception when a `module.xml` or `di.xml` does not parse, because skipping it would hide every finding in it.

Optional environment variables go in the `<php>` section of `phpunit.xml`:

```xml
<php>
    <env name="MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS" value="Acme,Other"/>
    <env name="MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY" value="1"/>
</php>
```

- `MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS` names the vendors to scan instead of the deduced ones, comma separated. Use it when third-party vendors sit in the code root, because they are scanned too otherwise. The test fails when a named vendor matches no module, so a mistyped name cannot pass unnoticed, and `Magento` is refused in any case.
- `MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT` is the project root, for a layout where the root package of Composer is not the project.
- `MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY` lists the violations on stderr and skips the test instead of failing. Use it for a project that cannot fix them all at once, and remove it when they are fixed. Nothing enforces the rules while it is set. Only `1` and `true` switch it on, any other value keeps enforcement on. A `phpunit.xml` with `failOnSkipped="true"` turns the skip back into a failure.

A variable that is already set in the shell or in CI wins over the value in `phpunit.xml`, unless the `<env>` element has `force="true"`. A CI that exports `MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY=1` therefore switches the mode on for every project that runs it.

### Upgrading

While the package is on 0.x, a caret constraint such as `^0.4` pins the minor version. A minor bump can add findings, so bump the constraint on purpose and fix the new findings in the same pull request. Read the CHANGELOG entries of every release between your version and the new one.

For any version:

- The `imports` line in the project's `grumphp.yml` must point at `vendor/phpro/magento-conventions/grumphp-convention.yml`. Until it does, the Composer hook prints "GrumPHP can not sniff your commits".
- Read the resolve output before you accept the update. The package allows `phpunit/phpunit` `^9 || ^10 || ^11` and `phpstan/phpstan` `^1.12 || ^2.0`, so an update can move a project from PHPUnit 9 to 11 and from PHPStan 1 to 2. Pin the version you want with a direct `require-dev` entry.
- Run every grumphp task your pipeline names before and after the update and compare the output. Check that each of them exists in `grumphp-convention.yml`: the package has no `phpmd` task.

From 0.4.2:

- The grumphp parameters `phpstan.level`, `phpstan.ignore_patterns`, `phpcs.exclude`, `phpcs.ignore_patterns`, `phpcs.whitelist_patterns`, `phpcsfixer.allow_risky`, `phpcsfixer.rules` and `phpcsfixer.using_cache` are no longer read. Move the ones your `grumphp.yml` sets into a project `phpstan.neon` that includes `vendor/phpro/magento-conventions/configs/phpstan.neon` and into a phpcs ruleset. Also set `phpstan.configuration: phpstan.neon` in `grumphp.yml`, and remove a `phpcs.standard` that names a plain standard such as `[ Magento2 ]`: that parameter is still read, so it bypasses the package's ruleset. Without the migration, a project on level 1 moves to the default level 9 and its phpcs run changes. On a real webshop, an unmigrated bump to 0.4.2 made the grumphp `phpstan` task fail with at least 1000 errors and the `phpcs` task report problems in hundreds of files, and after the migration both tasks passed with the same output as before.

From 0.4.3:

- Collect the architecture test in `phpunit.xml` as described above and fix the violations it lists. A project that cannot fix them yet sets the report only variable until it can.
