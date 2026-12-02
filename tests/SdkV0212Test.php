<?php

declare(strict_types=1);

use TiborSrc\XaiSdkLaravel\Facades\Grok as GrokFacade;
use TiborSrc\XaiSdkPhp\Grok;
use TiborSrc\XaiSdkPhp\Http\HttpRequest;
use TiborSrc\XaiSdkPhp\Http\HttpResponse;
use TiborSrc\XaiSdkPhp\SpaceXAI;
use TiborSrc\XaiSdkPhp\SpaceXSI;

it('loads xai-sdk-php 0.2.12', function () {
    expect(version_compare(\TiborSrc\XaiSdkPhp\SDK_VERSION, '0.2.12', '>='))->toBeTrue()
        ->and(version_compare(\TiborSrc\XaiSdkPhp\SDK_VERSION, '0.3.0', '<'))->toBeTrue()
        ->and(\TiborSrc\XaiSdkPhp\SDK_USER_AGENT)->toBe('xai-sdk/'.\TiborSrc\XaiSdkPhp\SDK_VERSION.' (php)');
});

it('sends the 0.2.12 sdk headers from the resolved client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['xai.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
        $requests[] = $request;

        return jsonResponse(completedResponse());
    }]);

    $this->app->make(SpaceXSI::class)->responses->create([
        'model' => 'grok-4.7',
        'input' => 'hi',
        'stream' => false,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);

    expect($requests)->toHaveCount(1)
        ->and($request->headers->get('user-agent'))->toBe(\TiborSrc\XaiSdkPhp\SDK_USER_AGENT)
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/'.\TiborSrc\XaiSdkPhp\SDK_VERSION);
});

it('keeps a configured user agent and still stamps the php sdk version', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config([
        'xai.default_headers' => [
            'user-agent' => 'curl/8',
            'xai-sdk-version' => 'python/9.9.9',
        ],
        'xai.fetch' => function (HttpRequest $request) use (&$requests): HttpResponse {
            $requests[] = $request;

            return jsonResponse(completedResponse());
        },
    ]);

    $this->app->make(Grok::class)->responses->create([
        'model' => 'grok-4.7',
        'input' => 'hi',
        'stream' => false,
    ]);

    $request = $requests[0] ?? null;
    assert($request instanceof HttpRequest);

    expect($requests)->toHaveCount(1)
        ->and($request->headers->get('user-agent'))->toBe('curl/8')
        ->and($request->headers->get('xai-sdk-version'))->toBe('php/'.\TiborSrc\XaiSdkPhp\SDK_VERSION);
});

it('resolves the Grok facade to the same mocked client', function () {
    /** @var list<HttpRequest> $requests */
    $requests = [];

    config(['xai.fetch' => fakeFetch($requests)]);

    $resolved = GrokFacade::getFacadeRoot();
    assert($resolved instanceof Grok);
    assert($resolved instanceof SpaceXSI);
    assert($resolved instanceof SpaceXAI);

    $response = $resolved->responses->create([
        'model' => 'grok-4.7',
        'input' => 'Explain why the sky is blue in one sentence.',
        'stream' => false,
    ]);

    expect($response->toText())->toBe('Hello world')
        ->and(GrokFacade::getFacadeRoot())->toBe($this->app->make(SpaceXSI::class))
        ->and($resolved)->toBe($this->app->make(Grok::class));
});
