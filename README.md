# OpiCalc PHP SDK

A dependency-free server-side PHP client for the OpiCalc Clinical & Drug API. Requires PHP 8.1+, JSON and HTTPS stream support.

## Install

The Packagist listing is pending. Install directly from the public Git repository in your application:

```sh
composer config repositories.opicalc vcs https://github.com/jjingofarouk/opicalc-php
composer require opicalc/opicalc:^1.1
```

After the package is listed on Packagist, `composer require opicalc/opicalc` will also work without a repository configuration.

Create a sandbox key in the [developer portal](https://www.opicalc.com/developers?utm_source=php_sdk&utm_medium=package_referral&utm_campaign=php_sdk#dashboard) and set `OPICALC_API_KEY` in the server environment.

```php
require 'vendor/autoload.php';

$api = new OpiCalc\Client(getenv('OPICALC_API_KEY'));
$hits = $api->searchDrugs('amoxicillin');
$pair = $api->interaction('warfarin', 'aspirin');
$score = $api->compute('egfr-ckd-epi-2021', [
    'creatinine_mg_dl' => 1.2, 'age_years' => 58, 'sex' => 'female',
]);
```

Supported laboratory and imaging calculations can also be called from the client.

```php
$rcv = $api->laboratory('delta-check-rcv', [
    'previous_value' => 100, 'current_value' => 120,
    'cva_percent' => 3, 'cvi_percent' => 5,
]);
$volume = $api->imaging('ellipsoid-volume', [
    'lengthMm' => 30, 'widthMm' => 20, 'depthMm' => 15,
]);
```

Other methods include `drug($slug, $fields)`, `screen($drugs)`, `guidelines($query, $country)` and `usage()`. Some endpoints require an eligible plan or credits. Catch `OpiCalc\ApiException` for HTTP status, API code, request ID and retry delay.

Keep keys on the server and use synthetic data for evaluation. A missing interaction match does not establish safety. Independently review clinical results before use in patient care. API access is subject to service terms.

## Tests

Run `php tests/client.php` to test request construction and error handling with a fake transport. No key is required.

[API documentation](https://www.opicalc.com/developers/docs) · [Data handling](https://www.opicalc.com/developers/data-handling) · [Support](mailto:hello@opicalc.com)
