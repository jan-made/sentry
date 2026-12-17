<?php declare(strict_types = 1);

namespace Trejjam\Sentry\DI;

class SentryExtensionConfiguration
{

	public string $dsn;

	public ?string $environment = null;

	public bool $disabled;

}
