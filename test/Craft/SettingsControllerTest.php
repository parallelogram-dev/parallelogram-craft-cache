<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\elements\User;
use craft\web\Request;
use craft\web\Response;
use Override;
use parallelogram\cache\controllers\SettingsController;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function is_array;

/**
 * The settings page's Test connection button, with credentials that never
 * reach Cloudflare (so no request leaves the machine).
 *
 * @internal
 */
#[CoversClass(SettingsController::class)]
#[Group('integration')]
#[Group('craft')]
final class SettingsControllerTest extends TestCase
{
    use UsesCraftAppTrait;

    private bool $csrfValidation = true;

    private static function request(): Request
    {
        $request = Craft::$app->getRequest();

        return $request instanceof Request ? $request : static::fail('The suite needs a web request.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysWhatsMissingBeforeTryingCloudflare(): void
    {
        $user = User::find()->admin(true)->one();
        Craft::$app->getUser()->setIdentity($user instanceof User ? $user : null);
        $request = self::request();
        $request->getHeaders()->set('X-Http-Method-Override', value: 'POST');
        $request->getHeaders()->set('Accept', value: 'application/json');
        $request->setBodyParams(['zoneId' => '', 'apiToken' => ['not text']]);

        $response = Craft::$app->runAction('p-cache/settings/test-cloudflare');

        static::assertSame(
            [false, true],
            [
                $response instanceof Response && is_array($response->data) ? $response->data['ok'] ?? null : null,
                $response instanceof Response && is_array($response->data) && '' !== ($response->data['message'] ?? ''),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $request                       = self::request();
        $this->csrfValidation          = $request->enableCsrfValidation;
        $request->enableCsrfValidation = false;
        $request->setIsCpRequest(true);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $request = self::request();
        $request->getHeaders()->remove('X-Http-Method-Override');
        $request->getHeaders()->remove('Accept');
        $request->setBodyParams([]);
        $request->setIsCpRequest(false);
        $request->enableCsrfValidation = $this->csrfValidation;
        Craft::$app->getUser()->setIdentity(null);
        $this->tearDownCraft();
    }
}
