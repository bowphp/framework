# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 5.5.0 - 2026-12-26

### Highlights

- **`.env` files**: next to `.env.json`, Bow now loads a plain dotenv `.env`. Both are optional, and `.env.json` wins on conflicts.
- **`php bow generate:key`** runs without booting the app, generates a 32-byte random key, and writes it to `.env.json`, or to `.env` when that is your only env file.

### Upgrade notes

- **PHP 8.2 or later is required.** Projects on PHP 8.1 stay on 5.4.x.
- **`APP_KEY` is required at boot.** If your application has none, booting fails with a message telling you to run `php bow generate:key`.

### What's Changed

* Require PHP 8.2 or later by @papac in https://github.com/bowphp/framework/pull/441
* Load .env files and require APP_KEY at boot by @papac in https://github.com/bowphp/framework/pull/442

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.17...5.5.0

## 5.4.16 - 2026-10-17

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/434
* Container: fail clearly on an unbound interface or abstract class by @papac in https://github.com/bowphp/framework/pull/435

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.15...5.4.16

## 5.4.15 - 2026-10-13

### What's Changed

* Validator JSON types, empty whereIn, pgsql emulate_prepares, string traces by @papac in https://github.com/bowphp/framework/pull/431
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/432
* CI: replace the removed MinIO images so docker compose starts again by @papac in https://github.com/bowphp/framework/pull/433

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.14...5.4.15

## 5.4.13 - 2026-09-28

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/428
* fix(queue): Return value must be of type Bow\\Queue\\QueueTask, __PHP_Incomplete_Class returned by @papac in https://github.com/bowphp/framework/pull/429

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.12...5.4.13

## 5.4.12 - 2026-07-15

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/426
* fix(queue): add beanstalkd type error by @papac in https://github.com/bowphp/framework/pull/427

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.11...5.4.12

## 5.4.11 - 2026-07-15

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/425
* fix(queue): add beanstalkd type error by @papac in https://github.com/bowphp/framework/pull/424

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.10...5.4.11

## 5.4.10 - 2026-06-22

### What's Changed

* Many Bugs fixed and new methods by @papac in https://github.com/bowphp/framework/pull/422
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/423

**Full Changelog**: https://github.com/bowphp/framework/compare/5.4.0...5.4.10

## 5.4.0 - 2026-06-15

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/416
* refactor(console): add index to stub models by @papac in https://github.com/bowphp/framework/pull/418
* fix(database): fix hasMany and hosOne relations by @papac in https://github.com/bowphp/framework/pull/419
* fix(cache): fix database cache by @papac in https://github.com/bowphp/framework/pull/420
* fix(session): fix database adaptor by @papac in https://github.com/bowphp/framework/pull/421

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.40...5.4.0

## 5.3.40 - 2026-06-10

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/413
* feat(database): Add write/read database configuration by @papac in https://github.com/bowphp/framework/pull/414
* chore(ci): Remove envs by @papac in https://github.com/bowphp/framework/pull/415

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.31...5.3.40

## 5.3.31 - 2026-06-07

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/411
* feat(database): implement query execution performance metric mesurement by @papac in https://github.com/bowphp/framework/pull/412

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.30...5.3.31

## 5.3.30 - 2026-06-07

### What's Changed

* Implementing the remember token by @papac in https://github.com/bowphp/framework/pull/409
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/410

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.21...5.3.30

## 5.3.21 - 2026-06-04

### What's Changed

* fix(console): fix execute custom command prefexed by native command by @papac in https://github.com/bowphp/framework/pull/406
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/407
* fix(session): fix session security by @papac in https://github.com/bowphp/framework/pull/408

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.20...5.3.21

## 5.3.20 - 2026-06-04

### What's Changed

* feat(orm): add eager loading process by @papac in https://github.com/bowphp/framework/pull/404
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/405

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.12...5.3.20

## 5.3.12 - 2026-06-02

### What's Changed

* fix(database): fix retrieve belongTo into loop execution by @papac in https://github.com/bowphp/framework/pull/402
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/403

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.11...5.3.12

## 5.3.11 - 2026-05-28

### What's Changed

* Update ROADMAP.md by @papac in https://github.com/bowphp/framework/pull/399
* fix(db): make deep casting when toArray/toJson/_toString is called by @papac in https://github.com/bowphp/framework/pull/400
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/401

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.1...5.3.11

## 5.3.1 - 2026-05-21

### What's Changed

* fix(route) when load the middlware we lose the route chain by @papac in https://github.com/bowphp/framework/pull/397

**Full Changelog**: https://github.com/bowphp/framework/compare/5.3.0...5.3.1

