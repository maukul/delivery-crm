# Changelog

## [1.4.0](https://github.com/maukul/delivery-crm/compare/v1.3.1...v1.4.0) (2026-12-09)


### Features

* **i18n:** keep interface texts in shared json files ([0debb28](https://github.com/maukul/delivery-crm/commit/0debb2834df904025d8107fda67561a640aac01d))
* **i18n:** translate interface texts in vue ([9ab749c](https://github.com/maukul/delivery-crm/commit/9ab749c2789c5113d70a83cda4754f31a918ac7b))
* **ui:** add admin ui foundation with i18n, theme and test tooling ([934bfbe](https://github.com/maukul/delivery-crm/commit/934bfbe0ddf50c560342b1565230bddd42676f48))
* **ui:** apply the saved theme before the first paint ([b0bbb89](https://github.com/maukul/delivery-crm/commit/b0bbb89815d64059742a09055245d38e0fc43839))


### Bug Fixes

* **i18n:** keep placeholders inside replacement values intact ([356b97f](https://github.com/maukul/delivery-crm/commit/356b97fbd4edaf43b892d0608f1a4ddb317452bd))


### Build System

* add storybook showcase ([fe0ffc8](https://github.com/maukul/delivery-crm/commit/fe0ffc8ab44fb96ee6bd68d345a1ce6ee2bb386b))
* **deps:** add ui, showcase and test packages ([f075f10](https://github.com/maukul/delivery-crm/commit/f075f10da973e4d0640da85cc70a3ed4cdd2484b))

## [1.3.1](https://github.com/maukul/delivery-crm/compare/v1.3.0...v1.3.1) (2026-12-07)


### Bug Fixes

* **ui:** switch shadows with the theme ([6a41f63](https://github.com/maukul/delivery-crm/commit/6a41f631ba7c7070a890506dd22e732ca428d617))
* **ui:** switch shadows with the theme ([ec791ee](https://github.com/maukul/delivery-crm/commit/ec791eec10405b66cfee89dccedf637bdc45eb14))

## [1.3.0](https://github.com/maukul/delivery-crm/compare/v1.2.0...v1.3.0) (2026-12-07)


### Features

* **ui:** add admin design tokens and ibm plex fonts ([7f0fb92](https://github.com/maukul/delivery-crm/commit/7f0fb92426dc8eb8230ad631bdeccc6fc19039f3))
* **ui:** add design token export ([f2d1d5a](https://github.com/maukul/delivery-crm/commit/f2d1d5a0756584d829ed3e1ba10bd1511b8990de))
* **ui:** add ibm plex fonts ([88a2da1](https://github.com/maukul/delivery-crm/commit/88a2da16de6e0da1e8d3e6330974f1961511dadc))
* **ui:** apply design tokens to the admin styles ([2704a79](https://github.com/maukul/delivery-crm/commit/2704a7923d82b601b364842feae6de995cb45787))
* **ui:** drop bunny fonts in favour of bundled plex ([2e51023](https://github.com/maukul/delivery-crm/commit/2e510233acef88a792389f62eb1872cfd6b9b53a))
* **ui:** send root url to the admin ([d29a545](https://github.com/maukul/delivery-crm/commit/d29a5452af34ac44719596fb99f72104d5901a33))

## [1.2.0](https://github.com/maukul/delivery-crm/compare/v1.1.0...v1.2.0) (2026-12-03)


### Features

* **db:** log model changes including trash events ([73e4ae5](https://github.com/maukul/delivery-crm/commit/73e4ae5d625b516b95b18f3bdd2ff9c1971c4443))
* **db:** log model changes including trash events ([84e9f10](https://github.com/maukul/delivery-crm/commit/84e9f10d0096d984d2758cff5df28e8e94a6e02f))
* **db:** trash with guarded delete, restore and force delete ([c50af2c](https://github.com/maukul/delivery-crm/commit/c50af2cdbd6c795d13882e4ce570422980326a78))


### Bug Fixes

* **config:** point default app url at the sail address ([5e9a07b](https://github.com/maukul/delivery-crm/commit/5e9a07b863d782ebfe98276d63bbadb490620326))
* **config:** point default app url at the sail address ([97a184b](https://github.com/maukul/delivery-crm/commit/97a184bf63d7b4d7b8521cddd286d722c9c07f27))
* **db:** add rollback and default index names to activity log ([3b1feb8](https://github.com/maukul/delivery-crm/commit/3b1feb877ca40b7f91c9abd3c7296f7a81ad82fb))


### Documentation

* **db:** note that change log events are fixed by the trait ([03ce6b1](https://github.com/maukul/delivery-crm/commit/03ce6b18ee0999888153e4b7a4e2daf35e446110))
* explain how to run sail when default ports are taken ([e990185](https://github.com/maukul/delivery-crm/commit/e9901851644bcfd9e93b6b1319d88fb1b724efb8))


### Build System

* **deps:** add laravel-activitylog ([2c62eaf](https://github.com/maukul/delivery-crm/commit/2c62eaf1440170ce9eefae1f3f9acf1002404bd6))

## [1.1.0](https://github.com/maukul/delivery-crm/compare/v1.0.0...v1.1.0) (2026-12-02)


### Features

* **db:** add migration helper for translation columns ([64e93e1](https://github.com/maukul/delivery-crm/commit/64e93e1c04c4777e87f4f404880409435c0d4524))
* **db:** add translations check functions ([89dc1bb](https://github.com/maukul/delivery-crm/commit/89dc1bb31f000e5471278aae0d4933135f468ff8))
* **i18n:** add translations cast ([e570261](https://github.com/maukul/delivery-crm/commit/e5702612765c2885cccd4f8889e1feae4ad46b39))
* **i18n:** add translations value object ([b42fd35](https://github.com/maukul/delivery-crm/commit/b42fd35f1872509acb61952ada58cbdf89c7a4be))
* **i18n:** add uk, ru and en interface translations ([ab1819f](https://github.com/maukul/delivery-crm/commit/ab1819f4a99e20ed417ff30cc2495df71f60a0bd))
* **i18n:** content translations with database, cast and request checks ([ae7beeb](https://github.com/maukul/delivery-crm/commit/ae7beebb496af7ef6e225a44e9cb8c115848103f))
* **i18n:** search and sort by translation in interface language ([dbbd10e](https://github.com/maukul/delivery-crm/commit/dbbd10e3d2d71201da7eab3dc3a96327be4c22d8))
* **i18n:** switch admin interface language per session ([4110d90](https://github.com/maukul/delivery-crm/commit/4110d90d5d67e97eb2dccce3a4fde04153dd3ad6))
* **i18n:** validate and normalize translation fields ([8404d0b](https://github.com/maukul/delivery-crm/commit/8404d0b9190d1b72050165fe2fe3f9fdde0f07d1))
* **ui:** add admin base on inertia, vue 3 and typescript ([0246aaf](https://github.com/maukul/delivery-crm/commit/0246aaf1b6d2945d79fd4f6b41919324e3e3cc68))
* **ui:** add admin route group with service page ([e65f486](https://github.com/maukul/delivery-crm/commit/e65f486e1a8e23963b51c9b260d46f430a69540a))
* **ui:** add inertia with vue 3 and typescript ([cd2c6a4](https://github.com/maukul/delivery-crm/commit/cd2c6a45418ab36f8e5b863916c8bd820c0cc64c))
* **ui:** share flash messages with admin pages ([8c9a1c4](https://github.com/maukul/delivery-crm/commit/8c9a1c4c23bbee94066dfdd3e7d5030525f8f962))


### Bug Fixes

* **i18n:** validate column names in translation expressions ([3d057b9](https://github.com/maukul/delivery-crm/commit/3d057b9e1413df89fc9fd1f633166581d5b0410f))

## 1.0.0 (2026-12-01)


### Features

* **db:** store timestamps with offset in kyiv timezone ([61f64fa](https://github.com/maukul/delivery-crm/commit/61f64fa037b67f37c09430e9d9303689af69eed8))


### Documentation

* describe local setup with sail ([0fbfdd8](https://github.com/maukul/delivery-crm/commit/0fbfdd8d3204fc89282d71a084744d2ee3a403cd))


### Build System

* **deps:** add horizon for queue monitoring ([0535605](https://github.com/maukul/delivery-crm/commit/05356050156316ebea05e7e41f6cc6c6b6c85958))
* **deps:** add larastan at level 6 ([3a5d024](https://github.com/maukul/delivery-crm/commit/3a5d02440162100f26d3e2830376af5ea6a9964f))
* **deps:** add laravel boost ([833110e](https://github.com/maukul/delivery-crm/commit/833110e99d7d81314ec66f3d217e3ce58df6ad51))
* **deps:** add laravel-permission without roles ([a87b3e0](https://github.com/maukul/delivery-crm/commit/a87b3e031aa670b9ab6b69c9de66af0bc47ee094))
* **deps:** add sail with postgres 17, redis and mailpit ([cb1e07f](https://github.com/maukul/delivery-crm/commit/cb1e07fb0fcf85f9b6db1ae77bd54eacef9186a8))
* **deps:** add symfony yaml for workflow tests ([42842e8](https://github.com/maukul/delivery-crm/commit/42842e83d7f1863451d71852d2e2487e8a751a67))
* **deps:** switch test suite to pest 5 on postgres ([a7e950f](https://github.com/maukul/delivery-crm/commit/a7e950fc6c259f70d8d2bc4e1c0c865982ce00d2))
* set up sail, pest, larastan and ci ([678e4f3](https://github.com/maukul/delivery-crm/commit/678e4f397e3aa3df5d4e540f5bb386864efe389d))
