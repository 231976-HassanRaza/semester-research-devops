<?php

declare(strict_types=1);

namespace Tests;

use App\Application;
use App\Database;
use App\MlClientInterface;
use App\Token;
use PHPUnit\Framework\TestCase;

final class FakeMl implements MlClientInterface
{
    public function health(): ?array
    {
        return ['status' => 'ok'];
    }

    public function predict(array $features): array
    {
        return ['status' => 200, 'body' => ['prediction' => 1, 'rain_probability' => 0.73, 'label' => 'Rain']];
    }
}

final class ApplicationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $catalog = (array) json_decode((string) file_get_contents(__DIR__ . '/../data/cities.json'), true);
        $this->app = new Application(Database::connect(':memory:'), new FakeMl(), new Token('test-secret'), $catalog, 'http://localhost:4200');
    }

    private function token(): string
    {
        $cred = ['email' => 'a@b.com', 'password' => 'password123'];
        $this->app->handle('POST', '/api/register', [], $cred);
        $res = $this->app->handle('POST', '/api/login', [], $cred);
        return (string) $res['body']['token'];
    }

    public function testHealthReportsMlService(): void
    {
        $res = $this->app->handle('GET', '/api/health');
        $this->assertSame(200, $res['status']);
        $this->assertSame('up', $res['body']['ml_service']);
    }

    public function testCorsHeadersPresentAndPreflight(): void
    {
        $res = $this->app->handle('OPTIONS', '/api/predict');
        $this->assertSame(204, $res['status']);
        $this->assertSame('http://localhost:4200', $res['headers']['Access-Control-Allow-Origin']);
    }

    public function testCatalogListAndDetail(): void
    {
        $list = $this->app->handle('GET', '/api/cities');
        $this->assertCount(10, $list['body']['cities']);
        $one = $this->app->handle('GET', '/api/cities/multan');
        $this->assertSame('Multan', $one['body']['name']);
        $this->assertSame(404, $this->app->handle('GET', '/api/cities/nowhere')['status']);
    }

    public function testRegisterValidationAndDuplicate(): void
    {
        $this->assertSame(422, $this->app->handle('POST', '/api/register', [], ['email' => 'bad', 'password' => 'x'])['status']);
        $cred = ['email' => 'dup@b.com', 'password' => 'password123'];
        $this->assertSame(201, $this->app->handle('POST', '/api/register', [], $cred)['status']);
        $this->assertSame(409, $this->app->handle('POST', '/api/register', [], $cred)['status']);
    }

    public function testLoginWrongPasswordRejected(): void
    {
        $this->app->handle('POST', '/api/register', [], ['email' => 'c@b.com', 'password' => 'password123']);
        $res = $this->app->handle('POST', '/api/login', [], ['email' => 'c@b.com', 'password' => 'wrongpass1']);
        $this->assertSame(401, $res['status']);
    }

    public function testPredictRequiresAuth(): void
    {
        $this->assertSame(401, $this->app->handle('POST', '/api/predict', [], ['city' => 'Multan'])['status']);
    }

    public function testPredictStoresHistory(): void
    {
        $auth = ['authorization' => 'Bearer ' . $this->token()];
        $res = $this->app->handle('POST', '/api/predict', $auth, ['city' => 'Multan']);
        $this->assertSame(200, $res['status']);
        $this->assertSame(1, $res['body']['prediction']);
        $hist = $this->app->handle('GET', '/api/predictions', $auth);
        $this->assertCount(1, $hist['body']['predictions']);
        $this->assertSame('Multan', $hist['body']['predictions'][0]['city']);
    }

    public function testPredictRejectsMissingBody(): void
    {
        $auth = ['authorization' => 'Bearer ' . $this->token()];
        $this->assertSame(422, $this->app->handle('POST', '/api/predict', $auth, null)['status']);
    }

    public function testUnknownRoute(): void
    {
        $this->assertSame(404, $this->app->handle('GET', '/api/nope')['status']);
    }
}