## 5.3.0 - 2026-05-21

### What's Changed

* feat(router): add php 8 attributes support for route definition by @gessyken in https://github.com/bowphp/framework/pull/349
* Update console and adding new features and fix many issues by @papac in https://github.com/bowphp/framework/pull/394
* Update readme by @papac in https://github.com/bowphp/framework/pull/395

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.991...5.3.0

## 5.2.990 - 2026-05-17

### What's Changed

* Fix retrieve data by queue by @papac in https://github.com/bowphp/framework/pull/390

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.98...5.2.990

## 5.2.98 - 2026-05-16

### What's Changed

* Fix push the right queue name by @papac in https://github.com/bowphp/framework/pull/388

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.97...5.2.98

## 5.2.96 - 2026-05-12

### What's Changed

* Fix migration by @papac in https://github.com/bowphp/framework/pull/384

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.95...5.2.96

### What's Changed

* Fix migration by @papac in https://github.com/bowphp/framework/pull/384
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/385

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.95...5.2.96

## 5.2.95 - 2026-05-08

### What's Changed

* Fix data binding by @papac in https://github.com/bowphp/framework/pull/381
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/382
* Optimize database query performance by @papac in https://github.com/bowphp/framework/pull/383

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.94...5.2.95

## 5.2.94 - 2026-04-07

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/379
* Fix many issues by @papac in https://github.com/bowphp/framework/pull/380

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.93...5.2.94

## 5.2.93 - 2026-04-05

### What's Changed

* Fix query builder by @papac in https://github.com/bowphp/framework/pull/377
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/378

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.92...5.2.93

## 5.2.92 - 2026-04-04

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/374
* Add query and post method to request and fix nullable validator by @papac in https://github.com/bowphp/framework/pull/375

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.91...5.2.92

## 5.2.91 - 2026-03-28

### What's Changed

* Refactoring magic method definition by @papac in https://github.com/bowphp/framework/pull/372
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/373

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.90...5.2.91

## 5.2.90 - 2026-03-20

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/370
* Fix query builder by @papac in https://github.com/bowphp/framework/pull/371

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.8...5.2.90

## 5.2.8 - 2026-03-20

### What's Changed

* Fix belongs to by @papac in https://github.com/bowphp/framework/pull/368
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/369

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.7...5.2.8

## 5.2.7 - 2026-03-08

### What's Changed

* Add scheduler features by @papac in https://github.com/bowphp/framework/pull/365
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/366
* Add missing http methods by @papac in https://github.com/bowphp/framework/pull/367

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.6...5.2.7

## 5.2.6 - 2026-02-27

### What's Changed

* Fix domain definition by @papac in https://github.com/bowphp/framework/pull/363
* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/364

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.5...5.2.6

## 5.2.5 - 2026-02-27

### What's Changed

* Fix database, validation, add rabbitmq/kafka queue adapter by @papac in https://github.com/bowphp/framework/pull/362

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.4...5.2.5

## 5.2.3 - 2026-01-27

### What's Changed

* Refactoring queue adapter and add redis support by @papac in https://github.com/bowphp/framework/pull/358

**Full Changelog**: https://github.com/bowphp/framework/compare/5.2.2...5.2.3

## \[Unreleased\]

### Added

- **SMTP Adapter**: Complete rewrite with RFC-compliant SMTP protocol implementation
  
  - Expanded from 8 to 21 methods for better functionality separation
  - Added comprehensive configuration validation (hostname, port, timeout)
  - Implemented multi-exception handling (SmtpException | SocketException)
  - Enhanced email address parsing supporting "Name [email@example.com](mailto:email@example.com)" format
  - Added optional authentication support
  - Created comprehensive test suite with 21 tests and 35 assertions
  
- **FTP Service**: Connection retry logic with 3 attempts and configurable delays
  
- **FTP Service**: Configuration constants and validation for all required fields
  
- **FTP Service**: Automatic stream cleanup with try-finally blocks
  
- **FTP Service**: Destructor for proper resource cleanup
  
- **Database Notifications**: Enhanced test coverage with 4 additional comprehensive tests
  
- **Queue System**: Graceful logger fallback in BeanstalkdAdapter
  

### Changed

- **FTP Service**: Complete refactoring with improved error handling and resource management (651 lines)
  
  - Enhanced all file operations methods (store, get, put, append, prepend, copy, move, delete)
  - Improved directory operations (files, directories, makeDirectory)
  - Better passive/active mode configuration
  - More specific and actionable error messages
  - Added connection state validation with `ensureConnection()` method
  
