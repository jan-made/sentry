<?php declare(strict_types = 1);

namespace Tests\Cases;

use Nette\DI\Compiler;
use Nette\DI\Container;
use RuntimeException;
use Sentry\ClientInterface;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;
use Tester\Assert;
use Tester\TestCase;
use Tracy\ILogger;
use Trejjam\Sentry\DI\SentryExtension;

require __DIR__ . '/../bootstrap.php';

class SentryExtensionTest extends TestCase
{

	public function testInitializesClientAndCapturesLogs(): void
	{
		$container = $this->createContainer('EnabledSentryContainer', false);
		$transport = $container->getService('sentry.clientBuilder')->getTransport();
		$container->initialize();

		$client = $container->getService('sentry.client');
		Assert::same($client, $this->getActiveClient());
		Assert::same($client, $container->getByType(ClientInterface::class));
		if (interface_exists(HubInterface::class)) {
			Assert::same(SentrySdk::getCurrentHub(), $container->getService('sentry.sentryHub'));
		} else {
			$collection = $client->getOptions()->getDataCollection();
			Assert::false($collection->shouldCollectUserInfo());
			Assert::same('off', $collection->getCookies()->getMode());
			Assert::same('off', $collection->getHttpHeaders()['request']->getMode());
			Assert::same('off', $collection->getHttpHeaders()['response']->getMode());
			Assert::same([], $collection->getHttpBodies());
			Assert::same('off', $collection->getUrlQueryParams()->getMode());
			Assert::same('off', $collection->getStackFrameVariables()->getMode());
		}

		$logger = $container->getService('sentry.sentryLogger');
		$logger->log('ignored', ILogger::INFO);
		Assert::count(0, $transport->events);

		$logger->log('warning', ILogger::WARNING);
		$logger->log(new RuntimeException('failed'), ILogger::EXCEPTION);

		Assert::count(2, $transport->events);
		Assert::same('warning', $transport->events[0]->getMessage());
		Assert::same('warning', (string) $transport->events[0]->getLevel());
		Assert::same('failed', $transport->events[1]->getExceptions()[0]->getValue());
		$lastEventId = interface_exists(HubInterface::class)
			? SentrySdk::getCurrentHub()->getLastEventId()
			: SentrySdk::getLastEventId();
		Assert::same($transport->events[1]->getId(), $lastEventId);
	}

	public function testDisabledExtensionDoesNotBindClientOrCaptureLogs(): void
	{
		$activeClient = $this->getActiveClient();
		$container = $this->createContainer('DisabledSentryContainer', true);
		$transport = $container->getService('sentry.clientBuilder')->getTransport();
		$container->initialize();
		Assert::same($activeClient, $this->getActiveClient());

		$container->getService('sentry.sentryLogger')->log('ignored', ILogger::ERROR);
		Assert::count(0, $transport->events);
	}

	private function createContainer(string $className, bool $disabled): Container
	{
		$compiler = new Compiler();
		$compiler->setClassName($className);
		$compiler->addExtension('sentry', new SentryExtension());
		$compiler->addConfig(['sentry' => ['dsn' => 'https://test@example.invalid/1', 'disabled' => $disabled]]);
		eval($compiler->compile());

		$container = new $className();
		$container->getService('sentry.clientBuilder')->setTransport(new class implements TransportInterface {

			/** @var list<Event> */
			public array $events = [];

			public function send(Event $event): Result
			{
				$this->events[] = $event;

				return new Result(ResultStatus::success(), $event);
			}

			public function close(?int $timeout = null): Result
			{
				return new Result(ResultStatus::success());
			}

		});

		return $container;
	}

	private function getActiveClient(): ?ClientInterface
	{
		return interface_exists(HubInterface::class) ? SentrySdk::getCurrentHub()->getClient() : SentrySdk::getClient();
	}

}

(new SentryExtensionTest())->run();
