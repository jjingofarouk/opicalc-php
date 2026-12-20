<?php
declare(strict_types=1);
require __DIR__ . '/../src/ApiException.php';
require __DIR__ . '/../src/Client.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$calls = [];
$client = new OpiCalc\Client('test-key', function ($url, $method, $headers, $body) use (&$calls) {
    $calls[] = compact('url', 'method', 'headers', 'body');
    return [200, [], '{"ok":true}'];
});
check($client->searchDrugs('a b')['ok'], 'search response');
check(str_contains($calls[0]['url'], 'q=a%20b'), 'query encoding');
check(in_array('Authorization: Bearer test-key', $calls[0]['headers'], true), 'authorization');
$client->compute('egfr-ckd-epi-2021', ['age_years' => 58]);
check($calls[1]['method'] === 'POST', 'compute method');
check(json_decode($calls[1]['body'], true)['inputs']['age_years'] === 58, 'compute body');
$client->screen(['warfarin', 'aspirin']);
check(json_decode($calls[2]['body'], true)['drugs'][1] === 'aspirin', 'batch body');
try { $client->drug('../secret'); throw new RuntimeException('slug accepted'); }
catch (InvalidArgumentException $e) {}
$failed = new OpiCalc\Client('test-key', fn() => [429, ['retry-after' => '30'], '{"error":{"code":"rate_limited","message":"Wait","request_id":"abc"}}']);
try { $failed->usage(); throw new RuntimeException('error missing'); }
catch (OpiCalc\ApiException $e) {
    check($e->status === 429 && $e->apiCode === 'rate_limited' && $e->requestId === 'abc' && $e->retryAfter === '30', 'error metadata');
}
echo "PHP client tests passed\n";
