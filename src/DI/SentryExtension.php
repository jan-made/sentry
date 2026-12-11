<?php declare(strict_types = 1);

namespace Trejjam\Sentry\DI;

use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\Reference;
use Nette\PhpGenerator\ClassType;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Sentry\ClientBuilder;
use Sentry\ClientInterface;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\HubInterface;
use Tracy\ILogger;
use Trejjam\Sentry\Logger\SentryLogger;

final class SentryExtension extends CompilerExtension
{

	// phpcs:disable SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
	/**
	 * @var SentryExtensionConfiguration
	 * @phpstan-ignore property.phpDocType
	 */
	protected $config;
	// phpcs:enable SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint

	public function __construct()
	{
		$this->config = new SentryExtensionConfiguration();
	}

	public function getConfigSchema(): Schema
	{
		return Expect::from(
			$this->config,
			[
				'disabled' => Expect::bool()->required(false)->default(false),
			]
		);
	}

	public function loadConfiguration(): void
	{
		$builder = $this->getContainerBuilder();
		$hasHub = interface_exists(HubInterface::class);
		$options = ['dsn' => $this->config->dsn];

		if (!$hasHub) {
			// SDK 5 collects more data by default than SDK 4 with send_default_pii off.
			$options['data_collection'] = [
				'user_info' => false,
				'cookies' => ['mode' => 'off'],
				'http_headers' => [
					'request' => ['mode' => 'denyList', 'terms' => ['x-forwarded-for', 'x-real-ip']],
					'response' => ['mode' => 'off'],
				],
				'http_bodies' => ['incomingRequest'],
				'gen_ai' => ['inputs' => false, 'outputs' => false],
				'database_query_data' => false,
				'queues' => false,
				'stack_frame_variables' => false,
			];
			$options['max_value_length'] = 1024;
		}

		$builder->addDefinition($this->prefix('clientBuilder'))
			->setFactory(ClientBuilder::class . '::create', [$options]);

		$builder->addDefinition($this->prefix('client'))
			->setType(ClientInterface::class)
			->setFactory($this->prefix('@clientBuilder') . '::getClient');

		if ($hasHub) {
			$builder->addDefinition($this->prefix('sentryHub'))
				->setType(HubInterface::class)
				->setFactory(Hub::class);

			$builder->addDefinition($this->prefix('sentrySdk'))
				->setFactory(SentrySdk::class . '::setCurrentHub')
				->setAutowired(false);
		}

		if (interface_exists(ILogger::class)) {
			$builder->addDefinition($this->prefix('sentryLogger'))
				->setType(ILogger::class)
				->setFactory(SentryLogger::class, [
					'hub' => $hasHub ? Reference::fromType(HubInterface::class) : $this->prefix('@client'),
					'disabled' => $this->config->disabled,
				])
				->setAutowired(false);
		}
	}

	public function afterCompile(ClassType $class): void
	{
		if ($this->config->disabled) {
			return;
		}

		$initialize = $class->getMethod('initialize');

		if (interface_exists(HubInterface::class)) {
			$initialize->addBody('$this->getService(?);', [$this->prefix('sentrySdk')]);
		} else {
			$initialize->addBody('\Sentry\SentrySdk::init($this->getService(?));', [$this->prefix('client')]);
		}
	}

}
