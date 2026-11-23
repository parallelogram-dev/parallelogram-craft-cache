<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\console\Request as ConsoleRequest;
use craft\web\Request;
use Override;
use parallelogram\cache\controllers\DynamicController;
use parallelogram\cache\craft\DynamicServices;
use parallelogram\cache\dynamic\CsrfToken;
use parallelogram\cache\dynamic\Fragment;
use parallelogram\cache\events\RegisterFragmentsEvent;
use parallelogram\cache\Plugin;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use yii\base\Event;
use yii\web\Response;

use function array_filter;
use function bin2hex;
use function file_put_contents;
use function is_array;
use function is_string;
use function json_encode;
use function mkdir;
use function random_bytes;
use function rmdir;
use function str_contains;
use function sys_get_temp_dir;
use function unlink;

/**
 * The dynamic endpoint answering a visitor's page, against the sandbox site.
 *
 * @internal
 */
#[CoversClass(DynamicController::class)]
#[CoversClass(DynamicServices::class)]
#[CoversClass(RegisterFragmentsEvent::class)]
#[Group('integration')]
#[Group('craft')]
final class DynamicEndpointTest extends TestCase
{
    use UsesCraftAppTrait;

    private bool $csrfWas = true;

    private string $originalTemplates = '';

    private string $templates = '';

    public static function register(RegisterFragmentsEvent $event): void
    {
        $event->fragments['count']    = Fragment::value(static fn(): int => 3);
        $event->fragments['greeting'] = Fragment::template('_greeting', ['name' => 'Ada']);
        $event->fragments['broken']   = Fragment::value(
            /** @throws RuntimeException */
            static fn(): never => throw new RuntimeException('no database'),
        );
    }

    /**
     * @param array<string, string> $query
     *
     * @throws Throwable
     */
    private static function ask(array $query): Response
    {
        self::request()->setQueryParams($query);
        $response = Craft::$app->runAction('p-cache/dynamic/index');
        self::assertInstanceOf(Response::class, $response);

        return $response;
    }

    private static function logged(string $text): bool
    {
        return (
            [] !== array_filter(
                Craft::getLogger()->messages,
                static fn(mixed $message): bool => (
                    is_array($message)
                    && is_string($message[0] ?? null)
                    && str_contains($message[0], $text)
                ),
            )
        );
    }

    private static function request(): Request
    {
        $request = Craft::$app->getRequest();
        self::assertInstanceOf(Request::class, $request);

        return $request;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function answersNoFragmentsAsAnEmptyObject(): void
    {
        static::assertSame('{"fragments":{}}', json_encode(self::ask(['fragments' => 'unknown'])->data));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function answersWithFragmentsAndTheTokenAndIsNeverCached(): void
    {
        $response = self::ask(['fragments' => 'count,greeting,broken,unknown', 'csrf' => '1']);
        $headers  = $response->getHeaders();
        $request  = self::request();

        static::assertEquals(
            [
                [
                    'fragments' => (object) ['count' => ['value' => 3], 'greeting' => ['html' => "<p>Hi Ada</p>\n"]],
                    'csrf'      => ['name' => $request->csrfParam, 'value' => $request->getCsrfToken()],
                ],
                true,
                'noindex',
                true,
            ],
            [
                $response->data,
                str_contains((string) $headers->get('Cache-Control'), 'no-store'),
                $headers->get('X-Robots-Tag'),
                self::logged('The dynamic fragment “broken” failed: no database'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsPlaceholdersForTheCurrentSitesEndpoint(): void
    {
        static::assertStringContainsString(
            'data-dynamic-fill-endpoint="/p-cache/dynamic"',
            DynamicServices::markup()->fragment('count'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsTheEndpointPathWithoutAHost(): void
    {
        static::assertSame('/p-cache/dynamic', DynamicServices::endpoint());
    }

    #[Test]
    public function givesNoTokenWithoutCsrfProtectionOrOutsideAWebRequest(): void
    {
        $request                       = self::request();
        $request->enableCsrfValidation = false;

        static::assertSame(
            [null, null],
            [DynamicServices::csrf($request), DynamicServices::csrf(new ConsoleRequest())],
        );
    }

    #[Test]
    public function givesTheVisitorsTokenWhenProtectionIsOn(): void
    {
        $request = self::request();

        static::assertEquals(
            new CsrfToken($request->csrfParam, $request->getCsrfToken()),
            DynamicServices::csrf($request),
        );
    }

    #[Test]
    public function logsAWarningForAPageRefusedForItsToken(): void
    {
        DynamicServices::warnings()->allows(
            'https://a/contact',
            html: '<input name="' . DynamicServices::csrfParam() . '" value="x">',
        );

        static::assertTrue(self::logged("https://a/contact wasn't cached: it holds a CSRF token"));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->csrfWas           = self::request()->enableCsrfValidation;
        $this->originalTemplates = Craft::getAlias('@templates');
        $this->templates         = sys_get_temp_dir() . '/p-cache-templates-' . bin2hex(random_bytes(6));
        mkdir($this->templates);
        file_put_contents("{$this->templates}/_greeting.twig", data: "<p>Hi {{ name }}</p>\n");
        Craft::setAlias('@templates', $this->templates);
        Craft::getLogger()->messages = [];
        Event::on(Plugin::class, Plugin::EVENT_REGISTER_FRAGMENTS, [self::class, 'register']);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Event::off(Plugin::class, Plugin::EVENT_REGISTER_FRAGMENTS, [self::class, 'register']);
        self::request()->enableCsrfValidation = $this->csrfWas;
        self::request()->setQueryParams([]);
        Craft::setAlias('@templates', $this->originalTemplates);
        unlink("{$this->templates}/_greeting.twig");
        rmdir($this->templates);
        Craft::getLogger()->messages = [];
        $response                    = Craft::$app->getResponse();
        self::assertInstanceOf(Response::class, $response);
        $response->getHeaders()->removeAll();
        $this->tearDownCraft();
    }
}
