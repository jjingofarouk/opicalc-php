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
$client->laboratory('delta-check-rcv', ['previous_value' => 100, 'current_value' => 120]);
check(str_ends_with($calls[3]['url'], '/lab/delta-check-rcv') && $calls[3]['method'] === 'POST', 'lab route');
check(json_decode($calls[3]['body'], true)['previous_value'] === 100, 'lab body');
$client->imaging('ellipsoid-volume', ['lengthMm' => 30, 'widthMm' => 20, 'depthMm' => 15]);
check(str_ends_with($calls[4]['url'], '/imaging/ellipsoid-volume') && $calls[4]['method'] === 'POST', 'imaging route');
check(json_decode($calls[4]['body'], true)['depthMm'] === 15, 'imaging body');
foreach (['laboratory', 'imaging'] as $method) {
    try { $client->$method('../secret', []); throw new RuntimeException('slug accepted'); }
    catch (InvalidArgumentException $e) {}
}
echo "PHP client tests passed\n";