- **Environment Configuration**: Fixed path handling by removing unreliable `realpath()` usage
  
- **Configuration Loader**: Improved validation and error handling
  
- **Notifier System**: Fixed PHPUnit mock issues and corrected type signatures
  
- **Test Suite**: Renamed test methods to snake_case for consistency
  
- **Database Tests**: Significantly expanded test coverage across connection, migration, pagination, and query builders
  

### Fixed

- **SMTP Adapter**: Port validation now correctly validates range (1-65535)
- **SMTP Adapter**: Timeout validation now requires positive integers
- **FTP Service**: Fixed directory listing parser to handle filenames with spaces
- **FTP Service**: Improved error messages with connection details
- **Environment Configuration**: Fixed `Env::configure()` error handling
- **Queue Tests**: Fixed mock configuration issues in NotifierTest
- **Notification Tests**: Added missing timestamp columns in test schema

### Improved

- **Test Coverage**: Added 29 new tests with 46 new assertions
- **Error Rate**: Reduced test errors by 39% (28 → 17 errors)
- **Failure Rate**: Reduced test failures by 70% (10 → 3 failures)
- **Code Quality**: Better error messages across all refactored components
- **Resource Management**: Proper cleanup prevents resource leaks
- **Configuration Validation**: Early validation with specific error messages

## 5.1.7 - 2024-12-21

### What's Changed

* Update CHANGELOG by @papac in https://github.com/bowphp/framework/pull/305
* feat(barry): add relative create method for barry model by @papac in https://github.com/bowphp/framework/pull/306

**Full Changelog**: https://github.com/bowphp/framework/compare/5.1.6...5.1.7

## 5.1.6 - 2024-12-20

### What's Changed

* Implement feature for improve http and str classes by @papac in https://github.com/bowphp/framework/pull/304

**Full Changelog**: https://github.com/bowphp/framework/compare/5.1.5...5.1.6

## 5.1.2 - 2023-09-17

Fix `app_db_seed` helper

Ref

- #257
- #256

## 5.1.1 - 2023-08-21

Add the transaction method

This method aims to execute an SQL transaction around a passed arrow function.

```php
Database::transaction(fn() => $user->update(['name' => '']));






























```
Ref: #255

## 5.1.0 - 2023-06-07

Release 5.1.0

- Add custom adaptor #252
- Make Redis accessible on whole project #250

## 5.0.9 - 2023-06-01

Release 5.0.9

Fixes many bugs

Reference #248

## 5.0.8 - 2023-05-24

Release **5.0.8**
Fixes test case errors

Reference #243
From #242

## 5.0.7 - 2023-05-24

Release **5.0.7**

- Fixes the database relationship
- Fixes the HTTP client
- Fixes the JWT authentication service

Fixes #241
Fixes #213
Fixes #240

## 5.0.6 - 2023-05-22

Release **5.0.6**

- Fixes get last insert id for pgsql
- Add data validation custom message parser
- Fixes PgSQL migration errors
- Fixes initialize the request ID #236

References

- Validation and PgSQL #237
- Many bugs fixes #237

## 5.0.5 - 2023-05-20

Release **5.0.5**

- Fix migration status table definition
- Fix enum creation for pgsql

Reference #232

## 5.0.4 - 2023-05-19

Release **5.0.4**

- Fixes HTTP Client
- Add variable binding to the env loader
- Fixes validation for regex rule
- Fixes request data parser
- Fixes middleware execution order

All update ref #230

## 5.0.3 - 2023-05-16

Add many fixes

- Fixes the error handler
- Fixes the HTTP client
- Fixes TestCase service

## 5.0.2 - 2023-05-16

Release **5.0.2**

- Fix action dependency injector
- Add the base error handler

## 5.0.0 - 2023-05-10

- \[Add\] Convert the project from PHP7 to PHP8
- \[Add\] Multi connection for storage system
- \[Fix\] Fixes migrations errors [#176](https://github.com/bowphp/framework/pull/176)
- \[Fix\] Fixes the column size [#165](https://github.com/bowphp/framework/pull/165)
- \[Fix\] Add the fallback on old request method [#170](https://github.com/bowphp/framework/pull/170)
- \[Fix\] Define the default value on migration [#162](https://github.com/bowphp/framework/pull/162)
- \[Change\] Refactoring http request [#194](https://github.com/bowphp/framework/pull/194)
- \[Add\] Add ability to identify the incomming request by id [#195](https://github.com/bowphp/framework/pull/195)
- \[Remove\] Remove the helpers ftp, s3
- \[Add\] Add `storage_service` helper for load any storage services
